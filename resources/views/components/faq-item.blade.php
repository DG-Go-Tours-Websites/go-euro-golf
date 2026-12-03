@props(['question', 'open' => false])
{{-- Native <details>: works without JavaScript and is fully crawlable. White card with a gold icon ring, as on goeurogolf.com. --}}
<details class="group border border-gray-200 bg-white shadow-sm" @if($open) open @endif>
    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 font-display text-lg text-ink">
        <span class="flex items-center gap-4"><span class="grid size-9 shrink-0 place-items-center rounded-full border border-brand-gold/60 text-brand-gold-dark" aria-hidden="true"><x-icon name="flag" class="size-4"/></span>{{ $question }}</span>
        <x-icon name="chevron-down" class="size-5 shrink-0 transition-transform group-open:rotate-180"/>
    </summary>
    <div class="prose-ggt max-w-none px-5 pb-5 text-ink-soft">{{ $slot }}</div>
</details>
