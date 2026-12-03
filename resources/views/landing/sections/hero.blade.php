@php [$t, $a] = \App\Support\Text::accent($s['title'] ?? ''); @endphp
@include('partials.geg.hero', ['image' => $s['image'] ?? null, 'stem' => $s['stem'] ?? null, 'eyebrow' => $s['eyebrow'] ?? null, 'title' => $t, 'accent' => $a,
    'text' => $s['text'] ?? null, 'ticker' => $s['ticker'] ?? [], 'survey' => $s['survey'] ?? true, 'tag' => $first ? 'h1' : 'h2'])
