<?php

use App\Http\Controllers\Api\PenerimaanController;
use App\Http\Controllers\Api\PengirimanController;
use App\Http\Controllers\Api\StokController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Master\DiagnosaController;
use App\Http\Controllers\Master\FasilitasController;
use App\Http\Controllers\Master\FormulariumController;
use App\Http\Controllers\Master\KategoriObatController;
use App\Http\Controllers\Master\LokasiPenyimpananController;
use App\Http\Controllers\Master\ObatController;
use App\Http\Controllers\Master\SatuanController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\Pengaturan\PengaturanController;
use App\Http\Controllers\Pengguna\AuditLogController;
use App\Http\Controllers\Pengguna\GoogleWhitelistController;
use App\Http\Controllers\Pengguna\PenggunaController;
use App\Http\Controllers\Pengguna\PeranController;
use App\Http\Controllers\Stok\StokController as StokHalamanController;
use App\Models\PeringatanDini;
use App\Models\Stok;
use App\Support\Auth\FasilitasAccess;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $pengguna = request()->user();

    $stokTerlihat = fn () => Stok::query()
        ->whereHas('lokasiPenyimpanan', function ($lokasi) use ($pengguna): void {
            FasilitasAccess::batasi($lokasi, $pengguna, 'fasilitas_id');
        });

    return view('dashboard', [
        'jumlahStok' => $stokTerlihat()->count(),
        'jumlahMenipis' => $stokTerlihat()->menipis()->count(),
        'jumlahPeringatan' => FasilitasAccess::batasi(
            PeringatanDini::query()->belumDitindaklanjuti(),
            $pengguna
        )->count(),
        'jumlahFasilitas' => count(FasilitasAccess::fasilitasTerlihat($pengguna)),
    ]);
})->middleware(['auth', 'pastikan.2fa'])->name('dashboard');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('login.store');
});

/**
 * Rute Google dipakai untuk login (tamu) maupun penautan (pengguna
 * terautentikasi), sehingga tidak dibatasi middleware guest.
 */
Route::get('/auth/google/redirect', [GoogleController::class, 'redirect'])->name('google.redirect');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');

/**
 * Tantangan 2FA berjalan sebelum sesi autentikasi penuh terbentuk,
 * sehingga tidak memakai middleware auth.
 */
