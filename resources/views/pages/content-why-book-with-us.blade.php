{{-- Why Book With Us, a copy of goeurogolf.com/why-book-with-us/ (section order and layout measured 2026-12-04 at 1897px and
     390px): survey hero with the review badge, then
     1. "Start Planning Your Dream Golf Vacation" (Italiana 45px, centred) above the intro line on a navy pill (Italiana 28px
        white; phones 30px / 18px);
     2. the ten reasons as cream cards (#FFF7EA, 24px radius, 30/20/20px padding) in a 1600px row of five, 20px apart: number
        (Italiana 74px italic + 70px gold rule), title (Italiana 22px), text (Jost 18px light); phones: one column;
     3. Contact Us Today, photo variant (photo left, text, "Contact us", the R&A logo);
     then The Go Euro Golf Experience, How it works and the Google reviews band.
     Text: the page (Admin > Pages): first heading + paragraph = block 1; then each reason is a number heading ("01"), a
     title heading and its paragraph. Picked by PageController::show (pages/content-{slug}). --}}
@php
    [$heroTitle, $heroAccent] = \App\Support\Text::accent($hero['title'] ?? $page->title, 1);

    // Split the page text (sanitised by Html::clean on save): <h2>, <p>, then repeated <h2>NN</h2><h2>title</h2><p>…</p>.
    // Variable names are prefixed (wb…): this view's variables are visible to the partials it includes ($tag, $text, $m
    // are used by them).
    preg_match_all('#<(h2|p)\b[^>]*>(.*?)</\1>#is', $content, $wbBlocks, PREG_SET_ORDER);
    $wbPlain = fn ($html) => trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $introTitle = '';
    $introText = '';
    $reasons = [];
    foreach ($wbBlocks as [, $wbTag, $wbInner]) {
        $wbPart = $wbPlain($wbInner);
        if ($wbTag === 'h2' && preg_match('/^\d{1,2}$/', $wbPart)) {
            $reasons[] = ['n' => $wbPart, 'title' => '', 'html' => ''];
        } elseif (! $reasons) {
            $wbTag === 'h2' && ! $introTitle ? $introTitle = $wbPart : ($introText .= ($introText ? ' ' : '').$wbPart);
        } elseif ($wbTag === 'h2' && $reasons[array_key_last($reasons)]['title'] === '') {
            $reasons[array_key_last($reasons)]['title'] = $wbPart;
        } else {
            $reasons[array_key_last($reasons)]['html'] .= '<p>'.$wbInner.'</p>';
        }
    }
    [$introMain, $introAccent] = \App\Support\Text::accent($introTitle ?: 'Start Planning Your Dream Golf Vacation', 3);
@endphp
@extends('layouts.inner', ['heroWidth' => 675, 'heroRating' => true, 'heroImage' => $page->data['hero_image'] ?? null, 'heroEyebrow' => $hero['eyebrow'] ?? null, 'heroTitle' => $heroTitle, 'heroAccent' => $heroAccent, 'heroText' => $hero['text'] ?? null,
    'experience' => true, 'how' => true, 'reviews' => true, 'contactToday' => false])

@section('after')
    {{-- 1. Start planning: 90px above (30px on phones), heading, 20px, the navy pill --}}
    <section class="bg-white px-[30px] pb-[30px] pt-[30px] sm:px-[60px] lg:pb-0 lg:pt-[90px]" aria-labelledby="planning-title">
        <div class="mx-auto max-w-[1140px]">
            <h2 id="planning-title" class="text-center font-display text-[30px] font-semibold leading-[36px] text-[#181e2e] lg:text-[45px] lg:leading-[70px]">{{ $introMain }}@if($introAccent) <em class="geg-accent">{{ $introAccent }}</em>@endif</h2>
            @if($introText)
                <div class="mt-5 rounded-[50px] bg-[#181e2e] p-2.5">
                    <p class="p-[15px] text-center font-display text-lg font-semibold leading-[35px] text-white lg:text-[28px]">{{ $introText }}</p>
                </div>
            @endif
        </div>
    </section>

    {{-- 2. The reasons: 90px top / bottom (15px on phones), five cream cards a row in 1600px, 20px apart --}}
    @if($reasons)
        <section class="bg-white px-[15px] py-[15px] sm:px-[60px] lg:py-[90px]" aria-label="Reasons to book with us">
            <ul class="mx-auto grid max-w-[1600px] gap-5 md:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5">
                @foreach($reasons as $r)
                    <li class="rounded-[24px] bg-brand-sky-light px-5 pb-5 pt-[30px]">
                        <p class="flex h-[21px] items-center gap-3 font-display text-[74px] italic leading-none tracking-[1.28px] text-[#181e2e]" aria-hidden="true">{{ $r['n'] }}<span class="mt-5 h-px w-[70px] shrink-0 bg-gradient-to-r from-[#d4af37] via-[#ffb133] to-transparent"></span></p>
                        <h3 class="mt-10 min-h-[44px] font-display text-[22px] font-semibold leading-[22px] tracking-[1px] text-[#181e2e]"><span class="sr-only">{{ (int) $r['n'] }}. </span>{{ $r['title'] }}</h3>
                        <div class="mt-[26px] font-sans text-lg font-light leading-[27px] text-[#181e2e]/[.87] [&_p]:mb-4">{!! $r['html'] !!}</div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- 3. Contact Us Today with the photo, before the shared sections (as on the source) --}}
    @include('partials.geg.contact-today', ['variant' => 'photo'])
@endsection
