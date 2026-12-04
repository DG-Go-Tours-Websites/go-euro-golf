@extends('layouts.app')
{{-- /golf-courses, a copy of goeurogolf.com/golf-courses/ (2026-12-03): hero + survey + course ticker, "The course
     collection" tiles (one per country hub), reviews, experience, savings guide. Copy: Page "golf-courses" (data). --}}
@section('flush_footer', '1')
@php
    $d = $page->data ?? [];
    [$h1, $h1Accent] = \App\Support\Text::accent($d['hero']['title'] ?? 'Europe’s Most Exceptional | Golf Courses');
    $tiles = collect($d['tiles'] ?? [])->keyBy('country');
@endphp

@section('content')
@include('partials.geg.hero', ['stem' => 'geg-courses-hero', 'eyebrow' => $d['hero']['eyebrow'] ?? 'Play. Discover. Belong.', 'title' => $h1, 'accent' => $h1Accent,
    'text' => $d['hero']['text'] ?? null, 'ticker' => $d['ticker'] ?? [], 'tickerFlush' => true])

{{-- "The course collection": the source's country cards (measured 2026-12-04): 3 columns of 527x500 in a 1600px row, 10px apart;
     photo (cover) under a navy gradient (rgba(24,30,46,.45) at 40% to #181E2E, 70% opacity); 30px padding, content on the
     bottom: eyebrow Jost 14px gold uppercase, 17px, title Italiana 28px / 600 white, 18px, a 1px pale rule, 20px, an outlined
     white "Discover the course" button (Jost 15px / 500, 15px padding, up-right arrow). No count line (the source has none).
     Phones: the peek carousel (.geg-peek; the source uses full-width slides, the peek is the owner's request). --}}
<section class="home-sec bg-brand-sky-light py-16" aria-labelledby="collection-title">
    <div class="container-x [--cx:1600px]">
        @include('partials.geg.heading', ['eyebrow' => 'The course collection', 'title' => 'The world’s finest courses.', 'accent' => 'Worth every mile.', 'id' => 'collection-title',
            'text' => 'A curated collection of legendary links, celebrated championship venues and remarkable coastal courses. Discover the places, traditions and landscapes that define exceptional golf across Europe.'])
        <ul class="geg-peek mt-10 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3" data-carousel="md">
            @foreach($destinations as $dest)
                @php $t = $tiles[$dest->slug] ?? []; $m = \App\Models\Media::forPath($t['image'] ?? null) ?? \App\Models\Media::byStem('geg-country-'.$dest->slug); @endphp
                <li>
                    <a href="{{ route('golf-courses.country', $dest->slug) }}" class="group relative isolate flex h-[500px] flex-col justify-end overflow-hidden bg-brand-navy p-[30px] text-white">
                        @if($m)<x-picture :path="$m->path" alt="" sizes="(min-width: 1024px) 527px, (min-width: 640px) 50vw, 92vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
                        <span class="absolute inset-0 -z-10 bg-[linear-gradient(rgb(24_30_46/.45)_40%,#181e2e_100%)] opacity-70" aria-hidden="true"></span>
                        @if(! empty($t['eyebrow']))<span class="block font-sans text-sm font-normal uppercase leading-[14px] text-brand-gold">{{ $t['eyebrow'] }}</span>@endif
                        <span class="mt-[17px] block font-display text-[28px] font-semibold leading-[33px] tracking-[1px]">{{ $dest->name }} Golf Courses</span>
                        <span class="mt-[18px] block h-px bg-[rgb(248_243_233/.29)]" aria-hidden="true"></span>
                        <span class="mt-5 inline-flex items-center gap-[5px] self-start border border-white p-[15px] font-sans text-[15px] font-medium leading-[15px] transition group-hover:bg-white group-hover:text-brand-navy-dark">Discover the course
                            <svg class="size-[15px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>

@include('partials.geg.reviews')
@include('partials.geg.experience')
@include('partials.geg.savings')
@include('partials.geg.contact-today')
@endsection
