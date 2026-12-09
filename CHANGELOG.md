# Changelog

Semua perubahan penting pada Barito Hub dicatat di berkas ini.

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/), dan versi mengikuti [Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased]

### Ditambahkan (S3 Pengerasan dan backup, Tahap 1)

- **Header keamanan** untuk semua respons (`SecurityHeaders`) ([ADR 0004](docs/adr/0004-pengerasan-berkas-retensi-dan-backup.md), AC11):
  - CSP bernonce: `script-src 'self' 'nonce-…' 'unsafe-eval'`, `style-src 'self' 'unsafe-inline'`, `frame-ancestors 'none'`;
  - `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`;
  - HSTS, hanya lewat HTTPS.
- **`ForceHttps`**: HTTP dialihkan 301 ke HTTPS di production (`FORCE_HTTPS`), kecuali `/up`. `TRUSTED_PROXIES` dibaca dari `config/hub.php`.
- **Panel tanpa permintaan ke layanan luar**: font Inter lokal dan `InitialsAvatarProvider` (avatar inisial SVG). Sebelumnya panel memuat fonts.bunny.net dan ui-avatars.com, yang mengirim nama pegawai.
- **Sesi**: cookie terenkripsi, `HttpOnly`, `SameSite=Lax`, dan `Secure` di production.
- **Log dan eror**:
  - tap Monolog `RedactSensitiveData` di semua channel menyembunyikan sandi, token, kode, dan cookie, serta menyamarkan email;
  - halaman eror umum berbahasa Indonesia (403, 404, 419, 429, 500, 503);
  - kejadian `system.error` tanpa pesan, paling banyak 1 per menit per kelas;
  - `.env.production.example` dengan `APP_DEBUG=false`.
- **Infrastruktur berkas** `app/Shared/Files`:
  - tabel `stored_files` (UUID, SHA-256, klasifikasi, soft delete), enum `FileCategory` dan `FileClassification`, kontrak `FileStorage` dengan `LocalFileStorage`;
  - Action `StoreUploadedFile` (MIME dari isi berkas harus cocok dengan ekstensi, batas ukuran, nama UUID) dan `DeleteStoredFile`;
  - `SvgSanitizer` (daftar izin elemen dan atribut; DOCTYPE dan XXE ditolak);
  - unduhan `GET /berkas/{uuid}` lewat `ServeStoredFile` dan `StoredFilePolicy` (umum, internal, terbatas), rate limit 120/menit, CSP `sandbox` untuk SVG;
  - kejadian `file.uploaded`, `file.downloaded`, `file.deleted`.
- **Logo instansi** diunggah di Pengaturan > Identitas; logo lama dihapus saat diganti. Logo, nama instansi, teks kaki, dan tautan **Kebijakan privasi** tampil di halaman publik dan `/masuk`.
- **Kebijakan privasi** di `/tentang#privasi` (UU 27/2022): pengendali, data yang diproses, tujuan dan dasar, lokasi, masa simpan (angka dari Pengaturan), pengamanan, hak subjek data, pemberitahuan kegagalan pelindungan, dan kontak. Pengaturan baru: `support_contact`, `privacy_updated_at`, `logo_file_id`.
- **Backup harian terenkripsi** (spatie/laravel-backup 10):
  - isi: database dan `storage/app/private`, dienkripsi AES-256 (`BACKUP_ARCHIVE_PASSWORD`);
  - disimpan di disk `backups` (`BACKUP_PATH` di luar `public_html`) selama 30 hari;
  - jadwal 00.50 clean, 01.00 run, 08.00 monitor;
  - email hanya saat gagal (`BACKUP_NOTIFICATION_EMAIL`); kejadian `backup.succeeded`, `backup.failed`, `backup.unhealthy`, `backup.unencrypted`, `backup.cleanup_failed`.
