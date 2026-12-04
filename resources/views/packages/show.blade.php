@extends('layouts.app')
{{-- Package page, a copy of goeurogolf.com/packages/{slug}/ (2026-12-03): photo hero with title, subtitle and the survey,
     summary (photo, rating, duration, country, Golf Courses:), tabs Itinerary / What's Included / Accommodation /
     Transport / Map, Get Quote Now, then "Planning Your Next Golf Escape?". The platform's package quote form sits in a
     sticky sidebar next to the tabs (desktop) and under them (phones). --}}
@section('flush_footer', '1')
@php
    $p = $package;
    $cover = $p->coverPath();
    $courses = $p->course_names ?? [];
    $tabs = array_filter([
        'itinerary' => $p->itinerary ? 'Itinerary' : null,
        'included' => ($p->inclusions || $p->exclusions) ? 'What’s Included' : null,
        'accommodation' => filled(strip_tags((string) $p->accommodation)) ? 'Accommodation' : null,
        'transport' => filled(strip_tags((string) $p->transport)) ? 'Transport' : null,
        'map' => $p->map_image ? 'Map' : null,
    ]);
@endphp

@section('content')
@if($m = \App\Models\Media::forPath($cover))
    @push('head')<link rel="preload" as="image" href="{{ $m->url(1280) }}" imagesrcset="{{ $m->srcset() }}" imagesizes="100vw" fetchpriority="high">@endpush
@endif
<section class="relative isolate overflow-hidden bg-brand-navy text-white" aria-labelledby="hero-title">
    @if($cover)<x-picture :path="$cover" alt="" priority hires sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand-navy-dark/85 via-brand-navy-dark/55 to-brand-navy-dark/40" aria-hidden="true"></div>
    <div class="container-x [--cx:1420px] grid items-center gap-8 pb-10 pt-24 sm:pt-32 lg:min-h-[36rem] lg:grid-cols-2 xl:grid-cols-[690px_1fr] lg:gap-14 lg:pt-36">
        <div class="mobile-center">
            @if($p->rating)<p class="inline-flex items-center gap-2 text-xs text-white/90">{{ number_format((float) $p->rating, 1) }} <x-stars :rating="(float) $p->rating" class="text-brand-gold"/> Excellent Reviews On Google</p>@endif
            <h1 id="hero-title" class="geg-hero-title geg-hero-title-42 mt-3 text-4xl text-white sm:text-5xl">{{ $p->title }}</h1>
            @if($p->subtitle)<p class="geg-hero-intro geg-hero-intro-19 mt-3 text-base text-white/90">{{ $p->subtitle }}</p>@endif
            @if($p->is_sample)<p class="mt-3 inline-block bg-brand-gold px-2 py-0.5 text-xs font-medium uppercase text-brand-navy">Sample itinerary</p>@endif
        </div>
        <div class="text-left"><x-hero-survey/></div>
    </div>
    @include('partials.geg.ticker', ['items' => ['Save Up To 27%', 'Premium Service', 'Explore More Options', 'Zero Risk, All Reward'], 'label' => 'Why book with us', 'style' => 'perks'])
</section>

