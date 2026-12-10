@extends('admin.layout')
@section('title', 'Trash')
@section('heading', 'Trash')
@push('scripts')@vite(['resources/js/passkeys.js'])@endpush

@section('content')
<p class="mb-4 max-w-3xl text-ink-soft">Deleted content stays here for 60 days, then it is removed for good. Enquiries are not kept in this Trash.</p>

@if($items->isNotEmpty())
<div class="mb-4 rounded-xl bg-white p-4 shadow">
    @if($confirmed)
        <p class="font-bold text-green-800">Identity confirmed: permanent deletes need no password for a few minutes.</p>
    @else
        <label class="block max-w-sm text-sm font-bold">Your password (needed to delete permanently)
            <input type="password" autocomplete="current-password" class="field-input mt-1" oninput="document.querySelectorAll('[data-trash-password]').forEach(i => i.value = this.value)">
        </label>
        @if($hasPasskey)
            <button type="button" class="btn btn-outline btn-sm mt-2 hidden" data-passkey-confirm
                    data-options-url="{{ route('admin.trash.passkey.options') }}" data-confirm-url="{{ route('admin.trash.passkey.confirm') }}">Or confirm with a passkey</button>
        @endif
    @endif
</div>
@endif

<div class="overflow-x-auto rounded-xl bg-white shadow"><table class="w-full text-sm">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">Name</th><th class="p-3">Type</th><th class="p-3">Deleted</th><th class="p-3">Removed in</th><th class="p-3"><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>@forelse($items as $item)
        <tr class="border-t">
            <td class="p-3 font-bold">{{ $item['name'] }}</td>
            <td class="p-3">{{ $item['area'] }}</td>
            <td class="p-3 whitespace-nowrap">{{ $item['deleted']->format('d M Y, H:i') }}</td>
            <td class="p-3 whitespace-nowrap">{{ $item['days'] }} {{ $item['days'] === 1 ? 'day' : 'days' }}</td>
            <td class="p-3"><div class="flex justify-end gap-2">
                <form method="POST" action="{{ route('admin.trash.restore', [$item['type'], $item['id']]) }}">@csrf<button class="btn btn-outline btn-sm">Restore</button></form>
                <form method="POST" action="{{ route('admin.trash.destroy', [$item['type'], $item['id']]) }}" data-name="{{ $item['name'] }}" onsubmit="return confirm('Delete ' + this.dataset.name + ' permanently? This cannot be undone from the Trash.')">
                    @csrf @method('DELETE')
                    <input type="hidden" name="current_password" data-trash-password>
                    <button class="btn btn-outline btn-sm !border-brand-red !text-brand-red hover:!bg-brand-red hover:!text-white">Delete permanently</button>
                </form>
            </div></td>
        </tr>
    @empty<tr><td colspan="5" class="p-6 text-ink-soft">The Trash is empty.</td></tr>@endforelse</tbody>
</table></div>
@endsection
