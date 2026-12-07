@extends('layouts.app')
{{-- Package page, a copy of goeurogolf.com/packages/{slug}/ (layout, spacing and type measured 2026-12-07 at 1897px and
     390px): photo hero (870px: rating, title, subtitle, the survey on the right, the perks marquee on a frosted band);
     summary (photo, title, rating, duration, country, "Golf Courses:"); tabs Itinerary / What's Included / Accommodation /
     Transport / Map on cream, then Get Quote Now; "Planning Your Next Golf Escape?" carousel; reviews band; experience;
     Contact Us Today. As on the source there is no inline quote form: every quote button opens the quote modal with the
     package attached (form "package_quote"). --}}
@section('flush_footer', '1')
@php
    $p = $package;
    $cover = $p->coverPath();
    $courses = $p->course_names ?? [];
    $tabs = array_filter([
        'itinerary' => $p->itinerary ? ['Itinerary', 'golf-ball'] : null,
        'included' => ($p->inclusions || $p->exclusions) ? ['What’s Included', 'golf-bat'] : null,
        'accommodation' => filled(strip_tags((string) $p->accommodation)) ? ['Accommodation', 'hotel'] : null,
        'transport' => filled(strip_tags((string) $p->transport)) ? ['Transport', 'golf-cart'] : null,
        'map' => $p->map_image ? ['Map', 'map-marker'] : null,
    ]);
    $pkRating = $p->rating ? number_format((float) $p->rating, 1) : null;
    $pkStars = '<span class="inline-flex gap-0.5" aria-hidden="true">'.str_repeat('<svg viewBox="0 0 20 20" class="size-[13px] fill-[#F0AD4E]"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z"/></svg>', 5).'</span>';
@endphp

@section('content')
@if($pkHeroMedia = \App\Models\Media::forPath($cover))
    @push('head')<link rel="preload" as="image" href="{{ $pkHeroMedia->url(1280) }}" imagesrcset="{{ $pkHeroMedia->srcset() }}" imagesizes="100vw" fetchpriority="high">@endpush
@endif

{{-- Hero: 870px on desktop (the header overlays its top 100px); text 690px left, survey 690px right, 40px apart, both centred
     in the 700px under the header; rating row (4.9, five 13px stars, DM Sans 14px), title Italiana 42px, subtitle Jost 19px --}}
<section class="relative isolate overflow-hidden bg-brand-navy text-white" aria-labelledby="hero-title">
    @if($cover)<x-picture :path="$cover" alt="" priority hires sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand-navy-dark/85 via-brand-navy-dark/55 to-brand-navy-dark/40" aria-hidden="true"></div>
    <div class="container-x [--cx:1420px] grid items-center gap-[30px] pb-[30px] pt-[105px] lg:min-h-[800px] lg:grid-cols-2 lg:gap-10 lg:pb-0 lg:pt-[100px] xl:grid-cols-[690px_690px]">
        <div class="text-center lg:text-left">
            @if($pkRating)
                <p class="flex items-center justify-center gap-[10px] lg:justify-start">
                    <span class="font-sans text-[14px] font-normal leading-[17px] text-white lg:text-[15px] lg:leading-[18px]">{{ $pkRating }}</span>{!! $pkStars !!}
                    <span class="font-eyebrow text-[13px] font-normal capitalize leading-[1.1] text-[#fbf9f3]/95 lg:text-[14px]">Excellent reviews on Google</span>
                </p>
            @endif
            <h1 id="hero-title" class="mt-[25px] font-display text-[30px] font-semibold tracking-normal text-wrap leading-[36px] text-white lg:mt-5 lg:text-[42px] lg:leading-[50.4px]">{{ $p->title }}</h1>
            @if($p->subtitle)<p class="mt-[19px] hidden font-sans text-[18px] sm:block font-light leading-[1.2] text-white lg:text-[19px] lg:leading-[22.8px]">{{ $p->subtitle }}</p>@endif
            @if($p->is_sample)<p class="mt-3 inline-block bg-brand-gold px-2 py-0.5 text-xs font-medium uppercase text-brand-navy">Sample itinerary</p>@endif
        </div>
        <div class="text-left"><x-hero-survey/></div>
    </div>
    @include('partials.geg.ticker', ['items' => ['Save Up To 27%', 'Premium Service', 'Explore More Options', 'Zero Risk, All Reward'], 'label' => 'Why book with us', 'style' => 'perks', 'band' => true])
