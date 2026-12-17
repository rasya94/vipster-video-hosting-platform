<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommentController extends Controller
{
    public function store(Request $request, Video $video)
    {
        $isImage = $video->media_type === 'image';

        $data = $request->validate([
            'body' => 'required|string|max:1000',
            // Pins (x, y in % of the image) only on images; timestamps only on video and audio.
            'x' => [Rule::prohibitedIf(! $isImage), 'nullable', 'required_with:y', 'numeric', 'between:0,100'],
            'y' => [Rule::prohibitedIf(! $isImage), 'nullable', 'required_with:x', 'numeric', 'between:0,100'],
            'at_second' => [Rule::prohibitedIf($isImage), 'nullable', 'integer', 'min:0', 'max:'.($video->duration ?? 86400)],
        ]);

        $video->comments()->create(['user_id' => $request->user()->id] + $data);

        return back();
    }

    /** The commenter, the post's owner or an admin can delete a comment. */
    public function destroy(Request $request, Comment $comment)
    {
        abort_unless(in_array($request->user()->id, [$comment->user_id, $comment->video->user_id], true) || $request->user()->is_admin, 403);

        $comment->delete();

        return back();
    }
}
