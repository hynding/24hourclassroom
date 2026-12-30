<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Pages;

use App\Filament\CamisPanel\Contracts\PageData;
use App\Support\AnalyticsReport;

// Ring 2 page data — hand-written. camis seeds this once and never overwrites it.
/** The same report as /admin/analytics, over the range in ?days= (7, 30 or 90). */
final class AnalyticsData implements PageData
{
    public function data(array $query): array
    {
        return AnalyticsReport::build(AnalyticsReport::days($query['days'] ?? null));
    }
}
