{{-- About Us, a copy of goeurogolf.com/about-us/: survey hero, the About text (Admin > Pages > About), then the shared
     sections. Hero copy: the page's data.hero (copied from the source by `php artisan source:import`). --}}
@php
    $hero = $page->data['hero'] ?? [];
    [$heroTitle, $heroAccent] = \App\Support\Text::accent($hero['title'] ?? 'Embark on a European Golfing Adventure with GoEuroGolf', 1);
@endphp
@extends('layouts.inner', ['heroImage' => $page->data['hero_image'] ?? null, 'heroEyebrow' => $hero['eyebrow'] ?? null, 'heroTitle' => $heroTitle, 'heroAccent' => $heroAccent, 'heroText' => $hero['text'] ?? null])

@section('main')
    <h2 class="geg-h2 text-center">About <em class="geg-accent">Us</em></h2>
    <div class="geg-prose mt-8">{!! $content !!}</div>
@endsection
