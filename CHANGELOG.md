# Changelog

Semua perubahan penting pada Barito Hub dicatat di berkas ini.

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/), dan versi mengikuti [Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased]

### Ditambahkan (S1 Katalog, Tahap 1)

- Tabel `services`, `applications`, `service_user`, `tags`/`taggables`, dan `announcements` (migrasi di modul Hub, bisa di-rollback). `services` dan `applications` memakai soft delete.
- Kolom `applications.allowed_units` sebagai tambahan atas Model data v1.4 ([ADR 0002](docs/adr/0002-katalog-tanpa-url-dan-placeholder-go.md)).
- `ServiceSeeder` dengan enam layanan (idempoten, tidak menghidupkan kembali layanan yang dihapus). Persuratan dan BMN mendapat aplikasi internal `/persuratan` dan `/bmn` dalam keadaan nonaktif.
- Katalog publik dengan Livewire 4:
  - beranda berisi kartu layanan (ikon gembok untuk wajib login, gedung untuk khusus kantor), banner pengumuman umum, dan pencarian instan atas nama, aplikasi, deskripsi, dan tag dengan pintasan `/`;
  - halaman `/layanan/{slug}` dengan kontak, jam layanan, panduan, pengumuman layanan, dan tombol **Buka** ke `/go/{slug}` di tab baru (`rel="noopener noreferrer"`);
  - halaman `/tentang`;
  - katalog di-cache 10 menit dan dikosongkan setiap kali Action mengubah data.
- URL aplikasi tidak pernah tercetak di HTML katalog (AC01): DTO katalog tidak punya field URL dan dijaga tes arsitektur.
- `/go/{slug}` sebagai placeholder: aplikasi yang sepenuhnya publik dialihkan 302, aplikasi lain menampilkan halaman "Pemeriksaan akses segera tersedia" tanpa URL. Semua permintaan dicatat sebagai `application.open_requested`.
- Sumber kunjungan `?src=web|wordpress|qr` disimpan di sesi dan dicatat di `catalog.viewed` dan `service.viewed`.
- QR code PNG dan SVG berisi `?src=qr` lewat kontrak `QrCodeGenerator` dan implementasi `ChillerlanQrCodeGenerator`, untuk beranda (menu QR code) dan setiap layanan (AC08).
- Panel `/admin`:
  - **Layanan**: seret-urut, toggle aktif, filter, soft delete dan pemulihan, tag, unit pemilik, dan penugasan operator.
  - **Aturan akses** di halaman terpisah, khusus administrator.
  - **Aplikasi** per layanan: tambah, ubah, urutkan, dan aturan akses sendiri (khusus administrator).
  - **Pengumuman**, **Pengguna** (peran, unit, aktif; tanpa hapus), dan **QR code**.
  - Menu Unit kerja dipindah ke grup Organisasi.
- Operator layanan (`operator_layanan`) kini bisa masuk `/admin`, tetapi hanya melihat dan mengubah layanan, aplikasi, dan pengumuman yang ditugaskan kepadanya. Aturan akses, Pengguna, dan Unit kerja menghasilkan 403 (AC06).
- Semua penulisan dari panel lewat kelas Action dengan Policy, `EventRecorder`, dan pengosongan cache. Ada 23 jenis kejadian baru di `app_events` (lihat kamus data).
- Tes: AC01, AC06, AC08 (QR PNG dibaca ulang dengan dekoder chillerlan), Action, Policy, `/go`, seeder, dan tes arsitektur baru (Action final, DTO readonly, Livewire tanpa DB atau model, Policy final).
- CI: batas cakupan minimal 70% pada `Actions` dan `Infrastructure` lewat `phpunit.coverage.xml`.

### Diubah (S1)

- `User::canAccessPanel('admin')` mengizinkan administrator aktif dan operator layanan aktif.
- Rute `/` di `routes/web.php` dipindah ke modul Hub; view `welcome` dan `lang/id/home.php` dihapus.

### Ditambahkan (S0 Fondasi, Tahap 1)

- Proyek Laravel 13 (tanpa starter kit) dengan `APP_NAME=Barito Hub`, locale `id`, zona waktu `Asia/Makassar`, dan koneksi MySQL `hub_barito`.
- Paket: Livewire 4, Filament v5, spatie/laravel-permission, spatie/laravel-activitylog, spatie/laravel-settings, spatie/laravel-backup; Pest 4 (dengan plugin arch), Larastan, dan Pint.
- Struktur modular monolith: `app/Modules/{Hub,Persuratan,Bmn}` dan `app/Shared`, masing-masing dengan service provider, serta `config/modules.php` untuk mengaktifkan atau mematikan modul.
- Tabel `units` dan `UnitSeeder` dengan lima unit kerja: PIMP, TU, PK, PE, RHL.
- Kolom pengguna `nip`, `unit_id`, `google_id`, `avatar_url`, `is_active`, `last_login_at`, dan kolom 2FA terenkripsi; `RoleSeeder` dengan enam role.
- Panel Filament `/admin` khusus administrator, dengan menu Unit kerja (daftar, tambah, ubah, filter, urutan).
- `AdminUserSeeder` untuk akun administrator lokal dari `INITIAL_ADMIN_*` di `.env` (hanya di environment local dan testing).
- Pencatatan kejadian lapis 1: tabel `app_events` (hanya tambah), kontrak `EventRecorder`, `DatabaseEventRecorder`, listener terpusat `RecordAppEvent` untuk `auth.login.success`, `auth.login.failed`, dan `unit.created/updated/deleted`. IP dan email disimpan sebagai HMAC, dan kunci rahasia di metadata dibuang.
- Middleware `AssignRequestId` (header `X-Request-Id`).
- Disk bawaan `local` yang privat di `storage/app/private` (`serve` dimatikan).
- Teks antarmuka bahasa Indonesia di `lang/id` (hub, home, auth, validation, pagination, passwords).
- Tes arsitektur `tests/Arch` (batas modul, controller tipis, larangan `dd`/`dump`/`env()`, preset keamanan), tes Feature, dan tes Unit.
- Workflow GitHub Actions `ci.yml`: Pint, Larastan, `composer audit`, Pest (PHP 8.5 dan 8.3, MySQL 8.4) dengan laporan cakupan, dan `npm run build`.
- Dokumentasi: README (instalasi Laragon), `docs/data/kamus-data.md`, `docs/adr/0001-modular-monolith.md`.

### Diubah

- Font Instrument Sans dari layanan luar dihapus; halaman memakai font sistem.
