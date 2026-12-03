{{-- Section heading as on goeurogolf.com: small uppercase eyebrow with a gold rule, large Italiana title whose last
     words ($accent) are gold italic, optional intro. Vars: $eyebrow, $title, $accent, $text, $center (default true),
     $dark (white text), $tag (default h2), $id --}}
@php
    $center = $center ?? true;
    $dark = $dark ?? false;
    $tag = $tag ?? 'h2';
@endphp
<div class="{{ $center ? 'mx-auto max-w-4xl text-center' : 'mobile-center max-w-3xl' }}">
    @if(! empty($eyebrow))<p class="geg-eyebrow {{ $dark ? 'on-dark' : '' }} {{ $center ? 'justify-center' : '' }}">{{ $eyebrow }}</p>@endif
    <{{ $tag }} @if(! empty($id)) id="{{ $id }}" @endif class="geg-h2 mt-3 {{ $dark ? '!text-white' : '' }}">{{ $title }}@if(! empty($accent)) <em class="geg-accent {{ $dark ? 'on-dark' : '' }}">{{ $accent }}</em>@endif</{{ $tag }}>
    @if(! empty($text))<p class="mt-4 text-[0.95rem] leading-relaxed {{ $dark ? 'text-white/85' : 'text-ink-soft' }} {{ $center ? 'mx-auto max-w-2xl' : '' }}">{{ $text }}</p>@endif
</div>
