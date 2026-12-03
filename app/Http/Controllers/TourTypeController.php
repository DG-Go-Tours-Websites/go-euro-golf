<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Testimonial;
use App\Models\TourType;
use App\Support\Seo;

/** /tours/{slug}: one experience tier (Signature, Premium, Classic Golf Tour, as on goeurogolf.com/experience-tier/*) and its packages. */
class TourTypeController extends Controller
{
    public function show(string $slug)
    {
        $type = TourType::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $packages = $type->packages()->published()->with(['tourType', 'destination', 'images'])->get();
        [$faqs, $ownFaqs] = Faq::forPage('tour_type_id', $type->id);

        return view('tours.show', [
            'type' => $type, 'packages' => $packages, 'faqs' => $ownFaqs ? $faqs : collect(),
            'testimonials' => Testimonial::forPage('tour_type_id', $type->id),
            'seo' => Seo::make($type->seo_title ?: $type->name.'s', $type->meta_description ?: ($type->summary ?: "{$type->name} packages: ".$packages->take(4)->pluck('title')->join(', ').'.'), [
                'image' => $type->image, 'schema' => $ownFaqs ? [Seo::faqSchema($faqs)] : [],
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => 'Golf Trips', 'url' => route('packages.index')], ['name' => $type->name, 'url' => route('tours.show', $type->slug)]],
            ]),
        ]);
    }
}
