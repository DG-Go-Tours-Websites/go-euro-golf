{{-- Side-by-side table. $dRows = [field => [now, version]], $dTick: show checkboxes. --}}
<div class="overflow-x-auto rounded-xl bg-white shadow"><table class="w-full min-w-[40rem] table-fixed text-sm">
    <thead class="bg-gray-50 text-left"><tr><th class="w-44 p-3">Field</th><th class="p-3">Now</th><th class="p-3">{{ $side === 'after' ? 'After that change' : 'Before that change' }}</th></tr></thead>
    <tbody>
    @foreach($dRows as $dField => [$dNow, $dThen])
        @php $dRawNeeded = is_string($dNow) && is_string($dThen) && $dNow !== $dThen && trim(strip_tags($dNow)) === trim(strip_tags($dThen)); @endphp
        <tr class="border-t align-top">
            <th scope="row" class="p-3 text-left">
                @if($dTick)<label class="flex items-start gap-2"><input type="checkbox" name="fields[]" value="{{ $dField }}" class="mt-1" checked><span>{{ ucfirst(str_replace('_', ' ', $dField)) }}</span></label>
                @else {{ ucfirst(str_replace('_', ' ', $dField)) }} @endif
            </th>
            <td class="p-3">@include('admin.history.value', ['dValue' => $dNow, 'dRaw' => $dRawNeeded])</td>
            <td class="p-3 bg-amber-50">@include('admin.history.value', ['dValue' => $dThen, 'dRaw' => $dRawNeeded])</td>
        </tr>
    @endforeach
    </tbody>
</table></div>