- **Rekap harian permanen dan retensi**:
  - tabel `click_stats_daily` (dengan `unit_id`), `event_stats_daily`, dan buku `daily_rollups`;
  - `hub:rollup-daily [--date] [--from]` (00.30) mengisi hari yang terlewat;
  - `hub:prune-logs` (02.00) merekap dulu, lalu menghapus `click_logs`, `login_logs`, dan `app_events` yang lewat masa simpan, serta mencatat `data.pruned`;
  - pengaturan baru `event_retention_months` (bawaan 12).
- **Operasional (AC12)**:
  - `queue:work --stop-when-empty --max-time=50` dijadwalkan tiap menit;
  - detak cron;
  - `hub:health` memeriksa database, disk, backup (umur dan enkripsi), cron, antrean, rekap, dan `APP_DEBUG`.
- **CI**:
  - `npm audit --audit-level=high`;
  - job `zap` (OWASP ZAP baseline terhadap aplikasi berkonfigurasi production, gagal bila ada temuan High, laporan sebagai artefak) dengan `.zap/rules.tsv`;
  - rekap dan retensi dijalankan dua kali di MySQL;
  - cakupan kini juga mengukur `app/Shared/Actions` dan `app/Shared/Files`.
- **Dokumen**:
  - `docs/keamanan/daftar-periksa-bssn.md`;
  - `docs/pdp/rekaman-pemrosesan.md`, `docs/pdp/penilaian-dampak.md`;
  - `docs/operasional/prosedur-insiden.md`, `docs/operasional/backup-dan-pemulihan.md`, `docs/operasional/deploy.md`;
  - `docs/uat/skenario-uat.md`;
  - ADR 0004.
- **Tes**:
  - `SecurityTest` (AC11);
  - `BackupTest`, `FilesTest`, `SvgSanitizerTest`, `RetentionTest`, `IdentityPrivacyTest`;
  - `OperationsTest` (AC12: beranda 6 layanan dan 20 aplikasi paling banyak 15 kueri dan di bawah 500 ms).

### Diubah (S3)

- Pembersihan log tidak lagi memakai `model:prune`. `ClickLog` dan `LoginLog` tidak lagi `MassPrunable`; penggantinya `hub:prune-logs` setelah rekap.
- Masa simpan log di Pengaturan > Data minimal 3 bulan (sebelumnya 1), karena dashboard membaca log mentah sampai 90 hari.
- Impor CSV pegawai memakai aturan `FileCategory::EmployeeImport` (ekstensi `.csv`, MIME teks dari isi berkas, maksimal 1 MB).
- Teks kaki halaman memakai nama instansi dari Pengaturan; bagian privasi lama di `/tentang` diganti kebijakan privasi lengkap.

### Ditambahkan (S2 Login dan akses, Tahap 1)

- **Login Google** (Laravel Socialite 5.33) di `/masuk`, cakupan `openid email profile`. Hanya email terverifikasi yang terdaftar dan aktif yang diterima. `google_id` disimpan saat login pertama dan dipakai untuk mencocokkan login berikutnya. Setelah login, pengguna kembali ke aplikasi yang dituju (AC02).
- **Langkah TOTP** di `/masuk/verifikasi` untuk pengguna yang sudah mengaktifkan 2FA, dengan kode TOTP (tidak bisa dipakai ulang) atau kode pemulihan sekali pakai. Panel `/admin` mewajibkan setup TOTP untuk administrator dan operator layanan (AC07). Aksi **Reset 2FA** di menu Pengguna.
- **Akun administrator darurat**: `/masuk/darurat` (sandi lalu TOTP, tidak ditautkan) dan perintah `hub:emergency-admin {email} [--replace]` yang membuat sandi acak 20 karakter ([ADR 0003](docs/adr/0003-login-google-totp-dan-aturan-akses.md)).
- **Rangkaian `AccessRule`** (`LoginRequiredRule`, `RegisteredUserRule`, `RoleRule`, `UnitRule`, `OfficeNetworkRule`) yang dirangkai `CheckServiceAccess`. Aturan aplikasi menimpa aturan layanan bila `inherit_access` mati (AC04).
- **`/go/{slug}`** kini memeriksa akses: 302 ke aplikasi, `/masuk` untuk tamu, atau `/akses-ditolak` (HTTP 403) dengan alasan yang jelas. Setiap klik dicatat di `click_logs` dan `app_events` (`access.allowed` / `access.denied`) (AC03).
- Hasil `unit_denied` (ditolak karena seksi, AC17) dan `unavailable` (aplikasi atau layanan nonaktif atau terhapus) sebagai tambahan atas Model data v1.4.
- Tabel `click_logs`, `login_logs` (email tersamar dan hash, bukan email utuh), dan kolom `users.is_emergency_admin`.
- **Menu Pengaturan** (khusus administrator, spatie/laravel-settings) dengan tab Jaringan kantor, Akses bawaan, Login, Data, dan Identitas. Setiap perubahan dicatat `settings.changed` dan di log audit.
  - IP kantor dari daftar CIDR manual (IPv4/IPv6) dan dari DDNS router (`hub:refresh-office-ip`, terjadwal setiap 5 menit). Kontrak `OfficeIpProvider` dengan `ManualOfficeIpProvider` dan `DdnsOfficeIpProvider`.
  - Tombol **Tambahkan IP saya saat ini** (1, 8, atau 24 jam) dan **Perbarui DDNS sekarang** (AC05).
  - Aturan akses bawaan untuk layanan baru, lama sesi, sakelar login Google, retensi log, dan identitas instansi. 2FA tampil terkunci "Wajib, tidak dapat dimatikan".
