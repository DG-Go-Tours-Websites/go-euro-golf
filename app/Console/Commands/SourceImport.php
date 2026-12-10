<?php

namespace App\Console\Commands;

use App\Models\Destination;
use App\Models\GolfCourse;
use App\Models\Media;
use App\Models\Package;
use App\Models\Page;
use App\Models\Post;
use App\Models\TourType;
use App\Services\ImageService;
use App\Support\DeadLinks;
use App\Support\Html;
use Database\Seeders\ImageSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Imports the content copied from goeurogolf.com (owner's own site, copied 2026-12-03) from
 * database/seeders/data/source/* (made by scripts/source-import/extract-geg.mjs): the country pages (destinations),
 * the 56 packages, the 132 golf courses, the inner pages (About, How to Book, Careers ...), the hub pages
 * (/destinations, /golf-courses, /{country}-golf-courses) and the blog posts. Photos referenced as "src:YYYY/MM/file"
 * are downloaded once from goeurogolf.com/wp-content/uploads (cached in storage/app/source-cache) and stored in the
 * media library; Media.original_name keeps the "src:" reference.
 *
 * Idempotent: rows that already exist are left alone (admin edits survive) unless --refresh is given.
 * Countries other than the six on the goeurogolf.com menus (Italy, South Africa, New Zealand, Australia) are imported
 * hidden (destination inactive, packages unpublished), as the owner asked.
 */
class SourceImport extends Command
{
    protected $signature = 'source:import
        {--only= : Comma list of parts: destinations,packages,courses,course-cards,course-videos,course-tab-photos,pages,landings,hubs,posts}
        {--refresh : Overwrite rows that already exist}
        {--no-images : Do not download photos (rows are imported without them)}
        {--limit= : At most this many packages and courses per country (used by the test seed)}';

    protected $description = 'Import the countries, packages, golf courses, pages and posts copied from goeurogolf.com';

    private const SOURCE = 'https://goeurogolf.com/wp-content/uploads/';

    private const DATA = 'database/seeders/data/source/';

    /** Countries in the goeurogolf.com menu order. Shown on the site. */
    public const COUNTRIES = ['ireland' => 'Ireland', 'scotland' => 'Scotland', 'england' => 'England', 'wales' => 'Wales', 'portugal' => 'Portugal', 'spain' => 'Spain'];

    /** Countries with packages on goeurogolf.com but not in its menus: imported hidden (owner's decision, 2026-12-03). */
    public const HIDDEN_COUNTRIES = ['italy' => 'Italy', 'south-africa' => 'South Africa', 'new-zealand' => 'New Zealand', 'australia' => 'Australia'];

    /** "Discover the course" text of each country on goeurogolf.com/destinations/. */
    private const CARD_TEXT = [
        'ireland' => 'Legendary links along the Wild Atlantic Way’s rugged coastline.',
        'scotland' => 'Golf’s birthplace, where champions walk historic fairways steeped in tradition.',
        'england' => 'Storied clubs and classic championship links across southern coastal counties.',
        'wales' => 'Dramatic mountain-backed links delivering rugged, untamed coastal golf challenges.',
        'portugal' => 'Sun-drenched Algarve layouts weaving through pine forests and cliffs.',
        'spain' => 'Costa del Sol resort courses under year-round Mediterranean sunshine.',
    ];

    /** Experience tiers (tour types) in their order. */
    public const TIERS = ['signature-golf-tour' => 'Signature Golf Tour', 'premium-golf-tour' => 'Premium Golf Tour', 'classic-golf-tour' => 'Classic Golf Tour'];

    /** Source pages that fill one of our own structured pages (key), instead of a /{slug} content page. */
    private const SPECIAL = ['about-us' => 'about', 'contact-us' => 'contact', 'terms-and-conditions' => 'terms', 'privacy-policy' => 'privacy', 'guest-reviews-ratings' => 'testimonials'];

    /** Source pages our own views render (blog index, thank-you): not imported as pages. */
    private const SKIP = ['blogs', 'thank-you'];

    private array $media = [];

    public function __construct(private ImageService $images)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $only = array_filter(explode(',', (string) $this->option('only')));
        $run = fn (string $part) => ! $only || in_array($part, $only, true);

        // one import at a time (the first full run downloads ~1,000 photos)
        $lock = \Illuminate\Support\Facades\Cache::lock('source-import:'.implode(',', $only ?: ['all']), 3 * 3600);
        if (! $lock->get()) {
            $this->warn('An import of these parts is already running.');

            return self::SUCCESS;
        }

        // order matters: packages need destinations and tiers, courses link packages, hubs link courses
        try {
            $run('destinations') && $this->destinations();
            $run('packages') && $this->packages();
            $run('courses') && $this->courses();
            $run('course-cards') && $this->courseCards();
            $run('course-videos') && $this->courseVideos();
            $run('course-tab-photos') && $this->courseTabPhotos();
            $run('pages') && $this->pages();
            $run('landings') && $this->landings();
            $run('hubs') && $this->hubs();
            $run('posts') && $this->posts();
        } finally {
            $lock->release();
        }

        return self::SUCCESS;
    }

    // ---------------------------------------------------------------- photos

    /** "src:2026/05/file.webp" -> media path (downloaded and stored once). Anything else is returned unchanged. */
    public function image(?string $ref, string $alt = ''): ?string
    {
        if (! $ref || ! str_starts_with($ref, 'src:')) {
            return $ref;
        }
        if (array_key_exists($ref, $this->media)) {
            return $this->media[$ref];
        }
        if ($m = Media::where('original_name', $ref)->first()) {
            return $this->media[$ref] = $m->path;
        }
        if ($this->option('no-images')) {
            return $this->media[$ref] = null;
        }

        $rel = substr($ref, 4);
        $local = storage_path('app/source-cache/'.$rel);
        if (! is_file($local) || ! filesize($local)) {
            is_dir(dirname($local)) || @mkdir(dirname($local), 0755, true) || is_dir(dirname($local));
            $url = self::SOURCE.implode('/', array_map('rawurlencode', explode('/', $rel)));
            try {
                $res = Http::timeout(90)->withHeaders(['User-Agent' => 'Mozilla/5.0 (GEG content import)'])->sink($local)->get($url);
                clearstatcache(true, $local);
                if (! $res->successful() || ! filesize($local)) {
                    @unlink($local);
                    $this->warn("  photo missing on the source ({$res->status()}): $rel");

                    return $this->media[$ref] = null;
                }
            } catch (\Throwable $e) {
                @unlink($local);
                $this->warn("  photo download failed: $rel ({$e->getMessage()})");

                return $this->media[$ref] = null;
            }
        }

        try {
            $alt = $alt ?: Str::headline(preg_replace(['/-\d+x\d+$/', '/-scaled$/', '/[-_]\d+$/', '/[-_][a-f0-9]{13}$/'], '', pathinfo($rel, PATHINFO_FILENAME)));
            $m = $this->images->store($local, Str::limit($alt, 250, ''), $ref);
        } catch (\Throwable $e) {
            $this->warn("  photo not readable: $rel ({$e->getMessage()})");

            return $this->media[$ref] = null;
        }

        return $this->media[$ref] = $m->path;
    }

    /** Full upload URL -> "src:" reference. */
    private function ref(?string $url): ?string
    {
        return $url && preg_match('~wp-content/uploads/(.+)$~', $url, $m) ? 'src:'.rawurldecode($m[1]) : null;
    }

    /** Rich text: <img src="(upload url)"> -> site-hosted responsive image, then the usual sanitiser. */
    private function html(?string $html): ?string
    {
        if (! $html) {
            return null;
        }
        $html = preg_replace_callback('~<img src="([^"]+)" alt="([^"]*)">~', function ($m) {
            $media = Media::where('path', (string) $this->image($this->ref($m[1]), html_entity_decode($m[2])))->first();
            if (! $media) {
                return '';
            }
            $w = collect($media->widths)->filter(fn ($x) => $x <= 1280)->max() ?? min($media->widths);
            $h = (int) round($media->height * $w / $media->width);

            return '<img src="/storage/'.$media->path.'-'.$w.'.webp" alt="'.e($media->alt).'" width="'.$w.'" height="'.$h.'" loading="lazy">';
        }, $html);

        return DeadLinks::strip(Html::clean($html));
    }

    private function json(string $file): array
    {
        return json_decode(File::get(base_path(self::DATA.$file)), true);
    }

    /** --limit: keep the first N items per country (fast test seed). */
    private function limited(array $items): array
    {
        $limit = (int) $this->option('limit');
        if (! $limit) {
            return $items;
        }
        $count = [];

        return array_values(array_filter($items, fn ($i) => ($count[$i['country'] ?? '-'] = ($count[$i['country'] ?? '-'] ?? 0) + 1) <= $limit));
    }

    private function lines(array $lines): string
    {
        return implode("\n", array_values(array_unique(array_filter(array_map('trim', $lines)))));
    }

    // ---------------------------------------------------------------- countries

    private function destinations(): void
    {
        $this->info('Destinations');
        $hubs = $this->json('hubs.json');
        $i = 0;
        foreach (self::COUNTRIES + self::HIDDEN_COUNTRIES as $slug => $name) {
            $existing = Destination::withTrashed()->where('slug', $slug)->first();
            $sort = $i++;
            if ($existing && ($existing->trashed() || ! $this->option('refresh'))) {
                continue;
            }
            $h = $hubs[$slug] ?? [];
            $why = $h['why'] ?? [];
            $whyText = (string) ($why['text'] ?? '');
            if ($slug === 'spain') {
                // the source paragraph has the Scotland text pasted on after the full stop (obvious formatting slip)
                $whyText = preg_replace('/(hospitality\.)\s*Scotland is the birthplace.*$/su', '$1', $whyText);
            }
            $visible = isset(self::COUNTRIES[$slug]);
            ($existing ?? new Destination())->fill([
                'slug' => $slug, 'name' => $name, 'sort' => $sort, 'is_active' => $visible,
                'tagline' => $h['eyebrow'] ?? null, 'headline' => $h['h1'] ?? null, 'summary' => isset($h['intro']) ? Str::limit($h['intro'], 495) : null,
                'places' => $this->lines($h['ticker'] ?? []) ?: null, 'packages_title' => $h['packages']['title'] ?? null,
                'why_title' => $why['title'] ?? null, 'why_points' => $this->lines($why['points'] ?? []) ?: null,
                'description' => $whyText ? '<p>'.e($whyText).'</p>' : null, 'card_text' => self::CARD_TEXT[$slug] ?? null,
                'image' => ImageSeeder::path("geg-country-{$slug}"),
                'seo_title' => "{$name} Golf Tours", 'meta_description' => isset($h['intro']) ? Str::limit($h['intro'], 155) : null,
            ])->save();
            $this->line("  $slug".($visible ? '' : ' (hidden)'));
        }
    }

    // ---------------------------------------------------------------- packages

    private function packages(): void
    {
        $this->info('Packages');
        $tiers = TourType::pluck('id', 'slug');
        $dests = Destination::all()->keyBy('slug');
        $countryOrder = array_flip(array_keys(self::COUNTRIES + self::HIDDEN_COUNTRIES));
        $tierOrder = array_flip(array_keys(self::TIERS));
        $n = 0;

        foreach ($this->limited($this->json('packages.json')) as $i => $p) {
            $existing = Package::withTrashed()->where('slug', $p['slug'])->first();
            if ($existing && ! $this->option('refresh')) {
                // rows made by the (photo-less) seed get their photos; nothing else is touched
                if (! $this->option('no-images') && $existing->images()->doesntExist()) {
                    $itinerary = $existing->itinerary ?? [];
                    foreach ($p['itinerary'] as $k => $d) {
                        if (isset($itinerary[$k]) && empty($itinerary[$k]['images']) && ($img = $this->image($this->ref($d['images'][0] ?? null), "{$p['title']}, {$d['title']}"))) {
                            $itinerary[$k]['images'] = [$img];
                        }
                    }
                    $existing->update(['itinerary' => $itinerary, 'map_image' => $existing->map_image ?: $this->image($this->ref($p['map']), "Route map of {$p['title']}")]);
                    $this->packagePhotos($existing, $p);
                    $n++;
                }

                continue;
            }
            $dest = $dests[$p['country']] ?? null;
            $nights = match (true) {
                (bool) preg_match('/(\d+)\s*Nights?/i', (string) $p['duration'], $m) => (int) $m[1],
                (bool) preg_match('/(\d+)\s*-?\s*Days?/i', (string) $p['duration'], $m) => max(1, (int) $m[1] - 1),
                default => max(1, count($p['itinerary']) - 1),
            };
            $summary = $p['subtitle'] ?: Str::limit(trim(strip_tags(str_replace('</p>', ' </p>', (string) $p['description']))), 480);
            $itinerary = array_map(fn ($d) => array_filter([
                'title' => $d['title'], 'body' => Html::clean((string) $d['body']),
                'images' => array_values(array_filter(array_map(fn ($u) => $this->image($this->ref($u), "{$p['title']}, {$d['title']}"), array_slice($d['images'], 0, 1)))) ?: null,
            ], fn ($v) => $v !== null), $p['itinerary']);

            $pkg = $existing ?? new Package();
            $pkg->fill([
                'slug' => $p['slug'], 'title' => $p['title'], 'subtitle' => $p['subtitle'] ? Str::limit($p['subtitle'], 295) : null,
                'tour_type_id' => $p['tier'] ? ($tiers[$p['tier']] ?? null) : null, 'destination_id' => $dest?->id, 'region' => $p['country'],
                'nights' => $nights, 'duration' => $p['duration'] ?: null,
                'price_from' => $p['price'], 'price_was' => $p['price_was'], 'price_label' => $p['price_label'], 'currency' => $p['currency'] ?: 'EUR',
                'rating' => $p['rating'] ?: null, 'review_count' => $p['reviews'] ?: null,
                'summary' => Str::limit($summary, 495), 'description' => $this->html($p['description']),
                'itinerary' => $itinerary, 'course_names' => $p['courses'] ?: null,
                'inclusions' => array_values(array_filter($p['includes'])), 'exclusions' => [],
                'accommodation' => $this->html($p['accommodation']), 'transport' => $this->html($p['transport']),
                'map_image' => $this->image($this->ref($p['map']), "Route map of {$p['title']}"),
                'highlights' => [], 'overnights' => null,
                'is_published' => (bool) $dest?->is_active, 'is_sample' => false, 'is_featured' => false,
                'sort' => ($countryOrder[$p['country']] ?? 9) * 100 + ($p['tier'] ? $tierOrder[$p['tier']] ?? 5 : 5) * 10 + $i % 10,
                'seo_title' => $p['title'], 'meta_description' => Str::limit($summary, 155), 'source_url' => $p['url'],
            ])->save();
            $existing?->trashed() && $existing->restore();

            $this->packagePhotos($pkg, $p);
            $n++;
        }

        // the SAMPLE starter packages (if any) give way to the real catalogue
        $hidden = Package::where('is_sample', true)->where('is_published', true)->update(['is_published' => false]);
        $this->line("  $n packages imported".($hidden ? ", $hidden sample packages unpublished" : ''));
    }

    /** Gallery: the cover first, then one photo per day. */
    private function packagePhotos(Package $pkg, array $p): void
    {
        $pkg->images()->delete();
        $photos = array_values(array_unique(array_filter([$this->ref($p['cover']), ...array_map(fn ($d) => $this->ref($d['images'][0] ?? null), $p['itinerary'])])));
        foreach (array_slice($photos, 0, 10) as $k => $ref) {
            if ($path = $this->image($ref, $p['title'])) {
                $pkg->images()->create(['path' => $path, 'alt' => Media::where('path', $path)->value('alt') ?: $p['title'], 'sort' => $k]);
            }
        }
        if (! $pkg->og_image && ($cover = $pkg->images()->value('path'))) {
            $pkg->update(['og_image' => $cover]);
        }
    }

    // ---------------------------------------------------------------- golf courses

    private function courses(): void
    {
        $this->info('Golf courses');
        $dests = Destination::pluck('id', 'slug');
        $packages = Package::withTrashed()->pluck('id', 'slug');
        $tabs = array_flip(GolfCourse::TABS);      // tab title => column
        $facts = array_flip(GolfCourse::FACTS);    // label => column
        $n = 0;

        foreach ($this->limited($this->json('courses.json')) as $i => $c) {
            $existing = GolfCourse::withTrashed()->where('slug', $c['slug'])->first();
            if ($existing?->trashed()) {
                continue;   // someone deleted it in the admin: do not bring it back
            }
            if ($existing && ! $this->option('refresh')) {
                if (! $this->option('no-images') && ! $existing->image) {   // photo backfill of a seeded row
                    $gallery = array_slice(array_values(array_unique(array_filter(array_map(fn ($u) => $this->ref($u), array_merge(...array_column($c['tabs'], 'images') ?: [[]]))))), 0, 6);
                    $existing->update(['image' => $this->image($this->ref($c['cover']), $c['name']),
                        'gallery' => array_values(array_filter(array_map(fn ($r) => $this->image($r, $c['name']), $gallery))) ?: null]);
                    $n++;
                }

                continue;
            }
            $attrs = ['slug' => $c['slug'], 'name' => $c['name'], 'destination_id' => $dests[$c['country']] ?? null,
                'region' => isset($c['regions'][0]) ? Str::title(Str::lower($c['regions'][0])) : null,
                'sort' => $i, 'is_active' => true, 'source_url' => $c['url'], 'seo_title' => $c['name']];
            foreach ($c['facts'] as $f) {
                if ($col = $facts[$f['label']] ?? null) {
                    $attrs[$col] = Str::limit($f['value'], $col === 'founded' || $col === 'holes' ? 115 : 250, '');
                }
            }
            $gallery = [];
            foreach ($c['tabs'] as $t) {
                if ($col = $tabs[$t['title']] ?? null) {
                    $attrs[$col] = Html::clean($t['html']);
                }
                foreach ($t['images'] as $u) {
                    $gallery[] = $this->ref($u);
                }
            }
            // the first real paragraph (some courses put "The Layout" in a <p> of its own)
            preg_match_all('~<p>(.*?)</p>~s', (string) ($attrs['highlights'] ?? ''), $m);
            $first = collect($m[1])->map(fn ($x) => trim(html_entity_decode(strip_tags($x), ENT_QUOTES | ENT_HTML5, 'UTF-8')))->first(fn ($x) => mb_strlen($x) > 60) ?? '';
            $attrs['summary'] = $first ? Str::limit($first, 495) : null;
            $attrs['meta_description'] = $first ? Str::limit($first, 155) : null;
            $attrs['image'] = $this->image($this->ref($c['cover']), $c['name']);
            $attrs['gallery'] = array_values(array_filter(array_map(fn ($r) => $this->image($r, $c['name']), array_slice(array_values(array_unique(array_filter($gallery))), 0, 6)))) ?: null;

            $course = $existing ?? new GolfCourse();
            $course->fill($attrs)->save();
            $course->packages()->sync(array_values(array_filter(array_map(fn ($s) => $packages[$s] ?? null, $c['packages']))));
            $n++;
        }
        $this->line("  $n golf courses imported");
    }

    /**
     * Listing-card photos (course-cards.json: slug => "src:..." ref, as goeurogolf.com's country course lists show them).
     * Fills golf_courses.card_image where it is empty (--refresh replaces it); never touches anything else.
     */
    private function courseCards(): void
    {
        $this->info('Golf course card photos');
        $n = 0;
        foreach ($this->json('course-cards.json') as $slug => $ref) {
            $course = GolfCourse::where('slug', $slug)->first();
            if (! $course || ($course->card_image && ! $this->option('refresh'))) {
                continue;
            }
            if ($path = $this->image($ref, $course->name)) {
                $course->update(['card_image' => $path]);
                $n++;
            }
        }
        $this->line("  $n card photos set");
    }

    /**
     * Hero films (course-videos.json: slug => the YouTube / Vimeo / video-file link goeurogolf.com plays behind that course's
     * hero). Fills golf_courses.hero_video where it is empty (--refresh replaces it); never touches anything else.
     */
    private function courseVideos(): void
    {
        $this->info('Golf course hero videos');
        $n = 0;
        foreach ($this->json('course-videos.json') as $slug => $url) {
            $course = GolfCourse::where('slug', $slug)->first();
            if (! $course || ($course->hero_video && ! $this->option('refresh')) || ! \App\Support\VideoEmbed::background($url)) {
                continue;
            }
            $course->update(['hero_video' => $url]);
            $n++;
        }
        $this->line("  $n hero videos set");
    }

    /**
     * The photos of each course tab (course-tab-images.json: slug => {tab column => [upload URLs]}, read from the saved
     * goeurogolf.com course pages: the Highlights / Facilities photos are CSS backgrounds there, Dining has two).
     * Fills golf_courses.tab_images where it is empty (--refresh replaces it); needs the photos, so not with --no-images.
     */
    private function courseTabPhotos(): void
    {
        $this->info('Golf course tab photos');
        if ($this->option('no-images')) {
            $this->line('  skipped (--no-images)');

            return;
        }
        $n = 0;
        foreach ($this->json('course-tab-images.json') as $slug => $tabs) {
            $course = GolfCourse::where('slug', $slug)->first();
            if (! $course || ($course->tab_images && ! $this->option('refresh'))) {
                continue;
            }
            $set = [];
            foreach (GolfCourse::TAB_PHOTOS as $col => $count) {
                $paths = array_values(array_filter(array_map(fn ($u) => $this->image($this->ref($u), $course->name), array_slice($tabs[$col] ?? [], 0, $count))));
                if ($paths) {
                    $set[$col] = $paths;
                }
            }
            if ($set) {
                $course->update(['tab_images' => $set]);
                $n++;
            }
        }
        $this->line("  $n courses given their tab photos");
    }

    // ---------------------------------------------------------------- pages

    private function pages(): void
    {
        $this->info('Pages');
        foreach ($this->json('pages.json') as $p) {
            if (in_array($p['slug'], self::SKIP, true)) {
                continue;
            }
            $key = self::SPECIAL[$p['slug']] ?? 'src-'.$p['slug'];
            $page = Page::where('key', $key)->first();
            // never overwrite an edited page; the starter text (with [CONFIRM ...]) or an empty page is replaced
            $done = $key === 'testimonials' ? ! empty($page?->data['hero']) : filled(strip_tags((string) $page?->content)) && ! str_contains((string) $page?->content, '[CONFIRM');
            if ($page && ! $this->option('refresh') && $done) {
                if (! $this->option('no-images') && empty($page->data['hero_image']) && ($img = $this->image($this->ref($p['hero'])))) {   // photo backfill
                    $page->update(['data' => array_merge($page->data ?? [], ['hero_image' => $img])]);
                }

                continue;
            }
            $hero = array_filter(['title' => $p['h1'], 'text' => $p['intro']]);
            $data = array_merge($page?->data ?? [], ['hero' => $hero, 'hero_image' => $this->image($this->ref($p['hero'])), 'source' => $p['url']]);
            $content = $key === 'testimonials' ? null : $this->html($p['body']);
            $attrs = ['title' => $key === 'testimonials' ? 'Testimonials' : ($page?->title ?: $p['title']), 'content' => $content, 'data' => $data];
            if (! isset(self::SPECIAL[$p['slug']])) {
                $attrs += ['slug' => $p['slug'], 'template' => 'content', 'seo_title' => $p['title'], 'meta_description' => $p['intro'] ? Str::limit($p['intro'], 155) : null, 'noindex' => false];
            } else {
                if (! $page?->seo_title) {
                    $attrs['seo_title'] = $p['title'];
                }
                if (! $page?->meta_description) {
                    $text = $p['intro'] ?: trim(preg_replace('/\s+/', ' ', strip_tags(str_replace('</', ' </', (string) $p['body']))));
                    $attrs['meta_description'] = $text ? Str::limit($text, 155) : null;
                }
            }
            Page::updateOrCreate(['key' => $key], $attrs);
            $this->line("  {$p['slug']} -> $key");
        }
    }

    /**
     * Landing pages written as typed sections in database/seeders/data/source/landings/{slug}.php (returns
     * ['title', 'seo_title', 'meta_description', 'sections' => [...]]; section types in landing/show.blade.php). Served at
     * /{slug}. goeurogolf.com has none today; the folder is there for new ad landing pages.
     */
    private function landings(): void
    {
        $dir = base_path(self::DATA.'landings');
        if (! is_dir($dir)) {
            return;
        }
        $this->info('Landing pages');
        foreach (File::files($dir) as $file) {
            $slug = $file->getFilenameWithoutExtension();
            $data = require $file->getPathname();
            if (Page::where('key', "landing-$slug")->exists() && ! $this->option('refresh')) {
                continue;
            }
            $sections = $data['sections'];
            array_walk_recursive($sections, function (&$v) {
                if (is_string($v) && str_starts_with($v, 'src:')) {
                    $v = $this->image($v);
                }
            });
            Page::updateOrCreate(['key' => "landing-$slug"], ['slug' => $slug, 'template' => 'landing', 'title' => $data['title'],
                'seo_title' => $data['seo_title'] ?? $data['title'], 'meta_description' => $data['meta_description'] ?? null,
                'data' => ['sections' => $sections], 'content' => null, 'noindex' => false]);
            $this->line("  $slug");
        }
    }

    /** /destinations, /golf-courses and the six /golf-courses/{country} hubs: hero, ticker, blocks, tiles. */
    private function hubs(): void
    {
        $this->info('Hub pages');
        $hubs = $this->json('hubs.json');
        $set = function (string $key, string $title, array $data, ?string $seoTitle, ?string $meta) {
            $page = Page::where('key', $key)->first();
            if ($page && ! $this->option('refresh') && ! empty($page->data['hero'])) {
                // photo backfill of a seeded hub: only the image fields that are still empty
                if (! $this->option('no-images')) {
                    $d = $page->data;
                    foreach (['hero_image'] as $f) {
                        if (empty($d[$f]) && ! empty($data[$f])) {
                            $d[$f] = $data[$f];
                        }
                    }
                    if (isset($d['why']) && empty($d['why']['image']) && ! empty($data['why']['image'])) {
                        $d['why']['image'] = $data['why']['image'];
                    }
                    if (isset($d['tiles'], $data['tiles'])) {
                        foreach ($d['tiles'] as $k => $t) {
                            $d['tiles'][$k]['image'] = ($t['image'] ?? null) ?: ($data['tiles'][$k]['image'] ?? null);
                        }
                    }
                    $d !== $page->data && $page->update(['data' => $d]);
                }

                return;
            }
            Page::updateOrCreate(['key' => $key], ['title' => $page?->title ?: $title, 'data' => array_merge($page?->data ?? [], $data),
                'seo_title' => $page?->seo_title ?: $seoTitle, 'meta_description' => $page?->meta_description ?: $meta]);
            $this->line("  $key");
        };
        $hero = fn ($h) => array_filter(['eyebrow' => $h['eyebrow'] ?? null, 'title' => $h['h1'] ?? null, 'text' => $h['intro'] ?? null]);
        $unique = fn ($list) => array_values(array_unique($list ?? []));

        if ($h = $hubs['destinations'] ?? null) {
            // the "eyebrow" there is the Google rating line, not a heading: leave it out
            $set('destinations', 'Destinations', ['hero' => array_filter(['title' => $h['h1'], 'text' => $h['intro']]), 'hero_image' => $this->image($this->ref($h['hero'])), 'source' => $h['url']],
                'Destinations', Str::limit((string) $h['intro'], 155));
        }
        if ($h = $hubs['golf-courses'] ?? null) {
            $tiles = array_map(fn ($t) => ['country' => Str::before($t['slug'], '-golf-courses'), 'eyebrow' => $t['eyebrow'], 'image' => $this->image($this->ref($t['image']))], $h['tiles']);
            $set('golf-courses', 'Golf Courses', ['hero' => $hero($h), 'ticker' => $unique($h['ticker']), 'tiles' => $tiles, 'source' => $h['url']],
                'Golf Courses in Europe', Str::limit((string) $h['intro'], 155));
        }
        foreach (array_keys(self::COUNTRIES) as $c) {
            if (! $h = $hubs["$c-golf-courses"] ?? null) {
                continue;
            }
            $why = $h['why'] ? ['eyebrow' => $h['why']['eyebrow'], 'title' => $h['why']['title'], 'text' => $h['why']['text'], 'points' => $h['why']['points'], 'image' => $this->image($this->ref($h['why']['image']))] : null;
            $set("courses-$c", self::COUNTRIES[$c].' Golf Courses', array_filter(['hero' => $hero($h), 'hero_image' => $this->image($this->ref($h['hero'])), 'ticker' => $unique($h['ticker']),
                'why' => $why, 'courses' => $h['courses'], 'source' => $h['url']]), self::COUNTRIES[$c].' Golf Courses', Str::limit((string) ($h['courses']['text'] ?? $h['intro']), 155));
        }
    }

    // ---------------------------------------------------------------- blog

    private function posts(): void
    {
        $this->info('Blog posts');
        $n = 0;
        $source = $this->json('posts.json');
        $firstRun = ! Post::withTrashed()->whereIn('slug', array_column($source, 'slug'))->exists();
        foreach ($source as $p) {
            if (Post::onlyTrashed()->where('slug', $p['slug'])->exists()) {
                continue;
            }
            if (($post = Post::where('slug', $p['slug'])->first()) && ! $this->option('refresh')) {
                if (! $this->option('no-images') && ! $post->image) {   // photo backfill
                    $post->update(['image' => $this->image($p['image'], $p['title'])]);
                }

                continue;
            }
            Post::updateOrCreate(['slug' => $p['slug']], [
                'title' => $p['title'], 'excerpt' => $p['excerpt'], 'category' => null, 'body' => '<p>'.e($p['excerpt']).'</p>',
                'image' => $this->image($p['image'], $p['title']), 'is_published' => true, 'published_at' => $p['date'],
                'seo_title' => $p['title'], 'meta_description' => Str::limit($p['excerpt'], 155), 'noindex' => false,
            ]);
            $n++;
        }
        // the blog becomes the copied one: other starter posts are unpublished (first import only)
        if ($firstRun && $n) {
            Post::whereNotIn('slug', array_column($source, 'slug'))->where('is_published', true)->update(['is_published' => false]);
        }
        $this->line("  $n posts");
    }
}
