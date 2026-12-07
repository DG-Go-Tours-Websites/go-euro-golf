@extends('layouts.app')
{{-- One golf course, a copy of goeurogolf.com/golf-course/{slug}/ (layout, spacing and type measured 2026-12-07 at 1897px and
     390px): photo hero under a 70% navy veil (rating, name, the survey on the right) with the four facts on a frosted band
     along its bottom; five tabs on cream (the package page's tab bar, 1390px wide; text + photo with a caption), Get Quote
     Now; "Discover Golf Packages for This Course"; reviews band; experience; Contact Us Today. Admin > Golf courses. --}}
@section('flush_footer', '1')
@php
    $tabs = $course->tabs();
    $facts = $course->facts();
    $factIcons = ['Year Founded' => 'calendar', 'No. of Holes' => 'flag', 'No. of Par' => 'par', 'Total Length' => 'length'];
    $tabIcons = ['highlights' => 'golf-ball', 'facilities' => 'golf-bat', 'dining' => 'golf-cart', 'events' => 'event-calendar', 'famous_visitors' => 'license-third-party'];
@endphp

@section('content')
@if($gcHeroMedia = \App\Models\Media::forPath($course->image))
    @push('head')<link rel="preload" as="image" href="{{ $gcHeroMedia->url(1280) }}" imagesrcset="{{ $gcHeroMedia->srcset() }}" imagesizes="100vw" fetchpriority="high">@endpush
@endif

{{-- Hero: 923px on desktop; the course's own film behind it where it has one (hero_video, <x-hero-video>), as on the source; survey 190px from the top, the text column (690px) centred beside it; then the facts band
     (124px, white 8%, soft shadow): 36px gold icons, label Jost 12px light uppercase, value DM Sans 19px / 600. Phones: the
     facts are a frosted 2 x 2 card 15px in from the sides, each centred (icon, label, value). --}}
<section class="relative isolate overflow-hidden bg-brand-navy text-white" aria-labelledby="hero-title">
    @if($course->image)<x-picture :path="$course->image" alt="" priority hires sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    <x-hero-video :url="$course->hero_video"/>
    <div class="absolute inset-0 -z-10 bg-[#181e2e]/70" aria-hidden="true"></div>
    <div class="container-x [--cx:1420px] grid items-center gap-[30px] pb-20 pt-[105px] lg:min-h-[799px] lg:grid-cols-2 lg:gap-10 lg:pb-[90px] lg:pt-[190px] xl:grid-cols-[690px_690px]">
        <div class="text-center lg:text-left">
            <p class="flex items-center justify-center gap-[10px] lg:justify-start">
                <span class="inline-flex gap-0.5" aria-hidden="true">@for($i = 0; $i < 5; $i++)<svg viewBox="0 0 20 20" class="size-[13px] fill-[#F0AD4E]"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z"/></svg>@endfor</span>
                <span class="font-eyebrow text-[13px] font-normal leading-[1.1] text-[#fbf9f3]/95 lg:text-[14px]"><span aria-hidden="true">&bull; </span>Excellent Reviews on Google</span>
            </p>
            <h1 id="hero-title" class="mt-[25px] font-display text-[30px] font-semibold leading-[36px] tracking-normal text-wrap text-white lg:mt-5 lg:text-[42px] lg:leading-[50.4px]">{{ $course->name }}</h1>
        </div>
        <div class="text-left"><x-hero-survey/></div>
    </div>
    @if($facts)
        <div class="px-[15px] pb-[45px] lg:px-0 lg:pb-0">
            <div class="bg-white/[0.08] shadow-[0_4px_16px_rgb(0_0_0/.08)] backdrop-blur-[2px]">
                <dl class="container-x [--cx:1260px] grid grid-cols-2 gap-x-2.5 gap-y-5 py-5 lg:min-h-[124px] lg:grid-cols-[288px_288px_320px_1fr] lg:gap-0 lg:pb-5 lg:pt-7">
                    @foreach($facts as $factLabel => $factValue)
                        <div class="flex flex-col items-center gap-2.5 text-center lg:flex-row lg:items-start lg:gap-3 lg:text-left">
                            <x-course-fact-icon :name="$factIcons[$factLabel] ?? 'calendar'" class="size-9 shrink-0 lg:mt-0.5"/>
                            <div>
                                <dt class="font-sans text-[12px] font-light uppercase leading-[14.4px] tracking-[1px] text-white">{{ $factLabel }}:</dt>
                                <dd class="mt-2 font-eyebrow text-[19px] font-semibold leading-[25px] text-white lg:mt-[2px] lg:pr-5">{{ preg_replace('/\s+/', ' ', $factValue) }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    @endif
</section>

{{-- Tabs on cream (#FBF8F1, 120px above, 90px below): the tab bar (tan border, white to cream gradient, each tab 91px tall,
     DM Sans 14px with a gold icon; the active one navy with a short gold line; phones: one tab a row), then the panel
     (30px padding): text left, photo 640x450 right with the course name as a caption (no photo on phones). --}}
@if($tabs)
<section class="bg-[#fbf8f1] px-[15px] pb-[60px] pt-[60px] sm:px-[60px] lg:pb-[90px] lg:pt-[120px]" aria-label="About {{ $course->name }}" x-data="{ tab: @js(array_key_first($tabs)) }">
    <div class="mx-auto max-w-[1390px]">
        <div class="hidden flex-col border border-[rgb(196_164_107/.35)] bg-gradient-to-b from-white to-[#f9f7f1] shadow-[0_12px_35px_rgb(16_27_41/.06)] md:flex lg:flex-row" role="tablist" aria-label="Course information">
            @foreach($tabs as $col => [$tabTitle])
                <button type="button" role="tab" id="tab-{{ $col }}" aria-controls="panel-{{ $col }}" :aria-selected="tab === '{{ $col }}'" :tabindex="tab === '{{ $col }}' ? 0 : -1"
                        class="relative flex min-h-[64px] flex-auto items-center justify-center gap-[15px] px-[10px] py-5 font-eyebrow text-[12px] font-semibold uppercase leading-[18px] tracking-[2px] transition lg:min-h-[91px] lg:border-r lg:border-[rgb(196_164_107/.15)] lg:text-[14px] lg:leading-[21px] lg:last:border-r-0"
                        :class="tab === '{{ $col }}' ? 'bg-brand-navy text-white shadow-[inset_0_0_0_1px_rgb(196_164_107/.18)] after:absolute after:bottom-0 after:left-1/2 after:h-0.5 after:w-[46px] after:-translate-x-1/2 after:bg-[#c4a46b]' : 'bg-[#fbf8f1] text-[#181e2e] hover:bg-white'"
                        @click="tab = '{{ $col }}'">
                    <x-source-icon :name="$tabIcons[$col] ?? 'golf-ball'" class="size-[26px] shrink-0 text-brand-gold"/>{{ $tabTitle }}
                </button>
            @endforeach
        </div>
        {{-- Phones (below 768px): no tab row; the five panels are a swipe strip of cards (.geg-peek: the next card peeks in on the right,
             arrows + dots from data-carousel; touch swipes natively, a mouse drags via data-drag-scroll), each with its own navy title bar (the tab's icon and name, the panel's h2) --}}
        <div class="geg-peek items-start md:block md:border-x md:border-b md:border-[rgb(24_37_54/.1)] md:bg-[#fbf8f1] md:bg-[radial-gradient(circle_at_90%_10%,rgb(196_164_107/.1),transparent_45%)] md:shadow-[0_20px_50px_rgb(16_27_41/.07)]" data-carousel="md" data-drag-scroll>
            {{-- Each tab's own layout and photos, as on the source (measured 2026-12-07, panel 1388px, 30px padding):
                 Course Highlights / Facilities: text (Facilities: the list, vertically centred) + one 640x450 photo with the
                 course name as caption (no photo on phones); Dining and Hospitality: two 322x450 photos side by side (stacked on
                 phones) + the list + "Enquire about this Golf Course"; Events Hosted / Famous Visitors: a 1130px block centred,
                 the photo 448x450 (Events) / 392x450 (Visitors), cropped, then the heading (Jost 24px bold), the list and the button. Lists:
                 gold ✦ rows with lines (.geg-tab li), two columns on phones. --}}
            @foreach($tabs as $col => [$tabTitle, $tabHtml])
                @php
                    $tabPics = $course->tabPhotos($col);
                    $tabText = preg_replace('~<(/?)h4>~', '<$1h3>', $tabHtml); // copied h4 sub-headings shown as h3 under the tab's h2
                @endphp
                <div id="panel-{{ $col }}" role="tabpanel" aria-labelledby="tab-{{ $col }}" x-show="tab === '{{ $col }}'" @if(! $loop->first) x-cloak @endif
                     class="border border-[rgb(196_164_107/.35)] bg-[#fbf8f1] shadow-[0_12px_35px_rgb(16_27_41/.06)] max-md:!block md:border-0 md:bg-transparent md:shadow-none">
                    <h2 class="relative flex min-h-[64px] items-center justify-center gap-[15px] bg-brand-navy px-2.5 py-5 font-eyebrow text-[12px] font-semibold uppercase leading-[18px] tracking-[2px] text-white after:absolute after:bottom-0 after:left-1/2 after:h-0.5 after:w-[46px] after:-translate-x-1/2 after:bg-[#c4a46b] md:sr-only"><x-source-icon :name="$tabIcons[$col] ?? 'golf-ball'" class="size-[26px] shrink-0 text-brand-gold"/>{{ $tabTitle }}</h2>
                    @if($col === 'dining')
                        <div class="grid items-start gap-[30px] px-0 pb-[30px] pt-[30px] lg:grid-cols-[664px_minmax(0,1fr)] lg:p-[30px]">
                            @if($tabPics)
                                <div class="grid grid-cols-2 gap-2.5 px-[15px] lg:gap-5 lg:px-0">
                                    @foreach($tabPics as $tabPic)
                                        <div class="relative h-[240px] overflow-hidden bg-brand-mist md:h-[450px]"><x-picture :path="$tabPic" alt="{{ $course->name }}, {{ $tabTitle }}" sizes="(min-width: 1024px) 322px, 46vw" class="absolute inset-0 h-full w-full object-cover"/></div>
                                    @endforeach
                                </div>
                            @endif
                            <div class="px-2.5 lg:pr-[10px] lg:pl-0 lg:pt-[10px]">
                                <div class="geg-tab">{!! $tabText !!}</div>
                                <button type="button" class="btn-italiana btn-italiana-sm mt-5" data-title="Enquire about {{ $course->name }}" @click="$store.modal.show({form:'header_modal', ...$el.dataset})">Enquire about this Golf Course</button>
                            </div>
                        </div>
                    @elseif(in_array($col, ['events', 'famous_visitors'], true))
                        <div class="mx-auto flex max-w-[1190px] flex-col gap-[27px] p-[30px] lg:flex-row lg:items-start lg:gap-[30px]">
                            @if($tabPics)
                                <div class="h-[240px] shrink-0 overflow-hidden bg-brand-mist md:h-[450px] {{ $col === 'events' ? 'lg:w-[448px]' : 'lg:w-[392px]' }}">
                                    <x-picture :path="$tabPics[0]" alt="{{ $course->name }}, {{ $tabTitle }}" sizes="(min-width: 1024px) 600px, 92vw" class="h-full w-full object-cover"/>
                                </div>
                            @endif
                            <div class="min-w-0 flex-1 px-2.5 lg:px-0">
                                <div class="geg-tab geg-tab-titled">{!! $tabText !!}</div>
                                <button type="button" class="btn-italiana btn-italiana-sm mt-7" data-title="Enquire about {{ $course->name }}" @click="$store.modal.show({form:'header_modal', ...$el.dataset})">Enquire about this Golf Course</button>
                            </div>
                        </div>
                    @else
                        <div class="grid gap-10 px-[15px] pb-[30px] pt-2.5 lg:min-h-[510px] lg:grid-cols-[minmax(0,1fr)_640px] lg:p-[30px] {{ $col === 'facilities' ? 'items-center' : 'items-start' }}">
                            <div class="geg-tab lg:px-[10px]">{!! $tabText !!}</div>
                            @if($tabPics)
                                <div class="relative hidden h-[450px] overflow-hidden bg-brand-mist lg:block">
                                    <x-picture :path="$tabPics[0]" alt="{{ $course->name }}" sizes="640px" class="absolute inset-0 h-full w-full object-cover"/>
                                    <div class="absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-black/45 to-transparent" aria-hidden="true"></div>
                                    <p class="absolute bottom-10 left-5 flex items-center gap-[15px] font-sans text-[12px] font-light uppercase leading-[13.2px] tracking-[1.2px] text-white" aria-hidden="true"><span class="h-px w-[45px] bg-brand-gold"></span>{{ $course->name }}</p>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="mt-5 text-center lg:mt-[30px]">
            <button type="button" class="btn-italiana" data-title="Enquire about {{ $course->name }}" @click="$store.modal.show({form:'header_modal', ...$el.dataset})">Get Quote Now <x-icon name="arrow-right" class="size-[18px]"/></button>
        </div>
    </div>
</section>
@endif

@if($packages->isNotEmpty())
<section class="home-sec bg-white py-16" aria-labelledby="course-packages-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Explore our golf packages', 'title' => 'Discover Golf Packages for', 'accent' => 'This Course', 'dw' => 973, 'id' => 'course-packages-title',
            'text' => 'Explore curated golf packages featuring this exceptional course, with handpicked stays, memorable experiences, and seamless travel arrangements. Find the perfect golf escape and discover a journey tailored to the way you love to play.'])
        <div class="mt-10 grid gap-2.5 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
            @foreach($packages as $coursePkg)<x-geg-package-card :package="$coursePkg" :list-link="false"/>@endforeach
        </div>
    </div>
</section>
@endif

@include('partials.geg.reviews')
@include('partials.geg.experience')
@include('partials.geg.contact-today')
@endsection
