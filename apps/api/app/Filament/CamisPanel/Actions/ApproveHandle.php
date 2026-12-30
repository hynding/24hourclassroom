<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\UrlSlug;
use App\Models\User;
use App\Support\Slugs;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** A teacher's pending /teachers/<handle>, through Slugs as the old admin. */
final class ApproveHandle implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var UrlSlug $record */
        /** @var User $user */
        Slugs::approveHandle($record, $user);

        return 'Address approved.';
    }
}
