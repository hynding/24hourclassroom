<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Enums\CommentStatus;
use App\Enums\CommentTarget;
use App\Filament\CamisPanel\ActionRefused;
use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\Comment;
use App\Support\CommentNotifier;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** As the old admin's approve: a course discussion only, and an approved reply sends the notice held back for the person it answers. */
final class ApproveComment implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var Comment $record */
        if ($record->targetType() !== CommentTarget::Course || $record->trashed()) {
            throw new ActionRefused('Only a course discussion has approvals.');
        }
        if ($record->status !== CommentStatus::Approved) {
            $record->update(['status' => CommentStatus::Approved]);
            if ($record->parent_id !== null) {
                CommentNotifier::notify($record, $record->parent, CommentTarget::Course, $record->course, $record->author, toOwner: false);
            }
        }

        return 'Comment approved.';
    }
}
