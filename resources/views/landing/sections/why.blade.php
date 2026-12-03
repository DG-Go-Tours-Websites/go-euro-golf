@php [$t, $a] = \App\Support\Text::accent($s['title'] ?? 'Why choose us', 2); @endphp
@include('partials.geg.why', ['image' => $s['image'] ?? null, 'stem' => $s['stem'] ?? 'geg-why', 'eyebrow' => $s['eyebrow'] ?? 'Why choose us', 'title' => $t, 'accent' => $a,
    'text' => $s['text'] ?? null, 'points' => $s['points'] ?? [], 'button' => $s['button'] ?? null])
