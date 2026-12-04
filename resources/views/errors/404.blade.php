@extends('layouts.app', ['seo' => \App\Support\Seo::make('Page not found', 'Sorry, we could not find that page.', ['noindex' => true])])

@section('solid_header', '1')
@section('content')
<section class="py-24 bg-brand-mist">
    <div class="container-x max-w-xl text-center">
        <p class="font-display text-8xl italic text-brand-gold">404</p>
        <h1 class="text-4xl sm:text-5xl mt-2">We could not find that page</h1>
        <p class="mt-3 text-ink-soft text-lg">It may have moved. Try the home page, our destinations or the golf courses.</p>
        <p class="mt-6 flex justify-center gap-3 flex-wrap"><x-button :href="route('home')">Home</x-button><x-button :href="route('destinations.index')" variant="outline">Destinations</x-button><x-button :href="route('golf-courses.index')" variant="outline">Golf courses</x-button></p>
    </div>
</section>
@endsection
