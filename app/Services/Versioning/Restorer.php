<?php

namespace App\Services\Versioning;

use App\Models;
use App\Models\ActivityLog;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Puts an item back to how a History entry saw it, all fields or only some. The result goes through the same controller save()
 * as the admin form (same validation, same HTML sanitiser) and is recorded as a new History entry, so it can be undone too.
 */
class Restorer
{
    private const SCALAR_IMAGES = ['image', 'map_image', 'og_image', 'card_image'];

    /** Columns the forms do not post: set on the model before save(). */
    private const PRESET = ['image', 'tab_images', 'gallery', 'card_image', 'source_url', 'overnights', 'data', 'og_image'];

    /** column or related list => model it points to */
    private const REFERENCES = [
        'tour_type_id' => Models\TourType::class, 'destination_id' => Models\Destination::class, 'travel_style_id' => Models\TravelStyle::class,
        'travel_styles' => Models\TravelStyle::class, 'golf_courses' => Models\GolfCourse::class, 'featured_destinations' => Models\Destination::class,
        'packages' => Models\Package::class, 'featured_packages' => Models\Package::class,
    ];

    public function __construct(private Versioner $versioner) {}

    public function supports(ActivityLog $log): bool
    {
        if (! isset(Registry::SAVERS[$log->subject_model]) || (! $log->before && ! $log->after)) {
            return false;
        }
        if ($log->subject_model === Models\Setting::class) {
            $key = (string) ($this->version($log, $this->defaultSide($log))['key'] ?? '');

            return array_key_exists($key, app(Registry::SAVERS[Models\Setting::class])->restorable());
        }

        return true;
    }

    public function defaultSide(ActivityLog $log): string
    {
        return $log->before ? 'before' : 'after';
    }

    public function version(ActivityLog $log, string $side): array
    {
        return (array) $log->{$side === 'after' ? 'after' : 'before'};
    }

    /** The item as it is now (also when in the Trash), or null when it was permanently deleted. */
    public function subject(ActivityLog $log): ?Model
    {
        $class = $log->subject_model;
        $found = $this->query($class)->find($log->subject_id);
        if (! $found && $class === Models\Setting::class) {
            $found = $class::where('key', $this->version($log, $this->defaultSide($log))['key'] ?? '')->first();
        }

        return $found;
    }

    private function query(string $class)
    {
        return Registry::softDeletes($class) ? $class::withTrashed() : $class::query();
    }

    private function isTrashed(?Model $m): bool
    {
        return $m !== null && method_exists($m, 'trashed') && $m->trashed();
    }

    /**
     * What a restore would do. 'diff' = field => [now, in that version]; 'warnings' = things that cannot come back as they were;
     * 'slug' = the taken slug (a new one is needed); 'blocked' = why it cannot be restored at all.
     */
    public function plan(ActivityLog $log, string $side, ?array $fields = null, ?string $newSlug = null): array
    {
        $class = $log->subject_model;
        $version = $this->version($log, $side);
        $subject = $this->subject($log);
        $current = $subject ? $this->versioner->snapshot($subject) : null;
        $diff = $this->diff($class, $current, $version);

        // a recreated item needs every field
        $selected = $subject ? array_values(array_intersect($fields ?? array_keys($diff), array_keys($diff))) : array_keys($diff);

        $target = $current ?? array_filter($version, fn ($v) => $v !== Versioner::HIDDEN);
        foreach ($selected as $field) {
            foreach (Registry::GROUPS[$class][$field] ?? [$field] as $column) {
                if (array_key_exists($column, $version) && $version[$column] !== Versioner::HIDDEN) {
                    $target[$column] = $version[$column];
                }
            }
        }

        $warnings = [];
        $blocked = null;
        if (! $subject) {
            $warnings[] = 'This item was permanently deleted. Restoring creates it again.';
            if ($class === Models\QuizStep::class && $class::withTrashed()->where('key', $target['key'] ?? '')->exists()) {
                $blocked = 'Another quiz step now uses the answer key "'.$target['key'].'". Delete that step permanently before restoring this one.';
            }
        } elseif ($this->isTrashed($subject)) {
            $warnings[] = 'This item is in the Trash. Restoring takes it out of the Trash.';
        }

        $this->checkImages($target, $current, $warnings);
        $this->checkReferences($class, $target, $current, $warnings);

        $slug = null;
        if (array_key_exists('slug', $target) && $class !== Models\Page::class) {   // page addresses are not editable
            if (filled($newSlug)) {
                $target['slug'] = Str::slug($newSlug);
            }
            if (blank($target['slug']) || $this->query($class)->where('slug', $target['slug'])->when($subject, fn ($q) => $q->whereKeyNot($subject->getKey()))->exists()) {
                $slug = (string) $target['slug'];
            }
        }

        return compact('class', 'subject', 'current', 'version', 'target', 'diff', 'selected', 'warnings', 'slug', 'blocked');
    }

