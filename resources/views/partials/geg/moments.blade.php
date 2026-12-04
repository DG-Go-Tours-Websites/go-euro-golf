{{-- "The GoEuroGolf Collection / Moments Worth Travelling For" (goeurogolf.com home): navy band, photo mosaic of the
     six countries (first tile 620px tall, the rest 300px, 20px gaps). At rest each tile shows the country and a title;
     on hover (or keyboard focus / tap) that label fades away and a dark frosted panel rises over the photo with the
     eyebrow, heading, three points and "Get Instant Quote" (opens the quote modal). Styles: .geg-moment* in app.css,
     copied from the source's own CSS (2026-12-04). --}}
@php
    $tiles = [
        ['ireland', 'Ireland', 'Wild Atlantic Links', 'The perfect tee time', 'Where Every Round Begins', ['Championship Courses', 'Scenic Fairways', 'Bespoke Experiences']],
        ['scotland', 'Scotland', 'Highland Golf & Heritage', 'Iconic courses', 'Golf With A Sense of Place', ['Iconic Links', 'Coastal Views', 'Historic Courses']],
        ['england', 'England', 'Timeless Championship Courses', 'Coastal escapes', 'Fairways Beyond the Horizon', ['Iconic Links', 'Coastal Views', 'Historic Courses']],
        ['wales', 'Wales', 'Coastal Fairways & Castles', 'Beyond the course', 'More Than A Round', ['Luxury Stays', 'Curated Experiences', 'Seamless Travel']],
        ['portugal', 'Portugal', 'Algarve Golf Escapes', 'European heritage', 'Where Golf Meets History', ['Historic Estates', 'European Heritage', 'Timeless Landscapes']],
        ['spain', 'Spain', 'Mediterranean Golf Retreats', 'Your journey', 'Europe Awaits', ['Tailored Trips', 'Exclusive Courses', 'Private Tours']],
    ];
@endphp
<section class="home-sec bg-brand-navy-dark py-16 text-white" aria-labelledby="moments-title">
    <div class="container-x">
        @include('partials.geg.heading', ['size' => 54, 'eyebrow' => 'The GoEuroGolf Collection', 'title' => 'Moments Worth', 'accent' => 'Travelling For', 'dark' => true, 'id' => 'moments-title', 'dw' => 798,
            'text' => 'From dramatic coastal links to secluded fairways, discover the landscapes, courses and experiences that define European golf.'])
        <ul class="geg-peek mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-6" data-carousel="md" data-carousel-light>
            @foreach($tiles as $k => [$slug, $country, $caption, $eyebrow, $title, $points])
                @php $m = \App\Models\Media::byStem('geg-moment-'.$slug); @endphp
                <li class="{{ $k === 0 ? 'lg:col-span-3 lg:row-span-2' : ($k < 3 ? 'lg:col-span-3' : 'lg:col-span-2') }}">
                    {{-- tabindex: a tap or Tab opens the panel (:focus-within), then Tab reaches the button --}}
                    <div class="geg-moment {{ $k === 0 ? 'lg:h-full lg:min-h-[620px]' : '' }}" tabindex="0" aria-label="{{ $country }}: {{ $caption }}">
                        @if($m)<x-picture :path="$m->path" alt="" sizes="(min-width: 1024px) 40vw, (min-width: 640px) 50vw, 92vw" class="absolute inset-0 h-full w-full object-cover"/>@endif
                        <div class="geg-moment-label">
                            <p class="geg-moment-eyebrow">{{ $country }}</p>
                            <p class="mt-2.5 font-display text-[22px] font-semibold leading-[1.1] tracking-[1px] text-white">{{ $caption }}</p>
                        </div>
                        <div class="geg-moment-details">
                            <div class="p-2.5">
                                <p class="geg-moment-eyebrow">{{ $eyebrow }}</p>
                                <h3 class="mt-5 font-display text-[26px] font-semibold leading-[1.1] tracking-[1px] text-white">{{ $title }}</h3>
                                <ul class="mt-5 flex flex-wrap gap-x-4 gap-y-1 text-xs uppercase leading-[18px] text-[#d4ccb7]">
                                    @foreach($points as $pt)<li>{{ $pt }}</li>@endforeach
                                </ul>
                            </div>
                            <div class="p-2.5">
                                <button type="button" class="inline-flex items-center gap-1.5 text-[15px] font-medium leading-none text-white hover:text-brand-gold" data-title="Get instant quote: {{ $country }}" data-prefill="I'm interested in a golf trip to {{ $country }}."
                                        @click="$store.modal.show({form:'header_modal', ...$el.dataset})">Get Instant Quote
                                    <svg class="size-[15px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.5 14.5 15 9m-4.5 0H15v4.5"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
