{{-- Page hero as on goeurogolf.com inner pages, country pages and course hubs: photo (optional looping video), eyebrow,
     H1 whose last words are gold italic, intro, "Get A Quote", the survey card on the right, and the scrolling course-name
     ticker along the bottom.
     Vars: $image (media path) or $stem (seed photo), $video (public/videos file), $eyebrow, $title, $accent, $text,
           $rating (bool): the Google review badge above the H1 (five stars + "Excellent • 512+ Reviews on Google"; follows
           Admin > Site settings "Show the Google rating badge" and the review count),
           $ticker (array of names), $tickerStyle (courses | perks, see partials.geg.ticker), $tickerFlush (no gap under the courses band), $survey (default true), $tag (default h1),
           $width: the text column in px (690, or 675 / 550 where goeurogolf.com uses those); $cx: content width (1420, the blog 1120) --}}
@php
    $heroMedia = \App\Models\Media::forPath($image ?? null) ?? (! empty($stem) ? \App\Models\Media::byStem($stem) : null) ?? \App\Models\Media::byStem('geg-page-hero');
    $tag = $tag ?? 'h1';
    $survey = $survey ?? true;
    $width = (int) ($width ?? 690);
    $count = $site['google_reviews_count'] ?? '';
    $rating = ($rating ?? false) && ($site['google_rating_enabled'] ?? '0') === '1' && ($site['google_rating'] ?? '');
    $cx = (int) ($cx ?? 1420);
    $ticker = array_values(array_filter($ticker ?? []));
@endphp
@if($heroMedia)
    @push('head')
        <link rel="preload" as="image" href="{{ $heroMedia->url(1280) }}" imagesrcset="{{ $heroMedia->srcset() }}" imagesizes="100vw" fetchpriority="high">
    @endpush
@endif
<section class="relative isolate overflow-hidden bg-brand-navy text-white" aria-labelledby="hero-title">
    @if($heroMedia)<x-picture :path="$heroMedia->path" alt="" priority hires sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    @if(! empty($video))<x-video-bg :src="$video" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand-navy-dark/85 via-brand-navy-dark/55 to-brand-navy-dark/30" aria-hidden="true"></div>
    <div class="container-x grid items-center gap-8 pb-10 pt-24 sm:pt-32 lg:min-h-[40rem] lg:grid-cols-[1.05fr_0.95fr] xl:grid-cols-[minmax(0,var(--hero-w))_1fr] lg:gap-14 lg:pb-16 lg:pt-36" style="--cx: {{ $cx }}px; --hero-w: {{ $width }}px">
        <div class="mobile-center">
            @if($rating)
                {{-- as on goeurogolf.com: five 16px stars #F0AD4E edge to edge, 10px, then the text in the eyebrow style (DM Sans 14px
                     uppercase gold + 70px gold rule); 20px above the H1. Phones: the text wraps under the stars, 12px --}}
                <div class="flex flex-wrap items-center justify-center gap-2.5 lg:flex-nowrap lg:items-start lg:justify-start">
                    <span class="flex shrink-0" aria-hidden="true">@for($s = 0; $s < 5; $s++)<svg class="size-4 fill-[#f0ad4e]" viewBox="0 0 1000 1000"><path d="M450 75L338 312 88 350C46 354 25 417 58 450L238 633 196 896C188 942 238 975 275 954L500 837 725 954C767 975 813 942 804 896L763 633 942 450C975 417 954 358 913 350L663 312 550 75C529 33 471 33 450 75Z"/></svg>@endfor</span>
                    <p class="geg-eyebrow geg-rating-text on-dark !leading-none">Excellent &bull; {{ $count ? $count.'+ ' : '' }}Reviews on Google</p>
                </div>
            @endif
            @if(! empty($eyebrow))<p class="geg-eyebrow on-dark {{ $rating ? 'mt-4' : '' }}">{{ $eyebrow }}</p>@endif
            <{{ $tag }} id="hero-title" class="geg-hero-title {{ ! empty($titleSize) ? 'geg-hero-title-'.$titleSize : '' }} {{ $rating && empty($eyebrow) ? 'mt-5' : 'mt-4' }} text-[2rem] leading-[1.1] text-white sm:text-5xl">{{ $title }}@if(! empty($accent)) <em class="geg-accent on-dark">{{ $accent }}</em>@endif</{{ $tag }}>
            @if(! empty($text))<p class="geg-hero-intro mt-5 hidden text-base leading-relaxed text-white/90 sm:block">{{ $text }}</p>@endif
            <div class="mt-7 hidden sm:block"><button type="button" class="btn btn-outline-light" @click="$store.modal.show()">Get A Quote</button></div>
        </div>
        @if($survey)<div class="text-left"><x-hero-survey/></div>@endif
    </div>
    @if($ticker)@include('partials.geg.ticker', ['items' => $ticker, 'style' => $tickerStyle ?? 'courses', 'flush' => $tickerFlush ?? false])@endif
</section>
