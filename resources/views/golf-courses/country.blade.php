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
    'title' => $h1, 'accent' => $h1Accent, 'text' => $hero['text'] ?? null, 'ticker' => $data['ticker'] ?? []])

@if($why)
    @include('partials.geg.why', ['image' => $why['image'] ?? null, 'stem' => 'geg-courses-why', 'eyebrow' => $why['eyebrow'] ?? null, 'title' => $whyTitle, 'accent' => $whyAccent,
        'text' => $why['text'] ?? null, 'points' => $why['points'] ?? [], 'button' => ['Browse all golf courses', '#courses']])
@endif

<section id="courses" class="home-sec scroll-mt-24 bg-brand-sky-light py-16" aria-labelledby="courses-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => $list['eyebrow'] ?? 'Play somewhere extraordinary.', 'title' => $listTitle, 'accent' => $listAccent, 'text' => $list['text'] ?? null, 'id' => 'courses-title'])
        @if($courses->isNotEmpty())
            <ul class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($courses as $c)<li><x-course-card :course="$c"/></li>@endforeach
            </ul>
            <p class="mt-6 text-center text-sm text-ink-soft">Showing all {{ $courses->count() }} {{ \Illuminate\Support\Str::plural('course', $courses->count()) }}</p>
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