Route::get('/two-factor', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
Route::post('/two-factor', [TwoFactorController::class, 'verifikasi'])->name('two-factor.verify');

Route::middleware(['auth', 'pastikan.2fa'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/two-factor/enable', [TwoFactorController::class, 'aktifkan'])->name('two-factor.enable');
    Route::post('/two-factor/lewati', [TwoFactorController::class, 'lewati'])->name('two-factor.lewati');
    Route::post('/two-factor/disable', [TwoFactorController::class, 'nonaktifkan'])->name('two-factor.disable');

    Route::get('/auth/google/link', [GoogleController::class, 'redirect'])->name('google.link');
    Route::delete('/auth/google/link', [GoogleController::class, 'lepasTautan'])->name('google.unlink');
});

/**
 * Master data datar. Penulisan memerlukan izin kelola; pembacaan cukup lihat.
 */
Route::middleware(['auth', 'pastikan.2fa'])
    ->prefix('master')
    ->name('master.')
    ->group(function (): void {
        Route::get('/satuan', [SatuanController::class, 'index'])
            ->middleware('can:obat.lihat')->name('satuan.index');
        Route::post('/satuan', [SatuanController::class, 'store'])
            ->middleware('can:obat.kelola')->name('satuan.store');
        Route::put('/satuan/{satuan}', [SatuanController::class, 'update'])
            ->middleware('can:obat.kelola')->name('satuan.update');
        Route::post('/satuan/{satuan}/toggle', [SatuanController::class, 'toggle'])
            ->middleware('can:obat.kelola')->name('satuan.toggle');

        Route::get('/kategori', [KategoriObatController::class, 'index'])
            ->middleware('can:obat.lihat')->name('kategori.index');
        Route::post('/kategori', [KategoriObatController::class, 'store'])
            ->middleware('can:obat.kelola')->name('kategori.store');
        Route::put('/kategori/{kategoriObat}', [KategoriObatController::class, 'update'])
            ->middleware('can:obat.kelola')->name('kategori.update');
        Route::post('/kategori/{kategoriObat}/toggle', [KategoriObatController::class, 'toggle'])
            ->middleware('can:obat.kelola')->name('kategori.toggle');

        Route::get('/diagnosa', [DiagnosaController::class, 'index'])
            ->middleware('can:obat.lihat')->name('diagnosa.index');
        Route::post('/diagnosa', [DiagnosaController::class, 'store'])
            ->middleware('can:obat.kelola')->name('diagnosa.store');
        Route::put('/diagnosa/{diagnosa}', [DiagnosaController::class, 'update'])
            ->middleware('can:obat.kelola')->name('diagnosa.update');
        Route::post('/diagnosa/{diagnosa}/toggle', [DiagnosaController::class, 'toggle'])
            ->middleware('can:obat.kelola')->name('diagnosa.toggle');

        Route::get('/obat', [ObatController::class, 'index'])
            ->middleware('can:obat.lihat')->name('obat.index');
        Route::post('/obat', [ObatController::class, 'store'])
            ->middleware('can:obat.kelola')->name('obat.store');
        Route::put('/obat/{obat}', [ObatController::class, 'update'])
            ->middleware('can:obat.kelola')->name('obat.update');
        Route::post('/obat/{obat}/toggle', [ObatController::class, 'toggle'])
            ->middleware('can:obat.kelola')->name('obat.toggle');

        Route::get('/fasilitas', [FasilitasController::class, 'index'])
            ->middleware('can:obat.lihat')->name('fasilitas.index');
        Route::post('/fasilitas', [FasilitasController::class, 'store'])
            ->middleware('can:obat.kelola')->name('fasilitas.store');
        Route::put('/fasilitas/{fasilitas}', [FasilitasController::class, 'update'])
            ->middleware('can:obat.kelola')->name('fasilitas.update');
        Route::post('/fasilitas/{fasilitas}/toggle', [FasilitasController::class, 'toggle'])
            ->middleware('can:obat.kelola')->name('fasilitas.toggle');

        Route::get('/lokasi', [LokasiPenyimpananController::class, 'index'])
            ->middleware('can:obat.lihat')->name('lokasi.index');
        Route::post('/lokasi', [LokasiPenyimpananController::class, 'store'])
            ->middleware('can:obat.kelola')->name('lokasi.store');
        Route::put('/lokasi/{lokasiPenyimpanan}', [LokasiPenyimpananController::class, 'update'])
            ->middleware('can:obat.kelola')->name('lokasi.update');
        Route::post('/lokasi/{lokasiPenyimpanan}/toggle', [LokasiPenyimpananController::class, 'toggle'])
            ->middleware('can:obat.kelola')->name('lokasi.toggle');

        Route::get('/formularium', [FormulariumController::class, 'index'])
            ->middleware('can:obat.lihat')->name('formularium.index');
        Route::post('/formularium', [FormulariumController::class, 'store'])
            ->middleware('can:obat.kelola')->name('formularium.store');
        Route::put('/formularium/{formularium}', [FormulariumController::class, 'update'])
            ->middleware('can:obat.kelola')->name('formularium.update');
        Route::post('/formularium/{formularium}/toggle', [FormulariumController::class, 'toggle'])
            ->middleware('can:obat.kelola')->name('formularium.toggle');
        Route::get('/formularium/{formularium}/item', [FormulariumController::class, 'kelola'])
            ->middleware('can:obat.lihat')->name('formularium.kelola');
        Route::post('/formularium/{formularium}/item', [FormulariumController::class, 'tambahItem'])
            ->middleware('can:obat.kelola')->name('formularium.tambah-item');
        Route::delete('/formularium/{formularium}/item/{item}', [FormulariumController::class, 'hapusItem'])
            ->middleware('can:obat.kelola')->name('formularium.hapus-item');

        Route::get('/supplier', [SupplierController::class, 'index'])
            ->middleware('can:obat.lihat')->name('supplier.index');
        Route::post('/supplier', [SupplierController::class, 'store'])
            ->middleware('can:obat.kelola')->name('supplier.store');
        Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])
            ->middleware('can:obat.kelola')->name('supplier.update');
        Route::post('/supplier/{supplier}/toggle', [SupplierController::class, 'toggle'])
            ->middleware('can:obat.kelola')->name('supplier.toggle');
    });

/**
 * Manajemen pengguna: akun, peran, penugasan fasilitas, dan whitelist
 * Google. Penulisan hanya untuk Administrator Dinas.
 */
