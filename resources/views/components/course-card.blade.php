{{-- Golf course card (country course hubs): photo, region + country, name, two facts, "Discover the course". --}}
@props(['course'])
@php $facts = array_slice(array_filter([$course->holes ? $course->holes.' holes' : null, $course->founded ? 'Founded '.$course->founded : null]), 0, 2); @endphp
<a href="{{ $course->url() }}" {{ $attributes->merge(['class' => 'group relative block h-[22rem] overflow-hidden bg-brand-navy text-white']) }}>
    @if($course->image)<x-picture :path="$course->image" alt="" sizes="(min-width: 1024px) 30vw, (min-width: 640px) 45vw, 92vw" class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105"/>@endif
    <span class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/20 to-transparent"></span>
    <span class="absolute inset-x-6 bottom-6">
        <span class="block text-[0.62rem] uppercase tracking-[0.2em] text-brand-gold">{{ collect([$course->destination?->name, $course->region ? ucwords(strtolower($course->region)) : null])->filter()->join(' · ') }}</span>
        <span class="mt-1 block font-display text-2xl">{{ $course->name }}</span>
        @if($facts)<span class="mt-3 flex flex-wrap gap-x-4 border-t border-white/25 pt-3 text-[0.62rem] uppercase tracking-[0.14em] text-white/85">@foreach($facts as $f)<span>{{ \Illuminate\Support\Str::limit($f, 40) }}</span>@endforeach</span>@endif
        <span class="mt-3 inline-flex items-center gap-1.5 text-sm">Discover the course <x-icon name="arrow-right" class="size-3.5 -rotate-45"/></span>
    </span>
</a>
