{{-- Blog post: title, date, photo, text, quote button, then Contact Us Today. --}}
@extends('layouts.app')
@section('solid_header', '1')

@section('content')
<article class="bg-brand-sky-light py-12 lg:py-16">
    <div class="container-x max-w-3xl">
        <nav aria-label="Breadcrumb" class="text-sm text-ink-soft"><a class="underline" href="{{ route('blog.index') }}">Blog</a> @if($post->category)<span aria-hidden="true">/</span> {{ $post->category }}@endif</nav>
        <h1 class="mt-3 text-4xl leading-tight sm:text-5xl">{{ $post->title }}</h1>
        <p class="mt-2 text-sm text-ink-soft">{{ $post->published_at->format('F j, Y') }} &middot; {{ $post->readingMinutes() }} min read</p>
        @if($post->image)
            <div class="mt-6 overflow-hidden bg-brand-mist"><x-picture :path="$post->image" priority sizes="(min-width: 1024px) 48rem, 100vw" class="max-h-[30rem] w-full object-cover"/></div>
        @endif
        @php
            $t = preg_replace('/[^a-z]/', '', strtolower($post->title));
            $body = preg_replace_callback('~^\s*<h[1-3]>(.*?)</h[1-3]>~s', fn ($m) => preg_replace('/[^a-z]/', '', strtolower(strip_tags($m[1]))) === $t ? '' : $m[0], (string) $post->body);
        @endphp
        <div class="geg-prose mt-8">{!! $body !!}</div>
        <p class="mt-10"><button type="button" class="btn btn-primary" @click="$store.modal.show()">Get A Quote</button></p>
    </div>
</article>
@include('partials.geg.contact-today')
@endsection
@section('flush_footer', '1')
