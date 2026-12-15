@if ($user->avatarUrl())
    <img class="avatar" src="{{ $user->avatarUrl() }}" alt="" width="{{ $size }}" height="{{ $size }}" style="width:{{ $size }}px;height:{{ $size }}px">
@else
    <span class="avatar avatar-fallback" style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * 0.42) }}px" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
@endif
