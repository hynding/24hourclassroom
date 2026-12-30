<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Models\Course;
use App\Filament\CamisPanel\Contracts\AdminAction;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** The course only; its tests and materials are untouched. */
final class DeleteCourse implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var Course $record */
        $record->delete();

        return 'Course deleted.';
    }
}
