{{-- Blog, a copy of goeurogolf.com/blogs/: hero "Travel, discover, and experience Europe", then the posts (Admin > Travel
     guides; the three posts the source shows are copied by `php artisan source:import`). --}}
@extends('layouts.inner', ['heroWidth' => 550, 'heroContainer' => 1120, 'heroTitle' => 'Travel, discover, and', 'heroAccent' => 'experience Europe',
    'heroText' => 'Ready to conquer Europe? Join GoEuroTours as we dive headfirst into the thrilling, mind-blowing, and downright awesome journey across the continent!'])

@section('main')
    <h2 class="geg-h2 text-center">Blogs</h2>
    @if($posts->isEmpty())
        <p class="mt-6 text-center text-ink-soft">No posts yet.</p>
    @else
        <div class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($posts as $p)
                <article class="group flex flex-col border border-gray-200 bg-brand-sky-light">
                    <a href="{{ route('blog.show', $p->slug) }}" class="block aspect-[3/2] overflow-hidden bg-brand-mist" tabindex="-1" aria-hidden="true">@if($p->image)<x-picture :path="$p->image" alt="" sizes="(min-width: 1024px) 18rem, (min-width: 640px) 45vw, 92vw" class="h-full w-full object-cover transition duration-700 group-hover:scale-105"/>@endif</a>
                    <div class="flex flex-1 flex-col p-5">
                        @if($loop->first && $posts->currentPage() === 1)<p class="text-[0.66rem] uppercase tracking-[0.18em] text-brand-blue">Featured</p>@endif
                        <h3 class="mt-1 text-xl leading-snug"><a href="{{ route('blog.show', $p->slug) }}" class="hover:text-brand-blue">{{ $p->title }}</a></h3>
                        <p class="mt-2 flex-1 text-[0.9rem] text-ink-soft">{{ \Illuminate\Support\Str::limit($p->excerpt, 200) }}</p>
                        <a href="{{ route('blog.show', $p->slug) }}" class="mt-4 inline-flex items-center gap-1.5 self-start text-sm text-brand-blue">Read more <x-icon name="arrow-right" class="size-3.5"/><span class="sr-only">: {{ $p->title }}</span></a>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-12">{{ $posts->links() }}</div>
    @endif
@endsection
