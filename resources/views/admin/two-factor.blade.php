@extends('admin.auth')
@section('title', 'Two-factor code')
@section('panel')
    <p class="font-eyebrow text-sm uppercase tracking-[3px] text-brand-red-dark">Two-step check</p>
    <h1 class="mt-2 text-[40px] leading-[1.1] text-brand-navy-dark">Enter your <span class="italic text-brand-red-dark">code</span></h1>
    <p class="mt-3 text-ink-soft">Open your authenticator app and type the 6-digit code for {{ $site['brand_name'] }}. Lost your phone? Use one of your recovery codes instead.</p>
    <form method="POST" action="{{ route('admin.two-factor.verify') }}" class="mt-8 space-y-5 rounded-2xl border border-brand-cream bg-white p-6 shadow-card sm:p-8">
        @csrf
        <div>
            <label for="code" class="field-label">Code or recovery code</label>
            <input id="code" type="text" name="code" required autofocus autocomplete="one-time-code" inputmode="text" maxlength="30" class="field-input text-center text-xl tracking-[4px]">
            @error('code')<p class="field-error mt-1" role="alert">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-primary w-full" type="submit">Verify and sign in</button>
    </form>
    <p class="mt-6 text-center text-sm text-ink-soft"><a href="{{ route('admin.login') }}" class="underline hover:text-brand-navy">&larr; Start again</a></p>
@endsection