</section>

{{-- Summary: photo 671x457 left (not on phones), text right (649px): title Italiana 32px, rating, duration and country lines
     with gold icons, "Golf Courses:" DM Sans 15px, the course list; tan waves in the bottom right corner --}}
<section class="relative overflow-hidden bg-white px-[15px] pb-[50px] pt-[60px] sm:px-0 lg:pb-[80px] lg:pt-[90px]" aria-labelledby="summary-title">
    <span class="geg-waves absolute -right-[60px] bottom-[-120px] h-[320px] w-[420px]" aria-hidden="true"></span>
    <div class="container-x relative grid items-start gap-10 lg:grid-cols-[minmax(0,671fr)_minmax(0,649fr)] lg:gap-x-[59px]">
        <div class="relative hidden h-[457px] overflow-hidden bg-brand-mist lg:block">
            @if($cover)<x-picture :path="$cover" alt="{{ $p->images->first()?->alt ?: $p->title }}" sizes="(min-width: 1024px) 671px, 92vw" class="absolute inset-0 h-full w-full object-cover"/>@endif
        </div>
        <div class="text-center lg:text-left">
            <h2 id="summary-title" class="font-display tracking-normal text-wrap text-[30px] font-semibold leading-[36px] text-[#181e2e] lg:text-[32px] lg:leading-[38.4px]">{{ $p->title }}</h2>
            @if($pkRating)
                <p class="mt-5 flex items-center justify-center gap-[10px] lg:justify-start">
                    <span class="font-sans text-[14px] font-normal leading-[17px] text-[#181e2e] lg:text-[15px] lg:leading-[18px]">{{ $pkRating }}</span>{!! $pkStars !!}
                    <span class="font-eyebrow text-[13px] font-normal capitalize leading-[1.1] text-[#181e2e] lg:text-[14px]">Excellent reviews on Google</span>
                </p>
            @endif
            <ul class="mt-[25px] space-y-[25px] font-sans text-base font-normal leading-[25px] text-[#1f2535] lg:mt-[18px] lg:space-y-[21px]">
                @if($p->duration)
                    <li class="flex items-center justify-center gap-[10px] lg:justify-start lg:gap-3">
                        <svg viewBox="0 0 30 29" fill="none" class="h-[22px] w-[23px] shrink-0" aria-hidden="true"><path d="M1.67 14c0-5.03 0-7.54 1.56-9.1C4.79 3.33 7.3 3.33 12.33 3.33h5.34c5.02 0 7.54 0 9.1 1.57 1.56 1.56 1.56 4.07 1.56 9.1v2.67c0 5.03 0 7.54-1.56 9.1-1.56 1.57-4.08 1.57-9.1 1.57h-5.34c-5.03 0-7.54 0-9.1-1.57-1.56-1.56-1.56-4.07-1.56-9.1V14Z" stroke="#C2A061" stroke-width="2"/><path opacity=".5" d="M8.33 3.33v-2M21.67 3.33v-2M2.33 10h25.34" stroke="#C2A061" stroke-width="2" stroke-linecap="round"/><g fill="#C2A061"><circle cx="21.67" cy="20.67" r="1.33"/><circle cx="21.67" cy="15.33" r="1.33"/><circle cx="15" cy="20.67" r="1.33"/><circle cx="15" cy="15.33" r="1.33"/><circle cx="8.33" cy="20.67" r="1.33"/><circle cx="8.33" cy="15.33" r="1.33"/></g></svg>
                        <span>Tour Duration: {{ $p->duration }}</span>
                    </li>
                @endif
                @if($p->destination)
                    <li class="flex items-center justify-center gap-[10px] lg:justify-start lg:gap-3">
                        <x-source-icon name="golf-hole" class="size-[22px] shrink-0 text-brand-gold"/>
                        <a href="{{ route('destinations.show', $p->destination->slug) }}" class="hover:underline">{{ $p->destination->name }}</a>
                    </li>
                @endif
            </ul>
            @if($courses)
                <h3 class="mt-[25px] font-eyebrow text-[15px] font-semibold uppercase leading-[16.5px] tracking-[1px] text-[#1f2535] lg:mt-[19px]">Golf Courses:</h3>
                <ul class="geg-pk-courses mt-5 grid grid-cols-2 gap-x-[14px] text-left lg:mt-[19px] lg:gap-x-[60px]">
                    @foreach($courses as $c)<li>{{ $c }}</li>@endforeach
                </ul>
            @endif
        </div>
    </div>
