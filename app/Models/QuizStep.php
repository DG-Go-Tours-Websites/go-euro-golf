<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizStep extends Model
{
    use \App\Concerns\LogsActivity;
    use \Illuminate\Database\Eloquent\SoftDeletes;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function options(): HasMany
    {
        return $this->hasMany(QuizOption::class)->orderBy('sort');
    }

    public function activeOptions(): HasMany
    {
        return $this->hasMany(QuizOption::class)->where('is_active', true)->orderBy('sort');
    }

    /** Is this step shown for these answers? A conditional step needs its answer (show_if_key = show_if_value). */
    public function shownFor(array $answers): bool
    {
        return ! $this->show_if_key || ($answers[$this->show_if_key] ?? null) === $this->show_if_value;
    }

    /** Active steps with active options, shaped for the Alpine quiz (showIf: [key, value] for a conditional step). */
    public static function forQuiz(): array
    {
        return static::where('is_active', true)->orderBy('sort')->with('activeOptions')->get()
            ->filter(fn ($s) => $s->activeOptions->isNotEmpty())
            ->map(fn ($s) => [
                'key' => $s->key, 'question' => $s->question, 'type' => $s->type, 'showIf' => $s->show_if_key ? [$s->show_if_key, (string) $s->show_if_value] : null,
                'options' => $s->activeOptions->map(fn ($o) => ['label' => $o->label, 'icon' => $o->icon, 'svg' => \App\Support\QuizIcons::svg($o->icon), 'img' => str_starts_with((string) $o->icon, '/') ? $o->icon : null])->values()->all(),
            ])->values()->all();
    }
}
