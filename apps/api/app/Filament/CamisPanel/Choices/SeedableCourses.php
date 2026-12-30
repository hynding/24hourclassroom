<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Choices;

use App\Filament\CamisPanel\Contracts\Choices;
use App\Support\CourseSeeds;

// Ring 2 choices — hand-written. camis seeds this once and never overwrites it.
/** Every course the seed commands can build, by its key, named by its title. */
final class SeedableCourses implements Choices
{
    public function __construct(private readonly CourseSeeds $seeds) {}

    public function options(): array
    {
        $options = [];
        foreach ($this->seeds->all() as $course) {
            $options[$course['key']] = $course['title'];
        }
        asort($options, SORT_NATURAL | SORT_FLAG_CASE);

        return $options;
    }
}
