# ADR 0004: Pengerasan keamanan, infrastruktur berkas, retensi setelah rekap, dan backup

- Status: Diterima
- Tanggal: 11 Desember 2026
- Sprint: S3 Pengerasan dan backup (Tahap 1, v1.0)
- Acuan: `docs/RANCANGAN-TEKNIS.md` v1.4, bagian Login dan keamanan (13 kategori BSSN), Penyimpanan berkas, Pencatatan kejadian, Pemeliharaan dan backup, Kepatuhan, AC11, AC12

## Konteks

S3 menyiapkan rilis v1.0. Beberapa hal tidak dijawab tuntas oleh dokumen rancangan, atau bertabrakan dengan cara kerja paket:

1. Filament v5 dan Livewire 4 memberi `nonce` ke `<script>` lewat `Vite::cspNonce()`. Namun `<style>` inline dan atribut `style` tidak diberi nonce, dan Alpine (bukan build CSP) memakai `new Function`.
2. Panel Filament bawaan memuat font dari `fonts.bunny.net` dan avatar dari `ui-avatars.com`. Avatar itu mengirim **nama pegawai** ke layanan luar, bertentangan dengan UU 27/2022 dan PP 71/2019.
3. Rancangan menyebut `app_events` "hanya ditambah, tidak pernah diubah atau dihapus", tetapi juga "data mentah disimpan 12 bulan, rekap harian disimpan permanen".
4. Statistik per seksi (AC17, AC18) membaca unit pengguna dari `users`. Setelah log mentah dibersihkan, angka per seksi hilang bila rekap tidak menyimpan unit.
5. Model data merancang tabel berkas dengan kolom Google Drive (Tahap 5), dan aturan unggah per kategori belum punya tempat di kode.
6. Rancangan menyebut backup file unggahan mingguan disimpan 8 minggu, sedangkan backup database harian disimpan 30 hari.

## Keputusan

### 1. CSP dengan nonce, `unsafe-eval` untuk skrip, dan `unsafe-inline` untuk gaya

Middleware `SecurityHeaders` dipasang untuk semua request.

- **CSP**:
  - `default-src 'self'`
  - `script-src 'self' 'nonce-…' 'unsafe-eval'`
  - `style-src 'self' 'unsafe-inline'`
  - `img-src 'self' data:`, `font-src 'self' data:`, `connect-src 'self'`
  - `frame-ancestors 'none'`, `form-action 'self'`, `base-uri 'self'`, `object-src 'none'`
