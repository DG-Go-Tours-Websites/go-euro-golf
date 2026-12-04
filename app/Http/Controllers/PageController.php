<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Package;
use App\Models\Page;
use App\Models\Testimonial;
use App\Support\Seo;

/** About, Contact, Terms, Privacy and the pages copied from goeurogolf.com: all editable in Admin > Pages. */
class PageController extends Controller
{
    private function render(string $key, string $view, string $routeName, array $extra = [])
    {
        $page = Page::byKey($key);

        return view($view, $extra + [
            'page' => $page, 'content' => self::content($page),
            'seo' => Seo::make($page->seo_title ?: $page->title, $page->meta_description, [
                'image' => $page->og_image, 'noindex' => $page->noindex,
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => $page->title, 'url' => route($routeName)]],
            ]),
        ]);
    }

    /** Page rich text with {company} filled in and a leading heading that only repeats the page title removed. */
    public static function content(Page $page): string
    {
        $html = str_replace('{company}', e(\App\Models\Setting::get('company_name')), (string) $page->content);
        $title = preg_replace('/[^a-z]/', '', strtolower($page->title));

        return preg_replace_callback('~^\s*<h[1-3]>(.*?)</h[1-3]>~s', fn ($m) => preg_replace('/[^a-z]/', '', strtolower(strip_tags($m[1]))) === $title
            || in_array(preg_replace('/[^a-z]/', '', strtolower(strip_tags($m[1]))), ['aboutus', 'termsandconditions', 'privacypolicy'], true) ? '' : $m[0], $html);
    }

    public function about() { return $this->render('about', 'pages.about', 'about'); }

    /** Meet Our Team: consultant cards from Admin > Team, intro text from Admin > Pages. */
    public function team() { return $this->render('team', 'pages.team', 'team', ['members' => \App\Models\TeamMember::active()->get()]); }

    public function testimonials()
    {
        return view('pages.testimonials', [
            'testimonials' => Testimonial::active()->get(),
            'seo' => Seo::make('Testimonials', 'Trusted by golfers: what our guests say about their GoEuroGolf experience, from exceptional courses and destinations to seamless, personalised service.', [
                'canonical' => route('testimonials'),
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => 'Testimonials', 'url' => route('testimonials')]],
            ]),
        ]);
    }

    public function faqs()
    {
        $faqs = Faq::home()->get();

        return view('pages.faqs', [
            'faqs' => $faqs,
            'seo' => Seo::make('Frequently Asked Questions', 'How our golf tour quote service works: is it free, how many quotes you receive and how quickly they arrive.', [
                'canonical' => route('faqs'), 'schema' => [Seo::faqSchema($faqs)],
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => 'FAQs', 'url' => route('faqs')]],
            ]),
        ]);
    }

    public function contact() { return $this->render('contact', 'pages.contact', 'contact'); }

    public function terms() { return $this->render('terms', 'pages.legal', 'terms'); }

    public function privacy() { return $this->render('privacy', 'pages.legal', 'privacy'); }

    public function credits()
    {
        $credits = json_decode((string) @file_get_contents(base_path('database/seed-images/credits.json')), true) ?: [];

        return view('pages.credits', [
            'credits' => $credits,
            'seo' => Seo::make('Photo Credits', 'Where the photographs and videos on this website come from.', ['canonical' => route('credits')]),
        ]);
    }

    /** /{slug}: a content page copied from goeurogolf.com (How to Book, Careers, Press ...; pages.slug). Landing pages (typed sections) also work. */
    public function show(string $slug)
    {
        $page = Page::where('slug', $slug)->whereIn('template', ['landing', 'content'])->firstOrFail();
        $crumbs = [['name' => 'Home', 'url' => url('/')], ['name' => $page->title, 'url' => url($slug)]];

        if ($page->template === 'landing') {
            return self::landing($page, $crumbs);
        }

        $slugs = $page->data['packages'] ?? [];
        $packages = Package::published()->whereIn('slug', $slugs)->with(['tourType', 'images'])->get()
            ->sortBy(fn ($p) => array_search($p->slug, $slugs, true))->values();

        // the hero holds the H1 (the source page's headline, data.hero.title) and its intro. A page whose source layout is
        // not plain text has its own view, pages/content-{slug} (e.g. why-book-with-us); otherwise pages/content.
        $view = view()->exists('pages.content-'.$page->slug) ? 'pages.content-'.$page->slug : 'pages.content';

        return view($view, [
            'page' => $page, 'content' => self::content($page), 'hero' => $page->data['hero'] ?? [], 'packages' => $packages,
            'seo' => Seo::make($page->seo_title ?: $page->title, $page->meta_description, ['image' => $page->og_image, 'noindex' => $page->noindex, 'breadcrumbs' => $crumbs]),
        ]);
    }

    /** Render a landing page (typed sections in pages.data.sections). Also used for the tour type pages. */
    public static function landing(Page $page, array $crumbs)
    {
        $sections = $page->data['sections'] ?? [];
        $slugs = collect($sections)->flatMap(fn ($s) => array_merge($s['packages'] ?? [], collect($s['groups'] ?? [])->flatMap(fn ($g) => $g[1])->all()))->unique()->all();
        $faqs = collect($sections)->where('type', 'faq')->flatMap(fn ($s) => $s['items'] ?? [])->map(fn ($f) => (object) ['question' => $f[0], 'answer' => $f[1]]);

        return view('landing.show', [
            'page' => $page, 'sections' => $sections, 'testimonials' => Testimonial::forPage(),
            'packagesBySlug' => Package::published()->whereIn('slug', $slugs)->with(['tourType', 'images'])->get()->keyBy('slug'),
            'seo' => Seo::make($page->seo_title ?: $page->title, $page->meta_description, [
                'image' => $page->og_image ?: (collect($sections)->firstWhere('type', 'hero')['image'] ?? null),
                'noindex' => $page->noindex, 'breadcrumbs' => $crumbs, 'schema' => array_values(array_filter([Seo::faqSchema($faqs)])),
            ]),
        ]);
    }
}
