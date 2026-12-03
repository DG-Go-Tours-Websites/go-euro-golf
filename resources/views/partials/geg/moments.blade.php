{{-- "The GoEuroGolf Collection / Moments Worth Travelling For" (goeurogolf.com home): navy band, photo mosaic of the
     six countries; each tile links to its country page and opens on hover/focus with its caption, points and quote button. --}}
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
        @include('partials.geg.heading', ['eyebrow' => 'The GoEuroGolf Collection', 'title' => 'Moments Worth', 'accent' => 'Travelling For', 'dark' => true, 'id' => 'moments-title',
            'text' => 'From dramatic coastal links to secluded fairways, discover the landscapes, courses and experiences that define European golf.'])
        <ul class="mt-10 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            @foreach($tiles as $k => [$slug, $country, $caption, $eyebrow, $title, $points])
                @php $m = \App\Models\Media::byStem('geg-moment-'.$slug); @endphp
                <li class="{{ $k === 0 ? 'lg:col-span-3 lg:row-span-2' : ($k < 3 ? 'lg:col-span-3' : 'lg:col-span-2') }}">
                    <a href="{{ route('destinations.show', $slug) }}" class="group relative block h-64 overflow-hidden {{ $k === 0 ? 'lg:h-full lg:min-h-[32rem]' : '' }}">
                        @if($m)<x-picture :path="$m->path" alt="" sizes="(min-width: 1024px) 40vw, (min-width: 640px) 50vw, 92vw" class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105"/>@endif
                        <span class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/15 to-transparent transition group-hover:from-brand-navy-dark/90 group-hover:via-brand-navy-dark/60 group-focus-visible:from-brand-navy-dark/90"></span>
                        <span class="absolute inset-x-5 bottom-5">
                            <span class="inline-flex items-center gap-3 text-[0.66rem] uppercase tracking-[0.2em] text-brand-gold">{{ $country }}<span class="h-px w-8 bg-brand-gold"></span></span>
                            <span class="mt-1 block font-display text-xl text-white">{{ $caption }}</span>
                            <span class="mt-2 hidden text-[0.72rem] text-white/85 group-hover:block group-focus-visible:block">{{ $eyebrow }} &middot; {{ $title }} &middot; {{ implode(' · ', $points) }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>
