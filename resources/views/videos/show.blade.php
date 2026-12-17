@extends('layouts.app')

@section('title', $video->title)

@section('content')
    @php
        $pins = $video->comments->filter->isPinned();
        $timed = $video->comments->whereNotNull('at_second')->sortBy('at_second');
    @endphp
    <div class="watch">
        <section class="watch-main">
            {{-- Fixed 16:9 black frame; object-fit: contain pads vertical media with black bars. --}}
            <div class="player {{ $video->media_type === 'image' ? 'is-image' : '' }}">
                @if ($video->media_type === 'image')
                    {{-- The stage is exactly the size of the image, so pins at x%/y% stay on the same spot at any screen size. --}}
                    <div class="pin-stage" id="pin-stage" @auth data-can-pin @endauth>
                        <img class="pin-image" src="{{ $video->mediaUrl() }}" alt="{{ $video->title }}">
                        {{-- Each pin shows the commenter's avatar. --}}
                        @foreach ($pins as $pin)
                            <a href="#comment-{{ $pin->id }}" class="pin" data-comment="{{ $pin->id }}"
                               style="left: {{ $pin->x }}%; top: {{ $pin->y }}%"
                               title="{{ $pin->user->name }}: {{ Str::limit($pin->body, 80) }}">@include('partials.avatar', ['user' => $pin->user, 'size' => 28])</a>
                        @endforeach
                        @auth
                            <span class="pin pin-draft" id="pin-draft" hidden aria-hidden="true">@include('partials.avatar', ['user' => auth()->user(), 'size' => 28])</span>
                        @endauth
                    </div>
                    @if ($pins->isNotEmpty())
                        <button type="button" class="pins-toggle" id="pins-toggle" aria-pressed="false">Hide pins</button>
                    @endif
                @elseif ($video->media_type === 'audio')
                    <img src="{{ $video->thumbnailUrl() }}" alt="">
                    <audio src="{{ $video->mediaUrl() }}" controls autoplay preload="metadata"></audio>
                @else
                    <video src="{{ $video->mediaUrl() }}" poster="{{ $video->thumbnailUrl() }}" controls autoplay playsinline preload="metadata"></video>
                @endif
            </div>

            @if ($timed->isNotEmpty())
                {{-- Timestamp comments as markers along the length of the video or audio; JS places them once the length is known. --}}
                <div class="moments" id="moments" aria-label="Timestamped comments">
                    @foreach ($timed as $c)
                        <button type="button" class="moment" data-time="{{ $c->at_second }}" title="{{ $c->timeLabel() }} · {{ $c->user->name }}: {{ Str::limit($c->body, 80) }}" aria-label="Jump to {{ $c->timeLabel() }}"></button>
                    @endforeach
                </div>
            @endif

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
                    @php $voteState = match ($myReaction) { 1 => 'up', -1 => 'down', default => '' }; @endphp
                    <form method="POST" action="{{ route('videos.react', $video) }}" class="vote {{ $voteState }}">
                        @csrf
                        <button name="type" value="like" class="vote-btn" aria-pressed="{{ $myReaction === 1 ? 'true' : 'false' }}" aria-label="Upvote" title="Upvote">
                            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 4 4 13h5v7h6v-7h5z" fill="currentColor"/></svg>
                        </button>
                        <span class="vote-score" title="Upvotes minus downvotes">{{ number_format($video->score()) }}</span>
                        <button name="type" value="dislike" class="vote-btn" aria-pressed="{{ $myReaction === -1 ? 'true' : 'false' }}" aria-label="Downvote" title="Downvote">
                            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 20l8-9h-5V4H9v7H4z" fill="currentColor"/></svg>
                        </button>
                    </form>
                    @if (auth()->id() === $video->user_id)
                        <a class="pill" href="{{ route('videos.edit', $video) }}">Edit</a>
                    @endif
                    @if (auth()->id() === $video->user_id || auth()->user()?->is_admin)
                        <form method="POST" action="{{ route('videos.destroy', $video) }}" onsubmit="return confirm('Delete this video? This cannot be undone.')">
                            @csrf @method('DELETE')
                            <button class="pill danger" type="submit">Delete</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="description">
                @if ($video->topicInfo())
                    <a href="{{ route('home', ['topic' => $video->topic]) }}" class="topic-chip" style="--c: {{ $video->topicInfo()['color'] }}; --bg: {{ $video->topicInfo()['bg'] }}">@include('partials.topic-icon', ['slug' => $video->topic, 'size' => 12]){{ $video->topicInfo()['label'] }}</a>
                @endif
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
                        <input type="hidden" name="x"><input type="hidden" name="y"><input type="hidden" name="at_second">
                        <div class="comment-extra">
                            @if ($video->media_type === 'image')
                                <span id="pin-note" class="muted">Click the image to pin your comment to a spot.</span>
                            @else
                                <button type="button" class="pill" id="pin-time">Pin to 0:00</button>
                                <span id="pin-note" class="muted">Pin your comment to the current moment.</span>
                            @endif
                            <button type="button" class="link-btn" id="pin-clear" hidden>Remove pin</button>
                        </div>
                    </form>
                @else
                    <p class="muted"><a href="{{ route('login') }}">Log in</a> to comment.</p>
                @endauth

                @foreach ($video->comments as $comment)
                    <div class="comment" id="comment-{{ $comment->id }}" @if ($comment->isPinned()) data-pin="{{ $comment->id }}" @endif>
                        <a href="{{ route('channels.show', $comment->user) }}">@include('partials.avatar', ['user' => $comment->user, 'size' => 36])</a>
                        <div>
                            <div class="comment-head">
                                <a href="{{ route('channels.show', $comment->user) }}">{{ $comment->user->name }}</a>
                                @if ($comment->isPinned())
                                    <a href="#pin-stage" class="pin-tag" title="Pinned to a spot on the image"><svg viewBox="0 0 24 24" width="12" height="12" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z" fill="currentColor"/><circle cx="12" cy="10" r="2.5" fill="#000"/></svg>Pinned</a>
                                @elseif ($comment->at_second !== null)
                                    <button type="button" class="time-badge" data-time="{{ $comment->at_second }}" title="Jump to this moment">{{ $comment->timeLabel() }}</button>
                                @endif
                                <span class="muted">{{ $comment->created_at->diffForHumans() }}</span>
                                @if (in_array(auth()->id(), [$comment->user_id, $video->user_id], true) || auth()->user()?->is_admin)
                                    <form method="POST" action="{{ route('comments.destroy', $comment) }}" class="comment-delete" onsubmit="return confirm('Delete this comment?')">
                                        @csrf @method('DELETE')
                                        <button type="submit">Delete</button>
                                    </form>
                                @endif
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

@push('scripts')
<script>
    // Coordinate comments: pin a point on an image, or a moment in video/audio. Only numbers are sent: x, y (%) or seconds.
    const form = document.querySelector('.comment-form');
    const stage = document.getElementById('pin-stage');
    const media = document.querySelector('.player video, .player audio');
    const note = document.getElementById('pin-note');
    const clearBtn = document.getElementById('pin-clear');
    const noteText = note?.textContent;
    const fmt = (s) => Math.floor(s / 60) + ':' + String(Math.floor(s % 60)).padStart(2, '0');

    const setPinned = (text) => { note.textContent = text; clearBtn.hidden = false; form.elements.body.focus(); };
    clearBtn?.addEventListener('click', () => {
        ['x', 'y', 'at_second'].forEach((n) => form.elements[n].value = '');
        document.getElementById('pin-draft')?.setAttribute('hidden', '');
        note.textContent = noteText;
        clearBtn.hidden = true;
    });

    if (stage) {
        const draft = document.getElementById('pin-draft');
        const img = stage.querySelector('.pin-image');
        const setShape = () => stage.style.setProperty('--r', img.naturalWidth / img.naturalHeight || 16 / 9);
        img.complete ? setShape() : img.addEventListener('load', setShape);
        if (form && stage.hasAttribute('data-can-pin')) {
            img.addEventListener('click', (e) => {
                const r = e.currentTarget.getBoundingClientRect();
                const x = ((e.clientX - r.left) / r.width * 100).toFixed(2);
                const y = ((e.clientY - r.top) / r.height * 100).toFixed(2);
                form.elements.x.value = x;
                form.elements.y.value = y;
                draft.style.left = x + '%';
                draft.style.top = y + '%';
                draft.hidden = false;
                setPinned('Pinned to the spot marked + on the image.');
            });
        }
        // Hide/show all pins; the choice is remembered in this browser.
        const toggle = document.getElementById('pins-toggle');
        const setHidden = (hidden) => {
            stage.classList.toggle('pins-hidden', hidden);
            toggle.setAttribute('aria-pressed', hidden);
            toggle.textContent = hidden ? 'Show pins' : 'Hide pins';
            localStorage.setItem('vipster.pinsHidden', hidden ? '1' : '');
        };
        if (toggle) {
            setHidden(localStorage.getItem('vipster.pinsHidden') === '1');
            toggle.addEventListener('click', () => setHidden(!stage.classList.contains('pins-hidden')));
        }

        // Hovering a pinned comment highlights its pin.
        document.querySelectorAll('.comment[data-pin]').forEach((c) => {
            const pin = stage.querySelector(`.pin[data-comment="${c.dataset.pin}"]`);
            c.addEventListener('mouseenter', () => pin?.classList.add('on'));
            c.addEventListener('mouseleave', () => pin?.classList.remove('on'));
        });
    }

    if (media) {
        const pinTime = document.getElementById('pin-time');
        media.addEventListener('timeupdate', () => { if (pinTime) pinTime.textContent = 'Pin to ' + fmt(media.currentTime); });
        pinTime?.addEventListener('click', () => {
            media.pause();
            form.elements.at_second.value = Math.floor(media.currentTime);
            setPinned('Pinned to ' + fmt(media.currentTime) + '.');
        });

        // Timestamp badges and timeline markers jump to their moment.
        document.addEventListener('click', (e) => {
            const target = e.target.closest('[data-time]');
            if (!target) return;
            media.currentTime = Number(target.dataset.time);
            media.play();
        });

        const placeMarkers = () => document.querySelectorAll('.moment').forEach((m) => {
            m.style.left = Math.min(100, m.dataset.time / media.duration * 100) + '%';
        });
        media.readyState >= 1 ? placeMarkers() : media.addEventListener('loadedmetadata', placeMarkers);
    }
</script>
@endpush
