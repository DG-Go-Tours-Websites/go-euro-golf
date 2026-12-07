@extends('layouts.app')
{{-- /destinations, a copy of goeurogolf.com/destinations/ (2026-12-03): hero + survey, country tiles, all golf trips,
     experience, how it works. Hero copy: Admin > Pages "Destinations" (data.hero); tile text: Admin > Destinations "Card text". --}}
@section('flush_footer', '1')
@php
    $hero = $page->data['hero'] ?? [];
    [$h1, $h1Accent] = \App\Support\Text::accent($hero['title'] ?? 'Embark on a European Golfing Adventure with GoEuroGolf', 1);
@endphp

@section('content')
@include('partials.geg.hero', ['width' => 675, 'rating' => true, 'tickerStyle' => 'perks', 'ticker' => ['Save Up To 27%', 'Premium Service', 'Explore More Options', 'Zero Risk, All Reward'], 'image' => $page->data['hero_image'] ?? null, 'eyebrow' => $hero['eyebrow'] ?? null, 'title' => $h1, 'accent' => $h1Accent, 'text' => $hero['text'] ?? null])

<section class="home-sec bg-[#f2f0eb] py-16" aria-labelledby="dest-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Destinations', 'title' => 'Travel in Style with Our Guided', 'accent' => 'Golfing Tours!', 'id' => 'dest-title', 'dw' => 973,
            'text' => 'Embark on a journey of luxury and excitement with our guided golfing tours across Europe. Experience world-class courses, impeccable accommodations, and unparalleled service every step of the way.'])
        <ul class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($destinations as $d)
                @php $m = \App\Models\Media::byStem('geg-dest-'.$d->slug) ?? \App\Models\Media::forPath($d->image); @endphp
                <li>
                    <a href="{{ route('destinations.show', $d->slug) }}" class="group relative block h-[24rem] lg:h-[500px] overflow-hidden bg-brand-navy text-white">
                        @if($m)<x-picture :path="$m->path" alt="" sizes="(min-width: 1024px) 30vw, (min-width: 640px) 45vw, 92vw" class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105"/>@endif
                        <span class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/15 to-transparent"></span>
                        <span class="absolute inset-x-6 bottom-6">
                            <span class="block font-display text-3xl lg:text-[28px] lg:font-semibold">{{ $d->name }}</span>
                            @if($d->card_text)<span class="mt-2 block text-xs font-normal text-[#d4ccb7]">{{ $d->card_text }}</span>@endif
                            <span class="mt-4 inline-flex items-center gap-1.5 text-sm">Discover the course <x-icon name="arrow-right" class="size-4"/></span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>

@if($packages->isNotEmpty())
<section class="home-sec bg-brand-sky-light py-16" aria-labelledby="trips-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Packages', 'title' => 'Explore Our', 'accent' => 'Golf Trips!', 'id' => 'trips-title'])
        <div class="mt-10 grid gap-2.5 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
            @foreach($packages as $p)<x-geg-package-card :package="$p"/>@endforeach
        </div>
    </div>
</section>
@endif

@include('partials.geg.experience')
@include('partials.geg.how')
@include('partials.geg.reviews')
@include('partials.geg.contact-today')
@endsection
