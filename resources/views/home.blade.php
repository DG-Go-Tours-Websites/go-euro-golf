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
{{-- .geg-home: section titles and descriptions at goeurogolf.com's home page sizes (app.css) --}}
<div class="geg-home">
{{-- Hero: looping film (photo first), "Play. Explore. Experience.", EUROPEAN GOLF JOURNEY, where-to-play picker, country ticker --}}
<section class="relative isolate flex min-h-[100svh] flex-col overflow-hidden bg-brand-navy-dark text-white" aria-labelledby="hero-title" data-video-root>
    @if($hero)<x-picture :path="$hero->path" alt="" priority hires sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    <x-video-bg src="hero.mp4" class="absolute inset-0 -z-20 h-full w-full object-cover"/>
    <div class="absolute inset-0 -z-10 bg-gradient-to-b from-brand-navy-dark/60 via-brand-navy-dark/45 to-brand-navy-dark/70" aria-hidden="true"></div>
    <div class="container-x flex flex-1 flex-col items-center justify-center pb-10 pt-32 text-center">
        <p class="geg-eyebrow on-dark !font-eyebrow !text-sm !font-normal !tracking-[0.075em] !text-white sm:!text-base">Play. Explore. Experience.</p>
        <h1 id="hero-title" class="mt-5 text-[2.6rem] font-semibold uppercase leading-[1.2] text-white sm:text-6xl lg:text-[82px]">European Golf <em class="geg-accent on-dark !font-semibold">Journey</em></h1>
        <p class="mx-auto mt-6 max-w-3xl text-base font-light text-white/90 sm:text-[19px] sm:leading-snug">Experience the world’s most prestigious courses with bespoke tours crafted for the discerning golfer. From Scotland’s storied links to Spain’s sun-drenched fairways.</p>
        {{-- "Where to play" picker as on the source: 600 x 80px frosted glass box, 8px corners --}}
        <form class="mx-auto mt-12 flex min-h-[4.5rem] w-full max-w-[600px] items-stretch overflow-hidden rounded-lg border border-white/45 bg-white/10 backdrop-blur-[18px] sm:min-h-20" x-data="{ to: @js(route('destinations.show', $destinations->first()?->slug ?? 'ireland')) }" @submit.prevent="window.location = to">
            <label class="flex min-w-0 flex-1 flex-col justify-center py-2.5 pl-4 pr-3 text-left sm:pl-6">
                <span class="font-nav text-[9px] font-medium uppercase tracking-[0.22em] text-white/75">Where to play</span>
                <select class="mt-1 w-full cursor-pointer appearance-none bg-transparent pl-0 text-base font-semibold tracking-[0.01em] text-white focus:outline-none sm:pl-[18px] sm:text-lg [&>option]:font-medium [&>option]:text-brand-navy" x-model="to" aria-label="Where to play">
                    @foreach($destinations as $d)<option value="{{ route('destinations.show', $d->slug) }}">{{ $d->name }}</option>@endforeach
                </select>
            </label>
            <button class="inline-flex shrink-0 items-center gap-3 border-l border-white/30 bg-white/[0.18] px-4 text-[13px] font-bold tracking-[0.03em] transition hover:bg-white/25 sm:px-6 sm:text-sm">Discover Golf Trips <span class="text-xl leading-none" aria-hidden="true">&rarr;</span></button>
        </form>
    </div>
    @if($countries)@include('partials.geg.ticker', ['items' => $countries, 'label' => 'Destinations', 'contained' => true])@endif
</section>

{{-- Explore Our Signature Golf Trips --}}
{{-- 6 trips per page with the source's pager at every width (?trips=N works without JS; Alpine switches in place).
     Phones: one column of side-by-side cards 10px apart, as on goeurogolf.com; 2 columns from md, 3 from lg. --}}
@if($signature->isNotEmpty())
@php
    $perPage = 6;
    $tripPages = (int) ceil($signature->count() / $perPage);
    $tripPage = min(max(1, request()->integer('trips', 1)), $tripPages);
@endphp
<section id="signature-trips" class="home-sec geg-sig-bg scroll-mt-24 py-16" aria-labelledby="signature-title" x-data="{ page: {{ $tripPage }}, go(n) { this.page = n; this.$el.scrollIntoView({ behavior: 'smooth' }); } }">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Golf beyond the ordinary.', 'title' => 'Explore Our Signature', 'accent' => 'Golf Trips', 'id' => 'signature-title'])
        <div class="mt-10 grid gap-2.5 md:grid-cols-2 md:gap-5 lg:grid-cols-3">
            @foreach($signature as $p)
                @php $onPage = intdiv($loop->index, $perPage) + 1; @endphp
                <x-geg-package-card :package="$p" class="{{ $onPage === $tripPage ? '' : 'hidden' }}" x-effect="$el.classList.toggle('hidden', page !== {{ $onPage }})"/>
            @endforeach
        </div>
        @include('partials.geg.pager', ['pages' => $tripPages, 'current' => $tripPage, 'param' => 'trips', 'anchor' => 'signature-trips', 'label' => 'Signature golf trips pages'])
    </div>
</section>
@endif

{{-- The course collection --}}
<section class="home-sec bg-brand-sky-light py-16 !pt-[45px] lg:!pt-[90px]" aria-labelledby="collection-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'The course collection', 'title' => 'Courses worth crossing', 'accent' => 'a continent for.', 'id' => 'collection-title',
            'text' => 'A considered edit of storied links, remote northern outposts and defining continental venues.'])
        <ul class="geg-peek mt-10 grid gap-px sm:grid-cols-2 lg:grid-cols-3" data-carousel="md">
            @foreach(\App\Http\Controllers\HomeController::COLLECTION as $slug => [$place, $name, $facts, $collStem])
                @php $c = $courses[$slug] ?? null; $m = \App\Models\Media::byStem($collStem); @endphp
                <li>
                    <a href="{{ $c ? $c->url() : route('golf-courses.index') }}" class="group relative block h-[22rem] lg:h-[500px] overflow-hidden bg-brand-navy text-white">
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

