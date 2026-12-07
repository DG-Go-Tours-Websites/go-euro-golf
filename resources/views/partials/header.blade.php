@php
    // Header copied from goeurogolf.com (2026-12-03): logo, menu Home / Destination / Golf Courses / About Us / Contact us
    // and an outlined GET A QUOTE button. Transparent over the hero, navy after scrolling (and on pages with a light top).
    // Destination and Golf Courses open photo-card mega menus (one card per active destination); About Us opens a link list.
    $destinations = \App\Models\Destination::active()->get();
    $countryPhoto = fn ($d) => $d->image ?: \App\Models\Media::byStem('geg-country-'.$d->slug)?->path;
    // Destination mega menu, as on goeurogolf.com: photo side panel + three country groups (photo, title, text, two
    // countries with a thumbnail and the source's tagline). Countries that are inactive are left out; a group with no
    // active country is hidden. Photos are design images (database/seed-images/geg-menu-*).
    $byStem = fn ($stem) => \App\Models\Media::byStem($stem)?->path;
    $destBySlug = $destinations->keyBy('slug');
    $destTaglines = [
        'ireland' => ['LEGENDARY LINKS / COASTAL VIEWS', 'geg-menu-ireland'], 'scotland' => ['ICONIC COURSES / BREATHTAKING SCENERY', 'geg-menu-scotland'],
        'england' => ['TRADITION / PRESTIGE / EXCELLENCE', 'geg-menu-england'], 'wales' => ['DRAMATIC COASTLINES / CHALLENGING LINKS', 'geg-menu-wales'],
        'portugal' => ['SUNNY COASTS / WORLD-CLASS COURSES', 'geg-about-2'], 'spain' => ['RICH HERITAGE / STUNNING LANDSCAPES', 'geg-menu-spain'],
    ];
    $destGroups = collect([
        ['Highlands & Isles', 'Dramatic landscapes, historic links and iconic courses in the heart of the north.', 'geg-menu-north', ['ireland', 'scotland']],
        ['Heart of Britain', 'Timeless courses, royal heritage and unforgettable golfing traditions.', 'geg-menu-britain', ['england', 'wales']],
        ['Iberian Adventures', 'Sun-drenched fairways, rich culture and world-class hospitality.', 'geg-menu-iberia', ['portugal', 'spain']],
    ])->map(fn ($g) => [$g[0], $g[1], $byStem($g[2]), collect($g[3])->filter(fn ($s) => $destBySlug->has($s))->map(fn ($s) => [
        $destBySlug[$s]->name.' Golf Tours', route('destinations.show', $s), $destTaglines[$s][0], $byStem($destTaglines[$s][1]) ?: $countryPhoto($destBySlug[$s]),
    ])->values()->all()])->filter(fn ($g) => $g[3])->values();
    // Golf Courses mega menu, as on goeurogolf.com: photo side panel "World Class Journeys" + one card per active
    // country (icon, title, tagline, text, Explore) + a bottom bar with "Explore all golf courses".
    // Icons are drawn here (the source uses an icon font): [svg path(s), filled?]
    $courseIcons = [
        'mountain' => ['<path d="M12 3.5 1.75 20.5h20.5L12 3.5Zm0 4.4 2.75 4.55-1.25 1.1-1.5-1.3-1.5 1.3-1.25-1.1L12 7.9Z" fill-rule="evenodd"/>', true],
        'gate' => ['<path d="M5 3v18M19 3v18M9.5 5v14M14.5 5v14M3 7h18M3 15h18"/>', false],
        'flower' => ['<circle cx="12" cy="12" r="2.2"/><path d="M12 9.8c-2.2-1.6-2.2-5.3 0-6.3 2.2 1 2.2 4.7 0 6.3Zm0 4.4c2.2 1.6 2.2 5.3 0 6.3-2.2-1-2.2-4.7 0-6.3Zm-2.2-2.2c-1.6 2.2-5.3 2.2-6.3 0 1-2.2 4.7-2.2 6.3 0Zm4.4 0c1.6-2.2 5.3-2.2 6.3 0-1 2.2-4.7 2.2-6.3 0Zm-3.8-1.6C8.1 9 6 6.6 6.9 4.9c1.9.3 3.3 2.9 3.5 5.7Zm3.2 2.8c2.3.2 4.4 2.6 3.5 4.3-1.9-.3-3.3-2.9-3.5-4.3Zm0-2.8c.2-2.8 1.6-5.4 3.5-5.7.9 1.7-1.2 4.1-3.5 5.7Zm-3.2 2.8c-.2 2.8-1.6 5.4-3.5 5.7-.9-1.7 1.2-4.1 3.5-5.7Z"/>', false],
        'castle' => ['<path d="M4 21V9l2-1.5L8 9v2h8V9l2-1.5L20 9v12H4Zm6 0v-4a2 2 0 0 1 4 0v4M8 11V5m0 0h3M16 11V5m0 0h-3M7 14h1M16 14h1"/>', false],
        'water' => ['<path d="M2.5 8c1.6 0 1.6-1.5 3.2-1.5S7.3 8 8.9 8s1.6-1.5 3.1-1.5S13.6 8 15.2 8s1.6-1.5 3.2-1.5S20 8 21.5 8M2.5 12.5c1.6 0 1.6-1.5 3.2-1.5s1.6 1.5 3.2 1.5S10.5 11 12 11s1.6 1.5 3.2 1.5 1.6-1.5 3.2-1.5 1.6 1.5 3.1 1.5M2.5 17c1.6 0 1.6-1.5 3.2-1.5S7.3 17 8.9 17s1.6-1.5 3.1-1.5 1.6 1.5 3.2 1.5 1.6-1.5 3.2-1.5S20 17 21.5 17"/>', false],
        'towers' => ['<path d="M3 21V8l3-4 3 4v13M15 21V8l3-4 3 4v13M9 21v-7h6v7M2 21h20M6 11v2M18 11v2M11 17h2"/>', false],
        'diamond' => ['<path d="M6.5 4h11L21 9l-9 11L3 9l3.5-5ZM3 9h18M9 9l3 11 3-11M8.5 4 9 9l3-5 3 5 .5-5"/>', false],
    ];
    $courseCountry = [
        'ireland' => ['mountain', 'Wild Coastal Golf', 'Dramatic dunes, coastal winds and legendary Irish links.'],
        'scotland' => ['gate', 'The Home of Golf', 'Historic links, rugged landscapes and timeless golfing traditions.'],
        'england' => ['flower', 'Classic Championship Links', 'Historic courses, coastal landscapes and world-class championship golf.'],
        'wales' => ['castle', 'Rugged Coastal Golf', 'Dramatic coastlines, natural links and challenging seaside fairways.'],
        'portugal' => ['water', 'Sun-Drenched Fairways', 'Luxury resorts, coastal courses and exceptional year-round golf.'],
        'spain' => ['towers', 'Mediterranean Championship Golf', 'World-class courses, golden sunshine and refined Mediterranean surroundings.'],
    ];
    $courseCards = $destinations->filter(fn ($d) => isset($courseCountry[$d->slug]))
        ->map(fn ($d) => [$d->name.' Golf Courses', route('golf-courses.country', $d->slug), ...$courseCountry[$d->slug]])->values();
    $menus = [
        'destinations' => ['Destination', route('destinations.index'), $destinations->map(fn ($d) => [$d->name.' Golf Tours', route('destinations.show', $d->slug), $countryPhoto($d)])->all(), ['All destinations', route('destinations.index')]],
        'courses' => ['Golf Courses', route('golf-courses.index'), $destinations->map(fn ($d) => [$d->name.' Golf Courses', route('golf-courses.country', $d->slug), $countryPhoto($d)])->all(), ['All golf courses', route('golf-courses.index')]],
    ];
    $about = [
        ['About Us', route('about')], ["Let's Plan Your Trip", route('contact')], ['How To Book', url('/how-to-book')], ['Why Book With Us', url('/why-book-with-us')],
        ['Careers', url('/careers')], ['Become A Supplier', url('/becoming-a-supplier')], ['Press', url('/press')], ['Price Guarantee', url('/price-guarantee')],
        ['Partners', url('/partners-who-we-work-with')], ['Testimonials', route('testimonials')],
    ];
    // About Us mega menu (desktop), as on goeurogolf.com: [photo label, photo, eyebrow, title, text, link]. The photos link
    // to About Us on the source, so they do here too. The mobile menu keeps the $about list above.
    $aboutCards = [
        ['Explore Ireland', $byStem('geg-menu-strand'), 'About Us', 'Our Story', 'At GoEuroGolf, we pride ourselves on being your premier partner for unforgettable golf vacations…', route('about')],
        ['Get in touch', $byStem('geg-menu-scotland'), 'Contact Us', "Let's Plan Your Trip", 'We’re here to help you plan your perfect golf vacation. Whether you have questions about our packages…', route('contact')],
        ['Your dream golf trip', $byStem('geg-menu-scotland'), 'How to book', 'Simple & Stress-free', 'Booking your dream golf vacation with GoEuroGolf.com is designed to be as smooth and enjoyable…', url('/how-to-book')],
    ];
    $aboutLinks = [
        ['Why Book With Us', url('/why-book-with-us'), 'clipboard'], ['Join Our Team', url('/careers'), 'users'],
        ['Become a Supplier', url('/becoming-a-supplier'), 'boxes'], ['Press', url('/press'), 'news'],
        ['Price Guarantee', url('/price-guarantee'), 'bookmark'], ['Our Partners', url('/partners-who-we-work-with'), 'handshake'],
        ['Our Reviews', route('testimonials'), 'star'],
    ];
    $aboutIcons = [
        'clipboard' => '<rect x="5" y="3.5" width="14" height="17.5" rx="1.5"/><path d="M9 3.5h6v2.5H9zM8.5 10h2M8.5 14h2M8.5 18h2M13 10h3M13 14h3M13 18h3"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.5-3.5 3.2-5.5 6.5-5.5s6 2 6.5 5.5H2.5ZM15 4.8a3.5 3.5 0 0 1 0 6.4M17.5 14.8c2.2.6 3.7 2.4 4 5.2h-3"/>',
        'boxes' => '<path d="m12 3 8 4.5-8 4.5-8-4.5L12 3Z"/><path d="m4 7.5 8 4.5 8-4.5M4 12l8 4.5 8-4.5M4 16.5 12 21l8-4.5"/>',
        'news' => '<rect x="3" y="4.5" width="18" height="15" rx="1.5"/><path d="M6.5 8h5v4h-5zM14 8.5h4M14 11.5h4M6.5 15h11.5"/>',
        'bookmark' => '<path d="M6.5 3.5h11v17L12 16.5l-5.5 4v-17Z"/>',
        'handshake' => '<path d="M2 10.5 6 7l4 1.5 3-1.5 3 1 2.5-1.5L22 10M2 10.5l4 4.5M22 10l-4 5M6 15l2 2 2-1.5 2 2 2-1.5 1.5 1.5 2.5-2.5M10 8.5l-2 3 1.5 1 3-2.5"/>',
        'star' => '<path d="m12 3 2.7 5.6 6.1.8-4.5 4.2 1.1 6-5.4-2.9-5.4 2.9 1.1-6-4.5-4.2 6.1-.8L12 3Z"/>',
    ];
    $logo = \App\Models\Media::forPath($site['logo'] ?? null);
    $logoSrc = $logo ? $logo->url(min(480, max($logo->widths))) : asset('images/site/logo-white.png').'?v='.@filemtime(public_path('images/site/logo-white.png'));
    $solid = \Illuminate\Support\Facades\View::hasSection('solid_header');
    $phone = $site['phone'] ?? '';
    $phoneDisplay = $site['phone_display'] ?: $phone;
    $email = $site['email'] ?? '';
