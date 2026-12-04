{{-- Footer copied from goeurogolf.com (2026-12-03): navy, logo + "Crafting exceptional golf experiences ...", Get In Touch
     (Facebook), Destinations, Quick Links, Contact (address, phone, email); then the fixed bottom bar
     "Find the Best Value Golf Trip | phone | ENQUIRE NOW". --}}
@php
    $tel = preg_replace('/[^+\d]/', '', $site['phone'] ?? '');
    $logo = \App\Models\Media::forPath($site['logo'] ?? null);
    $logoSrc = $logo ? $logo->url(min(480, max($logo->widths))) : asset('images/site/logo-white.png').'?v='.@filemtime(public_path('images/site/logo-white.png'));
@endphp
<footer data-site-footer class="site-footer bg-brand-navy pb-16 text-white">
    <div class="container-x grid grid-cols-2 gap-x-6 gap-y-10 py-14 lg:grid-cols-[1.3fr_1fr_1fr_1.3fr] lg:py-16">
        <div class="col-span-2 lg:col-span-1">
            <img src="{{ $logoSrc }}" alt="{{ $site['brand_name'] }}" width="836" height="205" class="h-12 w-auto" loading="lazy">
            <p class="mt-4 max-w-xs text-sm text-white/85">Crafting exceptional golf experiences across Europe for discerning travelers since 1999.</p>
            @if(! empty($site['facebook_url']))
                <p class="mt-6 font-medium">Get In Touch</p>
                <a class="mt-3 grid size-10 place-items-center rounded-full bg-brand-orange text-brand-navy hover:bg-brand-gold" href="{{ $site['facebook_url'] }}" target="_blank" rel="noopener" aria-label="Facebook"><x-icon name="facebook" class="size-5"/></a>
            @endif
        </div>
        <nav aria-label="Destinations">
            <p class="font-medium">Destinations</p>
            <ul class="mt-4 space-y-1.5 text-sm text-white/90">
                @foreach(\App\Models\Destination::active()->get(['name', 'slug']) as $d)
                    <li><a class="hover:text-brand-gold" href="{{ route('destinations.show', $d->slug) }}">{{ $d->name }}</a></li>
                @endforeach
            </ul>
        </nav>
        <nav aria-label="Quick links">
            <p class="font-medium">Quick Links</p>
            <ul class="mt-4 space-y-1.5 text-sm text-white/90">
                <li><a class="hover:text-brand-gold" href="{{ route('about') }}">About Us</a></li>
                <li><a class="hover:text-brand-gold" href="{{ route('blog.index') }}">Blog</a></li>
                <li><a class="hover:text-brand-gold" href="{{ route('contact') }}">Contact Us</a></li>
                <li><a class="hover:text-brand-gold" href="{{ route('terms') }}">Terms &amp; Conditions</a></li>
                <li><a class="hover:text-brand-gold" href="{{ route('privacy') }}">Privacy Policy</a></li>
                <li><a class="hover:text-brand-gold" href="{{ route('credits') }}">Photo Credits</a></li>
            </ul>
        </nav>
        <div class="col-span-2 lg:col-span-1">
            <p class="font-medium">Contact</p>
            <ul class="mt-4 space-y-3 text-sm text-white/90">
                @if(! empty($site['address']))<li class="flex gap-3"><x-icon name="pin" class="mt-0.5 size-4 shrink-0 text-brand-gold"/><span>{{ $site['address'] }}</span></li>@endif
                @if($tel)<li class="flex gap-3"><x-icon name="phone" class="mt-0.5 size-4 shrink-0 text-brand-gold"/><a class="hover:text-brand-gold" href="tel:{{ $tel }}">{{ $site['phone_display'] ?: $site['phone'] }}</a></li>@endif
                @if(! empty($site['email']))<li class="flex gap-3"><x-icon name="mail" class="mt-0.5 size-4 shrink-0 text-brand-gold"/><a class="break-all hover:text-brand-gold" href="mailto:{{ $site['email'] }}">{{ $site['email'] }}</a></li>@endif
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10">
        <p class="container-x py-4 text-center text-xs text-white/70">&copy; {{ date('Y') }} {{ $site['brand_name'] }}. All rights reserved.</p>
    </div>
</footer>
{{-- Fixed bottom bar, as on goeurogolf.com: slides in once the visitor has scrolled past the first screen --}}
<div class="fixed inset-x-0 bottom-0 z-30 border-t border-white/10 bg-brand-navy-dark text-white transition-transform duration-300"
     x-data="{ on: false }" x-init="on = window.scrollY > 500" @scroll.window.passive="on = window.scrollY > 500" style="transform: translateY(100%)" :style="on ? 'transform:none' : 'transform:translateY(100%)'">
    <div class="container-x flex items-center justify-between gap-3 py-2.5">
        <p class="hidden font-sans text-base font-medium sm:block">Find the Best Value <span class="font-display text-brand-gold">Golf Trip</span></p>
        @if($tel)<a href="tel:{{ $tel }}" class="inline-flex items-center gap-2 text-sm sm:text-lg"><x-icon name="phone" class="size-4 text-brand-gold"/>{{ $site['phone_display'] ?: $site['phone'] }}</a>@endif
        <button type="button" class="btn btn-primary btn-on-dark btn-sm" @click="$store.modal.show()">Enquire Now <x-icon name="arrow-right" class="size-3.5"/></button>
    </div>
</div>
