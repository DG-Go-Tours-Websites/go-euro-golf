{{-- Survey card as on goeurogolf.com ("Plan Your Golf Journey"): navy header, white question area with bordered tiles
     (flag images when the option icon is an image path), trust line below. Same Alpine logic (heroQuiz) and the same
     <x-enquiry-form> as <x-hero-quiz>, so every answer still posts to POST /enquiry. --}}
@php $steps = \App\Models\QuizStep::forQuiz(); $first = $steps[0] ?? null; @endphp
<section id="quote" aria-labelledby="quiz-title" class="scroll-mt-28 bg-white text-brand-navy shadow-2xl"
         x-data="heroQuiz(@js($steps))" x-ref="card">
    <div class="bg-brand-navy px-4 py-4 text-center text-white sm:px-8 sm:py-5">
        <p class="text-[0.65rem] font-bold uppercase tracking-[0.28em] text-brand-gold">Plan Your Golf Journey</p>
        <h2 id="quiz-title" class="mt-1 font-sans text-lg font-semibold tracking-normal text-white sm:text-2xl">Complete the survey. <span class="font-display text-brand-gold">Save up to 27%.</span></h2>
        <p class="mt-1 text-xs text-white/80">Tell us a little about your ideal European golf experience.</p>
        <div class="mx-auto mt-3 h-1 max-w-xs overflow-hidden bg-white/15" role="progressbar" aria-label="Survey progress" :aria-valuenow="pct" aria-valuemin="0" aria-valuemax="100">
            <div class="h-full bg-brand-gold transition-all duration-500" :style="'width:' + Math.max(pct, 6) + '%'"></div>
        </div>
    </div>
    <div class="px-4 py-4 sm:px-8 sm:py-5">
        <noscript>
            <p class="text-center text-sm font-medium">Tell us about your trip and we will send a quote.</p>
            <div class="mt-3"><x-enquiry-form form-id="hero-plain" form-name="hero_quiz" :extras="true" :in-noscript="true"/></div>
        </noscript>

        {{-- First question rendered on the server (fast first paint); Alpine swaps in the live version, which looks the same --}}
        @if($first)
            <div x-show="!ready" x-ref="ssr" inert aria-hidden="true">
                <p class="text-center text-[0.95rem] font-medium">{{ $first['question'] }}</p>
                @if($first['type'] === 'tiles')
                    <div class="mx-auto mt-3 grid max-w-md gap-2 sm:gap-2.5" style="grid-template-columns: repeat({{ min(4, count($first['options'])) }}, minmax(0, 1fr))">
                        @foreach($first['options'] as $o)
                            <span class="flex min-h-[4.75rem] flex-col items-center justify-center gap-1.5 border border-gray-300 bg-white p-2 text-center text-sm sm:min-h-24 sm:gap-2">
                                @if($o['img'])<img src="{{ $o['img'] }}" alt="" width="50" height="50" class="size-10 object-contain sm:size-[50px]">@elseif($o['svg'])<span class="text-brand-blue">{!! $o['svg'] !!}</span>@else<span class="text-3xl">{{ $o['icon'] }}</span>@endif
                                {{ $o['label'] }}
                            </span>
                        @endforeach
                    </div>
                @else
                    <div class="mx-auto mt-3 max-w-md"><span class="field-input block">Select...</span></div>
                @endif
            </div>
        @endif

        <div x-cloak :style="!touched && holdH ? 'min-height:' + holdH + 'px' : ''">
            <template x-if="!onForm && step">
                <fieldset :class="touched && 'animate-fade-up'" :key="i">
                    <legend class="w-full text-center text-[0.95rem] font-medium" x-text="step.question"></legend>
                    <p class="mt-0.5 text-center text-[0.65rem] font-medium uppercase tracking-[0.16em] text-ink-soft" x-show="i > 0" x-text="'Question ' + (pos + 1) + ' of ' + total"></p>
                    <div x-show="step.type === 'tiles'" class="mx-auto mt-3 grid max-w-md gap-2 sm:gap-2.5" :style="{ gridTemplateColumns: 'repeat(' + Math.min(4, step.options.length) + ', minmax(0, 1fr))' }">
                        <template x-for="(o, idx) in step.options" :key="o.label">
                            <button type="button" @click="pick(o.label)" :data-autofocus="idx === 0 ? '' : null"
                                    class="flex min-h-[4.75rem] flex-col items-center justify-center gap-1.5 border bg-white p-2 text-center text-sm transition hover:border-brand-gold hover:shadow-md sm:min-h-24 sm:gap-2"
                                    :class="answers[step.key] === o.label ? 'border-brand-gold ring-2 ring-brand-gold/40' : 'border-gray-300'" :aria-pressed="answers[step.key] === o.label">
                                <img x-show="o.img" :src="o.img" alt="" width="50" height="50" class="size-10 object-contain sm:size-[50px]">
                                <span x-show="!o.img && o.svg" class="text-brand-blue" x-html="o.svg" aria-hidden="true"></span>
                                <span x-show="!o.img && !o.svg" class="text-3xl" x-text="o.icon" aria-hidden="true"></span>
                                <span x-text="o.label"></span>
                            </button>
                        </template>
                    </div>
                    <div x-show="step.type === 'dropdown'" class="mx-auto mt-3 max-w-md">
                        <label class="sr-only" :for="'q-' + step.key" x-text="step.question"></label>
                        <select :id="'q-' + step.key" class="field-input" x-model="answers[step.key]" @change="$nextTick(() => next())" data-autofocus>
                            <option value="">Please select...</option>
                            <template x-for="o in step.options" :key="o.label"><option :value="o.label" x-text="o.label"></option></template>
                        </select>
                        <button type="button" x-show="answers[step.key]" class="btn btn-primary mt-3 w-full" @click="next()">Next</button>
                    </div>
                    <p class="mt-3 text-center"><button type="button" x-show="i > 0" @click="back()" class="text-sm font-medium text-brand-blue underline underline-offset-2">&larr; Back</button></p>
                </fieldset>
            </template>
            <template x-if="onForm">
                <div :class="touched && 'animate-fade-up'" class="mx-auto max-w-lg">
                    <p class="text-center text-lg font-medium">Where should we send your golf tour quotes?</p>
                    <div class="mt-3"><x-enquiry-form form-id="hero-quiz" form-name="hero_quiz" :quiz="true" :eager="true" submit-label="Get My Quotes"/></div>
                    <p class="mt-2 text-center"><button type="button" @click="back()" class="text-sm font-medium text-brand-blue underline underline-offset-2">&larr; Back</button></p>
                </div>
            </template>
        </div>
    </div>
    <ul class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1 border-t border-gray-200 px-4 py-2.5 text-[0.68rem] uppercase tracking-[0.14em] text-ink-soft">
        <li class="inline-flex items-center gap-1.5"><x-icon name="lock" class="size-3.5 text-brand-blue"/> Private &amp; Secure</li>
        <li class="inline-flex items-center gap-1.5"><x-icon name="check" class="size-3.5 text-brand-blue"/> No Obligation</li>
        <li class="inline-flex items-center gap-1.5"><x-icon name="sparkle" class="size-3.5 text-brand-blue"/> Expertly Planned</li>
    </ul>
</section>
