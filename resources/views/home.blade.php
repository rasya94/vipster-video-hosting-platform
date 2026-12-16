@extends('layouts.app')

@section('title', $q !== '' ? "Search: $q" : 'Home')

@section('content')
    @php
        // Home URL that keeps the current tab, search and topic unless overridden; empty values are dropped.
        $homeUrl = fn (array $override) => route('home', array_filter($override + [
            'q' => $q, 'tab' => $tab === 'for-you' ? null : $tab, 'topic' => $topic,
        ]));
    @endphp
    <div class="tabs-row">
        <nav class="tabs" aria-label="Video lists">
            <a href="{{ $homeUrl(['q' => null, 'tab' => null]) }}" class="{{ $q === '' && $tab === 'for-you' ? 'on' : '' }}">For You</a>
            @auth
                <a href="{{ $homeUrl(['q' => null, 'tab' => 'following']) }}" class="{{ $q === '' && $tab === 'following' ? 'on' : '' }}">Following</a>
            @endauth
            <a href="{{ $homeUrl(['q' => null, 'tab' => 'latest']) }}" class="{{ $q === '' && $tab === 'latest' ? 'on' : '' }}">Latest</a>
        </nav>

        <form class="search" method="GET" action="{{ route('home') }}" role="search">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <input type="search" name="q" value="{{ $q }}" placeholder="Search" aria-label="Search posts">
            @if ($topic)<input type="hidden" name="topic" value="{{ $topic }}">@endif
        </form>
    </div>

    <div class="topics-wrap">
        <button type="button" class="topics-arrow prev" aria-label="Scroll topics left" hidden><span><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></span></button>
        <button type="button" class="topics-arrow next" aria-label="Scroll topics right" hidden><span><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></span></button>
        <nav class="topics" aria-label="Topics">
            <a href="{{ $homeUrl(['topic' => null]) }}" class="topic-chip topic-all {{ $topic ? '' : 'on' }}">@include('partials.topic-icon', ['slug' => 'all'])All</a>
            @foreach ($topics as $slug => $t)
                {{-- Pressing the active topic again clears the filter. --}}
                <a href="{{ $homeUrl(['topic' => $topic === $slug ? null : $slug]) }}"
                   class="topic-chip {{ $topic === $slug ? 'on' : '' }}"
                   style="--c: {{ $t['color'] }}; --bg: {{ $t['bg'] }}"
                   @if ($topic === $slug) aria-current="true" @endif>@include('partials.topic-icon', ['slug' => $slug]){{ $t['label'] }}</a>
            @endforeach
        </nav>
    </div>

    @if ($q !== '')
        <p class="muted result-note">Results for “{{ $q }}”</p>
    @endif

    @if ($videos->isEmpty())
        <div class="empty">
            @include('partials.logo', ['size' => 72])
            @if ($q !== '')
                No posts match “{{ $q }}”{{ $topic ? ' in '.$topics[$topic]['label'] : '' }}.
            @elseif ($tab === 'following')
                Posts from authors you subscribe to show up here.
            @elseif ($topic)
                No {{ $topics[$topic]['label'] }} posts yet. <a href="{{ route('videos.create') }}">Share the first one.</a>
            @else
                No posts yet. <a href="{{ route('videos.create') }}">Share the first one.</a>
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

@push('scripts')
<script>
    // Topic row: arrows scroll it and only show while there is more to see in that direction.
    const row = document.querySelector('.topics');
    const prev = document.querySelector('.topics-arrow.prev');
    const next = document.querySelector('.topics-arrow.next');
    const updateArrows = () => {
        prev.hidden = row.scrollLeft <= 1;
        next.hidden = row.scrollLeft + row.clientWidth >= row.scrollWidth - 1;
    };
    prev.addEventListener('click', () => row.scrollBy({ left: -row.clientWidth * 0.8, behavior: 'smooth' }));
    next.addEventListener('click', () => row.scrollBy({ left: row.clientWidth * 0.8, behavior: 'smooth' }));
    row.addEventListener('scroll', updateArrows, { passive: true });
    window.addEventListener('resize', updateArrows);

    // Bring the selected topic into view when the row is scrolled past it.
    row.querySelector('.topic-chip.on')?.scrollIntoView({ inline: 'center', block: 'nearest' });
    updateArrows();
</script>
@endpush