{{-- Summary --}}
<section class="bg-white py-14 sm:py-20" aria-labelledby="summary-title">
    <div class="container-x grid items-center gap-10 lg:grid-cols-2">
        <div class="relative aspect-[4/3] overflow-hidden bg-brand-mist">
            @if($cover)<x-picture :path="$cover" alt="{{ $p->images->first()?->alt ?: $p->title }}" sizes="(min-width: 1024px) 45vw, 92vw" class="absolute inset-0 h-full w-full object-cover"/>@endif
        </div>
        <div class="mobile-center">
            <h2 id="summary-title" class="text-3xl">{{ $p->title }}</h2>
            @if($p->rating)<p class="mt-2 inline-flex items-center gap-2 text-sm text-ink-soft">{{ number_format((float) $p->rating, 1) }} <x-stars :rating="(float) $p->rating" class="text-brand-gold-dark"/> Excellent Reviews On Google</p>@endif
            <ul class="mt-4 space-y-2 text-sm text-ink">
                @if($p->duration)<li class="flex items-center gap-2"><x-icon name="calendar" class="size-4 text-brand-gold-dark"/> Tour Duration: {{ $p->duration }}</li>@endif
                @if($p->destination)<li class="flex items-center gap-2"><x-icon name="pin" class="size-4 text-brand-gold-dark"/> {{ $p->tourType ? $p->tourType->name.' | ' : '' }}{{ $p->destination->name }}</li>@endif
            </ul>
            @if($courses)
                <p class="mt-5 text-[0.7rem] font-semibold uppercase tracking-[0.16em] lg:text-[15px]">Golf Courses:</p>
                <ul class="mt-2 grid gap-x-8 text-left text-sm sm:grid-cols-2">
                    @foreach($courses as $c)<li class="flex items-center gap-3 border-b border-gray-200 py-2.5"><span class="text-brand-gold-dark" aria-hidden="true">+</span>{{ $c }}</li>@endforeach
                </ul>
            @endif
            <div class="mt-6">
                @if($p->hasSale())<p class="text-sm font-medium text-ink-soft lg:text-lg">From <span class="line-through">{{ $p->currencySign() }}{{ number_format((float) $p->price_was) }}</span></p>@endif
                <p class="text-3xl font-medium text-brand-blue">{{ $p->priceLabel() }}</p>
            </div>
        </div>
    </div>
    @if(filled(strip_tags((string) $p->description)))
        <div class="container-x mt-12"><div class="geg-prose mx-auto max-w-3xl">{!! $p->description !!}</div></div>
    @endif
</section>

