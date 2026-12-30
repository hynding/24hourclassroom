<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The old API's own columns on users. The role is also the account's Spatie role (User keeps
// the two in step); google_id is not kept: a Google account is camis's provider "google".
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('teacher');
            $table->string('connect_code', 16)->nullable()->unique();
            $table->timestamp('deactivated_at', 3)->nullable();
            $table->string('look', 32)->nullable();
            $table->string('guardian_look', 32)->nullable();
            $table->foreignId('guardian_look_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['guardian_look_by']);
            $table->dropUnique(['connect_code']);
            $table->dropColumn(['role', 'connect_code', 'deactivated_at', 'look', 'guardian_look', 'guardian_look_by']);
        });
    }
};
