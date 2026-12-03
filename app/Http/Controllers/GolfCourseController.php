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
