<?php

namespace App\Console\Commands;

use Database\Seeders\Grade5ReadingSeeder;

/** Seed (or re-seed in place) the Grade 5 Reading course. See SeedCurriculum. */
class SeedGrade5Reading extends SeedCurriculum
{
    protected $signature = 'course:seed-grade-5-reading'.self::OPTIONS;

    protected $description = 'Seed the Grade 5 Reading course, owned by an existing teacher or by the demo account';

    protected function seeder(): string
    {
        return Grade5ReadingSeeder::class;
    }
}
