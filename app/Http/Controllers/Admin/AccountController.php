<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Services\Security\TwoFactor;
use App\Support\StrongPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laragear\WebAuthn\Http\Requests\AttestationRequest;
use Laragear\WebAuthn\Http\Requests\AttestedRequest;

/** "My security": the signed-in person's own password, authenticator-app 2FA (with recovery codes) and passkeys. Editors can use it too. */
class AccountController extends AdminController
{
    public function __construct(private TwoFactor $twoFactor) {}

    public function edit(Request $request)
    {
        $user = $request->user('admin');
        $setup = null;
        if ($secret = $request->session()->get('two_factor_setup')) {
            $uri = $this->twoFactor->uri($user, $secret);
            $setup = ['secret' => $secret, 'qr' => $this->twoFactor->qr($uri)];
        }

        return view('admin.account', [
            'user' => $user, 'setup' => $setup,
            'passkeys' => $user->webAuthnCredentials()->whereEnabled()->orderBy('created_at')->get(),
            'recoveryCodes' => $request->session()->get('recovery_codes'),
        ]);
    }

    public function password(Request $request)
    {
        $user = $request->user('admin');
        $data = $request->validate([
            'current_password' => ['required', 'current_password:admin'],
            'password' => array_merge(StrongPassword::rules($user->email), ['confirmed', 'different:current_password']),
        ]);
        $user->forceFill(['password' => $data['password'], 'password_changed_at' => now()])->save();
        ActivityLog::record('other', null, null, 'Changed their own password');

        return back()->with('status', 'Password changed.');
    }

    public function twoFactorStart(Request $request)
    {
        abort_if($request->user('admin')->hasTwoFactor(), 404);
        $request->session()->put('two_factor_setup', $this->twoFactor->newSecret());

        return redirect()->route('admin.account.edit', ['#two-factor']);
    }

    public function twoFactorConfirm(Request $request)
    {
        $user = $request->user('admin');
        $secret = $request->session()->get('two_factor_setup');
        abort_unless($secret, 404);
        $data = $request->validate(['code' => ['required', 'string', 'max:12']]);
        if (! $this->twoFactor->verify($secret, $data['code'], $user->id)) {
            return back()->withErrors(['code' => 'That code is not right. Check the time on your phone and try the current code.'], 'twoFactor');
        }
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $request->session()->forget('two_factor_setup');
        $codes = $this->twoFactor->generateRecoveryCodes($user);
        ActivityLog::record('other', null, null, 'Turned on two-factor authentication');

        return redirect()->route('admin.account.edit', ['#two-factor'])->with('recovery_codes', $codes)->with('status', 'Two-factor authentication is on. Save your recovery codes now.');
    }

    public function twoFactorCancel(Request $request)
    {
        $request->session()->forget('two_factor_setup');

        return redirect()->route('admin.account.edit');
    }

    public function recoveryCodes(Request $request)
    {
        $user = $request->user('admin');
        abort_unless($user->hasTwoFactor(), 404);
        $request->validate(['current_password' => ['required', 'current_password:admin']]);
        $codes = $this->twoFactor->generateRecoveryCodes($user);

        return redirect()->route('admin.account.edit', ['#two-factor'])->with('recovery_codes', $codes)->with('status', 'New recovery codes created. The old ones no longer work.');
    }

    public function twoFactorDisable(Request $request)
    {
        $user = $request->user('admin');
        $request->validate(['current_password' => ['required', 'current_password:admin']]);
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        ActivityLog::record('other', null, null, 'Turned off two-factor authentication');

        return redirect()->route('admin.account.edit')->with('status', 'Two-factor authentication is off.');
    }

    /** Passkeys: the browser asks for options, makes the key on the device, and sends it back to be stored. */
    public function passkeyOptions(AttestationRequest $request)
    {
        return $request->userless()->toCreate();
    }

    public function passkeyStore(AttestedRequest $request)
    {
        $alias = trim((string) $request->input('alias')) ?: 'Passkey '.now()->format('j M Y');
        $request->save(['alias' => mb_substr($alias, 0, 60)]);
        ActivityLog::record('other', null, null, 'Added a passkey ('.mb_substr($alias, 0, 60).')');

        return response()->noContent(201);
    }

    public function passkeyDestroy(Request $request, string $id)
    {
        $request->user('admin')->webAuthnCredentials()->whereKey($id)->firstOrFail()->delete();
        ActivityLog::record('other', null, null, 'Removed a passkey');

        return redirect()->route('admin.account.edit', ['#passkeys'])->with('status', 'Passkey removed.');
    }
}
