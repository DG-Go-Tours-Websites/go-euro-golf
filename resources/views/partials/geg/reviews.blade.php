{{-- Google reviews band (goeurogolf.com): looping golf film behind a dark overlay, "Excellent • 512+ Reviews on Google",
     one review at a time with dots. Reviews come from Admin > Testimonials ($testimonials); the count from Site settings. --}}
@php
    $reviews = ($testimonials ?? \App\Models\Testimonial::forPage())->values();
    $poster = \App\Models\Media::byStem('geg-reviews');
    $count = $site['google_reviews_count'] ?? '';
@endphp
@if($reviews->isNotEmpty())
<section class="relative isolate overflow-hidden bg-brand-navy-dark py-16 text-white sm:py-20" data-video-root aria-label="Guest reviews"
         x-data="{ i: 0, n: {{ $reviews->count() }}, t: null, go(k) { this.i = (k + this.n) % this.n }, start() { if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) this.t = setInterval(() => this.go(this.i + 1), 7000) } }"
         x-init="start()" @mouseenter="clearInterval(t)" @mouseleave="start()">
    @if($poster)<x-picture :path="$poster->path" alt="" sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    <x-video-bg src="banner.mp4" class="absolute inset-0 -z-20 h-full w-full object-cover"/>
    <div class="absolute inset-0 -z-10 bg-brand-navy-dark/75" aria-hidden="true"></div>
    <div class="container-x max-w-5xl text-center">
        @if(($site['google_rating_enabled'] ?? '0') === '1' && ($site['google_rating'] ?? ''))
            @php $url = $site['google_reviews_url'] ?? ''; @endphp
            <p class="text-xs text-white/90">@if($url)<a href="{{ $url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 hover:underline">@else<span class="inline-flex items-center gap-2">@endif
                <x-stars :rating="(float) $site['google_rating']" badge class="text-brand-gold"/> Excellent &bull; {{ $count ? $count.'+ ' : '' }}Reviews on Google
            @if($url)</a>@else</span>@endif</p>
        @else
            <h2 class="text-xs uppercase tracking-[0.2em] text-brand-gold">What our golfers say</h2>
        @endif
        <div class="relative mt-6 grid">
            @foreach($reviews as $k => $r)
                <figure class="col-start-1 row-start-1 transition-opacity duration-700" x-show="i === {{ $k }}" x-transition.opacity @if($k) x-cloak @endif>
                    <blockquote class="font-display text-lg font-semibold leading-relaxed sm:text-xl">&ldquo;{{ $r->quote }}&rdquo;</blockquote>
                    <figcaption class="mt-6 inline-flex items-center gap-3 text-left">
                        <span class="grid size-10 place-items-center rounded-full bg-[#2e4a35] font-display text-white" aria-hidden="true">{{ mb_substr($r->name, 0, 1) }}</span>
                        <span><span class="block text-base font-normal">{{ $r->name }}</span>@if($r->source)<span class="block text-xs text-white/70">{{ $r->source }}</span>@endif</span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
        @if($reviews->count() > 1)
            <div class="mt-8 flex justify-center gap-2">
                @foreach($reviews as $k => $r)
                    <button type="button" class="size-2.5 rounded-full transition" :class="i === {{ $k }} ? 'bg-brand-gold' : 'bg-white/35'" @click="go({{ $k }})" aria-label="Show review {{ $k + 1 }}" :aria-current="i === {{ $k }}"></button>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endif
