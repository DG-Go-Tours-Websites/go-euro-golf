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
    $menus = [
        'destinations' => ['Destination', route('destinations.index'), $destinations->map(fn ($d) => [$d->name.' Golf Tours', route('destinations.show', $d->slug), $countryPhoto($d)])->all(), ['All destinations', route('destinations.index')]],
        'courses' => ['Golf Courses', route('golf-courses.index'), $destinations->map(fn ($d) => [$d->name.' Golf Courses', route('golf-courses.country', $d->slug), $countryPhoto($d)])->all(), ['All golf courses', route('golf-courses.index')]],
    ];
    $about = [
        ['About Us', route('about')], ["Let's Plan Your Trip", route('contact')], ['How To Book', url('/how-to-book')], ['Why Book With Us', url('/why-book-with-us')],
        ['Careers', url('/careers')], ['Become A Supplier', url('/becoming-a-supplier')], ['Press', url('/press')], ['Price Guarantee', url('/price-guarantee')],
        ['Partners', url('/partners-who-we-work-with')], ['Testimonials', route('testimonials')],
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

        <nav class="hidden items-center gap-1 whitespace-nowrap text-[0.95rem] font-medium lg:flex" aria-label="Main">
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
                         class="absolute inset-x-0 top-full whitespace-normal before:absolute before:inset-x-0 before:-top-4 before:h-4">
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
                                        <p class="mt-6 font-display text-xl uppercase leading-tight text-ink xl:text-2xl 2xl:mt-12 2xl:text-[1.6rem]">{{ $gTitle }}</p>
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
            <div class="relative" @mouseenter="hover('about')" @mouseleave="menu === 'about' && (menu = null)">
                <span class="inline-flex items-center" :class="menu === 'about' && 'text-brand-gold'">
                    <a href="{{ route('about') }}" class="py-2 pl-3 pr-1 hover:text-brand-gold xl:pl-4">About Us</a>
                    <button type="button" class="py-2 pr-3 xl:pr-4" :aria-expanded="menu === 'about'" aria-controls="mega-about" aria-label="Show the About Us menu" @click="menu = menu === 'about' ? null : 'about'">
                        <span class="inline-flex transition" :class="menu === 'about' && 'rotate-180'"><x-icon name="chevron-down" class="size-4"/></span>
                    </button>
                </span>
                <ul id="mega-about" x-show="menu === 'about'" x-cloak x-transition.opacity.duration.200ms
                    class="absolute left-0 top-full w-60 bg-brand-navy py-3 shadow-2xl ring-1 ring-white/10 before:absolute before:inset-x-0 before:-top-4 before:h-4">
                    @foreach($about as [$t, $u])<li><a href="{{ $u }}" class="block px-5 py-2 text-sm hover:bg-white/5 hover:text-brand-gold" @click="menu = null">{{ $t }}</a></li>@endforeach
                </ul>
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
