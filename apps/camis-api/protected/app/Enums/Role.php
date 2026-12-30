<?php

namespace App\Enums;

/**
 * Every capability question below is answered by an ALLOWLIST (CLAUDE.md, the
 * recurring defect class): a case added later answers "no" to all of them
 * until someone decides otherwise, here, in one place.
 */
enum Role: string
{
    case Teacher = 'teacher';
    case Student = 'student';
    case Admin = 'admin';
    case Tutor = 'tutor';
    case Assistant = 'assistant';
    case Guardian = 'guardian';

    public function label(): string
    {
        return match ($this) {
            self::Teacher => 'Teacher',
            self::Student => 'Student',
            self::Admin => 'Admin',
            self::Tutor => 'Tutor',
            self::Assistant => 'Teacher assistant',
            self::Guardian => 'Parent or guardian',
        };
    }

    /**
     * Roles a person may pick for themselves, and the only roles the admin
     * role editor offers. Admin is never here: nothing in the application can
     * create an admin.
     *
     * @return list<self>
     */
    public static function selfAssignable(): array
    {
        return [self::Teacher, self::Student, self::Tutor, self::Assistant, self::Guardian];
    }

    /** @return list<string> */
    public static function selfAssignableValues(): array
    {
        return array_map(fn (self $role) => $role->value, self::selfAssignable());
    }

    /**
     * Writes tests, materials and courses, assigns them to connected
     * students, grades them, and uses the integrations (MCP, generation).
     * A tutor does everything a teacher does.
     */
    public function authors(): bool
    {
        return in_array($this, [self::Teacher, self::Tutor], true);
    }

    /**
     * Publicly discoverable: listed in GET /api/teachers, a public profile,
     * followable, an avatar that travels. Everyone else is reachable only
     * through an accepted connection (decision 5).
     */
    public function isPublic(): bool
    {
        return in_array($this, [self::Teacher, self::Tutor], true);
    }

    /** @return list<string> */
    public static function publicValues(): array
    {
        return array_values(array_map(
            fn (self $role) => $role->value,
            array_filter(self::cases(), fn (self $role) => $role->isPublic()),
        ));
    }

    /**
     * May read the assignments and scores of a student they hold an accepted
     * connection with, across every teacher who assigned them work. Read-only:
     * never a grade change. (An assistant grades through a different door:
     * gradesForConnectedTeachers.)
     */
    public function supportsStudents(): bool
    {
        return in_array($this, [self::Tutor, self::Assistant, self::Guardian], true);
    }

    /**
     * May open, read-only, each submitted attempt on a connected student's
     * assignments: every question, the student's answer, the correct answer
     * and the explanation, exactly as the student sees their own review. A
     * parent or guardian seeing where the student struggles. Never an
     * unsubmitted attempt, never self-practice, never a grade change.
     */
    public function seesConnectedStudentAnswers(): bool
    {
        return in_array($this, [self::Guardian], true);
    }

    /**
     * May choose a look (App\Support\Looks) for a connected student, which
     * the student sees until they pick their own.
     */
    public function setsLooksForStudents(): bool
    {
        return in_array($this, [self::Guardian], true);
    }

    /** May receive a material share from a connected author. */
    public function receivesShares(): bool
    {
        return in_array($this, [self::Teacher, self::Student, self::Tutor, self::Assistant], true);
    }

    /**
     * May post comments on anything they can see: tests, their questions,
     * materials and courses. Admin is not here -- an administrator moderates
     * (deletes) a discussion but does not take part in it.
     */
    public function comments(): bool
    {
        return in_array($this, [self::Teacher, self::Student, self::Tutor, self::Assistant, self::Guardian], true);
    }

    /**
     * Keeps their own study progress on courses: a practice run's best
     * score, and materials they mark done. Admin is not here -- it does not
     * study. The progress is the learner's alone (StudyProgress).
     */
    public function tracksStudyProgress(): bool
    {
        return in_array($this, [self::Teacher, self::Student, self::Tutor, self::Assistant, self::Guardian], true);
    }

    /**
     * Roles a child might pick when signing up alone, so registration asks
     * their birth month and year and refuses anyone under 13 (COPPA). The
     * answer is checked and never stored. Teacher, tutor and guardian are
     * adults' roles; admin is never self-assigned.
     */
    public function screensAge(): bool
    {
        return in_array($this, [self::Student, self::Assistant], true);
    }

    /**
     * May join a class with its code, which connects them to the class's
     * teacher and gives them the class's assignments. Only students: an
     * assignment goes to a student and nobody else. A class belongs to an
     * author (authors()).
     */
    public function joinsClasses(): bool
    {
        return in_array($this, [self::Student], true);
    }

    /** May delete anyone's comment on anything they can see. */
    public function moderatesComments(): bool
    {
        return in_array($this, [self::Admin], true);
    }

    /**
     * May approve and deny comments on a public course whose author they
     * hold an accepted connection with: a teacher assistant helping the
     * teacher run the discussion. The course's author and administrators
     * approve regardless of this (CommentAccess::canApprove).
     */
    public function approvesConnectedComments(): bool
    {
        return in_array($this, [self::Assistant], true);
    }

    /**
     * May grade, for a teacher they hold an accepted connection with, the
     * submitted attempts on that teacher's assignments: a teacher assistant
     * taking marking off the teacher's plate (GradingAccess). An author
     * grades their own assignments regardless of this.
     */
    public function gradesForConnectedTeachers(): bool
    {
        return in_array($this, [self::Assistant], true);
    }

    /**
     * Who may connect with whom. Symmetric, and an allowlist of pairs: an
     * admin pairs with nobody, students never pair with each other, and a
     * guardian pairs with the student and the people teaching them, never
     * with another guardian or an assistant.
     */
    public static function canConnect(self $a, self $b): bool
    {
        $partners = [
            self::Teacher->value => [self::Teacher, self::Student, self::Tutor, self::Assistant, self::Guardian],
            self::Tutor->value => [self::Teacher, self::Student, self::Tutor, self::Assistant, self::Guardian],
            self::Student->value => [self::Teacher, self::Tutor, self::Assistant, self::Guardian],
            self::Assistant->value => [self::Teacher, self::Student, self::Tutor],
            self::Guardian->value => [self::Teacher, self::Student, self::Tutor],
        ];

        return in_array($b, $partners[$a->value] ?? [], true);
    }
}
