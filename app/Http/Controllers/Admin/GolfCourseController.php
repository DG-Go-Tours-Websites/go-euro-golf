<?php

namespace App\Http\Controllers\Admin;

use App\Models\Destination;
use App\Models\GolfCourse;
use App\Models\Package;
use Illuminate\Http\Request;

/** Golf course pages (/golf-course/{slug}), copied from goeurogolf.com. Editors can manage them (AdminUser::EDITOR_AREAS). */
class GolfCourseController extends AdminController
{
    public function index(Request $request)
    {
        $destinations = Destination::orderBy('sort')->get();
        $country = $destinations->firstWhere('slug', $request->input('country'));
        $items = GolfCourse::with('destination')->withCount('packages')
            ->when($country, fn ($q) => $q->where('destination_id', $country->id))
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->input('q').'%'))
            ->orderBy('sort')->orderBy('name')->get();

        return view('admin.golf-courses.index', compact('items', 'destinations', 'country'));
    }

    public function create()
    {
        return view('admin.golf-courses.form', $this->formData(new GolfCourse(['is_active' => true, 'sort' => (int) GolfCourse::max('sort') + 1])));
    }

    public function store(Request $request)
    {
        $course = new GolfCourse();
        $this->versioned($course, fn () => $this->save($request, $course));

        return redirect()->route('admin.golf-courses.edit', $course)->with('status', 'Golf course added.');
    }

    public function edit(GolfCourse $golf_course)
    {
        return view('admin.golf-courses.form', $this->formData($golf_course));
    }

    public function update(Request $request, GolfCourse $golf_course)
    {
        $this->versioned($golf_course, fn () => $this->save($request, $golf_course));

        return redirect()->route('admin.golf-courses.edit', $golf_course)->with('status', 'Golf course saved.');
    }

    public function destroy(GolfCourse $golf_course)
    {
        $this->versioned($golf_course, fn () => $golf_course->delete());

        return redirect()->route('admin.golf-courses.index')->with('status', 'Golf course moved to the Trash.');
    }

    private function formData(GolfCourse $course): array
    {
        return [
            'item' => $course,
            'destinations' => ['' => 'None'] + Destination::orderBy('sort')->pluck('name', 'id')->all(),
            'packages' => Package::orderBy('title')->pluck('title', 'id')->all(),
            'packageIds' => $course->exists ? $course->packages()->pluck('packages.id')->all() : [],
        ];
    }

    /** Validates, sanitises and saves the form. Also used by History "Restore". */
    public function save(Request $request, GolfCourse $course): void
    {
        $this->stripBrandFromSeoTitle($request);
        $rich = array_fill_keys(array_keys(GolfCourse::TABS), ['nullable', 'string', 'max:30000']);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150'],
            'destination_id' => ['nullable', 'exists:destinations,id'],
            'region' => ['nullable', 'string', 'max:80'],
            'founded' => ['nullable', 'string', 'max:120'],
            'holes' => ['nullable', 'string', 'max:120'],
            'par' => ['nullable', 'string', 'max:255'],
            'length' => ['nullable', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:500'],
            'hero_video' => ['nullable', 'string', 'max:500', function ($attr, $value, $fail) {
                if (! \App\Support\VideoEmbed::background($value)) {
                    $fail('Use a YouTube or Vimeo link, or an https link to an .mp4 or .webm file.');
                }
            }],
            'packages' => ['nullable', 'array'],
            'packages.*' => ['integer', 'exists:packages,id'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:320'],
        ] + $rich + $this->imageRules() + $this->tabPhotoRules());

        $course->fill([
            'name' => $data['name'],
            'slug' => $this->slug(GolfCourse::class, $data['slug'] ?? null, $data['name'], $course->id),
            'destination_id' => $data['destination_id'] ?? null, 'region' => $data['region'] ?? null,
            'founded' => $data['founded'] ?? null, 'holes' => $data['holes'] ?? null, 'par' => $data['par'] ?? null, 'length' => $data['length'] ?? null,
            'summary' => $data['summary'] ?? null, 'hero_video' => $data['hero_video'] ?? null,
            'sort' => $data['sort'] ?? 0, 'is_active' => $request->boolean('is_active'),
            'image' => $this->handleImage($request, 'image', $course->image),
            'tab_images' => $this->tabPhotos($request, $course),
            'seo_title' => $data['seo_title'] ?? null, 'meta_description' => $data['meta_description'] ?? null,
        ] + collect(GolfCourse::TABS)->map(fn ($t, $col) => $this->clean($data[$col] ?? null))->all())->save();

        $this->syncKeepingTrashed($course->packages(), $data['packages'] ?? []);
    }

    /** Upload fields of the tab photos: tab_{column}_{n} (GolfCourse::TAB_PHOTOS). */
    private function tabPhotoRules(): array
    {
        $rules = [];
        foreach (GolfCourse::TAB_PHOTOS as $col => $count) {
            foreach (range(0, $count - 1) as $i) {
                $rules += $this->imageRules("tab_{$col}_{$i}");
            }
        }

        return $rules;
    }

    /** The tab photos after uploads / removals; null when no tab has its own (the page then uses the gallery). */
    private function tabPhotos(Request $request, GolfCourse $course): ?array
    {
        $set = [];
        foreach (GolfCourse::TAB_PHOTOS as $col => $count) {
            $paths = [];
            foreach (range(0, $count - 1) as $i) {
                $paths[] = $this->handleImage($request, "tab_{$col}_{$i}", $course->tab_images[$col][$i] ?? null);
            }
            if ($paths = array_values(array_filter($paths))) {
                $set[$col] = $paths;
            }
        }

        return $set ?: null;
    }
}
