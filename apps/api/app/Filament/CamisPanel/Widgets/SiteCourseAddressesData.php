<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Widgets;

use App\Enums\SlugKind;
use App\Enums\SlugStatus;
use App\Filament\CamisPanel\Contracts\RowsData;
use App\Models\UrlSlug;

// Ring 2 widget data — hand-written. camis seeds this once and never overwrites it.
/** Every /courses/<slug> that resolves: the current one and retired ones that still redirect. */
final class SiteCourseAddressesData implements RowsData
{
    public function rows(): array
    {
        return UrlSlug::with('course')
            ->where('kind', SlugKind::SiteCourse)
            ->whereIn('status', SlugStatus::resolving())
            ->orderBy('slug')
            ->get()
            ->map(fn (UrlSlug $slug): array => [
                'address' => "/courses/{$slug->slug}",
                'course' => $slug->course !== null ? "{$slug->course->title} (#{$slug->course->id})" : '(removed)',
                'status' => $slug->status->value,
            ])
            ->all();
    }
}
