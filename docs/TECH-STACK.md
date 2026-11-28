# Tech Stack - Sistem Manajemen Stok Obat dan BMHP Daerah

| Atribut        | Nilai                                        |
| -------------- | -------------------------------------------- |
| Versi Dokumen  | 1.19 (Draft)                                 |
| Status         | Untuk direview                               |
| Pemilik Teknis | Tim Pengembangan                             |
| Tanggal        | 29 November 2026                             |
| PRD Rujukan    | `docs/PRD.md` versi 1.8                      |
| Target Pembaca | Developer, Tech Lead, DevOps, Auditor Teknis |

Dokumen ini melengkapi `docs/PRD.md` dengan keputusan teknis, struktur kode, dan panduan
implementasi. Kebutuhan bisnis dan fungsional tetap merujuk pada PRD agar tidak terjadi
duplikasi sumber kebenaran.

---

## 1. Ringkasan Stack

| Layer             | Teknologi       | Versi  | Fungsi                      |
| ----------------- | --------------- | ------ | --------------------------- |
| Backend framework | Laravel         | 13.x   | Routing, ORM, validasi, API |
| Bahasa backend    | PHP             | 8.4+   | Logika aplikasi             |
| Templating        | Blade           | bawaan | Rendering halaman server    |
| Interaktivitas    | Alpine.js       | 3.x    | Komponen reaktif ringan     |
| HTTP client       | Axios           | 1.x    | Permintaan AJAX             |
| Styling           | Tailwind CSS    | 4.x    | Utility-first CSS           |
| Build tool        | Vite            | 7.x    | Bundling aset dan HMR       |
| Database dev      | SQLite          | 3.x    | Pengembangan dan pengujian  |
| Database produksi | MySQL           | 8.x    | Penyimpanan data produksi   |
| Real-time         | Laravel Reverb  | 1.x    | WebSocket untuk notifikasi  |
| Antrian           | Database, Redis | -      | Pekerjaan latar belakang    |
| Prediksi          | Statistik PHP   | -      | ROP dinamis dan forecasting |

---

## 2. Arsitektur Aplikasi

### 2.1 Arsitektur Aplikasi

```mermaid
flowchart TD
    BROWSER["Browser<br/>Blade + Alpine.js + Tailwind"] -->|"HTTP dan AJAX"| WEB["Laravel Web Routes"]
    BROWSER <-->|"WebSocket"| REVERB["Laravel Reverb"]
    WEB --> CTRL["Controller"]
    CTRL --> SVC["Service Layer"]
    SVC --> MODEL["Eloquent Model"]
    MODEL --> DB[("MySQL Produksi<br/>SQLite Pengembangan")]
    SVC --> QUEUE["Queue Worker"]
    QUEUE --> MODEL
    SVC --> REVERB
    SVC --> AUDIT["Audit Log"]
```

![Arsitektur Aplikasi](./diagrams/2-1-arsitektur-aplikasi.png)

### 2.2 Prinsip Teknis

1. Blade menangani rendering halaman, sedangkan Alpine menangani interaksi lokal.
2. Seluruh mutasi data melalui endpoint API dan divalidasi di server.
3. Logika bisnis ditempatkan pada service layer, bukan pada controller atau model.
4. Setiap mutasi stok dan anggaran wajib menghasilkan audit log.
5. Endpoint bersifat idempoten untuk penerimaan, distribusi, dan penyesuaian stok.
6. Aplikasi harus tetap dapat digunakan pada koneksi lambat dengan pemuatan bertahap.

### 2.3 Mode Luring dan Sinkronisasi

- Frontend menyimpan antrean transaksi di IndexedDB saat koneksi terputus.
- Setiap transaksi memiliki `client_uuid` dan `Idempotency-Key` untuk mencegah duplikasi.
- Sinkronisasi memakai endpoint `/sync/push`, `/sync/pull`, dan `/sync/status`.
- Konflik diselesaikan secara server-authoritative; transaksi yang ditolak masuk daftar
  gagal dan dapat diperbaiki pengguna.
- Antrean dibatasi 500 transaksi per perangkat dan disimpan terenkripsi.

---

## 3. Backend

### 3.1 Framework dan Bahasa

- Laravel 13.x dengan struktur aplikasi ramping bawaan.
- PHP 8.4 atau lebih baru untuk dukungan tipe dan performa.
- Composer sebagai manajer dependensi.
- Eloquent ORM untuk akses basis data.
- Form Request untuk validasi terpusat.

### 3.2 Paket Backend

Status: seluruh paket non-opsional sudah terpasang per 27 November 2026.

