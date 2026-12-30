<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Models\Material;
use App\Services\MaterialDeleter;
use App\Filament\CamisPanel\Contracts\AdminAction;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** The file on disk and its row, through the one path that removes materials. */
final class DeleteMaterial implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var Material $record */
        MaterialDeleter::delete($record);

        return 'Material deleted.';
    }
}
