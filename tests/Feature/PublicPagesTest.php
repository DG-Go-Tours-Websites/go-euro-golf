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
