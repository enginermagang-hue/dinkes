# Plan Pembangunan Modul — dinkes

Dokumen ini adalah papan status pembangunan modul aplikasi. Setiap modul ditandai
selesai hanya setelah route, controller, view, dan test-nya hijau serta mengikuti mockup
terkait di `mockup/`.

- Terakhir diperbarui: 2026-11-29
- Sumber acuan: `PRD.md`, `API-CONTRACT.md`, `DATA-MODEL.md`, `TECH-STACK.md`
- Lokasi dokumen: `docs/plan.md`

---

## 1. Cara Pakai

1. Sebelum mulai modul baru, pindahkan modul tersebut ke bagian **Sedang Dikerjakan**.
2. Saat modul selesai, ubah status di tabel, centang checklist modul, lalu catat di
   **Riwayat Pembaruan**.
3. Jangan menandai `✅` bila masih ada test merah, mockup belum diikuti, atau aksi tulis
   belum punya otorisasi.

Keterangan status:

| Simbol | Arti                                                     |
| :----: | :------------------------------------------------------- |
|   ✅   | Selesai: backend + UI + test hijau                       |
|   🟡   | Sebagian: sebagian lapisan sudah ada, UI/alur belum utuh |
|   ⬜   | Belum dimulai                                            |

---

## 2. Status Modul

| No  | Mockup               | Modul                          | Backend                            | UI  | Status |
| :-- | :------------------- | :----------------------------- | :--------------------------------- | :-- | :----: |
| 01  | `01-login/`          | Login, 2FA, Google OAuth       | Selesai                            | Ada |   ✅   |
| 02  | `02-dashboard/`      | Dashboard                      | KPI dasar                          | Ada |   🟡   |
| 03  | `03-stok/`           | Stok dan Mutasi                | Selesai                            | Ada |   ✅   |
| 04  | `04-pengadaan/`      | Pengadaan (kontrak, keranjang) | Model `Kontrak` saja               | ⬜  |   ⬜   |
| 05  | `05-permintaan/`     | Permintaan                     | Model + policy + factory           | ⬜  |   ⬜   |
| 06  | `06-lplpo/`          | LPLPO                          | Model + policy + factory           | ⬜  |   ⬜   |
| 07  | `07-rko/`            | RKO (perencanaan)              | Model + factory                    | ⬜  |   ⬜   |
| 08  | `08-pelayanan/`      | Pelayanan dan Dispensing       | Model resep/penggunaan             | ⬜  |   ⬜   |
| 09  | `09-pengendalian/`   | Pengendalian Persediaan        | Model opname/pemusnahan/peringatan | ⬜  |   ⬜   |
| 10  | `10-anggaran/`       | Anggaran dan Realisasi         | `AnggaranService` + test           | ⬜  |   🟡   |
| 11  | `11-prediksi/`       | Prediksi Kebutuhan             | `PrediksiService` + command + test | ⬜  |   🟡   |
| 12  | `12-pengguna/`       | Pengguna, Peran, Audit Log     | Selesai                            | Ada |   ✅   |
| 13  | `13-penerimaan/`     | Penerimaan dan Penyimpanan     | Service + API + test               | ⬜  |   🟡   |
| 14  | `14-distribusi/`     | Distribusi / Pengiriman        | Service + API + test               | ⬜  |   🟡   |
| 15  | `15-purchase-order/` | Purchase Order                 | Model + factory + policy           | ⬜  |   🟡   |
| 16  | `16-laporan/`        | Pelaporan dan Ekspor           | Ekspor CSV audit saja              | ⬜  |   ⬜   |
| 17  | `17-master/`         | Master Data (8 modul)          | Selesai                            | Ada |   ✅   |

Catatan status:

- `02-dashboard`: KPI dasar sudah tampil; grafik serapan anggaran, pemenuhan permintaan,
  dan peringkat fasilitas dari mockup belum dibuat.
- `10-anggaran` dan `11-prediksi`: layanan dan test sudah ada, tetapi belum ada halaman.
- `13-penerimaan` dan `14-distribusi`: backend siap dipakai, menunggu halaman web.

---

## 3. Checklist Modul Selesai

### 3.1 Fondasi dan Administrasi

- [x] Autentikasi: login, 2FA (TOTP), Google OAuth, whitelist domain
- [x] Master data: satuan, kategori obat, diagnosa, supplier, fasilitas, lokasi
      penyimpanan, obat dan harga, formularium
- [x] Pengguna: daftar, tambah/ubah, status, reset 2FA, penugasan fasilitas
- [x] Peran dan matriks izin, audit log dengan filter dan ekspor CSV
- [x] Pengaturan global aplikasi
- [x] Stok dan mutasi: saldo per lokasi, kartu stok, batch kedaluwarsa
- [ ] Dashboard lengkap sesuai mockup (grafik dan peringkat)

### 3.2 Operasi Gudang

