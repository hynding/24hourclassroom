<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Enums\Visibility;
use App\Models\Material;
use App\Notifications\MaterialModerated;
use App\Filament\CamisPanel\Contracts\AdminAction;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** As the old admin's unpublish: back to private, and the author is told. */
final class UnpublishMaterial implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var Material $record */
        if ($record->isPublic()) {
            $record->update(['visibility' => Visibility::Private]);
            $record->author->notify(new MaterialModerated($record));
        }

        return 'Material unpublished.';
    }
}
