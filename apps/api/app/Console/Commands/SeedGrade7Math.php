<?php

namespace App\Console\Commands;

use Database\Seeders\Grade7MathSeeder;

/** Seed (or re-seed in place) the Grade 7 Math course. See SeedCurriculum. */
class SeedGrade7Math extends SeedCurriculum
{
    protected $signature = 'course:seed-grade-7-math'.self::OPTIONS;

    protected $description = 'Seed the Grade 7 Math course, owned by an existing teacher or by the demo account';

    protected function seeder(): string
    {
        return Grade7MathSeeder::class;
    }
}
