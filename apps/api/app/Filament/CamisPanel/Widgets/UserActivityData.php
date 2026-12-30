<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Widgets;

use App\Filament\CamisPanel\Contracts\RecordStatsData;
use App\Models\User;
use App\Support\AdminUserPayload;
use Illuminate\Database\Eloquent\Model;

// Ring 2 widget data — hand-written. camis seeds this once and never overwrites it.
/** The old user page's Activity block: the same counts, from AdminUserPayload. */
final class UserActivityData implements RecordStatsData
{
    public function stats(Model $record): array
    {
        /** @var User $record */
        $counts = AdminUserPayload::counts($record);
        $stats = [];
        foreach ($counts['tests'] as $visibility => $n) {
            $stats[] = ['label' => "Tests, {$visibility}", 'value' => $n];
        }
        foreach ($counts['materials'] as $visibility => $n) {
            $stats[] = ['label' => "Materials, {$visibility}", 'value' => $n];
        }

        return [
            ...$stats,
            ['label' => 'Generations, live / total', 'value' => "{$counts['generations_live']} / {$counts['generations_total']}"],
            ['label' => 'Attempts taken', 'value' => $counts['attempts_taken']],
            ['label' => 'Attempts received', 'value' => $counts['attempts_received'], 'description' => "Other students' attempts on this user's tests"],
            ['label' => 'Assignments', 'value' => $counts['assignments']],
            ['label' => 'Material shares out', 'value' => $counts['shares_out']],
            ['label' => 'MCP tokens', 'value' => $counts['tokens']],
        ];
    }
}
