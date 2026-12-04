{{-- "Contact Us Today" (goeurogolf.com, bottom of most pages): three paragraphs, Request A Quote, phone (42px / 49px, phones 30px / 40px, as on the source).
     $short = true: only the first paragraph (the About page, owner's request 2026-12-04).
     $variant = 'photo' (Why Book With Us, as on the source, measured 2026-12-04): rounded photo (geg-why-contact) on the left,
     the heading (Italiana 45px), the paragraphs, a "Contact us" button (opens the quote modal) and the R&A "Fore Everyone"
     logo on the right, 1140px row, 90px top / bottom; phones: photo (200px) first, text centred, no button. --}}
@php
    $tel = preg_replace('/[^+\d]/', '', $site['phone'] ?? '');
    $paras = [
        'Ready to start planning your dream golf vacation? Contact us now to turn your golfing dreams into reality. Whether you’re looking to book tee times at prestigious courses, arrange luxury accommodations, or customize your itinerary to fit your preferences, our team at Go Euro Golf is here to assist you every step of the way.',
        'With our expertise and dedication to exceptional service, we’ll ensure that your golfing adventure exceeds your expectations. Don’t wait any longer to experience the thrill of teeing off on world-class courses and exploring the stunning landscapes of golfing destinations.',
        'Get in touch with us today to begin crafting your unforgettable golf vacation. Your next great golfing adventure awaits – contact us now and let’s make it happen together.',
    ];
    if ($short ?? false) {
        $paras = array_slice($paras, 0, 1);
    }
@endphp
@if(($variant ?? null) === 'photo')
    @php $photo = \App\Models\Media::byStem('geg-why-contact'); @endphp
    <section class="bg-white px-[15px] py-[30px] sm:px-[60px] lg:py-[90px]" aria-labelledby="contact-today-title">
        <div class="mx-auto flex max-w-[1140px] flex-col gap-[30px] lg:flex-row">
            <div class="relative h-[200px] overflow-hidden rounded-xl bg-brand-mist lg:h-auto lg:w-[555px] lg:shrink-0">
                @if($photo)<x-picture :path="$photo->path" :alt="$photo->alt" sizes="(min-width: 1024px) 555px, 92vw" class="absolute inset-0 h-full w-full object-cover"/>@endif
            </div>
            <div class="p-2.5 text-center lg:w-[555px] lg:shrink-0 lg:text-left">
                <h2 id="contact-today-title" class="font-display text-[30px] font-semibold leading-[36px] text-[#181e2e] lg:text-[45px] lg:leading-[50px]">Contact Us <em class="geg-accent">Today</em></h2>
                <div class="mt-5">
                    @foreach($paras as $p)<p class="mb-4 font-sans text-lg font-light leading-[27px] text-[#181e2e]">{{ $p }}</p>@endforeach
                </div>
                <button type="button" class="btn-mono mt-5 !hidden lg:!inline-flex" @click="$store.modal.show()">Contact us</button>
                <img src="/images/site/ra-fore-everyone.png" alt="The R&amp;A Fore Everyone" width="300" height="100" loading="lazy" class="mx-auto mt-5 h-[100px] w-[300px] lg:mx-0">
            </div>
        </div>
    </section>
@else
<section class="home-sec bg-brand-sky-light py-16" aria-labelledby="contact-today-title">
    <div class="container-x [--cx:1096px] text-center">
        <h2 id="contact-today-title" class="geg-h2">Contact Us <em class="geg-accent">Today</em></h2>
        <div class="geg-desc geg-desc-20 mt-6 space-y-4 text-[0.95rem] leading-relaxed text-ink-soft">
            @foreach($paras as $p)<p>{{ $p }}</p>@endforeach
        </div>
        <button type="button" class="btn btn-primary mt-8" @click="$store.modal.show()">Request A Quote</button>
        @if($tel)
            <p class="mt-6 text-lg">Consult with our Travel Specialists at</p>
            <p class="mt-1"><a href="tel:{{ $tel }}" class="font-display text-[30px] leading-[40px] text-brand-blue hover:underline md:text-[42px] md:leading-[49px]">{{ $site['phone_display'] ?: $site['phone'] }}</a></p>
        @endif
    </div>
</section>
@endif
