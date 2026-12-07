{{-- FAQs: the general questions (the ones on the goeurogolf.com home page). Questions: Admin > FAQs ("Shows on" = General). --}}
@extends('layouts.inner', ['heroTitle' => 'Frequently Asked', 'heroAccent' => 'Questions', 'heroEyebrow' => 'Private golf travel',
    'heroText' => 'Everything you need to know about our tailored golf tour quote comparison service.'])

@section('main')
    @if($faqs->isEmpty())
        <p class="text-center text-ink-soft">Our FAQs are on their way. In the meantime, ask us anything and we will reply personally.</p>
    @else
        <h2 class="sr-only">Questions and answers</h2>
        <div class="space-y-3">
            @foreach($faqs as $faq)
                <x-faq-item :question="$faq->question" :icon="['golf-hole', 'coins', 'quote', 'user', 'flash'][$loop->index % 5]" :open="$loop->first">{!! \App\Support\Html::clean(str_starts_with(trim($faq->answer), '<') ? $faq->answer : '<p>'.e($faq->answer).'</p>') !!}</x-faq-item>
            @endforeach
        </div>
    @endif
@endsection
