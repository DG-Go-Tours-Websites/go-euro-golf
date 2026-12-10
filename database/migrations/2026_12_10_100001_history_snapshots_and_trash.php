<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** History: full before/after snapshots per entry (roll back); soft delete (Trash) for versioned content. Enquiries are not touched. */
return new class extends Migration
{
    private const TRASHABLE = ['tour_types', 'destinations', 'travel_styles', 'golf_courses', 'posts', 'testimonials', 'faqs', 'team_members', 'quiz_steps', 'code_snippets'];

    public function up(): void
    {
        foreach (self::TRASHABLE as $name) {
            Schema::table($name, fn (Blueprint $t) => $t->softDeletes());
        }
        Schema::table('activity_logs', function (Blueprint $t) {
            $t->string('subject_model', 100)->nullable()->index();
            $t->longText('before')->nullable();
            $t->longText('after')->nullable();
            $t->unsignedBigInteger('restored_from_id')->nullable();
        });
    }

    public function down(): void
    {
        foreach (self::TRASHABLE as $name) {
            Schema::table($name, fn (Blueprint $t) => $t->dropSoftDeletes());
        }
        Schema::table('activity_logs', fn (Blueprint $t) => $t->dropColumn(['subject_model', 'before', 'after', 'restored_from_id']));
    }
};
