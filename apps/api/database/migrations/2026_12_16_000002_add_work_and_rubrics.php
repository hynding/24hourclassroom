<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            // {required?: bool, check?: bool}: the student writes steps. Null = no steps.
            $table->json('work')->nullable()->after('params');
            // [{text, points}]: the grader ticks what the answer shows.
            $table->json('rubric')->nullable()->after('work');
        });
        Schema::table('answers', function (Blueprint $table) {
            // The student's steps: [{ascii, latex}].
            $table->json('work')->nullable()->after('drawn');
            // Indices of the rubric rows the grader ticked.
            $table->json('rubric_marks')->nullable()->after('graded_answer');
        });
    }

    public function down(): void
    {
        Schema::table('answers', fn (Blueprint $table) => $table->dropColumn(['work', 'rubric_marks']));
        Schema::table('questions', fn (Blueprint $table) => $table->dropColumn(['work', 'rubric']));
    }
};
