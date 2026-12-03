@extends('layouts.app')
{{-- Copy of the goeurogolf.com home page (design, layout and text, 2026-12-03). Shared sections live in partials/geg/*. --}}
@section('flush_footer', '1')

@php
    $hero = \App\Models\Media::byStem('geg-hero');
    $countries = $destinations->pluck('name')->all();
@endphp

@if($hero)
    @push('head')
        <link rel="preload" as="image" href="{{ $hero->url(1280) }}" imagesrcset="{{ $hero->srcset() }}" imagesizes="100vw" fetchpriority="high">
    @endpush
@endif

@section('content')
{{-- Hero: looping film (photo first), "Play. Explore. Experience.", EUROPEAN GOLF JOURNEY, where-to-play picker, country ticker --}}
<section class="relative isolate flex min-h-[100svh] flex-col overflow-hidden bg-brand-navy-dark text-white" aria-labelledby="hero-title" data-video-root>
    @if($hero)<x-picture :path="$hero->path" alt="" priority hires sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    <x-video-bg src="hero.mp4" class="absolute inset-0 -z-20 h-full w-full object-cover"/>
    <div class="absolute inset-0 -z-10 bg-gradient-to-b from-brand-navy-dark/60 via-brand-navy-dark/45 to-brand-navy-dark/70" aria-hidden="true"></div>
    <div class="container-x flex flex-1 flex-col items-center justify-center pb-10 pt-32 text-center">
        <p class="geg-eyebrow on-dark !text-white">Play. Explore. Experience.</p>
        <h1 id="hero-title" class="mt-5 text-[2.6rem] uppercase leading-none text-white sm:text-6xl lg:text-[5rem]">European Golf <em class="geg-accent on-dark">Journey</em></h1>
        <p class="mx-auto mt-6 max-w-2xl text-[0.95rem] text-white/90 sm:text-base">Experience the world’s most prestigious courses with bespoke tours crafted for the discerning golfer. From Scotland’s storied links to Spain’s sun-drenched fairways.</p>
        <form class="mx-auto mt-8 flex w-full max-w-md items-stretch border border-white/30 bg-brand-navy-dark/55 backdrop-blur-sm" x-data="{ to: @js(route('destinations.show', $destinations->first()?->slug ?? 'ireland')) }" @submit.prevent="window.location = to">
            <label class="flex flex-1 flex-col px-4 py-2 text-left">
                <span class="text-[0.6rem] uppercase tracking-[0.2em] text-white/75">Where to play</span>
                <select class="bg-transparent text-sm text-white focus:outline-none [&>option]:text-brand-navy" x-model="to">
                    @foreach($destinations as $d)<option value="{{ route('destinations.show', $d->slug) }}">{{ $d->name }}</option>@endforeach
                </select>
            </label>
            <button class="inline-flex items-center gap-2 border-l border-white/30 bg-white/10 px-4 text-xs font-medium hover:bg-white/20">Discover Golf Trips <x-icon name="arrow-right" class="size-3.5"/></button>
        </form>
    </div>
    @if($countries)@include('partials.geg.ticker', ['items' => $countries, 'label' => 'Destinations'])@endif
</section>

{{-- Explore Our Signature Golf Trips --}}
@if($signature->isNotEmpty())
<section class="home-sec bg-brand-sky-light py-16" aria-labelledby="signature-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Golf beyond the ordinary.', 'title' => 'Explore Our Signature', 'accent' => 'Golf Trips', 'id' => 'signature-title'])
        <div class="mt-10 flex snap-x snap-mandatory gap-5 overflow-x-auto pb-2 [scrollbar-width:none] lg:grid lg:grid-cols-3 lg:overflow-visible" data-carousel="lg">
            @foreach($signature->take(6) as $p)<x-geg-package-card :package="$p" class="w-[85%] shrink-0 snap-start sm:w-[46%] lg:w-auto"/>@endforeach
        </div>
        <div class="mt-10 text-center"><a href="{{ route('packages.index') }}" class="btn btn-outline">View all golf trips</a></div>
    </div>
</section>
@endif

{{-- The course collection --}}
<section class="home-sec bg-brand-sky-light py-16 !pt-4" aria-labelledby="collection-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'The course collection', 'title' => 'Courses worth crossing', 'accent' => 'a continent for.', 'id' => 'collection-title',
            'text' => 'A considered edit of storied links, remote northern outposts and defining continental venues.'])
        <ul class="mt-10 grid gap-px sm:grid-cols-2 lg:grid-cols-3">
            @foreach(\App\Http\Controllers\HomeController::COLLECTION as $slug => [$place, $name, $facts, $stem])
                @php $c = $courses[$slug] ?? null; $m = \App\Models\Media::byStem($stem); @endphp
                <li>
                    <a href="{{ $c ? $c->url() : route('golf-courses.index') }}" class="group relative block h-[22rem] overflow-hidden bg-brand-navy text-white">
                        @if($m)<x-picture :path="$m->path" alt="" sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 92vw" class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105"/>@endif
                        <span class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></span>
                        <span class="absolute inset-x-6 bottom-6">
                            <span class="block text-[0.62rem] uppercase tracking-[0.2em] text-brand-gold">{{ $place }}</span>
                            <span class="mt-1 block font-display text-3xl">{{ $name }}</span>
                            <span class="mt-3 flex flex-wrap gap-x-4 border-t border-white/25 pt-3 text-[0.62rem] uppercase tracking-[0.14em] text-white/85">@foreach($facts as $f)<span>{{ $f }}</span>@endforeach</span>
                            <span class="mt-3 inline-flex items-center gap-1.5 text-sm">Discover the course <x-icon name="arrow-right" class="size-3.5 -rotate-45"/></span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>

@include('partials.geg.why', ['title' => 'Discover Unforgettable Golf', 'accent' => 'Adventures Across Europe',
    'text' => 'Welcome to Go Euro Golf, where exceptional golf meets unforgettable European escapes. We create tailor-made golf journeys for discerning travellers, combining access to some of Europe’s most prestigious courses with carefully selected hotels, experiences, and seamless arrangements. From iconic links along the Atlantic coast to world-class courses surrounded by breathtaking landscapes, every detail is thoughtfully curated around the way you want to travel.',
    'points' => ['World-Class Courses', 'Tailor-Made Journeys', 'Premium Accommodation', 'Seamless Planning', 'Exceptional Experiences', 'Personalised Service']])

@include('partials.geg.reviews')
@include('partials.geg.experience')

{{-- Destinations --}}
@if($destinations->isNotEmpty())
<section class="home-sec bg-[#f2f0eb] py-16" aria-labelledby="destinations-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Destinations', 'title' => 'Travel in Style with Our Guided', 'accent' => 'Golfing Tours!', 'id' => 'destinations-title',
            'text' => 'Embark on a journey of luxury and excitement with our guided golfing tours across Europe. Experience world-class courses, impeccable accommodations, and unparalleled service every step of the way.'])
        <ul class="mt-10 flex snap-x snap-mandatory gap-3 overflow-x-auto pb-2 [scrollbar-width:none]" data-carousel="all">
            @foreach($destinations as $d)
                @php $m = \App\Models\Media::forPath($d->image) ?? \App\Models\Media::byStem('geg-country-'.$d->slug); @endphp
                <li class="w-[80%] shrink-0 snap-start sm:w-[45%] lg:w-[calc((100%-1.5rem)/3)]">
                    <a href="{{ route('destinations.show', $d->slug) }}" class="group relative block h-[26rem] overflow-hidden bg-brand-navy text-white">
                        @if($m)<x-picture :path="$m->path" alt="" sizes="(min-width: 1024px) 30vw, 80vw" class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105"/>@endif
                        <span class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/10 to-black/30"></span>
                        <span class="absolute left-6 top-5 inline-flex items-center gap-3 text-[0.62rem] uppercase tracking-[0.2em]"><span class="h-px w-6 bg-brand-gold"></span>12+ Premier Courses</span>
                        <span class="absolute inset-x-6 bottom-6">
                            <span class="block font-display text-3xl">{{ $d->name }}</span>
                            <span class="mt-2 block text-sm text-white/85">Dramatic coastal courses set against breathtaking cliffs and rolling emerald hills.</span>
                            <span class="mt-4 flex justify-end text-sm">Explore <x-icon name="arrow-right" class="ml-1.5 size-4"/></span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-10 text-center"><a href="{{ route('destinations.index') }}" class="btn btn-primary">View all destinations <x-icon name="arrow-right" class="size-4"/></a></div>
    </div>
</section>
@endif

@include('partials.geg.how')
@include('partials.geg.travel-band')
@include('partials.geg.savings')
@include('partials.geg.moments')
@include('partials.geg.faq', ['faqs' => $faqs])

{{-- Planning Your Next Golf Escape? --}}
@if($escape->isNotEmpty())
<section class="home-sec bg-white py-16" aria-labelledby="escape-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Your next fairway awaits', 'title' => 'Planning Your Next', 'accent' => 'Golf Escape?', 'center' => false, 'id' => 'escape-title',
            'text' => 'From Ireland’s legendary links to Europe’s most prestigious fairways, discover exceptional golf destinations, handpicked courses, and unforgettable experiences—tailored around the way you want to travel.'])
        <div class="mt-10 flex snap-x snap-mandatory gap-5 overflow-x-auto pb-2 [scrollbar-width:none]" data-carousel="all">
            @foreach($escape as $p)<x-geg-package-card :package="$p" class="w-[85%] shrink-0 snap-start sm:w-[46%] lg:w-[calc((100%-2.5rem)/3)]"/>@endforeach
        </div>
        <div class="mt-10 text-center"><a href="{{ route('destinations.index') }}" class="btn btn-primary">View more packages <x-icon name="arrow-right" class="size-4"/></a></div>
    </div>
</section>
@endif

@include('partials.geg.contact-today')
@endsection
