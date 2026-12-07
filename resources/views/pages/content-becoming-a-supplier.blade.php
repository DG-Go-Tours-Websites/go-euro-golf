{{-- Become a Supplier, a copy of goeurogolf.com/becoming-a-supplier/ (section order and layout measured 2026-12-07 at 1897px
     and 390px): survey hero (the country-page photo), then five text + photo blocks, 90px above / below, text columns
     Jost 20px / 25px light #323232 with bold lead-ins, headings Italiana 32px / 700 in tan:
     1. Why Partner with Us?  text left, photo right (610x550)
     2. Our Ideal Suppliers   cream band (#F8F3E9), photo left, text right
     3. How to Apply          text left (1240px row), photo right (600x550)
     4. Get in Touch          cream band, photo left (600x400), text right + "Apply Now" / "Contact Us"
     5. Contact Us Today      dark photo band (partials.geg.contact-today variant 'dark')
     No Experience / How it works / reviews, as on the source. Phones: one narrow column (60px side padding), photos 550px tall.
     Text: the page (Admin > Pages): its elements in order; the four stock photos are the images in the text. The headings
     "Our Ideal Suppliers" and "Get in Touch" are not in the stored text (the source sets them apart), so they are written here.
     [CONFIRM] the supplier contact email: the source shows a broken address ("suppliers@92.205.0.153"); the site email is used. --}}
@php
    [$spHeroTitle, $spHeroAccent] = \App\Support\Text::accent($hero['title'] ?? $page->title, 1);
    $spHeroPhoto = \App\Models\Media::byStem('geg-country-hero');

    // Walk the stored text: h2 / p / ul / img in order. Text before the first image = block 1; each later run of text is the
    // next block; images are collected in order. (The text is sanitised by Html::clean on save.)
    preg_match_all('#<h2\b[^>]*>.*?</h2>|<p\b[^>]*>.*?</p>|<ul\b[^>]*>.*?</ul>|<img\b[^>]*>#is', $content, $spTokens);
    $spBlocks = [];
    $spImages = [];
    $spCurrent = '';
    foreach ($spTokens[0] as $spToken) {
        if (str_starts_with(strtolower($spToken), '<img')) {
            preg_match('#src="([^"]+)"#i', $spToken, $spSrc);
            preg_match('#width="(\d+)"#i', $spToken, $spW);
            preg_match('#height="(\d+)"#i', $spToken, $spH);
            $spImages[] = ['src' => $spSrc[1] ?? '', 'w' => $spW[1] ?? null, 'h' => $spH[1] ?? null];
            if ($spCurrent !== '') {
                $spBlocks[] = $spCurrent;
                $spCurrent = '';
            }
        } else {
            $spCurrent .= $spToken;
        }
    }
    if ($spCurrent !== '') {
        $spBlocks[] = $spCurrent;
    }
    // a text run may hold more than one block (our text keeps How to Apply with Our Ideal Suppliers): split at each heading
    $spSplit = [];
    foreach ($spBlocks as $spRun) {
        foreach (preg_split('#(?=<h2)#i', $spRun, -1, PREG_SPLIT_NO_EMPTY) as $spPiece) {
            $spSplit[] = $spPiece;
        }
    }
    $spBlocks = $spSplit;
    $spTitle = function (string $spHtml, string $spDefault) {
        if (preg_match('#^\s*<h2\b[^>]*>(.*?)</h2>(.*)$#is', $spHtml, $spM)) {
            return [trim(html_entity_decode(strip_tags($spM[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')), trim($spM[2])];
        }

        return [$spDefault, trim($spHtml)];
    };
    [$spT1, $spB1] = $spTitle($spBlocks[0] ?? '', 'Why Partner with Us?');
    [$spT2, $spB2] = $spTitle($spBlocks[1] ?? '', 'Our Ideal Suppliers');
    [$spT3, $spB3] = $spTitle($spBlocks[2] ?? '', 'How to Apply');
    [$spT4, $spB4] = $spTitle($spBlocks[3] ?? '', 'Get in Touch');
    $spEmail = $site['email'] ?? '';
    // the stored text has a Cloudflare placeholder instead of the address: use the site email
    $spB4 = preg_replace('#<a\b[^>]*email-protection[^>]*>.*?</a>#is', $spEmail ? '<a href="mailto:'.e($spEmail).'">'.e($spEmail).'</a>' : '', $spB4);
    $spHeading = 'font-display text-[32px] font-bold leading-[42px] text-[#8c6f3e]';
    $spBody = '[&_a]:underline [&_li]:mb-0 [&_li]:text-[20px] [&_li]:font-light [&_li]:leading-[25px] [&_li]:text-[#323232] [&_p]:mb-4 [&_p]:text-[20px] [&_p]:font-light [&_p]:leading-[25px] [&_p]:text-[#323232] [&_strong]:font-normal [&_ul]:list-disc [&_ul]:pl-8';
    // The four stock photos are design images (geg-supplier-1…4, seeded from database/seed-images, so they are on a fresh or
    // live install even when the page text came without its images); an image stored in the page text is the fallback.
    $spPhoto = function (int $spN, string $spClass) use ($spImages) {
        $spMedia = \App\Models\Media::byStem('geg-supplier-'.($spN + 1));
        if ($spMedia) {
            return '<img src="'.e($spMedia->url()).'" srcset="'.e($spMedia->srcset()).'" sizes="(min-width: 1024px) 610px, 250px" alt="'.e($spMedia->alt).'" width="'.e($spMedia->width).'" height="'.e($spMedia->height).'" loading="lazy" class="'.$spClass.'">';
        }

        return isset($spImages[$spN]) ? '<img src="'.e($spImages[$spN]['src']).'" alt="" width="'.e($spImages[$spN]['w'] ?? 600).'" height="'.e($spImages[$spN]['h'] ?? 550).'" loading="lazy" class="'.$spClass.'">' : '';
    };
@endphp
@extends('layouts.inner', ['heroWidth' => 690, 'heroImage' => $spHeroPhoto?->path, 'heroEyebrow' => $hero['eyebrow'] ?? null, 'heroTitle' => $spHeroTitle, 'heroAccent' => $spHeroAccent, 'heroText' => $hero['text'] ?? null,
    'experience' => false, 'how' => false, 'reviews' => false, 'contactToday' => false])

@section('after')
    {{-- 1. Why partner with us --}}
    <section class="bg-white px-[60px] py-[90px]" aria-labelledby="partner-title">
        <div class="mx-auto flex max-w-[1280px] flex-col gap-[30px] pb-2.5 lg:flex-row lg:items-center lg:gap-5 lg:py-2.5">
            <div class="p-2.5 lg:w-[630px] lg:shrink-0">
                <h2 id="partner-title" class="{{ $spHeading }}">{{ $spT1 }}</h2>
                <div class="mt-5 {{ $spBody }}">{!! $spB1 !!}</div>
            </div>
            <div class="mx-2.5 h-[550px] overflow-hidden lg:mx-0 lg:w-[610px] lg:shrink-0">{!! $spPhoto(0, 'h-full w-full object-cover') !!}</div>
        </div>
    </section>

    {{-- 2. Our ideal suppliers: cream band, photo left --}}
    <section class="bg-[#f8f3e9] px-[60px] py-[90px]" aria-labelledby="ideal-title">
        <div class="mx-auto flex max-w-[1280px] flex-col gap-[30px] lg:flex-row lg:px-2.5">
            <div class="mx-2.5 mt-2.5 h-[550px] overflow-hidden lg:mx-0 lg:w-[610px] lg:shrink-0">{!! $spPhoto(1, 'h-full w-full object-cover') !!}</div>
            <div class="p-2.5 lg:min-h-[570px] lg:w-[630px] lg:shrink-0">
                <h2 id="ideal-title" class="{{ $spHeading }}">{{ $spT2 }}</h2>
                <div class="mt-5 {{ $spBody }}">{!! $spB2 !!}</div>
            </div>
        </div>
    </section>

    {{-- 3. How to apply: 1240px row, text left, photo right --}}
    <section class="bg-white px-[60px] py-[90px]" aria-labelledby="apply-title">
        <div class="mx-auto flex max-w-[1240px] flex-col gap-5 px-2.5 py-2.5 lg:flex-row lg:gap-2.5 lg:px-0">
            <div class="p-2.5 lg:min-h-[570px] lg:w-[620px] lg:shrink-0">
                <h2 id="apply-title" class="{{ $spHeading }}">{{ $spT3 }}</h2>
                <div class="mt-5 {{ $spBody }}">{!! $spB3 !!}</div>
            </div>
            <div class="mx-2.5 mt-2.5 h-[550px] overflow-hidden lg:mx-0 lg:w-[600px] lg:shrink-0">{!! $spPhoto(2, 'h-full w-full object-contain') !!}</div>
        </div>
    </section>

    {{-- 4. Get in touch: cream band, photo left (600x400), text + two buttons right --}}
    <section class="bg-[#f8f3e9] px-[60px] py-[90px]" aria-labelledby="touch-title">
        <div class="mx-auto flex max-w-[1280px] flex-col gap-2.5 px-5 py-2.5 lg:flex-row lg:gap-[30px]">
            <div class="mt-2.5 overflow-hidden lg:w-[600px] lg:shrink-0">{!! $spPhoto(3, 'aspect-[3/2] w-full object-cover lg:h-[400px]') !!}</div>
            <div class="px-0 py-2.5 lg:min-h-[420px] lg:w-[620px] lg:shrink-0 lg:p-2.5">
                <h2 id="touch-title" class="{{ $spHeading }}">{{ $spT4 }}</h2>
                <div class="mt-5 font-sans text-[20px] font-normal leading-[25px] text-[#1f2535] [&_a]:underline [&_p]:mb-4">{!! $spB4 !!}</div>
                <div class="mt-5 flex flex-col items-start gap-5 sm:flex-row">
                    <a href="{{ $spEmail ? 'mailto:'.$spEmail.'?subject='.rawurlencode('Supplier application') : route('contact') }}" class="btn-serif">Apply Now</a>
                    <a href="{{ route('contact') }}" class="btn-serif btn-serif-outline">Contact Us</a>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. Contact Us Today: dark photo band --}}
    @include('partials.geg.contact-today', ['variant' => 'dark'])
@endsection
