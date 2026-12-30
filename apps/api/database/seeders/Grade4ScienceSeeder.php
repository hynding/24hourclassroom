<?php

namespace Database\Seeders;

use Database\Seeders\Curriculum\CurriculumSeeder;

/**
 * The Grade 4 Science course: database/seeders/data/grade-4-science, original
 * writing with facts from U.S. government sources. Its topic codes are NGSS
 * Grade 4 performance expectations, so every test and material is tagged.
 *
 *   php artisan db:seed --class=Grade4ScienceSeeder             (demo accounts)
 *   php artisan course:seed-grade-4-science --teacher=EMAIL     (your own account)
 */
class Grade4ScienceSeeder extends CurriculumSeeder
{
    /** course.yaml's `slug`: the course row's slug and every item's slug prefix. */
    public const COURSE_SLUG = 'g4sci';

    public static function defaultDir(): string
    {
        return database_path('seeders/data/grade-4-science');
    }
}
