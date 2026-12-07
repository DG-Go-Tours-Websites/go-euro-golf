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
    'text' => $destination->summary, 'ticker' => \App\Support\Text::lines($destination->places),
    'tickerFlush' => in_array($destination->slug, \App\Http\Controllers\DestinationController::FLUSH_TICKER, true)])

{{-- Packages: 6 per page with the source's pager (?trips=N works without JS; Alpine switches in place), in the source's
     order where DestinationController::COUNTRY_PACKAGES lists it --}}
@php
    $perPage = 6;
    $tripPages = max(1, (int) ceil($packages->count() / $perPage));
    $tripPage = min(max(1, request()->integer('trips', 1)), $tripPages);
@endphp
<section id="country-packages" class="home-sec scroll-mt-24 bg-brand-sky-light py-16" aria-labelledby="packages-title" x-data="{ page: {{ $tripPage }}, go(n) { this.page = n; this.$el.scrollIntoView({ behavior: 'smooth' }); } }">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Play the extraordinary.', 'title' => $pkTitle, 'accent' => $pkAccent, 'id' => 'packages-title'])
        @if($packages->isNotEmpty())
            <div class="mt-10 grid gap-2.5 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
                @foreach($packages as $p)
                    @php $onPage = intdiv($loop->index, $perPage) + 1; @endphp
                    <x-geg-package-card :package="$p" class="{{ $onPage === $tripPage ? '' : 'hidden' }}" x-effect="$el.classList.toggle('hidden', page !== {{ $onPage }})"/>
                @endforeach
            </div>
            @include('partials.geg.pager', ['pages' => $tripPages, 'current' => $tripPage, 'param' => 'trips', 'anchor' => 'country-packages', 'label' => $destination->name.' golf trips pages'])
        @else
            <p class="mt-8 text-center text-ink-soft">Tell us what you have in mind and we will tailor a {{ $destination->name }} golf trip for you.</p>
            <div class="mt-6 text-center"><button type="button" class="btn btn-primary" @click="$store.modal.show()">Get a Quote</button></div>
        @endif
    </div>
</section>

@if($destination->why_title)
    @include('partials.geg.why', ['hidePhotoOnPhone' => true, 'stem' => 'geg-country-why', 'title' => $whyTitle, 'accent' => $whyAccent,
        'text' => trim(strip_tags((string) $destination->description)), 'points' => \App\Support\Text::lines($destination->why_points)])
@endif

@include('partials.geg.reviews')
@include('partials.geg.experience')
@include('partials.geg.savings')
@include('partials.geg.faq', ['faqs' => $faqs, 'title' => 'Questions about '.$destination->name, 'intro' => ''])
@include('partials.geg.contact-today')
@endsection
