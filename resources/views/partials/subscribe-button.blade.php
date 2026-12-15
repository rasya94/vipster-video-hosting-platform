@auth
    @if (auth()->id() !== $channel->id)
        <form method="POST" action="{{ route('channels.subscribe', $channel) }}">
            @csrf
            <button class="btn {{ $isSubscribed ? 'btn-muted' : '' }}" type="submit">{{ $isSubscribed ? 'Subscribed' : 'Subscribe' }}</button>
        </form>
    @endif
@else
    <a class="btn" href="{{ route('login') }}">Subscribe</a>
@endauth
