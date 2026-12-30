<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// camis leaves a key to the built-in user without onDelete (the app owns User.php), so an
// account's delete would be refused. The old API deleted an account's own rows with it
// (AccountDeleter relies on that) and emptied the grader and slug reviewer: restore both.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('answers', function (Blueprint $table): void {
            $table->dropForeign(['graded_by_id']);
            $table->foreign('graded_by_id')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('assignments', function (Blueprint $table): void {
            $table->dropForeign(['student_id']);
            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('assignments', function (Blueprint $table): void {
            $table->dropForeign(['teacher_id']);
            $table->foreign('teacher_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('attempts', function (Blueprint $table): void {
            $table->dropForeign(['student_id']);
            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('classroom_students', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('classrooms', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('comment_reactions', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('comments', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('connections', function (Blueprint $table): void {
            $table->dropForeign(['addressee_id']);
            $table->foreign('addressee_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('connections', function (Blueprint $table): void {
            $table->dropForeign(['requester_id']);
            $table->foreign('requester_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('course_seed_runs', function (Blueprint $table): void {
            $table->dropForeign(['started_by_id']);
            $table->foreign('started_by_id')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('course_seed_runs', function (Blueprint $table): void {
            $table->dropForeign(['teacher_id']);
            $table->foreign('teacher_id')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('courses', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('figures', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('follows', function (Blueprint $table): void {
            $table->dropForeign(['followed_id']);
            $table->foreign('followed_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('follows', function (Blueprint $table): void {
            $table->dropForeign(['follower_id']);
            $table->foreign('follower_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('generations', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('integrations', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('material_shares', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('materials', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('profiles', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('study_progress', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('tests', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('url_slugs', function (Blueprint $table): void {
            $table->dropForeign(['reviewed_by_id']);
            $table->foreign('reviewed_by_id')->references('id')->on('users')->nullOnDelete();
        });
        Schema::table('url_slugs', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('answers', function (Blueprint $table): void {
            $table->dropForeign(['graded_by_id']);
            $table->foreign('graded_by_id')->references('id')->on('users');
        });
        Schema::table('assignments', function (Blueprint $table): void {
            $table->dropForeign(['student_id']);
            $table->foreign('student_id')->references('id')->on('users');
        });
        Schema::table('assignments', function (Blueprint $table): void {
            $table->dropForeign(['teacher_id']);
            $table->foreign('teacher_id')->references('id')->on('users');
        });
        Schema::table('attempts', function (Blueprint $table): void {
            $table->dropForeign(['student_id']);
            $table->foreign('student_id')->references('id')->on('users');
        });
        Schema::table('classroom_students', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users');
        });
        Schema::table('classrooms', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users');
        });
        Schema::table('comment_reactions', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users');
        });
        Schema::table('comments', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users');
        });
        Schema::table('connections', function (Blueprint $table): void {
            $table->dropForeign(['addressee_id']);
            $table->foreign('addressee_id')->references('id')->on('users');
        });
        Schema::table('connections', function (Blueprint $table): void {
            $table->dropForeign(['requester_id']);
            $table->foreign('requester_id')->references('id')->on('users');
        });
        Schema::table('course_seed_runs', function (Blueprint $table): void {
            $table->dropForeign(['started_by_id']);
            $table->foreign('started_by_id')->references('id')->on('users');
        });
        Schema::table('course_seed_runs', function (Blueprint $table): void {
            $table->dropForeign(['teacher_id']);
            $table->foreign('teacher_id')->references('id')->on('users');
        });
        Schema::table('courses', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users');
        });
        Schema::table('figures', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users');
        });
        Schema::table('follows', function (Blueprint $table): void {
            $table->dropForeign(['followed_id']);
            $table->foreign('followed_id')->references('id')->on('users');
        });
        Schema::table('follows', function (Blueprint $table): void {
            $table->dropForeign(['follower_id']);
            $table->foreign('follower_id')->references('id')->on('users');
        });
        Schema::table('generations', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users');
        });
        Schema::table('integrations', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users');
        });
        Schema::table('material_shares', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users');
        });
        Schema::table('materials', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users');
        });
        Schema::table('profiles', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users');
        });
        Schema::table('study_progress', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users');
        });
        Schema::table('tests', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users');
        });
        Schema::table('url_slugs', function (Blueprint $table): void {
            $table->dropForeign(['reviewed_by_id']);
            $table->foreign('reviewed_by_id')->references('id')->on('users');
        });
        Schema::table('url_slugs', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users');
        });
    }
};
