<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Landing pages (template "landing"): every section type renders, with one H1 (the hero) and FAQ markup. */
class LandingSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_section_type_renders_on_a_landing_page(): void
    {
        $this->seedContent();
        $p = Package::published()->first();
        Page::create(['key' => 'landing-links-weekend', 'slug' => 'links-weekend', 'template' => 'landing', 'title' => 'Links weekend',
            'seo_title' => 'Links weekend', 'meta_description' => 'A long weekend on the great links courses of Ireland, planned for you.',
            'data' => ['sections' => [
                ['type' => 'hero', 'eyebrow' => 'Ireland', 'title' => 'A Links | Weekend', 'text' => 'Hero text.', 'ticker' => ['Lahinch', 'Ballybunion']],
                ['type' => 'intro', 'eyebrow' => 'Why', 'title' => 'Play the best', 'text' => '<p>Intro text.</p>'],
                ['type' => 'packages', 'title' => 'Our | Trips', 'packages' => [$p->slug]],
                ['type' => 'why', 'title' => 'Discover | Ireland', 'text' => 'Why text.', 'points' => ['Point one']],
                ['type' => 'faq', 'title' => 'Weekend questions', 'items' => [['Is it windy?', 'Often.']]],
                ['type' => 'reviews'], ['type' => 'experience'], ['type' => 'how'], ['type' => 'savings'], ['type' => 'travel_band'],
                ['type' => 'moments'], ['type' => 'contact_today'], ['type' => 'unknown'],
            ]]]);

        $html = $this->get('/links-weekend')->assertOk()
            ->assertSee('A Links')->assertSee('Weekend')->assertSee('Lahinch')->assertSee('Intro text.')->assertSee($p->title)->assertSee('Point one')
            ->assertSee('Is it windy?')->assertSee('"@type":"FAQPage"', false)->assertSee('Savings Guide')->assertSee('Contact Us')->getContent();
        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
    }
}
