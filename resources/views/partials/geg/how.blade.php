{{-- "How it works / Get a quote for your golf tour in 3 easy steps" (goeurogolf.com). --}}
@php
    $steps = [
        ['01', 'Choose Your Golf Courses', 'Select the courses you’d love to play across Europe, from iconic links to exclusive private clubs.'],
        ['02', 'Tell Us About Your Group', 'Share your travel dates, group size, preferences and the experience you have in mind.'],
        ['03', 'Get Your Quick Quote', 'We’ll tailor your golf experience and send you a personalised quote with the details.'],
    ];
@endphp
<section class="home-sec bg-brand-sky-light py-16" aria-labelledby="how-title">
    <div class="container-x">
        @include('partials.geg.heading', ['size' => 54, 'deep' => true, 'eyebrow' => 'How it works', 'title' => 'Get a quote for your golf tour in', 'accent' => '3 easy steps', 'id' => 'how-title'])
        <ol class="geg-peek mt-12 grid gap-10 md:grid-cols-3" data-carousel="md">
            @foreach($steps as [$n, $t, $d])
                <li class="mobile-center-md lg:px-5">
                    <p class="flex items-center gap-3 font-display text-5xl italic text-ink" aria-hidden="true">{{ $n }}<span class="h-px w-10 bg-brand-gold"></span></p>
                    <h3 class="mt-3 font-display text-[22px] font-semibold leading-[1.1] text-brand-navy-dark">{{ $t }}</h3>
                    <p class="geg-desc geg-desc-soft mt-2 text-sm leading-relaxed">{{ $d }}</p>
                </li>
            @endforeach
        </ol>
        <div class="mt-10 text-center"><button type="button" class="btn btn-primary" @click="$store.modal.show()">Start Planning</button></div>
    </div>
</section>
