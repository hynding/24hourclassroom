<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Widgets;

use App\Filament\CamisPanel\Contracts\RowsData;
use App\Support\AdminMetrics;

// Ring 2 widget data — hand-written. camis seeds this once and never overwrites it.
/** The ten newest accounts. */
final class RecentUsersData implements RowsData
{
    public function rows(): array
    {
        return array_map(fn (array $user): array => [
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'joined' => (string) $user['created_at'],
        ], AdminMetrics::build()['recent_users']);
    }
}
