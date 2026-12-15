<?php

namespace App\Http\Controllers;

use App\Models\Reaction;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VideoController extends Controller
{
    public function create()
    {
        return view('videos.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:100',
            'description' => 'nullable|string|max:5000',
            'video' => 'required|file|mimetypes:video/mp4,video/webm,video/ogg|max:10240', // 10 MB
            'thumbnail' => 'required|image|max:2048',
            'duration' => 'nullable|integer|min:0|max:86400',
        ]);

        $video = $request->user()->videos()->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'duration' => $data['duration'] ?? null,
            'video_path' => $request->file('video')->store('videos', 'public'),
            'thumbnail_path' => $request->file('thumbnail')->store('thumbnails', 'public'),
        ]);

        return redirect()->route('videos.show', $video);
    }

    public function show(Request $request, Video $video)
    {
        // Count one view per video per session, so refreshing does not inflate views.
        if (! $request->session()->has("viewed.{$video->id}")) {
            $video->increment('views');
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

    public function destroy(Request $request, Video $video)
    {
        abort_unless($video->user_id === $request->user()->id, 403);

        Storage::disk('public')->delete([$video->video_path, $video->thumbnail_path]);
        $video->delete();

        return redirect()->route('channels.show', $request->user());
    }
}
