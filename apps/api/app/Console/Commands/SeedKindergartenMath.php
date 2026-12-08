<?php

namespace App\Console\Commands;

use Database\Seeders\KindergartenMathSeeder;

/** Seed (or re-seed in place) the Kindergarten Math course. See SeedCurriculum. */
class SeedKindergartenMath extends SeedCurriculum
{
    protected $signature = 'course:seed-kindergarten-math'.self::OPTIONS;

    protected $description = 'Seed the Kindergarten Math course, owned by an existing teacher or by the demo account';

    protected function seeder(): string
    {
        return KindergartenMathSeeder::class;
    }
}
