<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;

/**
 * Blocks admin areas the signed-in user's role may not use (Editors: packages, posts, pages, media, categories/tags).
 * When Admin > Security says "require two-step sign-in", people without an authenticator app or passkey are sent to My security first.
 */
class EnsureAdminRole
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user('admin');
        $route = $request->route()?->getName();
        abort_if($user && ! $user->canAccessRoute($route), 403, 'Your role does not have access to this area.');

        if ($user && Setting::get('security_require_2fa') === '1' && ! str_starts_with((string) $route, 'admin.account.') && $route !== 'admin.logout' && ! $user->hasStrongSignIn()) {
            return redirect()->route('admin.account.edit')->with('status', 'Please set up two-factor authentication or a passkey to continue. Your administrator requires it.');
        }

        return $next($request);
    }
}
