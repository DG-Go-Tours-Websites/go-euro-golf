<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\BlockedIp;
use App\Models\LoginFailure;
use App\Models\Setting;
use App\Services\Security\LoginGuard;
use App\Services\Security\ThreatNetwork;
use App\Support\AdminLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;

/** Admin > Security (Administrators only): lockout rules, alert email, login address, 2FA policy, shared threat network, blocked IPs. */
class SecurityController extends AdminController
{
    public function __construct(private LoginGuard $guard, private ThreatNetwork $threats) {}

    public function edit(Request $request)
    {
        return view('admin.security', [
            'guard' => $this->guard, 'threats' => $this->threats,
            'blocks' => BlockedIp::orderByDesc('updated_at')->limit(100)->get(),
            'failures' => LoginFailure::orderByDesc('id')->limit(25)->get(),
            'loginUrl' => route('admin.login'), 'yourIp' => $request->ip(),
            'hasKey' => $this->threats->key() !== '',
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'security_max_attempts' => ['required', 'integer', 'between:2,50'],
            'security_window_minutes' => ['required', 'integer', 'between:1,1440'],
            'security_block_minutes' => ['required', 'integer', 'between:1,10080'],
            'security_alert_email' => ['nullable', 'string', 'max:300', function ($a, $v, $fail) {
                foreach (preg_split('/[\s,;]+/', (string) $v, -1, PREG_SPLIT_NO_EMPTY) as $address) {
                    if (! filter_var($address, FILTER_VALIDATE_EMAIL)) {
                        $fail('"'.$address.'" is not a valid email address.');
                    }
                }
            }],
            'security_allow_ips' => ['nullable', 'string', 'max:500', function ($a, $v, $fail) {
                foreach (preg_split('/[\s,;]+/', (string) $v, -1, PREG_SPLIT_NO_EMPTY) as $ip) {
                    if (! filter_var($ip, FILTER_VALIDATE_IP)) {
                        $fail('"'.$ip.'" is not a valid IP address.');
                    }
                }
            }],
            'admin_login_slug' => ['nullable', 'string', 'max:60', function ($a, $v, $fail) {
                $v = trim((string) $v, '/');
                if ($v !== '' && $v !== AdminLogin::custom() && ($problem = AdminLogin::problem($v))) {
                    $fail($problem);
                }
            }],
            'threat_threshold' => ['required', 'integer', 'between:10,100'],
            'threat_api_key' => ['nullable', 'string', 'max:300'],
        ]);

        $key = trim((string) ($data['threat_api_key'] ?? ''));
        $threatOn = $request->boolean('threat_enabled');
        if ($threatOn && $key === '' && ! $this->threats->key()) {
            return back()->withInput()->withErrors(['threat_api_key' => 'Paste your AbuseIPDB API key to turn the threat network on.']);
        }

        $oldSlug = AdminLogin::custom();
        $slug = trim((string) ($data['admin_login_slug'] ?? ''), '/');

        foreach (['security_max_attempts', 'security_window_minutes', 'security_block_minutes', 'threat_threshold'] as $k) {
            Setting::put($k, (string) $data[$k]);
        }
        Setting::put('security_alert_email', trim((string) ($data['security_alert_email'] ?? '')) ?: null);
        Setting::put('security_allow_ips', trim((string) ($data['security_allow_ips'] ?? '')) ?: null);
        Setting::put('admin_login_slug', $slug ?: null);
        Setting::put('security_require_2fa', $request->boolean('security_require_2fa') ? '1' : '0');
        Setting::put('threat_enabled', $threatOn ? '1' : '0');
        Setting::put('threat_report', $request->boolean('threat_report') ? '1' : '0');
        if ($key !== '') {
            Setting::put('threat_api_key_enc', Crypt::encryptString($key));
        }

        if ($oldSlug !== ($slug ?: null)) {
            Artisan::call('route:clear'); // the login address is part of the route table (a cached table would still have the old one)
            ActivityLog::record('other', null, null, 'Changed the admin login address');
        }

        return redirect()->route('admin.security.edit')->with('status', $oldSlug !== ($slug ?: null)
            ? 'Saved. The admin login is now at '.url(AdminLogin::path()).' . Bookmark it: nothing on the site links to it.'
            : 'Security settings saved.');
    }

    public function threatTest(Request $request)
    {
        $key = trim((string) $request->input('threat_api_key')) ?: $this->threats->key();
        if ($key === '') {
            return back()->withErrors(['threat_api_key' => 'Paste your AbuseIPDB API key first.']);
        }
        [$ok, $message] = $this->threats->test($key);

        return back()->withInput()->with($ok ? 'status' : 'threat_error', $message);
    }

    public function block(Request $request)
    {
        $data = $request->validate(['ip' => ['required', 'ip'], 'reason' => ['nullable', 'string', 'max:200']]);
        abort_if($data['ip'] === $request->ip(), 422, 'That is your own address: blocking it would lock you out.');
        $this->guard->block($data['ip'], ($data['reason'] ?? null) ?: 'Blocked by an administrator', null, 0, notify: false, permanent: true);

        return back()->with('status', $data['ip'].' is blocked.');
    }

    public function unblock(string $ip)
    {
        abort_unless(filter_var($ip, FILTER_VALIDATE_IP), 404);
        $this->guard->unblock($ip);
        ActivityLog::record('other', null, null, 'Unblocked IP '.$ip);

        return back()->with('status', $ip.' is unblocked.');
    }
}
