<?php

namespace App\Console\Commands;

use Database\Seeders\Grade6MathSeeder;

/** Seed (or re-seed in place) the Grade 6 Math course. See SeedCurriculum. */
class SeedGrade6Math extends SeedCurriculum
{
    protected $signature = 'course:seed-grade-6-math'.self::OPTIONS;

    protected $description = 'Seed the Grade 6 Math course, owned by an existing teacher or by the demo account';

    protected function seeder(): string
    {
        return Grade6MathSeeder::class;
    }
}