@endphp
<header class="{{ $solid ? 'sticky' : 'fixed inset-x-0' }} top-0 z-40 transition-colors duration-300"
        x-data="{ mobile: false, menu: null, scrolled: {{ $solid ? 'true' : 'false' }},
                  hover(name) { if (window.matchMedia('(hover: hover)').matches) this.menu = name } }"
        @keydown.escape="mobile = false; menu = null" @click.outside="menu = null"
        @if(! $solid) x-init="scrolled = window.scrollY > 24" @scroll.window.passive="scrolled = window.scrollY > 24" @endif
        :class="scrolled || mobile ? 'bg-brand-navy/95 backdrop-blur shadow-lg' : 'bg-transparent'">
    <div class="container-x flex items-center justify-between gap-4 text-white transition-[padding] duration-300" :class="scrolled || mobile ? 'py-2.5' : 'py-4 lg:py-5'">
        <a href="{{ route('home') }}" class="shrink-0" aria-label="{{ $site['brand_name'] }} home">
            <img src="{{ $logoSrc }}" alt="{{ $site['brand_name'] }}" width="836" height="205" class="h-11 w-auto lg:h-12">
        </a>

        <nav class="hidden items-center gap-1 whitespace-nowrap font-nav text-[17px] font-medium lg:flex" aria-label="Main">
            <a href="{{ route('home') }}" class="px-3 py-2 hover:text-brand-gold xl:px-4" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a>
            @foreach($menus as $key => [$label, $href, $cards, $all])
                <div @mouseenter="hover('{{ $key }}')" @mouseleave="menu === '{{ $key }}' && (menu = null)">
                    <span class="inline-flex items-center" :class="menu === '{{ $key }}' && 'text-brand-gold'">
                        <a href="{{ $href }}" class="py-2 pl-3 pr-1 hover:text-brand-gold xl:pl-4">{{ $label }}</a>
                        <button type="button" class="py-2 pr-3 xl:pr-4" :aria-expanded="menu === '{{ $key }}'" aria-controls="mega-{{ $key }}" aria-label="Show the {{ $label }} menu"
                                @click="menu = menu === '{{ $key }}' ? null : '{{ $key }}'">
                            <span class="inline-flex transition" :class="menu === '{{ $key }}' && 'rotate-180'"><x-icon name="chevron-down" class="size-4"/></span>
                        </button>
                    </span>
                    <div id="mega-{{ $key }}" x-show="menu === '{{ $key }}'" x-cloak x-transition.opacity.duration.200ms
                         class="absolute inset-x-0 top-full whitespace-normal font-sans text-base font-normal before:absolute before:inset-x-0 before:-top-4 before:h-4">
                        @if($key === 'destinations' && $destGroups->isNotEmpty())
                        <div class="flex max-h-[calc(100svh-5rem)] overflow-y-auto bg-brand-mist text-ink shadow-2xl">
                            {{-- side panel --}}
                            <div class="relative isolate flex w-[26%] shrink-0 flex-col justify-end overflow-hidden px-7 pb-8 pt-16 text-white xl:px-10 2xl:w-[30%] 2xl:px-14 2xl:pb-10 2xl:pt-24">
                                @if($p = $byStem('geg-menu-hero'))<x-picture :path="$p" alt="" sizes="30vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
                                <span class="absolute inset-0 -z-10 bg-gradient-to-b from-brand-navy-dark/10 via-brand-navy-dark/45 to-brand-navy-dark/95" aria-hidden="true"></span>
                                <p class="flex items-center gap-6 text-xs tracking-[0.3em] 2xl:text-sm">EXPLORE <span class="h-px w-14 bg-brand-gold 2xl:w-20"></span></p>
                                <p class="mt-4 font-display text-3xl uppercase leading-[1.05] xl:text-4xl 2xl:mt-6 2xl:text-5xl">Luxury golf<br><span class="italic text-brand-gold">Journeys</span></p>
                                <p class="mt-6 text-[0.68rem] font-semibold uppercase tracking-[0.22em] 2xl:mt-10 2xl:text-xs">World-class courses. Exceptional destinations.</p>
                                <p class="mt-3 text-sm leading-relaxed text-white/90 2xl:mt-5 2xl:text-[0.95rem]">Discover legendary fairways, breathtaking landscapes and unforgettable golf experiences across Britain and Iberia</p>
                                <a href="{{ $href }}" class="group mt-6 inline-flex items-center gap-6 self-start text-xs font-medium uppercase tracking-[0.25em] text-brand-gold 2xl:mt-10 2xl:gap-8 2xl:text-sm" @click="menu = null">
                                    Explore more
                                    <span class="grid size-10 place-items-center rounded-full 2xl:size-12 border border-brand-gold transition group-hover:bg-brand-gold group-hover:text-brand-navy"><x-icon name="arrow-right" class="size-4"/></span>
                                </a>
                            </div>
                            {{-- country groups --}}
                            <div class="grid flex-1 auto-cols-fr grid-flow-col py-8 2xl:py-12">
                                @foreach($destGroups as [$gTitle, $gText, $gPhoto, $gCountries])
                                    <div class="flex min-w-0 flex-col px-5 xl:px-8 2xl:px-11 {{ $loop->first ? '' : 'border-l border-brand-cream' }}">
                                        <div class="relative aspect-[2.3/1] overflow-hidden bg-brand-sky 2xl:aspect-[1.9/1]">
                                            @if($gPhoto)<x-picture :path="$gPhoto" alt="" sizes="22vw" class="absolute inset-0 h-full w-full object-cover"/>@endif
                                        </div>
                                        <p class="mt-6 font-display text-xl font-semibold uppercase leading-tight tracking-[0.05em] text-ink xl:text-2xl 2xl:mt-12 2xl:text-[1.6rem]">{{ $gTitle }}</p>
                                        <span class="mt-4 block h-0.5 w-14 bg-brand-gold 2xl:mt-8" aria-hidden="true"></span>
                                        <p class="mt-3 text-sm leading-snug text-ink-soft 2xl:mt-4 2xl:text-[0.95rem]">{{ $gText }}</p>
                                        <ul class="mt-4 2xl:mt-8">
                                            @foreach($gCountries as [$cTitle, $cUrl, $cTag, $cPhoto])
                                                <li class="{{ $loop->first ? 'border-b border-ink/10 pb-3 2xl:pb-3.5' : 'pt-3 2xl:pt-3.5' }}">
                                                    <a href="{{ $cUrl }}" class="group flex items-center gap-4" @click="menu = null">
                                                        <span class="relative h-[4.4rem] w-[3.4rem] shrink-0 overflow-hidden rounded bg-brand-sky">
                                                            @if($cPhoto)<x-picture :path="$cPhoto" alt="" sizes="5rem" class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105"/>@endif
                                                        </span>
                                                        <span class="min-w-0 flex-1">
                                                            <span class="block font-display text-[0.9rem] font-semibold uppercase leading-[1.1] tracking-[0.05em] text-ink group-hover:text-brand-blue xl:text-base">{{ $cTitle }}</span>
                                                            <span class="mt-1 block text-[0.55rem] uppercase leading-normal tracking-[0.16em] text-ink-soft">{{ $cTag }}</span>
                                                        </span>
                                                        <svg class="h-3 w-6 shrink-0 text-ink transition group-hover:translate-x-1 group-hover:text-brand-blue" viewBox="0 0 24 12" fill="none" stroke="currentColor" stroke-width="1" aria-hidden="true"><path d="M1 6h21.5M17.5 1.5 22.5 6l-5 4.5"/></svg>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @elseif($key === 'courses' && $courseCards->isNotEmpty())
                        @php $arrow = '<svg class="h-2.5 w-4 shrink-0" viewBox="0 0 16 10" fill="none" stroke="currentColor" stroke-width="1" aria-hidden="true"><path d="M0 5h15M11 1l4 4-4 4"/></svg>'; @endphp
                        <div class="flex max-h-[calc(100svh-5rem)] overflow-y-auto bg-[#f5f1e8] text-ink shadow-2xl">
                            {{-- side panel --}}
                            <div class="relative isolate flex w-[26%] shrink-0 flex-col justify-center overflow-hidden px-7 py-16 text-white xl:px-[30px] 2xl:w-[30%]">
                                @if($p = $byStem('geg-menu-hero'))<x-picture :path="$p" alt="" sizes="30vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
                                <span class="absolute inset-0 -z-10 bg-[#000511]/75" aria-hidden="true"></span>
                                <p class="flex items-center gap-3 font-eyebrow text-sm uppercase tracking-[1.2px] text-brand-gold">Explore <span class="h-px w-16 bg-brand-gold"></span></p>
                                <p class="mt-8 font-display text-4xl font-semibold uppercase leading-[1.2] xl:text-[2.75rem] 2xl:text-[50px]">World class<br><span class="italic text-brand-gold">Journeys</span></p>
                                <p class="mt-5 font-eyebrow text-xs font-semibold uppercase leading-normal tracking-[1px] text-brand-sky-light">Icon courses. Breathtaking scenery.<br>Unforgetabble experiences.</p>
                                <p class="mt-5 text-[15px] font-light leading-normal">Play on legendary links, discover stunning coastal views and experience the very best golf destinations across Europe and beyond.</p>
                                <a href="{{ $href }}" class="mt-5 inline-flex items-center gap-3 self-start py-2.5 pr-2.5 font-display text-[15px] font-semibold tracking-[1px] text-brand-gold hover:text-white" @click="menu = null">Explore more {!! $arrow !!}</a>
                            </div>
                            <div class="flex min-w-0 flex-1 flex-col">
                                {{-- one card per country --}}
                                <ul class="grid flex-1 grid-cols-3">
                                    @foreach($courseCards as [$cTitle, $cUrl, $cIcon, $cTag, $cText])
                                        <li class="flex flex-col border border-black/[0.09] p-5">
                                            <a href="{{ $cUrl }}" class="grid size-[42px] place-items-center rounded-full border border-brand-gold text-brand-gold" tabindex="-1" aria-hidden="true" @click="menu = null">
                                                <svg class="size-5" viewBox="0 0 24 24" @if($courseIcons[$cIcon][1]) fill="currentColor" @else fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" @endif>{!! $courseIcons[$cIcon][0] !!}</svg>
                                            </a>
                                            <p class="mt-4 font-display text-lg font-semibold leading-[1.1] text-brand-navy-dark"><a href="{{ $cUrl }}" class="hover:text-brand-blue" @click="menu = null">{{ $cTitle }}</a></p>
                                            <p class="mt-4 flex items-center gap-2.5 font-eyebrow text-xs font-medium uppercase leading-[1.1] tracking-[1.2px] text-brand-navy-dark/70"><span class="h-px w-10 shrink-0 bg-brand-gold" aria-hidden="true"></span>{{ $cTag }}</p>
                                            <p class="mt-6 text-sm leading-[1.1] text-ink/70">{{ $cText }}</p>
                                            <a href="{{ $cUrl }}" class="mt-2.5 inline-flex items-center gap-3 self-start py-2.5 pr-2.5 font-display text-xs font-semibold uppercase leading-none tracking-[1px] text-brand-navy-dark hover:text-brand-blue" @click="menu = null">Explore {!! $arrow !!}<span class="sr-only"> {{ $cTitle }}</span></a>
                                        </li>
                                    @endforeach
                                </ul>
                                {{-- bottom bar --}}
                                <div class="flex items-center justify-between gap-6 px-10 py-6 2xl:pr-[126px]">
                                    <p class="flex items-center gap-5 font-eyebrow text-sm uppercase leading-[1.1] text-brand-navy-dark">
                                        <span class="grid size-[42px] shrink-0 place-items-center rounded-full border border-brand-gold text-brand-gold" aria-hidden="true"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round">{!! $courseIcons['diamond'][0] !!}</svg></span>
                                        Your dream trip. Our golf expertise. The first tee awaits.
                                    </p>
                                    <a href="{{ $href }}" class="inline-flex shrink-0 items-center gap-3 border border-brand-gold px-[30px] py-2.5 font-code-label text-sm font-semibold uppercase leading-none text-brand-navy-dark transition hover:bg-brand-gold" @click="menu = null">Explore all golf courses {!! $arrow !!}</a>
                                </div>
                            </div>
                        </div>
                        @else
                        <div class="container-x">
                            <div class="bg-brand-navy p-6 shadow-2xl ring-1 ring-white/10">
                                <div class="grid grid-cols-6 gap-4">
                                    @foreach($cards as [$title, $url, $photo])
                                        <a href="{{ $url }}" class="group block min-w-0" @click="menu = null">
                                            <span class="relative block aspect-[4/5] overflow-hidden bg-brand-navy-dark">
                                                @if($photo)<x-picture :path="$photo" alt="" sizes="12rem" class="h-full w-full object-cover transition duration-700 group-hover:scale-105"/>@endif
                                                <span class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent"></span>
                                                <span class="absolute inset-x-3 bottom-3 font-display text-base leading-tight text-white group-hover:text-brand-gold">{{ $title }}</span>
                                            </span>
                                        </a>
                                    @endforeach
                                </div>
                                <a href="{{ $all[1] }}" class="mt-5 inline-flex items-center gap-2 text-xs uppercase tracking-[0.18em] text-brand-gold hover:underline" @click="menu = null">{{ $all[0] }} <x-icon name="arrow-right" class="size-3.5"/></a>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            @endforeach
            <div @mouseenter="hover('about')" @mouseleave="menu === 'about' && (menu = null)">
                <span class="inline-flex items-center" :class="menu === 'about' && 'text-brand-gold'">
                    <a href="{{ route('about') }}" class="py-2 pl-3 pr-1 hover:text-brand-gold xl:pl-4">About Us</a>
                    <button type="button" class="py-2 pr-3 xl:pr-4" :aria-expanded="menu === 'about'" aria-controls="mega-about" aria-label="Show the About Us menu" @click="menu = menu === 'about' ? null : 'about'">
                        <span class="inline-flex transition" :class="menu === 'about' && 'rotate-180'"><x-icon name="chevron-down" class="size-4"/></span>
                    </button>
                </span>
                {{-- About Us mega menu, as on goeurogolf.com: three photo cards + "Discover More" link list, thin waves --}}
                <div id="mega-about" x-show="menu === 'about'" x-cloak x-transition.opacity.duration.200ms
                     class="absolute inset-x-0 top-full whitespace-normal font-sans text-base font-normal before:absolute before:inset-x-0 before:-top-4 before:h-4">
                    <div class="relative max-h-[calc(100svh-5rem)] overflow-y-auto overflow-x-hidden rounded-[5px] border border-brand-gold/45 bg-[#fbf8f1] text-ink shadow-[0_30px_70px_rgb(0_0_0/.25),0_8px_25px_rgb(0_0_0/.12)]">
                        <span class="geg-waves absolute right-[-200px] top-[296px] h-[220px] w-[420px]" aria-hidden="true"></span>
                        <div class="relative mx-auto flex max-w-[1390px] gap-5 px-6 py-[30px] xl:gap-0 2xl:px-0">
                            <ul class="grid min-w-0 flex-1 grid-cols-3 gap-5">
                                @foreach($aboutCards as [$cEyebrowImg, $cPhoto, $cEyebrow, $cTitle, $cText, $cUrl])
                                    <li class="relative flex flex-col overflow-hidden bg-brand-mist shadow-[0_10px_40px_-10px_rgb(35_40_48/.4)]">
                                        <a href="{{ route('about') }}" class="relative block h-[200px] shrink-0 overflow-hidden bg-brand-navy p-5 shadow-[0_15px_40px_-10px_rgb(35_40_48/.4)]" tabindex="-1" @click="menu = null">
                                            @if($cPhoto)<x-picture :path="$cPhoto" alt="" sizes="22rem" class="absolute inset-0 h-full w-full object-cover"/>@endif
                                            <span class="relative flex items-center gap-5 font-eyebrow text-xs uppercase leading-[18px] tracking-[1.2px] text-white [text-shadow:0_1px_6px_rgb(0_0_0/.55)]"><span class="h-px w-10 bg-gradient-to-r from-transparent via-[#ffb133] to-[#d4af37]" aria-hidden="true"></span>{{ $cEyebrowImg }}</span>
                                        </a>
                                        <div class="relative flex flex-1 flex-col px-5 pb-12 pt-[18px]">
                                            <p class="flex items-center gap-4 font-eyebrow text-xs font-medium uppercase leading-[1.1] tracking-[1.2px] text-brand-navy-dark"><a href="{{ $cUrl }}" class="hover:text-brand-blue" @click="menu = null">{{ $cEyebrow }}</a><span class="h-px w-[70px] bg-gradient-to-r from-[#d4af37] via-[#ffb133] to-transparent" aria-hidden="true"></span></p>
                                            <p class="mt-3 font-display text-[22px] font-semibold capitalize leading-[1.1] text-ink 2xl:text-2xl"><a href="{{ $cUrl }}" class="hover:text-brand-blue" @click="menu = null">{{ $cTitle }}</a></p>
                                            <p class="mt-4 text-[15px] font-light leading-normal text-ink xl:text-base 2xl:text-lg">{{ $cText }}</p>
                                            <a href="{{ $cUrl }}" class="mt-3 inline-flex items-center gap-1.5 self-start font-eyebrow text-xs font-semibold uppercase leading-none tracking-[1px] text-brand-navy-dark hover:text-brand-blue" @click="menu = null">Learn More <x-icon name="arrow-right" class="size-3.5"/><span class="sr-only"> about {{ $cTitle }}</span></a>
                                            <span class="geg-waves absolute bottom-[-200px] right-[-80px] h-[320px] w-[220px]" aria-hidden="true"></span>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                            {{-- Discover More --}}
                            <div class="w-56 shrink-0 xl:ml-[45px] xl:w-[284px]">
                                <p class="flex items-center gap-[5px] border-b border-ink/10 pb-3 font-display text-[22px] font-semibold italic tracking-[1px] text-brand-navy-dark">
                                    <svg class="size-5 shrink-0 text-brand-orange" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">@foreach([4, 10, 16] as $dy)@foreach([4, 10, 16] as $dx)<circle cx="{{ $dx }}" cy="{{ $dy }}" r="1.6"/>@endforeach @endforeach</svg>
                                    Discover More
                                </p>
                                <ul class="mt-[25px]">
                                    @foreach($aboutLinks as [$lTitle, $lUrl, $lIcon])
                                        <li>
                                            <a href="{{ $lUrl }}" class="group flex items-center gap-3 py-3 pl-1 pr-1 xl:gap-[21px] xl:pl-[11px] xl:pr-[13px]" @click="menu = null">
                                                <svg class="size-5 shrink-0 text-brand-gold" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $aboutIcons[$lIcon] !!}</svg>
                                                <span class="relative top-0.5 flex-1 font-display text-base font-semibold leading-[22px] text-ink group-hover:text-brand-blue xl:text-lg">{{ $lTitle }}</span>
                                                <svg class="relative top-px size-4 shrink-0 text-brand-gold transition group-hover:translate-x-0.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true"><path d="m6 3 5 5-5 5"/></svg>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <a href="{{ route('contact') }}" class="px-3 py-2 hover:text-brand-gold xl:px-4" @if(request()->routeIs('contact')) aria-current="page" @endif>Contact us</a>
        </nav>

        <div class="flex items-center gap-2">
            <button type="button" class="btn btn-outline-light btn-sm hidden sm:inline-flex" @click="$store.modal.show()">Get a Quote</button>
            <button type="button" class="flex shrink-0 items-center gap-2 border border-white/70 py-1.5 pl-3 pr-2 text-xs uppercase tracking-[0.14em] lg:hidden" :aria-expanded="mobile" aria-controls="mobile-menu" @click="mobile = !mobile">
                <span x-text="mobile ? 'Close' : 'Menu'">Menu</span>
                <x-icon name="menu" class="size-6" x-show="!mobile"/>
                <x-icon name="x" class="size-6" x-show="mobile" x-cloak/>
            </button>
        </div>
    </div>

    {{-- Mobile menu (below lg): fills the screen under the bar and locks the page scroll. Quick actions, one accordion
         per menu (photo tiles + "All ..."), the About Us links, contact details. --}}
    <nav id="mobile-menu" class="bg-brand-sky-light text-brand-navy lg:hidden" x-show="mobile" x-cloak aria-label="Mobile"
         x-data="{ sec: 'destinations' }" x-effect="document.documentElement.classList.toggle('overflow-hidden', mobile)"
         x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
        <div class="flex h-[calc(100svh-4rem)] flex-col overflow-y-auto overscroll-contain">
            <div class="container-x grid grid-cols-2 gap-2 border-b border-brand-cream py-3">
                <button type="button" class="btn btn-primary btn-sm" @click="mobile = false; $store.modal.show()">Get a Quote</button>
                @if($phone)
                    <a class="btn btn-outline btn-sm" href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"><x-icon name="phone" class="size-3.5"/> Call Us</a>
                @else
                    <a class="btn btn-outline btn-sm" href="{{ route('contact') }}">Contact Us</a>
                @endif
            </div>
            <div class="container-x py-1">
                <a class="flex items-center justify-between border-b border-brand-cream py-3.5 font-medium" href="{{ route('home') }}">Home</a>
                @foreach($menus as $key => [$label, $href, $cards, $all])
                    <div class="border-b border-brand-cream">
                        <button type="button" class="flex w-full items-center justify-between py-3.5 font-medium" :class="sec === '{{ $key }}' && 'text-brand-blue'"
                                :aria-expanded="sec === '{{ $key }}'" aria-controls="m-{{ $key }}" @click="sec = sec === '{{ $key }}' ? null : '{{ $key }}'">
                            {{ $label }}
                            <span class="grid size-7 place-items-center rounded-full bg-white transition" :class="sec === '{{ $key }}' && 'rotate-180'"><x-icon name="chevron-down" class="size-4"/></span>
                        </button>
                        <div id="m-{{ $key }}" x-show="sec === '{{ $key }}'" x-cloak class="pb-4">
                            <div class="grid grid-cols-2 gap-2">
                                @foreach($cards as [$title, $url, $photo])
                                    <a href="{{ $url }}" class="group relative block h-24 overflow-hidden bg-brand-navy" @click="mobile = false">
                                        @if($photo)<x-picture :path="$photo" alt="" sizes="50vw" class="absolute inset-0 h-full w-full object-cover"/>@endif
                                        <span class="absolute inset-0 bg-gradient-to-t from-black/75 to-black/10"></span>
                                        <span class="absolute inset-x-3 bottom-2.5 text-[0.85rem] font-medium leading-tight text-white">{{ $title }}</span>
                                    </a>
                                @endforeach
                            </div>
                            <a href="{{ $all[1] }}" class="mt-3 inline-flex items-center gap-1.5 text-[0.8rem] font-medium uppercase tracking-wider text-brand-blue" @click="mobile = false">{{ $all[0] }} <x-icon name="arrow-right" class="size-3.5"/></a>
                        </div>
                    </div>
                @endforeach
                <div class="border-b border-brand-cream">
                    <button type="button" class="flex w-full items-center justify-between py-3.5 font-medium" :aria-expanded="sec === 'about'" aria-controls="m-about" @click="sec = sec === 'about' ? null : 'about'">
                        About Us <span class="grid size-7 place-items-center rounded-full bg-white transition" :class="sec === 'about' && 'rotate-180'"><x-icon name="chevron-down" class="size-4"/></span>
                    </button>
                    <ul id="m-about" x-show="sec === 'about'" x-cloak class="grid grid-cols-2 gap-x-4 pb-4 text-[0.9rem]">
                        @foreach($about as [$t, $u])<li><a class="block py-2" href="{{ $u }}" @click="mobile = false">{{ $t }}</a></li>@endforeach
                    </ul>
                </div>
                <a class="flex items-center justify-between border-b border-brand-cream py-3.5 font-medium" href="{{ route('contact') }}">Contact us</a>
            </div>
            <div class="mt-auto bg-brand-navy text-white">
                <div class="container-x space-y-2 py-4 text-sm">
                    @if($phone)<a class="flex items-center gap-3 py-1" href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"><x-icon name="phone" class="size-4 text-brand-gold"/>{{ $phoneDisplay }}</a>@endif
                    @if($email)<a class="flex items-center gap-3 py-1" href="mailto:{{ $email }}"><x-icon name="mail" class="size-4 text-brand-gold"/>{{ $email }}</a>@endif
                </div>
            </div>
        </div>
    </nav>
</header>
