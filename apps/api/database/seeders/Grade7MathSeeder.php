<?php

namespace Database\Seeders;

use Database\Seeders\Curriculum\CurriculumSeeder;

/**
 * The Grade 7 Math course: database/seeders/data/grade-7-math, adapted from
 * IM 6-8 Math (first edition, CC BY 4.0), Grade 7. Its topic codes are
 * Common Core Grade 7 standards, so every test and material is tagged.
 *
 *   php artisan db:seed --class=Grade7MathSeeder             (demo accounts)
 *   php artisan course:seed-grade-7-math --teacher=EMAIL     (your own account)
 */
class Grade7MathSeeder extends CurriculumSeeder
{
    /** course.yaml's `slug`: the course row's slug and every item's slug prefix. */
    public const COURSE_SLUG = 'g7math';

    public static function defaultDir(): string
    {
        return database_path('seeders/data/grade-7-math');
    }
}