    public function restore(ActivityLog $log, string $side, ?array $fields, ?string $newSlug, Request $request): Model
    {
        $plan = $this->plan($log, $side, $fields, $newSlug);
        if ($plan['blocked']) {
            throw ValidationException::withMessages(['restore' => $plan['blocked']]);
        }
        if ($plan['slug'] !== null) {
            throw ValidationException::withMessages(['new_slug' => 'The address "'.$plan['slug'].'" is used by another item. Enter a new one.']);
        }
        ['class' => $class, 'subject' => $subject, 'target' => $target] = $plan;
        $model = $subject ?? new $class();
        $partial = $subject && count($plan['selected']) < count($plan['diff']);
        $summary = 'Restored '.strtolower(Registry::label($class)).' "'.Str::limit((string) $log->subject_label, 80).'" to the version '
            .($side === 'after' ? 'saved' : 'before the change').' of '.$log->created_at->format('d M Y, H:i')
            .($partial ? ' (only: '.str_replace('_', ' ', implode(', ', $plan['selected'])).')' : '');

        $this->versioner->change($model, function () use ($class, $model, $target, $log, $request) {
            if ($this->isTrashed($model)) {
                $model->restore();
            }
            if (! $model->exists) {
                $this->recreate($model, $target, $log->subject_id);
            }
            if ($class === Models\Setting::class) {
                $this->restoreSetting($model, $target);

                return;
            }
            $sub = Request::create('/admin/history', 'POST', $this->input($class, $model, $target));
            $sub->setUserResolver($request->getUserResolver());
            if ($request->hasSession()) {
                $sub->setLaravelSession($request->session());
            }
            app(Registry::SAVERS[$class])->save($sub, $model);
        }, 'restored', ['restored_from_id' => $log->id, 'summary' => Str::limit($summary, 490)]);

        if ($class === Models\Setting::class) {
            Models\Setting::flush();
        }

        return $model;
    }

    private function diff(string $class, ?array $current, array $version): array
    {
        $skip = $current === null ? [] : (Registry::FIXED[$class] ?? []);
        $grouped = [];
        foreach (Registry::GROUPS[$class] ?? [] as $name => $columns) {
            $pick = fn (?array $from) => array_filter(array_intersect_key($from ?? [], array_flip($columns)), fn ($v) => $v !== null);
            if ($current === null || ! $this->versioner->same($pick($current), $pick($version))) {
                $grouped[$name] = [$pick($current) ?: null, $pick($version) ?: null];
            }
            $skip = array_merge($skip, $columns);
        }
        $out = [];
        foreach ($version as $field => $value) {
            if (in_array($field, $skip, true) || $value === Versioner::HIDDEN) {
                continue;
            }
            $now = $current[$field] ?? null;
            if ($current === null || ! $this->versioner->same([$now], [$value])) {
                $out[$field] = [$now, $value];
            }
        }

        return $out + $grouped;
    }

