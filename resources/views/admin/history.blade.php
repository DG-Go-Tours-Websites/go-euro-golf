@extends('admin.layout')
@section('title', 'History')
@section('heading', 'History')

@section('content')
<p class="mb-4 text-ink-soft max-w-3xl">Everything done in the admin: who added, changed, deleted or restored something, and when. Passwords, keys and tokens are never stored. Entries cannot be edited or deleted; ones made before version history was added cannot be restored.</p>

<form method="get" class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-brand-navy/10 bg-white p-4 shadow-sm">
    <label class="text-sm font-bold">Who
        <select name="user" class="field-input mt-1"><option value="">Everyone</option>@foreach($users as $email => $name)<option value="{{ $email }}" @selected(request('user') === $email)>{{ $name ?: $email }}</option>@endforeach</select></label>
    <label class="text-sm font-bold">What
        <select name="action" class="field-input mt-1"><option value="">Any action</option>@foreach(\App\Models\ActivityLog::ACTIONS as $k => $v)<option value="{{ $k }}" @selected(request('action') === $k)>{{ $v }}</option>@endforeach</select></label>
    <label class="text-sm font-bold">Area
        <select name="area" class="field-input mt-1"><option value="">All areas</option>@foreach($areas as $a)<option value="{{ $a }}" @selected(request('area') === $a)>{{ $a }}</option>@endforeach</select></label>
    <label class="text-sm font-bold">From <input type="date" name="from" value="{{ request('from') }}" class="field-input mt-1"></label>
    <label class="text-sm font-bold">To <input type="date" name="to" value="{{ request('to') }}" class="field-input mt-1"></label>
    <label class="text-sm font-bold">Search <input type="search" name="q" value="{{ request('q') }}" class="field-input mt-1" placeholder="Name or title"></label>
    <button class="btn btn-primary btn-sm">Filter</button>
    @if(request()->query())<a class="btn btn-outline btn-sm" href="{{ route('admin.history.index') }}">Clear</a>@endif
</form>

@php
    $isAdmin = auth('admin')->user()->isAdministrator();
    $badges = [
        'created' => 'bg-green-100 text-green-900', 'restored' => 'bg-green-100 text-green-900',
        'updated' => 'bg-brand-sky text-brand-navy',
        'trashed' => 'bg-red-100 text-error', 'deleted' => 'bg-red-100 text-error', 'login_failed' => 'bg-red-100 text-error',
    ];
@endphp
<div class="rounded-xl border border-brand-navy/10 bg-white p-5 shadow-sm">
    <p class="mb-3 text-ink-soft">{{ number_format($logs->total()) }} {{ $logs->total() === 1 ? 'entry' : 'entries' }}</p>
    <div class="overflow-x-auto"><table class="w-full min-w-[56rem] text-[15px]">
        <thead class="border-b-2 border-brand-navy/10 text-left text-[13px] uppercase tracking-wide text-ink-soft">
            <tr><th class="p-3 whitespace-nowrap">When ({{ config('app.timezone') }})</th><th class="p-3">Who</th><th class="p-3">Action</th><th class="p-3">Item</th><th class="p-3 w-[38%]">What changed</th></tr>
        </thead>
        <tbody>
        @forelse($logs as $l)
            @php
                $changes = $l->changes ?? [];
                // taken out of the Trash with no field changes
                if (! $changes && $l->action === 'restored' && $l->before) {
                    $changes = ['trash' => ['In the Trash', 'Restored']];
                }
                $role = $roles[$l->admin_user_id] ?? null;
                $versioned = $l->before || $l->after;
            @endphp
            <tr class="border-b border-brand-navy/10 last:border-0">
                <td class="px-3 py-4 whitespace-nowrap">{{ $l->created_at?->format('d M Y, H:i') }}</td>
                <td class="px-3 py-4" @if($l->user_email) title="{{ $l->user_email }}{{ $l->ip ? ', IP '.$l->ip : '' }}" @endif>
                    <span class="block">{{ $l->user_name ?: ($l->user_email ?: 'Unknown') }}</span>
                    @if($role)<span class="block text-ink-soft">{{ $role }}</span>@endif
                </td>
                <td class="px-3 py-4"><span class="inline-block whitespace-nowrap rounded-full px-3 py-1 text-[13px] font-semibold {{ $badges[$l->action] ?? 'bg-gray-100 text-brand-navy' }}">{{ $l->actionLabel() }}</span></td>
                <td class="px-3 py-4">
                    @if($l->subject_label)
                        <span class="block text-ink-soft">{{ $l->subject_type }}</span>
                        <span class="block font-semibold">{{ $l->subject_label }}</span>
                    @else
                        <span class="block">{{ $l->summary }}</span>
                        @if($l->ip)<span class="block text-[13px] text-ink-soft">IP {{ $l->ip }}</span>@endif
                    @endif
                </td>
                <td class="px-3 py-4">
                    @if($changes)
                        <details class="group">
                            <summary class="inline-flex cursor-pointer list-none items-center gap-2 text-brand-blue [&::-webkit-details-marker]:hidden">
                                <span class="inline-block text-[11px] transition-transform group-open:rotate-90" aria-hidden="true">&#9654;</span>
                                <span class="underline underline-offset-2">{{ count($changes) }} {{ count($changes) === 1 ? 'change' : 'changes' }}</span>
                            </summary>
                            <table class="mt-3 w-full table-fixed text-sm">
                                <thead class="border-b-2 border-brand-navy/10 text-left text-xs uppercase text-ink-soft"><tr><th class="px-2 py-2">Field</th><th class="px-2 py-2">Before</th><th class="px-2 py-2">After</th></tr></thead>
                                <tbody>
                                @foreach($changes as $field => [$old, $new])
                                    <tr class="border-b border-brand-navy/10 align-top">
                                        <th scope="row" class="break-words px-2 py-2 text-left font-semibold">{{ ucfirst(str_replace('_', ' ', $field)) }}</th>
                                        @if($old === '(hidden)' && $new === '(hidden)')
                                            <td colspan="2" class="px-2 py-2 text-ink-soft">changed (value hidden)</td>
                                        @else
                                            <td class="break-words px-2 py-2 text-error">{{ $old === null || $old === '' ? '(empty)' : $old }}</td>
                                            <td class="break-words px-2 py-2 text-green-800">{{ $new === null || $new === '' ? '(empty)' : $new }}</td>
                                        @endif
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </details>
                    @endif
                    @if($versioned)
                        <div class="flex items-center gap-2 {{ $changes ? 'mt-2' : '' }}">
                            @unless($changes)<span class="text-ink-soft" aria-hidden="true">&mdash;</span>@endunless
                            <a href="{{ route('admin.history.show', $l) }}" class="inline-block rounded-md border border-brand-navy/25 bg-white px-3 py-1.5 text-sm font-semibold text-brand-navy hover:bg-brand-navy hover:text-white">{{ $isAdmin && $restorer->supports($l) ? 'Restore this version' : 'View this version' }}</a>
                        </div>
                    @elseif(! $changes)
                        <span class="text-ink-soft">&mdash;</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-6 text-ink-soft">Nothing recorded yet. Changes made in the admin from now on will appear here.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
