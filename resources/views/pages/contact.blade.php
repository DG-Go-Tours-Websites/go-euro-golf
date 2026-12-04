{{-- Contact Us, a copy of goeurogolf.com/contact-us/ (section order and layout measured 2026-12-04 at 1897px and 390px):
     survey hero, then
     1. "Contact Us": text + "Contact Me" + the enquiry form (555px column, 10px padding) beside a tall rounded photo
        (geg-contact) of the same height; phones: the 300px photo first, then text and form;
     2. the customer-references line on a navy pill (Italiana 28px white, centred; phones 18px, full width);
     3. "Get in Touch" (email / phone / contact form lines with gold icons, from Admin > Site settings) and "Stay
        Connected" (two paragraphs around the Facebook button) beside a rounded photo on the left (geg-about-2); phones:
        photo first, then text, 30px side padding;
     then The Go Euro Golf Experience and the Google reviews band (no How it works or Contact Us Today, as on the source).
     Text: the Contact page (Admin > Pages > Contact): the first paragraph is the intro, the next one (before the first
     heading) the pill line; the paragraphs after the last heading are the Stay Connected text. --}}
@php
    $hero = $page->data['hero'] ?? [];
    [$heroTitle, $heroAccent] = \App\Support\Text::accent($hero['title'] ?? 'Embark on a European Golfing Adventure with GoEuroGolf', 1);
    $tel = preg_replace('/[^+\d]/', '', $site['phone'] ?? '');
    $phone = $site['phone_display'] ?: ($site['phone'] ?? '');
    $email = $site['email'] ?? '';

    // Split the Contact text (sanitised by Html::clean on save) into the source's pieces.
    $html = trim($content);
    $cut = stripos($html, '<h2');
    $before = $cut === false ? $html : substr($html, 0, $cut);
    $after = $cut === false ? '' : substr($html, $cut);
    preg_match_all('#<p\b[^>]*>.*?</p>#is', $before, $bp);
    $intro = implode('', array_slice($bp[0], 0, count($bp[0]) > 1 ? count($bp[0]) - 1 : 1));
    $pill = count($bp[0]) > 1 ? trim(html_entity_decode(strip_tags(end($bp[0])), ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
    $lastHeading = strripos($after, '</h2>');
    preg_match_all('#<p\b[^>]*>.*?</p>#is', $lastHeading === false ? '' : substr($after, $lastHeading), $sp);
    $stay = $sp[0];

    $photo1 = \App\Models\Media::byStem('geg-contact');
    $photo2 = \App\Models\Media::byStem('geg-about-2');
    $contactHeading = 'font-display text-[30px] font-semibold leading-[36px] text-[#181e2e] lg:text-[45px]';
    $contactText = '[&_a]:underline [&_p]:mb-4 [&_p]:text-lg [&_p]:font-light [&_p]:leading-[27px] [&_p]:text-[#181e2e]';
    $lines = array_filter([
        $email ? ['mail', 'Email:', 'Prefer to write? Email us at <a href="mailto:'.e($email).'" class="underline">'.e($email).'</a>, and we’ll respond within 24 hours.'] : null,
        $tel ? ['phone', 'Phone:', 'Call us at <a href="tel:'.e($tel).'" class="underline">'.e($phone).'</a> for immediate assistance.'.(($site['hours'] ?? '') ? ' Our friendly team is available from '.e($site['hours']).'.' : '')] : null,
        ['form', 'Contact Form:', 'Fill out our <a href="#contact" class="underline">Contact Form</a>, and we’ll have the right person get back to you promptly.'],
    ]);
@endphp
@extends('layouts.inner', ['heroWidth' => 675, 'heroRating' => true, 'heroPerk' => 'Save up to 27%', 'heroImage' => $page->data['hero_image'] ?? null, 'heroEyebrow' => $hero['eyebrow'] ?? null, 'heroTitle' => $heroTitle, 'heroAccent' => $heroAccent, 'heroText' => $hero['text'] ?? null,
    'how' => false, 'reviews' => true, 'contactToday' => false])

@section('after')
    {{-- 1. Contact Us: 90px top / bottom (30px on phones), 1140px row, 30px between the columns; phones: photo first --}}
    <section class="bg-white px-[15px] py-[30px] sm:px-[60px] lg:py-[90px]" aria-labelledby="contact-title">
        <div class="mx-auto flex max-w-[1140px] flex-col lg:flex-row lg:gap-[30px]">
            <div class="p-2.5 text-center lg:order-1 lg:w-[555px] lg:shrink-0 lg:text-left">
                <h2 id="contact-title" class="{{ $contactHeading }} lg:leading-[70px]">Contact <em class="geg-accent">Us</em></h2>
                <div class="mt-5 {{ $contactText }}">{!! $intro !!}</div>
                <h3 class="mt-9 text-center font-sans text-lg font-medium leading-[21.6px] text-ink">Contact Me</h3>
                <div class="mt-[13px] text-left"><x-enquiry-form form-id="contact" form-name="contact" submit-label="Submit"/></div>
            </div>
            <div class="relative -order-1 h-[300px] overflow-hidden rounded-xl bg-brand-mist lg:order-2 lg:h-auto lg:w-[555px] lg:shrink-0">
                @if($photo1)<x-picture :path="$photo1->path" :alt="$photo1->alt" sizes="(min-width: 1024px) 555px, 92vw" class="absolute inset-0 h-full w-full object-cover"/>@endif
            </div>
        </div>
    </section>

    {{-- 2. Customer references line: navy pill, 10px padding + 15px around the text --}}
    @if($pill)
        <section class="bg-white sm:px-[60px]" aria-label="Customer references">
            <div class="mx-auto max-w-[1140px] rounded-[50px] bg-[#181e2e] p-2.5">
                <p class="p-[15px] text-center font-display text-lg font-semibold leading-[35px] text-white lg:text-[28px]">{{ $pill }}</p>
            </div>
        </section>
    @endif

    {{-- 3. Get in Touch + Stay Connected: photo left, text right (phones: photo first, 30px, text; 30px side padding) --}}
    <section class="bg-white px-[30px] py-[30px] sm:px-[60px] lg:py-[90px]" aria-labelledby="touch-title">
        <div class="mx-auto flex max-w-[1140px] flex-col gap-[30px] lg:flex-row">
            <div class="relative h-[300px] overflow-hidden rounded-xl bg-brand-mist lg:h-auto lg:w-[555px] lg:shrink-0">
                @if($photo2)<x-picture :path="$photo2->path" :alt="$photo2->alt" sizes="(min-width: 1024px) 555px, 92vw" class="absolute inset-0 h-full w-full object-cover lg:[object-position:-115px_0]"/>@endif
            </div>
            <div class="p-2.5 text-center lg:w-[555px] lg:shrink-0 lg:text-left">
                <h2 id="touch-title" class="{{ $contactHeading }} lg:leading-[50px]">Get in <em class="geg-accent">Touch</em></h2>
                <ul class="mt-5 space-y-[15px] text-left [&>li:not(:last-child)]:pb-[15px]">
                    @foreach($lines as [$lineIcon, $lineLabel, $lineText])
                        <li class="flex items-start">
                            <span class="flex h-[27px] w-[25px] shrink-0 items-center text-brand-gold" aria-hidden="true"><x-icon :name="$lineIcon === 'form' ? 'document' : $lineIcon" class="size-5"/></span>
                            <span class="pl-[5px] font-sans text-lg font-normal leading-[27px] text-[#54595f]"><b class="font-bold">{{ $lineLabel }}</b> {!! $lineText !!}</span>
                        </li>
                    @endforeach
                </ul>
                <h2 class="{{ $contactHeading }} mt-5 lg:leading-[50px]">Stay <em class="geg-accent">Connected</em></h2>
                @foreach($stay as $i => $p)
                    <div class="{{ $i === 0 ? 'mt-5' : 'mt-10' }} font-sans text-lg font-normal leading-[25px] text-black [&_p]:mb-4">{!! $p !!}</div>
                    @if($i === 0 && ($site['facebook_url'] ?? ''))
                        <a href="{{ $site['facebook_url'] }}" target="_blank" rel="noopener" class="mt-10 inline-grid size-[50px] place-items-center rounded-full bg-brand-cream text-[#69727d] transition hover:bg-brand-gold hover:text-white" aria-label="Go Euro Golf on Facebook"><x-icon name="facebook" class="size-[25px]"/></a>
                    @endif
                @endforeach
            </div>
        </div>
    </section>
@endsection
