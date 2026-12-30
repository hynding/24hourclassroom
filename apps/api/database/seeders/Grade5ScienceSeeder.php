<?php

namespace Database\Seeders;

use Database\Seeders\Curriculum\CurriculumSeeder;

/**
 * The Grade 5 Science course: database/seeders/data/grade-5-science, original
 * writing with facts from U.S. government sources. Its topic codes are NGSS
 * Grade 5 performance expectations, so every test and material is tagged.
 *
 *   php artisan db:seed --class=Grade5ScienceSeeder             (demo accounts)
 *   php artisan course:seed-grade-5-science --teacher=EMAIL     (your own account)
 */
class Grade5ScienceSeeder extends CurriculumSeeder
{
    /** course.yaml's `slug`: the course row's slug and every item's slug prefix. */
    public const COURSE_SLUG = 'g5sci';

    public static function defaultDir(): string
    {
        return database_path('seeders/data/grade-5-science');
    }
}
