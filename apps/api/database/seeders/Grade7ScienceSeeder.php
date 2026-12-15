<?php

namespace Database\Seeders;

use Database\Seeders\Curriculum\CurriculumSeeder;

/**
 * The Grade 7 Science course: database/seeders/data/grade-7-science, original
 * writing with facts from U.S. government sources. Its topic codes are NGSS
 * middle-school performance expectations, so every test and material is tagged.
 *
 *   php artisan db:seed --class=Grade7ScienceSeeder             (demo accounts)
 *   php artisan course:seed-grade-7-science --teacher=EMAIL     (your own account)
 */
class Grade7ScienceSeeder extends CurriculumSeeder
{
    /** course.yaml's `slug`: the course row's slug and every item's slug prefix. */
    public const COURSE_SLUG = 'g7sci';

    public static function defaultDir(): string
    {
        return database_path('seeders/data/grade-7-science');
    }
}
