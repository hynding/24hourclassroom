<?php

namespace App\Console\Commands;

use Database\Seeders\Grade7ScienceSeeder;

/** Seed (or re-seed in place) the Grade 7 Science course. See SeedCurriculum. */
class SeedGrade7Science extends SeedCurriculum
{
    protected $signature = 'course:seed-grade-7-science'.self::OPTIONS;

    protected $description = 'Seed the Grade 7 Science course, owned by an existing teacher or by the demo account';

    protected function seeder(): string
    {
        return Grade7ScienceSeeder::class;
    }
}
