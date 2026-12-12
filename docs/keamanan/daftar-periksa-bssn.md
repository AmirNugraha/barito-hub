# Daftar periksa keamanan aplikasi web: Peraturan BSSN 4/2021

- **Aplikasi:** Barito Hub v1.0 (`hub.bpdasbarito.or.id`)
- **Acuan:** Peraturan BSSN 4/2021 Pasal 26 dan 27 (13 kategori standar teknis keamanan aplikasi SPBE berbasis web), `docs/RANCANGAN-TEKNIS.md` bagian Login dan keamanan
- **Diisi:** S3, 11 Desember 2026, oleh tim pengembang. Diverifikasi ulang staf IT di staging sebelum rilis (kolom "Cek staging").
- **Bahan audit (BSSN 8/2024):** dokumen ini, laporan ZAP (artefak CI `zap-baseline`), hasil tes otomatis, log `app_events`, dan `activity_log`.

Status:

- **Terpenuhi**: kontrol ada di kode dan punya tes otomatis.
- **Sebagian**: kontrol ada, tetapi sebagian bergantung pada konfigurasi server atau proses manual.
- **Tindakan**: perlu dikerjakan instansi atau staf IT di luar kode.

## Ringkasan

| Kategori | Status |
| --- | --- |
| a. Autentikasi | Terpenuhi |
| b. Manajemen sesi | Terpenuhi |
| c. Kontrol akses | Terpenuhi (pembatasan IP panel opsional: Tindakan) |
| d. Validasi input | Terpenuhi (URL `http://` intranet: Sebagian) |
| e. Kriptografi | Terpenuhi (prosedur rotasi kunci: Sebagian) |
| f. Penanganan eror dan log | Terpenuhi |
| g. Proteksi data | Sebagian (permintaan subjek data diproses manual) |
| h. Keamanan komunikasi | Sebagian (AutoSSL dan HTTPS bergantung hosting) |
| i. Pengendalian kode berbahaya | Terpenuhi |
| j. Logika bisnis | Terpenuhi |
| k. File | Terpenuhi |
| l. Keamanan API | Terpenuhi (belum ada API publik) |
| m. Keamanan konfigurasi | Sebagian (izin `.env` dan document root diatur di server) |

## Rincian per kategori

### a. Autentikasi

| Kontrol | Bukti | Status | Cek staging |
| --- | --- | --- | --- |
| Login Google OAuth 2.0, cakupan `openid email profile`, hanya email terverifikasi yang terdaftar dan aktif | `app/Modules/Hub/Actions/Auth`, `tests/Feature/Hub/GoogleLoginTest.php` | Terpenuhi | ☐ |
| TOTP wajib untuk administrator dan operator; kode tidak bisa dipakai ulang; kode pemulihan | `AdminPanelProvider` (`isRequired: true`), `tests/Feature/Hub/TwoFactorLoginTest.php` | Terpenuhi | ☐ |
| Pembatasan percobaan: login sandi darurat dan TOTP 5/menit per IP; Google 5/menit per sesi dan 30/menit per IP | `HubServiceProvider::configureRateLimiting`, `SecurityTest` (6 percobaan darurat → 429) | Terpenuhi | ☐ |
| Akun darurat: sandi acak 20 karakter (bcrypt), lewat `/masuk/darurat` yang tidak ditautkan, tetap wajib TOTP | `hub:emergency-admin`, ADR 0003 | Terpenuhi | ☐ |
| Login sandi Filament dimatikan, jadi tidak ada jalan masuk kedua | `AdminPanelProvider` tanpa `->login()` | Terpenuhi | ☐ |
| Akun uji `/masuk/uji` hanya terdaftar di `APP_ENV` local/testing dan butuh `HUB_LOCAL_LOGIN=true`; hanya akun `@uji.barito-hub.test`; TOTP tetap diminta (ADR 0012). Pastikan di staging dan produksi `/masuk/uji` menjawab 404 | `LocalLogin`, `LocalLoginTest` | Terpenuhi | ☐ |

### b. Manajemen sesi

