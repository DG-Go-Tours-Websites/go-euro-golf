<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A golf course page (copied from goeurogolf.com/golf-course/*): facts, five tabs of rich text, photos, the country
 * (destination) it is in and the packages that play it. Public page: /golf-course/{slug}; Admin > Golf courses.
 */
class GolfCourse extends Model
{
    use \App\Concerns\LogsActivity;
    use \Illuminate\Database\Eloquent\SoftDeletes;

    protected $guarded = [];

    protected $casts = ['gallery' => 'array', 'tab_images' => 'array', 'is_active' => 'boolean'];

    /** The tabs of the course page, in the order goeurogolf.com shows them: column => tab title. */
    public const TABS = [
        'highlights' => 'Course Highlights',
        'facilities' => 'Facilities',
        'dining' => 'Dining and Hospitality',
        'events' => 'Events Hosted',
        'famous_visitors' => 'Famous Visitors',
    ];

    /** How many photos each tab shows, as on goeurogolf.com (Dining and Hospitality: two side by side). */
    public const TAB_PHOTOS = ['highlights' => 1, 'facilities' => 1, 'dining' => 2, 'events' => 1, 'famous_visitors' => 1];

    /** The four fact boxes: column => label as on goeurogolf.com. */
    public const FACTS = ['founded' => 'Year Founded', 'holes' => 'No. of Holes', 'par' => 'No. of Par', 'length' => 'Total Length'];

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort')->orderBy('name');
    }

    public function url(): string
    {
        return route('golf-courses.show', $this->slug);
    }

    /** Filled tabs only: [column => [title, html]]. */
    public function tabs(): array
    {
        return collect(self::TABS)->filter(fn ($t, $col) => filled(strip_tags((string) $this->{$col})))
            ->map(fn ($t, $col) => [$t, (string) $this->{$col}])->all();
    }

    /** Filled facts: [label => value]. */
    public function facts(): array
    {
        return collect(self::FACTS)->mapWithKeys(fn ($label, $col) => [$label => (string) $this->{$col}])->filter()->all();
    }

    /**
     * The photos of one tab (media paths): the tab's own (tab_images, as on the source), else photos from the cover and
     * gallery, shifted per tab so neighbouring tabs differ.
     */
    public function tabPhotos(string $col): array
    {
        $count = self::TAB_PHOTOS[$col] ?? 1;
        $own = array_values(array_filter((array) ($this->tab_images[$col] ?? [])));
        if ($own) {
            return array_slice($own, 0, $count);
        }
        $pool = array_values(array_unique(array_filter(array_merge([$this->image], $this->gallery ?? []))));
        if (! $pool) {
            return [];
        }
        $start = array_search($col, array_keys(self::TABS), true) ?: 0;

        return array_values(array_unique(array_map(fn ($i) => $pool[($start + $i) % count($pool)], range(0, $count - 1))));
    }
}