- **Header lain**: `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, dan `Cross-Origin-Opener-Policy`.
- **HSTS** hanya dikirim lewat HTTPS. `ForceHttps` mengalihkan HTTP ke HTTPS (301) kecuali `/up`.

`unsafe-eval` dan `unsafe-inline` adalah harga Filament dan Livewire. Risikonya diterima karena:

- skrip tetap wajib bernonce, jadi skrip sisipan tidak jalan;
- semua keluaran Blade di-escape;
- ZAP menilai keduanya Medium, bukan High.

Keputusan ini ditinjau ulang bila Filament menyediakan build Alpine yang ramah CSP.

### 2. Tanpa permintaan ke layanan luar dari panel

- Font Inter disajikan dari `public/fonts/filament` (`LocalFontProvider`, berkas dari `php artisan filament:assets`).
- Avatar diganti `InitialsAvatarProvider`: SVG data URI berisi inisial, dibuat di server.
- CSP `'self'` juga menahan regresi.

### 3. `app_events` dibersihkan hanya setelah direkap

- Model `AppEvent` tetap melempar eksepsi saat `updating` dan `deleting`. Tidak ada kode aplikasi yang bisa mengubah atau menghapus lewat Eloquent.
- Satu-satunya jalur hapus adalah Action `PruneExpiredRecords`, dijalankan `hub:prune-logs` (02.00). Untuk setiap tabel dengan kontrak `RetentionTarget`:
  1. Batas = awal hari ini (WITA) dikurangi masa simpan dari Pengaturan > Data.
  2. Setiap hari di bawah batas yang belum tercatat di `daily_rollups` direkap dulu.
  3. Bila rekap satu hari gagal, penghapusan berhenti sebelum hari itu.
  4. Baris dihapus lewat query builder per 1000 id.
  5. Kejadian `data.pruned` dicatat (tabel, jumlah, batas, masa simpan).
- `hub:rollup-daily` (00.30) mengisi semua hari yang belum direkap sampai kemarin. Hari yang log mentahnya sudah dibersihkan tidak direkap ulang, agar rekap permanen tidak tertimpa data yang tidak lengkap.
- Masa simpan app_events (`event_retention_months`, bawaan 12) ada di Pengaturan > Data bersama log klik dan login. Batas bawah 3 bulan, karena dashboard membaca log mentah sampai 90 hari.
- Tes `RetentionTest` memastikan hanya kelas retensi Shared yang menyebut tabel `app_events`.

### 4. `click_stats_daily` menyimpan `unit_id`

- Kolom rekap: date, service_id, application_id, **unit_id**, source, result, total.
- `unit_id` tidak ada di Model data v1.4. Kolom ini ditambah agar laporan per seksi tetap ada setelah log mentah dibersihkan. Nilainya diambil dari unit pengguna saat rekap dibuat.
- Indeks tidak unik karena `unit_id` bisa NULL (klik tamu). Rekap satu hari selalu dihapus lalu ditulis ulang dalam satu transaksi.
- `login_logs` tidak punya rekap terpisah. Jumlah login per hari sudah ada di `event_stats_daily` lewat kejadian `auth.*`.

### 5. Infrastruktur berkas di `app/Shared/Files`

- **`stored_files`**:
  - id UUID; kategori, klasifikasi (`umum`, `internal`, `terbatas`), dan disk;
  - path dengan nama UUID, nama asli (metadata saja), MIME hasil deteksi, ekstensi, ukuran, dan SHA-256;
  - pemilik dan morph `fileable`; soft delete.
- **Kolom Drive** (`remote_id`, status, percobaan) **ditunda ke Tahap 5** dan ditambah lewat migrasi baru saat dibangun.
- **Aturan per kategori** ada di enum `FileCategory`: ekstensi, MIME per ekstensi, ukuran, dan klasifikasi.
  - Pemeriksaan memakai `finfo` atas isi berkas, ditambah `getimagesize` untuk gambar.
  - SVG dibersihkan `SvgSanitizer`: DOMDocument dengan `LIBXML_NONET`, DOCTYPE dan entitas ditolak, daftar izin elemen dan atribut. Tidak ada paket baru.
- **Unduhan** hanya lewat `GET /berkas/{uuid}` (rate limit 120/menit):
  - `ServeStoredFile` + `StoredFilePolicy`: umum untuk semua, internal untuk pegawai aktif, terbatas untuk pemilik dan administrator;
  - tamu yang meminta berkas non-umum diarahkan ke `/masuk`;
  - SVG disajikan dengan CSP `sandbox`;
  - `file.downloaded` dicatat untuk berkas non-umum saja, agar logo tidak membanjiri log.
- **Pemakaian awal**:
  - logo di Pengaturan > Identitas (umum, 1 MB, PNG/JPG/WebP/SVG); logo lama dihapus saat diganti;
  - impor CSV pegawai (terbatas, 1 MB, `.csv`).
- **Template surat DOCX (S4)** cukup menambah satu kasus di `FileCategory`.

### 6. Backup harian berisi database dan berkas privat, disimpan 30 hari

- spatie/laravel-backup 10 membuat satu arsip berisi dump MySQL dan `storage/app/private` (tanpa `livewire-tmp` dan `imports`).
- Arsip dienkripsi AES-256 dengan `BACKUP_ARCHIVE_PASSWORD`, disimpan di disk `backups` (`BACKUP_PATH` di luar `public_html`).
- Jadwal: `backup:clean` 00.50, `backup:run` 01.00, `backup:monitor` 08.00. Masa simpan `keep_all_backups_for_days` 30.
- **Perbedaan dari rancangan**: berkas unggahan ikut dibackup **harian, disimpan 30 hari**, bukan mingguan 8 minggu. Volume berkas Tahap 1 kecil (logo, impor sementara), sehingga satu arsip lebih sederhana untuk dipulihkan. Ditinjau ulang saat template dan foto BMN membuat arsip besar.
- **Email** hanya dikirim saat gagal (`BACKUP_NOTIFICATION_EMAIL`). Semua hasil dicatat `backup.*` di `app_events`. Backup tanpa sandi di production memunculkan `backup.unencrypted` dan `hub:health` gagal.

### 7. Lain-lain

- **Log**: Monolog tap `RedactSensitiveData` di semua channel menyembunyikan kunci rahasia dan menyamarkan email.
- **Eror**: halaman eror umum berbahasa Indonesia; `system.error` dicatat tanpa pesan, paling banyak 1 per menit per kelas eksepsi.
- **Sesi**: cookie dienkripsi, `HttpOnly`, `SameSite=Lax`, dan `Secure` di production.
- **Proxy**: `TRUSTED_PROXIES` dibaca dari `config/hub.php`, bukan `env()` di bootstrap, agar tetap jalan setelah `config:cache`.
- **`hub:health`**: memeriksa database, disk, umur dan enkripsi backup, detak cron (`schedule:run`), antrean, rekap, dan `APP_DEBUG`.
- **ZAP**: CI menjalankan baseline pasif dan gagal bila ada temuan High. Pemindaian penuh dijalankan manual ke staging.

## Konsekuensi

- Perlu `php artisan filament:assets` di setiap deploy, karena font panel ada di `public/fonts` (diabaikan Git).
- Rekap harian menjadi sumber laporan jangka panjang. Laporan lebih dari 90 hari (S8) harus membaca `click_stats_daily` dan `event_stats_daily`, bukan log mentah.
- Berkas yang sudah tersimpan tetapi tidak jadi dipakai (misalnya Pengaturan gagal disimpan setelah logo diunggah) tetap ada di disk. Volumenya kecil; pembersihan berkas yatim dijadwalkan bersama template S4.
- Ketentuan "app_events tidak pernah dihapus" kini berarti: tidak pernah oleh kode aplikasi biasa, hanya oleh perintah retensi setelah rekap. Dokumen rancangan perlu disesuaikan pada revisi berikutnya.
