@extends('layouts.app')
{{-- One golf course, a copy of goeurogolf.com/golf-course/{slug}/ (2026-12-03): photo hero with the survey, facts bar,
     five tabs (text + photo), "Discover Golf Packages for This Course", reviews, experience, contact. Admin > Golf courses. --}}
@section('flush_footer', '1')
@php
    $tabs = $course->tabs();
    $facts = $course->facts();
    $photos = array_values(array_filter(array_merge([$course->image], $course->gallery ?? [])));
    $icons = ['Year Founded' => 'calendar', 'No. of Holes' => 'flag', 'No. of Par' => 'star', 'Total Length' => 'arrow-right'];
@endphp

@section('content')
@if($m = \App\Models\Media::forPath($course->image))
    @push('head')<link rel="preload" as="image" href="{{ $m->url(1280) }}" imagesrcset="{{ $m->srcset() }}" imagesizes="100vw" fetchpriority="high">@endpush
@endif
<section class="relative isolate overflow-hidden bg-brand-navy text-white" aria-labelledby="hero-title">
    @if($course->image)<x-picture :path="$course->image" alt="" priority hires sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand-navy-dark/85 via-brand-navy-dark/55 to-brand-navy-dark/40" aria-hidden="true"></div>
    <div class="container-x [--cx:1420px] grid items-center gap-8 pb-10 pt-24 sm:pt-32 lg:min-h-[36rem] lg:grid-cols-2 xl:grid-cols-[690px_1fr] lg:gap-14 lg:pt-36">
        <div class="mobile-center">
            <p class="inline-flex items-center gap-2 text-xs text-white/90"><x-stars :rating="5" class="text-brand-gold"/> Excellent Reviews on Google</p>
            <h1 id="hero-title" class="geg-hero-title geg-hero-title-42 mt-3 text-4xl text-white sm:text-5xl">{{ $course->name }}</h1>
            @if($course->destination)<p class="mt-3 text-[0.7rem] uppercase tracking-[0.2em] text-brand-gold">{{ collect([$course->region ? ucwords(strtolower($course->region)) : null, $course->destination->name])->filter()->join(' · ') }}</p>@endif
        </div>
        <div class="text-left"><x-hero-survey/></div>
    </div>
    @if($facts)
        <div class="border-t border-white/10 bg-brand-navy-dark/80">
            <dl class="container-x grid grid-cols-2 gap-6 py-6 lg:grid-cols-4">
                @foreach($facts as $label => $value)
                    <div>
                        <dt class="flex items-center gap-3 text-[0.62rem] uppercase tracking-[0.16em] text-white/70"><span class="grid size-9 shrink-0 place-items-center border border-brand-gold/60 text-brand-gold"><x-icon :name="$icons[$label] ?? 'flag'" class="size-4"/></span>{{ $label }}:</dt>
                        <dd class="mt-2 whitespace-pre-line text-sm font-medium">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endif
</section>

@if($tabs)
<section class="home-sec bg-brand-sky-light py-16" aria-label="About {{ $course->name }}" x-data="{ tab: @js(array_key_first($tabs)) }">
    <div class="container-x">
        <div class="bg-white shadow-[0_10px_40px_-24px_rgb(31_37_53/.5)]">
            <div class="flex overflow-x-auto border-b border-gray-200 [scrollbar-width:none]" role="tablist" aria-label="Course information">
                @foreach($tabs as $col => [$title])
                    <button type="button" role="tab" id="tab-{{ $col }}" aria-controls="panel-{{ $col }}" :aria-selected="tab === '{{ $col }}'" :tabindex="tab === '{{ $col }}' ? 0 : -1"
                            class="shrink-0 px-5 py-4 text-[0.7rem] font-medium uppercase tracking-[0.16em] transition sm:px-7"
                            :class="tab === '{{ $col }}' ? 'bg-brand-navy text-white' : 'text-ink hover:bg-brand-mist'" @click="tab = '{{ $col }}'">{{ $title }}</button>
                @endforeach
            </div>
            @foreach($tabs as $col => [$title, $html])
                @php $photo = $photos[$loop->index % max(1, count($photos))] ?? null; @endphp
                <div id="panel-{{ $col }}" role="tabpanel" aria-labelledby="tab-{{ $col }}" x-show="tab === '{{ $col }}'" @if(! $loop->first) x-cloak @endif
                     class="grid gap-8 p-6 sm:p-8 lg:grid-cols-2">
                    <div class="geg-prose geg-tab text-[0.92rem]">
                        <h2 class="sr-only">{{ $title }}</h2>
                        {{-- copied tab text uses h4 sub-headings: shown as h3 under the tab's h2 (valid heading order) --}}
                        {!! preg_replace('~<(/?)h4>~', '<$1h3>', $html) !!}
                    </div>
                    @if($photo)<div class="relative aspect-[4/3] overflow-hidden bg-brand-mist"><x-picture :path="$photo" alt="{{ $course->name }}" sizes="(min-width: 1024px) 40vw, 90vw" class="absolute inset-0 h-full w-full object-cover"/></div>@endif
                </div>
            @endforeach
        </div>
        <div class="mt-10 text-center"><button type="button" class="btn btn-primary" data-title="Enquire about {{ $course->name }}" @click="$store.modal.show({form:'header_modal', ...$el.dataset})">Get Quote Now <x-icon name="arrow-right" class="size-4"/></button></div>
    </div>
</section>
@endif

@if($packages->isNotEmpty())
<section class="home-sec bg-white py-16" aria-labelledby="course-packages-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Explore our golf packages', 'title' => 'Discover Golf Packages for', 'accent' => 'This Course', 'dw' => 973, 'id' => 'course-packages-title',
            'text' => 'Explore curated golf packages featuring this exceptional course, with handpicked stays, memorable experiences, and seamless travel arrangements. Find the perfect golf escape and discover a journey tailored to the way you love to play.'])
        <div class="mt-10 grid gap-2.5 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
            @foreach($packages as $p)<x-geg-package-card :package="$p"/>@endforeach
        </div>
    </div>
</section>
@endif

@include('partials.geg.reviews')
@include('partials.geg.experience')
@include('partials.geg.contact-today')
@endsection
