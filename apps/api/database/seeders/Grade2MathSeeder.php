<?php

namespace Database\Seeders;

use Database\Seeders\Curriculum\CurriculumSeeder;

/**
 * The Grade 2 Math course: database/seeders/data/grade-2-math, adapted from
 * IM K-5 Math (first edition, CC BY 4.0), Grade 2. Its topic codes are
 * Common Core Grade 2 standards, so every test and material is tagged.
 *
 *   php artisan db:seed --class=Grade2MathSeeder             (demo accounts)
 *   php artisan course:seed-grade-2-math --teacher=EMAIL     (your own account)
 */
class Grade2MathSeeder extends CurriculumSeeder
{
    /** course.yaml's `slug`: the course row's slug and every item's slug prefix. */
    public const COURSE_SLUG = 'g2math';

    public static function defaultDir(): string
    {
        return database_path('seeders/data/grade-2-math');
    }
}
