<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Go Euro Golf: golf courses (copied from goeurogolf.com/golf-course/*, Admin > Golf courses) linked to packages,
 * and the package fields the goeurogolf.com package pages show (subtitle, duration, "Golf Courses:" list, price
 * label, Accommodation / Transport / Map tabs). Packages may have no tour type: only some source packages carry
 * an experience tier (Signature, Premium, Classic).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('golf_courses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('destination_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('region', 80)->nullable();          // e.g. "South West" (goeurogolf.com location term)
            $t->string('founded', 120)->nullable();        // "Year Founded"
            $t->string('holes', 120)->nullable();          // "No. of Holes"
            $t->string('par', 255)->nullable();            // "No. of Par" (one line per course)
            $t->string('length', 255)->nullable();         // "Total Length" (one line per course)
            $t->string('summary', 500)->nullable();        // card / meta text
            $t->longText('highlights')->nullable();        // tab "Course Highlights" (rich text)
            $t->longText('facilities')->nullable();        // tab "Facilities"
            $t->longText('dining')->nullable();            // tab "Dining and Hospitality"
            $t->longText('events')->nullable();            // tab "Events Hosted"
            $t->longText('famous_visitors')->nullable();   // tab "Famous Visitors"
            $t->string('image')->nullable();               // cover photo (media path)
            $t->json('gallery')->nullable();               // media paths
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->string('seo_title')->nullable();
            $t->string('meta_description', 320)->nullable();
            $t->string('source_url')->nullable();
            $t->timestamps();
        });

        Schema::create('golf_course_package', function (Blueprint $t) {
            $t->foreignId('golf_course_id')->constrained()->cascadeOnDelete();
            $t->foreignId('package_id')->constrained()->cascadeOnDelete();
            $t->primary(['golf_course_id', 'package_id']);
        });

        // country page copy as on goeurogolf.com/{country}/ (hero headline, "Discover X's Finest Links", "Explore the magic of ...")
        Schema::table('destinations', function (Blueprint $t) {
            $t->string('headline', 200)->nullable()->after('tagline');
            $t->string('packages_title', 200)->nullable()->after('places');
            $t->string('why_title', 200)->nullable()->after('packages_title');
            $t->text('why_points')->nullable()->after('why_title');        // one per line
            $t->string('card_text', 300)->nullable()->after('why_points');  // text on the home/destinations cards
        });

        Schema::table('packages', function (Blueprint $t) {
            $t->foreignId('tour_type_id')->nullable()->change();
            $t->string('subtitle', 300)->nullable()->after('title');
            $t->string('duration', 60)->nullable()->after('nights');         // as shown, e.g. "7 Days & 6 Nights"
            $t->json('course_names')->nullable()->after('overnights');       // the "Golf Courses:" list as shown
            $t->string('price_label', 40)->nullable()->after('price_was');   // e.g. "per person"
            $t->longText('accommodation')->nullable()->after('exclusions');
            $t->longText('transport')->nullable()->after('accommodation');
            $t->string('map_image')->nullable()->after('transport');
        });
    }

    public function down(): void
    {
        Schema::table('packages', fn (Blueprint $t) => $t->dropColumn(['subtitle', 'duration', 'course_names', 'price_label', 'accommodation', 'transport', 'map_image']));
        Schema::table('destinations', fn (Blueprint $t) => $t->dropColumn(['headline', 'packages_title', 'why_title', 'why_points', 'card_text']));
        Schema::dropIfExists('golf_course_package');
        Schema::dropIfExists('golf_courses');
    }
};
