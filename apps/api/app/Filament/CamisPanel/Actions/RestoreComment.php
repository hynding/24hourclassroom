<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Filament\CamisPanel\ActionRefused;
use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\Comment;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/**
 * Undoes a delete: the comment and the replies deleted with it (same second or later; a reply
 * deleted on its own earlier stays deleted). A reply under a deleted comment cannot come back alone.
 */
final class RestoreComment implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var Comment $record */
        if (! $record->trashed()) {
            return 'Not deleted.';
        }
        if ($record->parent()->withTrashed()->first()?->trashed()) {
            throw new ActionRefused('Restore the comment it replies to first.');
        }
        DB::transaction(function () use ($record) {
            Comment::onlyTrashed()
                ->where('parent_id', $record->id)
                ->where('deleted_at', '>=', $record->deleted_at)
                ->update(['deleted_at' => null]);
            $record->restore();
        });

        return 'Comment restored.';
    }
}
