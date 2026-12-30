<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Models\Test;
use App\Filament\CamisPanel\Contracts\AdminAction;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** The test with its questions, assignments and attempts (the foreign keys cascade). */
final class DeleteTest implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var Test $record */
        $record->delete();

        return 'Test deleted.';
    }
}
