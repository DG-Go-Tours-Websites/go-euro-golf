@extends('layouts.app')
{{-- /golf-courses/{country}, a copy of goeurogolf.com/{country}-golf-courses/ (2026-12-03): hero + survey + course
     ticker, "Discover X's finest golf courses", every course of the country, reviews, experience, savings guide, counters.
     Copy: Page "courses-{country}" (data); courses: Admin > Golf courses. --}}
@section('flush_footer', '1')
@php
    $hero = $data['hero'] ?? [];
    [$h1, $h1Accent] = \App\Support\Text::accent($hero['title'] ?? $destination->name.' Golf Courses');
    $why = $data['why'] ?? null;
    [$whyTitle, $whyAccent] = \App\Support\Text::accent($why['title'] ?? '', 2);
    $list = $data['courses'] ?? [];
    [$listTitle, $listAccent] = \App\Support\Text::accent($list['title'] ?? $destination->name.' Golf Courses', 2);
@endphp

@section('content')
@include('partials.geg.hero', ['image' => $data['hero_image'] ?? null, 'stem' => 'geg-country-'.$destination->slug, 'eyebrow' => $hero['eyebrow'] ?? null,
    'title' => $h1, 'accent' => $h1Accent, 'text' => $hero['text'] ?? null, 'ticker' => $data['ticker'] ?? [],
    'tickerFlush' => in_array($destination->slug, \App\Http\Controllers\GolfCourseController::FLUSH_TICKER, true)])

@if($why)
    @include('partials.geg.why', ['image' => $why['image'] ?? null, 'stem' => 'geg-courses-why', 'eyebrow' => $why['eyebrow'] ?? null, 'title' => $whyTitle, 'accent' => $whyAccent,
        'text' => $why['text'] ?? null, 'points' => $why['points'] ?? [], 'button' => false])   {{-- no "Browse all golf courses" button (owner's request 2026-12-04) --}}
@endif

{{-- Course list as on goeurogolf.com: 3 columns in a 1370px row, 20px apart (phones: one column, 10px), 6 per page with the
     source's pager (?courses=N works without JS; Alpine switches in place). Which courses and their order:
     GolfCourseController::COURSE_LISTS. --}}
@php
    $perPage = 6;
    $coursePages = max(1, (int) ceil($courses->count() / $perPage));
    $coursePage = min(max(1, request()->integer('courses', 1)), $coursePages);
@endphp
<section id="courses" class="home-sec scroll-mt-24 bg-brand-sky-light py-16" aria-labelledby="courses-title" x-data="{ page: {{ $coursePage }}, go(n) { this.page = n; this.$el.scrollIntoView({ behavior: 'smooth' }); } }">
    <div class="container-x [--cx:1370px]">
        @include('partials.geg.heading', ['eyebrow' => $list['eyebrow'] ?? 'Play somewhere extraordinary.', 'title' => $listTitle, 'accent' => $listAccent, 'dw' => 959, 'text' => $list['text'] ?? null, 'id' => 'courses-title', 'size' => 42, 'textSize' => 19])
        @if($courses->isNotEmpty())
            <ul class="mt-10 grid auto-rows-fr gap-2.5 md:grid-cols-2 md:gap-5 lg:grid-cols-3">
                @foreach($courses as $c)
                    @php $onPage = intdiv($loop->index, $perPage) + 1; @endphp
                    <li class="{{ $onPage === $coursePage ? '' : 'hidden' }}" x-effect="$el.classList.toggle('hidden', page !== {{ $onPage }})"><x-course-card :course="$c"/></li>
                @endforeach
            </ul>
            @include('partials.geg.pager', ['pages' => $coursePages, 'current' => $coursePage, 'param' => 'courses', 'anchor' => 'courses', 'label' => $destination->name.' golf courses pages'])
        @else
            <p class="mt-8 text-center text-ink-soft">Courses for {{ $destination->name }} are coming soon. Ask us for a tailored quote.</p>
        @endif
    </div>
</section>

@include('partials.geg.reviews')
@include('partials.geg.experience')
@include('partials.geg.savings')
@include('partials.geg.travel-band')
@include('partials.geg.contact-today')
@endsection