| Kontrol | Bukti | Status | Cek staging |
| --- | --- | --- | --- |
| ID sesi diperbarui setelah login dan setelah TOTP | `CompleteLogin`, `SecurityTest` ("ID sesi berganti setelah TOTP") | Terpenuhi | ☐ |
| Cookie `HttpOnly`, `SameSite=Lax`, `Secure` di production, isi sesi terenkripsi | `config/session.php`, `SecurityTest` (flag cookie) | Terpenuhi | ☐ |
| Lama sesi tanpa aktivitas dari Pengaturan > Login (bawaan 120 menit, 15–720) | `ApplyLoginSettings`, `SettingsTest` | Terpenuhi | ☐ |
| Keluar menghapus sesi dan token CSRF | `LogoutController` | Terpenuhi | ☐ |

### c. Kontrol akses

| Kontrol | Bukti | Status | Cek staging |
| --- | --- | --- | --- |
| Policy per model; operator layanan dibatasi ke layanannya sendiri | `app/Modules/Hub/Policies`, `OperatorScopeTest` | Terpenuhi | ☐ |
| `/go` memeriksa login, terdaftar, peran, seksi, dan jaringan kantor secara berurutan | `CheckServiceAccess`, `tests/Feature/Hub/Access/AccessRulesTest.php`, `GoTest` | Terpenuhi | ☐ |
| URL aplikasi wajib login atau khusus kantor tidak dicetak di HTML katalog | ADR 0002, `CatalogTest` (AC01) | Terpenuhi | ☐ |
| Berkas diunduh lewat `/berkas/{uuid}` dengan `StoredFilePolicy` (umum, internal, terbatas) | `ServeStoredFile`, `FilesTest` | Terpenuhi | ☐ |
| URL record panel memakai ULID (`public_id`), bukan ID angka berurutan; ID angka menghasilkan 404 (ADR 0011) | `HasPublicId`, `tests/Feature/Shared/PublicIdTest.php` | Terpenuhi | ☐ |
| Menu Pengaturan, statistik, dan log audit khusus administrator | `Gate::define` di `HubServiceProvider`, `SettingsTest`, `StatisticsTest` | Terpenuhi | ☐ |
| Panel `/admin` dibatasi IP kantor | Opsional di rancangan; ditunda sampai setelah UAT | Tindakan | ☐ |

### d. Validasi input

| Kontrol | Bukti | Status | Cek staging |
| --- | --- | --- | --- |
| Validasi sisi server: aturan form Filament dijalankan Livewire di server; Action Pengaturan, impor CSV, dan unggahan memvalidasi ulang sendiri | `app/Modules/Hub/Filament`, `UpdateGroupSettings`, `ImportEmployees`, `UploadInspector`, `SettingsTest`, `ImportEmployeesTest` | Terpenuhi | ☐ |
| URL aplikasi: hanya `http(s)://` atau path relatif (tolak `javascript:` dan skema lain). `http://` masih diterima untuk aplikasi di jaringan kantor yang belum ber-HTTPS | `ApplicationsRelationManager` (regex), `ServicePanelTest` | Sebagian | ☐ ganti aplikasi publik ke `https://` |
| Query builder dan Eloquent dengan parameter binding; tidak ada SQL mentah dari masukan pengguna | Arch test `ControllersTest`, review kode | Terpenuhi | ☐ |
| Blade escaping `{{ }}`; tidak ada `{!! !!}` untuk masukan pengguna | Review kode | Terpenuhi | ☐ |
| CSRF di semua form POST (middleware `web`) | Bawaan Laravel | Terpenuhi | ☐ |

### e. Kriptografi

| Kontrol | Bukti | Status | Cek staging |
| --- | --- | --- | --- |
| Enkripsi AES-256-CBC (`APP_KEY`) untuk sesi dan rahasia TOTP; hash bcrypt untuk sandi | `config/app.php`, cast `encrypted` di `User` | Terpenuhi | ☐ |
| IP dan email di log disimpan sebagai HMAC-SHA256 (`IdentifierHasher`) | `IdentifierHasher`, `GoTest`, `GoogleLoginTest` | Terpenuhi | ☐ |
| Arsip backup terenkripsi AES-256 | `config/backup.php`, `BackupTest`, uji manual (lihat backup-dan-pemulihan.md) | Terpenuhi | ☐ |
| Rotasi `APP_KEY` bila bocor | Prosedur di `docs/operasional/prosedur-insiden.md` langkah 6. Catatan: rotasi membatalkan semua sesi, rahasia TOTP, dan hash IP lama | Sebagian | ☐ |

