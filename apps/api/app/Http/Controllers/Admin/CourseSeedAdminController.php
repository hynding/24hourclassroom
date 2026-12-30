<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\CourseSeedDesk;
use App\Support\CourseSeeds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Seed one of the seeded courses for a teacher, without a shell
 * (App\Support\CourseSeedDesk). The page polls every 30 seconds.
 */
class CourseSeedAdminController extends Controller
{
    public function __construct(
        private readonly CourseSeeds $seeds,
        private readonly CourseSeedDesk $desk,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('admin/seeded-courses', [
            ...$this->desk->overview($request->query('teacher')),
            'notice' => $request->session()->get('notice'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course' => ['required', 'string', Rule::in(array_keys($this->seeds->all()))],
            'teacher' => ['required', 'email', 'max:255'],
        ]);

        $result = $this->desk->start($data['course'], $data['teacher'], $request->user());

        return $result['started']
            ? redirect()->route('admin.seeded-courses', ['teacher' => $result['teacher']])->with('notice', $result['notice'])
            : back()->with('notice', $result['notice']);
    }
}
