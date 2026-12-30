<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\Connection;
use App\Support\AdminMetrics;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** A bare delete, as either party's own disconnect: no notification. */
final class RemoveConnection implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var Connection $record */
        $record->delete();
        Log::info('Admin removed a connection', ['admin_id' => $user->getAuthIdentifier(), 'requester_id' => $record->requester_id, 'addressee_id' => $record->addressee_id, 'status' => $record->status->value]);
        Cache::forget(AdminMetrics::CACHE_KEY);

        return 'Connection removed.';
    }
}