### f. Penanganan eror dan log

| Kontrol | Bukti | Status | Cek staging |
| --- | --- | --- | --- |
| `APP_DEBUG=false` di production | `.env.production.example`, `SecurityTest`, `hub:health` (gagal bila debug menyala di production) | Terpenuhi | ☐ |
| Halaman eror umum berbahasa Indonesia tanpa jejak tumpukan (403, 404, 419, 429, 500, 503) | `resources/views/errors`, `SecurityTest` | Terpenuhi | ☐ |
| Log tanpa sandi, token, kode, atau cookie; email disamarkan | `RedactSensitiveData` (tap di semua channel), `SecurityTest` | Terpenuhi | ☐ |
| Eror tak tertangani dicatat `system.error` (tanpa pesan), dibatasi 1/menit per kelas | `RecordSystemError`, `SecurityTest` | Terpenuhi | ☐ |
| Semua kejadian penting dicatat di `app_events` (hanya ditambah) | `EventRecorder`, `AppEventTest`, `AuthEventsTest` (AC14) | Terpenuhi | ☐ |
| Waktu server tersinkron | NTP dikelola Rumahweb; zona `Asia/Makassar` | Sebagian | ☐ |

### g. Proteksi data

| Kontrol | Bukti | Status | Cek staging |
| --- | --- | --- | --- |
| Data pegawai minimum (nama, NIP, unit, email, ID Google) | `docs/data/kamus-data.md`, `docs/pdp/rekaman-pemrosesan.md` | Terpenuhi | ☐ |
| IP di-hash di log; email tersamar di `login_logs` | ADR 0003, `GoTest`, `GoogleLoginTest` | Terpenuhi | ☐ |
| Retensi: log klik, login, dan kejadian dibersihkan setelah masa simpan (bawaan 12 bulan) setelah direkap | `hub:prune-logs`, `RetentionTest`, ADR 0004 | Terpenuhi | ☐ |
| Kebijakan privasi di `/tentang#privasi` dengan angka retensi dari Pengaturan | `IdentityPrivacyTest` | Terpenuhi | ☐ |
| Tidak ada permintaan ke layanan luar dari halaman (font dan avatar lokal) | `SecurityTest` (tanpa bunny/ui-avatars), CSP `'self'` | Terpenuhi | ☐ |
| Data dan backup di server Indonesia (PP 71/2019) | Hosting Rumahweb; disk `local` dan `backups` | Terpenuhi | ☐ |
| Permintaan akses, perbaikan, dan penghapusan data oleh pegawai | Proses manual oleh staf IT (RoPA bagian Hak subjek data) | Sebagian | ☐ |

### h. Keamanan komunikasi

| Kontrol | Bukti | Status | Cek staging |
| --- | --- | --- | --- |
| HTTP dialihkan ke HTTPS (301), kecuali `/up` | `ForceHttps`, `SecurityTest` | Terpenuhi | ☐ |
| HSTS `max-age=31536000; includeSubDomains` lewat HTTPS | `SecurityHeaders`, `SecurityTest` | Terpenuhi | ☐ |
| Sertifikat AutoSSL untuk subdomain | cPanel Rumahweb (`docs/operasional/deploy.md`) | Tindakan | ☐ |
| Koneksi keluar (Google OAuth, DNS DDNS) lewat HTTPS/DNS standar | Socialite, `PhpHostResolver` | Terpenuhi | ☐ |
| `TRUSTED_PROXIES` dikosongkan kecuali hosting di balik proxy yang dikenal, agar header `X-Forwarded-*` palsu diabaikan | `config/hub.php`, `.env.production.example` | Sebagian | ☐ cek apakah `$request->ip()` = IP klien asli |

