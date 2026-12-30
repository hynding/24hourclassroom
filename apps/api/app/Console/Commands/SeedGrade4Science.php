<?php

namespace App\Console\Commands;

use Database\Seeders\Grade4ScienceSeeder;

/** Seed (or re-seed in place) the Grade 4 Science course. See SeedCurriculum. */
class SeedGrade4Science extends SeedCurriculum
{
    protected $signature = 'course:seed-grade-4-science'.self::OPTIONS;

    protected $description = 'Seed the Grade 4 Science course, owned by an existing teacher or by the demo account';

    protected function seeder(): string
    {
        return Grade4ScienceSeeder::class;
    }
}
