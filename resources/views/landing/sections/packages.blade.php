@php
    [$t, $a] = \App\Support\Text::accent($s['title'] ?? 'Explore Our | Golf Trips');
    $list = collect($s['packages'] ?? [])->map(fn ($slug) => $packagesBySlug[$slug] ?? null)->filter();
@endphp
@if($list->isNotEmpty())
<section class="home-sec bg-brand-sky-light py-16" aria-labelledby="pk-{{ $n }}">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => $s['eyebrow'] ?? 'Golf beyond the ordinary.', 'title' => $t, 'accent' => $a, 'text' => $s['text'] ?? null, 'id' => 'pk-'.$n])
        <div class="mt-10 grid gap-2.5 md:grid-cols-2 md:gap-6 lg:grid-cols-3">@foreach($list as $p)<x-geg-package-card :package="$p"/>@endforeach</div>
    </div>
</section>
@endif
