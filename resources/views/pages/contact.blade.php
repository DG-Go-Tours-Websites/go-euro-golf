{{-- Contact Us, a copy of goeurogolf.com/contact-us/: survey hero, the Contact Us text (Admin > Pages > Contact) with the
     contact details (Admin > Site settings), the enquiry form, Stay Connected. --}}
@php
    $hero = $page->data['hero'] ?? [];
    [$heroTitle, $heroAccent] = \App\Support\Text::accent($hero['title'] ?? 'Embark on a European Golfing Adventure with GoEuroGolf', 1);
    $tel = preg_replace('/[^+\d]/', '', $site['phone'] ?? '');
    $address = $site['address'] ?? '';
    $boxes = array_filter([
        ($site['email'] ?? '') ? ['mail', 'Email', $site['email'], 'mailto:'.$site['email']] : null,
        $tel ? ['phone', 'Phone', $site['phone_display'] ?: $site['phone'], 'tel:'.$tel] : null,
        $address ? ['pin', 'Address', $address, 'https://www.google.com/maps/search/?api=1&query='.urlencode($address)] : null,
        ($site['hours'] ?? '') ? ['clock', 'Office hours', $site['hours'], null] : null,
        ($site['facebook_url'] ?? '') ? ['facebook', 'Facebook', 'facebook.com/goeurogolf', $site['facebook_url']] : null,
    ]);
@endphp
@extends('layouts.inner', ['heroImage' => $page->data['hero_image'] ?? null, 'heroEyebrow' => $hero['eyebrow'] ?? null, 'heroTitle' => $heroTitle, 'heroAccent' => $heroAccent, 'heroText' => $hero['text'] ?? null, 'contactToday' => false, 'how' => false])

@section('main')
    <div class="grid items-start gap-12 lg:grid-cols-2">
        <div>
            <div class="geg-prose">{!! $content !!}</div>
            <ul class="mt-8 space-y-3">
                @foreach($boxes as [$ic, $label, $value, $href])
                    <li>
                        @if($href)<a href="{{ $href }}" @if(str_starts_with($href, 'http')) target="_blank" rel="noopener" @endif class="flex items-center gap-4 border border-gray-200 bg-brand-sky-light px-5 py-4 hover:border-brand-gold">@else<div class="flex items-center gap-4 border border-gray-200 bg-brand-sky-light px-5 py-4">@endif
                            <span class="grid size-10 shrink-0 place-items-center rounded-full border border-brand-gold/60 text-brand-gold-dark"><x-icon :name="$ic" class="size-5"/></span>
                            <span><span class="block text-[0.68rem] uppercase tracking-[0.16em] text-ink-soft">{{ $label }}</span><span class="block break-words font-medium text-ink">{{ $value }}</span></span>
                        @if($href)</a>@else</div>@endif
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="border border-gray-200 bg-white p-5 shadow-[0_10px_40px_-24px_rgb(31_37_53/.5)] sm:p-7">
            <h2 class="text-center text-2xl">Get in <em class="geg-accent">Touch</em></h2>
            <p class="mb-5 mt-1 text-center text-sm text-ink-soft">Our golf travel specialists reply within 24 hours.</p>
            <x-enquiry-form form-id="contact" form-name="contact" :extras="true" submit-label="Submit"/>
        </div>
    </div>
@endsection
