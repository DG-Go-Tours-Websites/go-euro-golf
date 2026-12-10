<?php

namespace App\Services\Versioning;

use App\Models\ActivityLog;
use App\Models\Destination;
use App\Models\Faq;
use App\Models\GolfCourse;
use App\Models\Package;
use App\Models\PackageImage;
use App\Models\QuizOption;
use App\Models\QuizStep;
use App\Models\Setting;
use App\Models\TravelStyle;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * Takes before/after snapshots of admin content, with its related data, and writes them to the History in the same transaction
 * as the change. Secrets are never stored: they are compared first, then replaced by HIDDEN.
 */
class Versioner
{
    public const HIDDEN = '(hidden)';

    private const SECRET = '/password|token|secret|_enc$|webhook|api_key|site_key|recaptcha_(secret|site)|two_factor|recovery/i';

    private const IGNORE = ['id', 'created_at', 'updated_at', 'deleted_at', 'last_login_at', 'remember_token'];

    /** Rows that belong to a bigger aggregate (their changes are part of its entry). */
    private const CHILDREN = [Package::class => [Faq::class, PackageImage::class], QuizStep::class => [QuizOption::class]];

    /** @var array<int, array{0: class-string, 1: mixed}> aggregates being captured right now */
    private static array $capturing = [];

