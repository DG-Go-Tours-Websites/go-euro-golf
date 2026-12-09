<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Setting;

/**
 * Where the admin sign-in lives. Default /admin/login; Admin > Security can move it to a secret address (/your-secret-door), in which
 * case /admin/login and every /admin page answer 404 to visitors who are not signed in (nothing points to the new address).
 */
class AdminLogin
{
    /** Words the public site (or the app) already uses at the top level. */
    private const RESERVED = ['admin', 'login', 'logout', 'enquiry', 'thank-you', 'sitemap', 'robots', 'guides', 'packages', 'destinations', 'golf-courses', 'golf-course',
        'tours', 'up', 'storage', 'build', 'images', 'videos', 'fonts', 'api', 'about', 'contact', 'testimonials', 'password', 'register'];

    public static function custom(): ?string
    {
        $slug = trim((string) Setting::get('admin_login_slug'), '/');

        return $slug !== '' ? $slug : null;
    }

    /** Path without a leading slash, as given to Route::get(). */
    public static function path(): string
    {
        return self::custom() ?? 'admin/login';
    }

    /** Returns an error message, or null when the slug can be used. */
    public static function problem(string $slug): ?string
    {
        if (! preg_match('/^[a-z0-9][a-z0-9-]{4,59}$/', $slug)) {
            return 'Use 5 to 60 lowercase letters, numbers or hyphens (for example team-door-7).';
        }
        if (in_array($slug, self::RESERVED, true) || Page::where('slug', $slug)->exists()) {
            return 'That address is already used by the website. Pick another.';
        }

        return null;
    }
}
