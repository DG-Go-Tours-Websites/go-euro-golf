@extends('layouts.app')
{{-- Thank-you page, text as on goeurogolf.com/thank-you/. The enquiry_thank_you dataLayer event (Google Ads conversion) fires once, only straight after a real submission. --}}
@section('solid_header', '1')
@section('content')
<section class="bg-brand-sky-light py-20 sm:py-28">
    <div class="container-x max-w-2xl text-center">
        <span class="mx-auto grid size-16 place-items-center rounded-full bg-brand-gold text-brand-navy"><x-icon name="check" class="size-9"/></span>
        <p class="geg-eyebrow mt-6 justify-center">Your golf journey begins here</p>
        <h1 class="mt-3 text-5xl">Thank <em class="geg-accent">You</em></h1>
        <p class="mt-5 text-lg text-ink-soft">Your enquiry has been received. Our golf travel specialists will review your request and be in touch shortly to begin crafting your personalised European golf experience.</p>
        <p class="mt-8 flex flex-wrap justify-center gap-3"><a href="{{ route('destinations.index') }}" class="btn btn-primary">Explore destinations</a><a href="{{ route('golf-courses.index') }}" class="btn btn-outline">Golf courses</a></p>
    </div>
</section>

@if(!empty($done) && !empty($done['id']))
    <script>
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({ event: 'enquiry_thank_you', form_name: @json($done['form']), package_name: @json($done['package']), enquiry_id: @json($done['id']) });
    </script>
@endif
@endsection
