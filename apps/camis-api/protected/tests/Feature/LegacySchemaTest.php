<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The generated schema holds every column the old API (apps/api) keeps, so legacy:import can copy
 * each table row for row, ids included. A column the IR renames is listed in RENAMED.
 */
class LegacySchemaTest extends TestCase
{
    use RefreshDatabase;

    /** Old column => new column, per table. */
    private const RENAMED = [
        'answers' => ['graded_by' => 'graded_by_id'],
        'url_slugs' => ['reviewed_by' => 'reviewed_by_id'],
        'course_seed_runs' => ['started_by' => 'started_by_id'],
        'tests' => ['published_at' => 'made_public_at'],
        'materials' => ['published_at' => 'made_public_at'],
        'courses' => ['published_at' => 'made_public_at'],
    ];

    /** Every domain table of the old API and its columns (2026-12-30, dev 12f8d6e). users.google_id is not kept: a Google account is camis's provider "google".. */
    private const LEGACY = [
        'answers' => ['id', 'attempt_id', 'question_id', 'response', 'drawn', 'work', 'awarded', 'graded_answer', 'rubric_marks', 'graded_by', 'created_at', 'updated_at'],
        'assignments' => ['id', 'test_id', 'student_id', 'teacher_id', 'classroom_id', 'due_at', 'created_at', 'updated_at'],
        'attempts' => ['id', 'test_id', 'student_id', 'assignment_id', 'started_at', 'submitted_at', 'score', 'max_score', 'graded_at', 'created_at', 'updated_at'],
        'classroom_assignments' => ['id', 'classroom_id', 'test_id', 'course_id', 'due_at', 'created_at', 'updated_at'],
        'classroom_students' => ['id', 'classroom_id', 'user_id', 'created_at', 'updated_at'],
        'classrooms' => ['id', 'user_id', 'name', 'grade_level', 'look', 'join_code', 'join_open', 'created_at', 'updated_at'],
        'comment_reactions' => ['id', 'comment_id', 'user_id', 'value', 'created_at', 'updated_at'],
        'comments' => ['id', 'user_id', 'parent_id', 'test_id', 'question_id', 'material_id', 'course_id', 'body', 'status', 'edited_at', 'created_at', 'updated_at', 'deleted_at'],
        'connections' => ['id', 'requester_id', 'addressee_id', 'status', 'pair_key', 'created_at', 'updated_at'],
        'course_items' => ['id', 'course_id', 'position', 'section', 'test_id', 'material_id', 'created_at', 'updated_at'],
        'course_seed_runs' => ['id', 'course', 'teacher_id', 'started_by', 'status', 'pid', 'message', 'started_at', 'finished_at', 'created_at', 'updated_at'],
        'courses' => ['id', 'slug', 'user_id', 'branched_from_id', 'title', 'description', 'subject', 'grade_level', 'look', 'visibility', 'comment_reactions', 'published_at', 'created_at', 'updated_at'],
        'daily_metrics' => ['id', 'day', 'metric', 'dim', 'count'],
        'figures' => ['id', 'user_id', 'slug', 'path', 'mime_type', 'size_bytes', 'created_at', 'updated_at'],
        'follows' => ['id', 'follower_id', 'followed_id', 'created_at', 'updated_at'],
        'generations' => ['id', 'user_id', 'title', 'subject', 'grade_level', 'instructions', 'question_count', 'material_ids', 'file_ids', 'status', 'session_id', 'last_event_id', 'pending_tool_event_id', 'pending_tool_result', 'tool_failures', 'agent_note', 'error', 'list_cost_cents', 'test_id', 'started_at', 'finished_at', 'archived_at', 'teardown_attempts', 'created_at', 'updated_at'],
        'integrations' => ['id', 'user_id', 'anthropic_api_key', 'anthropic_key_hint', 'anthropic_key_verified_at', 'anthropic_environment_id', 'anthropic_agent_id', 'anthropic_agent_version', 'anthropic_config_hash', 'created_at', 'updated_at'],
        'material_shares' => ['id', 'material_id', 'user_id', 'created_at', 'updated_at'],
        'materials' => ['id', 'slug', 'user_id', 'title', 'description', 'subject', 'grade_level', 'standards', 'visibility', 'original_name', 'path', 'mime_type', 'size_bytes', 'published_at', 'created_at', 'updated_at'],
        'profiles' => ['id', 'user_id', 'bio', 'school', 'specialties', 'subjects', 'grade_levels', 'avatar_path', 'created_at', 'updated_at'],
        'questions' => ['id', 'slug', 'test_id', 'position', 'type', 'prompt', 'stimulus', 'figure_id', 'figure_alt', 'options', 'option_explanations', 'answer', 'params', 'work', 'rubric', 'graph', 'points', 'partial_credit', 'auto_grade', 'explanation', 'deleted_at', 'created_at', 'updated_at'],
        'site_settings' => ['id', 'layout', 'palette', 'typeset', 'created_at', 'updated_at', 'name', 'tagline', 'registration_open', 'registration_message', 'banner_enabled', 'banner_text', 'max_materials_per_teacher', 'contact_email'],
        'study_progress' => ['id', 'user_id', 'test_id', 'material_id', 'best_score', 'best_max', 'last_score', 'last_max', 'runs', 'known_cards', 'done_at', 'created_at', 'updated_at'],
        'tests' => ['id', 'slug', 'user_id', 'title', 'description', 'subject', 'grade_level', 'standards', 'visibility', 'comments_enabled', 'copied_from_id', 'published_at', 'created_at', 'updated_at'],
        'users' => ['id', 'name', 'email', 'role', 'connect_code', 'deactivated_at', 'email_verified_at', 'password', 'remember_token', 'look', 'guardian_look', 'guardian_look_by', 'created_at', 'updated_at'],
        'url_slugs' => ['id', 'kind', 'scope_id', 'slug', 'user_id', 'course_id', 'status', 'reviewed_by', 'reviewed_at', 'created_at', 'updated_at'],
    ];

