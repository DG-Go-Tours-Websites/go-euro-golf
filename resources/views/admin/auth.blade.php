<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin login') | {{ $site['brand_name'] }}</title>
    @vite(['resources/css/app.css'])
    @stack('head')
</head>
@php
    $loginPhoto = \App\Models\Media::byStem('geg-hero');
    $loginLogo = asset('images/site/logo-white.png').'?v='.@filemtime(public_path('images/site/logo-white.png'));
@endphp
{{-- Split screen: a photo panel with the brand on the left (from lg), the sign-in form on cream on the right. On phones the photo becomes a short banner above the form. --}}
<body class="min-h-screen bg-brand-sky/40 lg:grid lg:grid-cols-[1.1fr_1fr]">
    <aside class="relative isolate flex min-h-[220px] flex-col justify-between overflow-hidden bg-brand-navy-dark p-7 text-white lg:min-h-screen lg:p-14">
        @if($loginPhoto)<x-picture :path="$loginPhoto->path" alt="" priority sizes="(min-width: 1024px) 55vw, 100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-brand-navy-dark via-brand-navy-dark/60 to-brand-navy/50" aria-hidden="true"></div>
        <img src="{{ $loginLogo }}" alt="{{ $site['brand_name'] }}" width="836" height="205" class="h-12 w-auto self-start lg:h-14">
        <div class="mt-8 hidden lg:block">
            <p class="font-eyebrow text-sm uppercase tracking-[3px] text-brand-gold">Bespoke golf tours</p>
            <p class="mt-4 max-w-md font-display text-[44px] leading-[1.1]">Where every round becomes a <span class="italic text-brand-gold">story</span>.</p>
            <p class="mt-5 max-w-sm text-white/80">Manage packages, golf courses, enquiries and content for {{ $site['brand_name'] }}.</p>
        </div>
    </aside>

    <main class="grid place-items-center px-5 py-10 lg:p-14">
        <div class="w-full max-w-[420px]">
            @yield('panel')
        </div>
    </main>
    @stack('scripts')
</body>
</html>