    private function exists(?string $path): bool
    {
        return Media::where('path', $path)->exists();
    }

    /** Photos deleted from Media since then: keep the current one (or none) and say so. */
    private function checkImages(array &$target, ?array $current, array &$warnings): void
    {
        $missing = function (?string $path, string $where) use (&$warnings) {
            if (blank($path) || $this->exists($path)) {
                return false;
            }
            $warnings[] = "The photo used for {$where} no longer exists in Media ({$path}), so it is left out.";

            return true;
        };
        $keep = fn (array $paths, string $where) => array_values(array_filter($paths, fn ($p) => ! $missing($p, $where)));

        foreach (self::SCALAR_IMAGES as $column) {
            if ($missing($target[$column] ?? null, str_replace('_', ' ', $column))) {
                $now = $current[$column] ?? null;
                $target[$column] = $now && $this->exists($now) ? $now : null;
            }
        }
        if (! empty($target['photos'])) {
            $target['photos'] = array_values(array_filter($target['photos'], fn ($p) => ! $missing($p['path'], 'the gallery')));
        }
        if (! empty($target['gallery'])) {
            $target['gallery'] = $keep($target['gallery'], 'the gallery');
        }
        if (! empty($target['tab_images'])) {
            foreach ($target['tab_images'] as $tab => $paths) {
                $target['tab_images'][$tab] = $keep((array) $paths, "the {$tab} tab");
            }
        }
        if (is_array($target['highlights'] ?? null)) {   // packages: a list of items; destinations store text here
            foreach ($target['highlights'] as $i => $h) {
                if (is_array($h) && $missing($h['image'] ?? null, 'a highlight')) {
                    $target['highlights'][$i]['image'] = null;
                }
            }
        }
        if (is_array($target['itinerary'] ?? null)) {
            foreach ($target['itinerary'] as $i => $day) {
                if (! empty($day['images'])) {
                    $target['itinerary'][$i]['images'] = $keep((array) $day['images'], 'an itinerary day');
                }
            }
        }
        if (! empty($target['data']['hero_image']) && $missing($target['data']['hero_image'], 'the hero')) {
            $target['data']['hero_image'] = null;
        }
    }

    /** Links to records deleted since then. In the Trash: the link is kept (it works again once they are restored). */
    private function checkReferences(string $class, array &$target, ?array $current, array &$warnings): void
    {
        foreach (self::REFERENCES as $field => $related) {
            if (empty($target[$field])) {
                continue;
            }
            $label = strtolower(Registry::label($related));
            $ids = array_map('intval', (array) $target[$field]);
            $rows = $related::withTrashed()->whereIn('id', $ids)->get()->keyBy('id');
            $gone = array_values(array_filter($ids, fn ($id) => ! $rows->has($id)));
            if ($gone) {
                $warnings[] = 'A linked '.$label.' was permanently deleted (#'.implode(', #', $gone).'), so that link is left out.';
                $ids = array_values(array_diff($ids, $gone));
            }
            foreach ($rows->filter(fn ($r) => $r->trashed()) as $row) {
                $warnings[] = 'The linked '.$label.' "'.ActivityLog::labelFor($row).'" is in the Trash. Restore it too, or the link will not show.';
            }
            if (is_array($target[$field])) {
                $target[$field] = $ids;
            } elseif (! $ids) {
                $target[$field] = null;
            }
        }

        // the FAQ form only offers live pages: keep the current place when the old one is not available
        if ($class === Models\Faq::class) {
            foreach (array_keys(Models\Faq::PAGES) as $column) {
                if (! empty($target[$column]) && self::REFERENCES[$column]::whereKey($target[$column])->doesntExist()) {
                    $warnings[] = 'The page this FAQ was shown on is not available, so "shows on" is not restored.';
                    foreach (array_keys(Models\Faq::PAGES) as $c) {
                        $target[$c] = $current[$c] ?? null;
                    }
                    break;
                }
            }
        }
    }