</section>

{{-- Tabs on cream (#FBF8F1): a 1280px box; the tab row (1px tan border, each tab 76px tall, DM Sans 14px with a 24px gold icon,
     the active one navy with a short gold line), then the panel (thin border, soft shadow). Itinerary rows: text and photo
     (525x295) side by side, rules between the days. Then "Get Quote Now". --}}
<section class="bg-[#fbf8f1] px-[15px] pb-[60px] pt-[60px] md:px-[60px] lg:pb-[90px] lg:pt-[120px]" aria-label="Trip details">
    @if($tabs)
        <div class="mx-auto max-w-[1280px]" x-data="{ tab: @js(array_key_first($tabs)) }">
            <div class="hidden flex-wrap border border-[rgb(196_164_107/.35)] md:flex shadow-[0_10px_30px_rgb(16_27_41/.06)]" role="tablist" aria-label="Trip details">
                @foreach($tabs as $key => [$tabLabel, $tabIcon])
                    <button type="button" role="tab" id="ptab-{{ $key }}" aria-controls="ppanel-{{ $key }}" :aria-selected="tab === '{{ $key }}'" :tabindex="tab === '{{ $key }}' ? 0 : -1"
                            class="relative flex min-h-[64px] flex-auto items-center justify-center gap-[10px] border-r border-[rgb(196_164_107/.15)] px-[10px] py-5 font-eyebrow text-[12px] font-semibold uppercase leading-[18px] tracking-[2px] transition last:border-r-0 lg:min-h-[76px] lg:text-[14px] lg:leading-[21px]"
                            :class="tab === '{{ $key }}' ? 'bg-brand-navy text-white after:absolute after:bottom-0 after:left-1/2 after:h-0.5 after:w-[46px] after:-translate-x-1/2 after:bg-[#c4a46b]' : 'bg-[#fbf8f1] text-[#181e2e] hover:bg-white'"
                            @click="tab = '{{ $key }}'">
                        <x-source-icon :name="$tabIcon" class="size-6 shrink-0 text-brand-gold"/>{{ $tabLabel }}
                    </button>
                @endforeach
            </div>
            <div class="geg-peek items-start md:block md:border-x md:border-b md:border-[rgb(24_37_54/.1)] md:bg-[#fbf8f1] md:shadow-[0_20px_50px_rgb(16_27_41/.07)]" data-carousel="md" data-drag-scroll>
                @isset($tabs['itinerary'])
                    <div id="ppanel-itinerary" role="tabpanel" aria-labelledby="ptab-itinerary" x-show="tab === 'itinerary'" class="border border-[rgb(196_164_107/.35)] bg-[#fbf8f1] shadow-[0_12px_35px_rgb(16_27_41/.06)] max-md:!block md:border-0 md:bg-transparent md:shadow-none">
                        <h2 class="relative flex min-h-[64px] items-center justify-center gap-[15px] bg-brand-navy px-2.5 py-5 font-eyebrow text-[12px] font-semibold uppercase leading-[18px] tracking-[2px] text-white after:absolute after:bottom-0 after:left-1/2 after:h-0.5 after:w-[46px] after:-translate-x-1/2 after:bg-[#c4a46b] md:sr-only"><x-source-icon :name="$tabs['itinerary'][1]" class="size-[26px] shrink-0 text-brand-gold"/>Itinerary</h2>
                        <ol class="md:pl-8">
                            @foreach($p->itinerary as $day)
                                @php $dayImg = $day['images'][0] ?? null; @endphp
                                <li class="border-b border-[rgb(31_37_53/.14)] px-5 last:border-b-0 md:py-4 md:pl-9 md:pr-[30px] md:last:border-b lg:pr-0">
                                    <div class="grid items-center gap-[30px] py-5 lg:min-h-[343px] lg:grid-cols-2 lg:gap-0 lg:py-0">
                                        <div class="lg:mx-auto lg:w-[525px] lg:max-w-full">
                                            <h3 class="flex items-center gap-[14px] font-eyebrow text-base font-semibold uppercase leading-[19.2px] tracking-[1.2px] text-[#181e2e]">{{ $day['title'] ?? 'Day '.$loop->iteration }}<span class="h-px w-[66px] bg-gradient-to-r from-brand-gold to-transparent" aria-hidden="true"></span></h3>
                                            <div class="mt-5 space-y-4 font-sans text-[18px] font-light leading-[21.6px] tracking-[0.32px] text-[#181e2e]">{!! str_contains((string) ($day['body'] ?? ''), '<') ? \App\Support\Html::clean($day['body']) : nl2br(e($day['body'] ?? '')) !!}</div>
                                        </div>
                                        @if($dayImg)
                                            <div class="relative aspect-[525/295] overflow-hidden bg-brand-mist lg:mx-auto lg:w-[525px] lg:max-w-full">
                                                <x-picture :path="$dayImg" alt="{{ $p->title }}, {{ $day['title'] ?? '' }}" sizes="(min-width: 1024px) 525px, 90vw" class="absolute inset-0 h-full w-full object-cover"/>
                                            </div>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endisset
                @isset($tabs['included'])
                    <div id="ppanel-included" role="tabpanel" aria-labelledby="ptab-included" x-show="tab === 'included'" x-cloak class="border border-[rgb(196_164_107/.35)] bg-[#fbf8f1] shadow-[0_12px_35px_rgb(16_27_41/.06)] max-md:!block md:border-0 md:bg-transparent md:shadow-none">
                        <h2 class="relative flex min-h-[64px] items-center justify-center gap-[15px] bg-brand-navy px-2.5 py-5 font-eyebrow text-[12px] font-semibold uppercase leading-[18px] tracking-[2px] text-white after:absolute after:bottom-0 after:left-1/2 after:h-0.5 after:w-[46px] after:-translate-x-1/2 after:bg-[#c4a46b] md:sr-only"><x-source-icon :name="$tabs['included'][1]" class="size-[26px] shrink-0 text-brand-gold"/>What’s included</h2>
                        <div class="px-5 py-[30px] md:px-[30px] md:py-10 lg:px-[68px] lg:py-[50px]">
                        <ul class="space-y-3 font-sans text-[18px] font-light leading-[1.4] text-[#181e2e]">
                            @foreach($p->inclusions ?? [] as $i)<li class="flex gap-3"><x-icon name="check" class="mt-1 size-4 shrink-0 text-brand-gold-dark"/>{{ $i }}</li>@endforeach
                        </ul>
                        @if($p->exclusions)
                            <h3 class="mt-8 font-eyebrow text-base font-semibold uppercase tracking-[1.2px] text-[#181e2e]">Not included</h3>
                            <ul class="mt-3 space-y-2 font-sans text-[18px] font-light text-ink-soft">@foreach($p->exclusions as $x)<li>&ndash; {{ $x }}</li>@endforeach</ul>
                        @endif
                        </div>
                    </div>
                @endisset
                @foreach(['accommodation' => 'Accommodation', 'transport' => 'Transport'] as $key => $tabLabel)
                    @isset($tabs[$key])
                        <div id="ppanel-{{ $key }}" role="tabpanel" aria-labelledby="ptab-{{ $key }}" x-show="tab === '{{ $key }}'" x-cloak class="border border-[rgb(196_164_107/.35)] bg-[#fbf8f1] shadow-[0_12px_35px_rgb(16_27_41/.06)] max-md:!block md:border-0 md:bg-transparent md:shadow-none"><h2 class="relative flex min-h-[64px] items-center justify-center gap-[15px] bg-brand-navy px-2.5 py-5 font-eyebrow text-[12px] font-semibold uppercase leading-[18px] tracking-[2px] text-white after:absolute after:bottom-0 after:left-1/2 after:h-0.5 after:w-[46px] after:-translate-x-1/2 after:bg-[#c4a46b] md:sr-only"><x-source-icon :name="$tabs[$key][1]" class="size-[26px] shrink-0 text-brand-gold"/>{{ $tabLabel }}</h2><div class="geg-prose px-5 py-[30px] md:px-[30px] md:py-10 lg:px-[68px] lg:py-[50px]">{!! $p->{$key} !!}</div></div>
                    @endisset
                @endforeach
                @isset($tabs['map'])
                    <div id="ppanel-map" role="tabpanel" aria-labelledby="ptab-map" x-show="tab === 'map'" x-cloak class="border border-[rgb(196_164_107/.35)] bg-[#fbf8f1] shadow-[0_12px_35px_rgb(16_27_41/.06)] max-md:!block md:border-0 md:bg-transparent md:shadow-none">
                        <h2 class="relative flex min-h-[64px] items-center justify-center gap-[15px] bg-brand-navy px-2.5 py-5 font-eyebrow text-[12px] font-semibold uppercase leading-[18px] tracking-[2px] text-white after:absolute after:bottom-0 after:left-1/2 after:h-0.5 after:w-[46px] after:-translate-x-1/2 after:bg-[#c4a46b] md:sr-only"><x-source-icon :name="$tabs['map'][1]" class="size-[26px] shrink-0 text-brand-gold"/>Map</h2>
                        <div class="px-5 py-[30px] md:px-[30px] md:py-10 lg:px-[68px] lg:py-[50px]"><x-picture :path="$p->map_image" alt="Route map of {{ $p->title }}" sizes="(min-width: 1024px) 50vw, 90vw" class="mx-auto w-full max-w-xl"/></div>
                    </div>
                @endisset
            </div>
        </div>
    @endif
    <div class="mt-[30px] text-center">
        <button type="button" class="btn-italiana" data-title="Get a quote: {{ $p->title }}" @click="$store.modal.show({form:'package_quote', packageId: {{ $p->id }}, ...$el.dataset})">Get Quote Now <x-icon name="arrow-right" class="size-[18px]"/></button>
    </div>
