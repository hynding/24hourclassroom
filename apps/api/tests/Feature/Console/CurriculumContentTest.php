<?php

use Database\Seeders\Algebra1Seeder;
use Database\Seeders\Algebra2Seeder;
use Database\Seeders\ApBiologySeeder;
use Database\Seeders\ApCalculusAbSeeder;
use Database\Seeders\ApCalculusBcSeeder;
use Database\Seeders\ApChemistrySeeder;
use Database\Seeders\ApEnglishLanguageSeeder;
use Database\Seeders\ApLiteratureSeeder;
use Database\Seeders\ApPhysics1Seeder;
use Database\Seeders\ApPsychologySeeder;
use Database\Seeders\ApStatisticsSeeder;
use Database\Seeders\ApUsHistorySeeder;
use Database\Seeders\ApWorldHistorySeeder;
use Database\Seeders\ChemistrySeeder;
use Database\Seeders\Curriculum\ContentLint;
use Database\Seeders\Curriculum\Course;
use Database\Seeders\GeometrySeeder;
use Database\Seeders\Grade3MathSeeder;
use Database\Seeders\Grade3ReadingSeeder;
use Database\Seeders\Grade4ReadingSeeder;
use Database\Seeders\Grade3ScienceSeeder;
use Database\Seeders\Grade4ScienceSeeder;
use Database\Seeders\Grade5ReadingSeeder;
use Database\Seeders\Grade5ScienceSeeder;
use Database\Seeders\Grade1MathSeeder;
use Database\Seeders\KindergartenMathSeeder;
use Database\Seeders\Grade2MathSeeder;
use Database\Seeders\Grade4MathSeeder;
use Database\Seeders\Grade5MathSeeder;
use Database\Seeders\Grade6MathSeeder;
use Database\Seeders\Grade7MathSeeder;
use Database\Seeders\BiologySeeder;
use Database\Seeders\Grade6ScienceSeeder;
use Database\Seeders\Grade7ScienceSeeder;
use Database\Seeders\Grade8MathSeeder;
use Database\Seeders\Grade8ScienceSeeder;
use Database\Seeders\PrecalculusSeeder;
use Database\Seeders\TrigonometrySeeder;

/**
 * The content lint for every seeded course under database/seeders/data.
 * The rules live in ContentLint (provenance, rationale quality, spiral
 * review, duplicates, attribution) so an author can run them on a draft;
 * here each one must come back empty for every course.
 */
