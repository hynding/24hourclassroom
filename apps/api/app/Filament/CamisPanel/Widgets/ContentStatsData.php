<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Widgets;

use App\Enums\CommentStatus;
use App\Filament\CamisPanel\Contracts\StatsData;
use App\Models\Comment;
use App\Support\AdminMetrics;

// Ring 2 widget data — hand-written. camis seeds this once and never overwrites it.
/** Public and private tests and materials, and the comments waiting for approval. */
final class ContentStatsData implements StatsData
{
    public function stats(): array
    {
        $content = AdminMetrics::build()['content'];
        $line = fn (array $c): string => "{$c['private']} private; {$c['published_30d']} published in 30 days";

        return [
            ['label' => 'Public tests', 'value' => $content['tests']['public'], 'description' => $line($content['tests'])],
            ['label' => 'Public materials', 'value' => $content['materials']['public'], 'description' => $line($content['materials'])],
            // Live, not cached: an admin approving comments wants the number to move.
            ['label' => 'Comments awaiting approval', 'value' => Comment::where('status', CommentStatus::Pending)->count()],
        ];
    }
}
