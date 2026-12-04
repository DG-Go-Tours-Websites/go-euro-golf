{{-- About Us, a copy of goeurogolf.com/about-us/ (section order and layout measured 2026-12-04 at 1897px and 390px):
     survey hero, then
     1. "About Us": text (555px column, 10px padding) beside a rounded photo (geg-about) of the same height; phones: text, then
        a 200px photo;
     2. the award line on a navy pill (#181E2E, 50px radius, Italiana 28px white, centred); phones: full width;
     3. "Welcome to Unbeatable Golfing Deals": rounded photo (geg-about-2) on the left, text on the right; phones: photo, then
        text;
     then The Go Euro Golf Experience, How it works, the Google reviews band and a closing Contact Us Today with only its
     first paragraph (owner's request 2026-12-04; the source About page has none).
     The text is the About page (Admin > Pages > About): everything before the second heading is block 1, its last
     paragraph is the award line, the second heading and what follows is block 3. Hero copy: the page's data.hero. --}}
@php
    $hero = $page->data['hero'] ?? [];
    [$heroTitle, $heroAccent] = \App\Support\Text::accent($hero['title'] ?? 'Embark on a European Golfing Adventure with GoEuroGolf', 1);

    // Split the About text (already sanitised by Html::clean on save) into the source's three pieces.
    $html = trim($content);
    $cut = stripos($html, '<h2');
    $first = $cut === false ? $html : substr($html, 0, $cut);
    $second = $cut === false ? '' : substr($html, $cut);
    $award = '';
    if ($second !== '' && preg_match_all('#<p\b[^>]*>.*?</p>#is', $first, $m, PREG_OFFSET_CAPTURE) && count($m[0]) > 1) {
        [$last, $at] = end($m[0]);
        $award = trim(strip_tags($last));
        $first = substr($first, 0, $at).substr($first, $at + strlen($last));
    }
    $welcome = '';
    if (preg_match('#^\s*<h2\b[^>]*>(.*?)</h2>#is', $second, $h)) {
        $welcome = trim(strip_tags($h[1]));
        $second = substr($second, strlen($h[0]));
    }
    [$welcomeTitle, $welcomeAccent] = \App\Support\Text::accent($welcome, 2);
    $photo1 = \App\Models\Media::byStem('geg-about');
    $photo2 = \App\Models\Media::byStem('geg-about-2');
    // Body text: Jost 18px / 27px light, 16px between paragraphs; centred on phones, left from lg.
    $aboutText = '[&_a]:underline [&_li]:mb-2 [&_p]:mb-4 [&_p]:text-lg [&_p]:font-light [&_p]:leading-[27px] [&_p]:text-[#181e2e] [&_ul]:mb-4 [&_ul]:list-disc [&_ul]:pl-8 [&_ul]:text-left';
    $aboutHeading = 'font-display text-[30px] font-semibold leading-[36px] text-[#181e2e] lg:text-[45px]';
@endphp
@extends('layouts.inner', ['heroWidth' => 675, 'heroRating' => true, 'heroImage' => $page->data['hero_image'] ?? null, 'heroEyebrow' => $hero['eyebrow'] ?? null, 'heroTitle' => $heroTitle, 'heroAccent' => $heroAccent, 'heroText' => $hero['text'] ?? null,
    'reviews' => true, 'contactTodayShort' => true])

@section('after')
    {{-- 1. About Us: 90px top / bottom (45px on phones), 1140px row, 30px between the columns --}}
    <section class="bg-white px-[15px] py-[45px] sm:px-[60px] lg:py-[90px]" aria-labelledby="about-title">
        <div class="mx-auto flex max-w-[1140px] flex-col lg:flex-row lg:gap-[30px]">
            <div class="p-2.5 text-center lg:w-[555px] lg:shrink-0 lg:text-left">
                <h2 id="about-title" class="{{ $aboutHeading }} lg:leading-[70px]">About <em class="geg-accent">Us</em></h2>
                <div class="mt-5 {{ $aboutText }}">{!! $first !!}</div>
            </div>
            <div class="relative h-[200px] overflow-hidden rounded-xl bg-brand-mist lg:h-auto lg:w-[555px] lg:shrink-0">
                @if($photo1)<x-picture :path="$photo1->path" :alt="$photo1->alt" sizes="(min-width: 1024px) 555px, 92vw" class="absolute inset-0 h-full w-full object-cover"/>@endif
            </div>
        </div>
    </section>

    {{-- 2. Award line: navy pill, 10px padding + 15px around the heading --}}
    @if($award)
        <section class="bg-white sm:px-[60px]" aria-label="Awards">
            <div class="mx-auto max-w-[1140px] rounded-[50px] bg-[#181e2e] p-2.5">
                <p class="p-[15px] text-center font-display text-[28px] font-semibold leading-[35px] text-white">{{ $award }}</p>
            </div>
        </section>
    @endif

    {{-- 3. Welcome to Unbeatable Golfing Deals: photo left, text right (phones: photo first, 30px, text) --}}
    @if($welcome)
        <section class="bg-white px-[15px] py-[45px] sm:px-[60px] lg:py-[90px]" aria-labelledby="welcome-title">
            <div class="mx-auto flex max-w-[1140px] flex-col gap-[30px] lg:flex-row">
                <div class="relative h-[200px] overflow-hidden rounded-xl bg-brand-mist lg:h-auto lg:w-[555px] lg:shrink-0">
                    @if($photo2)<x-picture :path="$photo2->path" :alt="$photo2->alt" sizes="(min-width: 1024px) 555px, 92vw" class="absolute inset-0 h-full w-full object-cover"/>@endif
                </div>
                <div class="p-2.5 text-center lg:w-[555px] lg:shrink-0 lg:text-left">
                    <h2 id="welcome-title" class="{{ $aboutHeading }} lg:leading-[50px]">{{ $welcomeTitle }}@if($welcomeAccent) <em class="geg-accent">{{ $welcomeAccent }}</em>@endif</h2>
                    <div class="mt-5 {{ $aboutText }}">{!! $second !!}</div>
                </div>
            </div>
        </section>
    @endif
@endsection
