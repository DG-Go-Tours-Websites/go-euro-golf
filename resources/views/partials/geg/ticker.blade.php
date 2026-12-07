{{-- Endless line along the bottom of a hero, as on goeurogolf.com (measured 2026-12-04 at 1897px). Two copies of the
     set slide by one set (.geg-marquee in app.css); pauses on hover / keyboard focus (WCAG 2.2.2; the source does not),
     static for reduced motion. $style:
     'courses' (default; golf courses hub, country and course-list pages): course names in JetBrains Mono 18px cream,
               100px apart, on a frosted full-width band 10px above the hero's bottom edge, starting at the 1420px column with a faded
               left edge, ≈99px/s (duration from the list's width);
     'perks'   (Destinations, About, Contact, inner and package pages): "Save Up To 27% · Premium Service ..." in Lexend Deca
               12px light uppercase white, 60px apart, 10px from the sides, both edges faded, ≈49px/s, 10px above the bottom;
     'flush' => true: no 10px gap under the courses band (the Golf Courses hub, owner's request 2026-12-04);
     'contained' => true: the home hero version (centred 1140px strip). --}}
@php $style = ($contained ?? false) ? 'contained' : ($style ?? 'courses'); @endphp
@if($style === 'contained')
<div class="container-x pb-14 sm:pb-20">
    <div class="geg-marquee mx-auto max-w-[1140px] py-3 [mask-image:linear-gradient(to_right,transparent,#000_12%,#000_88%,transparent)]" aria-label="{{ $label ?? 'Golf courses' }}">
        <div class="geg-marquee-track" style="--marquee-duration: {{ max(25, count($items) * 4) }}s">
            @foreach([false, true] as $copy)
                <ul class="flex shrink-0 items-center" @if($copy) aria-hidden="true" @endif>
                    @foreach($items as $name)
                        <li class="whitespace-nowrap px-[30px] font-nav text-xs font-light uppercase tracking-[0.08em] text-white">{{ $name }}</li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>
</div>
@elseif($style === 'perks')
{{-- 4 copies so a short set still fills a wide screen; the track slides by half (2 sets): the source moves 49-53px/s = one set every 16.7s.
     'band' => true (package pages, measured 2026-12-07): a 61px frosted band (white 8%) across the hero, 15px in from the
     sides on phones, the strip itself in the 1390px column with faded edges, 10px above the hero's bottom edge. --}}
@if($band ?? false)<div class="mx-[15px] mb-[10px] flex h-[61px] items-center bg-white/[0.08] lg:mx-0"><div class="container-x w-full">@endif
<div class="geg-marquee {{ ($band ?? false) ? '' : 'mx-[10px] mb-[10px] py-3' }} [mask-image:linear-gradient(to_right,transparent,#000_12%,#000_88%,transparent)]" aria-label="{{ $label ?? 'Why book with us' }}">
    <div class="geg-marquee-track" style="--marquee-duration: 33.4s">
        @foreach([false, true, true, true] as $copy)
            <ul class="flex shrink-0 items-center" @if($copy) aria-hidden="true" @endif>
                @foreach($items as $name)
                    <li class="whitespace-nowrap px-[30px] font-nav text-xs font-light uppercase leading-[1.4] tracking-[0.96px] text-white">{{ $name }}</li>
                @endforeach
            </ul>
        @endforeach
    </div>
</div>
@if($band ?? false)</div></div>@endif
@else
@php
    // JetBrains Mono is monospaced (10.8px a character at 18px): one set = names + 100px gaps; the source scrolls at 98.75px/s
    $setWidth = array_sum(array_map(fn ($n) => mb_strlen($n) * 10.8 + 100, $items));
    $seconds = round(2 * $setWidth / 98.75, 1);
@endphp
{{-- frosted band (white 8%, 6px backdrop blur), 67px tall, 10px above the hero bottom; the names start at the
     1420px content column with a faded left edge and run to the right edge of the screen, as on the source --}}
<div class="{{ ($flush ?? false) ? '' : 'mb-[10px]' }} bg-white/[0.08] py-5 backdrop-blur-[6px]">
<div class="geg-marquee ml-[max(15px,calc((100%-1420px)/2))] [mask-image:linear-gradient(to_right,transparent,#000_240px)]" aria-label="{{ $label ?? 'Golf courses' }}">
    <div class="geg-marquee-track" style="--marquee-duration: {{ $seconds }}s">
        {{-- 4 copies (a country may list few courses); the track slides by 2 sets at the source's speed --}}
        @foreach([false, true, true, true] as $copy)
            <ul class="flex shrink-0 items-center" @if($copy) aria-hidden="true" @endif>
                @foreach($items as $name)
                    <li class="mr-[100px] whitespace-nowrap font-code-label text-lg font-normal leading-[27px] text-brand-sky">{{ $name }}</li>
                @endforeach
            </ul>
        @endforeach
    </div>
</div>
</div>
@endif
