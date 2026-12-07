<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AdminUser;
use App\Models\Destination;
use App\Models\Faq;
use App\Models\GolfCourse;
use App\Models\Package;
use App\Models\TourType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The goeurogolf.com copy on the platform: catalogue, package and golf course pages, hubs, redirects, admin. */
class GoEuroGolfContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedContent();
    }

    private function admin(string $role = 'admin'): AdminUser
    {
        return AdminUser::create(['name' => 'A', 'email' => $role.'@example.com', 'password' => 'correct-horse-battery', 'role' => $role]);
    }

    public function test_catalogue_has_the_tiers_the_six_countries_and_hidden_ones(): void
    {
        $this->assertSame(['signature-golf-tour', 'premium-golf-tour', 'classic-golf-tour'], TourType::orderBy('sort')->pluck('slug')->all());
        $this->assertSame(['ireland', 'scotland', 'england', 'wales', 'portugal', 'spain'], Destination::active()->pluck('slug')->all());
        $this->assertEqualsCanonicalizing(['italy', 'south-africa', 'new-zealand', 'australia'], Destination::where('is_active', false)->pluck('slug')->all());

        $ireland = Destination::where('slug', 'ireland')->first();
        $this->assertSame('Where Great Golf Meets the Wild Atlantic', $ireland->headline);
        $this->assertStringContainsString('Tralee Golf Club', $ireland->places);
        // the Spain paragraph had Scotland text pasted on the end on the source: dropped
        $this->assertStringNotContainsString('Scotland', (string) Destination::where('slug', 'spain')->value('description'));

        // every package is in euros; packages of hidden countries are unpublished
        $this->assertSame(0, Package::where('currency', '!=', 'EUR')->count());
        $this->assertSame(0, Package::where('is_published', true)->whereHas('destination', fn ($q) => $q->where('is_active', false))->count());
        $this->assertGreaterThan(0, Package::where('is_published', false)->whereHas('destination', fn ($q) => $q->where('is_active', false))->count());
    }

    public function test_package_page_shows_the_copied_details_tabs_and_the_quote_sidebar(): void
    {
        $p = Package::where('slug', 'mystic-south-west-ireland-golf-voyage')->firstOrFail();
        $this->assertSame('Signature Golf Tour', $p->tourType->name);
        $this->assertSame('€3,699', $p->priceLabel());
        $this->assertSame('From €3,999', $p->wasLabel());

        $this->get($p->url())->assertOk()
            ->assertSee('Mystic South West Ireland Golf Voyage')->assertSee('(8-Day Tour)')->assertSee('Lahinch')->assertSee('Golf Courses:')
            ->assertSee('Itinerary')->assertSee('What’s Included')->assertSee('Accommodation')->assertSee('Transport')
            ->assertSee('Day 1')->assertSee('Shannon Airport')
            ->assertSee('Get Quote Now')->assertSee("form:'package_quote'", false)->assertSee('"@type":"TouristTrip"', false)->assertSee('"priceCurrency":"EUR"', false);
    }

    public function test_golf_course_pages_hubs_and_the_overview(): void
    {
        $course = GolfCourse::whereNotNull('founded')->whereHas('destination', fn ($q) => $q->where('is_active', true))->firstOrFail();
        $this->get($course->url())->assertOk()->assertSee($course->name)->assertSee('Year Founded')->assertSee($course->founded)
            ->assertSee('Course Highlights')->assertSee('Facilities')->assertSee('Famous Visitors')->assertSee('"@type":"GolfCourse"', false);

        $country = $course->destination;
        $this->get(route('golf-courses.country', $country->slug))->assertOk()->assertSee($course->name)->assertSee(strtoupper($country->name))->assertSee('GOLF COURSES');
        $this->get('/golf-courses')->assertOk()->assertSee('Worth every mile.')->assertSee('Ireland Golf Courses')->assertSee('Spain Golf Courses');

        // a course linked to a package lists it under "Discover Golf Packages for This Course"
        $p = Package::published()->firstOrFail();
        $course->packages()->sync([$p->id]);
        $this->get($course->url())->assertSee('This Course')->assertSee($p->title);

        $course->update(['is_active' => false]);
        $this->get($course->url())->assertNotFound();
    }

    public function test_source_urls_redirect_to_the_copied_pages(): void
    {
        $this->get('/ireland')->assertRedirect('/destinations/ireland')->assertStatus(301);
        $this->get('/ireland/')->assertStatus(301);
        $this->get('/scotland-golf-courses')->assertRedirect('/golf-courses/scotland');
        $this->get('/list-golf-courses-spain')->assertRedirect('/golf-courses/spain');
        $this->get('/about-us')->assertRedirect('/about');
        $this->get('/contact-us')->assertRedirect('/contact');
        $this->get('/guest-reviews-ratings')->assertRedirect('/testimonials');
        $this->get('/blogs')->assertRedirect('/guides');
        $this->get('/experience-tier/premium-golf-tour')->assertRedirect('/tours/premium-golf-tour');
        $this->get('/package_type/wales')->assertRedirect('/destinations/wales');
        $this->get('/old-careers')->assertRedirect('/careers');
        $this->get('/how-to-book')->assertOk()->assertSee('How to Book Your Golf Vacation with');
    }

    public function test_admin_and_editors_manage_golf_courses_and_changes_are_logged(): void
    {
        $editor = $this->admin('editor');
        $ireland = Destination::where('slug', 'ireland')->first();
        $p = Package::published()->first();

        $this->actingAs($editor, 'admin')->get('/admin/golf-courses')->assertOk()->assertSee('Golf courses');
        $this->get('/admin/golf-courses/create')->assertOk()->assertSee('Course Highlights');
        $this->post('/admin/golf-courses', [
            'name' => 'Test Links', 'destination_id' => $ireland->id, 'region' => 'South West', 'founded' => '1900', 'holes' => '18',
            'highlights' => '<p>Great links.</p><script>alert(1)</script>', 'packages' => [$p->id], 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $course = GolfCourse::where('name', 'Test Links')->firstOrFail();
        $this->assertSame('test-links', $course->slug);
        $this->assertStringNotContainsString('script', $course->highlights);
        $this->assertSame([$p->id], $course->packages->pluck('id')->all());
        $this->assertTrue(ActivityLog::where('subject_type', 'Golf course')->where('subject_id', $course->id)->exists());

        $this->get('/golf-course/test-links')->assertOk()->assertSee('Great links.')->assertSee($p->title);
        $this->get('/golf-courses/ireland')->assertSee('Test Links');

        // the package form ticks courses too
        $this->get("/admin/packages/{$p->id}/edit")->assertOk()->assertSee('Golf course pages this package plays')->assertSee('Test Links');
    }

    public function test_course_tabs_have_their_own_photos_and_layouts_as_on_the_source(): void
    {
        $course = GolfCourse::whereNotNull('dining')->whereHas('destination', fn ($q) => $q->where('is_active', true))->firstOrFail();
        $course->update(['tab_images' => ['dining' => ['media/dining-a', 'media/dining-b'], 'events' => ['media/events-a']]]);

        $this->assertSame(['media/dining-a', 'media/dining-b'], $course->tabPhotos('dining'));
        $this->assertSame(['media/events-a'], $course->tabPhotos('events'));
        // a tab without its own photo falls back to the cover
        $course->update(['image' => 'media/cover-a']);
        $this->assertSame(['media/cover-a'], $course->tabPhotos('highlights'));

        $html = $this->get($course->url())->assertOk()->assertSee('Enquire about this Golf Course')->getContent();
        $this->assertStringContainsString('geg-tab-titled', $html);
        $this->assertSame(1, substr_count($html, 'lg:grid-cols-[664px_minmax(0,1fr)]'));

        // the source's data file lists two Dining photos for every course
        $tabImages = json_decode(file_get_contents(database_path('seeders/data/source/course-tab-images.json')), true);
        $this->assertCount(2, $tabImages['lahinch-golf-club']['dining']);

        // Admin > Golf courses has a photo field per tab (two for Dining)
        $this->actingAs($this->admin(), 'admin')->get("/admin/golf-courses/{$course->id}/edit")->assertOk()
            ->assertSee('name="tab_dining_0_file"', false)->assertSee('name="tab_dining_1_file"', false)->assertSee('name="tab_events_0_file"', false);
        $this->put("/admin/golf-courses/{$course->id}", ['name' => $course->name, 'destination_id' => $course->destination_id, 'is_active' => '1', 'tab_events_0_remove' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['dining' => ['media/dining-a', 'media/dining-b']], $course->fresh()->tab_images);
    }

    public function test_a_course_hero_plays_its_own_video_as_on_the_source(): void
    {
        // links as goeurogolf.com stores them
        $this->assertSame('youtube', \App\Support\VideoEmbed::background('https://youtu.be/mdpMShJlL4U?si=abc')['type']);
        $this->assertStringContainsString('youtube-nocookie.com/embed/mdpMShJlL4U?', \App\Support\VideoEmbed::background('https://www.youtube.com/watch?v=mdpMShJlL4U')['src']);
        $this->assertSame('vimeo', \App\Support\VideoEmbed::background('https://vimeo.com/474671943')['type']);
        $this->assertSame('file', \App\Support\VideoEmbed::background('https://example.com/promo.mp4')['type']);
        $this->assertNull(\App\Support\VideoEmbed::background('http://example.com/promo.mp4'));
        $this->assertNull(\App\Support\VideoEmbed::background('https://example.com/page'));

        // the import fills the seeded courses from course-videos.json
        $videos = json_decode(file_get_contents(database_path('seeders/data/source/course-videos.json')), true);
        $course = GolfCourse::whereIn('slug', array_keys($videos))->firstOrFail();
        $this->assertSame($videos[$course->slug], $course->hero_video);
        $this->get($course->url())->assertOk()->assertSee('Pause background video')->assertSee('x-ref="player"', false);

        // no video: the photo only
        $course->update(['hero_video' => null]);
        $this->get($course->url())->assertOk()->assertDontSee('x-ref="player"', false);

        // Admin > Golf courses edits it and refuses other links
        $this->actingAs($this->admin(), 'admin');
        $form = ['name' => $course->name, 'destination_id' => $course->destination_id, 'is_active' => '1'];
        $this->put("/admin/golf-courses/{$course->id}", $form + ['hero_video' => 'https://example.com/page'])->assertSessionHasErrors('hero_video');
        $this->put("/admin/golf-courses/{$course->id}", $form + ['hero_video' => 'https://vimeo.com/474671943'])->assertSessionHasNoErrors();
        $this->assertSame('https://vimeo.com/474671943', $course->fresh()->hero_video);
        $this->get($course->url())->assertSee('player.vimeo.com', false);
    }

    public function test_admin_edits_the_country_page_copy_and_features_packages_on_other_countries(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $wales = Destination::where('slug', 'wales')->first();
        $this->get("/admin/destinations/{$wales->id}/edit")->assertOk()->assertSee('Hero headline')->assertSee('Course ticker');
        $this->put("/admin/destinations/{$wales->id}", ['name' => 'Wales', 'is_active' => '1', 'headline' => 'Where Dragons Meet | Golf',
            'why_title' => 'Explore the magic', 'why_points' => "One\nTwo", 'places' => "Course A\nCourse B"])->assertSessionHasNoErrors();
        $this->get('/destinations/wales')->assertOk()->assertSee('Where Dragons Meet')->assertSee('Course A')->assertSee('Explore the magic');

        $p = Package::published()->whereHas('destination', fn ($q) => $q->where('slug', 'ireland'))->first();
        $base = ['title' => $p->title, 'tour_type_id' => $p->tour_type_id, 'destination_id' => $p->destination_id, 'nights' => $p->nights, 'currency' => 'EUR', 'is_published' => '1'];
        $this->put("/admin/packages/{$p->id}", $base + ['featured_destinations' => [$p->destination_id, $wales->id]])->assertSessionHasNoErrors();
        $this->assertSame([$wales->id], $p->fresh()->featuredDestinations->pluck('id')->all());
        $this->get('/destinations/wales')->assertViewHas('packages', fn ($l) => $l->contains('id', $p->id));
        $this->get('/packages?destination=wales')->assertViewHas('packages', fn ($l) => $l->contains('id', $p->id));

        // a package may have no tier (most source packages have none)
        $this->put("/admin/packages/{$p->id}", ['tour_type_id' => ''] + $base)->assertSessionHasNoErrors();
        $this->assertNull($p->fresh()->tour_type_id);
        $this->get($p->url())->assertOk();
    }

    public function test_a_country_page_shows_its_own_faqs_only(): void
    {
        $ireland = Destination::where('slug', 'ireland')->first();
        $this->get('/destinations/ireland')->assertOk()->assertDontSee('"@type":"FAQPage"', false);

        $this->actingAs($this->admin(), 'admin')->post('/admin/faqs', ['question' => 'Is Ireland good in May?', 'answer' => 'Yes.', 'place' => "destination_id:{$ireland->id}", 'is_active' => '1'])
            ->assertRedirect('/admin/faqs');
        $this->assertSame($ireland->id, Faq::where('question', 'Is Ireland good in May?')->value('destination_id'));
        $this->get('/destinations/ireland')->assertSee('Questions about Ireland')->assertSee('Is Ireland good in May?')->assertSee('"@type":"FAQPage"', false);
        $this->get('/destinations/spain')->assertDontSee('Is Ireland good in May?');
        $this->get('/')->assertDontSee('Is Ireland good in May?')->assertSee('How does the quote process work?');
    }
}
