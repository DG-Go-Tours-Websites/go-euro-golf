{{-- "The Ultimate Golf Tour Savings Guide" (goeurogolf.com): text + five points + Get Quote Now, photo card on the right. --}}
@php
    $photo = \App\Models\Media::byStem('geg-guide');
    $points = [
        ['dollar', 'Save Big On Golf Packages', 'Get the best deals on premium courses and tours.'],
        ['flag', 'Find hidden tee time deals', 'Access exclusive rates and limited-time offers.'],
        ['calendar', 'Learn the best seasons to book', 'Play at the perfect time for ideal conditions and value.'],
        ['home', 'Access exclusive member discounts', 'Unlock special rates at top hotels and resorts.'],
        ['star', 'Discover the World’s Most Celebrated Golf Courses', 'Discover the World’s Most Celebrated Golf Courses'],
    ];
@endphp
<section class="home-sec bg-brand-mist py-16" aria-labelledby="savings-title">
    <div class="container-x [--cx:1280px] grid items-center gap-10 lg:grid-cols-[1.3fr_1fr] xl:grid-cols-[743px_1fr] lg:gap-16 xl:gap-x-10">
        <div class="mobile-center">
            <h2 id="savings-title" class="geg-h2 geg-h2-54 geg-h2-deep">The Ultimate Golf Tour<br><em class="geg-accent">Savings Guide</em></h2>
            <p class="geg-desc geg-desc-ink mt-5 text-[0.95rem] leading-relaxed">Unlock insider strategies to maximise value on your next golf holiday. This exclusive guide reveals how to save on tee times, accommodation, and complete golf tour packages — without sacrificing luxury.</p>
            {{-- Rows as on the source (measured 2026-12-07): title DM Sans 16px / 600 uppercase, text Jost 15px / 22.5px, both navy #181E2E; 38px icon circle, text 30px right of it, rows about 71px apart --}}
            <ul class="mt-[21px] space-y-[28px] text-left">
                @foreach($points as [$icon, $t, $d])
                    <li class="flex items-start !justify-start gap-[30px]">
                        <span class="grid size-[38px] shrink-0 place-items-center rounded-full border border-brand-gold text-brand-gold-dark"><x-icon :name="$icon" class="size-[18px]"/></span>
                        <span><span class="block font-eyebrow text-[16px] font-semibold uppercase leading-[19px] tracking-[0.05em] text-[#181E2E]">{{ $t }}</span><span class="mt-0.5 block text-[15px] font-normal leading-[22.5px] text-[#181E2E]">{{ $d }}</span></span>
                    </li>
                @endforeach
            </ul>
            <button type="button" class="btn btn-primary mt-8" @click="$store.modal.show()">Get Quote Now <x-icon name="arrow-right" class="size-4"/></button>
        </div>
        <div class="relative mx-auto aspect-[16/10] w-full lg:aspect-[3/4] max-w-sm xl:mx-0 xl:aspect-auto xl:h-[673px] xl:max-w-[497px] overflow-hidden bg-brand-navy">
            @if($photo)<x-picture :path="$photo->path" alt="" sizes="(min-width: 1024px) 24rem, 80vw" class="absolute inset-0 h-full w-full object-cover"/>@endif
            <div class="absolute right-5 top-5 text-right text-white [text-shadow:0_1px_6px_rgb(0_0_0/.5)]">
                <p class="text-[0.65rem] font-semibold uppercase tracking-[0.2em] lg:text-sm">Insider guide</p>
                <p class="mt-2 font-display text-3xl italic text-brand-gold">05</p>
                <p class="text-[0.7rem] font-semibold uppercase tracking-[0.16em] lg:text-sm">Savings<br>strategies</p>
            </div>
            <div class="absolute bottom-5 left-5 text-white [text-shadow:0_1px_6px_rgb(0_0_0/.6)]">
                <p class="font-display text-xl">Ireland<br><em class="text-brand-gold">Links gold</em></p>
                <p class="mt-1 text-[0.65rem] uppercase tracking-[0.2em]">Atlantic coast</p>
            </div>
        </div>
    </div>
</section>
