{{-- Join Our Team, a copy of goeurogolf.com/careers/ (section order and layout measured 2026-12-07 at 1897px and 390px):
     survey hero, then
     1. "Why Work with Us?": text (555px column, Jost 18px / 400 with bold lead-ins) beside a rounded photo (geg-careers-1) of the
        same height; phones: text, then a 300px photo;
     2. a full-width navy band: "How To Apply" and the "Have questions…" line (Italiana 28px white; phones 20px), two outlined
        buttons (View Open Positions, Contact HR; phones stacked full width);
     3. "Current Openings": rounded photo (geg-careers-2) left, text right (5px between intro and list, list 32px indent); phones:
        photo first;
     then The Go Euro Golf Experience, How it works and the Google reviews band (no Contact Us Today).
     Text: the page (Admin > Pages): the first heading + paragraphs = block 1; the second heading's paragraph = the band line;
     the third heading, its paragraph and list = block 3. Picked by PageController::show (pages/content-{slug}). --}}
@php
    [$crHeroTitle, $crHeroAccent] = \App\Support\Text::accent($hero['title'] ?? $page->title, 1);

    // Split on the <h2> headings (the text is sanitised by Html::clean on save). Prefixed names: see CLAUDE.md Gotchas.
    $crParts = preg_split('#(?=<h2\b)#i', trim($content), -1, PREG_SPLIT_NO_EMPTY);
    $crSection = function (?string $crHtml) {
        if (! $crHtml || ! preg_match('#^\s*<h2\b[^>]*>(.*?)</h2>(.*)$#is', $crHtml, $crM)) {
            return ['', ''];
        }

        return [trim(html_entity_decode(strip_tags($crM[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')), trim($crM[2])];
    };
    [$crWorkTitle, $crWorkHtml] = $crSection($crParts[0] ?? null);
    [$crApplyTitle, $crApplyHtml] = $crSection($crParts[1] ?? null);
    [$crOpenTitle, $crOpenHtml] = $crSection($crParts[2] ?? null);
    $crApplyLine = trim(html_entity_decode(strip_tags($crApplyHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    [$crWorkMain, $crWorkAccent] = \App\Support\Text::accent($crWorkTitle ?: 'Why Work with Us?', 2);
    [$crOpenMain, $crOpenAccent] = \App\Support\Text::accent($crOpenTitle ?: 'Current Openings', 1);
    $crPhoto1 = \App\Models\Media::byStem('geg-careers-1');
    $crPhoto2 = \App\Models\Media::byStem('geg-careers-2');
    // Body text: Jost 18px / 27px regular, 16px between paragraphs, bold lead-ins; centred on phones, left from lg.
    $crBody = '[&_li]:mb-0 [&_p]:mb-4 [&_p]:text-lg [&_p]:font-normal [&_p]:leading-[27px] [&_p]:text-[#181e2e] [&_strong]:font-bold [&_ul]:mb-4 [&_ul]:mt-[21px] [&_ul]:list-disc [&_ul]:pl-8 [&_ul]:text-left [&_li]:text-lg [&_li]:font-normal [&_li]:leading-[27px] [&_li]:text-[#181e2e]';
    $crHeading = 'font-display text-[30px] font-semibold leading-[36px] text-[#181e2e] lg:text-[45px]';
    $crEmail = $site['email'] ?? '';
@endphp
@extends('layouts.inner', ['heroWidth' => 675, 'heroImage' => $page->data['hero_image'] ?? null, 'heroEyebrow' => $hero['eyebrow'] ?? null, 'heroTitle' => $crHeroTitle, 'heroAccent' => $crHeroAccent, 'heroText' => $hero['text'] ?? null,
    'experience' => true, 'how' => true, 'reviews' => true, 'contactToday' => false])

@section('after')
    {{-- 1. Why work with us: 90px top / bottom (45px on phones), 1140px row, 30px between the columns --}}
    <section class="bg-white px-[30px] py-[30px] sm:px-[60px] lg:py-[90px]" aria-labelledby="work-title">
        <div class="mx-auto flex max-w-[1140px] flex-col lg:flex-row lg:gap-[30px]">
            <div class="p-2.5 text-center lg:w-[555px] lg:shrink-0 lg:text-left">
                <h2 id="work-title" class="{{ $crHeading }} lg:leading-[70px]">{{ $crWorkMain }}@if($crWorkAccent) <em class="geg-accent">{{ $crWorkAccent }}</em>@endif</h2>
                <div class="mt-5 {{ $crBody }}">{!! $crWorkHtml !!}</div>
            </div>
            <div class="relative h-[300px] overflow-hidden rounded-xl bg-brand-mist lg:h-auto lg:w-[555px] lg:shrink-0">
                @if($crPhoto1)<x-picture :path="$crPhoto1->path" :alt="$crPhoto1->alt" sizes="(min-width: 1024px) 555px, 92vw" class="absolute inset-0 h-full w-full object-cover object-right"/>@endif
            </div>
        </div>
    </section>

    {{-- 2. How to apply: full-width navy band, 30px padding + 15px around the lines, buttons 20px apart --}}
    <section class="bg-[#181e2e] p-[30px]" aria-labelledby="apply-title">
        <div class="flex flex-col gap-5">
            <h2 id="apply-title" class="p-[15px] text-center font-display text-[28px] font-semibold leading-[35px] text-white">{{ $crApplyTitle ?: 'How To Apply' }}</h2>
            @if($crApplyLine)<p class="mx-auto max-w-[919px] p-[15px] text-center font-display text-xl font-semibold leading-[35px] text-white lg:text-[28px]">{{ $crApplyLine }}</p>@endif
            <div class="flex flex-col items-stretch justify-center gap-5 p-2.5 lg:flex-row lg:items-center">
                <a href="#openings" class="btn-mono btn-mono-outline text-[17px] lg:text-[14px]">View Open Positions</a>
                <a href="{{ route('contact') }}" class="btn-mono btn-mono-outline text-[17px] lg:text-[14px]">Contact HR</a>
            </div>
        </div>
    </section>

    {{-- 3. Current openings: photo left, text right (phones: photo first) --}}
    <section id="openings" class="scroll-mt-24 bg-white px-[30px] py-[30px] sm:px-[60px] lg:py-[90px]" aria-labelledby="openings-title">
        <div class="mx-auto flex max-w-[1140px] flex-col gap-[30px] lg:flex-row">
            <div class="relative h-[300px] overflow-hidden rounded-xl bg-brand-mist lg:h-auto lg:w-[555px] lg:shrink-0">
                @if($crPhoto2)<x-picture :path="$crPhoto2->path" :alt="$crPhoto2->alt" sizes="(min-width: 1024px) 555px, 92vw" class="absolute inset-0 h-full w-full object-cover lg:[object-position:-350px_0]"/>@endif
            </div>
            <div class="p-2.5 text-center lg:w-[555px] lg:shrink-0 lg:text-left">
                <h2 id="openings-title" class="{{ $crHeading }} lg:leading-[50px]">{{ $crOpenMain }}@if($crOpenAccent) <em class="geg-accent">{{ $crOpenAccent }}</em>@endif</h2>
                <div class="mt-2.5 lg:mt-[5px] {{ $crBody }}">{!! $crOpenHtml !!}</div>
            </div>
        </div>
    </section>
@endsection
