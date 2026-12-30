<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Filament\CamisPanel\ActionRefused;
use App\Filament\CamisPanel\Contracts\PageAction;
use App\Models\Course;
use App\Models\User;
use App\Support\Slugs;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Validation\ValidationException;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** Sets or (a blank address) retires a course's /courses/<slug> address, as the old admin. */
final class SetSiteAddress implements PageAction
{
    public function handle(array $input, Authenticatable $user): ?string
    {
        /** @var User $user */
        $course = Course::find($input['courseId'] ?? null);
        if ($course === null) {
            throw new ActionRefused('No course has that id.');
        }
        $slug = trim((string) ($input['slug'] ?? ''));
        try {
            Slugs::setSiteSlug($course, $slug === '' ? null : strtolower($slug), $user);
        } catch (ValidationException $invalid) {
            throw new ActionRefused(collect($invalid->errors())->flatten()->first() ?? 'That address cannot be used.');
        }

        return $slug === '' ? "{$course->title} has no site address now." : "{$course->title} is at /courses/".strtolower($slug).'.';
    }
}
