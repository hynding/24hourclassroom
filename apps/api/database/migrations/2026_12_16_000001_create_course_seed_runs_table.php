<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per seeded-course run started from /admin/seeded-courses.
        // The run itself is a background `course:seed-*` process that updates
        // its row; the page polls it.
        Schema::create('course_seed_runs', function (Blueprint $table) {
            $table->id();
            $table->string('course', 64);
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 16)->index();
            $table->unsignedInteger('pid')->nullable();
            $table->text('message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_seed_runs');
    }
};
