<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AdminUser;
use App\Models\CodeSnippet;
use App\Models\Destination;
use App\Models\Faq;
use App\Models\GolfCourse;
use App\Models\Media;
use App\Models\Package;
use App\Models\Page;
use App\Models\Post;
use App\Models\QuizStep;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\TourType;
use App\Services\Versioning\Versioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryRestoreTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedContent();
        $this->admin = AdminUser::create(['name' => 'Admin Person', 'email' => 'admin@example.com', 'password' => 'correct-horse-battery', 'role' => 'admin']);
        $this->actingAs($this->admin, 'admin');
    }

    private function editor(): AdminUser
    {
        return AdminUser::create(['name' => 'Editor Person', 'email' => 'editor@example.com', 'password' => 'correct-horse-battery', 'role' => 'editor']);
    }

    private function postData(array $with = []): array
    {
        return $with + ['title' => 'My guide', 'slug' => 'my-guide', 'excerpt' => 'Short', 'body' => '<p>First text</p>', 'is_published' => '0'];
    }

    private function makePost(): Post
    {
        $this->post('/admin/posts', $this->postData())->assertSessionHasNoErrors();

        return Post::where('slug', 'my-guide')->firstOrFail();
    }

    private function lastLog(string $model): ActivityLog
    {
        return ActivityLog::where('subject_model', $model)->latest('id')->firstOrFail();
    }

    private function restore(ActivityLog $log, array $extra = [])
    {
        return $this->post("/admin/history/{$log->id}/restore", $extra + ['side' => 'before', 'confirm' => '1']);
    }

    public function test_saves_keep_before_and_after_and_unchanged_saves_are_skipped(): void
    {
        $post = $this->makePost();
        $this->put("/admin/posts/{$post->id}", $this->postData(['title' => 'Second title']))->assertSessionHasNoErrors();

        $log = $this->lastLog(Post::class);
        $this->assertSame('My guide', $log->before['title']);
        $this->assertSame('Second title', $log->after['title']);

        $count = ActivityLog::count();
        $this->put("/admin/posts/{$post->id}", $this->postData(['title' => 'Second title']));
        $this->assertSame($count, ActivityLog::count(), 'A save that changes nothing writes no entry');
    }

    public function test_selected_fields_only_can_be_restored_and_the_restore_can_be_undone(): void
    {
        $post = $this->makePost();
        $this->put("/admin/posts/{$post->id}", $this->postData(['title' => 'Second title', 'body' => '<p>Second text</p>']));
        $log = $this->lastLog(Post::class);

        $this->get("/admin/history/{$log->id}")->assertOk()->assertSee('Restore this version')->assertSee('First text')->assertSee('Second text');
        $this->post("/admin/history/{$log->id}/preview", ['side' => 'before', 'fields' => ['title']])->assertOk()->assertSee('Restore now');
        $this->restore($log, ['fields' => ['title'], 'confirm' => null])->assertSessionHasErrors('confirm');
        $this->assertSame('Second title', $post->fresh()->title);

        $this->restore($log, ['fields' => ['title']])->assertSessionHasNoErrors();
        $this->assertSame('My guide', $post->fresh()->title);
        $this->assertSame('<p>Second text</p>', $post->fresh()->body);

        $undo = $this->lastLog(Post::class);
        $this->assertSame('restored', $undo->action);
        $this->assertSame($log->id, $undo->restored_from_id);
        $this->restore($undo, ['fields' => ['title']])->assertSessionHasNoErrors();
        $this->assertSame('Second title', $post->fresh()->title);
    }

    public function test_restore_passes_the_same_sanitiser_and_validation_as_a_save(): void
    {
        $post = $this->makePost();
        $post->forceFill(['body' => '<p>Old</p><script>alert(1)</script>'])->saveQuietly();
        $this->put("/admin/posts/{$post->id}", $this->postData(['body' => '<p>New</p>']));
        $this->restore($this->lastLog(Post::class), ['fields' => ['body']])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('<script', $post->fresh()->body);

        $post->forceFill(['title' => str_repeat('x', 200)])->saveQuietly();
        $this->put("/admin/posts/{$post->id}", $this->postData(['title' => 'Valid']));
        $this->restore($this->lastLog(Post::class), ['fields' => ['title']])->assertSessionHasErrors('title');
        $this->assertSame('Valid', $post->fresh()->title);
    }

    public function test_package_snapshot_includes_related_data_and_restores_it(): void
    {
        $this->put('/admin/destinations/'.Destination::first()->id, []);   // invalid on purpose: records nothing
        $package = Package::first();
        $package->forceFill(['seo_title' => null])->saveQuietly();   // the form allows 70 characters; some copied titles are longer
        Faq::create(['package_id' => $package->id, 'question' => 'Old question?', 'answer' => 'Old answer', 'sort' => 0]);
        $versioner = app(Versioner::class);
        $versioner->change($package, function () use ($package) {
            $package->faqs()->forceDelete();
            $package->update(['itinerary' => [['title' => 'Day 1', 'body' => 'Changed']], 'title' => 'Changed title']);
        });
        $log = $this->lastLog(Package::class);
        $this->assertSame('Old question?', $log->before['faqs'][0]['question']);

        $this->restore($log)->assertSessionHasNoErrors();
        $fresh = $package->fresh();
        $this->assertSame($log->before['title'], $fresh->title);
        $this->assertSame($log->before['itinerary'], $fresh->itinerary);
        $this->assertSame(['Old question?'], $fresh->faqs->pluck('question')->all());
        $this->assertSame($log->before['golf_courses'], $versioner->snapshot($fresh)['golf_courses']);
    }

    public function test_quiz_options_are_restored(): void
    {
        $step = QuizStep::with('options')->orderBy('sort')->first();
        $labels = $step->options->pluck('label')->all();
        $this->put("/admin/quiz/{$step->id}", [
            'question' => $step->question, 'type' => $step->type, 'sort' => $step->sort, 'is_active' => '1',
            'options' => [['label' => 'Only one', 'is_active' => '1', 'sort' => 0]],
        ])->assertSessionHasNoErrors();
        $this->assertSame(['Only one'], $step->options()->pluck('label')->all());

        $this->restore($this->lastLog(QuizStep::class))->assertSessionHasNoErrors();
        $this->assertSame($labels, $step->options()->pluck('label')->all());
    }

    public function test_missing_images_and_deleted_links_warn_instead_of_crashing(): void
    {
        $course = GolfCourse::first();
        $course->forceFill(['image' => 'media/gone-123'])->saveQuietly();
        app(Versioner::class)->change($course, fn () => $course->update(['image' => null, 'name' => 'Renamed course']));
        $log = $this->lastLog(GolfCourse::class);

        $this->get("/admin/history/{$log->id}")->assertOk()->assertSee('no longer exists in Media');
        $this->restore($log)->assertSessionHasNoErrors();
        $this->assertNull($course->fresh()->image);
        $this->assertSame($log->before['name'], $course->fresh()->name);
        $this->assertNull(Media::forPath('media/gone-123'));
    }

    public function test_a_permanently_deleted_item_can_be_recreated_and_a_taken_slug_asks_for_a_new_one(): void
    {
        $post = $this->makePost();
        $this->delete("/admin/posts/{$post->id}");
        $trashed = $this->lastLog(Post::class);
        $this->assertSame('trashed', $trashed->action);
        $this->delete("/admin/trash/post/{$post->id}", ['current_password' => 'correct-horse-battery'])->assertSessionHasNoErrors();
        $this->assertNull(Post::withTrashed()->find($post->id));

        $other = $this->makePost();   // takes "my-guide"
        $this->restore($trashed)->assertSessionHasErrors('new_slug');
        $this->post("/admin/history/{$trashed->id}/preview", ['side' => 'before'])->assertOk()->assertSee('New address (slug)');
        $this->restore($trashed, ['new_slug' => 'my-guide-again'])->assertSessionHasNoErrors();
        $this->assertSame('First text', strip_tags(Post::where('slug', 'my-guide-again')->firstOrFail()->body));
        $this->assertSame('my-guide', $other->fresh()->slug);
    }

    public function test_trash_restores_and_permanent_delete_needs_the_password(): void
    {
        $post = $this->makePost();
        $this->delete("/admin/posts/{$post->id}");
        $this->assertSoftDeleted($post);
        $this->get('/admin/trash')->assertOk()->assertSee('My guide');

        $this->delete("/admin/trash/post/{$post->id}")->assertSessionHasErrors('current_password');
        $this->delete("/admin/trash/post/{$post->id}", ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertSoftDeleted($post);

        $this->post("/admin/trash/post/{$post->id}/restore")->assertSessionHasNoErrors();
        $this->assertNotSoftDeleted($post);
        $this->assertSame('restored', $this->lastLog(Post::class)->action);

        $this->delete("/admin/posts/{$post->id}");
        $this->delete("/admin/trash/post/{$post->id}", ['current_password' => 'correct-horse-battery'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        $this->assertSame('deleted', $this->lastLog(Post::class)->action);
    }

    public function test_trash_is_purged_after_sixty_days(): void
    {
        $old = $this->makePost();
        $old->delete();
        $recent = Testimonial::first();
        $recent->delete();
        Post::withTrashed()->whereKey($old->id)->toBase()->update(['deleted_at' => now()->subDays(61)]);
        auth('admin')->logout();

        $this->artisan('trash:purge')->assertSuccessful();

        $this->assertDatabaseMissing('posts', ['id' => $old->id]);
        $this->assertSoftDeleted($recent);
        $this->assertSame('System (scheduled purge)', $this->lastLog(Post::class)->user_name);
    }

    public function test_secrets_are_never_in_snapshots(): void
    {
        Setting::put('recaptcha_secret_key_enc', 'first-secret');
        Setting::put('recaptcha_secret_key_enc', 'second-secret');
        $this->admin->update(['password' => 'Another-Secret-Pass-9']);

        $json = ActivityLog::all()->toJson();
        $this->assertStringNotContainsString('first-secret', $json);
        $this->assertStringNotContainsString('second-secret', $json);
        $this->assertStringNotContainsString($this->admin->password, $json);
        $this->get('/admin/history')->assertOk()->assertSee('changed (value hidden)');
    }

    public function test_settings_pages_and_deleted_types_can_be_restored(): void
    {
        Setting::put('tagline', 'Old line');
        Setting::put('tagline', 'New line');
        $this->restore($this->lastLog(Setting::class))->assertSessionHasNoErrors();
        $this->assertSame('Old line', Setting::get('tagline'));

        $page = Page::where('key', 'about')->firstOrFail();
        $title = $page->title;
        $this->put("/admin/pages/{$page->id}", ['title' => 'Changed', 'content' => '<p>x</p>'])->assertSessionHasNoErrors();
        $this->restore($this->lastLog(Page::class))->assertSessionHasNoErrors();
        $this->assertSame($title, $page->fresh()->title);

        $type = TourType::create(['name' => 'Temporary', 'slug' => 'temporary']);
        $this->delete("/admin/tour-types/{$type->id}");
        $this->restore($this->lastLog(TourType::class))->assertSessionHasNoErrors();
        $this->assertNotSoftDeleted($type);

        $snippet = CodeSnippet::create(['name' => 'S', 'type' => 'html', 'code' => '<!-- a -->', 'position' => 'head', 'scope' => 'all']);
        $this->delete("/admin/snippets/{$snippet->id}");
        $this->restore($this->lastLog(CodeSnippet::class))->assertSessionHasNoErrors();
        $this->assertNotSoftDeleted($snippet);
    }

    public function test_editors_can_view_history_but_not_restore(): void
    {
        $post = $this->makePost();
        $this->put("/admin/posts/{$post->id}", $this->postData(['title' => 'Second title']));
        $log = $this->lastLog(Post::class);
        auth('admin')->logout();
        $this->actingAs($this->editor(), 'admin');

        $this->get('/admin/history')->assertOk();
        $this->get("/admin/history/{$log->id}")->assertOk()->assertDontSee('Restore this version');
        $this->post("/admin/history/{$log->id}/preview", ['side' => 'before'])->assertForbidden();
        $this->restore($log)->assertForbidden();
        $this->get('/admin/trash')->assertForbidden();
        $this->post("/admin/trash/post/{$post->id}/restore")->assertForbidden();
        $this->delete("/admin/trash/post/{$post->id}", ['current_password' => 'correct-horse-battery'])->assertForbidden();
        $this->post('/admin/packages/bulk/restore', ['ids' => [Package::first()->id]])->assertForbidden();
    }

    public function test_history_entries_cannot_be_edited_or_deleted(): void
    {
        $this->makePost();
        $log = $this->lastLog(Post::class);
        $this->delete("/admin/history/{$log->id}")->assertStatus(405);

        $this->expectException(\LogicException::class);
        $log->update(['summary' => 'x']);
    }
}
