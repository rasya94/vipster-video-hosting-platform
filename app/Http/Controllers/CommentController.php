<?php

namespace App\Http\Controllers;

use App\Models\Video;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Video $video)
    {
        $data = $request->validate(['body' => 'required|string|max:1000']);

        $video->comments()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);

        return back();
    }
}
