{{-- Package card as on goeurogolf.com listings: photo with the country (gold rule) and duration / reviews over it, the tier
     eyebrow, title, "Golf Courses:" in two columns, "From" + crossed-out old price, the price, GET A QUOTE / More Info. --}}
@props(['package', 'headingTag' => 'h3'])
@php
    $p = $package;
    $cover = $p->coverPath();
    $courses = array_slice($p->course_names ?? [], 0, 6);
    $country = $p->destination?->name;
@endphp
<article {{ $attributes->merge(['class' => 'flex flex-col bg-brand-mist shadow-[0_10px_30px_-18px_rgb(31_37_53/.45)]']) }}>
    <a href="{{ $p->url() }}" class="relative block aspect-[16/9] overflow-hidden bg-brand-navy" tabindex="-1" aria-hidden="true">
        @if($cover)<x-picture :path="$cover" alt="" sizes="(min-width: 1024px) 26rem, (min-width: 640px) 45vw, 90vw" class="h-full w-full object-cover transition duration-700 hover:scale-105"/>@endif
        <span class="absolute inset-0 bg-gradient-to-b from-black/45 via-transparent to-black/60"></span>
        @if($country)<span class="absolute left-4 top-4 inline-flex items-center gap-3 text-[0.68rem] font-medium uppercase tracking-[0.2em] text-white"><span class="h-px w-6 bg-brand-gold"></span>{{ $country }}</span>@endif
        <span class="absolute inset-x-4 bottom-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-[0.62rem] font-medium uppercase tracking-wider text-white">
            @if($p->duration)<span class="inline-flex items-center gap-1.5"><x-icon name="calendar" class="size-3.5 text-brand-gold"/>{{ $p->duration }}</span>@endif
            @if($p->review_count)<span class="inline-flex items-center gap-1.5"><x-icon name="star" class="size-3.5 text-brand-gold"/>{{ number_format($p->review_count) }} customer reviews</span>@endif
        </span>
    </a>
    <div class="flex flex-1 flex-col px-5 pb-5 pt-4">
        @if($p->tourType)<p class="inline-flex items-center gap-3 text-[0.66rem] font-medium uppercase tracking-[0.18em] text-brand-blue">{{ $p->tourType->name }}<span class="h-px w-10 bg-brand-gold"></span></p>@endif
        <{{ $headingTag }} class="mt-2 font-sans text-[1.05rem] font-medium leading-snug tracking-normal text-ink"><a href="{{ $p->url() }}" class="hover:text-brand-blue">{{ $p->title }}</a></{{ $headingTag }}>
        @if($courses)
            <p class="mt-4 text-[0.66rem] font-medium uppercase tracking-[0.16em] text-ink">Golf Courses:</p>
            <ul class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1.5 text-[0.8rem] text-ink-soft">
                @foreach($courses as $c)<li class="flex items-start gap-1.5 leading-snug"><x-icon name="flag" class="mt-0.5 size-3.5 shrink-0 text-brand-gold-dark"/>{{ $c }}</li>@endforeach
            </ul>
        @endif
        <a href="{{ $p->url() }}" class="mt-2 inline-flex items-center gap-1 self-start text-[0.72rem] text-ink-soft hover:text-brand-blue">More Info <x-icon name="arrow-right" class="size-3"/><span class="sr-only"> about {{ $p->title }}</span></a>
        <div class="mt-auto pt-4">
            @if($p->hasSale())
                <p class="text-sm text-ink-soft">From<br><span class="line-through">{{ $p->currencySign() }}{{ number_format((float) $p->price_was) }}</span></p>
            @endif
            <p class="text-2xl font-medium text-brand-blue">{{ $p->priceLabel() }}</p>
        </div>
        <div class="mt-4 flex items-center justify-between gap-3">
            <button type="button" class="btn btn-primary btn-sm" data-title="Get a quote: {{ $p->title }}"
                    @click="$store.modal.show({form:'package_quote', packageId: {{ $p->id }}, ...$el.dataset})">Get a Quote<span class="sr-only"> for {{ $p->title }}</span></button>
            <a href="{{ $p->url() }}" class="inline-flex items-center gap-1 text-[0.72rem] text-ink-soft hover:text-brand-blue" tabindex="-1" aria-hidden="true">View trip <x-icon name="arrow-right" class="size-3"/></a>
        </div>
    </div>
</article>
