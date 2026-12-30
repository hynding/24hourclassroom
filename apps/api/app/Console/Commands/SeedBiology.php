<?php

namespace App\Console\Commands;

use Database\Seeders\BiologySeeder;

/** Seed (or re-seed in place) the Biology course. See SeedCurriculum. */
class SeedBiology extends SeedCurriculum
{
    protected $signature = 'course:seed-biology'.self::OPTIONS;

    protected $description = 'Seed the Biology course, owned by an existing teacher or by the demo account';

    protected function seeder(): string
    {
        return BiologySeeder::class;
    }
}
