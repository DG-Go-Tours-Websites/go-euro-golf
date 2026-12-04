<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hero quiz = the goeurogolf.com survey (Ninja Forms form 12, checked 2026-12-04):
 * 1. a step can be conditional: shown only when the answer to another step (show_if_key) equals show_if_value;
 * 2. the source's follow-up questions after "Would you like to visit?": Ireland -> "Is there an area of Ireland you
 *    would like to prioritize?" (Yes -> "What area would you like to prioritize?"), UK -> "Would you like to try here?";
 * 3. every option uses the source's own icon image (public/images/quiz).
 * Existing rows are updated in place (admin edits to questions and labels are kept; only icons of known answers change).
 * A fresh install gets the same data from QuizSeeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_steps', function (Blueprint $t) {
            $t->string('show_if_key', 40)->nullable()->after('type');
            $t->string('show_if_value', 120)->nullable()->after('show_if_key');
        });

        $now = now();
        foreach (\Database\Seeders\QuizSeeder::ICONS as $key => $icons) {
            $stepId = DB::table('quiz_steps')->where('key', $key)->value('id');
            foreach ($stepId ? $icons : [] as $label => $icon) {
                DB::table('quiz_options')->where('quiz_step_id', $stepId)->where('label', $label)->update(['icon' => $icon, 'updated_at' => $now]);
            }
        }

        // Follow-up steps, only on a database that already has the quiz (a fresh install is seeded by QuizSeeder).
        $destination = DB::table('quiz_steps')->where('key', 'destination')->first();
        if (! $destination) {
            return;
        }
        $added = [];
        foreach (\Database\Seeders\QuizSeeder::followUps() as [$key, $question, $type, $options, $ifKey, $ifValue]) {
            if (DB::table('quiz_steps')->where('key', $key)->exists()) {
                continue;
            }
            $id = DB::table('quiz_steps')->insertGetId(['key' => $key, 'question' => $question, 'type' => $type, 'show_if_key' => $ifKey, 'show_if_value' => $ifValue,
                'sort' => 0, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            foreach ($options as $j => [$label, $icon]) {
                DB::table('quiz_options')->insert(['quiz_step_id' => $id, 'label' => $label, 'icon' => $icon, 'sort' => $j, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
            $added[] = $id;
        }

        // Order: everything as it was, with the new steps right after "Would you like to visit?".
        $order = [];
        foreach (DB::table('quiz_steps')->whereNotIn('id', $added)->orderBy('sort')->orderBy('id')->pluck('id') as $id) {
            $order[] = $id;
            if ($id === $destination->id) {
                array_push($order, ...$added);
            }
        }
        foreach ($order as $i => $id) {
            DB::table('quiz_steps')->where('id', $id)->update(['sort' => $i]);
        }
    }

    public function down(): void
    {
        DB::table('quiz_steps')->whereIn('key', array_column(\Database\Seeders\QuizSeeder::followUps(), 0))->delete();
        Schema::table('quiz_steps', function (Blueprint $t) {
            $t->dropColumn(['show_if_key', 'show_if_value']);
        });
    }
};
