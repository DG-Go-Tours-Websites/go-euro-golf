@extends('layouts.app')
@section('solid_header', '1')
@section('content')
<section class="bg-brand-sky-light py-14 sm:py-20">
    <div class="container-x max-w-4xl">
        <h1 class="text-4xl sm:text-5xl">Photo <em class="geg-accent">credits</em></h1>
        <p class="mt-4 max-w-2xl text-ink-soft">The photographs and videos on this site belong to GoEuroGolf and come from goeurogolf.com. Photos added later in the media library are credited here when they are not our own.</p>
        <ul class="mt-8 space-y-3">
            @foreach($credits as $c)
                <li class="border border-gray-200 bg-white p-4">
                    @if(($c['type'] ?? '') === 'ai')
                        <span class="font-medium">{{ $c['title'] }}</span>
                        <span class="block text-sm text-ink-soft">AI-generated illustration &middot; made with {{ $c['tool'] }}. Not a photograph of a real trip.</span>
                    @elseif(($c['type'] ?? '') === 'owner')
                        <span class="font-medium">{{ $c['title'] }}</span>
                        <span class="block text-sm text-ink-soft">&copy; {{ $c['artist'] }} &middot; {{ $c['license'] }}</span>
                    @else
                        <a class="font-medium underline" href="{{ $c['page'] }}" target="_blank" rel="noopener">{{ $c['title'] }}</a>
                        <span class="block text-sm text-ink-soft">By {{ $c['artist'] }} &middot; <a class="underline" href="{{ $c['license_url'] ?: $c['page'] }}" target="_blank" rel="noopener">{{ $c['license'] }}</a></span>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endsection
