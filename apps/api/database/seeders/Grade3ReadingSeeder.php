<?php

namespace Database\Seeders;

use Database\Seeders\Curriculum\CurriculumSeeder;

/**
 * The Grade 3 Reading course: database/seeders/data/grade-3-reading, original
 * writing around public-domain stories, fables and poems (published before
 * 1931). Its topic codes are Common Core ELA Grade 3 standards, so every test
 * and material is tagged.
 *
 *   php artisan db:seed --class=Grade3ReadingSeeder             (demo accounts)
 *   php artisan course:seed-grade-3-reading --teacher=EMAIL     (your own account)
 */
class Grade3ReadingSeeder extends CurriculumSeeder
{
    /** course.yaml's `slug`: the course row's slug and every item's slug prefix. */
    public const COURSE_SLUG = 'g3read';

    public static function defaultDir(): string
    {
        return database_path('seeders/data/grade-3-reading');
    }
}