Route::middleware(['auth', 'pastikan.2fa'])
    ->prefix('pengguna')
    ->name('pengguna.')
    ->group(function (): void {
        Route::get('/', [PenggunaController::class, 'index'])
            ->middleware('can:pengguna.lihat')->name('index');
        Route::get('/tambah', [PenggunaController::class, 'create'])
            ->middleware('can:pengguna.kelola')->name('create');
        Route::post('/', [PenggunaController::class, 'store'])
            ->middleware('can:pengguna.kelola')->name('store');

        Route::get('/peran', [PeranController::class, 'index'])
            ->middleware('can:pengguna.lihat')->name('peran');

        Route::get('/whitelist', [GoogleWhitelistController::class, 'index'])
            ->middleware('can:pengguna.kelola')->name('whitelist');
        Route::post('/whitelist', [GoogleWhitelistController::class, 'store'])
            ->middleware('can:pengguna.kelola')->name('whitelist.store');
        Route::post('/whitelist/{whitelist}/toggle', [GoogleWhitelistController::class, 'toggle'])
            ->middleware('can:pengguna.kelola')->name('whitelist.toggle');
        Route::delete('/whitelist/{whitelist}', [GoogleWhitelistController::class, 'destroy'])
            ->middleware('can:pengguna.kelola')->name('whitelist.destroy');

        Route::get('/{pengguna}', [PenggunaController::class, 'show'])
            ->middleware('can:pengguna.lihat')->name('show');
        Route::get('/{pengguna}/ubah', [PenggunaController::class, 'edit'])
            ->middleware('can:pengguna.kelola')->name('edit');
        Route::put('/{pengguna}', [PenggunaController::class, 'update'])
            ->middleware('can:pengguna.kelola')->name('update');
        Route::post('/{pengguna}/status', [PenggunaController::class, 'ubahStatus'])
            ->middleware('can:pengguna.kelola')->name('status');
        Route::post('/{pengguna}/reset-2fa', [PenggunaController::class, 'resetDuaFaktor'])
            ->middleware('can:pengguna.kelola')->name('reset-2fa');
        Route::delete('/{pengguna}/google', [PenggunaController::class, 'putuskanGoogle'])
            ->middleware('can:pengguna.kelola')->name('google.putuskan');
    });

/**
 * Audit log append-only: filter, baca, dan unduh CSV.
 */
Route::middleware(['auth', 'pastikan.2fa'])
    ->prefix('audit')
    ->name('audit.')
    ->group(function (): void {
        Route::get('/', [AuditLogController::class, 'index'])
            ->middleware('can:audit.lihat')->name('index');
        Route::get('/unduh', [AuditLogController::class, 'unduh'])
            ->middleware(['can:audit.lihat', 'can:laporan.ekspor'])->name('unduh');
    });

/**
 * Pengaturan global aplikasi.
 */
Route::middleware(['auth', 'pastikan.2fa'])
    ->prefix('pengaturan')
    ->name('pengaturan.')
    ->group(function (): void {
        Route::get('/', [PengaturanController::class, 'index'])
            ->middleware('can:pengaturan.kelola')->name('index');
        Route::put('/', [PengaturanController::class, 'update'])
            ->middleware('can:pengaturan.kelola')->name('update');
    });

/**
 * Persediaan: saldo, kartu stok, dan batch mendekati kedaluwarsa.
 * Formulir mutasi memakai endpoint internal /api/stok/mutasi.
 */
Route::middleware(['auth', 'pastikan.2fa'])
    ->prefix('stok')
    ->name('stok.')
    ->group(function (): void {
        Route::get('/', [StokHalamanController::class, 'index'])
            ->middleware('can:stok.lihat')->name('index');
        Route::get('/{stok}/kartu', [StokHalamanController::class, 'kartu'])
            ->middleware('can:stok.lihat')->name('kartu');
    });

/**
 * Endpoint API internal untuk konsumsi AJAX (sesi + CSRF, sesuai
 * TECH-STACK bagian 2.2). Mutasi wajib menyertakan header Idempotency-Key.
 */
Route::middleware(['auth', 'pastikan.2fa', 'idempoten'])
    ->prefix('api')
    ->name('api.')
    ->group(function (): void {
        Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
        Route::get('/stok/{stok}/riwayat', [StokController::class, 'riwayat'])->name('stok.riwayat');
        Route::post('/stok/mutasi', [StokController::class, 'mutasi'])->name('stok.mutasi');

        Route::get('/penerimaan', [PenerimaanController::class, 'index'])->name('penerimaan.index');
        Route::get('/penerimaan/{penerimaan}', [PenerimaanController::class, 'show'])->name('penerimaan.show');
        Route::post('/penerimaan/{penerimaan}/terima', [PenerimaanController::class, 'store'])->name('penerimaan.terima');

        Route::get('/pengiriman', [PengirimanController::class, 'index'])->name('pengiriman.index');
        Route::get('/pengiriman/{pengiriman}', [PengirimanController::class, 'show'])->name('pengiriman.show');
        Route::post('/pengiriman/{pengiriman}/kirim', [PengirimanController::class, 'kirim'])->name('pengiriman.kirim');
        Route::post('/pengiriman/{pengiriman}/terima', [PengirimanController::class, 'terima'])->name('pengiriman.terima');
    });
