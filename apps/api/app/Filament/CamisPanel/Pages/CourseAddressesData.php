<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Pages;

use App\Filament\CamisPanel\Contracts\PageData;

// Ring 2 page data — hand-written. camis seeds this once and never overwrites it.
final class CourseAddressesData implements PageData
{
    public function data(array $query): array
    {
        // TODO: gather what "CourseAddressesData" shows.
        return [];
    }
}
