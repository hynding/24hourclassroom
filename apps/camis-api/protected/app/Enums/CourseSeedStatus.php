<?php

namespace App\Enums;

/** A background course seed's state (course_seed_runs.status). */
enum CourseSeedStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    public function isLive(): bool
    {
        return in_array($this, [self::Queued, self::Running], true);
    }
}
