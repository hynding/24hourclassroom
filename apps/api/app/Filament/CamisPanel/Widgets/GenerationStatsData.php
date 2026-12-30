<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Widgets;

use App\Filament\CamisPanel\Contracts\StatsData;
use App\Support\AdminMetrics;

// Ring 2 widget data — hand-written. camis seeds this once and never overwrites it.
/** Live runs, cost and leftovers, as the old dashboard. */
final class GenerationStatsData implements StatsData
{
    public function stats(): array
    {
        $g = AdminMetrics::build()['generations'];
        $money = fn (array $cost): string => '$'.number_format($cost['cents'] / 100, 2).($cost['unpriced'] > 0 ? " (+{$cost['unpriced']} unpriced)" : '');

        return [
            ['label' => 'Live generations', 'value' => $g['live'], 'description' => collect($g['by_status'])->filter()->map(fn (int $n, string $s): string => "{$n} {$s}")->implode(', ') ?: 'none yet'],
            ['label' => 'Cost, 30 days', 'value' => $money($g['cost_30d']), 'description' => 'all time '.$money($g['cost_all'])],
            ['label' => 'With leftovers', 'value' => $g['leftovers']],
        ];
    }
}
