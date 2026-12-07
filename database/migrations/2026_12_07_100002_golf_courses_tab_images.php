<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The photos of each tab of a course page, as on goeurogolf.com: {"highlights": [path], "facilities": [path],
 * "dining": [path, path], "events": [path], "famous_visitors": [path]} (GolfCourse::TAB_PHOTOS). Filled by
 * `php artisan source:import --only=course-tab-photos`; Admin > Golf courses edits them; empty = gallery photos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('golf_courses', function (Blueprint $t) {
            $t->json('tab_images')->nullable()->after('gallery');
        });
    }

    public function down(): void
    {
        Schema::table('golf_courses', function (Blueprint $t) {
            $t->dropColumn('tab_images');
        });
    }
};
