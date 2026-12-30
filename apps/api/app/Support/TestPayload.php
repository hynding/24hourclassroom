<?php

namespace App\Support;

use App\Models\Test;
use App\Support\Math\Params;

final class TestPayload
{
    /**
     * The author's view (`$withParams`) keeps randomized questions as written,
     * `{a}` and all. Every other view passes a `$seed` and gets each such
     * question drawn for it (`<seed>-q<id>`): practice runs, print versions,
     * a visitor's look at a public test.
     *
     * @return array<string, mixed>
     */
    public static function for(Test $test, bool $withAnswers, ?string $seed = null, bool $withParams = false): array
    {
        $test->loadMissing(['author', 'questions']);

        return [
            'id' => $test->id,
            'title' => $test->title,
            'description' => $test->description,
            'subject' => $test->subject,
            'grade_level' => $test->grade_level,
            'standards' => $test->standards ?? [],
            'visibility' => $test->visibility,
            // The author's switch for this test's discussion and its questions' threads.
            'comments_enabled' => (bool) $test->comments_enabled,
            'published_at' => $test->published_at,
            'copied_from_id' => $test->copied_from_id,
            'question_count' => $test->questions->count(),
            'author' => ['id' => $test->author->id, 'name' => $test->author->name],
            'questions' => $test->questions
                ->map(fn ($q) => QuestionPayload::for($seed === null ? $q : Params::instance($q, "{$seed}-q{$q->id}"), $withAnswers, $withParams))
                ->values()->all(),
            'created_at' => $test->created_at,
            'updated_at' => $test->updated_at,
        ];
    }
}
