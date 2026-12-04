{{-- Golf course card, a copy of goeurogolf.com's country course list card (measured 2026-12-04).
     From md (443px wide at 1897px): photo 245px (card photo, else the course photo) under a navy gradient (70%), country
     and region labels after a 40px gold rule (DM Sans 14px white, sorted A-Z as on the source), frosted strip with holes |
     length (Jost 12px, gold divider); "FOUNDED IN …" eyebrow + 70px rule; name DM Sans 20px bold; the events block (3px
     gold bar, 30px padding, title DM Sans 13px heavy + 34px rule, up to three events in Jost 15px with diamond bullets and
     faint dividers); GET A QUOTE + More Info. Faint circles bottom right (.geg-pcard::after).
     Phones (360x199): photo as a 144px column; eyebrow 8px, name 18px, More Info, then GET A QUOTE; no labels, strip or events.
     Gold / tan text on cream is darker than the source's for WCAG AA (as on the package card). --}}
@props(['course'])
@php
    $c = $course;
    $photo = $c->card_image ?: $c->image;
    $labels = array_values(array_filter([$c->destination?->name, $c->region]));
    sort($labels, SORT_STRING);
    $length = trim(preg_replace('/\s+/', ' ', strip_tags((string) $c->length)));
    preg_match('#<h\d[^>]*>(.*?)</h\d>#s', (string) $c->events, $h);
    preg_match_all('#<li[^>]*>(.*?)</li>#s', (string) $c->events, $m);
    $eventsTitle = trim(html_entity_decode(strip_tags($h[1] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $events = array_slice(array_values(array_filter(array_map(fn ($x) => trim(html_entity_decode(strip_tags($x), ENT_QUOTES | ENT_HTML5, 'UTF-8')), $m[1]))), 0, 3);
@endphp
<article {{ $attributes->merge(['class' => 'geg-pcard relative isolate flex h-full min-h-[199px] flex-row overflow-hidden bg-brand-mist shadow-[0_15px_40px_-10px_rgb(35_40_48/.4)] md:flex-col']) }}>
    <a href="{{ $c->url() }}" class="relative block w-[144px] shrink-0 overflow-hidden bg-brand-navy md:h-[245px] md:w-auto" tabindex="-1" aria-hidden="true">
        @if($photo)<x-picture :path="$photo" alt="" sizes="(min-width: 1024px) 443px, (min-width: 768px) 45vw, 144px" class="absolute inset-0 h-full w-full object-cover"/>@endif
        <span class="absolute inset-0 bg-[linear-gradient(rgb(2_1_1/0)_0%,#181e2e_100%)] opacity-70"></span>
        @if($labels)
            <span class="absolute left-5 top-5 hidden items-center gap-5 md:flex">
                <span class="h-px w-10 bg-gradient-to-r from-transparent via-[#ffb133] to-[#d4af37]"></span>
                <span class="font-eyebrow text-sm uppercase leading-[14px] tracking-[1.2px] text-white">@foreach($labels as $l)<span>{{ $l }}</span>@endforeach</span>
            </span>
        @endif
        @if($c->holes || $length)
            <span class="absolute inset-x-0 bottom-0 hidden h-[38px] items-center bg-white/[0.08] px-5 font-sans text-xs font-normal uppercase leading-[18px] text-white shadow-[0_4px_16px_rgb(0_0_0/.08)] md:flex">
                @if($c->holes)
                    <span class="inline-flex items-center gap-[5px] whitespace-nowrap">
                        <svg class="h-3.5 w-[18px] shrink-0 text-brand-gold" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21V3l8 3.5L9 10"/><ellipse cx="9" cy="21" rx="6" ry="1.5"/></svg>{{ $c->holes }} Holes
                    </span>
                @endif
                @if($c->holes && $length)<span class="mx-[25px] h-[18px] w-px shrink-0 bg-brand-gold"></span>@endif
                @if($length)
                    <span class="inline-flex min-w-0 items-center gap-[5px]">
                        <svg class="h-3.5 w-[18px] shrink-0 text-brand-gold" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 15V8h11l3 4h3a1 1 0 0 1 1 1v2M3 15h18M7 8V5h5v3M3 15v1M21 15v1"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg><span class="truncate">{{ $length }}</span>
                    </span>
                @endif
            </span>
        @endif
    </a>
    <div class="relative flex min-w-0 flex-1 flex-col px-5 pb-5 pt-[15px]">
        @if($c->founded)
            <p class="flex items-center gap-[9px] font-eyebrow text-[8px] font-bold uppercase leading-[14.4px] tracking-[1.62px] text-brand-blue md:gap-3 md:text-xs md:tracking-[1.2px]">Founded in {{ $c->founded }}<span class="h-px w-[35px] shrink-0 bg-gradient-to-r from-[#d4af37] via-[#ffb133] to-transparent md:w-[70px]" aria-hidden="true"></span></p>
        @endif
        <h3 class="mt-5 font-eyebrow text-lg font-bold capitalize leading-[21.6px] text-[#181e2e] md:text-xl md:leading-6"><a href="{{ $c->url() }}" class="hover:text-brand-blue">{{ $c->name }}</a></h3>
        @if($events)
            <div class="relative mt-5 hidden px-[30px] py-2.5 md:block">
                <span class="absolute inset-y-0 left-0 w-[3px] bg-gradient-to-b from-[#dec99b] to-[#c4a46b]" aria-hidden="true"></span>
                @if($eventsTitle)
                    <p class="mb-5 font-eyebrow text-[13px] font-black uppercase leading-[18.2px] tracking-[0.26px] text-[#182536] after:mt-[11px] after:block after:h-px after:w-[34px] after:bg-[#c4a46b]">{{ $eventsTitle }}</p>
                @endif
                <ul>
                    @foreach($events as $e)
                        <li class="relative border-b border-[rgb(24_37_54/.08)] py-[13px] pl-[22px] font-sans text-[15px] font-normal leading-[23.25px] text-[#4e5660] first:pt-0 last:border-b-0 last:pb-0"><span class="absolute left-0.5 top-[22px] size-1.5 rotate-45 border border-[#c4a46b] {{ $loop->first ? '!top-[9px]' : '' }}" aria-hidden="true"></span>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        {{-- phones: More Info, then the button (the source's order); from md the button on the left, More Info on the right --}}
        <div class="mt-5 flex flex-col-reverse items-start gap-[13px] md:flex-row md:items-center md:justify-between md:gap-5">
            <button type="button" class="btn-card px-5 py-2.5 text-[12px] md:px-[30px] md:py-[15px] md:text-[14px]" data-title="Get a quote: {{ $c->name }}" data-prefill="I'm interested in a golf trip that includes {{ $c->name }}."
                    @click="$store.modal.show({form:'header_modal', ...$el.dataset})">Get a Quote<span class="sr-only"> for {{ $c->name }}</span></button>
            <a href="{{ $c->url() }}" class="inline-flex items-center gap-1.5 pt-[7px] font-eyebrow text-[13px] font-medium leading-none text-[#181e2e] hover:underline md:pt-0">More Info <x-icon name="arrow-right" class="size-3.5"/><span class="sr-only"> about {{ $c->name }}</span></a>
        </div>
    </div>
</article>
