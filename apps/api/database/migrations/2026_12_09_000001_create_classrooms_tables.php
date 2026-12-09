<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Classes (App\Support\Classrooms): a teacher's roster with a join code,
     * and the tests assigned to the whole class. Each class assignment is
     * fanned out to one ordinary `assignments` row per student, which carries
     * the class that made it (`classroom_id`), so everything that reads
     * assignments (Up next, results, grading, gradebook, guardians) works
     * unchanged. Deleting a class keeps its students' assignments and work.
     */
    public function up(): void
    {
        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('grade_level', 20)->nullable();
            $table->string('join_code', 12)->unique();
            $table->boolean('join_open')->default(true);
            $table->timestamps();

            $table->index('user_id');
        });

        Schema::create('classroom_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['classroom_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('classroom_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_id')->constrained()->cascadeOnDelete();
            // Set when the test came in as part of a course, so the class
            // page can group a course's tests and remove them together.
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('due_at')->nullable();
            $table->timestamps();

            $table->unique(['classroom_id', 'test_id']);
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->foreignId('classroom_id')->nullable()->after('teacher_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('classroom_id');
        });
        Schema::dropIfExists('classroom_assignments');
        Schema::dropIfExists('classroom_students');
        Schema::dropIfExists('classrooms');
    }
};
