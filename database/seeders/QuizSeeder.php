<?php

namespace Database\Seeders;

use App\Models\QuizOption;
use App\Models\QuizStep;
use Illuminate\Database\Seeder;

/**
 * Hero quiz steps, copied from the goeurogolf.com survey ("Plan Your Golf Journey", Ninja Forms form 12, checked
 * 2026-12-04) in its order, with its icon images (public/images/quiz, 100px copies of the source's files) and its
 * conditional follow-ups: "Would you like to visit?" Ireland -> "Is there an area of Ireland you would like to
 * prioritize?" (Yes -> "What area would you like to prioritize?"); UK -> "Would you like to try here?"; Portugal and
 * Spain go straight to "How likely are you to come?". A step with show_if_key / show_if_value is shown only when that
 * answer was given. The final contact step is built into the form, not stored.
 */
class QuizSeeder extends Seeder
{
    /** Icon image per step key and answer label (also applied to existing rows by the 2026_12_04 migration). */
    public const ICONS = [
        'transport' => ['Self Drive' => '/images/quiz/self-drive.png', 'Private Chauffeur' => '/images/quiz/private-chauffeur.png'],
        'time_of_year' => ['Spring' => '/images/quiz/spring.png', 'Summer' => '/images/quiz/summer.png', 'Autumn' => '/images/quiz/autumn.png', 'Winter' => '/images/quiz/winter.png'],
        'clubs' => ['Bring Clubs' => '/images/quiz/bring-clubs.png', 'Rent Clubs' => '/images/quiz/rent-clubs.png'],
        'budget' => ['1k pp' => '/images/quiz/budget-1k.png', '2k pp' => '/images/quiz/budget-2k.png', '3k pp' => '/images/quiz/budget-3k.png'],
        'destination' => ['Ireland' => '/images/quiz/ireland.png', 'UK' => '/images/quiz/uk.png', 'Portugal' => '/images/quiz/portugal.png', 'Spain' => '/images/quiz/spain.png'],
        'ireland_priority' => ['Yes' => '/images/quiz/yes.png', 'No' => '/images/quiz/no.png'],
        'uk_country' => ['Scotland' => '/images/quiz/scotland.png', 'Wales' => '/images/quiz/wales.png', 'England' => '/images/quiz/england.png', 'Northern Ireland' => '/images/quiz/northern-ireland.png'],
        'ireland_area' => ['Southern Ireland' => '/images/quiz/southern-ireland.png', 'West Ireland' => '/images/quiz/west-ireland.png', 'East Ireland' => '/images/quiz/east-ireland.png'],
        'likelihood' => ["I'm 80% sure I'm going" => '/images/quiz/likely-80.png', "I'm 50/50" => '/images/quiz/likely-50.png', 'Unsure just researching' => '/images/quiz/likely-unsure.png'],
    ];

    /** The conditional follow-ups: [key, question, type, [[label, icon]], show_if_key, show_if_value], in the source's order. */
    public static function followUps(): array
    {
        return [
            ['ireland_priority', 'Is there an area of Ireland you would like to prioritize?', 'tiles', self::options('ireland_priority'), 'destination', 'Ireland'],
            ['uk_country', 'Would you like to try here?', 'tiles', self::options('uk_country'), 'destination', 'UK'],
            ['ireland_area', 'What area would you like to prioritize?', 'tiles', self::options('ireland_area'), 'ireland_priority', 'Yes'],
        ];
    }

    private static function options(string $key): array
    {
        return array_map(fn ($label, $icon) => [$label, $icon], array_keys(self::ICONS[$key]), self::ICONS[$key]);
    }

    public function run(): void
    {
        $count = fn ($n) => [(string) $n, null];
        $steps = [
            ['transport', 'Would you prefer Self Drive or Private Chauffeur?', 'tiles', self::options('transport'), null, null],
            ['time_of_year', 'What time of year do you want to travel?', 'tiles', self::options('time_of_year'), null, null],
            ['clubs', 'Will you be bringing your own clubs or renting?', 'tiles', self::options('clubs'), null, null],
            ['group_size', 'How many people are in your group?', 'dropdown', array_map($count, [...range(1, 20), '21+']), null, null],
            ['nights', 'How many nights do you want to stay for?', 'dropdown', array_map($count, [...range(1, 20), '21+']), null, null],
            ['budget', 'Have you a budget in mind for your trip?', 'tiles', self::options('budget'), null, null],
            ['destination', 'Would you like to visit?', 'tiles', self::options('destination'), null, null],
            ...self::followUps(),
            ['likelihood', 'How likely are you to come?', 'tiles', self::options('likelihood'), null, null],
        ];

        foreach ($steps as $i => [$key, $question, $type, $options, $ifKey, $ifValue]) {
            $step = QuizStep::withTrashed()->firstOrCreate(['key' => $key], ['question' => $question, 'type' => $type, 'show_if_key' => $ifKey, 'show_if_value' => $ifValue, 'sort' => $i, 'is_active' => true]);
            if ($step->options()->exists()) {
                continue;
            }
            foreach ($options as $j => [$label, $icon]) {
                QuizOption::create(['quiz_step_id' => $step->id, 'label' => (string) $label, 'icon' => $icon, 'sort' => $j]);
            }
        }
    }
}
