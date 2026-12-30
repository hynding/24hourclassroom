<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Filters;

use App\Enums\CommentTarget;
use App\Filament\CamisPanel\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;

// Ring 2 list filter — hand-written. camis seeds this once and never overwrites it.
/** Comments on one kind of target: each kind is its own nullable foreign key. */
final class CommentTargetFilter implements ListFilter
{
    public function apply(Builder $query, mixed $value): Builder
    {
        $target = is_string($value) ? CommentTarget::tryFrom($value) : null;

        return $target === null ? $query : $query->whereNotNull($target->column());
    }
}