@include('partials.geg.why', ['hidePhotoOnPhone' => true, 'title' => 'Discover Unforgettable Golf', 'accent' => 'Adventures Across Europe',
    'text' => 'Welcome to Go Euro Golf, where exceptional golf meets unforgettable European escapes. We create tailor-made golf journeys for discerning travellers, combining access to some of Europe’s most prestigious courses with carefully selected hotels, experiences, and seamless arrangements. From iconic links along the Atlantic coast to world-class courses surrounded by breathtaking landscapes, every detail is thoughtfully curated around the way you want to travel.',
    'points' => ['World-Class Courses', 'Tailor-Made Journeys', 'Premium Accommodation', 'Seamless Planning', 'Exceptional Experiences', 'Personalised Service']])

@include('partials.geg.reviews')
@include('partials.geg.experience')

{{-- Destinations: "Travel in Style" + the source's looping carousel (Elementor nested carousel on goeurogolf.com,
     measured 2026-12-04): near full width (60px side padding on desktop; neighbouring slides peek past the edges),
     3 / 2 / 1 slides of 500px with 5px gaps, autoplay 3s, tan round arrows, dots. Slides in the source's order.
     Behaviour: Alpine `loopCarousel` (app.js); styles: .geg-loop* (app.css). --}}
@if($destinations->isNotEmpty())
@php
    $order = ['ireland', 'scotland', 'portugal', 'england', 'wales', 'spain'];
    $slides = $destinations->sortBy(fn ($d) => ($i = array_search($d->slug, $order, true)) === false ? 99 : $i)->values();
    $n = $slides->count();
