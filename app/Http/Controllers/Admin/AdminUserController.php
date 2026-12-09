<?php

namespace App\Http\Controllers\Admin;

use App\Models\AdminUser;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Support\StrongPassword;

class AdminUserController extends AdminController
{
    public function index()
    {
        return view('admin.users.index', ['users' => AdminUser::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new AdminUser()]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:admin_users,email'],
            'password' => array_merge(StrongPassword::rules($request->input('email')), ['confirmed']),
            'role' => ['required', Rule::in(array_keys(AdminUser::ROLES))],
        ]);
        AdminUser::create($d);

        return redirect()->route('admin.users.index')->with('status', 'Admin user added.');
    }

    public function edit(AdminUser $user)
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(Request $request, AdminUser $user)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:admin_users,email,'.$user->id],
            'password' => array_merge(StrongPassword::rules($request->input('email'), false), ['confirmed']),
            'role' => ['required', Rule::in(array_keys(AdminUser::ROLES))],
        ]);
        if ($d['role'] !== AdminUser::ROLE_ADMIN && $user->role === AdminUser::ROLE_ADMIN && AdminUser::where('role', AdminUser::ROLE_ADMIN)->count() <= 1) {
            return back()->withErrors(['role' => 'There must be at least one Administrator.'])->withInput();
        }
        $user->fill(['name' => $d['name'], 'email' => $d['email'], 'role' => $d['role']]);
        if (filled($d['password'] ?? null)) {
            $user->password = $d['password'];
            $user->password_changed_at = now();
        }
        $user->save();

        return redirect()->route('admin.users.index')->with('status', 'Admin user saved.');
    }

    /** An administrator switches off another person's 2FA (they lost their phone and recovery codes); passkeys stay. */
    public function resetTwoFactor(AdminUser $user)
    {
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        \App\Models\ActivityLog::record('other', null, null, 'Reset two-factor authentication for '.$user->email);

        return back()->with('status', 'Two-factor authentication is off for '.$user->name.'. They can set it up again under My security.');
    }

    public function destroy(Request $request, AdminUser $user)
    {
        if ($user->is($request->user('admin'))) {
            return back()->withErrors(['delete' => 'You cannot delete your own account.']);
        }
        if (AdminUser::count() <= 1) {
            return back()->withErrors(['delete' => 'You cannot delete the last admin user.']);
        }
        $user->delete();

        return redirect()->route('admin.users.index')->with('status', 'Admin user removed.');
    }
}
