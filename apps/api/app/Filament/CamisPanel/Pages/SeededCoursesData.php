<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Pages;

use App\Filament\CamisPanel\Contracts\PageData;
use App\Support\CourseSeedDesk;

// Ring 2 page data — hand-written. camis seeds this once and never overwrites it.
/** Every seeded course, its state, the running or latest seed, and the teacher's file quota. */
final class SeededCoursesData implements PageData
{
    public function data(array $query): array
    {
        $teacher = $query['teacher'] ?? null;

        return app(CourseSeedDesk::class)->overview(is_string($teacher) ? $teacher : null);
    }
}
