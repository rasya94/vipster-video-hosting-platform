@extends('layouts.app')

@section('title', 'Edit profile')

@section('content')
    <div class="form-page">
        <p class="eyebrow">Settings</p>
        <h1 class="display">Edit profile</h1>
        @include('partials.errors')
        <form method="POST" action="{{ route('profile.update') }}" class="form" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="avatar-row">
                @include('partials.avatar', ['user' => $user, 'size' => 64])
                <label>New avatar <span class="muted">(optional, max 1 MB)</span> <input type="file" name="avatar" accept="image/*"></label>
            </div>
            <label>Channel name <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="50"></label>
            <label>Bio <textarea name="bio" rows="4" maxlength="500">{{ old('bio', $user->bio) }}</textarea></label>
            <button class="btn" type="submit">Save</button>
        </form>
    </div>
@endsection
