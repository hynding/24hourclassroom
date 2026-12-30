<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// camis's models give every row a document_id, but the old domain code also writes rows with the
// query builder (daily counters, class rosters, the import), which do not. The app serves no
// Strapi document routes (apiActions: []), so such a row may go without one.
return new class extends Migration
{
    private const TABLES = ['answers', 'assignments', 'attempts', 'classroom_assignments', 'classroom_students',
        'classrooms', 'comment_reactions', 'comments', 'connections', 'course_items', 'course_seed_runs', 'courses',
        'daily_metrics', 'figures', 'follows', 'generations', 'integrations', 'material_shares', 'materials',
        'profiles', 'questions', 'site_settings', 'study_progress', 'tests', 'url_slugs'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('document_id', 24)->nullable()->change());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('document_id', 24)->nullable(false)->change());
        }
    }
};
