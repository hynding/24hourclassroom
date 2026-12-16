<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            // The public address the About, Privacy and Terms pages name.
            // Null = those pages say to use the site instead, so the existing
            // row needs no data migration.
            $table->string('contact_email', 191)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn('contact_email');
        });
    }
};
