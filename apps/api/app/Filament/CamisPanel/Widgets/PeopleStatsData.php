<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Widgets;

use App\Filament\CamisPanel\Contracts\StatsData;
use App\Support\AdminMetrics;
use App\Support\Registration;

// Ring 2 widget data — hand-written. camis seeds this once and never overwrites it.
/** The old dashboard's people block, from the same cached AdminMetrics. */
final class PeopleStatsData implements StatsData
{
    public function stats(): array
    {
        $people = AdminMetrics::build()['people'];
        $roles = collect($people['by_role'])->map(fn (int $count, string $role): string => "{$count} {$role}")->implode(', ');

        return [
            ['label' => 'Accounts', 'value' => array_sum($people['by_role']), 'description' => $roles],
            ['label' => 'Verified', 'value' => "{$people['verified_percentage']}%", 'description' => "{$people['unverified_7d_plus']} unverified for over a week"],
            ['label' => 'New', 'value' => $people['new_7d'], 'description' => "this week; {$people['new_30d']} in 30 days"],
            ['label' => 'Follows and connections', 'value' => $people['follows'] + $people['connections'], 'description' => "{$people['follows']} follows, {$people['connections']} connections"],
            ['label' => 'Registration', 'value' => Registration::isOpen() ? 'Open' : 'Closed'],
        ];
    }
}
