<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The photo goeurogolf.com uses on a course's listing card (country course pages), which differs from the course page's
 * hero photo (`image`). Filled by `php artisan source:import --only=course-cards`; empty = the card uses `image`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('golf_courses', function (Blueprint $t) {
            $t->string('card_image')->nullable()->after('image');
        });
    }

    public function down(): void
    {
        Schema::table('golf_courses', function (Blueprint $t) {
            $t->dropColumn('card_image');
        });
    }
};
