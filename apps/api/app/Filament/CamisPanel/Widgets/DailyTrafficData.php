<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Widgets;

use App\Filament\CamisPanel\Contracts\ChartData;
use App\Support\AnalyticsReport;

// Ring 2 widget data — hand-written. camis seeds this once and never overwrites it.
/** The old analytics page's daily bars as lines: page views, visits and sign-ups per day. */
final class DailyTrafficData implements ChartData
{
    public function chart(?string $filter): array
    {
        $daily = AnalyticsReport::build(AnalyticsReport::days($filter))['daily'];
        // Each line its own colour: Filament would draw all three in the panel's primary colour.
        $series = fn (string $key, string $label, string $color): array => [
            'label' => $label,
            'data' => array_column($daily, $key),
            'borderColor' => $color,
            'backgroundColor' => $color,
        ];

        return [
            'labels' => array_column($daily, 'day'),
            'datasets' => [
                $series('views', 'Page views', '#2563eb'),
                $series('visits', 'Visits', '#059669'),
                $series('signups', 'Sign-ups', '#d97706'),
            ],
        ];
    }
}