- **Impor CSV pegawai** di menu Pengguna (kolom `nama, nip, email, kode_unit`, pemisah koma atau titik koma, BOM Excel didukung). Setiap baris divalidasi sendiri; laporan baris gagal bisa diunduh. Pegawai baru mendapat peran `pegawai`; pegawai lama diperbarui tanpa mengubah perannya.
- **Statistik di dashboard** `/admin` (khusus administrator): ringkasan, klik per layanan, per sumber, per hasil, dan per seksi, dengan filter seksi dan periode 7, 30, atau 90 hari (AC17).
- **Log audit** (baca saja, khusus administrator) dari `activity_log`. Perubahan `User` (tanpa sandi dan 2FA) dan pengaturan kini ikut tercatat.
- Kejadian baru di `app_events`: `access.allowed`, `access.denied`, `auth.login.failed` (modul hub), `auth.logout`, `auth.mfa.enabled`, `auth.mfa.disabled`, `user.mfa_reset`, `user.imported`, `user.emergency_admin_set`, `settings.changed`, `office_ip.temporary_added`, `office_ip.temporary_removed`, `office_ip.changed`, `office_ip.refresh_failed` (lihat kamus data) (AC14).
- Rate limit: `/go` 60/menit per pengguna (tamu per IP); login sandi darurat dan TOTP 5/menit per IP; login Google 5/menit per sesi dan 30/menit per IP.
- Pembersihan harian `click_logs` dan `login_logs` lewat `model:prune` sesuai retensi di Pengaturan.
- Tombol Masuk/Keluar di kepala halaman katalog.
- Tes: AC02 (Socialite fake), AC03, AC04, AC05 (resolver DNS palsu, `travel`), AC07, AC14, AC17, setiap AccessRule, impor CSV, rate limit, dan aturan arsitektur baru (aturan akses final dan mengimplementasikan `AccessRule`, kontrak Shared berupa interface).

### Diubah (S2)

- Login sandi bawaan Filament (`/admin/login`) dihapus; tamu panel diarahkan ke `/masuk`.
- `CreateService` dan isian aturan akses memakai nilai dari Pengaturan > Akses bawaan.
- `AdminUserSeeder` menandai admin lokal sebagai akun darurat.
- `.env.example`: `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`, dan `SESSION_SECURE_COOKIE`.

### Dihapus (S2)

- Halaman placeholder `go-pending` dan kejadian `application.open_requested` dari S1 ([ADR 0002](docs/adr/0002-katalog-tanpa-url-dan-placeholder-go.md) keputusan 3 digantikan ADR 0003).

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
