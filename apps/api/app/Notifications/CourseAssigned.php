<?php

namespace App\Notifications;

use App\Models\Classroom;
use App\Models\Course;
use App\Support\UserSummary;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * To a student: their class was assigned a course's tests. One notice for
 * the whole course rather than a TestAssigned per test (a course is ~40).
 * It names no course id: a private course is not the student's to open, and
 * the tests are on their home page's Up next.
 */
class CourseAssigned extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Classroom $classroom,
        private readonly Course $course,
        private readonly int $count,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'user' => UserSummary::for($this->classroom->teacher),
            'classroom_name' => $this->classroom->name,
            'course_title' => $this->course->title,
            'test_count' => $this->count,
        ];
    }
}
