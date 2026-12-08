<?php

namespace Database\Seeders;

use Database\Seeders\Curriculum\CurriculumSeeder;

/**
 * The Kindergarten Math course: database/seeders/data/kindergarten-math, adapted from
 * IM K-5 Math (first edition, CC BY 4.0), Kindergarten. Its topic codes are
 * Common Core Kindergarten standards, so every test and material is tagged.
 *
 *   php artisan db:seed --class=KindergartenMathSeeder             (demo accounts)
 *   php artisan course:seed-kindergarten-math --teacher=EMAIL     (your own account)
 */
class KindergartenMathSeeder extends CurriculumSeeder
{
    /** course.yaml's `slug`: the course row's slug and every item's slug prefix. */
    public const COURSE_SLUG = 'kmath';

    public static function defaultDir(): string
    {
        return database_path('seeders/data/kindergarten-math');
    }
}
