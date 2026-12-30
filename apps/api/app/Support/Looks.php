<?php

namespace App\Support;

use App\Enums\GradeLevel;
use App\Enums\Palette;
use App\Models\Connection;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Looks set for someone else. Who wins on screen, strongest first: the
 * person's own pick (users.look), a connected guardian's pick for a student
 * (users.guardian_look), the look of the class the student joined most
 * recently that has one (classrooms.look), a course's look on its own pages
 * (courses.look), the site's. Only the first three follow the person, so
 * only they are resolved here; the SPA layers the course's on its pages.
 * Nobody can lock a look: the learner may always pick their own.
 */
final class Looks
{
    /**
     * The look someone else set for this person, or null.
     *
     * @return array{look: string, from: 'guardian'|'class', name: string}|null
     */
    public static function assignedFor(User $user): ?array
    {
        if ($user->guardian_look !== null && $user->guardian_look_by !== null) {
            $guardian = User::find($user->guardian_look_by);
            if ($guardian !== null && self::mayChooseFor($guardian, $user)) {
                return ['look' => $user->guardian_look->value, 'from' => 'guardian', 'name' => $guardian->name];
            }
        }

        $class = DB::table('classroom_students')
            ->join('classrooms', 'classrooms.id', '=', 'classroom_students.classroom_id')
            ->join('users as teachers', 'teachers.id', '=', 'classrooms.user_id')
            ->where('classroom_students.user_id', $user->id)
            ->whereNotNull('classrooms.look')
            ->whereNull('teachers.deactivated_at')
            ->orderByDesc('classroom_students.created_at')
            ->orderByDesc('classroom_students.id')
            ->first(['classrooms.look', 'classrooms.name']);

        if ($class !== null && Palette::tryFrom($class->look) !== null) {
            return ['look' => $class->look, 'from' => 'class', 'name' => $class->name];
        }

        return null;
    }

    /**
     * A guardian (Role::setsLooksForStudents) with an accepted connection to
     * an active student, both active.
     */
    public static function mayChooseFor(User $chooser, User $student): bool
    {
        return $chooser->role->setsLooksForStudents()
            && $student->role->joinsClasses()
            && $chooser->isActive()
            && $student->isActive()
            && Connection::acceptedBetween($chooser, $student);
    }

    /** The look a new seeded course starts with: its grade band's first look. */
    public static function forGrade(?GradeLevel $grade): ?Palette
    {
        return match ($grade?->band() ?? $grade) {
            GradeLevel::K2 => Palette::Crayon,
            GradeLevel::G3_5 => Palette::FieldTrip,
            GradeLevel::G6_8 => Palette::GraphPaper,
            default => null,
        };
    }
}
