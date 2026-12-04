{{-- The goeurogolf.com package pager (measured 2026-12-04): 48px navy arrow squares with gold arrows, 38px numbered squares
     (gold; the current page navy), Roboto Slab 12px, 30px under the cards (40px from lg). Styles: .geg-pager-* in app.css.
     Works without JS (plain ?{param}=N links to #{anchor}); inside an Alpine scope with `page` and `go(n)` it switches the
     page in place. Vars: $pages, $current, $param, $anchor, $label (nav aria-label). Cards toggle themselves with
     x-effect="$el.classList.toggle('hidden', page !== N)". --}}
@php
    $href = fn (int $n) => request()->fullUrlWithQuery([$param => $n === 1 ? null : $n]).'#'.$anchor;
    $arrow = fn ($dir) => '<svg class="h-3 w-6'.($dir < 0 ? ' rotate-180' : '').'" viewBox="0 0 24 12" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M0 6h23M18 1l5 5-5 5"/></svg>';
@endphp
@if($pages > 1)
    <nav class="mt-[30px] flex items-center justify-center gap-1.5 font-pager text-xs font-medium lg:mt-10" aria-label="{{ $label }}">
        <a href="{{ $current > 1 ? $href($current - 1) : '#'.$anchor }}" class="geg-pager-arrow mr-[5px] {{ $current === 1 ? 'is-disabled' : '' }}" x-effect="$el.classList.toggle('is-disabled', page === 1)" :aria-disabled="page === 1" @click.prevent="page > 1 && go(page - 1)" aria-label="Previous page">{!! $arrow(-1) !!}</a>
        @for($n = 1; $n <= $pages; $n++)
            <a href="{{ $href($n) }}" class="geg-pager-num mx-[5px] {{ $n === $current ? 'is-current' : '' }}" x-effect="$el.classList.toggle('is-current', page === {{ $n }})" :aria-current="page === {{ $n }} ? 'page' : null" @click.prevent="go({{ $n }})"><span class="sr-only">Page </span>{{ $n }}</a>
        @endfor
        <a href="{{ $current < $pages ? $href($current + 1) : '#'.$anchor }}" class="geg-pager-arrow ml-[5px] {{ $current === $pages ? 'is-disabled' : '' }}" x-effect="$el.classList.toggle('is-disabled', page === {{ $pages }})" :aria-disabled="page === {{ $pages }}" @click.prevent="page < {{ $pages }} && go(page + 1)" aria-label="Next page">{!! $arrow(1) !!}</a>
    </nav>
@endif