@endphp
<section class="home-sec overflow-hidden bg-[#f3f1ed] py-16 lg:!py-[90px]" aria-labelledby="destinations-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Destinations', 'title' => 'Travel in Style with Our Guided', 'accent' => 'Golfing Tours!', 'id' => 'destinations-title', 'hw' => 800, 'dw' => 1066,
            'text' => 'Embark on a journey of luxury and excitement with our guided golfing tours across Europe. Experience world-class courses, impeccable accommodations, and unparalleled service every step of the way.'])
    </div>
    <div class="mt-10 px-[15px] sm:px-0">{{-- .home-sec gives the 60px sides from 640px up --}}
        <div class="geg-loop" x-data="loopCarousel({{ $n }})" @mouseenter="hold = true" @mouseleave="hold = false" @focusin="hold = true" @focusout="hold = false"
             role="region" aria-roledescription="carousel" aria-label="Destinations">
            <div class="geg-loop-track" :class="animate && 'is-animated'" :style="'--i:' + i" @transitionend.self="settle()" @pointerdown="down($event)" @pointerup="up($event)" @pointercancel="x0 = null">
                @foreach([1, 2, 3] as $copy)
                    @foreach($slides as $d)
                        @php $m = \App\Models\Media::forPath($d->image) ?? \App\Models\Media::byStem('geg-country-'.$d->slug); @endphp
                        <article class="geg-loop-slide" @if($copy !== 2) aria-hidden="true" inert @else role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} / {{ $n }}" @endif>
                            @if($m)<x-picture :path="$m->path" alt="" sizes="(min-width: 1024px) 33vw, (min-width: 768px) 50vw, 92vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
                            <span class="absolute inset-0 -z-10 bg-[linear-gradient(rgb(24_30_46/.16)_30%,#181e2e_100%)] opacity-70" aria-hidden="true"></span>
                            <p class="flex items-center gap-5 text-xs uppercase leading-[1.1] tracking-[1.2px] text-white"><span class="h-px w-10 shrink-0 bg-gradient-to-r from-transparent via-[#ffb133] to-[#d4af37]" aria-hidden="true"></span>12+ Premier Courses</p>
                            <div class="flex flex-col gap-5">
                                <h3 class="font-display text-[26px] font-semibold leading-[1.1] tracking-[1px] text-white"><a href="{{ route('destinations.show', $d->slug) }}" class="after:absolute after:inset-0 hover:text-brand-gold">{{ $d->name }}</a></h3>
                                <p class="text-[15px] font-light leading-[19px] text-white">Dramatic coastal courses set against breathtaking cliffs and rolling emerald hills.</p>
                                <span class="inline-flex items-center gap-1.5 self-end text-[15px] font-medium leading-none text-white" aria-hidden="true">Explore <x-icon name="arrow-right" class="size-[15px]"/></span>
                            </div>
                        </article>
                    @endforeach
                @endforeach
            </div>
            <button type="button" class="geg-loop-arrow left-0" @click="user(i - 1)" aria-label="Previous destination"><svg class="size-[25px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button>
            <button type="button" class="geg-loop-arrow right-0" @click="user(i + 1)" aria-label="Next destination"><svg class="size-[25px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>
            <div class="mt-5 flex justify-center gap-2">
                @foreach($slides as $d)
                    <button type="button" class="geg-loop-dot" :class="current === {{ $loop->index }} && 'is-active'" :aria-current="current === {{ $loop->index }} ? 'true' : null" @click="user({{ $n }} + {{ $loop->index }})" aria-label="Show {{ $d->name }}"></button>
                @endforeach
            </div>
        </div>
    </div>
    <div class="container-x">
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
        @include('partials.geg.heading', ['eyebrow' => 'Your next fairway awaits', 'title' => 'Planning Your Next', 'accent' => 'Golf Escape?', 'center' => false, 'id' => 'escape-title', 'dw' => 834,
            'text' => 'From Ireland’s legendary links to Europe’s most prestigious fairways, discover exceptional golf destinations, handpicked courses, and unforgettable experiences—tailored around the way you want to travel.'])
        <div class="mt-10 flex snap-x snap-mandatory gap-[15px] overflow-x-auto pb-2 [scrollbar-width:none] md:gap-5" data-carousel="all">
            @foreach($escape as $p)<x-geg-package-card :package="$p" class="w-full shrink-0 snap-start md:w-[46%] lg:w-[calc((100%-2.5rem)/3)]"/>@endforeach
        </div>
        <div class="mt-10 text-center"><a href="{{ route('destinations.index') }}" class="btn btn-primary">View more packages <x-icon name="arrow-right" class="size-4"/></a></div>
    </div>
</section>
@endif

@include('partials.geg.contact-today')
</div>
@endsection