### i. Pengendalian kode berbahaya

| Kontrol | Bukti | Status | Cek staging |
| --- | --- | --- | --- |
| `composer audit` di CI | `.github/workflows/ci.yml` job `quality` | Terpenuhi | n/a |
| `npm audit --audit-level=high` di CI | job `assets` | Terpenuhi | n/a |
| Analisis statis (Larastan level 6), gaya kode (Pint), aturan arsitektur Pest (`preset()->security()`, tanpa fungsi debug) | job `quality`, `tests/Arch` | Terpenuhi | n/a |
| Hanya paket yang aktif dirawat; pembaruan bulanan | Jadwal pemeliharaan di rancangan | Sebagian | n/a |
| Review kode sebelum merge | Pull request ke `main` | Tindakan | n/a |

### j. Logika bisnis

| Kontrol | Bukti | Status | Cek staging |
| --- | --- | --- | --- |
| Pemeriksaan akses berurutan dan tidak bisa dilompati (satu titik keluar URL di `/go`) | `CheckServiceAccess`, `AccessRulesTest` | Terpenuhi | ☐ |
| Rate limit `/go` 60/menit per akun (tamu per IP) | `SecurityTest` (permintaan ke-61 → 429) | Terpenuhi | ☐ |
| Rate limit login 5/menit | `SecurityTest` | Terpenuhi | ☐ |
| Rate limit unduhan berkas 120/menit | `FilesTest` | Terpenuhi | ☐ |
| Tautan unduh (berkas, template, laporan) bertanda tangan dan berbatas waktu 30–60 menit; tautan yang diubah atau kedaluwarsa ditolak 403, Policy tetap diperiksa (ADR 0011) | `SignedLink`, `tests/Feature/Shared/SignedLinksTest.php` | Terpenuhi | ☐ |
| Tes AC11 terpusat | `tests/Feature/Shared/SecurityTest.php` | Terpenuhi | n/a |

### k. File

| Kontrol | Bukti | Status | Cek staging |
| --- | --- | --- | --- |
| Aturan per kategori: ekstensi, MIME dari isi berkas (finfo), ukuran | `FileCategory`, `UploadInspector`, `FilesTest` | Terpenuhi | ☐ |
| Ekstensi palsu ditolak (PHP berekstensi .png, HTML berekstensi .svg, ekstensi ganda) | `FilesTest` | Terpenuhi | n/a |
| SVG dibersihkan (skrip, `on*`, `javascript:`, `foreignObject`, rujukan luar); DOCTYPE/XXE ditolak | `SvgSanitizer`, `tests/Unit/Shared/SvgSanitizerTest.php` | Terpenuhi | n/a |
| Nama berkas disimpan sebagai UUID di disk privat (`storage/app/private`), tidak di `public/` | `StoreUploadedFile`, `FilesTest` | Terpenuhi | ☐ |
| Unduhan dengan `nosniff`, `Content-Disposition`, dan CSP `sandbox` untuk SVG | `ServeStoredFile`, `FilesTest` | Terpenuhi | ☐ |
| Batas unggah PHP (`upload_max_filesize` ≥ 10 MB untuk S4) | MultiPHP INI Editor | Tindakan | ☐ |

### l. Keamanan API

| Kontrol | Bukti | Status | Cek staging |
| --- | --- | --- | --- |
| Belum ada API publik; API katalog baru di Tahap 5 | Rancangan, `routes/` | Terpenuhi | n/a |
| Endpoint Livewire memakai CSRF dan sesi yang sama | Bawaan Livewire | Terpenuhi | n/a |
| Kunci rahasia (Google client secret, sandi backup) hanya di `.env` | `.env.production.example`, arch test `env()` hanya di config | Terpenuhi | ☐ |

### m. Keamanan konfigurasi