- [ ] Purchase Order: daftar, tambah, detail, persetujuan, pembatalan
- [ ] Penerimaan: daftar, tambah, ubah, detail, BAST, verifikasi, selesai
- [ ] Pengendalian: stock opname, pemusnahan, ABC-VEN, kedaluwarsa

### 3.3 Rantai Pasok dan Pelayanan

- [ ] Permintaan dari fasilitas dan mesin prioritas alokasi
- [ ] Pengiriman: penyiapan, pengiriman, penerimaan, selisih
- [ ] LPLPO: input, rekap, dan ekspor
- [ ] RKO: usulan, konsolidasi, penetapan
- [ ] Pelayanan dan dispensing: resep, penggunaan, retur

### 3.4 Monitoring dan Perencanaan

- [ ] Anggaran: pagu, mutasi, realisasi
- [ ] Prediksi kebutuhan dan peringatan dini
- [ ] Laporan dan ekspor lengkap

---

## 4. Pekerjaan Berjalan dan Antrean

### 4.1 Sedang Dikerjakan

Belum ada modul yang sedang dikerjakan. Modul berikutnya adalah Purchase Order, disusul
Penerimaan.

### 4.2 Tahap 1 — Purchase Order (modul 15)

Alasan: `penerimaan.purchase_order_id` bersifat wajib, dan halaman penerimaan memilih PO
yang masih memiliki sisa pesanan. Tanpa UI PO, penerimaan tidak bisa dipakai end-to-end.

Ruang lingkup:

- [ ] Migrasi tambahan: `disetujui_oleh`, `disetujui_at`, `catatan`, `nomor` otomatis
- [ ] `PurchaseOrderService`: nomor, total, transisi status, persetujuan berjenjang
- [ ] Route `po.*` dengan izin `pengadaan.lihat` dan `pengadaan.kelola`
- [ ] Halaman daftar + `_baris`, filter status/penyedia, pagination AJAX
- [ ] Halaman tambah: item manual dari master obat (keranjang RKO menyusul)
- [ ] Halaman detail: progres diterima/sisa per item, riwayat penerimaan
- [ ] Aksi: simpan draf, ajukan, setujui, batalkan
- [ ] Test: `PurchaseOrderServiceTest`, `PurchaseOrderHalamanTest`
- [ ] Perbarui `SidebarTest` dan menu `nav.php`

### 4.3 Tahap 2 — Penerimaan (modul 13)

- [ ] Migrasi tambahan: `zona`, `rak`, `catatan`, `diverifikasi_oleh`, `diverifikasi_at`
- [ ] Controller halaman + `PenerimaanRequest`, pola tabel AJAX `MengelolaMaster`
- [ ] Halaman daftar + `_baris`, filter PO/status/lokasi
- [ ] Halaman tambah: pilih PO bersisa, input batch, expired, jumlah, harga
- [ ] Halaman ubah dengan alasan perubahan dan riwayat
- [ ] Halaman detail: item, jejak audit, status dokumen, ringkasan
- [ ] Halaman BAST siap cetak
- [ ] Alur status: `draf` → `diverifikasi` → `selesai` / `selisih`
- [ ] Test: `PenerimaanHalamanTest`, `PenerimaanAlurTest`
- [ ] Perbarui `SidebarTest` dan menu `nav.php`

### 4.4 Ketergantungan Modul

```mermaid
flowchart LR
    MASTER[Master Data] --> STOK[Stok dan Mutasi]
    STOK --> PO[Purchase Order]
    PO --> TERIMA[Penerimaan]
    RKO[RKO] -.keranjang.-> PO
    MASTER --> RKO
    PERMINTAAN[Permintaan] --> KIRIM[Pengiriman]
    STOK --> KIRIM
    LPLPO[LPLPO] --> RKO
    TERIMA --> LAPORAN[Laporan]
    KIRIM --> LAPORAN
```

![Ketergantungan Modul](./diagrams/4-4-ketergantungan-modul.png)

---

## 5. Aturan Pemeliharaan

Bagian ini diringkas ke `AGENTS.md` agar agent berikutnya selalu memperbarui status.

- `docs/plan.md` adalah satu-satunya sumber status pembangunan modul.
- Setiap modul yang selesai wajib ditandai di tabel status dan checklist.
- Tanda `✅` hanya boleh diberikan bila seluruh test modul hijau dan mockup terkait
  sudah diikuti.
- Saat mulai modul baru, pindahkan modul tersebut ke bagian **Sedang Dikerjakan** beserta
  daftar file utama yang akan disentuh.
- Setiap pembaruan `docs/plan.md` harus lolos `npm run md:check`.

---

## 6. Riwayat Pembaruan

| Tanggal    | Perubahan                                         |
| :--------- | :------------------------------------------------ |
| 2026-11-29 | Dokumen dibuat; status awal seluruh modul dicatat |
