<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The course's own film behind the hero of /golf-course/{slug}, as on goeurogolf.com: a YouTube or Vimeo link, or a
 * direct .mp4 / .webm URL (App\Support\VideoEmbed). Filled by `php artisan source:import --only=course-videos`
 * (course-videos.json, the links goeurogolf.com uses); Admin > Golf courses edits it; empty = the photo only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('golf_courses', function (Blueprint $t) {
            $t->string('hero_video', 500)->nullable()->after('card_image');
        });
    }

    public function down(): void
    {
        Schema::table('golf_courses', function (Blueprint $t) {
            $t->dropColumn('hero_video');
        });
    }
};
