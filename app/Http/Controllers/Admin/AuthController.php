<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AdminUser;
use App\Services\Security\LoginGuard;
use App\Services\Security\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laragear\WebAuthn\Http\Requests\AssertedRequest;
use Laragear\WebAuthn\Http\Requests\AssertionRequest;

/**
 * Admin sign-in: password -> (authenticator code or recovery code when 2FA is on) -> dashboard, or a passkey on its own.
 * IPs that fail too often are locked out by LoginGuard (and the shared threat network, when enabled).
 */
class AuthController extends Controller
{
    private const CHALLENGE_MINUTES = 10;

    public function __construct(private LoginGuard $guard, private TwoFactor $twoFactor) {}

    public function showLogin()
    {
        if ($this->guard->isBlocked(request()->ip())) {
            return $this->blocked();
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        if ($this->guard->isBlocked($request->ip())) {
            return $this->blocked();
        }
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $user = AdminUser::where('email', $credentials['email'])->first();
        // Always do one hash of the same cost, even for unknown emails, so the response time does not reveal which emails exist.
        $valid = false;
        if ($user) {
            $valid = Hash::check($credentials['password'], $user->password);
        } else {
            Hash::make($credentials['password']);
        }

        if ($valid) {
            if ($user->hasTwoFactor()) {
                $request->session()->put('admin_2fa', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'expires' => now()->addMinutes(self::CHALLENGE_MINUTES)->timestamp, 'tries' => 0]);

                return redirect()->route('admin.two-factor');
            }

            return $this->complete($request, $user, $request->boolean('remember'), 'password');
        }

        $this->guard->recordFailure($request->ip(), $credentials['email'], $request->userAgent(), 'password');
        ActivityLog::record('login_failed', null, null, 'Failed login attempt for '.$credentials['email']);

        // Same message whether the email or the password is wrong.
        return back()->withInput($request->only('email'))->withErrors(['email' => 'These details do not match our records.']);
    }

    public function showTwoFactor(Request $request)
    {
        if ($this->guard->isBlocked($request->ip())) {
            return $this->blocked();
        }

        return $this->pending($request) ? view('admin.two-factor') : redirect()->route('admin.login');
    }

    public function verifyTwoFactor(Request $request)
    {
        if ($this->guard->isBlocked($request->ip())) {
            return $this->blocked();
        }
        $pending = $this->pending($request);
        if (! $pending) {
            return redirect()->route('admin.login')->withErrors(['email' => 'Your sign-in took too long. Please start again.']);
        }
        $data = $request->validate(['code' => ['required', 'string', 'max:30']]);
        $user = AdminUser::find($pending['id']);

        $ok = $user && ($this->twoFactor->verify((string) $user->two_factor_secret, $data['code'], $user->id) || $this->twoFactor->useRecoveryCode($user, $data['code']));
        if ($ok) {
            $request->session()->forget('admin_2fa');

            return $this->complete($request, $user, (bool) $pending['remember'], 'two-factor');
        }

        $this->guard->recordFailure($request->ip(), $user?->email, $request->userAgent(), 'two_factor');
        ActivityLog::record('login_failed', null, null, 'Wrong two-factor code for '.($user?->email ?? 'unknown'));
        $pending['tries']++;
        if ($pending['tries'] >= 5) {
            $request->session()->forget('admin_2fa');

            return redirect()->route('admin.login')->withErrors(['email' => 'Too many wrong codes. Please sign in again.']);
        }
        $request->session()->put('admin_2fa', $pending);

        return back()->withErrors(['code' => 'That code is not right. Try the current code from your app, or a recovery code.']);
    }

    /** Step 1 of a passkey sign-in: the challenge (no email needed: the passkey on the device says who you are). */
    public function passkeyOptions(AssertionRequest $request)
    {
        abort_if($this->guard->isBlocked($request->ip()), 429, 'Too many failed attempts. Try again later.');

        return $request->toVerify();
    }

    public function passkeyLogin(AssertedRequest $request)
    {
        abort_if($this->guard->isBlocked($request->ip()), 429, 'Too many failed attempts. Try again later.');

        try {
            $user = $request->login(guard: 'admin');
        } catch (\Throwable) {
            $user = null;
        }
        if (! $user) {
            $this->guard->recordFailure($request->ip(), null, $request->userAgent(), 'passkey');
            ActivityLog::record('login_failed', null, null, 'Failed passkey sign-in');

            return response()->json(['message' => 'That passkey was not accepted.'], 422);
        }
        $this->afterLogin($request, $user, 'passkey');

        return response()->json(['redirect' => redirect()->intended(route('admin.dashboard'))->getTargetUrl()]);
    }

    public function logout(Request $request)
    {
        ActivityLog::record('logout', null, null, 'Logged out');
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function complete(Request $request, AdminUser $user, bool $remember, string $via)
    {
        Auth::guard('admin')->login($user, $remember);
        $request->session()->regenerate();
        $this->afterLogin($request, $user, $via);

        return redirect()->intended(route('admin.dashboard'));
    }

    private function afterLogin(Request $request, AdminUser $user, string $via): void
    {
        $user->forceFill(['last_login_at' => now()])->save();
        $this->guard->clearFailures($request->ip());
        ActivityLog::record('login', null, null, 'Logged in'.($via === 'password' ? '' : ' ('.str_replace('-', ' ', $via).')'));
    }

    private function pending(Request $request): ?array
    {
        $p = $request->session()->get('admin_2fa');
        if (! is_array($p) || ($p['expires'] ?? 0) < now()->timestamp) {
            $request->session()->forget('admin_2fa');

            return null;
        }

        return $p;
    }

    private function blocked()
    {
        return response()->view('admin.blocked', [], 429);
    }
}