    public static function captured(Model $m): bool
    {
        foreach (self::$capturing as [$class, $key]) {
            if (($m::class === $class && ($key === null || $m->getKey() === $key)) || in_array($m::class, self::CHILDREN[$class] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Runs $change inside a transaction and records one History entry for $model and everything related to it.
     * Nothing is written when nothing changed. $action overrides the guessed one ("restored").
     */
    public function change(Model $model, Closure $change, ?string $action = null, array $meta = []): mixed
    {
        return DB::transaction(function () use ($model, $change, $action, $meta) {
            $old = $model->exists ? $this->find($model) : null;
            $wasTrashed = $old && $this->isTrashed($old);
            $before = $old ? $this->snapshot($old) : null;

            self::$capturing[] = [$model::class, $model->getKey()];
            try {
                $result = $change();
            } finally {
                array_pop(self::$capturing);
            }

            $new = $model->getKey() !== null ? $this->find($model) : null;
            $isTrashed = $new && $this->isTrashed($new);
            $after = $new && ! $isTrashed ? $this->snapshot($new) : null;

            $guess = match (true) {
                $before === null => 'created',
                $new === null => 'deleted',
                $isTrashed && ! $wasTrashed => 'trashed',
                default => 'updated',
            };
            $unchanged = $guess === 'updated' && $wasTrashed === $isTrashed && $this->same($before, $after);
            if (! $unchanged && ! ($before === null && $after === null)) {
                $this->write($action ?? $guess, $new ?? $old ?? $model, $before, $after, $meta);
            }

            return $result;
        });
    }

    /** One row changed outside change(): settings, media, admin users, simple saves. Visitors, seeders and jobs are not recorded. */
    public function row(Model $m, string $action): void
    {
        if (! auth('admin')->check()) {
            return;
        }
        $secretRow = $m instanceof Setting && preg_match(self::SECRET, (string) $m->key);
        $current = $this->attributes($m, $m->getAttributes());
        $original = $this->attributes($m, $m->getRawOriginal());

        [$before, $after] = match ($action) {
            'created' => [null, $current],
            'updated' => [$original, $current],
            'restored' => [null, $current],
            default => [$current, null],
        };
        foreach ($m->activityIgnore ?? [] as $field) {
            unset($before[$field], $after[$field]);
        }
        if ($action === 'updated' && $this->same($before, $after)) {
            return;
        }
        $this->write($action, $m, $before, $after, [], (bool) $secretRow);
    }

    /** Full state of an item: its columns plus related rows and links. */
    public function snapshot(Model $m): array
    {
        $data = $this->attributes($m, $m->getAttributes());
        $ids = fn ($relation) => $relation->withTrashed()->pluck($relation->getRelated()->getQualifiedKeyName())->map(fn ($i) => (int) $i)->sort()->values()->all();

        if ($m instanceof Package) {
            $data['photos'] = PackageImage::where('package_id', $m->id)->orderBy('sort')->orderBy('id')->get()
                ->map(fn ($i) => ['path' => $i->path, 'alt' => $i->alt, 'sort' => (int) $i->sort])->all();
            $data['faqs'] = Faq::where('package_id', $m->id)->orderBy('sort')->orderBy('id')->get()
                ->map(fn ($f) => ['question' => $f->question, 'answer' => $f->answer, 'sort' => (int) $f->sort])->all();
            $data['travel_styles'] = $ids($m->travelStyles());
            $data['golf_courses'] = $ids($m->golfCourses());
            $data['featured_destinations'] = $ids($m->featuredDestinations());
        } elseif ($m instanceof GolfCourse || $m instanceof TravelStyle) {
            $data['packages'] = $ids($m->packages());
        } elseif ($m instanceof Destination) {
            $data['featured_packages'] = $ids($m->featuredPackages());
        } elseif ($m instanceof QuizStep) {
            $data['options'] = QuizOption::where('quiz_step_id', $m->id)->orderBy('sort')->orderBy('id')->get()
                ->map(fn ($o) => ['id' => (int) $o->id, 'label' => $o->label, 'icon' => $o->icon, 'sort' => (int) $o->sort, 'is_active' => (bool) $o->is_active])->all();
        }

        return $data;
    }

    /** Columns in a stable, readable form (JSON columns decoded, switches as true/false). */
    private function attributes(Model $m, array $raw): array
    {
        $casts = $m->getCasts();
        $out = [];
        foreach ($raw as $key => $value) {
            if (in_array($key, self::IGNORE, true)) {
                continue;
            }
            $cast = $casts[$key] ?? null;
            $out[$key] = match (true) {
                $value === null => null,
                in_array($cast, ['array', 'json'], true) && is_string($value) => json_decode($value, true),
                in_array($cast, ['boolean', 'bool'], true) => (bool) $value,
                default => $value,
            };
        }

        return $out;
    }

    public function same(?array $a, ?array $b): bool
    {
        return json_encode($a) === json_encode($b);
    }

    private function find(Model $m): ?Model
    {
        $query = $m->newQuery();
        if (in_array(SoftDeletes::class, class_uses_recursive($m), true)) {
            $query->withTrashed();
        }

        return $query->find($m->getKey());
    }

    private function isTrashed(Model $m): bool
    {
        return method_exists($m, 'trashed') && $m->trashed();
    }

    /** Writes the entry. Not wrapped in try/catch on purpose: if the history cannot be written, the change is rolled back. */
    private function write(string $action, Model $subject, ?array $before, ?array $after, array $meta = [], bool $secretRow = false): void
    {
        $changes = [];
        if ($before !== null && $after !== null) {
            foreach (array_keys($before + $after) as $field) {
                if (json_encode($before[$field] ?? null) !== json_encode($after[$field] ?? null)) {
                    $changes[$field] = [$before[$field] ?? null, $after[$field] ?? null];
                }
            }
        }
        $hide = fn (string $field) => ($secretRow && $field === 'value') || preg_match(self::SECRET, $field);
        foreach ($changes as $field => $pair) {
            $changes[$field] = $hide($field) ? [self::HIDDEN, self::HIDDEN] : array_map(fn ($v) => ActivityLog::short($v), $pair);
        }
        foreach ([&$before, &$after] as &$snapshot) {
            foreach (array_keys($snapshot ?? []) as $field) {
                if ($hide((string) $field) && $snapshot[$field] !== null) {
                    $snapshot[$field] = self::HIDDEN;
                }
            }
        }
        unset($snapshot);

        ActivityLog::write($action, $subject, $changes ?: null, $before, $after, $meta);
    }
}
