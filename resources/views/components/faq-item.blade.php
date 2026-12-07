@props(['question', 'open' => false, 'icon' => 'golf-hole'])
{{-- Native <details>: works without JavaScript and is fully crawlable. White card with a round icon (one of the five FAQ icons of
     goeurogolf.com, see components/source-icon), measured 2026-12-07: 15px / 25px padding (20px on phones), 46px ring in tan #D8C79E,
     24px icon, question Italiana 23px / 600 #333 (16px on phones), 20px between ring and text. --}}
<details class="group bg-white shadow-sm" @if($open) open @endif>
    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 font-display text-[16px] font-semibold leading-tight text-[#333] sm:px-[25px] sm:text-[23px]">
        <span class="flex items-center gap-5"><span class="grid size-[46px] shrink-0 place-items-center rounded-full border border-[#D8C79E] text-[#D8C79E]" aria-hidden="true"><x-source-icon :name="$icon" class="size-6"/></span>{{ $question }}</span>
        <x-icon name="chevron-down" class="mr-[11px] size-4 shrink-0 rotate-180 text-[#444] transition-transform group-open:rotate-0"/>
    </summary>
    <div class="prose-ggt max-w-none px-5 pb-5 text-ink-soft sm:px-[25px]">{{ $slot }}</div>
</details>