dataset('seeded courses', [
    'AP Biology' => [ApBiologySeeder::class, ['units' => 8, 'topics' => ['1.1', '2.10', '3.5', '4.6', '5.5', '6.8', '7.12', '8.7'], 'email' => 'apbio@example.com', 'student' => 'apbio-student@example.com']],
    'AP U.S. History' => [ApUsHistorySeeder::class, ['units' => 9, 'topics' => ['1.7', '2.8', '3.13', '4.14', '5.12', '6.14', '7.15', '8.15', '9.7'], 'email' => 'apush@example.com', 'student' => 'apush-student@example.com']],
    // The math courses' topic codes are IM 9-12 lesson numbers; every unit has a lesson 1.
    'Algebra 1' => [Algebra1Seeder::class, ['units' => 7, 'topics' => ['1.1', '2.1', '3.1', '4.1', '5.1', '6.1', '7.1'], 'email' => 'algebra1@example.com', 'student' => 'algebra1-student@example.com']],
    'Geometry' => [GeometrySeeder::class, ['units' => 8, 'topics' => ['1.1', '2.1', '3.1', '4.1', '5.1', '6.1', '7.1', '8.1'], 'email' => 'geometry@example.com', 'student' => 'geometry-student@example.com']],
    'Chemistry' => [ChemistrySeeder::class, ['units' => 8, 'topics' => ['1.1', '2.1', '3.1', '4.1', '5.1', '6.1', '7.1', '8.1'], 'email' => 'chemistry@example.com', 'student' => 'chemistry-student@example.com']],
    'AP Chemistry' => [ApChemistrySeeder::class, ['units' => 9, 'topics' => ['1.8', '2.7', '3.13', '4.9', '5.11', '6.9', '7.14', '8.10', '9.10'], 'email' => 'apchem@example.com', 'student' => 'apchem-student@example.com']],
    'AP World History' => [ApWorldHistorySeeder::class, ['units' => 9, 'topics' => ['1.7', '2.7', '3.4', '4.8', '5.10', '6.8', '7.9', '8.9', '9.9'], 'email' => 'apworld@example.com', 'student' => 'apworld-student@example.com']],
    'Algebra 2' => [Algebra2Seeder::class, ['units' => 7, 'topics' => ['1.1', '2.1', '3.1', '4.1', '5.1', '6.1', '7.1'], 'email' => 'algebra2@example.com', 'student' => 'algebra2-student@example.com']],
    'Precalculus' => [PrecalculusSeeder::class, ['units' => 4, 'topics' => ['1.14', '2.15', '3.15', '4.14'], 'email' => 'precalc@example.com', 'student' => 'precalc-student@example.com']],
    // AB topics only: the CED's BC-only numbers (6.11-6.13, 7.5, 7.9) are skipped.
    'AP Calculus AB' => [ApCalculusAbSeeder::class, ['units' => 8, 'topics' => ['1.16', '2.10', '3.6', '4.7', '5.12', '6.14', '7.8', '8.12'], 'email' => 'apcalcab@example.com', 'student' => 'apcalcab-student@example.com']],
    // Builds on AB: reuse weeks put AB's rows in it; every CED topic, AB and BC.
    'AP Calculus BC' => [ApCalculusBcSeeder::class, ['units' => 10, 'topics' => ['1.16', '6.13', '7.9', '8.13', '9.9', '10.15'], 'email' => 'apcalcab@example.com', 'student' => 'apcalcbc-student@example.com']],
    // The redesigned course (fall 2026): five units, 55 topics.
    'AP Statistics' => [ApStatisticsSeeder::class, ['units' => 5, 'topics' => ['1.13', '2.12', '3.15', '4.10', '5.5'], 'email' => 'apstats@example.com', 'student' => 'apstats-student@example.com']],
    'AP Physics 1' => [ApPhysics1Seeder::class, ['units' => 8, 'topics' => ['1.5', '2.9', '3.5', '4.4', '5.6', '6.6', '7.4', '8.4'], 'email' => 'apphys1@example.com', 'student' => 'apphys1-student@example.com']],
    // The revised course (fall 2024): five units, 35 topics.
    'AP Psychology' => [ApPsychologySeeder::class, ['units' => 5, 'topics' => ['1.6', '2.8', '3.9', '4.7', '5.5'], 'email' => 'appsych@example.com', 'student' => 'appsych-student@example.com']],
    // Elementary: topic codes are CCSS Grade 3 standards (labels, lint sizes and standards tags in course.yaml).
    'Grade 3 Math' => [Grade3MathSeeder::class, ['units' => 8, 'topics' => ['3.MD.B.3', '3.MD.C.7', '3.NBT.A.2', '3.OA.C.7', '3.NF.A.3', '3.MD.A.1', '3.MD.D.8', '3.G.A.1'], 'email' => 'g3math@example.com', 'student' => 'g3math-student@example.com']],
    'Grade 5 Math' => [Grade5MathSeeder::class, ['units' => 8, 'topics' => ['5.MD.C.3', '5.NF.B.3', '5.NF.B.7', '5.NBT.B.6', '5.NBT.A.3', '5.NF.A.1', '5.G.A.1', '5.OA.B.3'], 'email' => 'g5math@example.com', 'student' => 'g5math-student@example.com']],
    'Grade 6 Math' => [Grade6MathSeeder::class, ['units' => 8, 'topics' => ['6.G.A.1', '6.RP.A.1', '6.RP.A.2', '6.NS.A.1', '6.NS.B.3', '6.EE.B.7', '6.NS.C.5', '6.SP.A.1'], 'email' => 'g6math@example.com', 'student' => 'g6math-student@example.com']],
    'Grade 7 Math' => [Grade7MathSeeder::class, ['units' => 8, 'topics' => ['7.G.A.1', '7.RP.A.2', '7.G.B.4', '7.RP.A.3', '7.NS.A.1', '7.EE.B.4', '7.G.B.5', '7.SP.C.5'], 'email' => 'g7math@example.com', 'student' => 'g7math-student@example.com']],
    'Grade 8 Math' => [Grade8MathSeeder::class, ['units' => 8, 'topics' => ['8.G.A.1', '8.G.A.4', '8.EE.B.5', '8.EE.C.7', '8.F.A.1', '8.SP.A.1', '8.EE.A.1', '8.G.B.6'], 'email' => 'g8math@example.com', 'student' => 'g8math-student@example.com']],
    'Kindergarten Math' => [KindergartenMathSeeder::class, ['units' => 8, 'topics' => ['K.CC.B.4', 'K.CC.C.7', 'K.G.A.2', 'K.OA.A.2', 'K.OA.A.4', 'K.NBT.A.1', 'K.MD.A.2', 'K.OA.A.5'], 'email' => 'kmath@example.com', 'student' => 'kmath-student@example.com']],
    'Grade 1 Math' => [Grade1MathSeeder::class, ['units' => 8, 'topics' => ['1.OA.C.6', '1.OA.A.1', '1.NBT.B.2', '1.NBT.C.4', '1.MD.A.2', '1.G.A.3', '1.MD.B.3', '1.MD.C.4'], 'email' => 'g1math@example.com', 'student' => 'g1math-student@example.com']],
    'Grade 2 Math' => [Grade2MathSeeder::class, ['units' => 9, 'topics' => ['2.OA.B.2', '2.NBT.B.5', '2.MD.A.1', '2.MD.B.6', '2.NBT.A.1', '2.G.A.3', '2.NBT.B.7', '2.OA.C.4'], 'email' => 'g2math@example.com', 'student' => 'g2math-student@example.com']],
    'Grade 4 Math' => [Grade4MathSeeder::class, ['units' => 9, 'topics' => ['4.OA.B.4', '4.NF.A.1', '4.NF.B.3', '4.NBT.B.4', '4.MD.A.1', '4.NBT.B.6', '4.MD.C.6', '4.G.A.3'], 'email' => 'g4math@example.com', 'student' => 'g4math-student@example.com']],
    // Reading: CCSS ELA Grade 3 codes, public-domain texts checked by the `texts` rule.
    'Grade 3 Reading' => [Grade3ReadingSeeder::class, ['units' => 8, 'topics' => ['RL.3.1', 'RI.3.2', 'RL.3.2', 'RI.3.3', 'RL.3.5', 'RI.3.9', 'RL.3.6', 'RF.3.3'], 'email' => 'g3read@example.com', 'student' => 'g3read-student@example.com']],
    'Grade 4 Reading' => [Grade4ReadingSeeder::class, ['units' => 8, 'topics' => ['RL.4.1', 'RI.4.2', 'RL.4.2', 'RI.4.5', 'RL.4.5', 'RI.4.6', 'RL.4.6', 'RF.4.3'], 'email' => 'g4read@example.com', 'student' => 'g4read-student@example.com']],
    // Science: NGSS Grade 3 performance expectations as standards.
    'Grade 3 Science' => [Grade3ScienceSeeder::class, ['units' => 8, 'topics' => ['3-PS2-1', '3-PS2-3', '3-LS1-1', '3-LS3-1', '3-LS2-1', '3-LS4-1', '3-ESS2-1', '3-5-ETS1-1'], 'email' => 'g3sci@example.com', 'student' => 'g3sci-student@example.com']],
    'Grade 4 Science' => [Grade4ScienceSeeder::class, ['units' => 8, 'topics' => ['4-PS3-1', '4-PS3-2', '4-ESS3-1', '4-PS4-1', '4-PS4-2', '4-LS1-1', '4-ESS2-1', '4-ESS3-2'], 'email' => 'g4sci@example.com', 'student' => 'g4sci-student@example.com']],
    'Grade 5 Science' => [Grade5ScienceSeeder::class, ['units' => 8, 'topics' => ['5-PS1-1', '5-PS1-3', '5-LS1-1', '5-LS2-1', '5-ESS2-1', '5-ESS3-1', '5-ESS1-2', '3-5-ETS1-1'], 'email' => 'g5sci@example.com', 'student' => 'g5sci-student@example.com']],
    'Grade 7 Science' => [Grade7ScienceSeeder::class, ['units' => 6, 'topics' => ['MS-PS1-1', 'MS-PS1-6', 'MS-LS1-3', 'MS-LS1-6', 'MS-LS2-1', 'MS-ESS3-1'], 'email' => 'g7sci@example.com', 'student' => 'g7sci-student@example.com']],
    'Grade 6 Science' => [Grade6ScienceSeeder::class, ['units' => 6, 'topics' => ['MS-PS4-2', 'MS-PS3-3', 'MS-ESS2-4', 'MS-ESS2-2', 'MS-ESS3-2', 'MS-LS1-1'], 'email' => 'g6sci@example.com', 'student' => 'g6sci-student@example.com']],
    'Biology' => [BiologySeeder::class, ['units' => 7, 'topics' => ['HS-LS1-6', 'HS-LS1-5', 'HS-LS1-3', 'HS-LS1-4', 'HS-LS3-3', 'HS-LS4-1', 'HS-LS2-1'], 'email' => 'bio@example.com', 'student' => 'bio-student@example.com']],
    'Grade 8 Science' => [Grade8ScienceSeeder::class, ['units' => 6, 'topics' => ['MS-PS2-2', 'MS-PS4-1', 'MS-PS2-5', 'MS-ESS1-1', 'MS-LS3-2', 'MS-LS1-4'], 'email' => 'g8sci@example.com', 'student' => 'g8sci-student@example.com']],
    'Grade 5 Reading' => [Grade5ReadingSeeder::class, ['units' => 8, 'topics' => ['RL.5.1', 'RI.5.3', 'RL.5.2', 'RI.5.6', 'RL.5.5', 'RI.5.9', 'RL.5.7', 'RF.5.3'], 'email' => 'g5read@example.com', 'student' => 'g5read-student@example.com']],
    'Trigonometry' => [TrigonometrySeeder::class, ['units' => 5, 'topics' => ['1.12', '2.12', '3.12', '4.10', '5.12'], 'email' => 'trig@example.com', 'student' => 'trig-student@example.com']],
]);