| Paket                       | Versi terpasang | Fungsi                                |
| --------------------------- | --------------- | ------------------------------------- |
| `spatie/laravel-permission` | 8.x             | Manajemen peran dan hak akses (RBAC)  |
| `laravel/reverb`            | 1.x             | Server WebSocket real-time            |
| `maatwebsite/excel`         | 4.x             | Impor dan ekspor laporan Excel        |
| `barryvdh/laravel-dompdf`   | 3.x             | Pembuatan PDF laporan dan BAST        |
| `milon/barcode`             | 13.x            | Pembuatan barcode label obat          |
| `laravel/telescope`         | 5.x (dev)       | Debugging request dan query (dev)     |
| `phpunit/phpunit`           | 12.x (dev)      | Framework pengujian (dev)             |
| `laravel/pint`              | 1.x (dev)       | Perapian gaya kode PHP (dev)          |
| `rubix/ml`                  | - (opsional)    | Algoritma ML ringan di PHP (opsional) |
| `guzzlehttp/guzzle`         | 8.x             | Klien HTTP untuk integrasi eksternal  |
| `league/csv`                | 9.x             | Ekspor dan validasi CSV untuk SIPNAP  |

### 3.3 Struktur Folder Backend

Status per 29 November 2026: seluruh skema (56 tabel), 51 model Eloquent, 51 factory,
dan 6 seeder sudah tersedia. Model memakai atribut Laravel 13 (`#[Table]`,
`#[Fillable]`, `#[Scope]`), menyediakan scope baca seperti `aktif()` dan konstanta
nilai enum sesuai `docs/DATA-MODEL.md`.

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Api/                # Endpoint JSON untuk AJAX
│   │   └── Web/                # Controller pengembali Blade
│   ├── Middleware/             # Otorisasi dan audit
│   └── Requests/               # Validasi form
├── Models/                     # Model Eloquent
├── Services/                   # Logika bisnis
├── Observers/                  # Pemicu audit log
├── Events/                     # Event broadcast
├── Listeners/                  # Penanganan event
└── Policies/                   # Aturan otorisasi per entitas
```

### 3.4 Pembagian Tanggung Jawab

| Lapisan    | Tanggung Jawab                                                |
| ---------- | ------------------------------------------------------------- |
| Controller | Menerima permintaan, memanggil service, mengembalikan respons |
| Service    | Aturan bisnis, transaksi basis data, koordinasi               |
| Model      | Relasi, scope query, kast atribut                             |
| Observer   | Audit log dan efek samping model                              |
| Policy     | Keputusan otorisasi per aksi dan per fasilitas                |

Status service layer per 28 November 2026:

| Service                  | Tanggung jawab                                                              |
| ------------------------ | --------------------------------------------------------------------------- |
| `StokService`            | Satu-satunya pintu mutasi stok; ledger append-only, alokasi FEFO, audit log |
| `PenerimaanService`      | Penerimaan PO: batch baru, stok masuk, akumulasi diterima, status PO        |
| `PengirimanService`      | Kirim (stok asal turun) dan terima (stok tujuan naik), deteksi selisih      |
| `AnggaranService`        | Komitmen, realisasi, realokasi dengan penjagaan sisa pagu                   |
| `PrediksiService`        | Exponential smoothing, MAE/MAPE, ROP, peringatan dini (`prediksi:jalankan`) |
| `PengaturanService`      | Nilai global aplikasi; page length tabel, fallback, dan audit log           |
| `AuthService`            | Kredensial, penguncian akun, jejak audit login                              |
| `GoogleAuthService`      | OAuth Google, whitelist, penautan akun                                      |
| `PenggunaService`        | Akun, peran, penugasan fasilitas, status, 2FA, dan tautan Google            |
| `GoogleWhitelistService` | Whitelist email Google dan penolakan email administrator                    |

Endpoint API internal (sesi + CSRF, wajib `Idempotency-Key` untuk mutasi):

| Metode | Endpoint                      | Izin                |
| ------ | ----------------------------- | ------------------- |
| GET    | `/api/stok`                   | `stok.lihat`        |
| GET    | `/api/stok/{stok}/riwayat`    | `stok.lihat`        |
| POST   | `/api/stok/mutasi`            | `stok.mutasi`       |
| GET    | `/api/penerimaan`             | `pengadaan.lihat`   |
| POST   | `/api/penerimaan/{id}/terima` | `pengadaan.kelola`  |
| GET    | `/api/pengiriman`             | `distribusi.lihat`  |
| POST   | `/api/pengiriman/{id}/kirim`  | `distribusi.kelola` |
| POST   | `/api/pengiriman/{id}/terima` | `distribusi.kelola` |

Middleware `idempoten` menyimpan respons per `Idempotency-Key` selama 24 jam sehingga
pengiriman ulang tidak menduplikasi mutasi.

---

## 4. Frontend

### 4.1 Teknologi Frontend

| Teknologi    | Versi  | Fungsi                                  |
| ------------ | ------ | --------------------------------------- |
| Blade        | bawaan | Layout, partial, dan komponen server    |
| Alpine.js    | 3.x    | State lokal, modal, dropdown, dan tabel |
| Axios        | 1.x    | Permintaan AJAX dengan token CSRF       |
| Tailwind CSS | 4.x    | Styling konsisten dan responsif         |
| Remix Icon   | 4.x    | Ikon outline dan fill, dibundel lokal   |
| Tom Select   | 2.x    | Select interaktif selaras `.field`      |
| Vite         | 7.x    | Bundling aset dan hot reload            |
| Chart.js     | 4.x    | Grafik dashboard dan laporan            |
| Flatpickr    | 4.x    | Pemilih tanggal kedaluwarsa             |
| SweetAlert2  | 11.x   | Notifikasi dan konfirmasi               |
| Quagga2      | 1.x    | Pemindaian barcode melalui kamera       |

### 4.2 Pola Komponen Alpine

```javascript
// resources/js/components/stock-table.js
export default function stockTable(lokasiId) {
  return {
    items: [],
    loading: false,
    search: '',

    async init() {
      await this.load()
    },

    async load() {
      this.loading = true
      try {
        const { data } = await window.axios.get(`/api/lokasi/${lokasiId}/stok`, {
          params: { search: this.search },
        })
        this.items = data.data
      } finally {
        this.loading = false
      }
    },
  }
}
```

### 4.3 Konfigurasi Axios

```javascript
// resources/js/bootstrap.js
import axios from 'axios'

