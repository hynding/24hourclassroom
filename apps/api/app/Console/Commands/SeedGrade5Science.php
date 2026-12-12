<?php

namespace App\Console\Commands;

use Database\Seeders\Grade5ScienceSeeder;

/** Seed (or re-seed in place) the Grade 5 Science course. See SeedCurriculum. */
class SeedGrade5Science extends SeedCurriculum
{
    protected $signature = 'course:seed-grade-5-science'.self::OPTIONS;

    protected $description = 'Seed the Grade 5 Science course, owned by an existing teacher or by the demo account';

    protected function seeder(): string
    {
        return Grade5ScienceSeeder::class;
    }
}
