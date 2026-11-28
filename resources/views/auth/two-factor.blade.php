<x-layouts.auth
    judul="{{ $mode === 'setup' ? 'Aktifkan autentikasi dua faktor' : 'Verifikasi kode 2FA' }}"
    deskripsi="{{ $mode === 'setup'
        ? 'Pindai kode di aplikasi authenticator, lalu masukkan enam digit yang tampil.'
        : 'Masukkan enam digit dari aplikasi authenticator Anda.' }}"
>
    @if (session('status'))
        <x-alert jenis="brand" class="mb-4">{{ session('status') }}</x-alert>
    @endif

    <div class="card card-body shadow-sm">
        @if ($mode === 'setup' && $secret !== null)
            <div class="flex flex-col items-center gap-3">
                @if ($qr !== null)
                    <img
                        src="{{ $qr }}"
                        alt="Kode QR untuk aplikasi authenticator"
                        class="h-44 w-44 rounded-lg border border-slate-200 bg-white p-2"
                        width="176"
                        height="176"
                    />
                @endif

                <p class="text-hint text-center">
                    Pindai kode QR dengan aplikasi authenticator, atau masukkan secret manual di bawah.
                </p>
            </div>

            <div class="mt-4">
                <p class="field-label">Secret manual</p>
                <code class="mt-1 block break-all rounded-lg bg-slate-100 px-3 py-2 text-sm">{{ $secret }}</code>
            </div>

            <details class="mt-2">
                <summary class="cursor-pointer text-xs text-slate-500">Tampilkan URI otpauth</summary>
                <p class="field-help mt-1 break-all">{{ $uri }}</p>
            </details>
        @endif

        <form method="POST"
            action="{{ $mode === 'setup' ? route('two-factor.enable') : route('two-factor.verify') }}"
            novalidate>
            @csrf

            <div class="mt-4">
                <x-field
                    name="kode"
                    label="Kode 2FA"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    maxlength="6"
                    autocomplete="one-time-code"
                    autofocus
                    class="text-center tracking-[0.5em]"
                    wajib
                />
            </div>

            <div class="mt-2">
                <p class="text-hint flex items-center gap-1">
                    <i class="ri-time-line icon-xs" aria-hidden="true"></i>
                    Waktu server: <strong>{{ $jamServer }}</strong> — selisih jam perangkat lebih dari
                    90 detik membuat kode 2FA ditolak.
                </p>
            </div>

            <button type="submit" class="btn btn-primary btn-strong btn-md btn-block mt-5">
                {{ $mode === 'setup' ? 'Aktifkan 2FA' : 'Verifikasi' }}
            </button>
        </form>

        @if ($bolehLewati)
            <form method="POST" action="{{ route('two-factor.lewati') }}" class="mt-2">
                @csrf
                <button type="submit" class="btn btn-secondary btn-normal btn-md btn-block">
                    <i class="ri-skip-forward-line icon-sm" aria-hidden="true"></i>
                    Lewati untuk sementara (khusus pengembangan)
                </button>
                <p class="field-help mt-1">
                    Aktivasi ditunda hanya untuk sesi ini. Login berikutnya akan meminta lagi.
                </p>
            </form>
        @endif

        @if ($mode === 'challenge')
            <a href="{{ route('login') }}" class="btn btn-ghost btn-md btn-block mt-2">
                Kembali ke halaman masuk
            </a>
        @endif
    </div>
</x-layouts.auth>
