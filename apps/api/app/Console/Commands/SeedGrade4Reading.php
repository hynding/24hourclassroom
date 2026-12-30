<?php

namespace App\Console\Commands;

use Database\Seeders\Grade4ReadingSeeder;

/** Seed (or re-seed in place) the Grade 4 Reading course. See SeedCurriculum. */
class SeedGrade4Reading extends SeedCurriculum
{
    protected $signature = 'course:seed-grade-4-reading'.self::OPTIONS;

    protected $description = 'Seed the Grade 4 Reading course, owned by an existing teacher or by the demo account';

    protected function seeder(): string
    {
        return Grade4ReadingSeeder::class;
    }
}
