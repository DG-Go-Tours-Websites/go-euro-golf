<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Enquiry;
use App\Models\QuizStep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The hero quiz follows the goeurogolf.com survey: source icons and conditional follow-ups after "Would you like to visit?". */
class QuizConditionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedContent();
    }

    private int $ip = 10;

    private function send(array $quiz): Enquiry
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.'.$this->ip++]);   // own IP each time: enquiries are rate limited per IP
        Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);
        $this->postJson('/enquiry', [
            'form_id' => 'hero-quiz', 'form_name' => 'hero_quiz', 'first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com',
            'phone_country' => 'US', 'phone' => '(555) 123-4567', 'consent' => '1', 'g-recaptcha-response' => 'token', 'quiz' => $quiz,
        ])->assertSuccessful();

        return Enquiry::latest('id')->first();
    }

    public function test_the_follow_ups_sit_after_the_destination_with_their_conditions_and_every_option_has_a_source_icon(): void
    {
        $keys = QuizStep::orderBy('sort')->pluck('key')->all();
        $this->assertSame(['transport', 'time_of_year', 'clubs', 'group_size', 'nights', 'budget', 'destination', 'ireland_priority', 'uk_country', 'ireland_area', 'likelihood'], $keys);

        $steps = collect(QuizStep::forQuiz())->keyBy('key');
        $this->assertNull($steps['destination']['showIf']);
        $this->assertSame(['destination', 'Ireland'], $steps['ireland_priority']['showIf']);
        $this->assertSame(['destination', 'UK'], $steps['uk_country']['showIf']);
        $this->assertSame(['ireland_priority', 'Yes'], $steps['ireland_area']['showIf']);
        $this->assertSame('Is there an area of Ireland you would like to prioritize?', $steps['ireland_priority']['question']);
        $this->assertSame(['Southern Ireland', 'West Ireland', 'East Ireland'], array_column($steps['ireland_area']['options'], 'label'));
        $this->assertSame(['Scotland', 'Wales', 'England', 'Northern Ireland'], array_column($steps['uk_country']['options'], 'label'));

        foreach ($steps->where('type', 'tiles') as $step) {
            foreach ($step['options'] as $o) {
                $this->assertStringStartsWith('/images/quiz/', $o['img'], $step['key'].': '.$o['label']);
                $this->assertFileExists(public_path($o['img']));
            }
        }
    }

    public function test_answers_from_follow_ups_that_were_not_shown_are_dropped(): void
    {
        // Ireland -> Yes -> area: all kept
        $e = $this->send(['destination' => 'Ireland', 'ireland_priority' => 'Yes', 'ireland_area' => 'West Ireland', 'likelihood' => "I'm 50/50"]);
        $this->assertSame(['destination' => 'Ireland', 'ireland_priority' => 'Yes', 'ireland_area' => 'West Ireland', 'likelihood' => "I'm 50/50"], $e->quiz_answers);

        // Ireland -> No: an area answer cannot belong to this path
        $e = $this->send(['destination' => 'Ireland', 'ireland_priority' => 'No', 'ireland_area' => 'East Ireland']);
        $this->assertSame(['destination' => 'Ireland', 'ireland_priority' => 'No'], $e->quiz_answers);

        // Spain: no follow-up, even if stale Ireland / UK answers are posted
        $e = $this->send(['destination' => 'Spain', 'ireland_priority' => 'Yes', 'ireland_area' => 'East Ireland', 'uk_country' => 'Wales']);
        $this->assertSame(['destination' => 'Spain'], $e->quiz_answers);

        // UK -> country
        $e = $this->send(['destination' => 'UK', 'uk_country' => 'Northern Ireland']);
        $this->assertSame(['destination' => 'UK', 'uk_country' => 'Northern Ireland'], $e->quiz_answers);
    }

    public function test_the_survey_renders_the_source_icons_and_ships_the_conditions_to_the_quiz(): void
    {
        $html = $this->get('/destinations/ireland')->assertOk()->getContent();
        $this->assertStringContainsString('src="/images/quiz/self-drive.png"', $html);   // server-rendered first question
        $this->assertStringContainsString('ireland_priority', $html);
        $this->assertStringContainsString('showIf', $html);
    }

    public function test_admin_can_make_a_step_conditional_and_use_an_image_icon(): void
    {
        $admin = AdminUser::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'correct-horse-battery']);
        $step = QuizStep::where('key', 'clubs')->first();
        $opt = $step->options->first();
        $payload = ['question' => 'Clubs?', 'type' => 'tiles', 'sort' => 2, 'is_active' => '1', 'show_if_key' => 'transport', 'show_if_value' => 'Self Drive',
            'options' => [['id' => $opt->id, 'label' => $opt->label, 'icon' => '/images/quiz/bring-clubs.png', 'sort' => 0, 'is_active' => '1']]];

        // the editor shows the condition fields, with the follow-up's rule selected
        $this->actingAs($admin, 'admin')->get('/admin/quiz')->assertOk()->assertSee('Show only when the answer to')
            ->assertSee('value="ireland_priority" selected', false)->assertSee('/images/quiz/ireland.png', false);

        $this->put("/admin/quiz/{$step->id}", $payload)->assertSessionHasNoErrors();
        $step->refresh();
        $this->assertSame(['transport', 'Self Drive'], [$step->show_if_key, $step->show_if_value]);
        $this->assertSame('/images/quiz/bring-clubs.png', $step->options->first()->icon);

        // clearing the rule makes it a normal step again; a step cannot depend on itself; markup is not an icon
        $this->put("/admin/quiz/{$step->id}", ['show_if_key' => ''] + $payload)->assertSessionHasNoErrors();
        $this->assertNull($step->fresh()->show_if_key);
        $this->put("/admin/quiz/{$step->id}", ['show_if_key' => 'clubs'] + $payload)->assertSessionHasErrors('show_if_key');
        $bad = $payload; $bad['options'][0]['icon'] = '<img src=x>';
        $this->put("/admin/quiz/{$step->id}", $bad)->assertSessionHasErrors('options.0.icon');
    }
}
