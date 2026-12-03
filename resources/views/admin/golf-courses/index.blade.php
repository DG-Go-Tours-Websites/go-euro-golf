@extends('admin.layout')
@section('title', 'Golf courses')
@section('heading', 'Golf courses')
@section('actions')<a class="btn btn-primary btn-sm" href="{{ route('admin.golf-courses.create') }}">Add golf course</a>@endsection

@section('content')
<p class="mb-4 text-ink-soft max-w-3xl">Each course has its own page at <code>/golf-course/…</code> (facts, five tabs, photos and the packages that play it) and is listed on the Golf Courses page of its country.</p>
<form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
    <div><label class="field-label" for="gc-q">Search</label><input id="gc-q" class="field-input !min-h-10" name="q" value="{{ request('q') }}" placeholder="Course name"></div>
    <div><label class="field-label" for="gc-c">Country</label>
        <select id="gc-c" class="field-input !min-h-10" name="country"><option value="">All</option>
            @foreach($destinations as $d)<option value="{{ $d->slug }}" @selected($country?->is($d))>{{ $d->name }}</option>@endforeach
        </select></div>
    <button class="btn btn-outline btn-sm">Filter</button>
</form>
<div class="bg-white rounded-xl shadow overflow-x-auto"><table class="w-full text-sm">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">Name</th><th class="p-3">Country</th><th class="p-3">Region</th><th class="p-3">Packages</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead>
    <tbody>@forelse($items as $c)
        <tr class="border-t"><td class="p-3 font-bold">{{ $c->name }}</td><td class="p-3">{{ $c->destination?->name ?? '-' }}</td><td class="p-3">{{ $c->region ?? '-' }}</td>
            <td class="p-3">{{ $c->packages_count }}</td><td class="p-3">{{ $c->is_active ? 'Shown' : 'Hidden' }}</td>
            <td class="p-3 text-right whitespace-nowrap">@if($c->is_active)<a class="btn btn-outline btn-sm" href="{{ $c->url() }}" target="_blank" rel="noopener">View</a>@endif <a class="btn btn-outline btn-sm" href="{{ route('admin.golf-courses.edit', $c) }}">Edit</a></td></tr>
    @empty<tr><td colspan="6" class="p-6 text-ink-soft">None yet.</td></tr>@endforelse</tbody></table></div>
<p class="mt-3 text-sm text-ink-soft">{{ $items->count() }} {{ Str::plural('course', $items->count()) }}</p>
@endsection
