{{-- "Contact Us Today" (goeurogolf.com, bottom of most pages): three paragraphs, Request A Quote, phone. --}}
@php $tel = preg_replace('/[^+\d]/', '', $site['phone'] ?? ''); @endphp
<section class="home-sec bg-brand-sky-light py-16" aria-labelledby="contact-today-title">
    <div class="container-x max-w-4xl text-center">
        <h2 id="contact-today-title" class="geg-h2">Contact Us <em class="geg-accent">Today</em></h2>
        <div class="mt-6 space-y-4 text-[0.95rem] leading-relaxed text-ink-soft">
            <p>Ready to start planning your dream golf vacation? Contact us now to turn your golfing dreams into reality. Whether you’re looking to book tee times at prestigious courses, arrange luxury accommodations, or customize your itinerary to fit your preferences, our team at Go Euro Golf is here to assist you every step of the way.</p>
            <p>With our expertise and dedication to exceptional service, we’ll ensure that your golfing adventure exceeds your expectations. Don’t wait any longer to experience the thrill of teeing off on world-class courses and exploring the stunning landscapes of golfing destinations.</p>
            <p>Get in touch with us today to begin crafting your unforgettable golf vacation. Your next great golfing adventure awaits – contact us now and let’s make it happen together.</p>
        </div>
        <button type="button" class="btn btn-primary mt-8" @click="$store.modal.show()">Request A Quote</button>
        @if($tel)
            <p class="mt-6 text-lg">Consult with our Travel Specialists at</p>
            <p class="mt-1"><a href="tel:{{ $tel }}" class="font-display text-3xl text-brand-blue hover:underline">{{ $site['phone_display'] ?: $site['phone'] }}</a></p>
        @endif
    </div>
</section>
