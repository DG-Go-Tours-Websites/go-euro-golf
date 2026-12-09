@extends('admin.layout')
@section('title', 'Security')
@section('heading', 'Security')

@section('content')
<div class="max-w-4xl space-y-6">
    @error('threat_api_key')<div class="rounded-lg border border-brand-red bg-red-50 p-3 font-bold text-brand-red-dark" role="alert">{{ $message }}</div>@enderror
    @if(session('threat_error'))<div class="rounded-lg border border-brand-red bg-red-50 p-3 font-bold text-brand-red-dark" role="alert">{{ session('threat_error') }}</div>@endif

    <form method="POST" action="{{ route('admin.security.update') }}" class="space-y-6">
        @csrf @method('PUT')

        <section class="grid gap-4 rounded-xl bg-white p-5 shadow sm:grid-cols-3">
            <div class="sm:col-span-3">
                <h2 class="text-xl">Brute-force protection</h2>
                <p class="mt-1 text-sm text-ink-soft">When one IP address fails to sign in too often, it is locked out and the alert address below gets an email with that IP. Wrong passwords, wrong 2FA codes and failed passkeys all count.</p>
            </div>
            <x-admin.field name="security_max_attempts" label="Failed attempts allowed" type="number" :value="$guard->maxAttempts()" required/>
            <x-admin.field name="security_window_minutes" label="...within (minutes)" type="number" :value="$guard->windowMinutes()" required/>
            <x-admin.field name="security_block_minutes" label="Then block for (minutes)" type="number" :value="$guard->blockMinutes()" required/>
            <x-admin.field name="security_alert_email" label="Send the alert to" :value="\App\Models\Setting::get('security_alert_email')" maxlength="300" class="sm:col-span-3"
                help="One or more email addresses, separated by commas. Empty = the enquiry notification address, then the site email."/>
            <x-admin.field name="security_allow_ips" label="Never block these IP addresses (optional)" :value="\App\Models\Setting::get('security_allow_ips')" maxlength="500" class="sm:col-span-3"
                help="For example your office. Your current address is {{ $yourIp }}."/>
        </section>

        <section class="grid gap-4 rounded-xl bg-white p-5 shadow">
            <div>
                <h2 class="text-xl">Login address</h2>
                <p class="mt-1 text-sm text-ink-soft">Today the admin sign-in is at <strong class="break-all">{{ $loginUrl }}</strong>. Move it to a secret address and <code>/admin/login</code> (and every other /admin page) answers "not found" to anyone who is not signed in, so bots cannot even find the form. Nothing on the site links to the new address: bookmark it.</p>
            </div>
            <div>
                <label for="f-admin_login_slug" class="field-label">Secret address</label>
                <div class="flex max-w-xl items-center gap-2"><span class="text-sm text-ink-soft">{{ url('/') }}/</span>
                    <input id="f-admin_login_slug" name="admin_login_slug" value="{{ old('admin_login_slug', \App\Support\AdminLogin::custom()) }}" maxlength="60" class="field-input" placeholder="leave empty for /admin/login" autocomplete="off"></div>
                <p class="mt-1 text-xs text-ink-soft">5 to 60 lowercase letters, numbers or hyphens, e.g. <code>team-door-7</code>. If you forget it: an administrator with server access can clear the setting <code>admin_login_slug</code>.</p>
                @error('admin_login_slug')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </section>

        <section class="grid gap-4 rounded-xl bg-white p-5 shadow">
            <div>
                <h2 class="text-xl">Two-step sign-in</h2>
                <p class="mt-1 text-sm text-ink-soft">Everyone sets up their own authenticator app and passkeys under <a class="underline" href="{{ route('admin.account.edit') }}">My security</a>.</p>
            </div>
            <x-admin.field name="security_require_2fa" label="Require every admin user to use 2FA or a passkey" type="checkbox" :value="\App\Models\Setting::get('security_require_2fa') === '1'"
                help="People without one are sent to My security after signing in until they set it up. Set yours up first."/>
        </section>

        <section class="grid gap-4 rounded-xl bg-white p-5 shadow sm:grid-cols-2">
            <div class="sm:col-span-2">
                <h2 class="text-xl">Shared threat network (AbuseIPDB)</h2>
                <p class="mt-1 text-sm text-ink-soft">Uses the community blocklist at <strong>abuseipdb.com</strong> (free key, 1,000 checks a day). When on, the IP address of anyone trying to sign in is looked up there (the result is remembered for an hour) and refused if its abuse score is at or above the limit. This sends visitors' IP addresses to AbuseIPDB. If the service is down, sign-in works as normal.</p>
            </div>
            <x-admin.field name="threat_enabled" label="Check IPs against the threat network" type="checkbox" :value="$threats->enabled()" class="sm:col-span-2"/>
            <div>
                <label for="f-threat_api_key" class="field-label">API key</label>
                <input id="f-threat_api_key" type="password" name="threat_api_key" class="field-input" autocomplete="off" placeholder="{{ $hasKey ? '(saved: paste a new key to replace it)' : 'Paste your AbuseIPDB key' }}">
            </div>
            <x-admin.field name="threat_threshold" label="Refuse at abuse score (10-100)" type="number" :value="$threats->threshold()" help="75 is a sensible default: 100 means certainly abusive."/>
            <x-admin.field name="threat_report" label="Report attackers back to the network" type="checkbox" :value="\App\Models\Setting::get('threat_report') === '1'" class="sm:col-span-2"
                help="When an IP is locked out here, it is reported to AbuseIPDB (as brute-force), which warns other sites too."/>
            <div class="sm:col-span-2"><button class="btn btn-outline btn-sm" formaction="{{ route('admin.security.threat-test') }}">Test the key</button></div>
        </section>

        <div><button class="btn btn-primary">Save security settings</button></div>
    </form>

    <section class="rounded-xl bg-white p-5 shadow" id="blocked">
        <h2 class="text-xl">Blocked IP addresses</h2>
        @if($blocks->isEmpty())
            <p class="mt-2 text-sm text-ink-soft">None right now.</p>
        @else
            <div class="mt-3 overflow-x-auto"><table class="w-full text-left text-sm">
                <thead><tr class="border-b text-xs uppercase text-ink-soft"><th class="py-2 pr-3">IP</th><th class="pr-3">Reason</th><th class="pr-3">Fails</th><th class="pr-3">Until</th><th></th></tr></thead>
                <tbody>@foreach($blocks as $b)
                    <tr class="border-b {{ $b->isActive() ? '' : 'text-ink-soft' }}">
                        <td class="py-2 pr-3 font-mono">{{ $b->ip }}</td><td class="pr-3">{{ $b->reason }}@if($b->threat_score !== null) <span class="text-xs">(threat score {{ $b->threat_score }})</span>@endif</td><td class="pr-3">{{ $b->failures }}</td>
                        <td class="pr-3">{{ $b->permanent ? 'Until removed' : ($b->isActive() ? $b->blocked_until->format('j M, H:i') : 'Expired') }}</td>
                        <td><form method="POST" action="{{ route('admin.security.unblock', $b->ip) }}">@csrf @method('DELETE')<button class="underline">Unblock</button></form></td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
        <form method="POST" action="{{ route('admin.security.block') }}" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <div><label for="b-ip" class="field-label">Block an IP address</label><input id="b-ip" name="ip" required class="field-input" placeholder="203.0.113.7"></div>
            <div><label for="b-reason" class="field-label">Note (optional)</label><input id="b-reason" name="reason" maxlength="200" class="field-input"></div>
            <button class="btn btn-outline btn-sm">Block</button>
            @error('ip')<p class="field-error w-full">{{ $message }}</p>@enderror
        </form>
    </section>

    <section class="rounded-xl bg-white p-5 shadow">
        <h2 class="text-xl">Recent failed sign-ins</h2>
        @if($failures->isEmpty())
            <p class="mt-2 text-sm text-ink-soft">None recorded.</p>
        @else
            <div class="mt-3 overflow-x-auto"><table class="w-full text-left text-sm">
                <thead><tr class="border-b text-xs uppercase text-ink-soft"><th class="py-2 pr-3">When</th><th class="pr-3">IP</th><th class="pr-3">Email tried</th><th>Type</th></tr></thead>
                <tbody>@foreach($failures as $f)
                    <tr class="border-b"><td class="py-2 pr-3">{{ $f->created_at?->format('j M, H:i') }}</td><td class="pr-3 font-mono">{{ $f->ip }}</td><td class="pr-3">{{ $f->email ?: 'n/a' }}</td><td>{{ str_replace('_', ' ', $f->kind) }}</td></tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </section>
</div>
@endsection
