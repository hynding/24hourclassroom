<?php

namespace App\Console\Commands;

use Database\Seeders\Grade1MathSeeder;

/** Seed (or re-seed in place) the Grade 1 Math course. See SeedCurriculum. */
class SeedGrade1Math extends SeedCurriculum
{
    protected $signature = 'course:seed-grade-1-math'.self::OPTIONS;

    protected $description = 'Seed the Grade 1 Math course, owned by an existing teacher or by the demo account';

    protected function seeder(): string
    {
        return Grade1MathSeeder::class;
    }
}
