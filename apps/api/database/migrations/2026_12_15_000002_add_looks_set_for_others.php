<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // A look a connected guardian chose for this student, and who chose it.
            $table->string('guardian_look', 32)->nullable()->after('look');
            $table->foreignId('guardian_look_by')->nullable()->after('guardian_look')->constrained('users')->nullOnDelete();
        });
        Schema::table('classrooms', function (Blueprint $table) {
            $table->string('look', 32)->nullable()->after('grade_level');
        });
        Schema::table('courses', function (Blueprint $table) {
            $table->string('look', 32)->nullable()->after('grade_level');
        });
    }

    public function down(): void
    {
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn('look'));
        Schema::table('classrooms', fn (Blueprint $table) => $table->dropColumn('look'));
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('guardian_look_by');
            $table->dropColumn('guardian_look');
        });
    }
};
