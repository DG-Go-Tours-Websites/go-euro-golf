<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\GolfCourse;
use App\Models\Package;
use App\Models\TourType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedContent();
    }

    public function test_destinations_about_and_contact_heroes_show_the_google_review_badge_when_it_is_switched_on(): void
    {
        \App\Models\Setting::put('google_rating_enabled', '1');
        \App\Models\Setting::put('google_rating', '4.7');
        \App\Models\Setting::put('google_reviews_count', '512');
        \App\Models\Setting::flush();
        foreach (['/destinations', '/about', '/contact'] as $url) {
            $this->get($url)->assertOk()->assertSee('Excellent &bull; 512+ Reviews on Google', false)->assertSee('geg-eyebrow geg-rating-text on-dark', false);
        }
        $this->get('/golf-courses')->assertDontSee('geg-eyebrow geg-rating-text on-dark', false);   // only where the source shows it (the class also appears in the inlined CSS)

        \App\Models\Setting::put('google_rating_enabled', '0');
        \App\Models\Setting::flush();
        $this->get('/about')->assertOk()->assertDontSee('geg-eyebrow geg-rating-text on-dark', false);
    }

    public function test_about_page_follows_the_source_section_order_and_splits_the_text(): void
    {
        $html = $this->get('/about')->assertOk()->getContent();
        $at = fn (string $needle) => strpos($html, $needle);
        $order = ['id="hero-title"', 'id="about-title"', 'aria-label="Awards"', 'id="welcome-title"', 'id="experience-title"', 'id="how-title"', 'aria-label="Guest reviews"', 'id="contact-today-title"'];
        $positions = array_map($at, $order);
        $this->assertNotContains(false, $positions, 'every section is on the page');
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions, 'sections are in the source order');
        // closing Contact Us Today (owner's request): only its first paragraph
        $this->assertStringContainsString('Ready to start planning your dream golf vacation?', $html);
        $this->assertStringNotContainsString('With our expertise and dedication to exceptional service', $html);

        // the award line is its own band, not repeated in the About Us text
        $this->assertSame(1, substr_count($html, 'best established business in county Westmeath'));
        $award = $at('best established business in county Westmeath');
        $this->assertTrue($award > $at('aria-label="Awards"') && $award < $at('id="welcome-title"'));
    }

    public function test_ireland_lists_its_packages_in_the_source_order_six_per_page_with_the_pager(): void
    {
        // the test seed imports 2 packages per country: publish stand-ins for the rest of the source's eight, in reverse,
        // so only the pinned order can put them right
        $ireland = \App\Models\Destination::where('slug', 'ireland')->first();
        $order = \App\Http\Controllers\DestinationController::COUNTRY_PACKAGES['ireland'];
        $template = Package::published()->first();
        foreach (array_reverse($order) as $i => $slug) {
            Package::where('slug', $slug)->exists() || tap($template->replicate(['title', 'slug']))->fill(['title' => \Illuminate\Support\Str::headline($slug), 'slug' => $slug, 'destination_id' => $ireland->id, 'sort' => $i])->save();
        }
        Package::whereIn('slug', $order)->update(['sort' => 0]);   // equal sort values: only the pinned order decides

        $cards = function (string $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $start = strpos($html, 'id="country-packages"');
            $section = substr($html, $start, strpos($html, '</section>', $start) - $start);
            preg_match_all('#<article class="([^"]*)".*?href="[^"]*/packages/([a-z0-9-]+)"#s', $section, $m, PREG_SET_ORDER);

            return [array_map(fn ($x) => $x[2], array_filter($m, fn ($x) => ! str_contains(' '.$x[1].' ', ' hidden '))), $section];
        };
        [$page1, $section] = $cards('/destinations/ireland');
        $this->assertSame(array_slice($order, 0, 6), array_values($page1));
        $this->assertStringContainsString('aria-label="Ireland golf trips pages"', $section);
        $this->assertStringContainsString('?trips=2#country-packages', $section);
        [$page2] = $cards('/destinations/ireland?trips=2');
        $this->assertSame(array_slice($order, 6), array_values($page2));
    }

    public function test_contact_page_follows_the_source_section_order_and_splits_the_text(): void
    {
        $html = $this->get('/contact')->assertOk()->getContent();
        $order = ['id="hero-title"', 'id="contact-title"', 'aria-label="Customer references"', 'id="touch-title"', 'id="experience-title"', 'aria-label="Guest reviews"'];
        $positions = array_map(fn ($n) => strpos($html, $n), $order);
        $this->assertNotContains(false, $positions, 'every section is on the page');
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions, 'sections are in the source order');
        $this->assertStringNotContainsString('id="how-title"', $html);              // no How it works on the source Contact page
        $this->assertStringNotContainsString('id="contact-today-title"', $html);    // nor Contact Us Today

        // the one enquiry form sits in the Contact Us block; the references line is the pill, not repeated in the intro
        $form = strpos($html, 'id="contact"');
        $this->assertTrue($form > $positions[1] && $form < $positions[2]);
        $this->assertSame(1, substr_count($html, 'speak to one of our previous customers'));
        $this->assertTrue(strpos($html, 'speak to one of our previous customers') > $positions[2]);
        $this->assertStringContainsString('Stay <em class="geg-accent">Connected</em>', $html);
    }

    public function test_price_guarantee_and_press_pages_have_the_source_call_to_action_buttons(): void
    {
        $html = $this->get('/price-guarantee')->assertOk()->getContent();
        $at = fn (string $h, string $needle) => strpos($h, $needle);
        $this->assertTrue($at($html, 'Explore Packages') > $at($html, 'Ready to Book Your Dream Golf Vacation?'));
        $this->assertTrue($at($html, 'Contact HR') > $at($html, 'Explore Packages'));
        $this->assertStringContainsString('href="'.route('golf-courses.index').'" class="btn-serif', $html);
        $this->assertStringNotContainsString('Get A Quote</button></p>', $html, 'the generic Get A Quote is replaced by the page buttons');

        $html = $this->get('/press')->assertOk()->getContent();
        $media = $at($html, 'Media Kit</h2>');
        $this->assertTrue($at($html, 'Download Media Kit') > $media && $at($html, 'Download Media Kit') < $at($html, 'In the News</h2>'), 'Download Media Kit sits under Media Kit');
        $stay = $at($html, 'Stay Connected</h2>');
        $follow = $at($html, 'Follow Us on Social Media');
        $this->assertTrue($follow > $stay && $at($html, 'Subscribe to Our Newsletter') > $follow, 'the two buttons sit under Stay Connected, in order');
        $this->assertTrue($at($html, 'Thank you for your interest') > $at($html, 'Subscribe to Our Newsletter'), 'the closing thank-you follows the buttons, as on the source');
    }

    public function test_careers_and_supplier_pages_follow_the_source_layouts(): void
    {
        // Careers: hero, why work, the navy How To Apply band, current openings, experience, how, reviews (no Contact Us Today)
        $html = $this->get('/careers')->assertOk()->getContent();
        $order = ['<h1', 'id="work-title"', 'id="apply-title"', 'id="openings-title"', 'id="experience-title"', 'id="how-title"', 'aria-label="Guest reviews"'];
        $positions = array_map(fn ($n) => strpos($html, $n), $order);
        $this->assertNotContains(false, $positions);
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions, 'careers sections are in the source order');
        $this->assertStringContainsString('View Open Positions', $html);
        $this->assertStringNotContainsString('id="contact-today-title"', $html);

        // Become a Supplier: five blocks then the dark Contact Us Today; no experience / how / reviews
        $html = $this->get('/becoming-a-supplier')->assertOk()->getContent();
        $order = ['<h1', 'id="partner-title"', 'id="ideal-title"', 'id="apply-title"', 'id="touch-title"', 'id="contact-today-title"'];
        $positions = array_map(fn ($n) => strpos($html, $n), $order);
        $this->assertNotContains(false, $positions);
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions, 'supplier sections are in the source order');
        foreach (['id="experience-title"', 'id="how-title"', 'aria-label="Guest reviews"'] as $gone) {
            $this->assertStringNotContainsString($gone, $html);
        }
        $this->assertStringNotContainsString('email protected', $html);   // the stored text's Cloudflare placeholder is replaced by the site email
        $this->assertStringContainsString('mailto:'.\App\Models\Setting::get('email'), $html);
    }

    public function test_why_book_page_follows_the_source_layout(): void
    {
        $html = $this->get('/why-book-with-us')->assertOk()->getContent();
        $order = ['<h1', 'id="planning-title"', 'aria-label="Reasons to book with us"', 'id="contact-today-title"', 'id="experience-title"', 'id="how-title"', 'aria-label="Guest reviews"'];
        $positions = array_map(fn ($n) => strpos($html, $n), $order);
        $this->assertNotContains(false, $positions, 'every section is on the page');
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions, 'sections are in the source order');
        $this->assertSame(10, substr_count($html, '<li class="rounded-[24px] bg-brand-sky-light'), 'ten reason cards');
        $this->assertStringContainsString('ra-fore-everyone.png', $html);
        $this->assertSame(1, substr_count($html, 'id="contact-today-title"'), 'Contact Us Today once, in the photo layout');
    }

    public function test_destinations_page_lists_the_source_packages_in_its_order(): void
    {
        // the test seed imports only 2 packages per country, so publish stand-ins for any of the six that are missing
        $country = ['mystic-south-west-ireland-golf-voyage' => 'ireland', 'celtic-coast-golf-retreat' => 'scotland', 'golfing-the-north-wests-best' => 'england',
            'lisbon-cascais-championship-golf-atlantic-coast-views' => 'portugal', 'golf-glamour-in-catalonia' => 'spain', 'tee-off-in-north-wales' => 'wales'];
        $template = Package::published()->first();
        foreach ($country as $slug => $dest) {
            if (! Package::where('slug', $slug)->exists()) {
                $copy = $template->replicate(['title', 'slug']);
                $copy->fill(['title' => \Illuminate\Support\Str::headline($slug), 'slug' => $slug, 'destination_id' => \App\Models\Destination::where('slug', $dest)->value('id')])->save();
            }
        }

        $html = $this->get('/destinations')->assertOk()->getContent();
        $start = strpos($html, 'id="trips-title"');
        preg_match_all('#href="[^"]*/packages/([a-z0-9-]+)"#', substr($html, $start, strpos($html, '</section>', $start) - $start), $m);
        $this->assertSame(\App\Http\Controllers\DestinationController::PACKAGES, array_values(array_unique($m[1])));
    }

    public function test_tier_pages_list_their_packages_shared_sections_and_their_own_faqs(): void
    {
        $tier = TourType::where('slug', 'signature-golf-tour')->firstOrFail();
        $mine = $tier->packages()->published()->firstOrFail();
        $other = Package::published()->where(fn ($q) => $q->whereNull('tour_type_id')->orWhere('tour_type_id', '!=', $tier->id))->firstOrFail();
        Faq::create(['question' => 'What makes a Signature tour special?', 'answer' => 'An answer.', 'tour_type_id' => $tier->id, 'is_active' => true]);

        $this->get('/tours/signature-golf-tour')->assertOk()
            ->assertSee('Signature Golf Tour')->assertSee($mine->title)->assertDontSee($other->title)
            ->assertSee('The Go Euro Golf')->assertSee('How it works')->assertSee('What makes a Signature tour special?')->assertSee('"@type":"FAQPage"', false);
        $this->get('/')->assertOk()->assertDontSee('What makes a Signature tour special?');
    }

    public function test_sitemap_lists_public_pages_and_excludes_private_ones(): void
    {
        $draft = Package::where('is_published', true)->first();
        $draft->update(['is_published' => false]);
        $hidden = Package::where('is_published', true)->skip(1)->first();
        $hidden->update(['noindex' => true]);
        $listed = Package::where('is_published', true)->where('noindex', false)->first();
        $hiddenCountry = Package::whereHas('destination', fn ($q) => $q->where('is_active', false))->first();

        $res = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringContainsString('application/xml', $res->headers->get('Content-Type'));
        $xml = $res->getContent();

        $this->assertStringContainsString('<loc>'.url('/').'</loc>', $xml);
        $this->assertStringContainsString(route('packages.index'), $xml);
        $this->assertStringContainsString(route('destinations.show', 'ireland'), $xml);
        $this->assertStringContainsString(route('golf-courses.country', 'scotland'), $xml);
        $this->assertStringContainsString(GolfCourse::first()->url(), $xml);
        $this->assertStringContainsString(url('/how-to-book'), $xml);
        $this->assertStringContainsString($listed->url(), $xml);
        $this->assertStringNotContainsString($draft->url(), $xml);   // unpublished
        $this->assertStringNotContainsString($hidden->url(), $xml);  // noindex
        $hiddenCountry && $this->assertStringNotContainsString($hiddenCountry->url(), $xml);   // Italy, South Africa ... are hidden
        $this->assertStringNotContainsString('destinations/italy', $xml);
        $this->assertStringNotContainsString('travel-styles', $xml);
        $this->assertStringNotContainsString('thank-you', $xml);
        $this->assertStringNotContainsString('/admin', $xml);
        simplexml_load_string($xml) ?: $this->fail('sitemap is not valid XML');
    }

    public function test_robots_blocks_admin_and_thank_you_and_points_to_the_sitemap(): void
    {
        $body = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString('Disallow: /admin', $body);
        $this->assertStringContainsString('Disallow: /thank-you', $body);
        $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $body);
    }

    public function test_every_public_page_renders_with_one_h1_title_description_and_canonical(): void
    {
        $urls = ['/', '/packages', '/about', '/contact', '/terms-and-conditions', '/privacy-policy', '/guides', '/photo-credits', '/meet-our-team', '/testimonials', '/faqs',
            '/destinations', '/destinations/ireland', '/golf-courses', '/golf-courses/scotland', GolfCourse::first()->url(), '/tours/signature-golf-tour',
            '/how-to-book', '/why-book-with-us', '/careers', '/becoming-a-supplier', '/press', '/price-guarantee', '/partners-who-we-work-with',
            Package::published()->first()->url(), '/guides/haunted-hotspots'];

        foreach ($urls as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), "{$url} must have exactly one H1");
            $this->assertMatchesRegularExpression('/<title>[^<]{5,}<\/title>/', $html, $url);
            $this->assertMatchesRegularExpression('/<meta name="description" content="[^"]{20,}"/', $html, $url);
            $this->assertMatchesRegularExpression('/<link rel="canonical" href="[^"]+"/', $html, $url);
            $this->assertStringNotContainsStringIgnoringCase('scottish tours', $html, $url);
        }
    }

    public function test_header_has_the_destination_golf_course_and_about_menus(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        foreach (['mega-destinations', 'mega-courses', 'mega-about'] as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $html);
        }
        foreach (['Ireland Golf Tours', 'Spain Golf Tours', 'Portugal Golf Courses', 'How To Book', 'Price Guarantee', 'Become A Supplier'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $this->assertStringNotContainsString('Italy Golf Tours', $html);   // hidden country
        $this->get('/faqs')->assertOk()->assertSee('"@type":"FAQPage"', false);
    }

    public function test_home_copies_the_source_sections_and_country_pages_carry_the_survey(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('"@type":"FAQPage"', $html);
        $this->assertStringContainsString('"@type":"TravelAgency"', $html);
        foreach (['European Golf', 'Explore Our Signature', 'Courses worth crossing', 'The Go Euro Golf', 'Travel in Style with Our Guided',
            'Get a quote for your golf tour in', 'Why Travel With Us?', 'Savings Guide', 'Moments Worth', 'Frequently Asked', 'Planning Your Next', 'Contact Us'] as $text) {
            $this->assertStringContainsString($text, $html, $text);
        }
        $this->assertStringNotContainsString('googletagmanager.com/gtm.js', $html); // GTM off until an ID is set
        $this->get('/destinations/ireland')->assertOk()->assertSee('id="quiz-title"', false)->assertSee('Complete the survey.');
    }

    public function test_gtm_snippet_only_appears_when_an_id_is_set(): void
    {
        \App\Models\Setting::put('gtm_id', 'GTM-ABC1234');
        $this->get('/')->assertSee('GTM-ABC1234', false)->assertSee('googletagmanager.com/gtm.js', false);
    }

    public function test_unknown_pages_show_the_custom_404_and_unpublished_packages_are_hidden(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('We could not find that page');
        $p = Package::published()->first();
        $p->update(['is_published' => false]);
        $this->get($p->url())->assertNotFound();
        $this->get('/destinations/italy')->assertNotFound();   // hidden country
        $this->get('/travel-styles')->assertNotFound();        // travel styles are hidden
    }

    public function test_package_filters_work_and_filtered_views_are_noindex(): void
    {
        $irish = Package::published()->whereHas('destination', fn ($q) => $q->where('slug', 'ireland'))->firstOrFail();
        $spanish = Package::published()->whereHas('destination', fn ($q) => $q->where('slug', 'spain'))->firstOrFail();
        $html = $this->get('/packages?destination=ireland')->assertOk()->assertSee('noindex', false)->getContent();
        preg_match('/<main.*<\/main>/s', $html, $m);
        $this->assertStringContainsString(e($irish->title), $m[0]);
        $this->assertStringNotContainsString(e($spanish->title), $m[0]);
        $this->get('/packages')->assertOk()->assertDontSee('content="noindex', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
