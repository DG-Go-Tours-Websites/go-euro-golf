@extends('admin.layout')
@section('title', 'History entry')
@section('heading', 'History entry')
@section('actions')<a class="btn btn-outline btn-sm" href="{{ route('admin.history.index') }}">Back to History</a>@endsection

@section('content')
<p class="mb-4"><span class="font-bold">{{ $log->summary }}</span><br><span class="text-sm text-ink-soft">{{ $log->created_at?->format('d M Y, H:i') }} by {{ $log->user_name ?: ($log->user_email ?: 'Unknown') }}</span></p>

@foreach($log->changes ?? [] as $field => $pair)
    @if($pair === ['(hidden)', '(hidden)'])<p class="mb-2 text-sm"><span class="font-bold">{{ ucfirst(str_replace('_', ' ', $field)) }}:</span> changed (value hidden)</p>@endif
@endforeach

@if($restorable)
    @if($log->before && $log->after)
        <nav class="mb-4 flex flex-wrap gap-2" aria-label="Which version">
            <a class="btn btn-sm {{ $side === 'before' ? 'btn-primary' : 'btn-outline' }}" href="{{ route('admin.history.show', [$log, 'side' => 'before']) }}">Version before this change</a>
            <a class="btn btn-sm {{ $side === 'after' ? 'btn-primary' : 'btn-outline' }}" href="{{ route('admin.history.show', [$log, 'side' => 'after']) }}">Version after this change</a>
        </nav>
    @endif
    @foreach($plan['warnings'] as $warning)<p class="mb-2 rounded-lg border border-amber-600 bg-amber-50 p-3 text-sm font-bold" role="status">{{ $warning }}</p>@endforeach

    @php $trashed = $plan['subject'] && method_exists($plan['subject'], 'trashed') && $plan['subject']->trashed(); @endphp
    @if(! $plan['diff'] && ! $trashed)
        <p class="rounded-xl bg-white p-4 shadow">The item is currently the same as this version. There is nothing to restore.</p>
    @else
        <form method="POST" action="{{ route('admin.history.preview', $log) }}">
            @csrf
            <input type="hidden" name="side" value="{{ $side }}">
            @if($canRestore && $plan['subject'])<input type="hidden" name="pick" value="1">@endif
            @if($plan['diff'])@include('admin.history.diff', ['dRows' => $plan['diff'], 'dTick' => $canRestore && $plan['subject']])@endif
            @if($canRestore)
                <button class="btn btn-primary mt-4">Restore this version</button>
                @if($plan['subject'])<p class="mt-2 text-sm text-ink-soft">Untick the fields you want to keep as they are now. You confirm on the next screen.</p>@endif
            @else
                <p class="mt-4 text-sm text-ink-soft">Only administrators can restore a version.</p>
            @endif
        </form>
    @endif
@else
    <p class="mb-4 text-sm text-ink-soft">This kind of entry is for reference only and cannot be restored.</p>
    @foreach(['before' => 'Before', 'after' => 'After'] as $key => $versionTitle)
        @if($log->{$key})<h2 class="mt-4 mb-2 text-xl">{{ $versionTitle }}</h2><pre class="overflow-auto rounded-xl bg-white p-4 text-xs shadow">{{ json_encode($log->{$key}, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>@endif
    @endforeach
@endif
@endsection
