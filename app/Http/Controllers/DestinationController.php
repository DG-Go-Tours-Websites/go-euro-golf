<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Faq;
use App\Models\Package;
use App\Models\Page;
use App\Models\Testimonial;
use App\Support\Seo;
use App\Support\Text;

/**
 * /destinations (copy of goeurogolf.com/destinations/) and one page per country (copy of goeurogolf.com/{country}/:
 * hero + survey + course ticker, the country's packages, "Explore the magic of ..." block, reviews, experience, savings
 * guide, contact). The country copy lives on the destination row (Admin > Destinations).
 */
class DestinationController extends Controller
{
    public function index()
    {
        $page = Page::byKey('destinations');

        return view('destinations.index', [
            'page' => $page,
            'destinations' => Destination::withListedCounts(Destination::active()->get()),
            'packages' => Package::published()->whereHas('destination', fn ($q) => $q->where('is_active', true))->with(['tourType', 'destination', 'images'])->get(),
            'testimonials' => Testimonial::forPage(),
            'seo' => Seo::make($page->seo_title ?: 'Destinations', $page->meta_description, [
                'image' => $page->og_image,
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => 'Destinations', 'url' => route('destinations.index')]],
            ]),
        ]);
    }

    public function show(string $slug)
    {
        $destination = Destination::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $packages = Package::published()->listedOn($destination)->with(['tourType', 'destination', 'images'])->get();
        [$faqs, $ownFaqs] = Faq::forPage('destination_id', $destination->id);

        return view('destinations.show', [
            'destination' => $destination, 'packages' => $packages, 'faqs' => $ownFaqs ? $faqs : collect(),
            'testimonials' => Testimonial::forPage('destination_id', $destination->id),
            'seo' => Seo::make($destination->seo_title ?: $destination->name.' Golf Tours', $destination->meta_description ?: ($destination->summary ?: Text::plain($destination->headline)), [
                'image' => $destination->image, 'schema' => $ownFaqs ? [Seo::faqSchema($faqs)] : [],
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => 'Destinations', 'url' => route('destinations.index')], ['name' => $destination->name, 'url' => route('destinations.show', $destination->slug)]],
            ]),
        ]);
    }
}
