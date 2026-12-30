<?php

namespace App\Console\Commands;

use Database\Seeders\Grade3ScienceSeeder;

/** Seed (or re-seed in place) the Grade 3 Science course. See SeedCurriculum. */
class SeedGrade3Science extends SeedCurriculum
{
    protected $signature = 'course:seed-grade-3-science'.self::OPTIONS;

    protected $description = 'Seed the Grade 3 Science course, owned by an existing teacher or by the demo account';

    protected function seeder(): string
    {
        return Grade3ScienceSeeder::class;
    }
}
