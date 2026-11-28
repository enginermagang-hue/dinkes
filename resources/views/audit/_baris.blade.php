@if ($daftar->isEmpty())
    <tr>
        <td colspan="6">
            <x-empty-state
                judul="Belum ada catatan audit"
                deskripsi="Aktivitas login dan perubahan data akan muncul di sini."
            />
        </td>
    </tr>
@endif

@foreach ($daftar as $log)
    <tr class="table-row-hover">
        <td class="table-sticky whitespace-nowrap text-xs">
            {{ $log->created_at?->format('d M Y H:i:s') }}
        </td>
        <td class="text-xs">
            @if ($log->user !== null)
                {{ $log->user->name }}
                <span class="block font-mono text-slate-500">{{ $log->user->username }}</span>
            @else
                <span class="text-slate-400">Sistem</span>
            @endif
        </td>
        <td>
            <x-badge :jenis="$log->jenisAksi()">{{ $log->labelAksi() }}</x-badge>
        </td>
        <td class="text-xs">
            {{ $log->entitas }}
            @if ($log->entitas_id !== null)
                <span class="block font-mono text-slate-500">#{{ $log->entitas_id }}</span>
            @endif
        </td>
        <td class="text-xs">{{ $log->ringkasan() }}</td>
        <td class="font-mono text-xs">{{ $log->ip_address ?? '—' }}</td>
    </tr>
@endforeach
