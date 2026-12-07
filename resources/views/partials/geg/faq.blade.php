{{-- "Private Golf Travel / Frequently Asked Questions" (goeurogolf.com home): white question cards on cream.
     Vars: $faqs (collection of Faq), $title (default "Frequently Asked Questions"), $schema (bool: emit FAQPage JSON-LD) --}}
@if(($faqs ?? collect())->isNotEmpty())
<section class="home-sec bg-brand-mist py-16" aria-labelledby="faq-title">
    <div class="container-x [--cx:889px]">
        @include('partials.geg.heading', ['size' => 54, 'textSize' => 17, 'hw' => 611, 'dw' => 611, 'eyebrow' => 'Private golf travel', 'title' => $title ?? 'Frequently Asked', 'accent' => isset($title) ? null : 'Questions', 'id' => 'faq-title',
            'text' => $intro ?? 'Everything you need to know about our tailored golf tour quote comparison service.'])
        <div class="mt-10 space-y-3">
            @foreach($faqs as $f)<x-faq-item :question="$f->question" :icon="['golf-hole', 'coins', 'quote', 'user', 'flash'][$loop->index % 5]">{!! str_contains($f->answer, "<") ? \App\Support\Html::clean($f->answer) : e($f->answer) !!}</x-faq-item>@endforeach
        </div>
        <p class="mt-8 flex items-center justify-center gap-3 text-[0.68rem] uppercase tracking-[0.16em] text-ink-soft"><span class="h-px w-8 bg-brand-gold"></span>Premium golf travel / expert advice / better rates</p>
    </div>
</section>
@endif
