{{-- Testimonials, a copy of goeurogolf.com/guest-reviews-ratings/: survey hero ("Trusted by Golfers. Remembered for the
     Experience."), "What Our Golfers Are Saying" review cards (Admin > Testimonials), then the shared sections. --}}
@php
    $page = \App\Models\Page::where('key', 'testimonials')->first();
    $hero = $page?->data['hero'] ?? [];
    [$heroTitle, $heroAccent] = \App\Support\Text::accent($hero['title'] ?? 'Trusted by Golfers. Remembered for the Experience.', 3);
    $count = $site['google_reviews_count'] ?? '';
@endphp
@extends('layouts.inner', ['heroTitleSize' => 51, 'heroTitle' => $heroTitle, 'heroAccent' => $heroAccent, 'heroText' => $hero['text'] ?? 'Discover what our guests have to say about their GoEuroGolf experience — from exceptional courses and destinations to seamless, personalised service.'])

@section('main')
    @if(($site['google_rating_enabled'] ?? '0') === '1' && ($site['google_rating'] ?? ''))
        <p class="text-center text-sm text-ink-soft"><x-stars :rating="(float) $site['google_rating']" badge class="text-brand-gold-dark"/> Excellent &bull; {{ $count ? $count.'+ ' : '' }}Reviews on Google</p>
    @endif
    <h2 class="geg-h2 mt-3 text-center">What Our Golfers Are <em class="geg-accent">Saying</em></h2>
    @if($testimonials->isEmpty())
        <p class="mt-8 text-center text-ink-soft">Reviews are on their way.</p>
    @else
        <ul class="mt-10 grid gap-6 md:grid-cols-2">
            @foreach($testimonials as $t)
                <li class="flex flex-col border border-gray-200 bg-brand-sky-light p-6">
                    <x-icon name="quote" class="size-8 text-brand-gold-dark"/>
                    <blockquote class="mt-3 flex-1 text-base font-light italic leading-relaxed text-[#626d84]">&ldquo;{{ $t->quote }}&rdquo;</blockquote>
                    <p class="mt-5 flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-full bg-brand-navy font-display text-white" aria-hidden="true">{{ mb_substr($t->name, 0, 1) }}</span>
                        <span><span class="block font-medium text-brand-navy-dark">{{ $t->name }}</span>@if($t->source)<span class="block text-xs text-ink-soft">{{ $t->source }}</span>@endif</span>
                    </p>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
