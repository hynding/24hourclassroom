<?php

namespace App\Console\Commands;

use Database\Seeders\Grade8MathSeeder;

/** Seed (or re-seed in place) the Grade 8 Math course. See SeedCurriculum. */
class SeedGrade8Math extends SeedCurriculum
{
    protected $signature = 'course:seed-grade-8-math'.self::OPTIONS;

    protected $description = 'Seed the Grade 8 Math course, owned by an existing teacher or by the demo account';

    protected function seeder(): string
    {
        return Grade8MathSeeder::class;
    }
}
