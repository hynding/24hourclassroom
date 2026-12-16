<?php

namespace App\Models;

use App\Enums\CourseSeedStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One `course:seed-*` run started from the admin page. The background process
 * moves it from queued to running to succeeded or failed (SeedCurriculum's
 * --run option); App\Support\CourseSeeds marks one that died as failed.
 */
class CourseSeedRun extends Model
{
    protected $fillable = ['course', 'teacher_id', 'started_by', 'status', 'pid', 'message', 'started_at', 'finished_at'];

    protected function casts(): array
    {
        return [
            'status' => CourseSeedStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function scopeLive(Builder $query): Builder
    {
        return $query->whereIn('status', [CourseSeedStatus::Queued, CourseSeedStatus::Running]);
    }

    /** The process's stdout and stderr. */
    public function logPath(): string
    {
        return storage_path("logs/course-seeds/run-{$this->id}.log");
    }

    /** The last few KB of the log, for the page. */
    public function logTail(int $bytes = 4000): string
    {
        $path = $this->logPath();
        if (! is_file($path)) {
            return '';
        }
        $size = filesize($path) ?: 0;
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return '';
        }
        fseek($handle, max(0, $size - $bytes));
        $tail = (string) stream_get_contents($handle);
        fclose($handle);

        return $size > $bytes ? '…'.substr($tail, (int) strpos($tail, "\n")) : $tail;
    }

    public function markFailed(string $message): void
    {
        $this->update(['status' => CourseSeedStatus::Failed, 'message' => $message, 'finished_at' => now()]);
    }
}
