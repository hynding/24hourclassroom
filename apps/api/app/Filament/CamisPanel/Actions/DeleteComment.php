<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\Comment;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** Soft, with its replies, exactly as the API's delete. */
final class DeleteComment implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var Comment $record */
        if ($record->trashed()) {
            return 'Already deleted.';
        }
        DB::transaction(function () use ($record) {
            $record->replies()->update(['deleted_at' => now()]);
            $record->delete();
        });

        return 'Comment deleted.';
    }
}
