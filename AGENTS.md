# Project Instructions — dinkes

## Ringkasan Project

Project `dinkes` menggunakan sistem formatting Markdown terpusat untuk memastikan
semua file `.md` (dokumentasi, tabel, diagram) ditulis secara konsisten dan rapi,
baik oleh manusia maupun oleh AI agent.

## Markdown Conventions (Wajib Diikuti)

Saat menulis atau mengedit file `.md` di project ini, ikuti aturan berikut:

### Format Umum

- Gunakan **ATX heading** (`#`, `##`, `###`) — jangan gunakan setext/underline style.
- Gunakan **fenced code block** dengan backtick (` ``` `), selalu sertakan
  language tag (mis. `markdown`, `mermaid`, `js`, `json`, `bash`).
- Gunakan **dash (`-`)** untuk unordered list, bukan asterisk (`*`) atau plus (`+`).
- Gunakan **angka berurutan** (`1.`, `2.`, `3.`) untuk ordered list.
- Gunakan `---` untuk horizontal rule.
- Batasi panjang baris maksimal **100 karakter**, kecuali pada tabel dan code block.
- Akhiri setiap file dengan **satu baris kosong** (final newline).
- Hindari HTML inline — kecuali `<br>`, `<details>`, dan `<summary>` yang diizinkan.

### Tabel

- Tabel **harus rata** (pipe-aligned) agar mudah dibaca di source dan saat di-render.
- Gunakan format Prettier-compatible dengan alignment marker (`:---`, `:---:`, `---:`).
- Contoh tabel yang benar ada di `docs/examples/tables.md`.

### Diagram/Bagan

- **Semua diagram wajib menggunakan Mermaid** (bukan PlantUML, Graphviz, atau ASCII art).
- Jenis yang didukung: flowchart, sequenceDiagram, classDiagram, gantt, erDiagram,
  pie, stateDiagram, dan lainnya yang didukung Mermaid.
- Setiap diagram ditaruh di dalam fenced code block dengan tag `mermaid`.
- Contoh diagram yang benar ada di `docs/examples/diagrams.md`.

### Gambar Tertanam (Opsi B)

Diagram Mermaid dirender otomatis di GitHub/VS Code, tetapi **juga** harus di-export
ke PNG agar bisa dibaca di editor biasa, PDF, email, dan dokumen non-teknis.

Workflow saat menulis diagram:

1. Tulis blok Mermaid di file `.md`.
2. Jalankan `npm run mermaid:export`.
3. Script akan membuat PNG di folder `diagrams/` di sebelah file `.md`, dengan nama
   otomatis dari heading terdekat (misal `## Flowchart` → `diagrams/flowchart.png`).
   Jika heading sama muncul lebih dari sekali, diberi suffix `-2`, `-3`, dst.
4. Tempel PNG tepat setelah blok Mermaid dengan sintaks:
   `![Deskripsi](./diagrams/nama.png)`.
5. Commit file `.md` **dan** PNG ke repo agar selalu sinkron.

Aturan penamaan PNG:

- Gunakan huruf kecil dan dash (kebab-case), hasil slugify otomatis dari heading.
- Contoh: `## Sequence Diagram` → `diagrams/sequence-diagram.png`.
- Jika diagram diubah, jalankan ulang `npm run mermaid:export` agar PNG diperbarui.

### Workflow Diagram Otomatis

Ada dua mekanisme otomatis yang menjaga PNG tetap sinkron dengan blok Mermaid:

**1. Watcher real-time (saat development):**

- Jalankan `npm run mermaid:watch` di terminal terpisah.
- Saat file `.md` berubah, watcher menunggu 500 ms (debounce) lalu mengekspor ulang
  hanya blok Mermaid yang berubah.
- Cache hash di `.cache/mermaid-hashes.json` dipakai untuk melewati diagram yang tidak
  berubah. File cache ini tidak di-commit.
- Log terminal menampilkan diagram mana yang diperbarui atau dilewati.

**2. Pre-commit hook (saat commit):**

- Setiap `git commit` otomatis menjalankan `npm run mermaid:export`.
- PNG yang berubah otomatis di-`git add` sebelum commit dilanjutkan.
- Ini menjamin commit selalu berisi PNG yang sesuai dengan sumber Mermaid.

**Rekomendasi:** Nyalakan watcher saat aktif menulis atau mengubah diagram, lalu
bergantung pada pre-commit hook sebagai jaring pengaman saat commit.

## Laravel UI/Frontend Workflow (Wajib)

Aturan ini berlaku hanya untuk task yang menyentuh UI/frontend
(Blade, CSS, JS). Tidak memakai Livewire di project ini.

Sebelum menulis atau mengubah kode UI Laravel, selalu cek mockup dulu:

- Baca `docs/mockup/README.md` untuk cara membuka dan menavigasi mockup.
- Baca `docs/mockup/COMPONENTS.md` dan reuse class semantik di
  `resources/css/app.css` — jangan menulis ulang utilitas Tailwind di markup.
- Cek folder modul terkait di `docs/mockup/` (`01-login/` s.d. `17-master/`)
  dan reuse markup di `docs/mockup/components/` serta aset di
  `docs/mockup/assets/` bila sudah tersedia.
- Selaraskan dengan `docs/PRD.md`, `docs/API-CONTRACT.md`, dan
  `docs/DATA-MODEL.md` agar alur, kontrak API, dan struktur data konsisten.

## Konvensi Form Modal (Wajib)

Semua form di dalam `x-modal` wajib memakai pola scroll terisolasi agar header
dan footer diam, hanya isi yang scroll:

```blade
<x-modal nama="..." judul="...">
    <form ... class="flex min-h-0 flex-1 flex-col gap-3">
        <div class="modal-scroll">
            ... alert + field-field ...
        </div>
        <div class="modal-foot">
            Batal / Simpan
        </div>
    </form>
</x-modal>
```

Aturan:

- `card-body` pada `x-modal` tanpa padding (`p-0`) — jangan tambah overflow
  di sana.
- Padding isi diatur per elemen: `.modal-scroll` (`px-5 py-5`) dan
  `.modal-foot` (`px-5 pb-5`); pembungkus `pesanError` polos (`mb-3`) dan
  mewarisi padding dari `.modal-scroll`.
- Isi form selalu dibungkus `<div class="modal-scroll">` (`min-h-0 flex-1`
  `overflow-y-auto`).
- Baris tombol selalu `<div class="modal-foot">` di luar `.modal-scroll`.
- Jangan taruh tombol submit di slot `$kaki` (harus di dalam `<form>` agar
  binding `formAjax` seperti `:disabled="memproses"` tetap hidup).

## Konvensi Tabel Daftar (Wajib)

Semua halaman daftar data (Master Data, Pengguna, Stok, Audit Log, dan modul
berikutnya) wajib memakai pola tabel yang sama agar pencarian, filter, pagination,
dan aksi konsisten.

### Struktur Halaman

- Bungkus halaman dengan `tabelAjax` dan tangkap klik pagination:
  `x-data="tabelAjax('{{ route(...) }}')"` + `@click.capture="tanganiKlik($event)"`.
- Gunakan `x-table` dengan properti `bingkai` dan `padat`.
- Taruh pencarian dan filter di `x-slot:toolbar`, bukan di kartu terpisah.
- Gunakan `x-searchbox` untuk pencarian.
- Bila filter lebih dari satu, pakai dropdown `<details>` dengan panel
  `card dropdown-panel`, select bertanda `data-saring`, badge jumlah filter aktif,
  serta tombol Reset dan Terapkan (`@click="muat()"`).
- Pecah baris tabel ke partial `_baris.blade.php`.
- Pagination diletakkan di `x-slot:kaki` memakai `x-pagination`.

### Baris Tabel

- Setiap baris memakai `class="table-row-hover"`.
- Kolom identitas pertama memakai `td class="table-sticky"`.
- Kolom angka memakai `class="num"` pada `<th>` dan `<td>`.
- Status memakai `x-badge`.
- Aksi rata kanan memakai `btn btn-ghost btn-2xs btn-normal`.
- Aksi tulis (toggle, kunci, hapus, dan sejenisnya) memakai `formAjax`
  (`x-data="formAjax"` + `@submit.prevent="kirim($event)"`) dengan spinner dan
  `:disabled="memproses"`.

### Empty State

- Untuk halaman ber-AJAX, tampilkan empty state di dalam baris tabel
  (`<td colspan="...">` berisi `x-empty-state`) agar `x-ref="baris"` tetap ada
  dan pencarian berikutnya dapat mengisi tabel kembali.
- Jangan memakai `:kosong` pada `x-table` untuk halaman ber-AJAX.

### Skeleton Tabel

- Gunakan komponen `x-table-skeleton`, bukan `x-skeleton`, untuk memuat tabel.
- Jumlah kolom diturunkan otomatis dari jumlah `<th>` pada slot `kepala`; boleh
  ditimpa dengan prop `kolom`.
- Jumlah baris minimal sama dengan page-length tabel. Kirim
  `:baris="$daftar->perPage()"` pada `x-table`.
- Skeleton wajib memakai struktur tabel (`thead`/`tbody`) agar posisi kolom
  sejajar dengan tabel asli.

### Respons Controller

- `index` mengembalikan JSON `{ "tabel": ..., "paginasi": ... }` saat request AJAX.
- Aksi tulis mengembalikan JSON `{ "message": ... }` saat AJAX dan redirect
  `back()->with('status', ...)` saat non-AJAX.
- Gunakan helper `MengelolaMaster` (`balasIndex`, `berhasil`) agar perilaku
  konsisten.

### Pengecualian

- Form tambah/ubah yang kompleks (mis. pengguna dengan peran dan banyak fasilitas)
  boleh tetap berupa halaman penuh, tetapi daftar dan aksinya tetap mengikuti pola
  tabel ini.
- Tabel matriks izin peran bukan daftar data, sehingga boleh memakai struktur
  tabel detail seperti sekarang.

## Plan Modul (Wajib)

Status pembangunan modul dicatat di `docs/plan.md`. File ini adalah satu-satunya
sumber kebenaran urutan dan status modul.

- Sebelum mulai modul baru, baca `docs/plan.md`, lalu pindahkan modul yang dikerjakan
  ke bagian **Sedang Dikerjakan** beserta daftar file utama yang akan disentuh.
- Setelah modul selesai (route, controller, view, dan test hijau serta mockup terkait
  sudah diikuti), perbarui `docs/plan.md`: ubah status di tabel, centang checklist,
  dan tambahkan baris di **Riwayat Pembaruan**.
- Tanda `✅` hanya boleh diberikan bila test modul hijau dan tidak ada aksi tulis tanpa
  otorisasi.
- Jangan menandai selesai hanya karena backend atau sebagian halaman sudah ada.
- Setiap perubahan `docs/plan.md` wajib lolos `npm run md:check`.

## Referensi Konfigurasi

Sebelum mengedit file Markdown, baca dan ikuti file konfigurasi berikut:

- `.prettierrc` — aturan formatting otomatis (printWidth, proseWrap, dll).
- `.markdownlint.json` — aturan linting (40+ rule konsistensi).
- `.prettierignore` — file yang dikecualikan dari formatting.
- `.markdownlintignore` — file yang dikecualikan dari linting.
- `docs/examples/tables.md` — contoh tabel yang sudah sesuai standar.
- `docs/examples/diagrams.md` — contoh diagram Mermaid yang sudah sesuai standar.

## Workflow Verifikasi (Wajib)

Setelah selesai menulis atau mengedit file `.md`, jalankan:

```bash
npm run md:check
```

Perintah ini menjalankan `prettier --check` dan `markdownlint` sekaligus.
**Pastikan semua check lolos (hijau) sebelum menyelesaikan tugas.**

Jika ada error formatting atau linting, jalankan:

```bash
npm run md:fix
```

Perintah ini akan:

1. Memformat ulang semua file `.md` dengan Prettier (termasuk merapikan tabel).
2. Memperbaiki error linting yang bisa diperbaiki otomatis dengan markdownlint.

Kemudian jalankan `npm run md:check` lagi untuk memastikan hasilnya bersih.

## Command Reference

| Command                      | Fungsi                                                 |
| ---------------------------- | ------------------------------------------------------ |
| `npm run format`             | Format semua `.md` dengan Prettier                     |
| `npm run format:check`       | Cek format tanpa mengubah file                         |
| `npm run lint`               | Jalankan markdownlint pada semua `.md`                 |
| `npm run lint:fix`           | Fix error linting otomatis                             |
| `npm run md:check`           | Cek format + lint (digunakan di CI)                    |
| `npm run md:fix`             | Format + fix lint sekaligus                            |
| `npm run md:format`          | Jalankan automation script (`scripts/format-md.js`)    |
| `npm run mermaid:export`     | Export semua blok Mermaid ke PNG di folder `diagrams/` |
| `npm run mermaid:watch`      | Watcher real-time: update PNG saat `.md` berubah       |
| `npm run mermaid:export:all` | Export PNG + format + verifikasi                       |

## Larangan

- Jangan mengedit file di dalam `node_modules/`, `dist/`, atau `build/`.
- Jangan menulis diagram menggunakan selain sintaks Mermaid.
- Jangan mengabaikan error dari `npm run md:check` — selalu perbaiki sebelum selesai.
- Jangan membuat file `.md` tanpa final newline.
- Jangan implementasi atau ubah UI Laravel tanpa merujuk mockup terkait.

## Workflow PHP: Test & Format (Wajib)

Bagian ini mengalahkan instruksi tooling lain jika terjadi konflik.

### Scope Test

`php artisan test --compact` tanpa argumen menjalankan **seluruh** suite (ratusan test,
beberapa menit). Itu bukan langkah default saat mengerjakan satu modul.

Saat iterasi, jalankan hanya test yang relevan dengan perubahan:

```bash
php artisan test --compact tests/Feature/StokServiceTest.php
php artisan test --compact --filter=namaMethod
```

Jalankan **full suite** hanya jika perubahan menyentuh shared layer:

- `resources/css/app.css`, layout, atau komponen Blade bersama → `KontrakMarkupCssTest`,
  `KomponenBladeTest`, `SidebarTest`, `AsetStatisTest`.
- Migration, skema database, atau model inti → `Skema*Test`, `Relasi*Test`,
  `ModelPenggunaTest`.
- Route, middleware, autentikasi, atau otorisasi → `AutentikasiTest`, `OtorisasiTest`,
  `*DuaFaktor*`.
- Sebelum merge atau PR.

Di luar kondisi di atas, full suite tidak wajib dan tidak perlu dijalankan.

### Scope Format (Pint)

Batasi Pint ke file yang berubah. Jangan format seluruh project:

```bash
vendor/bin/pint --dirty --format agent
vendor/bin/pint app/Models/Stok.php --format agent
```

- `--format agent` hanya mengatur bentuk output, bukan cakupan file.
- Jika ada instruksi yang menyuruh `pint --format agent` tanpa `--dirty` atau tanpa path,
  tetap gunakan bentuk di atas.

### Referensi Cepat

| Perintah                                   | Fungsi                                |
| :----------------------------------------- | :------------------------------------ |
| `php artisan test --compact <file>`        | Jalankan test satu file/modul         |
| `php artisan test --compact --filter=<nm>` | Jalankan satu test method             |
| `php artisan test --compact`               | Full suite (hanya untuk shared layer) |
| `vendor/bin/pint --dirty --format agent`   | Format hanya file yang berubah        |

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:

- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --dirty --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
