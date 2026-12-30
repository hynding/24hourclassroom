<?php

namespace App\Console\Commands;

use Database\Seeders\Grade3ReadingSeeder;

/** Seed (or re-seed in place) the Grade 3 Reading course. See SeedCurriculum. */
class SeedGrade3Reading extends SeedCurriculum
{
    protected $signature = 'course:seed-grade-3-reading'.self::OPTIONS;

    protected $description = 'Seed the Grade 3 Reading course, owned by an existing teacher or by the demo account';

    protected function seeder(): string
    {
        return Grade3ReadingSeeder::class;
    }
}
