<?php

namespace Database\Seeders;

use App\Models\QuizOption;
use App\Models\QuizStep;
use Illuminate\Database\Seeder;

/**
 * Hero quiz steps, copied from the goeurogolf.com survey ("Plan Your Golf Journey", 2026-12-03) in its order. The
 * source also has follow-up questions shown only for some answers (area of Ireland to prioritise, "Would you like to
 * try here?"); the platform quiz is linear, so those are left out (docs/reference/CONTENT_TO_CONFIRM.md).
 * The final contact step is built into the form, not stored.
 */
class QuizSeeder extends Seeder
{
    public function run(): void
    {
        $steps = [
            ['transport', 'Would you prefer Self Drive or Private Chauffeur?', 'tiles', [['Self Drive', '🚗'], ['Private Chauffeur', '🧭']]],
            ['time_of_year', 'What time of year do you want to travel?', 'tiles', [['Spring', '🌸'], ['Summer', '☀️'], ['Autumn', '🍂'], ['Winter', '❄️']]],
            ['clubs', 'Will you be bringing your own clubs or renting?', 'tiles', [['Bring Clubs', '⛳'], ['Rent Clubs', '🏷️']]],
            ['group_size', 'How many people are in your group?', 'dropdown', array_map(fn ($n) => [(string) $n, null], [...range(1, 20), '21+'])],
            ['nights', 'How many nights do you want to stay for?', 'dropdown', array_map(fn ($n) => [(string) $n, null], [...range(1, 20), '21+'])],
            ['budget', 'Have you a budget in mind for your trip?', 'tiles', [['1k pp', '💵'], ['2k pp', '💵'], ['3k pp', '💰']]],
            ['destination', 'Would you like to visit?', 'tiles', [['Ireland', '/images/site/flag-ireland.png'], ['UK', '/images/site/flag-uk.png'], ['Portugal', '/images/site/flag-portugal.webp'], ['Spain', '/images/site/flag-spain.png']]],
            ['likelihood', 'How likely are you to come?', 'tiles', [["I'm 80% sure I'm going", '👍'], ["I'm 50/50", '🤔'], ['Unsure just researching', '🔎']]],
        ];

        foreach ($steps as $i => [$key, $question, $type, $options]) {
            $step = QuizStep::firstOrCreate(['key' => $key], ['question' => $question, 'type' => $type, 'sort' => $i, 'is_active' => true]);
            if ($step->options()->exists()) {
                continue;
            }
            foreach ($options as $j => [$label, $icon]) {
                QuizOption::create(['quiz_step_id' => $step->id, 'label' => (string) $label, 'icon' => $icon, 'sort' => $j]);
            }
        }
    }
}
