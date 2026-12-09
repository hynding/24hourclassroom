<?php

namespace App\Notifications;

use App\Models\Classroom;
use App\Models\User;
use App\Support\UserSummary;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** To the teacher: a student joined one of their classes with its code. */
class ClassJoined extends Notification
{
    use Queueable;

    public function __construct(private readonly Classroom $classroom, private readonly User $student) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        // The teacher and the student are connected now (joining connects
        // them), so the student's name is theirs to see.
        return [
            'user' => UserSummary::for($this->student),
            'classroom_id' => $this->classroom->id,
            'classroom_name' => $this->classroom->name,
        ];
    }
}
