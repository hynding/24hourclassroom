<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The old API's site_settings is a single-row table whose row exists from the first deploy, so no
// code path handles "no settings yet" (SiteSettings::current() also recreates it). Columns take
// their defaults.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('site_settings')->insertOrIgnore(['id' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('site_settings')->where('id', 1)->delete();
    }
};
