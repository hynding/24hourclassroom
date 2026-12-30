<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\Follow;
use App\Support\AdminMetrics;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** Silent to both: a remedy for a mistaken follow (for harassment, deactivate). */
final class RemoveFollow implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var Follow $record */
        $record->delete();
        Log::info('Admin removed a follow', ['admin_id' => $user->getAuthIdentifier(), 'follower_id' => $record->follower_id, 'followed_id' => $record->followed_id]);
        Cache::forget(AdminMetrics::CACHE_KEY);

        return 'Follow removed.';
    }
}
