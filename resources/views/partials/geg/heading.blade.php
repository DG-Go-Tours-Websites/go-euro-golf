{{-- Section heading as on goeurogolf.com: small uppercase eyebrow with a gold rule, large Italiana title whose last
     words ($accent) are gold italic, optional intro. Vars: $eyebrow, $title, $accent, $text, $center (default true),
     $dark (white text), $tag (default h2), $id, $size (54 | 45 | 42), $textSize (17 | 19 | 20), $deep (near-black #0E1B14 title, as the source's steps / savings),
     $hw / $dw: max width in px of the title / the intro, measured per section on goeurogolf.com at 1897px (2026-12-04);
     the title is otherwise as wide as the container, the intro 800px.
     Home page sizes (.geg-home in app.css) are the source's: title 60px / 600, intro 18px / 300. --}}
@php
    $center = $center ?? true;
    $dark = $dark ?? false;
    $tag = $tag ?? 'h2';
    $hw = $hw ?? null;
    $dw = $dw ?? 800;
@endphp
<div class="{{ $center ? 'text-center' : 'mobile-center' }}">
    @if(! empty($eyebrow))<p class="geg-eyebrow {{ $dark ? 'on-dark' : '' }} {{ $center ? 'justify-center' : '' }}">{{ $eyebrow }}</p>@endif
    <{{ $tag }} @if(! empty($id)) id="{{ $id }}" @endif class="geg-h2 {{ ! empty($size) ? 'geg-h2-'.$size : '' }} {{ ! empty($deep) ? 'geg-h2-deep' : '' }} mt-3 {{ $center ? 'mx-auto' : '' }} {{ $dark ? '!text-white' : '' }}" @if($hw) style="max-width: {{ (int) $hw }}px" @endif>{{ $title }}@if(! empty($accent)) <em class="geg-accent {{ $dark ? 'on-dark' : '' }}">{{ $accent }}</em>@endif</{{ $tag }}>
    @if(! empty($text))<p class="geg-desc {{ ! empty($textSize) ? 'geg-desc-'.$textSize : '' }} {{ $dark ? 'on-dark' : '' }} mt-4 text-[0.95rem] leading-relaxed {{ $dark ? 'text-white/85' : 'text-ink-soft' }} {{ $center ? 'mx-auto' : '' }}" style="max-width: {{ (int) $dw }}px">{{ $text }}</p>@endif
</div>
