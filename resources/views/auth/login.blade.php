@extends('layouts.app')

@section('title', 'Log in')

@section('content')
    <div class="form-page">
        <p class="eyebrow">Welcome back</p>
        <h1 class="display">Log in</h1>
        @include('partials.errors')
        <form method="POST" action="{{ route('login') }}" class="form">
            @csrf
            <label>Email <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label>
            <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
            <label class="check"><input type="checkbox" name="remember" value="1"> Remember me</label>
            <button class="btn" type="submit">Log in</button>
        </form>
        <p class="muted">No account yet? <a href="{{ route('register') }}">Sign up</a></p>
    </div>
@endsection
