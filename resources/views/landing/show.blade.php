@extends('layouts.app')

{{-- Landing pages (Admin > Pages, template "landing"): typed sections in pages.data.sections, one partial per type in
     landing/sections, built on the goeurogolf.com partials (partials/geg/*). Types and their keys:
       hero      {image|stem, eyebrow, title (accent after "|"), text, ticker[], survey}
       intro     {eyebrow, title, text (HTML allowed), center}
       packages  {eyebrow, title, text, packages[] (slugs)}
       why       {image|stem, eyebrow, title, text, points[], button[label, url]}
       faq       {title, items[[question, answer]]}
       reviews, experience, how, savings, travel_band, moments, contact_today   (no keys: the shared sections)
     A page is added by writing its sections (e.g. in a data file) and saving them on a Page with template "landing";
     it is then served at /{slug}. --}}
@section('content')
    @foreach($sections as $n => $s)
        @includeIf('landing.sections.'.($s['type'] ?? 'missing'), ['s' => $s, 'n' => $n, 'first' => $loop->first])
    @endforeach
@endsection
@section('flush_footer', '1')
