<?php

namespace Database\Seeders;

use Database\Seeders\Curriculum\CurriculumSeeder;

/**
 * The Grade 6 Math course: database/seeders/data/grade-6-math, adapted from
 * IM 6-8 Math (first edition, CC BY 4.0), Grade 6. Its topic codes are
 * Common Core Grade 6 standards, so every test and material is tagged.
 *
 *   php artisan db:seed --class=Grade6MathSeeder             (demo accounts)
 *   php artisan course:seed-grade-6-math --teacher=EMAIL     (your own account)
 */
class Grade6MathSeeder extends CurriculumSeeder
{
    /** course.yaml's `slug`: the course row's slug and every item's slug prefix. */
    public const COURSE_SLUG = 'g6math';

    public static function defaultDir(): string
    {
        return database_path('seeders/data/grade-6-math');
    }
}
