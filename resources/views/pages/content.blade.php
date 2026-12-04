{{-- Content pages copied from goeurogolf.com (How to Book, Why Book With Us, Careers, Become a Supplier, Press, Price
     Guarantee, Partners): survey hero with the page's headline (H1) and intro, the page text, then the shared sections.
     Edit in Admin > Pages (text, SEO); the hero copy is the page's data.hero. --}}
@php
    [$heroTitle, $heroAccent] = \App\Support\Text::accent($hero['title'] ?? $page->title, 1);
@endphp
@extends('layouts.inner', ['heroWidth' => in_array($page->slug, ['how-to-book', 'why-book-with-us', 'careers'], true) ? 675 : 690, 'heroImage' => $page->data['hero_image'] ?? null, 'heroEyebrow' => $hero['eyebrow'] ?? null, 'heroTitle' => $heroTitle, 'heroAccent' => $heroAccent, 'heroText' => $hero['text'] ?? null])

@section('main')
    <div class="geg-prose">{!! $content !!}</div>
    <p class="mt-10 text-center"><button type="button" class="btn btn-primary" @click="$store.modal.show()">Get A Quote</button></p>
@endsection

@section('after')
    @if($packages->isNotEmpty())
        <section class="home-sec bg-brand-sky-light py-16" aria-labelledby="page-pkgs">
            <div class="container-x">
                @include('partials.geg.heading', ['id' => 'page-pkgs', 'eyebrow' => 'Golf beyond the ordinary.', 'title' => 'Explore Our', 'accent' => 'Golf Trips'])
                <div class="mt-10 grid gap-2.5 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
                    @foreach($packages as $p)<x-geg-package-card :package="$p"/>@endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
