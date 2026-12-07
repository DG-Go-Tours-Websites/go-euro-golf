<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\Page;
use App\Models\Setting;
use App\Services\ImageService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Imports the design photos in database/seed-images (GoEuroGolf's own images from goeurogolf.com, reused with the
 * owner's confirmation; source per file in credits.json, shown on /photo-credits; made by
 * scripts/source-import/seed-images-geg.php) and sets the home hero / share image. Views pick them by stem
 * (Media::byStem). `php artisan images:import-seed` (run on every deploy) imports any stem listed here that is not in
 * the library yet. Photos of packages, courses and pages come from `php artisan source:import`.
 */
class ImageSeeder extends Seeder
{
    public const ALT = [
        'geg-hero' => 'Golfers on a links course above the cliffs of the Atlantic coast',
        'geg-reviews' => 'A links golf course in evening light',
        'geg-why' => 'A golfer on a sunlit links fairway by the sea',
        'geg-travel-band' => 'A golf ball on the edge of the hole on a green',
        'geg-guide' => 'A golf club and ball on the fairway',
        'geg-country-ireland' => 'A links golf course on the coast of Ireland',
        'geg-country-scotland' => 'A links golf course on the coast of Scotland',
        'geg-country-england' => 'A championship golf course in England',
        'geg-country-wales' => 'A coastal golf course in Wales',
        'geg-country-portugal' => 'A golf course among pine trees in Portugal',
        'geg-country-spain' => 'A resort golf course in Spain',
        'geg-moment-ireland' => 'Wild Atlantic links in Ireland',
        'geg-moment-scotland' => 'Highland golf and heritage in Scotland',
        'geg-moment-england' => 'Timeless championship courses in England',
        'geg-moment-wales' => 'Coastal fairways and a castle in Wales',
        'geg-moment-portugal' => 'An Algarve golf escape in Portugal',
        'geg-moment-spain' => 'A Mediterranean golf retreat in Spain',
        'geg-collection-old-course' => 'The Old Course at St Andrews, Scotland',
        'geg-collection-royal-county-down' => 'Royal County Down, Newcastle, Northern Ireland',
        'geg-collection-lahinch' => 'Lahinch Golf Club, County Clare, Ireland',
        'geg-collection-glen' => 'The Glen Golf Club, North Berwick, Scotland',
        'geg-collection-dunbar' => 'Dunbar Golf Club, East Lothian, Scotland',
        'geg-collection-cruden-bay' => 'Cruden Bay Golf Club, Aberdeenshire, Scotland',
        'geg-page-hero' => 'A golf course in the evening light',
        'geg-country-hero' => 'A golf course on the coast',
        'geg-country-why' => 'A golf course fairway and green',
        'geg-courses-hero' => 'A links golf course by the sea',
        'geg-courses-why' => 'A golf course in a coastal landscape',
        'geg-about' => 'Golfers on a European golf trip with Go Euro Golf',
        'geg-about-2' => 'Estoril Golf Course in Portugal',
        'geg-contact' => 'Golfers on the course with Go Euro Golf',
        'geg-why-contact' => 'Golfers enjoying a round on a European golf trip',
        'geg-supplier-1' => 'A woman thinking, surrounded by question marks',
        'geg-supplier-2' => 'Delivery workers loading boxes into a van',
        'geg-supplier-3' => 'A man thinking',
        'geg-supplier-4' => 'A woman walking down the street listening to music',
        'geg-careers-1' => 'The Go Euro Golf team',
        'geg-careers-2' => 'Golfers on a European golf trip with Go Euro Golf',
        'geg-dest-ireland' => 'A golf course in Ireland',
        'geg-dest-scotland' => 'Dundonald Links golf course in Scotland',
        'geg-dest-portugal' => 'A golf course in Portugal',
        'geg-dest-england' => 'A golf course in England',
        'geg-dest-wales' => 'A golf course in Wales',
        'geg-dest-spain' => 'A golf course in Spain',
        'geg-menu-hero' => 'A clubhouse terrace above a golf course at sunset',
        'geg-menu-north' => 'Links golf course in the dunes above a sandy bay',
        'geg-menu-britain' => 'A golf green by the sea at sunset',
        'geg-menu-iberia' => 'Golfers on a green in front of a Mallorcan manor house',
        'geg-menu-ireland' => 'A golf course in Ireland',
        'geg-menu-scotland' => 'A links golf course in Scotland',
        'geg-menu-england' => 'A golf course in England',
        'geg-menu-wales' => 'A coastal golf course in Wales',
        'geg-menu-spain' => 'A golf course in Spain',
        'geg-menu-strand' => 'Links golf course in the dunes beside a river estuary in Ireland',
    ];

    public function run(): void
    {
        $dir = database_path('seed-images');
        if (! File::isDirectory($dir)) {
            return;
        }

        $svc = app(ImageService::class);
        foreach (self::ALT as $slug => $alt) {
            $file = "{$dir}/{$slug}.jpg";
            if (File::exists($file) && Media::where('original_name', "{$slug}.jpg")->doesntExist()) {
                $svc->store($file, $alt, "{$slug}.jpg");
            }
        }

        $hero = Media::where('original_name', 'geg-hero.jpg')->first();
        $home = Page::where('key', 'home')->first();
        if ($hero && $home && empty($home->data['hero_image'])) {
            $home->update(['data' => array_merge($home->data ?? [], ['hero_image' => $hero->path]), 'og_image' => $hero->path]);
            Setting::put('default_og_image', $hero->path);
        }
    }

    /** Stored path of a seeded photo, or null when it is not imported (e.g. in tests). */
    public static function path(?string $stem): ?string
    {
        return $stem ? Media::where('original_name', "{$stem}.jpg")->value('path') : null;
    }
}
