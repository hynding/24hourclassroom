<?php

namespace App\Models;

use App\Enums\GradeLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A teacher's class: a roster students join with a code, and tests assigned
 * to everyone in it (App\Support\Classrooms). Named Classroom because `class`
 * is reserved in PHP; the API and the SPA say "class".
 */
class Classroom extends Model
{
    protected $fillable = ['name', 'grade_level', 'join_open', 'look'];

    protected $hidden = ['join_code'];

    protected $attributes = ['join_open' => true];

    protected function casts(): array
    {
        return [
            'grade_level' => GradeLevel::class,
            'join_open' => 'boolean',
            'look' => \App\Enums\Palette::class,
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'classroom_students')->withTimestamps();
    }

    public function classAssignments(): HasMany
    {
        return $this->hasMany(ClassroomAssignment::class);
    }

    public static function newJoinCode(): string
    {
        // No 0/O or 1/I/L: the code is read off a projector and typed by
        // students, some of them young.
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::where('join_code', $code)->exists());

        return $code;
    }
}
