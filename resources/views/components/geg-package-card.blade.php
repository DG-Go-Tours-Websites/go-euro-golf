{{-- Package card, a copy of the goeurogolf.com listing card.
     From 768px (measured 2026-12-04 at 1897px, card 453px wide): photo (navy corner gradient) with the country and a
     gold rule, frosted strip with duration | reviews; tier eyebrow with a gold rule; title DM Sans 20/700; "Golf Courses:"
     in two columns; More Info; "From" + old price (struck through) beside the price; GET A QUOTE (half width) + More Info;
     faint concentric circles bottom right.
     Below 768px (measured at 390px, card 360px wide): side by side, the photo a 144px column (country centred at the
     top, empty frosted strip at the bottom), then tier, title DM Sans 18/700, star + reviews, old price + price 20px,
     full-width GET A QUOTE and More Info on the right; no course list or duration.
     related = true (package page "Planning Your Next Golf Escape?" carousel, as on the source): no More Info under the
     course list, no struck-through old price, the price 30px under the list instead of pushed to the bottom.
     listLink = false (golf course pages, as on the source): no More Info under the course list.
     Colours: the source's gold / tan text fails WCAG AA on cream, so text uses the darker gold tokens. --}}
@props(['package', 'headingTag' => 'h3', 'related' => false, 'listLink' => true])
@php
    $p = $package;
    $cover = $p->coverPath();
    $courses = array_slice($p->course_names ?? [], 0, 6);
    $country = $p->destination?->name;
@endphp
<article {{ $attributes->merge(['class' => 'geg-pcard relative isolate flex flex-row overflow-hidden bg-brand-mist shadow-[0_5px_20px_1px_rgb(35_40_48/.26)] md:flex-col']) }}>
    <a href="{{ $p->url() }}" class="relative block w-[144px] shrink-0 overflow-hidden bg-brand-navy md:aspect-[453/245] md:w-auto" tabindex="-1" aria-hidden="true">
        @if($cover)<x-picture :path="$cover" alt="" sizes="(min-width: 1024px) 28rem, (min-width: 768px) 45vw, 144px" class="absolute inset-0 h-full w-full object-cover transition duration-700 hover:scale-105"/>@endif
        <span class="absolute inset-0 bg-[linear-gradient(320deg,transparent_0%,#181e2e_100%)] opacity-70 md:opacity-60"></span>
        @if($country)<span class="absolute inset-x-2.5 top-2.5 flex items-center justify-center gap-[9px] font-sans text-xs uppercase leading-[1.1] tracking-[1.62px] text-white md:inset-x-auto md:left-5 md:top-5 md:justify-start md:gap-5 md:text-sm md:tracking-[1.2px]"><span class="h-px w-10 shrink-0 bg-gradient-to-r from-transparent via-[#ffb133] to-[#d4af37]"></span>{{ $country }}</span>@endif
        <span class="absolute inset-x-2.5 bottom-2.5 h-5 bg-white/[0.08] shadow-[0_4px_16px_rgb(0_0_0/.08)] md:hidden"></span>
        @if($p->duration || $p->review_count)
            <span class="absolute inset-x-0 bottom-0 hidden items-center whitespace-nowrap bg-white/[0.08] px-5 py-2.5 text-xs uppercase leading-[18px] text-white shadow-[0_4px_16px_rgb(0_0_0/.08)] backdrop-blur-sm md:flex">
                @if($p->duration)<span class="inline-flex items-center gap-[5px]"><x-icon name="calendar" class="size-3.5 text-brand-gold"/>{{ $p->duration }}</span>@endif
                @if($p->duration && $p->review_count)<span class="mx-6 h-5 w-px bg-white/40"></span>@endif
                @if($p->review_count)<span class="inline-flex items-center gap-[5px]"><x-icon name="star" class="size-3.5 text-brand-gold"/>{{ number_format($p->review_count) }} customer reviews</span>@endif
            </span>
        @endif
    </a>
    <div class="relative flex min-w-0 flex-1 flex-col p-5 md:pt-0">
        <div class="min-h-[45px] md:min-h-0">
            @if($p->tourType)<p class="flex items-center gap-[9px] font-eyebrow text-[8px] font-bold uppercase leading-[1.8] tracking-[1.62px] text-brand-blue md:gap-4 md:pb-2.5 md:pt-[15px] md:text-xs md:leading-[1.2] md:tracking-[1.2px]">{{ $p->tourType->name }}<span class="h-px w-[35px] shrink-0 bg-gradient-to-r from-[#d4af37] via-[#ffb133] to-transparent md:w-16" aria-hidden="true"></span></p>@else<span class="hidden md:block {{ $related ? 'pt-[38px]' : 'pt-[15px]' }}"></span>@endif
        </div>
        <{{ $headingTag }} class="mt-2.5 font-eyebrow text-lg font-bold capitalize leading-[1.2] tracking-normal text-brand-navy-dark md:mt-0 md:pb-5 md:pt-2.5 md:text-xl md:leading-6"><a href="{{ $p->url() }}" class="hover:text-brand-blue">{{ $p->title }}</a></{{ $headingTag }}>
        @if($p->review_count)<p class="mt-[5px] flex items-center gap-[5px] font-sans text-[10px] uppercase leading-[15px] text-brand-navy-dark md:hidden"><x-icon name="star" class="mx-0.5 size-3.5 text-brand-orange"/>{{ number_format($p->review_count) }} customer reviews</p>@endif
        @if($courses)
            <p class="mt-[15px] hidden font-eyebrow text-xs font-semibold uppercase leading-[1.2] tracking-[1px] text-brand-navy-dark md:block">Golf Courses:</p>
            <ul class="mt-2.5 hidden grid-cols-2 md:grid">
                @foreach($courses as $c)<li class="py-[5px] pl-7 pr-[5px] text-sm font-normal leading-[1.6] text-ink">{{ $c }}</li>@endforeach
            </ul>
        @endif
        @unless($related || ! $listLink)<a href="{{ $p->url() }}" class="mt-1.5 hidden items-center gap-1.5 self-start py-[5px] font-eyebrow text-[13px] font-medium leading-none text-brand-blue hover:underline md:inline-flex">More Info <x-icon name="arrow-right" class="size-3.5"/><span class="sr-only"> about {{ $p->title }}</span></a>@endunless
        <div class="mt-5 flex items-end gap-[15px] {{ $related ? 'md:pt-[50px]' : 'md:mt-auto md:pt-[30px]' }} md:gap-[30px]">
            @if($p->hasSale() && ! $related)
                <p class="font-eyebrow text-xs font-medium leading-[1.2] text-ink-soft line-through md:text-lg md:leading-[1.1]"><span class="sr-only">Was </span><span class="mb-1.5 block leading-none md:mb-0 md:inline md:leading-[1.1]">From</span><span class="hidden md:inline"><br></span>{{ $p->currencySign() }}{{ number_format((float) $p->price_was) }}</p>
            @endif
            <p class="font-eyebrow text-xl font-medium leading-[1.1] text-[#8c6f3e] md:text-[26px]">{{ $p->priceLabel() }}</p>
        </div>
        <div class="mt-2.5 flex flex-col gap-5 md:mt-5 md:flex-row md:items-center md:justify-between md:gap-3">
            <button type="button" class="btn-card w-full md:w-[48%]" data-title="Get a quote: {{ $p->title }}"
                    @click="$store.modal.show({form:'package_quote', packageId: {{ $p->id }}, ...$el.dataset})">Get a Quote<span class="sr-only"> for {{ $p->title }}</span></button>
            <a href="{{ $p->url() }}" class="inline-flex h-6 items-center gap-1.5 self-end font-eyebrow text-[13px] font-medium leading-none text-brand-blue hover:underline md:h-auto md:self-auto" tabindex="-1" aria-hidden="true">More Info <x-icon name="arrow-right" class="size-3.5"/></a>
        </div>
    </div>
</article>