    /** Puts a permanently deleted row back (same id when free); the normal save runs over it straight after. */
    private function recreate(Model $model, array $target, ?int $id): void
    {
        $attributes = array_intersect_key($target, array_flip(Schema::getColumnListing($model->getTable())));
        if ($id && ! $this->query($model::class)->whereKey($id)->exists()) {
            $attributes['id'] = $id;
        }
        $casts = $model->getCasts();
        foreach ($attributes as $column => $value) {
            // text columns that hold a list in the snapshot only when the model casts them
            if (is_array($value) && ! isset($casts[$column])) {
                $attributes[$column] = json_encode($value);
            }
        }
        $model->forceFill($attributes)->saveQuietly();
    }

    private function restoreSetting(Model $setting, array $target): void
    {
        $key = $setting->key;
        $rules = app(Registry::SAVERS[Models\Setting::class])->restorable();
        abort_unless(isset($rules[$key]), 403);
        validator(['value' => $target['value'] ?? null], ['value' => $rules[$key]], [], ['value' => str_replace('_', ' ', $key)])->validate();
        Models\Setting::put($key, $target['value'] ?? null);
    }

    /** The form input the controller's save() expects, from a snapshot. Photos and other non-form columns are set on the model first. */
    private function input(string $class, Model $model, array $target): array
    {
        $input = [];
        foreach ($target as $field => $value) {
            $input[$field] = is_bool($value) ? ($value ? '1' : '0') : $value;
            if (in_array($field, self::PRESET, true)) {
                $model->{$field} = $value;
            }
        }

        if ($class === Models\Package::class) {
            foreach (['course_names', 'inclusions', 'exclusions'] as $list) {
                $input[$list] = implode("\n", (array) ($target[$list] ?? []));
            }
            $model->itinerary = $target['itinerary'] ?? [];
            $input['highlights'] = array_map(fn ($h) => is_array($h) ? $h : ['title' => $h], (array) ($target['highlights'] ?? []));
            $input['itinerary'] = array_map(fn ($d) => ['title' => $d['title'] ?? '', 'body' => $d['body'] ?? ''], (array) ($target['itinerary'] ?? []));
            $input['images'] = $this->restorePhotos($model, (array) ($target['photos'] ?? []));
        } elseif ($class === Models\Destination::class) {
            $input += ['package_picker' => '1', 'package_ids' => $target['featured_packages'] ?? []];
        } elseif ($class === Models\TravelStyle::class) {
            $input += ['package_picker' => '1', 'package_ids' => $target['packages'] ?? []];
        } elseif ($class === Models\Faq::class) {
            $input['place'] = '';
            foreach (array_keys(Models\Faq::PAGES) as $column) {
                if (! empty($target[$column])) {
                    $input['place'] = $column.':'.$target[$column];
                }
            }
        } elseif ($class === Models\QuizStep::class) {
            $input['options'] = array_map(fn ($o) => ['is_active' => $o['is_active'] ? '1' : '0'] + $o, (array) ($target['options'] ?? []));
        } elseif ($class === Models\Page::class && $model->key === 'home') {
            $input['text'] = array_filter((array) ($target['data'] ?? []), 'is_string');
        }

        return $input;
    }

    /** Gallery rows that are gone are created again; returns images[id] = [alt, sort] as the form sends it. */
    private function restorePhotos(Model $package, array $photos): array
    {
        $free = $package->images()->get();
        $rows = [];
        foreach ($photos as $photo) {
            $at = $free->search(fn ($i) => $i->path === $photo['path']);
            $image = $at !== false
                ? $free->pull($at)
                : Models\PackageImage::create(['package_id' => $package->id, 'path' => $photo['path'], 'alt' => (string) $photo['alt'], 'sort' => $photo['sort']]);
            $rows[$image->id] = ['alt' => filled($photo['alt']) ? $photo['alt'] : (string) $package->title, 'sort' => $photo['sort']];
        }

        return $rows;
    }
}
