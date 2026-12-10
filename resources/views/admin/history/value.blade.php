{{-- One side of a diff. $dField, $dValue; $dRaw shows the HTML source (used when only the formatting differs). --}}
@php
    $dImages = in_array($dField, ['image', 'map_image', 'og_image', 'card_image'], true) && is_string($dValue) && $dValue !== '';
    $dMedia = $dImages ? \App\Models\Media::forPath($dValue) : null;
    $dText = match (true) {
        $dValue === null || $dValue === '' || $dValue === [] => '(empty)',
        is_bool($dValue) => $dValue ? 'Yes' : 'No',
        is_array($dValue) && array_is_list($dValue) && collect($dValue)->every(fn ($v) => is_scalar($v)) => implode("\n", $dValue),
        is_array($dValue) => json_encode($dValue, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $dRaw => (string) $dValue,
        default => trim(html_entity_decode(strip_tags(preg_replace('~</(p|li|h\d|div)>|<br\s*/?>~i', "$0\n", (string) $dValue)))),
    };
@endphp
@if($dImages)
    @if($dMedia)<img src="{{ $dMedia->url(480) }}" alt="{{ $dMedia->alt }}" class="mb-1 max-h-32 rounded">@else<p class="mb-1 font-bold text-brand-red-dark">This photo no longer exists in Media.</p>@endif
@endif
<div class="max-h-64 overflow-auto whitespace-pre-wrap break-words">{{ $dText }}</div>
