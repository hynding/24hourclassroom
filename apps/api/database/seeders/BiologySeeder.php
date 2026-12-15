<?php

namespace Database\Seeders;

use Database\Seeders\Curriculum\CurriculumSeeder;

/**
 * The Biology course: database/seeders/data/biology, original
 * writing with facts from U.S. government sources. Its topic codes are NGSS
 * high-school performance expectations, so every test and material is tagged.
 *
 *   php artisan db:seed --class=BiologySeeder             (demo accounts)
 *   php artisan course:seed-biology --teacher=EMAIL     (your own account)
 */
class BiologySeeder extends CurriculumSeeder
{
    /** course.yaml's `slug`: the course row's slug and every item's slug prefix. */
    public const COURSE_SLUG = 'bio';

    public static function defaultDir(): string
    {
        return database_path('seeders/data/biology');
    }
}