</section>

@if($package->faqs->isNotEmpty())
    @include('partials.geg.faq', ['faqs' => $package->faqs, 'title' => 'Questions about this trip', 'intro' => ''])
@endif

{{-- "Planning Your Next Golf Escape?": other trips in the same country in the source's looping carousel (3 / 2 / 1 cards,
     autoplay 5s, dash pagination) --}}
@if($related->isNotEmpty())
@php $relCount = $related->count(); @endphp
<section class="home-sec bg-white py-16 lg:!py-[90px]" aria-labelledby="related-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Your next fairway awaits', 'title' => 'Planning Your Next', 'accent' => 'Golf Escape?', 'id' => 'related-title', 'dw' => 973,
            'text' => 'Discover exceptional golf experiences, world-class courses, and unforgettable moments. From iconic fairways to hidden gems, explore inspiring destinations and tailor-made golf journeys designed around the way you love to travel.'])
        <div class="geg-loop geg-loop-pk mt-9" x-data="loopCarousel({{ $relCount }}, 5000)" @mouseenter="hold = true" @mouseleave="hold = false" @focusin="hold = true" @focusout="hold = false"
             role="region" aria-roledescription="carousel" aria-label="Other golf trips">
            <div class="geg-loop-track" :class="animate && 'is-animated'" :style="'--i:' + i" @transitionend.self="settle()" @pointerdown="down($event)" @pointerup="up($event)" @pointercancel="x0 = null">
                @foreach([1, 2, 3] as $copy)
                    @foreach($related as $r)
                        <div class="geg-loop-slide" @if($copy !== 2) aria-hidden="true" inert @else role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} / {{ $relCount }}" @endif>
                            <x-geg-package-card :package="$r" :related="true" class="h-full"/>
                        </div>
                    @endforeach
                @endforeach
            </div>
            @if($relCount > 1)
                <div class="mt-5 flex justify-center gap-[7px]">
                    @foreach($related as $r)
                        <button type="button" class="grid h-4 place-items-center" @click="user({{ $relCount }} + {{ $loop->index }})" aria-label="Show {{ $r->title }}" :aria-current="current === {{ $loop->index }} ? 'true' : null">
                            <span class="geg-dash" :class="current === {{ $loop->index }} && 'is-active'"></span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
@endif

@include('partials.geg.reviews')
@include('partials.geg.experience')
@include('partials.geg.contact-today')
@endsection