    public function test_every_legacy_column_has_a_home(): void
    {
        foreach (self::LEGACY as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "missing table {$table}");
            foreach ($columns as $column) {
                $new = self::RENAMED[$table][$column] ?? $column;
                $this->assertTrue(Schema::hasColumn($table, $new), "missing {$table}.{$new}");
            }
        }
    }

    public function test_deleting_an_account_deletes_its_own_rows_and_empties_its_grades(): void
    {
        $teacher = $this->account();
        $student = $this->account();
        $test = $this->row('tests', ['user_id' => $teacher, 'title' => 'T', 'subject' => 'math', 'grade_level' => 'k-2']);
        $question = $this->row('questions', ['test_id' => $test, 'position' => 1, 'type' => 'numeric', 'prompt' => 'P', 'answer' => '1']);
        $attempt = $this->row('attempts', ['test_id' => $test, 'student_id' => $student, 'started_at' => now()]);
        $answer = $this->row('answers', ['attempt_id' => $attempt, 'question_id' => $question, 'graded_by_id' => $teacher]);
        $this->row('follows', ['follower_id' => $student, 'followed_id' => $teacher]);

        User::query()->whereKey($student)->delete();
        $this->assertSame(0, DB::table('attempts')->count());
        $this->assertSame(0, DB::table('follows')->count());

        $attempt = $this->row('attempts', ['test_id' => $test, 'student_id' => $this->account(), 'started_at' => now()]);
        $answer = $this->row('answers', ['attempt_id' => $attempt, 'question_id' => $question, 'graded_by_id' => $this->account()]);
        User::query()->whereKey(DB::table('answers')->value('graded_by_id'))->delete();
        $this->assertNull(DB::table('answers')->where('id', $answer)->value('graded_by_id'));
    }

    public function test_a_pair_is_held_once(): void
    {
        $a = $this->account();
        $b = $this->account();
        $this->row('follows', ['follower_id' => $a, 'followed_id' => $b]);
        $this->expectException(QueryException::class);
        $this->row('follows', ['follower_id' => $a, 'followed_id' => $b]);
    }

    private function account(): int
    {
        return User::query()->create([
            'name' => Str::random(8),
            'email' => Str::random(8).'@example.com',
            'password' => 'password',
        ])->getKey();
    }

    /** @param array<string, mixed> $values */
    private function row(string $table, array $values): int
    {
        return (int) DB::table($table)->insertGetId([
            'document_id' => Str::lower(Str::random(24)),
            'created_at' => now(),
            'updated_at' => now(),
            ...$values,
        ]);
    }
}
