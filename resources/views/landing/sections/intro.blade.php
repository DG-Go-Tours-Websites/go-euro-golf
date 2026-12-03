@php [$t, $a] = \App\Support\Text::accent($s['title'] ?? '', 1); @endphp
<section class="home-sec bg-white py-16" aria-labelledby="intro-{{ $n }}">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => $s['eyebrow'] ?? null, 'title' => $t, 'accent' => $a, 'id' => 'intro-'.$n, 'center' => $s['center'] ?? true])
        @if(! empty($s['text']))<div class="geg-prose mx-auto mt-6 max-w-3xl {{ ($s['center'] ?? true) ? 'text-center' : '' }}">{!! \App\Support\Html::clean($s['text']) !!}</div>@endif
    </div>
</section>
