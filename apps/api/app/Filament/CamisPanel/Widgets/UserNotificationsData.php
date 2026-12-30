<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Widgets;

use App\Filament\CamisPanel\Contracts\RecordRowsData;
use App\Models\User;
use App\Support\AdminUserPayload;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

// Ring 2 widget data — hand-written. camis seeds this once and never overwrites it.
/** The old user page's notifications: the newest the user received, as AdminUserPayload lists them. */
final class UserNotificationsData implements RecordRowsData
{
    public function rows(Model $record): array
    {
        /** @var User $record */
        $when = fn (?string $at): string => $at === null ? '' : CarbonImmutable::parse($at)->diffForHumans();

        return array_map(fn (array $n): array => [
            'type' => $n['type'],
            'message' => $n['message'] ?? '',
            'sent' => $when($n['created_at']),
            'read' => $n['read_at'] === null ? 'Unread' : $when($n['read_at']),
        ], AdminUserPayload::notifications($record));
    }
}
