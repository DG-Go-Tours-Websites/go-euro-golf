@extends('layouts.app')

{{-- Inner page layout copied from goeurogolf.com (About, How to Book, Careers, Press, Contact, Terms ...): photo hero with
     the H1, intro, Get A Quote and the survey, a "Save 20-30% ..." ticker, the page's own content, then the shared
     sections (The Go Euro Golf Experience, How it works, Contact Us Today).
     Data (pass with @extends): heroImage (media path), heroEyebrow, heroTitle, heroAccent, heroText (plain text), heroWidth (hero text column, 690 or 675 px), heroPerk (first item of the hero marquee, as worded on the source page), heroRating (Google review badge above the H1),
     experience (bool), how (bool), reviews (bool, Google reviews band with the film, after How it works; default off), contactToday (bool), contactTodayShort (bool: only its first paragraph). Sections: main, after. --}}
@section('content')
    @include('partials.geg.hero', [
        'rating' => $heroRating ?? false, 'width' => $heroWidth ?? 690, 'cx' => $heroContainer ?? 1420, 'image' => $heroImage ?? null, 'stem' => 'geg-page-hero', 'eyebrow' => $heroEyebrow ?? null,
        'title' => $heroTitle ?? 'Embark on a European Golfing Adventure with', 'accent' => $heroAccent ?? 'GoEuroGolf',
        'text' => $heroText ?? 'Ready to conquer Europe’s finest courses? Join us as we embark on an unforgettable journey across the continent, teeing off on legendary fairways and immersing ourselves in the beauty of Europe’s golfing landscapes.',
        'titleSize' => $heroTitleSize ?? null,
        'ticker' => [$heroPerk ?? 'Save 20–30% on Average', 'Premium Service', 'Explore More Options', 'Zero Risk, All Reward'], 'tickerStyle' => 'perks',
    ])
    @hasSection('main')
        <div class="home-sec bg-white py-14 lg:py-20">
            <div class="container-x [--cx:1120px]">@yield('main')</div>
        </div>
    @endif
    @yield('after')
    @if($experience ?? true)@include('partials.geg.experience')@endif
    @if($how ?? true)@include('partials.geg.how')@endif
    @if($reviews ?? false)@include('partials.geg.reviews')@endif
    @if($contactToday ?? true)@include('partials.geg.contact-today', ['short' => $contactTodayShort ?? false])@endif
@endsection
@section('flush_footer', '1')
