{{-- Content pages copied from goeurogolf.com (How to Book, Why Book With Us, Careers, Become a Supplier, Press, Price
     Guarantee, Partners): survey hero with the page's headline (H1) and intro, the page text, then the shared sections.
     Edit in Admin > Pages (text, SEO); the hero copy is the page's data.hero.
     Call-to-action buttons the source sets inside the text flow (measured 2026-12-07): $ctaPlan below, per page slug, lists the
     heading each row sits under ('end' = after that section's last element, 'first' = after its first paragraph), its
     alignment and its buttons [label, url, 'solid'|'outline'] (.btn-serif). A page with a plan has no generic "Get A Quote". --}}
@php
    [$heroTitle, $heroAccent] = \App\Support\Text::accent($hero['title'] ?? $page->title, 1);

    $ctaPlan = [
        'price-guarantee' => [
            ['heading' => 'Ready to Book Your Dream Golf Vacation?', 'at' => 'end', 'align' => 'center', 'buttons' => [['Explore Packages', route('golf-courses.index'), 'solid'], ['Contact HR', route('contact'), 'outline']]],
        ],
        'press' => [
            ['heading' => 'Media Kit', 'at' => 'end', 'align' => 'start', 'buttons' => [['Download Media Kit', route('contact'), 'solid']]],
            ['heading' => 'Stay Connected', 'at' => 'first', 'align' => 'center', 'buttons' => [['Follow Us on Social Media', $site['facebook_url'] ?? route('contact'), 'solid'], ['Subscribe to Our Newsletter', route('contact'), 'outline']]],
        ],
    ][$page->slug] ?? [];

    // Put each button row into the text: find the section's heading, then the end of its section / its first paragraph.
    $ctaContent = (string) $content;
    foreach ($ctaPlan as $ctaRow) {
        if (! preg_match('#<h2\b[^>]*>\s*'.preg_quote($ctaRow['heading'], '#').'\s*</h2>#iu', $ctaContent, $ctaH, PREG_OFFSET_CAPTURE)) {
            continue;
        }
        $ctaFrom = $ctaH[0][1] + strlen($ctaH[0][0]);
        if ($ctaRow['at'] === 'first') {
            $ctaPos = preg_match('#</p>#i', $ctaContent, $ctaP, PREG_OFFSET_CAPTURE, $ctaFrom) ? $ctaP[0][1] + 4 : strlen($ctaContent);
        } else {
            $ctaPos = preg_match('#<h2\b#i', $ctaContent, $ctaN, PREG_OFFSET_CAPTURE, $ctaFrom) ? $ctaN[0][1] : strlen($ctaContent);
        }
        $ctaHtml = '<div class="geg-cta-row not-prose my-5 flex flex-wrap items-start gap-5 '.($ctaRow['align'] === 'center' ? 'justify-center' : 'justify-start').'">';
        foreach ($ctaRow['buttons'] as [$ctaLabel, $ctaUrl, $ctaStyle]) {
            $ctaHtml .= '<a href="'.e($ctaUrl).'" class="btn-serif '.($ctaStyle === 'outline' ? 'btn-serif-outline' : '').' max-w-full"'.(str_starts_with($ctaUrl, 'http') && ! str_starts_with($ctaUrl, url('/')) ? ' target="_blank" rel="noopener"' : '').'>'.e($ctaLabel).'</a>';
        }
        $ctaContent = substr($ctaContent, 0, $ctaPos).$ctaHtml.'</div>'.substr($ctaContent, $ctaPos);
    }
@endphp
@extends('layouts.inner', ['heroWidth' => in_array($page->slug, ['how-to-book', 'why-book-with-us', 'careers'], true) ? 675 : 690, 'heroImage' => $page->data['hero_image'] ?? null, 'heroEyebrow' => $hero['eyebrow'] ?? null, 'heroTitle' => $heroTitle, 'heroAccent' => $heroAccent, 'heroText' => $hero['text'] ?? null])

@section('main')
    <div class="geg-prose">{!! $ctaContent !!}</div>
    @if(! $ctaPlan)
        <p class="mt-10 text-center"><button type="button" class="btn btn-primary" @click="$store.modal.show()">Get A Quote</button></p>
    @endif
@endsection

@section('after')
    @if($packages->isNotEmpty())
        <section class="home-sec bg-brand-sky-light py-16" aria-labelledby="page-pkgs">
            <div class="container-x">
                @include('partials.geg.heading', ['id' => 'page-pkgs', 'eyebrow' => 'Golf beyond the ordinary.', 'title' => 'Explore Our', 'accent' => 'Golf Trips'])
                <div class="mt-10 grid gap-2.5 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
                    @foreach($packages as $p)<x-geg-package-card :package="$p"/>@endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
