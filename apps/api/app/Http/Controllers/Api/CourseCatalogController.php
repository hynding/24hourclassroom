<?php

namespace App\Http\Controllers\Api;

use App\Enums\Visibility;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Support\Slugs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/library/catalog: every course a guest can open, unpaginated, at
 * its canonical address, for the home page's "courses by grade" list (one
 * request instead of a page per grade band: a school shares one IP and one
 * guest throttle bucket). The same guest rule as CourseLibraryController
 * and the sitemap -- public, author active -- with the same visible-item
 * counts. Nothing viewer-dependent, so no `active`.
 */
class CourseCatalogController extends Controller
{
    /** Far above the seeded courses; past it the library's own pages take over. */
    public const LIMIT = 300;

    public function __invoke(): JsonResponse
    {
        $test = fn (Builder $q) => $q
            ->whereColumn('tests.user_id', 'courses.user_id')
            ->where('tests.visibility', Visibility::Public);
        $material = fn (Builder $q) => $q
            ->where('materials.visibility', Visibility::Public)
            ->whereHas('author', fn ($a) => $a->whereNull('deactivated_at'));

        $courses = Course::query()
            ->where('visibility', Visibility::Public)
            ->whereHas('author', fn ($q) => $q->whereNull('deactivated_at'))
            ->withCount([
                'items as tests_count' => fn (Builder $q) => $q->whereHas('test', $test),
                'items as materials_count' => fn (Builder $q) => $q->whereHas('material', $material),
            ])
            ->orderBy('title')
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get(['id', 'user_id', 'title', 'subject', 'grade_level']);
        $paths = Slugs::coursePaths($courses);

        return response()->json([
            'data' => $courses->map(fn (Course $c) => [
                'id' => $c->id,
                'title' => $c->title,
                'subject' => $c->subject->value,
                'grade_level' => $c->grade_level->value,
                'path' => $paths[$c->id],
                'test_count' => (int) $c->tests_count,
                'material_count' => (int) $c->materials_count,
            ])->values(),
        ])->header('Cache-Control', 'public, max-age=600');
    }
}
