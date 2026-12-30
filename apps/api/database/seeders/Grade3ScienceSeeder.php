<?php

namespace Database\Seeders;

use Database\Seeders\Curriculum\CurriculumSeeder;

/**
 * The Grade 3 Science course: database/seeders/data/grade-3-science, original
 * writing with facts from U.S. government sources. Its topic codes are NGSS
 * Grade 3 performance expectations, so every test and material is tagged.
 *
 *   php artisan db:seed --class=Grade3ScienceSeeder             (demo accounts)
 *   php artisan course:seed-grade-3-science --teacher=EMAIL     (your own account)
 */
class Grade3ScienceSeeder extends CurriculumSeeder
{
    /** course.yaml's `slug`: the course row's slug and every item's slug prefix. */
    public const COURSE_SLUG = 'g3sci';

    public static function defaultDir(): string
    {
        return database_path('seeders/data/grade-3-science');
    }
}
