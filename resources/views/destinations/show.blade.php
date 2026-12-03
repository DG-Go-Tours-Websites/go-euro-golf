@extends('layouts.app')
{{-- Country page, a copy of goeurogolf.com/{country}/ (2026-12-03). Copy: Admin > Destinations. --}}
@section('flush_footer', '1')
@php
    [$h1, $h1Accent] = \App\Support\Text::accent($destination->headline ?: $destination->name.' Golf Tours');
    [$whyTitle, $whyAccent] = \App\Support\Text::accent($destination->why_title, 3);
    [$pkTitle, $pkAccent] = \App\Support\Text::accent($destination->packages_title ?: 'Discover '.$destination->name.'’s Finest Links', 1);
@endphp

@section('content')
@include('partials.geg.hero', ['stem' => 'geg-country-hero', 'eyebrow' => $destination->tagline, 'title' => $h1, 'accent' => $h1Accent,
    'text' => $destination->summary, 'ticker' => \App\Support\Text::lines($destination->places)])

<section class="home-sec bg-brand-sky-light py-16" aria-labelledby="packages-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Play the extraordinary.', 'title' => $pkTitle, 'accent' => $pkAccent, 'id' => 'packages-title'])
        @if($packages->isNotEmpty())
            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($packages as $p)<x-geg-package-card :package="$p"/>@endforeach
            </div>
        @else
            <p class="mt-8 text-center text-ink-soft">Tell us what you have in mind and we will tailor a {{ $destination->name }} golf trip for you.</p>
            <div class="mt-6 text-center"><button type="button" class="btn btn-primary" @click="$store.modal.show()">Get a Quote</button></div>
        @endif
    </div>
</section>

@if($destination->why_title)
    @include('partials.geg.why', ['stem' => 'geg-country-why', 'title' => $whyTitle, 'accent' => $whyAccent,
        'text' => trim(strip_tags((string) $destination->description)), 'points' => \App\Support\Text::lines($destination->why_points)])
@endif

@include('partials.geg.reviews')
@include('partials.geg.experience')
@include('partials.geg.savings')
@include('partials.geg.faq', ['faqs' => $faqs, 'title' => 'Questions about '.$destination->name, 'intro' => ''])
@include('partials.geg.contact-today')
@endsection
