<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Filters;

use App\Filament\CamisPanel\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;

// Ring 2 list filter — hand-written. camis seeds this once and never overwrites it.
/** Finished runs whose session or files were not cleaned up. */
final class GenerationsWithLeftovers implements ListFilter
{
    public function apply(Builder $query, mixed $value): Builder
    {
        /** @var Builder<\App\Models\Generation> $query */
        return $query->withLeftovers();
    }
}
