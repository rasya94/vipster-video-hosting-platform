<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Home') · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="frame">
    <header class="topbar">
        <a href="{{ route('home') }}" class="brand" aria-label="{{ config('app.name') }} home">
            @include('partials.logo', ['size' => 30])
            <span>{{ config('app.name') }}</span>
        </a>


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
        </aside>
    </div>
</div>
@unless (request()->routeIs('videos.create'))
    <a href="{{ route('videos.create') }}" class="create-btn">
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
        Create
    </a>
@endunless
@stack('scripts')
</body>
</html>