window.axios = axios
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'
window.axios.defaults.withCredentials = true

window.axios.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      window.location.href = '/login'
    }
    return Promise.reject(error)
  }
)
```

### 4.4 Struktur Folder Frontend

Status per 28 November 2026: fondasi antarmuka siap — layout aplikasi dan auth, komponen
formulir, serta notifikasi. Halaman modul dibangun bertahap memakai komponen yang sama.

| Komponen                 | Kegunaan                                                                                                                                                                |
| ------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `x-layouts.app`          | Sidebar (menu mengikuti izin), topbar, area konten, toast                                                                                                               |
| `x-layouts.auth`         | Panel brand + slot formulir untuk login dan 2FA                                                                                                                         |
| `x-field`                | Input berlabel, hint/error, toggle kata sandi, varian status                                                                                                            |
| `x-textarea`, `x-select` | Textarea dan select (opsional Tom Select)                                                                                                                               |
| `x-checkbox`, `x-switch` | Checkbox dan switch dengan varian ukuran/warna                                                                                                                          |
| `x-radio-group`          | Grup radio dengan label dan pesan galat                                                                                                                                 |
| `x-alert`                | Alert varian brand/success/warning/danger, dukungan gelap                                                                                                               |
| `x-searchbox`            | Pencarian: input + ikon, debounce 400 ms, tanpa label/tombol                                                                                                            |
| `x-card`                 | Kartu dengan slot aksi (header) dan kaki (footer)                                                                                                                       |
| `x-table`                | Tabel: `table-head` pada `<table>`, `table-rows`, slot `kepala`/`kaki`, mode `bingkai` (kartu full-bleed), `padat`/`longgar`, `kosong` → empty state, skeleton otomatis |
| `x-table-skeleton`       | Skeleton tabel: jumlah kolom dari `<th>` header, jumlah baris mengikuti page length                                                                                     |
| `x-badge`                | Badge varian neutral/brand/success/warning/danger + ikon                                                                                                                |
| `x-kpi`                  | Kartu KPI: nilai, keterangan, tren, ikon, progres                                                                                                                       |
| `x-pagination`           | Navigasi halaman; prev/next ikon Remix + `aria-label`, angka tetap teks                                                                                                 |
| `x-empty-state`          | Keadaan kosong dengan judul, deskripsi, dan aksi                                                                                                                        |
| `x-modal`                | Dialog Alpine (`buka-modal`/`tutup-modal` + Escape)                                                                                                                     |
| `x-spinner`              | Indikator muat dengan varian ukuran                                                                                                                                     |
| `x-skeleton`             | Placeholder pemuatan non-tabel                                                                                                                                          |
| `x-progress`             | Batang progres dengan label opsional                                                                                                                                    |

Interaksi lokal memakai Alpine (`resources/js/components/`): `app-shell` (sidebar mobile
dan mode mini), `toast-stack` (notifikasi, dipicu event `notify`), `tom-select-field`,
`tabel-ajax` (cari/pagination tanpa reload) dan `form-ajax` (simpan/ubah/toggle via AJAX
dengan spinner dan status disabled).
Varian gelap diaktifkan dengan class `dark-surface` pada kontainer.

Menu sidebar didefinisikan di `resources/views/components/layouts/nav.php` dan dikelompokkan
per modul: Persediaan, Master Data, Pengadaan, Distribusi, Perencanaan, Administrasi.
Item hanya tampil bila pengguna memiliki izin terkait (mis. `audit.lihat`).

Catatan aset ikon: `resources/css/vendor/remixicon.css` merujuk `./fonts/remixicon.woff2`
secara relatif. Berkas font harus ada di dua tempat:

- `resources/css/vendor/fonts/` — di-resolve dan di-hash Vite ke `public/build/assets/`.
- `docs/mockup/assets/fonts/` — dipakai `docs/mockup/assets/mockup.css` yang dibangun
  Tailwind CLI tanpa penulisan ulang URL.

`tests/Feature/AsetStatisTest.php` menjaga keberadaan berkas tersebut.

```text
resources/
├── js/
│   ├── app.js                  # Inisialisasi Alpine dan Tom Select
│   ├── bootstrap.js            # Konfigurasi Axios
│   └── components/             # Komponen Alpine (app-shell, toast-stack)
├── css/
│   ├── app.css                 # Impor Tailwind dan komponen semantik
│   └── vendor/                 # CSS vendor (remixicon, flatpickr, tom-select)
└── views/
    ├── layouts/                # Layout utama dan auth
    ├── auth/                   # Login dan 2FA
    ├── components/             # Komponen Blade (x-*)
    ├── master/                 # Satuan, kategori, diagnosa, supplier
    └── dashboard.blade.php
