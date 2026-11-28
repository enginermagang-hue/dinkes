@foreach ($daftar as $item)
    <tr class="table-row-hover">
        <td class="table-sticky font-medium">{{ $labelPeran[$item->name] ?? $item->name }}</td>
        <td class="font-mono text-xs">{{ $item->name }}</td>
        <td class="text-xs">{{ $cakupanPeran[$item->name] ?? '—' }}</td>
        <td class="num">{{ $item->users_count }}</td>
        <td class="num">{{ $item->permissions_count }}</td>
        <td class="num">
            <a
                href="{{ route('pengguna.peran', ['peran' => $item->name]) }}#hak-akses"
                class="btn btn-outline btn-2xs"
            >
                Hak akses
            </a>
        </td>
    </tr>
@endforeach
