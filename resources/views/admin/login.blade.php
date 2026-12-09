@extends('admin.auth')
@section('title', 'Admin login')
@push('head')@vite(['resources/js/passkeys.js'])@endpush
@section('panel')
    <p class="font-eyebrow text-sm uppercase tracking-[3px] text-brand-red-dark">Admin</p>
    <h1 class="mt-2 text-[40px] leading-[1.1] text-brand-navy-dark">Welcome <span class="italic text-brand-red-dark">back</span></h1>
    <p class="mt-3 text-ink-soft">Sign in to manage the website.</p>
    <form method="POST" action="{{ route('admin.login.submit') }}" class="mt-8 space-y-5 rounded-2xl border border-brand-cream bg-white p-6 shadow-card sm:p-8">
        @csrf
        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username webauthn" class="field-input">
        </div>
        <div>
            <label for="password" class="field-label">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" class="field-input">
        </div>
        @error('email')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        @if(session('status'))<p class="font-bold text-green-800">{{ session('status') }}</p>@endif
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="accent-brand-red"> Keep me signed in</label>
        <button class="btn btn-primary w-full" type="submit">Sign in</button>
    </form>
    <div class="mt-4 hidden" data-passkey-box data-options-url="{{ route('admin.passkey.options') }}" data-login-url="{{ route('admin.passkey.login') }}">
        <div class="flex items-center gap-3 text-xs uppercase tracking-[2px] text-ink-soft"><span class="h-px flex-1 bg-brand-cream"></span>or<span class="h-px flex-1 bg-brand-cream"></span></div>
        <button type="button" class="btn btn-outline mt-4 w-full" data-passkey-login>Sign in with a passkey</button>
        <p class="mt-2 hidden text-center text-sm text-brand-red-dark" role="alert" data-passkey-error></p>
    </div>
    <p class="mt-6 text-center text-sm text-ink-soft"><a href="{{ url('/') }}" class="underline hover:text-brand-navy">&larr; Back to the website</a></p>
@endsection
