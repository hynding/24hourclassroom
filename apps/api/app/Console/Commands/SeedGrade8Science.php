<?php

namespace App\Console\Commands;

use Database\Seeders\Grade8ScienceSeeder;

/** Seed (or re-seed in place) the Grade 8 Science course. See SeedCurriculum. */
class SeedGrade8Science extends SeedCurriculum
{
    protected $signature = 'course:seed-grade-8-science'.self::OPTIONS;

    protected $description = 'Seed the Grade 8 Science course, owned by an existing teacher or by the demo account';

    protected function seeder(): string
    {
        return Grade8ScienceSeeder::class;
    }
}
