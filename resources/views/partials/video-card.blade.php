<a href="{{ route('videos.show', $video) }}" class="card">
    <div class="card-media">
        <img src="{{ $video->thumbnailUrl() }}" alt="" loading="lazy">
        @if ($video->durationLabel())
            <span class="duration">{{ $video->durationLabel() }}</span>
        @endif
        <div class="card-overlay">
            @isset($label)<span class="card-label">{{ $label }}</span>@endisset
            <h3 class="card-title">{{ $video->title }}</h3>
            <div class="card-author">
                @include('partials.avatar', ['user' => $video->user, 'size' => 20])
                <span>{{ $video->user->name }}</span>
            </div>
        </div>
    </div>
    <div class="card-stats">
        <span>{{ number_format($video->views) }} {{ Str::plural('view', $video->views) }}</span>
        <span>{{ number_format($video->likes_count) }} {{ Str::plural('like', $video->likes_count) }}</span>
        <span>{{ number_format($video->comments_count) }} {{ Str::plural('comment', $video->comments_count) }}</span>
        <span>{{ $video->created_at->diffForHumans(short: true) }}</span>
    </div>
</a>