```

### 4.5 Halaman Tersedia

| Halaman               | Rute                  | Izin                | Status  |
| --------------------- | --------------------- | ------------------- | ------- |
| Dashboard             | `/`                   | terautentikasi      | Selesai |
| Master: Satuan        | `/master/satuan`      | `obat.lihat`        | Selesai |
| Master: Kategori Obat | `/master/kategori`    | `obat.lihat`        | Selesai |
| Master: Diagnosa      | `/master/diagnosa`    | `obat.lihat`        | Selesai |
| Master: Supplier      | `/master/supplier`    | `obat.lihat`        | Selesai |
| Master: Obat dan BMHP | `/master/obat`        | `obat.lihat`        | Selesai |
| Master: Fasilitas     | `/master/fasilitas`   | `obat.lihat`        | Selesai |
| Master: Lokasi        | `/master/lokasi`      | `obat.lihat`        | Selesai |
| Master: Formularium   | `/master/formularium` | `obat.lihat`        | Selesai |
| Stok dan Mutasi       | `/stok`               | `stok.lihat`        | Selesai |
| Pengguna              | `/pengguna`           | `pengguna.lihat`    | Selesai |
| Peran dan Hak Akses   | `/pengguna/peran`     | `pengguna.lihat`    | Selesai |
| Google Whitelist      | `/pengguna/whitelist` | `pengguna.kelola`   | Selesai |
| Audit Log             | `/audit`              | `audit.lihat`       | Selesai |
| Pengaturan            | `/pengaturan`         | `pengaturan.kelola` | Selesai |

Halaman master memakai pola CRUD klasik (form POST + redirect), pencarian lintas kolom
via `DatabaseCompat::likeSearch`, dan penonaktifan dijaga: master yang masih dipakai
transaksi tidak dapat dinonaktifkan. Penulisan memerlukan izin `obat.kelola`.

Tabel mengikuti `docs/mockup/components/data.html`: class `table-head` menempel pada
`<table>` (bukan `<thead>`) karena selektor CSS berbunyi `.table-head thead`, `tbody`
memakai `table-rows`, baris memakai `table-row-hover`, dan bingkai kartu memakai
header/footer `px-5 py-3`. Kontrak ini dikunci `tests/Feature/KontrakMarkupCssTest.php`.

### 4.6 Pengaturan Global Tabel

Jumlah baris per halaman seluruh tabel daftar diatur secara global oleh Administrator
Dinas melalui halaman `/pengaturan`.

- Nilai disimpan pada tabel `pengaturan` dengan kunci `tabel.per_halaman`.
- Default 10 baris, rentang valid 5–100, dan nilai di luar rentang di-clamp oleh
  `PengaturanService`.
- Semua controller daftar memanggil helper `perHalaman()` dari base controller, sehingga
  `paginate()` tidak lagi memakai angka tetap.
- `x-table` mengirim `:baris="$daftar->perPage()"` ke `x-table-skeleton`; jumlah kolom
  skeleton diturunkan dari jumlah `<th>` pada slot `kepala`.
- Perubahan pengaturan dicatat pada audit log dengan entitas `pengaturan`.
- Izin `pengaturan.kelola` hanya diberikan kepada `ADMIN_DINKES` melalui `PeranSeeder`.

---

## 5. Komunikasi Real-time

### 5.1 Laravel Reverb

- Reverb dijalankan sebagai proses terpisah dan terhubung ke Laravel melalui broadcasting.
- Kanal privat dipakai per fasilitas agar data tidak bocor antar fasilitas.
- Event utama meliputi stok kritis, kedaluwarsa mendekat, dan penerimaan barang.
- Klien berlangganan kanal hanya setelah lolos otorisasi kanal.

### 5.2 Alur Notifikasi Real-time

```mermaid
sequenceDiagram
    participant S as Service Stok
    participant E as Event Broadcast
    participant R as Reverb
    participant B as Browser Alpine

    S->>S: Mutasi stok tersimpan
    S->>E: Kirim event StokKritis
    E->>R: Siarkan ke kanal fasilitas
    R-->>B: Terima pesan WebSocket
    B->>B: Tampilkan notifikasi dan muat ulang tabel
