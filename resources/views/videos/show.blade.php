@extends('layouts.app')

@section('title', $video->title)

@section('content')
    <div class="watch">
        <section class="watch-main">
            {{-- Fixed 16:9 black frame; object-fit: contain pads vertical videos with black bars. --}}
            <div class="player">
                <video src="{{ $video->videoUrl() }}" poster="{{ $video->thumbnailUrl() }}" controls autoplay playsinline preload="metadata"></video>
            </div>

            <h1 class="watch-title">{{ $video->title }}</h1>

            <div class="watch-bar">
                <a href="{{ route('channels.show', $video->user) }}" class="author">
                    @include('partials.avatar', ['user' => $video->user, 'size' => 40])
                    <span>
                        <strong>{{ $video->user->name }}</strong>
                        <small class="muted">{{ number_format($video->user->subscribers_count) }} {{ Str::plural('subscriber', $video->user->subscribers_count) }}</small>
                    </span>
                </a>
                @include('partials.subscribe-button', ['channel' => $video->user])

                <div class="actions">
                    <form method="POST" action="{{ route('videos.react', $video) }}" class="pill-group">
                        @csrf
                        <button name="type" value="like" class="pill {{ $myReaction === 1 ? 'on' : '' }}" aria-pressed="{{ $myReaction === 1 ? 'true' : 'false' }}" title="Like">
                            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M7 10v10H4V10zm0 0 4-7c1.7 0 2.5 1 2.2 2.6L12.6 9H18a2 2 0 0 1 2 2.3l-1.2 6.9A2 2 0 0 1 16.8 20H7" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                            {{ number_format($video->likes_count) }}
                        </button>
                        <button name="type" value="dislike" class="pill {{ $myReaction === -1 ? 'on' : '' }}" aria-pressed="{{ $myReaction === -1 ? 'true' : 'false' }}" title="Dislike">
                            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M17 14V4h3v10zm0 0-4 7c-1.7 0-2.5-1-2.2-2.6l.6-3.4H6a2 2 0 0 1-2-2.3l1.2-6.9A2 2 0 0 1 7.2 4H17" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                            {{ number_format($video->dislikes_count) }}
                        </button>
                    </form>
                    @if (auth()->id() === $video->user_id)
                        <form method="POST" action="{{ route('videos.destroy', $video) }}" onsubmit="return confirm('Delete this video? This cannot be undone.')">
                            @csrf @method('DELETE')
                            <button class="pill danger" type="submit">Delete</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="description">
                <div class="desc-stats">
                    {{ number_format($video->views) }} {{ Str::plural('view', $video->views) }} · {{ $video->created_at->format('M j, Y') }}
                    · {{ number_format($video->comments_count) }} {{ Str::plural('comment', $video->comments_count) }}
                </div>
                @if ($video->description)
                    <p>{!! nl2br(e($video->description)) !!}</p>
                @endif
            </div>

            <section class="comments" aria-labelledby="comments-h">
                <h2 id="comments-h">{{ number_format($video->comments_count) }} {{ Str::plural('Comment', $video->comments_count) }}</h2>
                @auth
                    @include('partials.errors')
                    <form method="POST" action="{{ route('comments.store', $video) }}" class="comment-form">
                        @csrf
                        @include('partials.avatar', ['user' => auth()->user(), 'size' => 36])
                        <textarea name="body" rows="2" maxlength="1000" required placeholder="Add a comment…" aria-label="Comment">{{ old('body') }}</textarea>
                        <button class="btn" type="submit">Comment</button>
                    </form>
                @else
                    <p class="muted"><a href="{{ route('login') }}">Log in</a> to comment.</p>
                @endauth

                @foreach ($video->comments as $comment)
                    <div class="comment">
                        <a href="{{ route('channels.show', $comment->user) }}">@include('partials.avatar', ['user' => $comment->user, 'size' => 36])</a>
                        <div>
                            <div class="comment-head">
                                <a href="{{ route('channels.show', $comment->user) }}">{{ $comment->user->name }}</a>
                                <span class="muted">{{ $comment->created_at->diffForHumans() }}</span>
                            </div>
                            <p>{!! nl2br(e($comment->body)) !!}</p>
                        </div>
                    </div>
                @endforeach
            </section>
        </section>

        <aside class="up-next" aria-label="Up next">
            @if ($upNext->isNotEmpty())
                <h2 class="eyebrow">Up next</h2>
            @endif
            @foreach ($upNext as $next)
                <a href="{{ route('videos.show', $next) }}" class="mini">
                    <div class="mini-media">
                        <img src="{{ $next->thumbnailUrl() }}" alt="" loading="lazy">
                        @if ($next->durationLabel())<span class="duration">{{ $next->durationLabel() }}</span>@endif
                    </div>
                    <div>
                        <div class="mini-title">{{ $next->title }}</div>
                        <div class="muted small">{{ $next->user->name }}</div>
                        <div class="muted small">{{ number_format($next->views) }} {{ Str::plural('view', $next->views) }} · {{ $next->created_at->diffForHumans() }}</div>
                    </div>
                </a>
            @endforeach
        </aside>
    </div>
@endsection
