<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Home') · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="frame">
    <header class="topbar">
        <a href="{{ route('home') }}" class="brand" aria-label="{{ config('app.name') }} home">
            <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><rect x="2.5" y="4.5" width="19" height="15" rx="4" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M10 9.2v5.6l4.8-2.8z" fill="currentColor"/></svg>
            <span>{{ config('app.name') }}</span>
        </a>

        <nav class="topnav" aria-label="Main">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'on' : '' }}" title="Home" aria-label="Home">
                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M4 10.5 12 4l8 6.5V20h-5.5v-5.5h-5V20H4z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
            </a>
            <a href="{{ route('home', ['tab' => 'following']) }}" title="Following" aria-label="Following">
                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
            </a>
            <a href="{{ route('videos.create') }}" class="{{ request()->routeIs('videos.create') ? 'on' : '' }}" title="Upload" aria-label="Upload">
                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 8v8M8 12h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            </a>
        </nav>

        <div class="account">
            @auth
                <a href="{{ route('channels.show', auth()->user()) }}" title="Your channel">
                    @include('partials.avatar', ['user' => auth()->user(), 'size' => 32])
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn-ghost" type="submit">Log out</button>
                </form>
            @else
                <a class="btn-ghost" href="{{ route('login') }}">Log in</a>
                <a class="btn" href="{{ route('register') }}">Sign up</a>
            @endauth
        </div>
    </header>

    <div class="body">
        <main class="content">
            @yield('content')
        </main>

        <aside class="rail" aria-label="Subscriptions">
            <div class="rail-list">
                @foreach ($railChannels as $ch)
                    <a href="{{ route('channels.show', $ch) }}" title="{{ $ch->name }}">
                        @include('partials.avatar', ['user' => $ch, 'size' => 30])
                    </a>
                @endforeach
            </div>
            <a href="{{ route('videos.create') }}" class="rail-upload" title="Upload a video" aria-label="Upload a video">
                <svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><rect x="3" y="5" width="18" height="15" rx="4" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M9 2.5 12 5l3-2.5M12 9.5v7M8.5 13h7" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
            </a>
        </aside>
    </div>
</div>
@stack('scripts')
</body>
</html>
