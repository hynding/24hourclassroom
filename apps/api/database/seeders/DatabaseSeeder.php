<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Re-runnable: the demo user is
     * looked up by email, and the course seeders update in place.
     */
    public function run(): void
    {
        // The factory's own random email is in raw(); name it here too, or
        // firstOrCreate's array_merge lets the random one win on create.
        User::firstOrCreate(
            ['email' => 'test@example.com'],
            User::factory()->raw(['name' => 'Test User', 'email' => 'test@example.com']),
        );

        $this->call([
            ApBiologySeeder::class,
            ApUsHistorySeeder::class,
            ApLiteratureSeeder::class,
            ApEnglishLanguageSeeder::class,
            Algebra1Seeder::class,
            GeometrySeeder::class,
            Algebra2Seeder::class,
            PrecalculusSeeder::class,
            TrigonometrySeeder::class,
            ApCalculusAbSeeder::class,
            // Builds on AB: reuses its rows, so it runs after it (and re-seeds it in place).
            ApCalculusBcSeeder::class,
            ApStatisticsSeeder::class,
            ApPhysics1Seeder::class,
            ApPsychologySeeder::class,
            KindergartenMathSeeder::class,
            Grade1MathSeeder::class,
            Grade2MathSeeder::class,
            Grade3MathSeeder::class,
            Grade4MathSeeder::class,
            Grade5MathSeeder::class,
            Grade3ReadingSeeder::class,
            Grade3ScienceSeeder::class,
            Grade4ReadingSeeder::class,
            Grade4ScienceSeeder::class,
            Grade5ReadingSeeder::class,
            Grade5ScienceSeeder::class,
            Grade6MathSeeder::class,
            Grade7MathSeeder::class,
            Grade8MathSeeder::class,
            Grade7ScienceSeeder::class,
            Grade6ScienceSeeder::class,
            BiologySeeder::class,
            Grade8ScienceSeeder::class,
            ChemistrySeeder::class,
            ApChemistrySeeder::class,
            ApWorldHistorySeeder::class,
        ]);
    }
}
