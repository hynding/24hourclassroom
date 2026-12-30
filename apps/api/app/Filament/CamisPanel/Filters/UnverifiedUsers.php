<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Filters;

use App\Filament\CamisPanel\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;

// Ring 2 list filter — hand-written. camis seeds this once and never overwrites it.
/** Accounts whose email is not verified. */
final class UnverifiedUsers implements ListFilter
{
    public function apply(Builder $query, mixed $value): Builder
    {
        return $query->whereNull('email_verified_at');
    }
}
