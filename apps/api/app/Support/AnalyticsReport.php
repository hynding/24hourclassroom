<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\Course;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The analytics report /admin/analytics and the panel's Analytics page show:
 * daily counters (Metrics) over the last `days` days, and sign-ups read from
 * users. Nothing in it names a person.
 */
final class AnalyticsReport
{
    public const RANGES = [7, 30, 90];

    /** A range the report offers: one of RANGES, else 30. */
    public static function days(mixed $asked): int
    {
        return in_array((int) $asked, self::RANGES, true) ? (int) $asked : 30;
    }

    /** @return array<string, mixed> */
    public static function build(int $days): array
    {
        $today = CarbonImmutable::today();
        $from = $today->subDays($days - 1);

        $metrics = fn (string $metric) => DB::table('daily_metrics')
            ->where('metric', $metric)->whereBetween('day', [$from->toDateString(), $today->toDateString()]);
        $top = fn (string $metric, int $limit) => $metrics($metric)
            ->groupBy('dim')->selectRaw('dim, SUM(count) as total')->orderByDesc('total')->orderBy('dim')->limit($limit)
            ->get()->map(fn ($r) => ['key' => $r->dim, 'count' => (int) $r->total])->all();
        $byDay = fn (string $metric) => $metrics($metric)->groupBy('day')->selectRaw('day, SUM(count) as total')->pluck('total', 'day');

        $signups = User::query()->whereIn('role', Role::selfAssignableValues())
            ->where('created_at', '>=', $from->startOfDay());
        $signupsByDay = (clone $signups)->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupBy('day')->pluck('total', 'day');

        $views = $byDay(Metrics::VIEW);
        $visits = $byDay(Metrics::VISIT);
        $daily = [];
        for ($d = $from; $d->lte($today); $d = $d->addDay()) {
            $key = $d->toDateString();
            $daily[] = ['day' => $key, 'views' => (int) ($views[$key] ?? 0), 'visits' => (int) ($visits[$key] ?? 0), 'signups' => (int) ($signupsByDay[$key] ?? 0)];
        }

        return [
            'days' => $days,
            'ranges' => self::RANGES,
            'spa_origin' => FrontendRedirect::spaOrigin(),
            'totals' => [
                'views' => (int) $metrics(Metrics::VIEW)->sum('count'),
                'visits' => (int) $metrics(Metrics::VISIT)->sum('count'),
                'signups' => (clone $signups)->count(),
                'practice_checks' => (int) $metrics(Metrics::PRACTICE_CHECK)->sum('count'),
                'branches' => (int) $metrics(Metrics::BRANCH)->sum('count'),
            ],
            'daily' => $daily,
            'pages' => $top(Metrics::VIEW, 25),
            'referrers' => $top(Metrics::REFERRER, 15),
            'sources' => $top(Metrics::SOURCE, 15),
            'visitors' => $top(Metrics::VISITOR, 10),
            'signups_by_role' => (clone $signups)->selectRaw('role, COUNT(*) as total')->groupBy('role')->orderByDesc('total')
                ->get()->map(fn ($r) => ['key' => $r->role instanceof Role ? $r->role->value : (string) $r->role, 'count' => (int) $r->total])->all(),
            'courses' => self::courses($metrics),
        ];
    }


    /**
     * Per course: page views (any of its addresses), finished practice runs
     * and branches, the 25 most viewed first.
     *
     * @param  callable(string): \Illuminate\Database\Query\Builder  $metrics
     * @return list<array<string, mixed>>
     */
    private static function courses(callable $metrics): array
    {
        /** @var Collection<string, array<string, int>> $rows */
        $rows = collect();
        foreach ([Metrics::COURSE_VIEW => 'views', Metrics::PRACTICE_CHECK => 'practice_checks', Metrics::BRANCH => 'branches'] as $metric => $field) {
            foreach ($metrics($metric)->groupBy('dim')->selectRaw('dim, SUM(count) as total')->get() as $r) {
                $rows[$r->dim] = [...($rows[$r->dim] ?? ['views' => 0, 'practice_checks' => 0, 'branches' => 0]), $field => (int) $r->total];
            }
        }
        $rows = $rows->sortByDesc(fn ($r) => [$r['views'], $r['practice_checks']])->take(25);
        $courses = Course::query()->with('author:id,name')->whereIn('id', $rows->keys()->map(fn ($k) => (int) $k))->get()->keyBy('id');

        return $rows->map(fn ($r, $id) => [
            'id' => (int) $id,
            // A course deleted since keeps its counters until they are pruned.
            'title' => $courses->get((int) $id)?->title ?? 'Deleted course',
            'author' => $courses->get((int) $id)?->author?->name,
            'public' => (bool) $courses->get((int) $id)?->isPublic(),
        ] + $r)->values()->all();
    }
}
