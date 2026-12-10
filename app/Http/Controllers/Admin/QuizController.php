<?php

namespace App\Http\Controllers\Admin;

use App\Models\QuizOption;
use App\Models\QuizStep;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class QuizController extends AdminController
{
    public function index()
    {
        return view('admin.quiz.index', ['steps' => QuizStep::with('options')->orderBy('sort')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:40', 'regex:/^[a-z][a-z0-9_]*$/', 'unique:quiz_steps,key'],
            'question' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:tiles,dropdown'],
        ], ['key.regex' => 'The answer key may only use lowercase letters, numbers and underscores.']);

        $step = new QuizStep();
        $this->versioned($step, fn () => $step->fill($data + ['sort' => (int) QuizStep::max('sort') + 1, 'is_active' => false])->save());

        return back()->with('status', 'Step added (inactive). Add its answer options, then switch it on.');
    }

    public function update(Request $request, QuizStep $step)
    {
        $this->versioned($step, fn () => $this->save($request, $step));

        return back()->with('status', 'Step "'.Str::limit($step->question, 40).'" saved.');
    }

    /** Validates and saves a step with its answer options. Also used by History "Restore". */
    public function save(Request $request, QuizStep $step): void
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:tiles,dropdown'],
            'sort' => ['nullable', 'integer', 'min:0'],
            // conditional step: shown only when the answer to another step is this value
            'show_if_key' => ['nullable', 'string', 'exists:quiz_steps,key', 'not_in:'.$step->key],
            'show_if_value' => ['nullable', 'required_with:show_if_key', 'string', 'max:120'],
            'options' => ['nullable', 'array', 'max:40'],   // "How many nights" has 21
            'options.*.id' => ['nullable', 'integer'],
            'options.*.is_active' => ['nullable'],
            'options.*.label' => ['nullable', 'string', 'max:80'],
            'options.*.icon' => ['nullable', 'string', 'max:200', 'regex:#^(/[A-Za-z0-9_/.-]+|[^<>"/]{1,10})$#u'],   // emoji or a site image path (/images/quiz/...)
            'options.*.sort' => ['nullable', 'integer', 'min:0'],
        ]);

        $step->update(['question' => $data['question'], 'type' => $data['type'], 'sort' => $data['sort'] ?? 0, 'is_active' => $request->boolean('is_active'),
            'show_if_key' => $data['show_if_key'] ?? null, 'show_if_value' => filled($data['show_if_key'] ?? null) ? $data['show_if_value'] : null]);

        $keep = [];
        foreach ($data['options'] ?? [] as $row) {
            if (! filled($row['label'] ?? null)) {
                continue;
            }
            $attrs = ['label' => $row['label'], 'icon' => $row['icon'] ?? null, 'sort' => (int) ($row['sort'] ?? 0), 'is_active' => ! empty($row['is_active'])];
            if (! empty($row['id']) && ($opt = QuizOption::where('quiz_step_id', $step->id)->find($row['id']))) {
                $opt->update($attrs);
            } else {
                $opt = QuizOption::create($attrs + ['quiz_step_id' => $step->id]);
            }
            $keep[] = $opt->id;
        }
        $step->options()->whereNotIn('id', $keep)->delete();
    }

    public function destroy(QuizStep $step)
    {
        $this->versioned($step, fn () => $step->delete());

        return back()->with('status', 'Step moved to the Trash.');
    }
}