| Kontrol | Bukti | Status | Cek staging |
| --- | --- | --- | --- |
| Header keamanan: CSP bernonce, `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, COOP | `SecurityHeaders`, `SecurityTest` | Terpenuhi | ☐ |
| `X-Powered-By` dihapus | `SecurityHeaders` | Terpenuhi | ☐ |
| Kode di luar `public_html`; document root ke `public/` | `docs/operasional/deploy.md` | Tindakan | ☐ |
| `.env` izin 600 | `docs/operasional/deploy.md` | Tindakan | ☐ |
| Direktori listing mati (`Options -Indexes`) | `public/.htaccess` | Sebagian | ☐ buka `/build/` harus 403/404 |
| `php artisan optimize` (config dan route cache) | `docs/operasional/deploy.md` | Tindakan | ☐ |
| Pemeriksaan kesehatan berkala | `hub:health`, `OperationsTest` | Terpenuhi | ☐ |

## CSP: pengecualian yang diterima

| Arahan | Alasan | Mitigasi |
| --- | --- | --- |
| `script-src 'unsafe-eval'` | Alpine.js (dipakai Livewire dan Filament) mengevaluasi ekspresi `x-data` dengan `new Function` | Semua `<script>` wajib bernonce, jadi skrip sisipan tidak berjalan; keluaran Blade di-escape |
| `style-src 'unsafe-inline'` | Filament memakai `<style>` inline dan atribut `style` tanpa nonce | Gaya tidak dapat menjalankan skrip; `img-src` dan `connect-src` hanya `'self'` |

ZAP menilai keduanya **Medium** (aturan 10055 diset WARN di `.zap/rules.tsv`). Ditinjau ulang saat Filament menyediakan build Alpine yang ramah CSP (ADR 0004).

## Pemindaian OWASP ZAP

1. **CI (otomatis, setiap push):**
   - job `zap` menjalankan `zaproxy/action-baseline` (pemindaian pasif dengan spider) terhadap aplikasi berkonfigurasi production di runner;
   - job gagal bila ada temuan risiko High;
   - laporan HTML/JSON/MD diunggah sebagai artefak `zap-baseline`.
2. **Pemindaian penuh (manual, sebelum rilis v1.0 dan setiap rilis mayor) ke staging `hub-staging`, bukan produksi:**
   1. Pastikan staging memakai database salinan tanpa data pegawai asli, atau data contoh dari seeder.
   2. Jalankan:

      ```bash
      docker run --rm -v "$PWD:/zap/wrk" ghcr.io/zaproxy/zaproxy:stable zap-full-scan.py \
        -t https://hub-staging.bpdasbarito.or.id -c .zap/rules.tsv -r zap-full.html -J zap-full.json
      ```

   3. Simpan `zap-full.html` di folder bukti audit. Temuan High wajib diperbaiki sebelum rilis; Medium ditindaklanjuti atau dicatat alasannya di tabel di atas.
   4. Isi hasil:

      | Tanggal | Target | High | Medium | Low | Petugas |
      | --- | --- | --- | --- | --- | --- |
      | | | | | | |

## Mitigasi karena satu akun cPanel dengan WordPress

| Langkah | Penanggung jawab | Frekuensi | Status |
| --- | --- | --- | --- |
| Perbarui inti WordPress, tema, dan plugin | Staf IT | Mingguan | ☐ |
| Hapus plugin dan tema yang tidak dipakai | Staf IT | Sekali, lalu per 3 bulan | ☐ |
| Pasang plugin keamanan atau WAF di WordPress | Staf IT | Sekali | ☐ |
| User database hub terpisah, hak hanya ke database hub | Staf IT | Saat deploy | ☐ |
| Batasi akses FTP; pakai SFTP/SSH dengan kunci | Staf IT | Saat deploy | ☐ |
| `.env` hub izin 600, kode hub di luar `public_html` | Staf IT | Saat deploy | ☐ |
| Rencanakan pemisahan ke akun cPanel sendiri bila hosting memungkinkan | Kepala Subbagian TU | Ditinjau tiap tahun | ☐ |

## Tanda tangan verifikasi staging

| Peran | Nama | Tanggal | Paraf |
| --- | --- | --- | --- |
| Staf IT (pemeriksa) | | | |
| Pengembang | | | |
