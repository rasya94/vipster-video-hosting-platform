{{-- Formal PDF report for DomPDF: plain tables and CSS 2.1 only (no flex/grid), DejaVu fonts for full Unicode. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Creator Statistics Report · {{ $user->name }}</title>
    <style>
        @page { margin: 26mm 20mm 22mm; }
        body { font-family: "DejaVu Serif", serif; font-size: 9.5px; line-height: 1.45; color: #000; }
        header { position: fixed; top: -16mm; left: 0; right: 0; font-family: "DejaVu Sans", sans-serif; font-size: 8px; color: #444; border-bottom: .6px solid #000; padding-bottom: 3px; }
        footer { position: fixed; bottom: -13mm; left: 0; right: 0; font-family: "DejaVu Sans", sans-serif; font-size: 8px; color: #444; border-top: .6px solid #000; padding-top: 3px; }
        footer .page:after { content: "Page " counter(page); }
        table { width: 100%; border-collapse: collapse; }
        h1 { font-size: 17px; margin: 0 0 10px; text-align: center; letter-spacing: .3px; }
        h2 { font-size: 11px; margin: 18px 0 6px; }
        p { margin: 0 0 6px; text-align: justify; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .meta td:first-child { width: 32mm; }
        .rule { border-top: .6px solid #000; margin: 10px 0 0; }
        .data { margin-top: 4px; }
        .data th { font-weight: bold; text-align: left; padding: 4px 5px; border-top: 1px solid #000; border-bottom: .6px solid #000; }
        .data th.r { text-align: right; }
        .data td { padding: 2px 5px; line-height: 1.25; vertical-align: top; }
        .keep { page-break-inside: avoid; }
        .data tbody tr:last-child td { border-bottom: 1px solid #000; }
        .data tfoot td { font-weight: bold; border-bottom: 1px solid #000; }
        .data tfoot tr:first-child td { border-top: .6px solid #000; }
        .r { text-align: right; }
        .caption { font-size: 8.5px; color: #333; margin: 3px 0 0; }
        ol.notes { margin: 0; padding-left: 14px; }
        ol.notes li { margin-bottom: 3px; }
    </style>
</head>
<body>
    @php
        $n = fn ($v) => number_format($v);
        $signed = fn ($v) => ($v > 0 ? '+' : '').number_format($v);
        $avg = $posts->count() > 0 ? $totals['views'] / $posts->count() : 0;
        $allTime = $range === null;
        $wib = fn ($d) => $d->timezone('Asia/Jakarta');
        $share = fn ($v) => $totals['views'] > 0 ? number_format($v / $totals['views'] * 100, 1).'%' : '0.0%';
    @endphp

    <header>
        <table><tr>
            <td>{{ config('app.name') }}</td>
            <td class="r">Creator Statistics Report</td>
        </tr></table>
    </header>

    <footer>
        <table><tr>
            <td>{{ $user->name }} · {{ $periods[$period] }} · Generated {{ $generatedAt->format('j F Y, H:i') }} WIB</td>
            <td class="r"><span class="page"></span></td>
        </tr></table>
    </footer>

    <h1>Creator Statistics Report</h1>

    <table class="meta">
        <tr><td>Creator</td><td>: {{ $user->name }}</td></tr>
        <tr><td>Account created</td><td>: {{ $wib($user->created_at)->format('j F Y') }}</td></tr>
        <tr><td>Reporting period</td><td>: {{ $periods[$period] }}, {{ $allTime ? 'account creation' : $range[0]->format('j F Y, H:i') }} to {{ ($allTime ? $generatedAt : $range[1])->format('j F Y, H:i') }} WIB</td></tr>
        <tr><td>Date generated</td><td>: {{ $generatedAt->format('j F Y, H:i') }} WIB</td></tr>
    </table>
    <div class="rule"></div>

    <h2>1. Summary</h2>
    @if ($allTime)
        <p>
            As of the date of this report, the creator has published {{ $n($totals['posts']) }} {{ Str::plural('post', $totals['posts']) }},
            which together received {{ $n($totals['views']) }} {{ Str::plural('view', $totals['views']) }} and {{ $n($totals['comments']) }} {{ Str::plural('comment', $totals['comments']) }}.
            The channel has {{ $n($totals['subscribers']) }} {{ Str::plural('subscriber', $totals['subscribers']) }}.
        </p>
    @else
        <p>
            During the reporting period, the creator published {{ $n($totals['posts']) }} new {{ Str::plural('post', $totals['posts']) }}.
            The creator's posts received {{ $n($totals['views']) }} {{ Str::plural('view', $totals['views']) }} and {{ $n($totals['comments']) }} {{ Str::plural('comment', $totals['comments']) }},
            and the channel gained {{ $n($totals['subscribers']) }} new {{ Str::plural('subscriber', $totals['subscribers']) }}.
        </p>
    @endif
    <table class="data" style="width: 60%">
        <thead><tr><th>Metric</th><th class="r">Value</th></tr></thead>
        <tbody>
            <tr><td>{{ $allTime ? 'Posts published' : 'New posts published' }}</td><td class="r">{{ $n($totals['posts']) }}</td></tr>
            <tr><td>Total views</td><td class="r">{{ $n($totals['views']) }}</td></tr>
            <tr><td>Average views per post</td><td class="r">{{ number_format($avg, 1) }}</td></tr>
            <tr><td>Upvotes</td><td class="r">{{ $n($totals['upvotes']) }}</td></tr>
            <tr><td>Downvotes</td><td class="r">{{ $n($totals['downvotes']) }}</td></tr>
            <tr><td>Net vote score</td><td class="r">{{ $signed($totals['score']) }}</td></tr>
            <tr><td>Comments received</td><td class="r">{{ $n($totals['comments']) }}</td></tr>
            <tr><td>{{ $allTime ? 'Subscribers' : 'New subscribers' }}</td><td class="r">{{ $n($totals['subscribers']) }}</td></tr>
        </tbody>
    </table>
    <p class="caption">Table 1. Channel totals{{ $allTime ? '' : ' for the reporting period' }}.</p>

    @if ($posts->isEmpty() && ! $allTime)
        <p>No activity was recorded during the reporting period.</p>
    @endif

    @if ($posts->isNotEmpty())
        <h2>2. Performance by Topic</h2>
        <table class="data">
            <thead><tr><th>Topic</th><th class="r">Posts</th><th class="r">Views</th><th class="r">Share of views</th><th class="r">Net score</th></tr></thead>
            <tbody>
                @foreach ($byTopic as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td class="r">{{ $n($row['posts']) }}</td>
                        <td class="r">{{ $n($row['views']) }}</td>
                        <td class="r">{{ $share($row['views']) }}</td>
                        <td class="r">{{ $signed($row['score']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr>
                <td>Total</td>
                <td class="r">{{ $n($totals['posts']) }}</td>
                <td class="r">{{ $n($totals['views']) }}</td>
                <td class="r">{{ $totals['views'] > 0 ? '100.0%' : '0.0%' }}</td>
                <td class="r">{{ $signed($totals['score']) }}</td>
            </tr></tfoot>
        </table>
        <p class="caption">Table 2. Posts, views and net score per topic, ordered by views.</p>

        <h2>3. Post Details</h2>
        <table class="data">
            <thead><tr>
                <th>No.</th><th>Title</th><th>Type</th><th>Topic</th><th>Published</th>
                <th class="r">Views</th><th class="r">Up</th><th class="r">Down</th><th class="r">Score</th><th class="r">Comments</th>
            </tr></thead>
            <tbody>
                @foreach ($posts as $i => $post)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $post->title }}</td>
                        <td>{{ ucfirst($post->media_type) }}</td>
                        <td>{{ $post->topicInfo()['label'] ?? 'No topic' }}</td>
                        <td style="white-space: nowrap">{{ $wib($post->created_at)->format('d/m/Y') }}</td>
                        <td class="r">{{ $n($post->report_views) }}</td>
                        <td class="r">{{ $n($post->likes_count) }}</td>
                        <td class="r">{{ $n($post->dislikes_count) }}</td>
                        <td class="r">{{ $signed($post->score()) }}</td>
                        <td class="r">{{ $n($post->comments_count) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr>
                <td></td><td colspan="4">Total</td>
                <td class="r">{{ $n($totals['views']) }}</td>
                <td class="r">{{ $n($totals['upvotes']) }}</td>
                <td class="r">{{ $n($totals['downvotes']) }}</td>
                <td class="r">{{ $signed($totals['score']) }}</td>
                <td class="r">{{ $n($totals['comments']) }}</td>
            </tr></tfoot>
        </table>
        <p class="caption">Table 3. {{ $allTime ? 'All published posts' : 'Posts published or active during the reporting period' }}, ordered by views.</p>
    @endif

    <div class="keep">
    <h2>{{ $posts->isNotEmpty() ? '4' : '2' }}. Notes</h2>
    <ol class="notes">
        <li>A view is counted once per post for each browser session.</li>
        <li>Net vote score is the number of upvotes minus the number of downvotes.</li>
        <li>Share of views is a topic's views divided by total views, rounded to one decimal place.</li>
        <li>For a time period, views, votes, comments and new subscribers are counted only when dated within that period. A vote is dated by when it was last cast or changed.</li>
        <li>Views recorded before dated view tracking was introduced are included only in all-time figures.</li>
        <li>All times are Western Indonesian Time (WIB, UTC+7).</li>
        <li>All figures reflect the state of the platform at the time of generation and are not adjusted afterwards.</li>
    </ol>
    </div>
</body>
</html>
