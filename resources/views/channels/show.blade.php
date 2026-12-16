@extends('layouts.app')

@section('title', $channel->name)

@section('content')
    <section class="channel-hero">
        <div class="hero-glow" aria-hidden="true"></div>
        @include('partials.avatar', ['user' => $channel, 'size' => 96])
        <div class="channel-info">
            <p class="eyebrow">Author</p>
            <h1 class="display">{{ $channel->name }}</h1>
            <p class="muted">
                {{ number_format($channel->subscribers_count) }} {{ Str::plural('subscriber', $channel->subscribers_count) }} · {{ number_format($channel->videos_count) }} {{ Str::plural('video', $channel->videos_count) }}
                · joined {{ $channel->created_at->format('M Y') }}
            </p>
            @if ($channel->bio)
                <p class="lead">{{ $channel->bio }}</p>
            @endif
        </div>
        <div class="channel-actions">
            @if (auth()->id() === $channel->id)
                <a class="btn-ghost" href="{{ route('profile.edit') }}">Edit profile</a>
                <a class="btn-ghost" href="{{ route('reports.index') }}">Reports</a>
                <a class="btn" href="{{ route('videos.create') }}">Upload</a>
            @else
                @include('partials.subscribe-button')
            @endif
        </div>
    </section>

    @if ($videos->isEmpty())
        <div class="empty">@include('partials.logo', ['size' => 72])No videos yet.</div>
    @else
        <div class="grid">
            @foreach ($videos as $video)
                @include('partials.video-card')
            @endforeach
        </div>
        {{ $videos->links() }}
    @endif
@endsection
