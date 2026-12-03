{{-- Endless line of names (golf courses / countries) along the bottom of a hero, as on goeurogolf.com.
     Two copies of the set slide by one set (.geg-marquee in app.css); pauses on hover, static for reduced motion. --}}
<div class="geg-marquee border-t border-white/15 bg-brand-navy-dark/40 py-3" aria-label="{{ $label ?? 'Golf courses' }}">
    <div class="geg-marquee-track" style="--marquee-duration: {{ max(25, count($items) * 4) }}s">
        @foreach([false, true] as $copy)
            <ul class="flex shrink-0 items-center" @if($copy) aria-hidden="true" @endif>
                @foreach($items as $name)
                    <li class="whitespace-nowrap px-8 font-display text-base tracking-wide text-white/85">{{ $name }}</li>
                @endforeach
            </ul>
        @endforeach
    </div>
</div>
