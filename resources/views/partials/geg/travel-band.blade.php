{{-- "Why Travel With Us?" band with counters (goeurogolf.com home and course hubs; the numbers are the ones the source shows). --}}
@php $bg = \App\Models\Media::byStem('geg-travel-band'); @endphp
<section class="home-sec relative isolate overflow-hidden py-16 text-white" aria-labelledby="travel-title">
    @if($bg)<x-picture :path="$bg->path" alt="" sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    <div class="absolute inset-0 -z-10 bg-brand-navy-dark/70" aria-hidden="true"></div>
    <div class="container-x">
        @include('partials.geg.heading', ['size' => 54, 'eyebrow' => 'How it works', 'title' => 'Why Travel With Us?', 'dark' => true, 'id' => 'travel-title', 'dw' => 959,
            'text' => 'Travel with confidence knowing that Go Euro Golf offers exclusive access to premier golf courses, personalized itineraries, and exceptional customer service. Experience the convenience and luxury of guided tours tailored to your preferences and budget.'])
        {{-- Counters as on the source (measured 2026-12-07): four 220x160 cards 20px apart in a 940px row, number Jost 48px / 600, label Jost 12px / 300 uppercase; phones 2 columns, number 32px --}}
        <dl class="mx-auto mt-10 grid max-w-[940px] grid-cols-2 gap-5 sm:grid-cols-4">
            @foreach([[214, 'Europe Locations'], [149, 'Private Tours'], [12, 'Personal Advisors'], [24, 'Hour Support']] as [$n, $statLabel])
                <div class="flex min-h-[150px] flex-col-reverse items-center justify-center rounded-lg border border-white/15 bg-white/5 px-3 py-6 text-center backdrop-blur-sm sm:min-h-[160px]">
                    <dt class="text-[12px] font-light uppercase leading-[18px] tracking-[1px] text-white sm:leading-[30px]">{{ $statLabel }}</dt>
                    <dd class="font-sans text-[32px] font-semibold leading-8 sm:text-[48px] sm:leading-[48px]" data-count-to="{{ $n }}">{{ $n }}</dd>
                </div>
            @endforeach
        </dl>
        <div class="mt-10 border-t border-white/20 pt-8 text-center"><button type="button" class="btn btn-primary btn-on-dark" @click="$store.modal.show()">Get Quote Now <x-icon name="arrow-right" class="size-4"/></button></div>
    </div>
</section>
