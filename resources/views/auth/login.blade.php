<x-layouts.auth judul="Masuk ke aplikasi" deskripsi="Gunakan akun yang diberikan administrator.">
    <div class="card card-body shadow-sm">
        <form method="POST" action="{{ route('login.store') }}" novalidate>
            @csrf

            <x-field
                name="username"
                label="Nama pengguna atau email"
                autocomplete="username"
                autofocus
                wajib
            />

            <x-field
                name="password"
                label="Kata sandi"
                type="password"
                autocomplete="current-password"
                class="mt-4"
                wajib
            />

            <div class="mt-4 flex items-center justify-between text-sm">
                <x-checkbox name="remember" label="Ingat perangkat" />
                <span class="text-slate-500">Lupa kata sandi? Hubungi admin</span>
            </div>

            <button type="submit" class="btn btn-primary btn-strong btn-md btn-block mt-5">
                Masuk
            </button>
        </form>

        <div class="mt-5 border-t border-slate-200 pt-4">
            <a href="{{ route('google.redirect') }}" class="btn btn-secondary btn-md btn-block">
                <i class="ri-google-fill icon-sm" aria-hidden="true"></i> Masuk dengan Google
            </a>
            <p class="field-help mt-2">
                Login Google hanya untuk peran non-administrator yang emailnya telah diizinkan
                dan akunnya sudah ditautkan.
            </p>
        </div>
    </div>
</x-layouts.auth>
