<?php

namespace App\Http\Controllers;

use App\Models\Reaction;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class VideoController extends Controller
{
    public function create()
    {
        return view('videos.create', ['topics' => Video::TOPICS]);
    }

    public function store(Request $request)
    {
        // "video", "image" or "audio", from the uploaded file's detected type.
        $type = Str::before((string) $request->file('media')?->getMimeType(), '/');

        $data = $request->validate([
            'title' => 'required|string|max:100',
            'description' => 'nullable|string|max:5000',
            'topic' => ['required', Rule::in(array_keys(Video::TOPICS))],
            'media' => 'required|file|mimetypes:'.implode(',', Video::MIME_TYPES).'|max:10240', // 10 MB
            // An image is its own thumbnail; video and audio need one.
            'thumbnail' => [Rule::requiredIf($type !== 'image'), 'nullable', 'image', 'max:2048'],
            'duration' => 'nullable|integer|min:0|max:86400',
        ], ['thumbnail.required' => 'Add a thumbnail for video and audio posts.']);

        $mediaPath = $request->file('media')->store('media', 'public');

        $video = $request->user()->videos()->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'topic' => $data['topic'],
            'media_type' => $type,
            'media_path' => $mediaPath,
            'thumbnail_path' => $type === 'image' ? $mediaPath : $request->file('thumbnail')->store('thumbnails', 'public'),
            'duration' => $type === 'image' ? null : ($data['duration'] ?? null),
        ]);

        return redirect()->route('videos.show', $video);
    }

    public function show(Request $request, Video $video)
    {
        // Count one view per video per session, so refreshing does not inflate views.
        if (! $request->session()->has("viewed.{$video->id}")) {
            $video->increment('views');
            $video->viewLogs()->create();
            $request->session()->put("viewed.{$video->id}", true);
        }

        $video->loadCount([
            'comments',
            'reactions as likes_count' => fn ($q) => $q->where('value', Reaction::LIKE),
            'reactions as dislikes_count' => fn ($q) => $q->where('value', Reaction::DISLIKE),
        ]);
        $video->load(['user' => fn ($q) => $q->withCount('subscribers'), 'comments' => fn ($q) => $q->with('user')->latest()]);

        $user = $request->user();

        return view('videos.show', [
            'video' => $video,
            'myReaction' => $user ? $video->reactions()->where('user_id', $user->id)->value('value') : null,
            'isSubscribed' => $user ? $video->user->subscribers()->whereKey($user->id)->exists() : false,
            'upNext' => Video::recommended(12, $video->id),
        ]);
    }

    public function edit(Request $request, Video $video)
    {
        abort_unless($video->user_id === $request->user()->id, 403);

        return view('videos.edit', ['video' => $video, 'topics' => Video::TOPICS]);
    }

    public function update(Request $request, Video $video)
    {
        abort_unless($video->user_id === $request->user()->id, 403);

        $video->update($request->validate([
            'title' => 'required|string|max:100',
            'description' => 'nullable|string|max:5000',
            'topic' => ['required', Rule::in(array_keys(Video::TOPICS))],
        ]));

        return redirect()->route('videos.show', $video);
    }

    /** The owner or an admin can delete a post. */
    public function destroy(Request $request, Video $video)
    {
        abort_unless($video->user_id === $request->user()->id || $request->user()->is_admin, 403);

        Storage::disk('public')->delete(array_unique([$video->media_path, $video->thumbnail_path]));
        $video->delete();

        return redirect()->route('channels.show', $video->user_id);
    }
}
