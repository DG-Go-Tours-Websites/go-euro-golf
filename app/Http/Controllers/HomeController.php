<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Faq;
use App\Models\GolfCourse;
use App\Models\Package;
use App\Models\Page;
use App\Models\Testimonial;
use App\Support\Seo;

/**
 * Home page, a copy of the goeurogolf.com home page (2026-12-03). The two package rows ("Explore Our Signature Golf Trips"
 * and "Planning Your Next Golf Escape?") list the package slugs stored in the home Page's data (`signature`, `escape`,
 * set by source:import as on the source); when a list is empty the featured / first published packages are shown.
 */
class HomeController extends Controller
{
    /** The six courses of "The course collection", in the source's order: slug => [place line, three facts]. */
    public const COLLECTION = [
        'the-old-course-at-st-andrews' => ['St Andrews · Scotland', 'The Old Course', ['Par 72', 'Golf recorded 1552', 'Historic links'], 'geg-collection-old-course'],
        'royal-county-down-golf-club' => ['Newcastle · Northern Ireland', 'Royal County Down', ['Championship course', 'Club founded 1889', 'Coastal links'], 'geg-collection-royal-county-down'],
        'lahinch-golf-club' => ['County Clare · Ireland', 'Lahinch Golf Club', ['Old Course', 'First played 1892', 'Atlantic links'], 'geg-collection-lahinch'],
        'glen-golf-club-north-berwick' => ['North Berwick, East Lothian, Scotland', 'Glen Golf Club', ['18 holes', 'Opened 1906', 'Coastal links'], 'geg-collection-glen'],
        'dunbar-golf-club' => ['Dunbar, East Lothian, Scotland', 'Dunbar Golf Club', ['18 holes', 'Established 1856', 'Coastal links'], 'geg-collection-dunbar'],
        'cruden-bay-golf-club' => ['Cruden Bay, Aberdeenshire, Scotland', 'Cruden Bay Golf Club', ['18 Holes', 'Opened 1899', 'Classic links'], 'geg-collection-cruden-bay'],
    ];

    public function __invoke()
    {
        $page = Page::byKey('home');
        $with = ['tourType', 'destination', 'images'];
        $pick = function (string $key, int $take) use ($page, $with) {
            $slugs = $page->data[$key] ?? [];
            $list = $slugs ? Package::published()->with($with)->whereIn('slug', $slugs)->get()->sortBy(fn ($p) => array_search($p->slug, $slugs))->values() : collect();

            return $list->isNotEmpty() ? $list : Package::published()->orderByDesc('is_featured')->with($with)->take($take)->get();
        };

        return view('home', [
            'page' => $page,
            'signature' => $pick('signature', 12),
            'escape' => $pick('escape', 6),
            'destinations' => Destination::active()->get(),
            'courses' => GolfCourse::where('is_active', true)->whereIn('slug', array_keys(self::COLLECTION))->get()->keyBy('slug'),
            'testimonials' => Testimonial::forPage(),
            'faqs' => Faq::home()->get(),
            'seo' => Seo::make($page->seo_title, $page->meta_description, [
                'image' => $page->og_image, 'noindex' => $page->noindex,
            ]),
        ]);
    }
}
