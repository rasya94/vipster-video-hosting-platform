<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ChannelController extends Controller
{
    public function show(Request $request, User $user)
    {
        $user->loadCount(['subscribers', 'videos']);

        return view('channels.show', [
            'channel' => $user,
            'videos' => $user->videos()->withStats()->latest()->paginate(24),
            'isSubscribed' => $request->user() ? $user->subscribers()->whereKey($request->user()->id)->exists() : false,
        ]);
    }

    public function edit(Request $request)
    {
        return view('channels.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'bio' => 'nullable|string|max:500',
            'avatar' => 'nullable|image|max:1024',
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);

        return redirect()->route('channels.show', $user);
    }

    /** Subscribe or unsubscribe. */
    public function subscribe(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, 'You cannot subscribe to yourself.');

        $user->subscribers()->toggle($request->user()->id);

        return back();
    }
}