```

![Alur Notifikasi Real-time](./diagrams/5-2-alur-notifikasi-real-time.png)

### 5.3 Contoh Implementasi

```php
// app/Events/StokKritis.php
class StokKritis implements ShouldBroadcast
{
    public function __construct(
        public int $lokasiId,
        public string $namaObat,
        public int $jumlah,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("fasilitas.{$this->lokasiId}")];
    }
}
```

```javascript
// Langganan kanal pada komponen Alpine
window.Echo.private(`fasilitas.${lokasiId}`).listen('StokKritis', (event) => {
  window.Swal.fire({
    icon: 'warning',
    title: 'Stok kritis',
    text: `${event.namaObat} tersisa ${event.jumlah}`,
  })
})
```

---

## 6. Database

### 6.1 Lingkungan Database

| Lingkungan   | Koneksi | Catatan                                   |
| ------------ | ------- | ----------------------------------------- |
| Pengembangan | SQLite  | Berkas tunggal, mudah direset             |
| Pengujian    | SQLite  | Basis data dalam memori untuk kecepatan   |
| Produksi     | MySQL 8 | Dukungan transaksi, indeks, dan replikasi |

### 6.2 Konvensi Skema

1. Nama tabel menggunakan bentuk jamak dan bahasa Indonesia yang konsisten.
2. Setiap tabel memiliki primary key `id` dan timestamps bawaan Laravel.
3. Foreign key menggunakan sufiks `_id` dan dilengkapi indeks.
4. Nilai uang disimpan sebagai `decimal(18,2)` dan harga satuan `decimal(15,2)`,
   mengikuti `docs/DATA-MODEL.md`.
5. Penghapusan master data menggunakan kolom `aktif`, bukan hard delete.
6. Nomor dokumen unik diberi indeks unik untuk mencegah duplikasi.
7. Pengaturan global disimpan pada tabel `pengaturan` sebagai pasangan `kunci`-`nilai`.

### 6.3 Contoh Migrasi

```php
// database/migrations/xxxx_create_lokasi_penyimpanan_table.php
Schema::create('lokasi_penyimpanan', function (Blueprint $table) {
    $table->id();
    $table->foreignId('fasilitas_id')->constrained('fasilitas');
    $table->string('nama');
    $table->enum('jenis', ['gudang', 'ruang_obat', 'instalasi_farmasi']);
    $table->string('zona')->nullable();
    $table->string('suhu')->nullable();
    $table->boolean('aktif')->default(true);
    $table->timestamps();

    $table->index(['fasilitas_id', 'jenis']);
});
```

### 6.4 Strategi Seeder dan Factory

- Seeder peran dijalankan pertama agar RBAC siap sebelum data lain.
- Seeder fasilitas dan lokasi penyimpanan menyediakan data dasar.
- Factory dipakai untuk data uji dengan relasi yang konsisten.
- Data contoh tidak pernah dijalankan pada lingkungan produksi.

Status per 29 November 2026: `PeranSeeder` (15 peran, 16 izin inti via Spatie),
`PengaturanSeeder` (page length awal 10), `MasterDataSeeder` (satuan, kategori obat,
hierarki dinas → puskesmas → pustu, lokasi penyimpanan, formularium), `PenggunaSeeder`
(5 akun contoh), dan `StokSeeder` (stok + batch contoh, dilewati di produksi) tersedia
dan idempoten (`firstOrCreate`/`updateOrCreate`). Factory tersedia untuk 51 model.

### 6.5 Kompatibilitas SQLite–MySQL

Pengembangan dan pengujian memakai SQLite, produksi memakai MySQL 8. Seluruh kode
query wajib portabel ke kedua database dengan aturan berikut.

1. Utamakan Eloquent dan query builder standar; Laravel menerjemahkannya ke kedua
   dialek secara otomatis.
2. Pola yang dialeknya berbeda (potong tanggal, `GROUP_CONCAT`, pencarian teks,
   ekstraksi JSON) wajib lewat `App\Support\Database\DatabaseCompat`. Dilarang
   menulis `DB::raw()` dengan sintaks spesifik satu database langsung di service,
   controller, atau model.
3. Klausa `ESCAPE` pada `LIKE` ditulis eksplisit karena SQLite tidak mengenal
   backslash sebagai escape bawaan (MySQL iya).
4. Migrasi dilarang memakai `DB::statement` mentah kecuali dibungkus cek driver
   via `DatabaseCompat::isMysql()` / `isSqlite()`. Index fulltext hanya dipasang
   pada MySQL (`if (DatabaseCompat::isMysql())`).
5. `lockForUpdate()` boleh dipakai; di SQLite ia menjadi no-op yang aman.
6. Setiap helper baru di `DatabaseCompat` wajib disertai test di
   `tests/Unit/DatabaseCompatTest.php` yang membuktikan hasil benar di SQLite.
7. Batasan yang disadari: cabang MySQL dari helper belum terverifikasi eksekusinya
   karena database MySQL belum tersedia. Smoke test di MySQL (via Laragon atau
   staging) adalah syarat go-live, bukan opsional.

---

## 7. Prediksi dan Kecerdasan Buatan

Modul prediksi mengikuti kebutuhan PRD bagian 8.10. Implementasi versi awal memakai metode
statistik ringan agar tidak menambah ketergantungan layanan eksternal dan tetap berjalan
pada infrastruktur daerah.

### 7.1 Pendekatan Implementasi

1. Prediksi dijalankan sebagai scheduled job bulanan, bukan pada request pengguna.
2. Perhitungan memakai data agregat pemakaian, bukan data pasien.
3. Algoritma versi awal ditulis pada service layer PHP agar mudah diuji.
4. Hasil prediksi disimpan pada tabel `prediksi_kebutuhan` dan `peringatan_dini`.
5. Dashboard membaca hasil tersimpan sehingga tetap cepat tanpa menghitung ulang.
6. Evaluasi akurasi memakai MAE dan MAPE per item per fasilitas.

### 7.2 Pilihan Teknologi Prediksi

| Kebutuhan              | Teknologi                      | Catatan                    |
| ---------------------- | ------------------------------ | -------------------------- |
| Prediksi kebutuhan     | Exponential smoothing di PHP   | Cukup untuk MVP            |
| Analisis tren musiman  | Dekomposisi deret waktu di PHP | Data minimal 12 bulan      |
| Deteksi anomali        | Z-score dan IQR                | Tanpa dependensi tambahan  |
| Skor risiko kekosongan | Risk scoring berbasis aturan   | Dapat dikalibrasi          |
| Model lanjutan         | Python worker (opsional)       | ARIMA atau Prophet, fase 2 |
| Penjadwalan pelatihan  | Laravel Queue                  | Di luar jam sibuk          |

Paket `rubix/ml` dapat dipakai bila ingin algoritma siap pakai di PHP, tetapi bukan
kebutuhan wajib untuk MVP.

### 7.3 Alur Eksekusi Prediksi

```mermaid
sequenceDiagram
    participant SCH as Scheduler
    participant JOB as Job Prediksi
    participant SVC as PrediksiService
    participant DB as Database
    participant UI as Dashboard

    SCH->>JOB: Jalankan terjadwal bulanan
    JOB->>DB: Ambil riwayat konsumsi 24 bulan
    DB-->>JOB: Data agregat pemakaian
    JOB->>SVC: Hitung tren, prediksi, dan risiko
    SVC-->>JOB: Hasil prediksi dan peringatan
    JOB->>DB: Simpan prediksi dan peringatan dini
    DB-->>UI: Sajikan hasil melalui API
