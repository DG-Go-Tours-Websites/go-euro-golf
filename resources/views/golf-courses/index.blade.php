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
    'text' => $d['hero']['text'] ?? null, 'ticker' => $d['ticker'] ?? []])

<section class="home-sec bg-brand-sky-light py-16" aria-labelledby="collection-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'The course collection', 'title' => 'The world’s finest courses.', 'accent' => 'Worth every mile.', 'id' => 'collection-title',
            'text' => 'A curated collection of legendary links, celebrated championship venues and remarkable coastal courses. Discover the places, traditions and landscapes that define exceptional golf across Europe.'])
        <ul class="mt-10 grid gap-px sm:grid-cols-2 lg:grid-cols-3">
            @foreach($destinations as $dest)
                @php $t = $tiles[$dest->slug] ?? []; $m = \App\Models\Media::forPath($t['image'] ?? null) ?? \App\Models\Media::byStem('geg-country-'.$dest->slug); @endphp
                <li>
                    <a href="{{ route('golf-courses.country', $dest->slug) }}" class="group relative block h-[24rem] overflow-hidden bg-brand-navy text-white">
                        @if($m)<x-picture :path="$m->path" alt="" sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 92vw" class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105"/>@endif
                        <span class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/15 to-transparent"></span>
                        <span class="absolute inset-x-6 bottom-6">
                            @if(! empty($t['eyebrow']))<span class="block text-[0.62rem] uppercase tracking-[0.2em] text-brand-gold">{{ $t['eyebrow'] }}</span>@endif
                            <span class="mt-1 block font-display text-3xl">{{ $dest->name }} Golf Courses</span>
                            @if($dest->golf_courses_count)<span class="mt-2 block text-xs uppercase tracking-[0.14em] text-white/80">{{ $dest->golf_courses_count }} courses</span>@endif
                            <span class="mt-3 inline-flex items-center gap-1.5 text-sm">Discover the course <x-icon name="arrow-right" class="size-3.5 -rotate-45"/></span>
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
