<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\GolfCourse;
use App\Models\Page;
use App\Models\Testimonial;
use App\Support\Seo;
use App\Support\Text;

/**
 * Golf courses, copied from goeurogolf.com:
 *  /golf-courses            the course collection (one tile per country hub)      Page "golf-courses"
 *  /golf-courses/{country}  a country's courses (hero, "Discover X's finest", grid) Page "courses-{country}"
 *  /golf-course/{slug}      one course: facts, five tabs, photos, its packages     Admin > Golf courses
 * Hub copy is in the page's data (hero, ticker, why, courses, tiles), loaded by source:import from hubs.json.
 */
class GolfCourseController extends Controller
{
    /**
     * Country course pages: the courses goeurogolf.com lists, in its order (checked 2026-12-04); a country with a list shows
     * only those. Card photos: course-cards.json via source:import --only=course-cards.
     */
    public const COURSE_LISTS = [
        'ireland' => [
            'killeen-castle-golf-club', 'castlerock-golf-club', 'ardglass-golf-club',
            'portstewart-golf-club', 'royal-county-down-golf-club', 'royal-portrush-golf-club',
            'county-louth-golf-club-baltray', 'portmarnock-golf-club', 'portmarnock-resort-and-jameson-golf-links',
            'royal-dublin-golf-club', 'the-european-golf-club', 'the-island-golf-club',
            'ballybunion-cashen-course', 'adare-manor-golf-club', 'dooks-golf-links',
            'lahinch-golf-club', 'old-head-of-kinsale-golf-club', 'tralee-golf-club',
            'trump-international-doonbeg', 'waterville-golf-club', 'killarney-golf-and-fishing-club',
            'ballybunion-old-course', 'ballyliffin-golf-club', 'county-sligo-golf-club',
            'donegal-golf-club', 'enniscrone-golf-club', 'narin-and-portnoo-golf-club',
            'portsalon-golf-club', 'rosapenna-golf-resort',
        ],
        'scotland' => [
            'royal-aberdeen-golf-club-balgownie-course', 'cruden-bay-golf-club', 'prestwick-golf-club',
            'north-berwick-golf-club-west-links', 'kingsbarns-golf-links', 'carnoustie-golf-links-championship-course',
            'royal-dornoch-golf-club', 'the-old-course-at-st-andrews',
        ],
    ];

    /** Country course pages whose hero course strip sits flush on the hero's bottom edge (owner's request 2026-12-04). */
    public const FLUSH_TICKER = ['ireland', 'scotland', 'england', 'wales', 'portugal', 'spain'];

    public function index()
    {
        $page = Page::byKey('golf-courses');
        $destinations = Destination::active()->withCount(['golfCourses' => fn ($q) => $q->where('is_active', true)])->get();

        return view('golf-courses.index', [
            'page' => $page, 'destinations' => $destinations, 'testimonials' => Testimonial::forPage(),
            'seo' => Seo::make($page->seo_title ?: 'Golf Courses', $page->meta_description, [
                'image' => $page->og_image,
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => 'Golf Courses', 'url' => route('golf-courses.index')]],
            ]),
        ]);
    }

    public function country(string $country)
    {
        $destination = Destination::where('slug', $country)->where('is_active', true)->firstOrFail();
        $page = Page::where('key', "courses-{$destination->slug}")->first();
        $courses = GolfCourse::active()->where('destination_id', $destination->id)->get();
        if ($list = self::COURSE_LISTS[$destination->slug] ?? null) {
            // the source's list in its order, then courses added in the admin (no source_url); other imported courses are left out, as on the source
            $courses = $courses->filter(fn ($c) => in_array($c->slug, $list, true) || ! $c->source_url)
                ->sortBy(fn ($c) => ($i = array_search($c->slug, $list, true)) === false ? PHP_INT_MAX : $i)->values();
        }
        $title = $page?->title ?: $destination->name.' Golf Courses';

        return view('golf-courses.country', [
            'destination' => $destination, 'page' => $page, 'data' => $page?->data ?? [], 'courses' => $courses,
            'testimonials' => Testimonial::forPage('destination_id', $destination->id),
            'seo' => Seo::make($page?->seo_title ?: $title, $page?->meta_description ?: "{$destination->name} golf courses: ".$courses->take(6)->pluck('name')->join(', ').'.', [
                'image' => $page?->og_image ?: $destination->image,
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => 'Golf Courses', 'url' => route('golf-courses.index')], ['name' => $title, 'url' => route('golf-courses.country', $destination->slug)]],
            ]),
        ]);
    }

    public function show(string $slug)
    {
        $course = GolfCourse::where('slug', $slug)->where('is_active', true)->with('destination')->firstOrFail();
        $packages = $course->packages()->published()->with(['tourType', 'destination', 'images'])->get();
        $crumbs = [['name' => 'Home', 'url' => url('/')], ['name' => 'Golf Courses', 'url' => route('golf-courses.index')]];
        if ($course->destination?->is_active) {
            $crumbs[] = ['name' => $course->destination->name.' Golf Courses', 'url' => route('golf-courses.country', $course->destination->slug)];
        }
        $crumbs[] = ['name' => $course->name, 'url' => $course->url()];

        return view('golf-courses.show', [
            'course' => $course, 'packages' => $packages, 'testimonials' => Testimonial::forPage(),
            'seo' => Seo::make($course->seo_title ?: $course->name, $course->meta_description ?: ($course->summary
                ?: $course->name.($course->destination ? ', '.$course->destination->name : '').': course facts, facilities, dining, events and golf packages that play it.'), [
                'image' => $course->image, 'type' => 'article', 'breadcrumbs' => $crumbs,
                'schema' => [array_filter([
                    '@context' => 'https://schema.org', '@type' => 'GolfCourse', 'name' => $course->name, 'url' => $course->url(),
                    'description' => $course->summary, 'image' => $course->image ? \App\Models\Media::forPath($course->image)?->url() : null,
                    'address' => $course->destination ? ['@type' => 'PostalAddress', 'addressCountry' => $course->destination->name] : null,
                ])],
            ]),
        ]);
    }
}
