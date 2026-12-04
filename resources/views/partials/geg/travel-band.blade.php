{{-- "Why Travel With Us?" band with counters (goeurogolf.com home and course hubs; the numbers are the ones the source shows). --}}
@php $bg = \App\Models\Media::byStem('geg-travel-band'); @endphp
<section class="home-sec relative isolate overflow-hidden py-16 text-white" aria-labelledby="travel-title">
    @if($bg)<x-picture :path="$bg->path" alt="" sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    <div class="absolute inset-0 -z-10 bg-brand-navy-dark/70" aria-hidden="true"></div>
    <div class="container-x">
        @include('partials.geg.heading', ['size' => 54, 'eyebrow' => 'How it works', 'title' => 'Why Travel With Us?', 'dark' => true, 'id' => 'travel-title', 'dw' => 959,
            'text' => 'Travel with confidence knowing that Go Euro Golf offers exclusive access to premier golf courses, personalized itineraries, and exceptional customer service. Experience the convenience and luxury of guided tours tailored to your preferences and budget.'])
        <dl class="mx-auto mt-10 grid max-w-3xl grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach([[214, 'Irish Locations'], [149, 'Private Tours'], [12, 'Personal Advisors'], [24, 'Hour Support']] as [$n, $label])
                <div class="flex flex-col-reverse items-center border border-white/15 bg-white/5 px-3 py-6 text-center backdrop-blur-sm">
                    <dt class="mt-1 text-[0.68rem] uppercase tracking-[0.14em] text-white/85">{{ $label }}</dt>
                    <dd class="font-sans text-4xl font-medium" data-count-to="{{ $n }}">{{ $n }}</dd>
                </div>
            @endforeach
        </dl>
        <div class="mt-10 border-t border-white/20 pt-8 text-center"><button type="button" class="btn btn-primary btn-on-dark" @click="$store.modal.show()">Get Quote Now <x-icon name="arrow-right" class="size-4"/></button></div>
    </div>
</section>
