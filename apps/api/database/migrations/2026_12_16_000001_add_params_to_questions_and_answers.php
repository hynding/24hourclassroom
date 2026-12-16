<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            // Randomized numbers (App\Support\Math\Params); null = fixed question.
            $table->json('params')->nullable()->after('answer');
        });
        Schema::table('answers', function (Blueprint $table) {
            // The values this student was given, kept at grading time so the
            // review shows the same numbers even after the author edits.
            $table->json('drawn')->nullable()->after('response');
        });
    }

    public function down(): void
    {
        Schema::table('answers', fn (Blueprint $table) => $table->dropColumn('drawn'));
        Schema::table('questions', fn (Blueprint $table) => $table->dropColumn('params'));
    }
};
