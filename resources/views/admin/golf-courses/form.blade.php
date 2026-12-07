@extends('admin.layout')
@php $isNew = ! $item->exists; @endphp
@section('title', $isNew ? 'New golf course' : 'Edit golf course')
@section('heading', $isNew ? 'New golf course' : 'Edit: '.$item->name)
@section('actions')
    <a class="btn btn-outline btn-sm" href="{{ route('admin.golf-courses.index') }}">&larr; All golf courses</a>
    @if(! $isNew && $item->is_active)<a class="btn btn-outline btn-sm" target="_blank" rel="noopener" href="{{ $item->url() }}">View on site</a>@endif
@endsection

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $isNew ? route('admin.golf-courses.store') : route('admin.golf-courses.update', $item) }}" class="space-y-6">
    @csrf @if(! $isNew) @method('PUT') @endif
    <section class="bg-white rounded-xl shadow p-5 grid gap-4 sm:grid-cols-2">
        <h2 class="text-xl sm:col-span-2">Basics</h2>
        <x-admin.field name="name" label="Name" :value="$item->name" required maxlength="150"/>
        <x-admin.field name="slug" label="URL slug" :value="$item->slug" help="Leave blank to build it from the name."/>
        <x-admin.field name="destination_id" label="Country (destination)" type="select" :options="$destinations" :value="$item->destination_id"/>
        <x-admin.field name="region" label="Region (optional, e.g. South West)" :value="$item->region" maxlength="80"/>
        <x-admin.field name="founded" label="Year Founded" :value="$item->founded" maxlength="120"/>
        <x-admin.field name="holes" label="No. of Holes" :value="$item->holes" maxlength="120"/>
        <x-admin.field name="par" label="No. of Par" :value="$item->par" maxlength="255"/>
        <x-admin.field name="length" label="Total Length" :value="$item->length" maxlength="255"/>
        <x-admin.field name="summary" label="Short summary (course cards and search results, max 500)" type="textarea" :rows="2" :value="$item->summary" maxlength="500" class="sm:col-span-2"/>
        <x-admin.field name="hero_video" label="Hero video (optional)" :value="$item->hero_video" maxlength="500" class="sm:col-span-2" help="A YouTube or Vimeo link, or an https link to an .mp4 / .webm file. Plays muted and looped behind the page top on tablets and computers; the photo shows on phones and until the video starts."/>
        <x-admin.image :current="$item->image" label="Cover photo" class="sm:col-span-2"/>
        <div class="sm:col-span-2 flex flex-wrap gap-6"><x-admin.field name="sort" label="Order" type="number" :value="$item->sort"/><x-admin.field name="is_active" label="Show on the site" type="checkbox" :value="$item->is_active"/></div>
    </section>

    <section class="bg-white rounded-xl shadow p-5 space-y-4">
        <h2 class="text-xl">Tabs on the course page</h2>
        <p class="text-sm text-ink-soft">An empty tab is not shown. Each tab has its own photo (Dining and Hospitality: two, side by side), as on goeurogolf.com; a tab without one uses the cover photo.</p>
        @foreach(\App\Models\GolfCourse::TABS as $col => $title)
            <x-admin.rich :name="$col" :label="$title" :value="$item->{$col}"/>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach(range(0, \App\Models\GolfCourse::TAB_PHOTOS[$col] - 1) as $tabPhotoIndex)
                    <x-admin.image :name="'tab_'.$col.'_'.$tabPhotoIndex" :current="$item->tab_images[$col][$tabPhotoIndex] ?? null" :label="$title.' photo'.(\App\Models\GolfCourse::TAB_PHOTOS[$col] > 1 ? ' '.($tabPhotoIndex + 1) : '')"/>
                @endforeach
            </div>
        @endforeach
    </section>

    <section class="bg-white rounded-xl shadow p-5" x-data="{ q: '' }">
        <h2 class="text-xl">Packages that play this course</h2>
        <p class="mb-3 text-sm text-ink-soft">Ticked packages are listed under "Discover Golf Packages for This Course".</p>
        <input type="search" class="field-input mb-2 !min-h-9 max-w-sm" placeholder="Filter packages" x-model="q" aria-label="Filter packages">
        <div class="grid max-h-72 gap-y-1.5 overflow-y-auto rounded-lg border p-3 sm:grid-cols-2">
            @foreach($packages as $id => $title)
                <label class="inline-flex items-center gap-2 text-sm" x-show="!q || @js(mb_strtolower($title)).includes(q.toLowerCase())">
                    <input type="checkbox" name="packages[]" value="{{ $id }}" @checked(in_array($id, array_map('intval', (array) old('packages', $packageIds))))> {{ $title }}
                </label>
            @endforeach
        </div>
    </section>

    <section class="bg-white rounded-xl shadow p-5 grid gap-4 sm:grid-cols-2">
        <h2 class="text-xl sm:col-span-2">SEO</h2>
        <x-admin.field name="seo_title" label="SEO title (max 70)" :value="$item->seo_title" maxlength="70" help="Blank uses the course name. The site name is added automatically."/>
        <x-admin.field name="meta_description" label="Meta description (max 320)" type="textarea" :rows="3" :value="$item->meta_description" maxlength="320" help="Blank uses the short summary."/>
    </section>
    <div><button class="btn btn-primary">Save golf course</button></div>
</form>
@unless($isNew)
<form method="POST" action="{{ route('admin.golf-courses.destroy', $item) }}" class="mt-6" x-data="{ sure: false }" @submit="if (!sure) { $event.preventDefault(); sure = true }">
    @csrf @method('DELETE')<button class="btn btn-outline btn-sm" x-text="sure ? 'Click again to delete' : 'Delete'">Delete</button>
</form>
@endunless
@endsection
