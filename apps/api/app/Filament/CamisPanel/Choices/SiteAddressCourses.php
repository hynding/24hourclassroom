<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Choices;

use App\Filament\CamisPanel\Contracts\Choices;
use App\Models\Course;

// Ring 2 choices — hand-written. camis seeds this once and never overwrites it.
/** Every course, by id, named by its title, its author and its id (titles repeat across teachers). */
final class SiteAddressCourses implements Choices
{
    public function options(): array
    {
        return Course::query()
            ->with('author:id,name')
            ->orderBy('title')
            ->orderBy('id')
            ->get(['id', 'title', 'user_id'])
            ->mapWithKeys(fn (Course $course): array => [
                $course->id => "{$course->title} ({$course->author?->name}, #{$course->id})",
            ])
            ->all();
    }
}
