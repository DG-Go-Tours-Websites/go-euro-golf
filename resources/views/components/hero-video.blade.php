@props(['url' => null])
{{-- A course's own film behind its hero, as on goeurogolf.com (App\Support\VideoEmbed: YouTube via youtube-nocookie, Vimeo
     background player, or a direct .mp4 / .webm). Muted, looped, no controls, covers the hero (container query units) and
     fades in over the photo once it plays. Loaded only after the page has finished loading, and never on phones, with
     reduced motion or Save-Data (the photo stays). A pause / play button (WCAG 2.2.2) sits in the hero's top-right corner,
     under the header. Put it inside the hero section, before the overlay. --}}
@php $heroVid = \App\Support\VideoEmbed::background($url); @endphp
@if($heroVid)
<div class="contents"
     x-data="{ on: false, paused: false, src: @js($heroVid['src']), type: @js($heroVid['type']),
        start() {
            if (matchMedia('(prefers-reduced-motion: reduce)').matches || matchMedia('(max-width: 767px)').matches || (navigator.connection && navigator.connection.saveData)) return;
            const el = this.$refs.player;
            if (this.type === 'file') { el.src = this.src; el.play().catch(() => {}); el.addEventListener('playing', () => this.on = true, { once: true }); return; }
            el.addEventListener('load', () => setTimeout(() => this.on = true, 1800), { once: true });
            el.src = this.src;
        },
        toggle() {
            this.paused = ! this.paused;
            const el = this.$refs.player;
            if (this.type === 'file') { this.paused ? el.pause() : el.play().catch(() => {}); return; }
            const msg = this.type === 'youtube' ? JSON.stringify({ event: 'command', func: this.paused ? 'pauseVideo' : 'playVideo', args: '' }) : JSON.stringify({ method: this.paused ? 'pause' : 'play' });
            el.contentWindow && el.contentWindow.postMessage(msg, '*');
        } }"
     x-init="document.readyState === 'complete' ? setTimeout(() => start(), 400) : addEventListener('load', () => setTimeout(() => start(), 400), { once: true })">
    <div class="absolute inset-0 -z-[15] overflow-hidden [container-type:size]" aria-hidden="true">
    @if($heroVid['type'] === 'file')
        <video x-ref="player" muted loop playsinline preload="none" tabindex="-1"
               class="absolute left-1/2 top-1/2 h-full w-full -translate-x-1/2 -translate-y-1/2 object-cover opacity-0 transition-opacity duration-[1500ms]" :class="on && 'opacity-100'"></video>
    @else
        {{-- 16:9 frame scaled to cover the hero; 1.15 more hides the player's edges and title --}}
        <iframe x-ref="player" title="Background video" tabindex="-1" allow="autoplay; encrypted-media; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin"
                class="pointer-events-none absolute left-1/2 top-1/2 h-[max(100cqh,56.25cqw)] w-[max(100cqw,177.78cqh)] -translate-x-1/2 -translate-y-1/2 scale-[1.15] border-0 opacity-0 transition-opacity duration-[1500ms]" :class="on && 'opacity-100'"></iframe>
    @endif
    </div>
    <button type="button" x-show="on" x-cloak @click="toggle()"
            class="absolute right-[15px] top-[110px] z-10 grid size-10 place-items-center rounded-full bg-black/35 text-white transition hover:bg-black/55 focus-visible:outline-2 focus-visible:outline-white lg:right-[30px] lg:top-[120px]"
            :aria-label="paused ? 'Play background video' : 'Pause background video'">
        <svg x-show="! paused" viewBox="0 0 24 24" class="size-4 fill-current" aria-hidden="true"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>
        <svg x-show="paused" x-cloak viewBox="0 0 24 24" class="size-4 fill-current" aria-hidden="true"><path d="M8 5.5v13l11-6.5z"/></svg>
    </button>
</div>
@endif
