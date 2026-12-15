<?php

namespace App\Http\Controllers;

use App\Models\Reaction;
use App\Models\Video;
use Illuminate\Http\Request;

class ReactionController extends Controller
{
    /** Like or dislike; pressing the same button again removes the reaction. */
    public function store(Request $request, Video $video)
    {
        $value = $request->validate(['type' => 'required|in:like,dislike'])['type'] === 'like'
            ? Reaction::LIKE : Reaction::DISLIKE;

        $existing = $video->reactions()->where('user_id', $request->user()->id)->first();

        if ($existing?->value === $value) {
            $existing->delete();
        } else {
            $video->reactions()->updateOrCreate(['user_id' => $request->user()->id], ['value' => $value]);
        }

        return back();
    }
}
