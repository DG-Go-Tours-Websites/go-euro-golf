{{-- Page hero as on goeurogolf.com inner pages, country pages and course hubs: photo (optional looping video), eyebrow,
     H1 whose last words are gold italic, intro, "Get A Quote", the survey card on the right, and the scrolling course-name
     ticker along the bottom.
     Vars: $image (media path) or $stem (seed photo), $video (public/videos file), $eyebrow, $title, $accent, $text,
           $ticker (array of names), $survey (default true), $tag (default h1) --}}
@php
    $heroMedia = \App\Models\Media::forPath($image ?? null) ?? (! empty($stem) ? \App\Models\Media::byStem($stem) : null) ?? \App\Models\Media::byStem('geg-page-hero');
    $tag = $tag ?? 'h1';
    $survey = $survey ?? true;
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
    <div class="container-x grid items-center gap-8 pb-10 pt-24 sm:pt-32 lg:min-h-[40rem] lg:grid-cols-[1.05fr_0.95fr] lg:gap-14 lg:pb-16 lg:pt-36">
        <div class="mobile-center">
            @if(! empty($eyebrow))<p class="geg-eyebrow on-dark">{{ $eyebrow }}</p>@endif
            <{{ $tag }} id="hero-title" class="mt-4 text-[2rem] leading-[1.1] text-white sm:text-5xl lg:text-[3.6rem]">{{ $title }}@if(! empty($accent)) <em class="geg-accent on-dark">{{ $accent }}</em>@endif</{{ $tag }}>
            @if(! empty($text))<p class="mt-5 hidden max-w-xl text-base leading-relaxed text-white/90 sm:block">{{ $text }}</p>@endif
            <div class="mt-7 hidden sm:block"><button type="button" class="btn btn-outline-light" @click="$store.modal.show()">Get A Quote</button></div>
        </div>
        @if($survey)<div class="text-left"><x-hero-survey/></div>@endif
    </div>
    @if($ticker)@include('partials.geg.ticker', ['items' => $ticker])@endif
</section>