test('course.yaml names its units with the CED topic codes, its slug and the two accounts', function (string $seeder, array $expect) {
    $course = new Course($seeder::defaultDir());
    expect(count($course->config['units']))->toBe($expect['units'])
        ->and(array_keys($course->topics()))->toContain(...$expect['topics'])
        ->and($course->slug)->toBe($seeder::COURSE_SLUG)
        ->and($course->config['teacher']['email'])->toBe($expect['email'])
        ->and($course->config['student']['email'])->toBe($expect['student']);
})->with('seeded courses');

test('the content lint passes', function (string $seeder, array $expect, string $rule) {
    $errors = (new ContentLint(new Course($seeder::defaultDir())))->{$rule}();
    expect($errors)->toBe([], implode("\n", array_slice($errors, 0, 25)));
})->with('seeded courses')->with(ContentLint::RULES);

test('the course fits the default per-teacher file cap', function (string $seeder) {
    $course = new Course($seeder::defaultDir());
    $files = 2 * count($course->ownWeeks()) + count($course->unitSummaries()) + ($course->examPrepGuide() ? 1 : 0);
    expect($files)->toBeLessThanOrEqual(100, "{$files} materials");
})->with('seeded courses');

test('no two seeded courses share a slug', function () {
    $slugs = array_map(fn ($seeder) => (new Course($seeder::defaultDir()))->slug, [ApBiologySeeder::class, ApUsHistorySeeder::class, Algebra1Seeder::class, GeometrySeeder::class, Algebra2Seeder::class, ChemistrySeeder::class, ApChemistrySeeder::class, ApWorldHistorySeeder::class, PrecalculusSeeder::class, TrigonometrySeeder::class, ApCalculusAbSeeder::class, ApCalculusBcSeeder::class, ApStatisticsSeeder::class, ApPhysics1Seeder::class, ApPsychologySeeder::class, ApLiteratureSeeder::class, ApEnglishLanguageSeeder::class, KindergartenMathSeeder::class, Grade1MathSeeder::class, Grade2MathSeeder::class, Grade3MathSeeder::class, Grade4MathSeeder::class, Grade5MathSeeder::class, Grade3ReadingSeeder::class, Grade3ScienceSeeder::class, Grade4ReadingSeeder::class, Grade4ScienceSeeder::class, Grade5ReadingSeeder::class, Grade5ScienceSeeder::class, Grade6MathSeeder::class, Grade7MathSeeder::class, Grade8MathSeeder::class, Grade8ScienceSeeder::class, Grade7ScienceSeeder::class, Grade6ScienceSeeder::class, BiologySeeder::class]);
    expect(array_unique($slugs))->toHaveCount(count($slugs));
});
