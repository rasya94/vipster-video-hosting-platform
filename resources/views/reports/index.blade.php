@extends('layouts.app')

@section('title', 'Reports')

@php
    // Bars are drawn relative to the largest value in each chart (min 1 so an all-zero chart has no division by zero).
    $maxPostViews = max(1, $posts->max('report_views') ?? 0);
    $allTime = $range === null;
    $maxTopicViews = max(1, $byTopic->max('views') ?? 0);
    $cards = [
        ['Total views', number_format($totals['views']), 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12zm10 3a3 3 0 1 0 0-6 3 3 0 0 0 0 6z'],
        ['Vote score', ($totals['score'] > 0 ? '+' : '').number_format($totals['score']), 'M12 19V5m0 0-6 6m6-6 6 6'],
        ['Comments', number_format($totals['comments']), 'M4 5h16v11H9l-5 4V5z'],
        [$allTime ? 'Subscribers' : 'New subscribers', number_format($totals['subscribers']), 'M16 19v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1m6.5-9a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM21 19v-1a4 4 0 0 0-3-3.9M16 3.1a3.5 3.5 0 0 1 0 6.8'],
    ];
@endphp

@section('content')
    <section class="report-head">
        <div>
            <p class="eyebrow">
                @unless ($allTime) {{ $range[0]->format('j M Y') }} to {{ $range[1]->format('j M Y') }} · @endunless
                {{ number_format($totals['posts']) }} {{ Str::plural('post', $totals['posts']) }} {{ $allTime ? '' : 'published' }} · {{ number_format($totals['upvotes']) }} up, {{ number_format($totals['downvotes']) }} down
            </p>
            <h1 class="display">Reports</h1>
        </div>
        <form class="report-period" method="GET" action="{{ route('reports.index') }}">
            <label class="sr-only" for="period">Time period</label>
            <select id="period" name="period" onchange="this.form.submit()">
                @foreach ($periods as $value => $label)
                    <option value="{{ $value }}" @selected($value === $period)>{{ $label }}</option>
                @endforeach
            </select>
            <noscript><button class="pill" type="submit">Apply</button></noscript>
        </form>
        <a class="btn" href="{{ route('reports.download', ['period' => $period]) }}" download>
            <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Download PDF
        </a>
    </section>

    <div class="report-cards">
        @foreach ($cards as [$label, $value, $icon])
            <div class="report-card">
                <span class="report-icon"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="{{ $icon }}" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                <div>
                    <div class="muted small">{{ $label }}</div>
                    <div class="report-value">{{ $value }}</div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($posts->isEmpty())
        <div class="empty">@include('partials.logo', ['size' => 72]){{ $allTime ? 'No posts yet. Charts appear once you share your first work.' : 'No activity in this period.' }}</div>
    @else
        <div class="report-charts">
            <section class="report-panel">
                <h2>Views by post</h2>
                <ul class="bars">
                    @foreach ($posts->take(10) as $post)
                        <li>
                            <div class="bar-label"><a href="{{ route('videos.show', $post) }}">{{ $post->title }}</a><span>{{ number_format($post->report_views) }}</span></div>
                            <div class="bar"><span style="width: {{ $post->report_views / $maxPostViews * 100 }}%"></span></div>
                        </li>
                    @endforeach
                </ul>
                @if ($posts->count() > 10)
                    <p class="muted small">Top 10 of {{ $posts->count() }} posts. The PDF lists all of them.</p>
                @endif
            </section>

            <section class="report-panel">
                <h2>Views by topic</h2>
                <ul class="bars">
                    @foreach ($byTopic as $row)
                        <li>
                            <div class="bar-label"><span>{{ $row['label'] }} <span class="muted">· {{ $row['posts'] }} {{ Str::plural('post', $row['posts']) }}</span></span><span>{{ number_format($row['views']) }}</span></div>
                            <div class="bar"><span style="width: {{ $row['views'] / $maxTopicViews * 100 }}%; @if ($row['info']) background: {{ $row['info']['color'] }} @endif"></span></div>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    @endif
@endsection
