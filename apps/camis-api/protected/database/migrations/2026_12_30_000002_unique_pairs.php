<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The IR states a unique field, not a unique pair: these are the old API's, which its
// controllers rely on to refuse a second follow, share, answer or class seat.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('answers', fn (Blueprint $table) => $table->unique(['attempt_id', 'question_id']));
        Schema::table('assignments', fn (Blueprint $table) => $table->unique(['test_id', 'student_id']));
        Schema::table('classroom_assignments', fn (Blueprint $table) => $table->unique(['classroom_id', 'test_id']));
        Schema::table('classroom_students', fn (Blueprint $table) => $table->unique(['classroom_id', 'user_id']));
        Schema::table('comment_reactions', fn (Blueprint $table) => $table->unique(['comment_id', 'user_id']));
        Schema::table('course_items', fn (Blueprint $table) => $table->unique(['course_id', 'material_id']));
        Schema::table('course_items', fn (Blueprint $table) => $table->unique(['course_id', 'test_id']));
        Schema::table('daily_metrics', fn (Blueprint $table) => $table->unique(['day', 'metric', 'dim']));
        Schema::table('follows', fn (Blueprint $table) => $table->unique(['follower_id', 'followed_id']));
        Schema::table('material_shares', fn (Blueprint $table) => $table->unique(['material_id', 'user_id']));
        Schema::table('questions', fn (Blueprint $table) => $table->unique(['test_id', 'slug']));
        Schema::table('study_progress', fn (Blueprint $table) => $table->unique(['user_id', 'material_id']));
        Schema::table('study_progress', fn (Blueprint $table) => $table->unique(['user_id', 'test_id']));
        Schema::table('url_slugs', fn (Blueprint $table) => $table->unique(['kind', 'scope_id', 'slug']));
    }

    public function down(): void
    {
        Schema::table('url_slugs', fn (Blueprint $table) => $table->dropUnique(['kind', 'scope_id', 'slug']));
        Schema::table('study_progress', function (Blueprint $table): void {
            $table->index(['user_id']);
            $table->dropUnique(['user_id', 'test_id']);
        });
        Schema::table('study_progress', fn (Blueprint $table) => $table->dropUnique(['user_id', 'material_id']));
        Schema::table('questions', function (Blueprint $table): void {
            $table->index(['test_id']);
            $table->dropUnique(['test_id', 'slug']);
        });
        Schema::table('material_shares', function (Blueprint $table): void {
            $table->index(['material_id']);
            $table->dropUnique(['material_id', 'user_id']);
        });
        Schema::table('follows', function (Blueprint $table): void {
            $table->index(['follower_id']);
            $table->dropUnique(['follower_id', 'followed_id']);
        });
        Schema::table('daily_metrics', fn (Blueprint $table) => $table->dropUnique(['day', 'metric', 'dim']));
        Schema::table('course_items', function (Blueprint $table): void {
            $table->index(['course_id']);
            $table->dropUnique(['course_id', 'test_id']);
        });
        Schema::table('course_items', fn (Blueprint $table) => $table->dropUnique(['course_id', 'material_id']));
        Schema::table('comment_reactions', function (Blueprint $table): void {
            $table->index(['comment_id']);
            $table->dropUnique(['comment_id', 'user_id']);
        });
        Schema::table('classroom_students', function (Blueprint $table): void {
            $table->index(['classroom_id']);
            $table->dropUnique(['classroom_id', 'user_id']);
        });
        Schema::table('classroom_assignments', function (Blueprint $table): void {
            $table->index(['classroom_id']);
            $table->dropUnique(['classroom_id', 'test_id']);
        });
        Schema::table('assignments', function (Blueprint $table): void {
            $table->index(['test_id']);
            $table->dropUnique(['test_id', 'student_id']);
        });
        Schema::table('answers', function (Blueprint $table): void {
            $table->index(['attempt_id']);
            $table->dropUnique(['attempt_id', 'question_id']);
        });
    }
};
