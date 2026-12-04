@extends('layouts.app')
{{-- Experience tier page (Signature / Premium / Classic Golf Tour): hero + survey, the tier's packages, shared sections.
     Text: Admin > Tour types. --}}
@section('flush_footer', '1')
@php [$h1, $h1Accent] = \App\Support\Text::accent($type->name, 2); @endphp

@section('content')
@include('partials.geg.hero', ['image' => $type->image, 'eyebrow' => 'Golf beyond the ordinary.', 'title' => $h1, 'accent' => $h1Accent, 'text' => $type->summary])

<section class="home-sec bg-brand-sky-light py-16" aria-labelledby="tier-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Play the extraordinary.', 'title' => 'Explore Our', 'accent' => $type->name.'s', 'id' => 'tier-title'])
        @if($type->description)<div class="geg-prose mx-auto mt-6 max-w-3xl text-center">{!! $type->description !!}</div>@endif
        @if($packages->isNotEmpty())
            <div class="mt-10 grid gap-2.5 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
                @foreach($packages as $p)<x-geg-package-card :package="$p"/>@endforeach
            </div>
        @else
            <div class="mt-8 text-center"><button type="button" class="btn btn-primary" @click="$store.modal.show()">Get a Quote</button></div>
        @endif
    </div>
</section>

@include('partials.geg.reviews')
@include('partials.geg.experience')
@include('partials.geg.how')
@include('partials.geg.faq', ['faqs' => $faqs, 'title' => 'Questions about '.$type->name.'s', 'intro' => ''])
@include('partials.geg.contact-today')
@endsection
