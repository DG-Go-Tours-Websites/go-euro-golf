<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Pages (Admin > Pages): home, team and thank-you here; About, Contact, Terms, Privacy, Testimonials, the content
 * pages (How to Book, Careers ...) and the hub pages (/destinations, /golf-courses, /golf-courses/{country}) come
 * from the goeurogolf.com copy via `source:import --only=pages,hubs --no-images` (photos are added by a later
 * `php artisan source:import`). Only creates missing rows, so admin edits survive reseeding.
 */
class PagesSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            'home' => ['title' => 'Home', 'content' => null,
                // the two package rows of the goeurogolf.com home page, in its order
                'data' => [
                    'signature' => ['mystic-south-west-ireland-golf-voyage', 'celtic-seascapes-the-south-west-dublin-links-tour', 'northern-ireland-golf-odyssey',
                        'ring-of-kerry-golf-experience', 'dublin-the-norths-links-adventure', 'wild-atlantic-way-north-west-golf-escape',
                        'dublins-fair-city-golf-expedition', 'emerald-isle-hidden-treasures-golf-journey'],
                    'escape' => ['pga-aroeira-lisbon-golf-experience', 'whisky-trail-golf-expedition', 'golfing-in-the-heart-of-london',
                        'exploring-the-fairways-of-south-wales', 'dublins-fair-city-golf-expedition', 'wales-golf-escape'],
                ],
                'seo_title' => 'GoEuroGolf | European Golf Tours: Ireland, Scotland, England, Wales, Portugal & Spain',
                'meta_description' => 'Bespoke golf tours for discerning golfers: from Scotland’s storied links to Spain’s sun-drenched fairways. Ireland, Scotland, England, Wales, Portugal and Spain. Get a free quote.'],
            'team' => ['title' => 'Meet Our Team', 'content' => null, 'data' => [],
                'seo_title' => 'Meet Our Team', 'meta_description' => 'Meet the golf travel specialists at Go Euro Golf.', 'noindex' => true],
            'thank-you' => ['title' => 'Thank you', 'content' => null, 'data' => [], 'seo_title' => 'Thank you for your enquiry', 'meta_description' => '', 'noindex' => true],
            // filled from the source copy by the import below; listed so the routes always find them
            'about' => ['title' => 'About Us', 'content' => null, 'data' => []],
            'contact' => ['title' => 'Contact Us', 'content' => null, 'data' => []],
            'terms' => ['title' => 'Terms and Conditions', 'content' => null, 'data' => [], 'seo_title' => 'Terms and Conditions'],
            'privacy' => ['title' => 'Privacy Policy', 'content' => null, 'data' => [], 'seo_title' => 'Privacy Policy'],
            'testimonials' => ['title' => 'Testimonials', 'content' => null, 'data' => []],
            'destinations' => ['title' => 'Destinations', 'content' => null, 'data' => []],
            'golf-courses' => ['title' => 'Golf Courses', 'content' => null, 'data' => []],
        ];

        foreach ($pages as $key => $p) {
            Page::firstOrCreate(['key' => $key], $p);
        }

        Artisan::call('source:import', ['--only' => 'pages,hubs', '--no-images' => true]);
    }
}
