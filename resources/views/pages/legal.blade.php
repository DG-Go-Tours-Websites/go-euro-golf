{{-- Terms and Conditions / Privacy Policy, copied from goeurogolf.com (Admin > Pages). Legal review needed before launch. --}}
@php [$heroTitle, $heroAccent] = \App\Support\Text::accent($page->title, 1); @endphp
@extends('layouts.inner', ['heroTitle' => $heroTitle, 'heroAccent' => $heroAccent, 'heroText' => '', 'experience' => false, 'how' => false, 'contactToday' => false])

@section('main')
    <div class="geg-prose">{!! $content !!}</div>
    <p class="mt-8 text-sm text-ink-soft">Version {{ \App\Models\Setting::get('terms_version', config('goeurogolf.terms_version')) }}</p>
@endsection
