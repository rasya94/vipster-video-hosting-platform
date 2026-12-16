<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Video;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    /** Report periods, shortest first. "all" is the default and needs no date range. */
    public const PERIODS = [
        'all' => 'All time',
        'today' => 'Today',
        'this-week' => 'This week',
        'last-7-days' => 'Last 7 days',
        'this-month' => 'This month',
        'last-30-days' => 'Last 30 days',
        '3-months' => 'Last 3 months',
        '6-months' => 'Last 6 months',
        'this-year' => 'This year',
        'last-year' => 'Last year',
        '3-years' => 'Last 3 years',
    ];

    /** "Today", "this week" etc. follow the users' clock (WIB); the database stores UTC. */
    private const TIMEZONE = 'Asia/Jakarta';

    /** Reports page: the signed-in creator's numbers, with simple bar charts. */
    public function index(Request $request)
    {
        return view('reports.index', $this->figures($request->user(), $this->period($request)));
    }

    /** The same numbers as a formal PDF report, downloaded. */
    public function download(Request $request)
    {
        $user = $request->user();
        $period = $this->period($request);

        $pdf = Pdf::loadView('reports.pdf', $this->figures($user, $period) + ['generatedAt' => now(self::TIMEZONE)])
            ->setPaper('a4')
            ->setOption('isFontSubsettingEnabled', true); // embed only the glyphs used: ~40 KB instead of ~850 KB

        return $pdf->download('vipster-report-'.Str::slug($user->name).'-'.$period.'-'.now(self::TIMEZONE)->format('Y-m-d').'.pdf');
    }

    private function period(Request $request): string
    {
        $period = $request->query('period', 'all');

        return isset(self::PERIODS[$period]) ? $period : 'all';
    }

    /** [start, end] in WIB for a period, or null for all time. */
    private function range(string $period): ?array
    {
        $now = CarbonImmutable::now(self::TIMEZONE);

        return match ($period) {
            'today' => [$now->startOfDay(), $now],
            'this-week' => [$now->startOfWeek(), $now],
            'last-7-days' => [$now->subDays(7), $now],
            'this-month' => [$now->startOfMonth(), $now],
            'last-30-days' => [$now->subDays(30), $now],
            '3-months' => [$now->subMonths(3), $now],
            '6-months' => [$now->subMonths(6), $now],
            'this-year' => [$now->startOfYear(), $now],
            'last-year' => [$now->subYear()->startOfYear(), $now->subYear()->endOfYear()],
            '3-years' => [$now->subYears(3), $now],
            default => null,
        };
    }

    /** Totals, per-topic rows and per-post rows for a period, shared by the page and the PDF. */
    private function figures(User $user, string $period): array
    {
        $range = $this->range($period);
        // Query bounds in the database's timezone (UTC).
        $between = $range ? array_map(fn ($d) => $d->setTimezone(config('app.timezone')), $range) : null;
        $in = fn ($q, $column = 'created_at') => $between ? $q->whereBetween($column, $between) : $q;

        $posts = $user->videos()->with('user')->withCount([
            'comments' => fn ($q) => $in($q),
            // A vote counts in the period in which it was last cast or changed.
            'reactions as likes_count' => fn ($q) => $in($q->where('value', 1), 'updated_at'),
            'reactions as dislikes_count' => fn ($q) => $in($q->where('value', -1), 'updated_at'),
            'viewLogs as period_views' => fn ($q) => $in($q),
        ])->get();

        // All time uses the running total, which also holds views from before views were logged with a date.
        $posts->each(fn (Video $v) => $v->report_views = $range ? $v->period_views : $v->views);

        // In a period, list only posts published in it or with any activity in it.
        if ($between) {
            $posts = $posts->filter(fn (Video $v) => $v->created_at->between(...$between)
                || $v->report_views + $v->likes_count + $v->dislikes_count + $v->comments_count > 0);
        }
        $posts = $posts->sortByDesc('report_views')->values();

        $totals = [
            'posts' => $between ? $posts->filter(fn (Video $v) => $v->created_at->between(...$between))->count() : $posts->count(),
            'views' => $posts->sum('report_views'),
            'upvotes' => $posts->sum('likes_count'),
            'downvotes' => $posts->sum('dislikes_count'),
            'comments' => $posts->sum('comments_count'),
            'subscribers' => $between
                ? $user->subscribers()->wherePivotBetween('created_at', $between)->count()
                : $user->subscribers()->count(),
        ];
        $totals['score'] = $totals['upvotes'] - $totals['downvotes'];

        // Posts and views per topic, most viewed first; posts without a topic are grouped as "No topic".
        $byTopic = $posts->groupBy(fn (Video $v) => $v->topic ?? '')
            ->map(fn ($group, $slug) => [
                'info' => Video::TOPICS[$slug] ?? null,
                'label' => Video::TOPICS[$slug]['label'] ?? 'No topic',
                'posts' => $group->count(),
                'views' => $group->sum('report_views'),
                'score' => $group->sum(fn (Video $v) => $v->score()),
            ])
            ->sortByDesc('views')->values();

        return compact('user', 'posts', 'totals', 'byTopic', 'period', 'range') + ['periods' => self::PERIODS];
    }
}