{{-- Tabs + sticky quote form --}}
<section class="home-sec bg-brand-sky-light py-16" aria-label="Trip details">
    <div class="container-x grid gap-8 lg:grid-cols-[1fr_22rem] lg:items-start">
        @if($tabs)
            <div class="bg-white shadow-[0_10px_40px_-24px_rgb(31_37_53/.5)]" x-data="{ tab: @js(array_key_first($tabs)) }">
                <div class="flex overflow-x-auto border-b border-gray-200 [scrollbar-width:none]" role="tablist" aria-label="Trip details">
                    @foreach($tabs as $key => $label)
                        <button type="button" role="tab" id="ptab-{{ $key }}" aria-controls="ppanel-{{ $key }}" :aria-selected="tab === '{{ $key }}'" :tabindex="tab === '{{ $key }}' ? 0 : -1"
                                class="shrink-0 px-5 py-4 text-[0.7rem] font-medium uppercase tracking-[0.16em] transition sm:px-6"
                                :class="tab === '{{ $key }}' ? 'bg-brand-navy text-white' : 'text-ink hover:bg-brand-mist'" @click="tab = '{{ $key }}'">{{ $label }}</button>
                    @endforeach
                </div>
                @isset($tabs['itinerary'])
                    <div id="ppanel-itinerary" role="tabpanel" aria-labelledby="ptab-itinerary" x-show="tab === 'itinerary'" class="divide-y divide-gray-200 px-6 sm:px-8">
                        <h2 class="sr-only">Itinerary</h2>
                        @foreach($p->itinerary as $day)
                            @php $img = $day['images'][0] ?? null; @endphp
                            <article class="grid gap-6 py-8 md:grid-cols-[1fr_1fr] md:items-center">
                                <div>
                                    <h3 class="flex items-center gap-3 font-sans text-[0.78rem] font-semibold uppercase tracking-[0.14em] text-ink">{{ $day['title'] ?? 'Day '.$loop->iteration }}<span class="h-px w-10 bg-brand-gold"></span></h3>
                                    <div class="geg-prose mt-3 text-[0.92rem]">{!! str_contains((string) ($day['body'] ?? ''), '<') ? \App\Support\Html::clean($day['body']) : nl2br(e($day['body'] ?? '')) !!}</div>
                                </div>
                                @if($img)<div class="relative aspect-[16/10] overflow-hidden bg-brand-mist"><x-picture :path="$img" alt="{{ $p->title }}, {{ $day['title'] ?? '' }}" sizes="(min-width: 1024px) 24rem, 90vw" class="absolute inset-0 h-full w-full object-cover"/></div>@endif
                            </article>
                        @endforeach
                    </div>
                @endisset
                @isset($tabs['included'])
                    <div id="ppanel-included" role="tabpanel" aria-labelledby="ptab-included" x-show="tab === 'included'" x-cloak class="p-6 sm:p-8">
                        <h2 class="sr-only">What’s included</h2>
                        <ul class="space-y-3 text-[0.92rem] text-ink">
                            @foreach($p->inclusions ?? [] as $i)<li class="flex gap-3"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-gold-dark"/>{{ $i }}</li>@endforeach
                        </ul>
                        @if($p->exclusions)
                            <h3 class="mt-6 font-sans text-sm font-semibold uppercase tracking-[0.12em]">Not included</h3>
                            <ul class="mt-3 space-y-2 text-[0.92rem] text-ink-soft">@foreach($p->exclusions as $x)<li>&ndash; {{ $x }}</li>@endforeach</ul>
                        @endif
                    </div>
                @endisset
                @foreach(['accommodation' => 'Accommodation', 'transport' => 'Transport'] as $key => $label)
                    @isset($tabs[$key])
                        <div id="ppanel-{{ $key }}" role="tabpanel" aria-labelledby="ptab-{{ $key }}" x-show="tab === '{{ $key }}'" x-cloak class="geg-prose p-6 sm:p-8"><h2 class="sr-only">{{ $label }}</h2>{!! $p->{$key} !!}</div>
                    @endisset
                @endforeach
                @isset($tabs['map'])
                    <div id="ppanel-map" role="tabpanel" aria-labelledby="ptab-map" x-show="tab === 'map'" x-cloak class="p-6 sm:p-8">
                        <h2 class="sr-only">Map</h2>
                        <x-picture :path="$p->map_image" alt="Route map of {{ $p->title }}" sizes="(min-width: 1024px) 50vw, 90vw" class="mx-auto w-full max-w-xl"/>
                    </div>
                @endisset
            </div>
        @endif

        <aside class="bg-white p-6 shadow-[0_10px_40px_-24px_rgb(31_37_53/.5)] lg:sticky lg:top-24" aria-labelledby="quote-title">
            <p class="geg-eyebrow">Free, no obligation</p>
            <h2 id="quote-title" class="mt-2 text-2xl">Get a quote for this trip</h2>
            <div class="mt-4"><x-enquiry-form form-id="package-quote" form-name="package_quote" :package="$package" :extras="true" submit-label="Get My Quotes"/></div>
        </aside>
    </div>
    <div class="mt-10 text-center"><button type="button" class="btn btn-primary" data-title="Get a quote: {{ $p->title }}" @click="$store.modal.show({form:'package_quote', packageId: {{ $p->id }}, ...$el.dataset})">Get Quote Now <x-icon name="arrow-right" class="size-4"/></button></div>
</section>

@if($package->faqs->isNotEmpty())
    @include('partials.geg.faq', ['faqs' => $package->faqs, 'title' => 'Questions about this trip', 'intro' => ''])
@endif

@if($related->isNotEmpty())
<section class="home-sec bg-white py-16" aria-labelledby="related-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Your next fairway awaits', 'title' => 'Planning Your Next', 'accent' => 'Golf Escape?', 'id' => 'related-title', 'dw' => 973,
            'text' => 'Discover exceptional golf experiences, world-class courses, and unforgettable moments. From iconic fairways to hidden gems, explore inspiring destinations and tailor-made golf journeys designed around the way you love to travel.'])
        <div class="mt-10 grid gap-2.5 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
            @foreach($related as $r)<x-geg-package-card :package="$r"/>@endforeach
        </div>
    </div>
</section>
@endif
@endsection
