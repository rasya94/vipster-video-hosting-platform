@extends('layouts.app')

@section('title', $q !== '' ? "Search: $q" : 'Home')

@section('content')
    <div class="tabs-row">
        <nav class="tabs" aria-label="Video lists">
            <a href="{{ route('home') }}" class="{{ $q === '' && $tab === 'for-you' ? 'on' : '' }}">For You</a>
            @auth
                <a href="{{ route('home', ['tab' => 'following']) }}" class="{{ $q === '' && $tab === 'following' ? 'on' : '' }}">Following</a>
            @endauth
            <a href="{{ route('home', ['tab' => 'latest']) }}" class="{{ $q === '' && $tab === 'latest' ? 'on' : '' }}">Latest</a>
        </nav>

        <form class="search" method="GET" action="{{ route('home') }}" role="search">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <input type="search" name="q" value="{{ $q }}" placeholder="Search" aria-label="Search videos">
        </form>
    </div>

    @if ($q !== '')
        <p class="muted result-note">Results for “{{ $q }}”</p>
    @endif

    @if ($videos->isEmpty())
        <div class="empty">
            @include('partials.logo', ['size' => 72])
            @if ($q !== '')
                No videos match “{{ $q }}”.
            @elseif ($tab === 'following')
                Videos from authors you subscribe to show up here.
            @else
                No videos yet. <a href="{{ route('videos.create') }}">Upload the first one.</a>
            @endif
        </div>
    @else
        <div class="grid">
            @foreach ($videos as $video)
                @include('partials.video-card', ['label' => $tab === 'for-you' && $q === '' ? 'Recommended' : null])
            @endforeach
        </div>

        @if (method_exists($videos, 'links'))
            {{ $videos->links() }}
        @endif
    @endif
@endsection
