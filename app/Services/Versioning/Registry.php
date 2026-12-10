<?php

namespace App\Services\Versioning;

use App\Http\Controllers\Admin;
use App\Models;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/** Which items can be restored from the History and which sit in the Trash. A new admin-managed model is added here. */
class Registry
{
    /** model => controller whose save() applies the form's validation and sanitiser. Order = purge order (users of a record first). */
    public const SAVERS = [
        Models\Package::class => Admin\PackageController::class,
        Models\GolfCourse::class => Admin\GolfCourseController::class,
        Models\Post::class => Admin\PostController::class,
        Models\Testimonial::class => Admin\TestimonialController::class,
        Models\Faq::class => Admin\FaqController::class,
        Models\TeamMember::class => Admin\TeamController::class,
        Models\QuizStep::class => Admin\QuizController::class,
        Models\CodeSnippet::class => Admin\SnippetController::class,
        Models\TravelStyle::class => Admin\TravelStyleController::class,
        Models\Destination::class => Admin\DestinationController::class,
        Models\TourType::class => Admin\TourTypeController::class,
        Models\Page::class => Admin\PageController::class,
        Models\Setting::class => Admin\SettingController::class,
    ];

    /** Columns that are only meaningful together: shown and restored as one field. */
    public const GROUPS = [
        Models\Faq::class => ['shows on' => ['tour_type_id', 'destination_id', 'travel_style_id']],
        Models\QuizStep::class => ['show only when' => ['show_if_key', 'show_if_value']],
    ];

    /** Identity columns: never changed by a restore (only used to recreate a permanently deleted item). */
    public const FIXED = [
        Models\Page::class => ['key', 'template', 'slug'],
        Models\QuizStep::class => ['key'],
        Models\Setting::class => ['key'],
    ];

    public static function softDeletes(string $class): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($class), true);
    }

    /** @return array<int, class-string> models with a Trash */
    public static function trashable(): array
    {
        return array_values(array_filter(array_keys(self::SAVERS), fn ($class) => self::softDeletes($class)));
    }

    public static function trashableBySlug(string $slug): ?string
    {
        foreach (self::trashable() as $class) {
            if (self::slugFor($class) === $slug) {
                return $class;
            }
        }

        return null;
    }

    public static function slugFor(string $class): string
    {
        return Str::kebab(class_basename($class));
    }

    public static function label(string $class): string
    {
        return Models\ActivityLog::TYPES[$class] ?? class_basename($class);
    }
}
