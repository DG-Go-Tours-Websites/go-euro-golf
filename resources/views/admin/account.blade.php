@extends('admin.layout')
@section('title', 'My security')
@section('heading', 'My security')
@push('scripts')@vite(['resources/js/passkeys.js'])@endpush

@section('content')
<div class="max-w-3xl space-y-6">
    @if($recoveryCodes)
        <section class="rounded-xl border-2 border-brand-gold bg-white p-5 shadow" role="alert">
            <h2 class="text-xl">Your recovery codes</h2>
            <p class="mt-1 text-sm text-ink-soft">Each code works once if you lose your phone. Save them somewhere safe (a password manager is ideal). <strong>They are shown only now.</strong></p>
            <ul class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm sm:grid-cols-5">@foreach($recoveryCodes as $code)<li class="rounded bg-gray-100 px-2 py-1">{{ $code }}</li>@endforeach</ul>
        </section>
    @endif

    <section class="rounded-xl bg-white p-5 shadow" id="password">
        <h2 class="text-xl">Password</h2>
        <p class="mt-1 text-sm text-ink-soft">{{ \App\Support\StrongPassword::HELP }}@if($user->password_changed_at) Last changed {{ $user->password_changed_at->diffForHumans() }}.@endif</p>
        <form method="POST" action="{{ route('admin.account.password') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
            @csrf @method('PUT')
            <x-admin.field name="current_password" label="Current password" type="password" required class="sm:col-span-2"/>
            <x-admin.field name="password" label="New password" type="password" required/>
            <x-admin.field name="password_confirmation" label="Confirm new password" type="password" required/>
            <div class="sm:col-span-2"><button class="btn btn-primary btn-sm">Change password</button></div>
        </form>
    </section>

    <section class="rounded-xl bg-white p-5 shadow" id="two-factor">
        <h2 class="text-xl">Two-factor authentication</h2>
        @if($user->hasTwoFactor())
            <p class="mt-2"><span class="inline-flex items-center gap-2 rounded-full bg-green-100 px-3 py-1 text-sm font-bold text-green-800"><span class="size-2 rounded-full bg-green-600"></span> ON since {{ $user->two_factor_confirmed_at->format('j M Y') }}</span></p>
            <p class="mt-3 text-sm text-ink-soft">After your password you also type a 6-digit code from your authenticator app. {{ count((array) $user->two_factor_recovery_codes) }} recovery codes left.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <form method="POST" action="{{ route('admin.account.two-factor.recovery') }}" class="space-y-2">
                    @csrf
                    <x-admin.field name="current_password" label="Password (to make new recovery codes)" type="password" required/>
                    <button class="btn btn-outline btn-sm">Make new recovery codes</button>
                </form>
                <form method="POST" action="{{ route('admin.account.two-factor.disable') }}" class="space-y-2" onsubmit="return confirm('Turn two-factor authentication off?')">
                    @csrf @method('DELETE')
                    <x-admin.field name="current_password" label="Password (to turn it off)" type="password" required/>
                    <button class="btn btn-outline btn-sm">Turn off</button>
                </form>
            </div>
        @elseif($setup)
            <p class="mt-2 text-sm text-ink-soft">1. Open an authenticator app (Google Authenticator, Microsoft Authenticator, 1Password, Authy...) and scan this code. 2. Type the 6-digit code it shows.</p>
            <div class="mt-4 flex flex-wrap items-start gap-6">
                <img src="{{ $setup['qr'] }}" alt="QR code to add this account to your authenticator app" width="180" height="180" class="size-[180px] rounded border bg-white p-2">
                <div class="min-w-[240px] flex-1">
                    <p class="text-sm">Cannot scan? Enter this key by hand:</p>
                    <p class="mt-1 break-all rounded bg-gray-100 px-3 py-2 font-mono text-sm">{{ implode(' ', str_split($setup['secret'], 4)) }}</p>
                    <form method="POST" action="{{ route('admin.account.two-factor.confirm') }}" class="mt-4 space-y-2">
                        @csrf
                        <label for="tf-code" class="field-label">6-digit code</label>
                        <input id="tf-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="12" required class="field-input max-w-[200px] text-center text-lg tracking-[4px]">
                        @error('code', 'twoFactor')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                        <div class="flex gap-2"><button class="btn btn-primary btn-sm">Turn on</button></div>
                    </form>
                    <form method="POST" action="{{ route('admin.account.two-factor.cancel') }}" class="mt-2">@csrf @method('DELETE')<button class="text-sm underline">Cancel</button></form>
                </div>
            </div>
        @else
            <p class="mt-2 text-sm text-ink-soft">Adds a second step to signing in: a 6-digit code from an app on your phone. Even if your password leaks, nobody can sign in without it.</p>
            <form method="POST" action="{{ route('admin.account.two-factor.start') }}" class="mt-4">@csrf<button class="btn btn-primary btn-sm">Set up two-factor authentication</button></form>
        @endif
    </section>

    <section class="rounded-xl bg-white p-5 shadow" id="passkeys">
        <h2 class="text-xl">Passkeys</h2>
        <p class="mt-1 text-sm text-ink-soft">Sign in with your fingerprint, face or device PIN instead of typing a password. A passkey is already a second factor, so it skips the code. Add one for each device you use.</p>
        @if($passkeys->isNotEmpty())
            <ul class="mt-4 divide-y rounded border">
                @foreach($passkeys as $key)
                    <li class="flex items-center justify-between gap-3 px-3 py-2 text-sm">
                        <span><strong>{{ $key->alias ?: 'Passkey' }}</strong> <span class="text-ink-soft">added {{ $key->created_at?->format('j M Y') }}</span></span>
                        <form method="POST" action="{{ route('admin.account.passkeys.destroy', $key->getKey()) }}" onsubmit="return confirm('Remove this passkey?')">@csrf @method('DELETE')<button class="underline">Remove</button></form>
                    </li>
                @endforeach
            </ul>
        @endif
        <div class="mt-4 flex flex-wrap items-end gap-3">
            <div><label for="pk-name" class="field-label">Name (optional)</label><input id="pk-name" data-passkey-name maxlength="60" placeholder="e.g. MacBook, iPhone" class="field-input"></div>
            <button type="button" class="btn btn-primary btn-sm" data-passkey-add data-options-url="{{ route('admin.account.passkeys.options') }}" data-save-url="{{ route('admin.account.passkeys.store') }}">Add a passkey</button>
        </div>
        <p class="mt-2 text-sm text-brand-red-dark" role="alert" data-passkey-note></p>
        <p class="mt-3 text-xs text-ink-soft">Passkeys belong to this website's address ({{ request()->getHost() }}). If the site moves to a new domain they must be added again.</p>
    </section>
</div>
@endsection
