{{-- "The Go Euro Golf Experience" (goeurogolf.com, on most pages): navy band, four cards, Get Instant Quote. --}}
@php
    $cards = [
        ['crown', 'Exclusive Access', 'Private tee times at the world’s most sought-after courses, including members-only clubs.'],
        ['plane', 'Seamless Travel', 'First-class flights, luxury transfers, and five-star accommodations arranged to perfection.'],
        ['users', 'Expert Guides', 'PGA professionals and local experts ensure an unforgettable golfing experience.'],
        ['pin', 'Bespoke Itineraries', 'Every tour is tailored to your preferences, skill level, and desired pace of play.'],
    ];
@endphp
<section class="home-sec bg-brand-navy py-16 text-white" aria-labelledby="experience-title">
    <div class="container-x">
        @include('partials.geg.heading', ['eyebrow' => 'Why choose us', 'title' => 'The Go Euro Golf', 'accent' => 'Experience', 'dark' => true, 'id' => 'experience-title', 'dw' => 834,
            'text' => 'We craft extraordinary golf experiences that go beyond the ordinary, with attention to every detail that matters.'])
        <ul class="geg-peek mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-carousel="md" data-carousel-light>
            @foreach($cards as [$icon, $t, $d])
                <li class="border border-white/10 bg-white/[0.04] px-6 py-8 text-center">
                    <span class="mx-auto grid size-12 place-items-center rounded-full bg-white/10 text-brand-gold"><x-icon :name="$icon" class="size-6"/></span>
                    <h3 class="mt-4 text-xl font-medium text-white">{{ $t }}</h3>
                    <p class="geg-desc geg-desc-17 geg-desc-card mt-3 text-sm leading-relaxed text-white/80">{{ $d }}</p>
                </li>
            @endforeach
        </ul>
        <div class="mt-10 text-center"><button type="button" class="btn btn-primary btn-on-dark" @click="$store.modal.show()">Get Instant Quote</button></div>
    </div>
</section>
