<?php

namespace App\Http\Controllers\Admin;

use App\Models\Destination;
use App\Models\Faq;
use App\Models\Package;
use App\Models\PackageImage;
use App\Models\TourType;
use App\Services\ImageService;
use Illuminate\Http\Request;

class PackageController extends AdminController
{
    public function index(Request $request)
    {
        $view = $request->input('view') === 'trash' ? 'trash' : 'all';
        $types = TourType::orderBy('sort')->get();
        $type = $types->firstWhere('slug', $request->input('type'));   // optional filter: show one tour type only
        $typeCounts = Package::query()->when($view === 'trash', fn ($q) => $q->onlyTrashed())->selectRaw('tour_type_id, count(*) as n')->groupBy('tour_type_id')->pluck('n', 'tour_type_id');
        $packages = Package::with(['tourType', 'destination'])
            ->when($view === 'trash', fn ($q) => $q->onlyTrashed())
            ->when($type, fn ($q) => $q->where('tour_type_id', $type->id))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->input('q').'%'))
            ->orderBy('sort')->orderBy('title')->get();
        $trashCount = Package::onlyTrashed()->count();

        return view('admin.packages.index', compact('packages', 'view', 'trashCount', 'types', 'type', 'typeCounts'));
    }

    public function create()
    {
        return view('admin.packages.form', $this->formData(new Package(['currency' => 'EUR', 'nights' => 5, 'is_published' => false, 'sort' => 0])));
    }

    public function store(Request $request)
    {
        $package = new Package();
        $this->versioned($package, fn () => $this->save($request, $package));

        return redirect()->route('admin.packages.edit', $package)->with('status', 'Package created. Add gallery images below.');
    }

    public function edit(Package $package)
    {
        return view('admin.packages.form', $this->formData($package->load(['images', 'faqs'])));
    }

    public function update(Request $request, Package $package)
    {
        $this->versioned($package, fn () => $this->save($request, $package));

        return redirect()->route('admin.packages.edit', $package)->with('status', 'Package saved.');
    }

    public function destroy(Package $package)
    {
        $this->versioned($package, fn () => $package->delete());

        return redirect()->route('admin.packages.index')->with('status', 'Package moved to trash. You can restore it from the Trash tab.');
    }

    /** Bulk actions on the ticked packages: trash, restore, publish, unpublish, sample, unsample, feature, unfeature. */
    public function bulk(Request $request, string $action)
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']], ['ids.required' => 'Tick at least one package first.'])['ids'];
        $packages = Package::withTrashed()->whereIn('id', $ids);

        $changes = [
            'publish' => ['is_published' => true], 'unpublish' => ['is_published' => false],
            'sample' => ['is_sample' => true], 'unsample' => ['is_sample' => false],
            'feature' => ['is_featured' => true], 'unfeature' => ['is_featured' => false],
        ];
        if ($action === 'trash') {
            $count = Package::whereIn('id', $ids)->get()->each(fn ($p) => $this->versioned($p, fn () => $p->delete()))->count();
            $done = 'moved to trash';
        } elseif ($action === 'restore') {
            abort_if($request->user('admin')?->isEditor(), 403, 'Only administrators can restore.');
            $count = $packages->onlyTrashed()->get()->each(fn ($p) => $this->versioned($p, fn () => $p->restore(), 'restored'))->count();
            $done = 'restored';
        } else {
            $count = Package::whereIn('id', $ids)->get()->each(fn ($p) => $this->versioned($p, fn () => $p->update($changes[$action])))->count();   // one by one, so each change has its own History entry
            $done = ['publish' => 'published', 'unpublish' => 'unpublished', 'sample' => 'marked as sample', 'unsample' => 'marked as not sample', 'feature' => 'featured on the home page', 'unfeature' => 'unfeatured'][$action];
        }

        return back()->with('status', $count.' '.($count === 1 ? 'package' : 'packages').' '.$done.'.');
    }

    public function toggle(Package $package, string $field)
    {
        $this->versioned($package, fn () => $package->update([$field => ! $package->$field]));

        return back()->with('status', $field === 'is_published' ? ($package->is_published ? 'Package published.' : 'Package unpublished.') : ($package->is_featured ? 'Package featured on the home page.' : 'Package removed from featured.'));
    }

    public function duplicate(Package $package)
    {
        $copy = $package->replicate();
        $copy->title = $package->title.' (copy)';
        $copy->slug = $this->slug(Package::class, $package->slug.'-copy', 'package-copy');
        $copy->is_published = false;
        $copy->is_featured = false;
        $this->versioned($copy, function () use ($copy, $package) {
        $copy->save();
        $copy->travelStyles()->sync($package->travelStyles()->pluck('travel_styles.id'));
        $copy->golfCourses()->sync($package->golfCourses()->pluck('golf_courses.id'));
        $copy->featuredDestinations()->sync($package->featuredDestinations()->pluck('destinations.id'));
        foreach ($package->images as $img) {
            PackageImage::create(['package_id' => $copy->id, 'path' => $img->path, 'alt' => $img->alt, 'sort' => $img->sort]);
        }
        foreach ($package->faqs as $faq) {
            Faq::create(['package_id' => $copy->id, 'question' => $faq->question, 'answer' => $faq->answer, 'sort' => $faq->sort]);
        }
        });

        return redirect()->route('admin.packages.edit', $copy)->with('status', 'Duplicated as an unpublished draft.');
    }

    public function reorder(Request $request)
    {
        $order = (array) $request->input('sort', []);
        \Illuminate\Support\Facades\DB::transaction(function () use ($order) {
            foreach (Package::whereIn('id', array_keys($order))->get() as $package) {
                $this->versioned($package, fn () => $package->update(['sort' => (int) $order[$package->id]]));
            }
        });

        return back()->with('status', 'Order saved.');
    }

    private function formData(Package $package): array
    {
        return [
            'package' => $package, 'types' => ['' => 'None (no experience tier)'] + TourType::orderBy('sort')->pluck('name', 'id')->all(),
            'destinations' => ['' => 'None'] + Destination::orderBy('sort')->pluck('name', 'id')->all(),
            'courses' => \App\Models\GolfCourse::with('destination')->orderBy('name')->get()->mapWithKeys(fn ($c) => [$c->id => $c->name.($c->destination ? ' ('.$c->destination->name.')' : '')])->all(),
            'courseIds' => $package->exists ? $package->golfCourses()->pluck('golf_courses.id')->all() : [],
            'styles' => \App\Models\TravelStyle::orderBy('sort')->pluck('name', 'id')->all(),
            'styleIds' => $package->exists ? $package->travelStyles()->pluck('travel_styles.id')->all() : [],
            'mediaOptions' => \App\Models\Media::orderBy('alt')->get()->map(fn ($m) => ['path' => $m->path, 'alt' => $m->alt ?: $m->path, 'thumb' => $m->url(480)])->all(),
            'featuredDestIds' => $package->exists ? $package->featuredDestinations()->pluck('destinations.id')->all() : [],
        ];
    }

    /** Validates, sanitises and saves the package form. Also used by History "Restore" so it passes the same rules. */
    public function save(Request $request, Package $package): void
    {
        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150'],
            'tour_type_id' => ['nullable', 'exists:tour_types,id'],
            'subtitle' => ['nullable', 'string', 'max:300'],
            'duration' => ['nullable', 'string', 'max:60'],
            'course_names' => ['nullable', 'string', 'max:3000'],
            'price_label' => ['nullable', 'string', 'max:40'],
            'accommodation' => ['nullable', 'string', 'max:20000'],
            'transport' => ['nullable', 'string', 'max:20000'],
            'map_image' => ['nullable', 'string', 'max:255', 'exists:media,path'],
            'golf_courses' => ['nullable', 'array'],
            'golf_courses.*' => ['integer', 'exists:golf_courses,id'],
            'destination_id' => ['nullable', 'exists:destinations,id'],
            'travel_styles' => ['nullable', 'array'],
            'travel_styles.*' => ['integer', 'exists:travel_styles,id'],
            'featured_destinations' => ['nullable', 'array'],
            'featured_destinations.*' => ['integer', 'exists:destinations,id'],
            'nights' => ['required', 'integer', 'min:1', 'max:60'],
            'price_from' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'price_was' => ['nullable', 'numeric', 'min:0', 'max:1000000', function ($attr, $value, $fail) use ($request) {
                $current = $request->input('price_from');
                if (filled($value) && (! is_numeric($current) || (float) $value <= (float) $current)) {
                    $fail('The From price is the old price shown crossed out, so it must be higher than the current price (and the current price must be filled in). To show a discount, put the higher price here and the lower price in Current price per person. Otherwise leave this empty.');
                }
            }],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'review_count' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'currency' => ['required', 'in:USD,EUR,GBP,CAD,AUD'],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:50000'],
            'highlights' => ['nullable', 'array', 'max:12'],
            'highlights.*.title' => ['nullable', 'string', 'max:150'],
            'highlights.*.text' => ['nullable', 'string', 'max:500'],
            'highlights.*.image' => ['nullable', 'string', 'max:255', 'exists:media,path'],
            'inclusions' => ['nullable', 'string', 'max:5000'],
            'exclusions' => ['nullable', 'string', 'max:5000'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'og_image' => ['nullable', 'string', 'max:255'],
            'itinerary' => ['nullable', 'array', 'max:60'],
            'itinerary.*.title' => ['nullable', 'string', 'max:150'],
            'itinerary.*.body' => ['nullable', 'string', 'max:3000'],
            'faqs' => ['nullable', 'array', 'max:30'],
            'faqs.*.question' => ['nullable', 'string', 'max:250'],
            'faqs.*.answer' => ['nullable', 'string', 'max:3000'],
            'images' => ['nullable', 'array'],
            'images.*.alt' => ['required', 'string', 'max:200'],
            'images.*.sort' => ['nullable', 'integer'],
            'new_images' => ['nullable', 'array', 'max:6'],
            'new_images.*.file' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:min_width=400,min_height=300'],
            'new_images.*.alt' => ['required_with:new_images.*.file', 'nullable', 'string', 'max:200'],
        ];
        $this->stripBrandFromSeoTitle($request);
        $data = $request->validate($rules);

        $package->fill([
            'title' => $data['title'],
            'slug' => $this->slug(Package::class, $data['slug'] ?? null, $data['title'], $package->id),
            'tour_type_id' => $data['tour_type_id'] ?? null, 'destination_id' => $data['destination_id'],
            'subtitle' => $data['subtitle'] ?? null, 'duration' => $data['duration'] ?? null, 'course_names' => $this->lines($data['course_names'] ?? ''),
            'price_label' => $data['price_label'] ?? null, 'accommodation' => $this->clean($data['accommodation'] ?? null),
            'transport' => $this->clean($data['transport'] ?? null), 'map_image' => $data['map_image'] ?? null,
            'nights' => $data['nights'], 'price_from' => $data['price_from'] ?? null, 'price_was' => $data['price_was'] ?? null, 'rating' => $data['rating'] ?? null, 'review_count' => $data['review_count'] ?? null, 'currency' => $data['currency'],
            'summary' => $data['summary'] ?? null,
            'description' => $this->clean($data['description'] ?? null),
            'highlights' => collect($data['highlights'] ?? [])->filter(fn ($h) => filled($h['title'] ?? null))
                ->map(fn ($h) => ['title' => trim($h['title']), 'text' => trim((string) ($h['text'] ?? '')), 'image' => ($h['image'] ?? null) ?: null])->values()->all(),
            'inclusions' => $this->lines($data['inclusions'] ?? ''),
            'exclusions' => $this->lines($data['exclusions'] ?? ''),
            // day photos (copied from goeurogolf.com) are not edited in the form: keep them when the day keeps its title
            'itinerary' => collect($data['itinerary'] ?? [])->filter(fn ($d) => filled($d['title'] ?? null))
                ->map(fn ($d) => array_filter(['title' => $d['title'], 'body' => $d['body'] ?? '',
                    'images' => collect($package->itinerary ?? [])->firstWhere('title', $d['title'])['images'] ?? null], fn ($v) => $v !== null))->values()->all(),
            'is_published' => $request->boolean('is_published'), 'is_featured' => $request->boolean('is_featured'),
            'is_sample' => $request->boolean('is_sample'), 'noindex' => $request->boolean('noindex'),
            'sort' => $data['sort'] ?? 0,
            'seo_title' => $data['seo_title'] ?? null, 'meta_description' => $data['meta_description'] ?? null,
            'og_image' => $data['og_image'] ?? null,
        ])->save();

        $this->syncKeepingTrashed($package->travelStyles(), $data['travel_styles'] ?? []);
        $this->syncKeepingTrashed($package->golfCourses(), $data['golf_courses'] ?? []);
        // the main destination is always listed, so only the extra ones are stored
        $this->syncKeepingTrashed($package->featuredDestinations(), array_values(array_diff(array_map('intval', $data['featured_destinations'] ?? []), [(int) $package->destination_id])));

        // FAQs: replaced wholesale (they belong to the package, so they skip the Trash; the History snapshot keeps them)
        $package->faqs()->forceDelete();
        foreach (collect($data['faqs'] ?? [])->filter(fn ($f) => filled($f['question'] ?? null) && filled($f['answer'] ?? null))->values() as $i => $f) {
            Faq::create(['package_id' => $package->id, 'question' => $f['question'], 'answer' => $f['answer'], 'sort' => $i]);
        }

        // Existing gallery images: alt, order, delete
        foreach ($package->images()->get() as $img) {
            $row = $request->input("images.{$img->id}");
            if (! $row || ! empty($row['delete'])) {
                $img->delete();

                continue;
            }
            $img->update(['alt' => $row['alt'], 'sort' => (int) ($row['sort'] ?? 0)]);
        }
        // New uploads
        $next = (int) $package->images()->max('sort') + 1;
        foreach ($request->file('new_images', []) as $i => $row) {
            if (! isset($row['file'])) {
                continue;
            }
            $media = app(ImageService::class)->store($row['file'], (string) $request->input("new_images.{$i}.alt"));
            PackageImage::create(['package_id' => $package->id, 'path' => $media->path, 'alt' => $media->alt, 'sort' => $next++]);
        }
    }
}
