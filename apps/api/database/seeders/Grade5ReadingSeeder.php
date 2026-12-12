<?php

namespace Database\Seeders;

use Database\Seeders\Curriculum\CurriculumSeeder;

/**
 * The Grade 5 Reading course: database/seeders/data/grade-5-reading, original
 * writing around public-domain stories, fables and poems (published before
 * 1931). Its topic codes are Common Core ELA Grade 5 standards, so every test
 * and material is tagged.
 *
 *   php artisan db:seed --class=Grade5ReadingSeeder             (demo accounts)
 *   php artisan course:seed-grade-5-reading --teacher=EMAIL     (your own account)
 */
class Grade5ReadingSeeder extends CurriculumSeeder
{
    /** course.yaml's `slug`: the course row's slug and every item's slug prefix. */
    public const COURSE_SLUG = 'g5read';

    public static function defaultDir(): string
    {
        return database_path('seeders/data/grade-5-reading');
    }
}
