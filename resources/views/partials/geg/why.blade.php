{{-- "Why choose us" block (goeurogolf.com home, country pages and course hubs): photo with the "789 people are enjoying
     this trip!" caption, eyebrow, two-line title (second line gold italic), text, six points, button.
     Vars: $image (media path) or $stem, $eyebrow, $title, $accent, $text, $points, $button [label, url] --}}
@php
    $photo = \App\Models\Media::forPath($image ?? null) ?? \App\Models\Media::byStem($stem ?? 'geg-why');
    $button = $button ?? ['Browse all golf courses', route('golf-courses.index')];
@endphp
<section class="home-sec bg-white py-16" aria-labelledby="why-title">
    <div class="container-x grid items-center gap-10 lg:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_660px] lg:gap-16 xl:gap-x-[60px]">
        <div class="relative aspect-[4/4] {{ ! empty($hidePhotoOnPhone) ? 'hidden md:block' : '' }} overflow-hidden bg-brand-mist sm:aspect-[5/4] lg:aspect-square xl:aspect-auto xl:h-[619px]">
            @if($photo)<x-picture :path="$photo->path" alt="" sizes="(min-width: 1024px) 40vw, 92vw" class="absolute inset-0 h-full w-full object-cover"/>@endif
            <p class="absolute bottom-6 left-6 inline-flex items-center gap-3 text-[0.68rem] uppercase tracking-[0.2em] text-white [text-shadow:0_1px_6px_rgb(0_0_0/.6)]"><span class="h-px w-8 bg-white/80"></span>789 people are enjoying this trip!</p>
        </div>
        <div class="mobile-center xl:pr-[11px]">
            <p class="geg-eyebrow">{{ $eyebrow ?? 'Why choose us' }}</p>
            <h2 id="why-title" class="geg-h2 geg-h2-42 mt-3 lg:!text-[42px]">{{ $title }}@if(! empty($accent))<br><em class="geg-accent">{{ $accent }}</em>@endif</h2>
            @if(! empty($text))<p class="geg-desc mt-5 text-[0.95rem] leading-relaxed text-ink-soft">{{ $text }}</p>@endif
            @if(! empty($points))
                <ul class="geg-why-list mt-6 grid gap-x-8 text-left text-[0.9rem] text-ink sm:grid-cols-2">
                    @foreach($points as $pt)<li class="flex items-center gap-3 border-b border-gray-200 py-3"><span class="text-brand-gold-dark" aria-hidden="true">+</span>{{ $pt }}</li>@endforeach
                </ul>
            @endif
            @if($button)<a href="{{ $button[1] }}" class="btn btn-primary mt-8">{{ $button[0] }}</a>@endif
        </div>
    </div>
</section>
