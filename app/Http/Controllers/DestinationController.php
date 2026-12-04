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
    /**
     * "Packages: Explore Our Golf Trips!" on /destinations: the six packages goeurogolf.com/destinations/ shows, in its
     * order (checked 2026-12-04). The Destinations Page's data.packages (slugs) overrides this list.
     */
    public const PACKAGES = [
        'mystic-south-west-ireland-golf-voyage', 'celtic-coast-golf-retreat', 'golfing-the-north-wests-best',
        'lisbon-cascais-championship-golf-atlantic-coast-views', 'golf-glamour-in-catalonia', 'tee-off-in-north-wales',
    ];

    /** Country pages: the package order goeurogolf.com shows (checked 2026-12-04); unlisted packages follow in their usual order. */
    public const COUNTRY_PACKAGES = [
        'ireland' => ['mystic-south-west-ireland-golf-voyage', 'celtic-seascapes-the-south-west-dublin-links-tour', 'northern-ireland-golf-odyssey',
            'ring-of-kerry-golf-experience', 'dublin-the-norths-links-adventure', 'wild-atlantic-way-north-west-golf-escape',
            'dublins-fair-city-golf-expedition', 'emerald-isle-hidden-treasures-golf-journey'],
        'scotland' => ['scottish-castle-links-golf-experience', 'scottish-highlands-golf-safari', 'whisky-trail-golf-expedition',
            'celtic-coast-golf-retreat', 'lochs-and-links-golf-expedition', 'highland-heritage-golf-tour', 'island-links-adventure'],
        'england' => ['timeless-mackenzie-designs', 'the-surrey-sandbelt-experience', 'golfing-the-north-wests-best',
            'the-open-courses-adventure', 'golfing-in-the-heart-of-london'],
        'wales' => ['tee-off-in-north-wales', 'exploring-the-fairways-of-south-wales', 'wales-golf-adventure', 'wales-golf-escape'],
        'portugal' => ['signature-golf-retreat-from-ocean-cliffs-to-golden-dunes', 'algarve-fairways-seaside-escape', 'pga-aroeira-lisbon-golf-experience',
            'dom-pedro-vilamoura-golf-retreat', 'quinta-do-lago-golf-escape-a-luxury-algarve-fairway-experience', 'a-scenic-golf-tour-of-lisbon-beyond',
            'the-algarve-golf-leisure-escape', 'lisbon-cascais-championship-golf-atlantic-coast-views', 'algarve-golf-escape-championship-courses-coastal-luxury'],
        'spain' => ['camino-frances-luxury-golf-experience-northern-spains-historic-fairways', 'mallorcas-finest-fairways-coastal-scenery-refined-island-living',
            'costa-del-sol-golf-odyssey', 'sotogrande-golfing-excellence', 'golf-glamour-in-catalonia',
            'sotogrande-beyond-a-journey-through-andalusias-legendary-golf-courses'],
    ];

    /** Country pages whose hero course strip sits flush on the hero's bottom edge (owner's request 2026-12-04). */
    public const FLUSH_TICKER = ['scotland', 'england', 'wales', 'portugal', 'spain'];

    public function index()
    {
        $page = Page::byKey('destinations');
        $slugs = $page->data['packages'] ?? self::PACKAGES;
        $listed = fn () => Package::published()->whereHas('destination', fn ($q) => $q->where('is_active', true))->with(['tourType', 'destination', 'images']);
        $packages = $listed()->whereIn('slug', $slugs)->get()->sortBy(fn ($p) => array_search($p->slug, $slugs))->values();

        return view('destinations.index', [
            'page' => $page,
            'destinations' => Destination::withListedCounts(Destination::active()->get()),
            'packages' => $packages->isNotEmpty() ? $packages : $listed()->get(),   // none of the slugs published: every package, as before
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
        if ($order = self::COUNTRY_PACKAGES[$slug] ?? null) {
            $packages = $packages->sortBy(fn ($p) => [($i = array_search($p->slug, $order, true)) === false ? 1 : 0, $i === false ? 0 : $i])->values();
        }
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
