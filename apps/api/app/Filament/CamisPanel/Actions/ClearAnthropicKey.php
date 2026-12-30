<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Ai\AnthropicKeyRemover;
use App\Filament\CamisPanel\ActionRefused;
use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\User;
use App\Notifications\IntegrationModerated;
use App\Support\AdminMessages;
use App\Support\AdminMetrics;
use App\Support\AdminTarget;
use App\Support\AdminUserPayload;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** Removes their Anthropic key, cancelling live runs, and tells them. */
final class ClearAnthropicKey implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var User $record */
        /** @var User $user */
        // The policy's condition, asked again through the app's own rule (never yourself, never an admin).
        if (! AdminTarget::isActionable($user, $record)) {
            throw new ActionRefused('This account cannot be changed here.');
        }
        // Before any teardown: on a keyless account it would still cancel every live run.
        if (! AdminUserPayload::hasKey($record)) {
            return AdminMessages::NO_KEY;
        }
        $result = app(AnthropicKeyRemover::class)->forUser($record);
        $record->notify(new IntegrationModerated);
        Log::info('Admin removed an Anthropic key', ['admin_id' => $user->getAuthIdentifier(), 'user_id' => $record->id, ...$result]);
        if ($result['cancelled'] > 0) {
            Cache::forget(AdminMetrics::CACHE_KEY);
        }

        return AdminMessages::keyRemoved($result['cancelled'], $result['skipped']) ?? 'Key removed.';
    }
}
