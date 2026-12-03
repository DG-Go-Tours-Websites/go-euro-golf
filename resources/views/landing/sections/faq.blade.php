@include('partials.geg.faq', ['faqs' => collect($s['items'] ?? [])->map(fn ($f) => (object) ['question' => $f[0], 'answer' => $f[1]]), 'title' => $s['title'] ?? null, 'intro' => $s['text'] ?? null])
