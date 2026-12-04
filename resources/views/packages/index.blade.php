@extends('layouts.app')
{{-- All golf trips with country and tier filters (the platform's package listing, in the goeurogolf.com look). --}}
@section('flush_footer', '1')

@section('content')
@include('partials.geg.hero', ['stem' => 'geg-page-hero', 'eyebrow' => 'Golf beyond the ordinary.', 'title' => 'Explore Our', 'accent' => 'Golf Trips',
    'text' => 'Golf tour packages across '.$destinations->pluck('name')->join(', ', ' and ').'. Filter by country or tier, then ask for your free quote.'])

<section class="home-sec bg-brand-sky-light py-12" aria-label="Golf trips">
    <div class="container-x">
        <form method="GET" action="{{ route('packages.index') }}" class="grid items-end gap-4 bg-white p-4 shadow-sm sm:grid-cols-[1fr_1fr_auto] sm:p-5" aria-label="Filter golf trips">
            <div>
                <label for="f-dest" class="field-label">Country</label>
                <select id="f-dest" name="destination" class="field-input">
                    <option value="">All countries</option>
                    @foreach($destinations as $d)<option value="{{ $d->slug }}" @selected($dest?->id === $d->id)>{{ $d->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="f-type" class="field-label">Tier</label>
                <select id="f-type" name="type" class="field-input">
                    <option value="">All tiers</option>
                    @foreach($types as $t)<option value="{{ $t->slug }}" @selected($type?->id === $t->id)>{{ $t->name }}</option>@endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button class="btn btn-primary" type="submit">Filter</button>
                @if($type || $dest)<a class="btn btn-outline" href="{{ route('packages.index') }}">Reset</a>@endif
            </div>
        </form>

        <p class="mt-8 text-sm text-ink-soft" role="status">{{ $packages->count() }} {{ \Illuminate\Support\Str::plural('golf trip', $packages->count()) }}@if($dest) in {{ $dest->name }}@endif @if($type) &middot; {{ $type->name }}@endif</p>
        @if($packages->isNotEmpty())
            <div class="mt-4 grid gap-2.5 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
                @foreach($packages as $p)<x-geg-package-card :package="$p" heading-tag="h2"/>@endforeach
            </div>
        @else
            <div class="mt-6 bg-white p-8 text-center">
                <p class="text-ink-soft">No golf trips match these filters yet. Tell us what you have in mind and we will build it for you.</p>
                <button type="button" class="btn btn-primary mt-4" @click="$store.modal.show()">Get a Quote</button>
            </div>
        @endif
    </div>
</section>

@include('partials.geg.experience')
@include('partials.geg.how')
@include('partials.geg.contact-today')
@endsection
