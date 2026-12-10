@extends('admin.layout')
@section('title', 'Confirm restore')
@section('heading', 'Confirm restore')
@section('actions')<a class="btn btn-outline btn-sm" href="{{ route('admin.history.show', [$log, 'side' => $side]) }}">Back</a>@endsection

@section('content')
<p class="mb-4"><span class="font-bold">{{ $log->subject_type }} "{{ $log->subject_label }}"</span>: restore the version from {{ $side === 'after' ? 'after' : 'before' }} the change of {{ $log->created_at?->format('d M Y, H:i') }}.</p>
@foreach($plan['warnings'] as $warning)<p class="mb-2 rounded-lg border border-amber-600 bg-amber-50 p-3 text-sm font-bold" role="status">{{ $warning }}</p>@endforeach

@if($plan['blocked'])
    <p class="rounded-lg border border-brand-red bg-red-50 p-3 font-bold text-brand-red-dark" role="alert">{{ $plan['blocked'] }}</p>
@elseif(! $plan['selected'] && ! ($plan['subject'] && method_exists($plan['subject'], 'trashed') && $plan['subject']->trashed()))
    <p class="rounded-xl bg-white p-4 shadow">No fields are ticked. Go back and tick at least one.</p>
@else
    @if($plan['selected'])@include('admin.history.diff', ['dRows' => array_intersect_key($plan['diff'], array_flip($plan['selected'])), 'dTick' => false])@endif
    <form method="POST" action="{{ route('admin.history.restore', $log) }}" class="mt-4 space-y-3 rounded-xl bg-white p-4 shadow">
        @csrf
        <input type="hidden" name="side" value="{{ $side }}">
        <input type="hidden" name="pick" value="1">
        @foreach($plan['selected'] as $field)<input type="hidden" name="fields[]" value="{{ $field }}">@endforeach
        @if($plan['slug'] !== null || $newSlug)
            <label class="block font-bold">New address (slug)
                <input type="text" name="new_slug" value="{{ $newSlug }}" maxlength="150" required class="field-input mt-1">
            </label>
            @if($plan['slug'] !== null)<p class="text-sm font-bold text-brand-red-dark">"{{ $plan['slug'] }}" is already used by another item. Enter a different address.</p>@endif
        @endif
        <label class="flex items-start gap-2 font-bold"><input type="checkbox" name="confirm" value="1" required class="mt-1"> Yes, replace the current values with this version.</label>
        <button class="btn btn-primary">Restore now</button>
    </form>
@endif
@endsection