```

![Alur Eksekusi Prediksi](./diagrams/7-3-alur-eksekusi-prediksi.png)

### 7.4 Batasan dan Pertimbangan

- Prediksi dinonaktifkan otomatis bila riwayat data kurang dari 12 bulan.
- Proses dijadwalkan dini hari agar tidak mengganggu jam pelayanan.
- Hasil dengan confidence di bawah 60 persen ditandai sebagai estimasi rendah.
- Koreksi apoteker disimpan terpisah sebagai umpan balik evaluasi model.
- Model tidak dilatih ulang setiap request, cukup bulanan atau saat pola berubah.
- Bila kelak dibutuhkan model kompleks, worker Python berkomunikasi via antrean internal.

---

## 8. Keamanan

### 8.1 Autentikasi dan Otorisasi

- Autentikasi kustom sesuai PRD bagian 8.9, termasuk 2FA dan Google OAuth.
- Otorisasi memakai kombinasi Spatie Permission dan Policy per entitas.
- Setiap pengguna dibatasi pada fasilitas yang ditugaskan.
- Peran Dinas memiliki akses lintas fasilitas sesuai kewenangan.

Status implementasi per 28 November 2026:

| Bagian            | Implementasi                                                                     |
| ----------------- | -------------------------------------------------------------------------------- |
| Login kata sandi  | `POST /login` menerima nama pengguna atau email, audit setiap percobaan          |
| Penguncian akun   | Lima percobaan gagal per identitas + IP, jeda 15 menit (`AuthService`)           |
| 2FA TOTP          | `App\Support\Auth\Totp` (RFC 6238) tanpa dependensi, secret terenkripsi di kolom |
| QR aktivasi 2FA   | `App\Support\Auth\QrUri` via `milon/barcode` (QRCODE,H + quiet zone 4 modul)     |
| Aktivasi 2FA      | `/two-factor/setup` lalu `/two-factor/enable`, wajib untuk tiga peran tertentu   |
| Google OAuth      | `GoogleAuthService` via Guzzle; whitelist, penautan manual, blokir peran admin   |
| Peran baku        | 15 peran PRD 8.9.7 dengan peta izin pada `PeranSeeder`                           |
| Pengaturan global | Tabel `pengaturan`; page length 5–100 (default 10), izin `pengaturan.kelola`     |
| Policy            | `BasePolicy` + policy Obat, Stok, Permintaan, LPLPO, PO, Pengguna                |
| Batas fasilitas   | `FasilitasAccess` dan middleware `pastikan.fasilitas`                            |
| Middleware 2FA    | `pastikan.2fa` memaksa aktivasi bagi peran wajib yang belum mendaftar            |
| Lewati 2FA (dev)  | `POST /two-factor/lewati` — hanya `local`/`testing`, flag sesi sekali pakai      |

Catatan: autentikasi saat ini berbasis sesi untuk antarmuka Blade. Token Bearer pada
`docs/API-CONTRACT.md` berlaku untuk klien API dan akan ditambahkan pada fase API.

Peloncatan aktivasi 2FA hanya tersedia di `local` dan `testing`. Di staging/produksi
tombol tidak dirender dan layanan menolak, sehingga tidak ada jalur melewati 2FA pada
lingkungan operasional. Halaman setup menampilkan jam server sebagai bantuan diagnosis
bila kode TOTP ditolak (selisih jam perangkat di luar ±90 detik menyebabkan penolakan).

### 8.2 Perlindungan Aplikasi

1. Validasi dan sanitasi seluruh masukan pada Form Request.
2. Perlindungan CSRF aktif untuk semua permintaan web.
3. Rate limit pada endpoint autentikasi dan pencarian berat.
4. Enkripsi koneksi basis data dan HTTPS wajib di produksi.
5. Audit log tidak dapat diubah melalui antarmuka aplikasi.
6. Kredensial dan kunci disimpan pada variabel lingkungan, bukan kode.

---

## 9. Testing dan Kualitas Kode

### 9.1 Strategi Testing

| Jenis     | Cakupan                                     | Alat    |
| --------- | ------------------------------------------- | ------- |
| Unit      | Service, perhitungan stok, formula anggaran | PHPUnit |
| Feature   | Endpoint API, otorisasi, validasi           | PHPUnit |
| Integrasi | Alur penerimaan, distribusi, opname         | PHPUnit |
| Regresi   | Skenario kritis dari PRD                    | PHPUnit |

### 9.2 Alat Kualitas

- Laravel Pint untuk gaya kode PSR-12.
- Analisis statis dengan Larastan pada pipeline.
- Pemeriksaan dependensi dengan Composer Audit.
- Cakupan pengujian minimal 80 persen untuk service layer.

---

## 10. DevOps dan Deployment

### 10.1 Lingkungan

| Lingkungan | Tujuan                | Database |
| ---------- | --------------------- | -------- |
| Lokal      | Pengembangan harian   | SQLite   |
| Staging    | Uji terima dan demo   | MySQL    |
| Produksi   | Operasional fasilitas | MySQL    |

### 10.2 Kebutuhan Server Produksi

| Komponen    | Rekomendasi                       |
| ----------- | --------------------------------- |
| CPU         | 4 vCPU                            |
| RAM         | 8 GB                              |
| Penyimpanan | 100 GB SSD                        |
| PHP         | 8.4 dengan OPcache                |
| Web server  | Nginx                             |
| Proses      | Queue worker dan Reverb terpisah  |
| Pencadangan | Harian penuh, inkremental per jam |

### 10.3 Alur Rilis

1. Jalankan pengujian dan analisis statis pada pipeline.
2. Bangun aset frontend dengan Vite pada mode produksi.
3. Jalankan migrasi basis data dengan pencadangan terlebih dahulu.
4. Kosongkan dan bangun ulang cache konfigurasi serta route.
5. Jalankan uji asap pada staging sebelum promosi ke produksi.

---

## 11. Setup Pengembangan

### 11.1 Prasyarat

- PHP 8.4 dengan ekstensi umum Laravel.
- Composer 2.x.
- Node.js 20.x dan npm.
- Git.

### 11.2 Status Instalasi

Instalasi dasar sudah selesai per 27 November 2026: skeleton Laravel 13.x di-merge
ke root, `composer.json`/`package.json` digabung dengan tooling markdown/mockup yang
sudah ada, dan seluruh paket §3.2 serta §4.1 sudah terpasang. Langkah di bawah
menunjukkan perintah yang telah dijalankan (untuk reproduksi pada mesin baru).

```bash
# 1. Buat proyek Laravel 13 lalu merge ke root (root sudah berisi docs/scripts)
composer create-project laravel/laravel:^13.0 tmp-laravel13
# Salin app/, bootstrap/, config/, database/, public/, routes/, storage/,
# tests/, artisan, composer.json/lock, phpunit.xml, vite.config.js,
# .env.example, .editorconfig, resources/js/, resources/views/ ke root.
# Pertahankan resources/css/app.css milik mockup (tambah @source Blade/JS).

