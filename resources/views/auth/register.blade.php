@extends('layouts.app')

@section('title', 'Sign up')

@section('content')
    <div class="form-page">
        <p class="eyebrow">Become an author</p>
        <h1 class="display">Create your channel</h1>
        <p class="lead">Sign up to upload videos, comment, react and subscribe to other authors.</p>
        @include('partials.errors')
        <form method="POST" action="{{ route('register') }}" class="form" enctype="multipart/form-data">
            @csrf
            <label>Channel name <input type="text" name="name" value="{{ old('name') }}" required maxlength="50" autofocus></label>
            <label>Email <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
            <label>Password <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <label>Confirm password <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
            <label>Bio <span class="muted">(optional)</span> <textarea name="bio" rows="3" maxlength="500">{{ old('bio') }}</textarea></label>
            <label>Avatar <span class="muted">(optional, max 1 MB)</span> <input type="file" name="avatar" accept="image/*"></label>
            <button class="btn" type="submit">Sign up</button>
        </form>
        <p class="muted">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    </div>
@endsection