# 2. Dependensi backend (sudah terpasang)
composer require spatie/laravel-permission laravel/reverb maatwebsite/excel \
  barryvdh/laravel-dompdf milon/barcode guzzlehttp/guzzle league/csv
composer require laravel/telescope --dev
# laravel/pint dan phpunit/phpunit ikut skeleton Laravel (dev).

# Opsional untuk prediksi lanjutan
# composer require rubix/ml

# 3. Dependensi frontend (Tailwind v4, tanpa tailwind.config.js/postcss)
npm install -D vite laravel-vite-plugin concurrently
npm install axios alpinejs chart.js sweetalert2 @ericblade/quagga2
# flatpickr, remixicon, tom-select sudah ada untuk mockup.

# 4. Siapkan lingkungan pengembangan
cp .env.example .env
php artisan key:generate

# 5. Atur SQLite untuk pengembangan
# DB_CONNECTION=sqlite pada .env

# 6. Jalankan migrasi dan seeder
php artisan migrate --seed

# 7. Jalankan layanan pengembangan
composer run dev
php artisan reverb:start
```

### 11.3 Akun Pengembangan

`PenggunaSeeder` membuat lima akun contoh untuk pengembangan lokal. Login menerima
**nama pengguna atau email**.

| Nama pengguna    | Email                        | Peran              | Fasilitas |
| ---------------- | ---------------------------- | ------------------ | --------- |
| `admin.dinas`    | `admin.dinas@dinkes.test`    | ADMIN_DINKES       | Dinas     |
| `apoteker.pkm`   | `apoteker.pkm@dinkes.test`   | APOTEKER_PUSKESMAS | PKM001    |
| `petugas.gudang` | `petugas.gudang@dinkes.test` | PETUGAS_GUDANG     | PKM001    |
| `pimpinan`       | `pimpinan@dinkes.test`       | KEPALA_PUSKESMAS   | PKM001    |
| `auditor`        | `auditor@dinkes.test`        | AUDITOR            | PKM001    |

Kata sandi seluruh akun contoh: `password`.

Peringatan:

- Akun ini hanya ada setelah seeder dijalankan (`php artisan migrate --seed` atau
  `php artisan migrate:fresh --seed`) dan hanya untuk lingkungan pengembangan lokal.
- Jangan menjalankan `PenggunaSeeder` pada produksi. Seeder stok sudah melewati
  lingkungan produksi secara otomatis, seeder pengguna belum.
- `admin.dinas` termasuk peran wajib 2FA, sehingga login pertama diarahkan ke halaman
  aktivasi TOTP. Untuk login cepat tanpa 2FA, gunakan `apoteker.pkm` atau
  `petugas.gudang`.
- Seeder bersifat idempoten (`updateOrCreate`), sehingga menjalankan ulang tidak
  membuat duplikat, tetapi juga **mengembalikan kata sandi ke `password`**.

### 11.4 Perintah Harian

| Perintah                           | Fungsi                                      |
| ---------------------------------- | ------------------------------------------- |
| `composer run dev`                 | Server, queue, log, dan Vite sekaligus      |
| `php artisan serve`                | Menjalankan server pengembangan (satuan)    |
| `npm run dev`                      | Menjalankan Vite dengan hot reload (satuan) |
| `php artisan reverb:start`         | Menjalankan server WebSocket                |
| `php artisan queue:work`           | Menjalankan pekerja antrian                 |
| `php artisan test`                 | Menjalankan seluruh pengujian               |
| `./vendor/bin/pint`                | Merapikan gaya kode PHP                     |
| `php artisan migrate:fresh --seed` | Reset basis data pengembangan               |

---

## 12. Keputusan Teknis

| Kode | Keputusan                       | Alasan                                                 |
| ---- | ------------------------------- | ------------------------------------------------------ |
| T-01 | Laravel sebagai backend         | Ekosistem lengkap dan umum di pemerintah daerah        |
| T-02 | Alpine.js tanpa Livewire        | Ringan, cukup untuk kebutuhan CRUD dan laporan         |
| T-03 | Axios untuk AJAX                | Kontrol penuh atas permintaan dan penanganan galat     |
| T-04 | Tailwind CSS                    | Konsistensi UI dan kecepatan pengembangan              |
| T-05 | SQLite untuk pengembangan       | Setup cepat dan pengujian ringan                       |
| T-06 | MySQL untuk produksi            | Transaksi andal dan dukungan operasional               |
| T-07 | Reverb untuk real-time          | Terintegrasi Laravel tanpa layanan pihak ketiga        |
| T-08 | Service layer untuk logika      | Memudahkan pengujian dan pemeliharaan                  |
| T-09 | Spatie Permission untuk RBAC    | Teruji dan sesuai kebutuhan peran berlapis             |
| T-10 | PHPUnit untuk pengujian         | Bawaan Laravel 13 dan didukung Laravel Boost           |
| T-11 | Prediksi statistik di PHP       | Menghindari layanan eksternal pada tahap MVP           |
| T-12 | Python worker bersifat opsional | Model kompleks hanya bila data dan kebutuhan menuntut  |
| T-13 | Adapter pattern untuk integrasi | Sumber eksternal mudah diganti tanpa ubah core         |
| T-14 | Retry dengan backoff            | Menangani galat jaringan sementara                     |
| T-15 | Ekspor berkas sebagai cadangan  | Operasi tetap jalan saat API tidak tersedia            |
| T-16 | Remix Icon dengan class kustom  | Ukuran ikon konsisten di seluruh antarmuka             |
| T-17 | Helper DatabaseCompat portabel  | Satu titik abstraksi untuk dialek SQLite vs MySQL      |
| T-18 | Pengaturan global di database   | Page length dapat diubah admin tanpa deploy ulang      |
| T-19 | Skeleton tabel per kolom        | Kolom mengikuti header dan baris mengikuti page length |

---

## 13. Dokumen Terkait

| Dokumen                | Isi                                     | Status   |
| ---------------------- | --------------------------------------- | -------- |
| `docs/PRD.md`          | Kebutuhan produk dan fungsional         | Tersedia |
| `docs/mockup/`         | Mockup antarmuka dan katalog komponen   | Tersedia |
| `docs/API-CONTRACT.md` | Kontrak API internal dan skemanya       | Tersedia |
| `docs/DATA-MODEL.md`   | Skema basis data dan kamus kolom        | Tersedia |
| `docs/INTEGRATION.md`  | Integrasi sistem eksternal              | Tersedia |
| `docs/examples/`       | Contoh tabel dan diagram sesuai standar | Tersedia |
