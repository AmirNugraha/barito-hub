# CLAUDE.md — Barito Hub

Petunjuk tetap untuk Claude Code di repositori ini. Baca file ini di awal setiap sesi.

## Konteks proyek
- Barito Hub adalah portal internal BPDAS Barito (Kementerian Kehutanan) di `hub.bpdasbarito.or.id`. Isinya katalog layanan dan tautan aplikasi, login pegawai, serta modul Persuratan (register nomor) dan BMN.
- Pemakainya lintas unit kerja: Pimpinan Balai, Subbagian Tata Usaha, Seksi Penguatan Kelembagaan, Seksi Perencanaan dan Evaluasi, dan Seksi Rehabilitasi Hutan dan Lahan.
- Acuan tunggalnya adalah `docs/RANCANGAN-TEKNIS.md` (v1.7). Jika permintaan bertentangan dengan dokumen itu, berhenti dan tanyakan dulu; jangan menebak.
- Pengerjaan mengikuti sprint di bagian "Urutan implementasi (backlog per sprint)". Kerjakan hanya cakupan sprint yang sedang diminta.

## Stack (jangan diganti tanpa persetujuan)
- PHP 8.5, Laravel 13, MySQL 8 atau MariaDB 10.6+
- Filament v5 dengan tiga panel: `/admin`, `/persuratan`, `/bmn`
- Livewire 4, Blade, dan Tailwind untuk sisi pengguna. Tidak memakai React, Vue, atau Inertia.
- Paket: Laravel Socialite (Google), spatie/laravel-permission, spatie/laravel-settings, spatie/laravel-activitylog, spatie/laravel-backup, chillerlan/php-qrcode
- Kualitas: Pest (termasuk `arch()`), Larastan level 6 atau lebih, Laravel Pint, GitHub Actions
- Sebelum memakai API sebuah paket, pastikan versinya lewat `composer show` dan dokumentasi resminya. Jangan menebak API dari versi lama.

## Batasan hosting (cPanel Rumahweb, shared hosting)
- Tidak ada proses yang berjalan terus: tanpa Supervisor, Reverb/WebSocket, Redis, atau Node di server.
- Queue dijalankan lewat scheduler (`queue:work --stop-when-empty`) dari satu cron `schedule:run`.
- Cache dan sesi memakai driver database atau file.
- Aset dibangun di CI (`npm run build`), lalu `public/build` ikut di-deploy.
- Data "realtime" memakai polling (`wire:poll`, polling widget Filament), bukan push.

## Arsitektur kode
- Modular monolith: `app/Modules/{Hub,Persuratan,Bmn}` dan `app/Shared`. Modul konsep `Insight` belum dibuat.
- Prefiks tabel per modul: `surat_` untuk Persuratan dan `bmn_` untuk BMN. Tabel inti hub tanpa prefiks.
- Modul tidak boleh memakai model modul lain secara langsung, hanya lewat interface di `app/Shared/Contracts`. Aturan ini dijaga tes di `tests/Arch`.
- Controller tipis. Satu use case dibuat sebagai satu kelas Action. Validasi lewat Form Request, masukan lewat DTO, hak akses lewat Policy, dan efek samping lewat Event dan Listener.
- Pemeriksaan akses memakai rangkaian `AccessRule`: LoginRequired, RegisteredUser, Role, Unit, OfficeNetwork, dirangkai oleh `CheckServiceAccess`.
- Semua kejadian penting dicatat ke `app_events` lewat `EventRecorder`. Tabel ini hanya ditambah, tidak pernah diubah atau dihapus oleh aplikasi.
- Berkas disimpan lewat disk Laravel Filesystem (disk privat di hosting). Jangan memanggil layanan penyimpanan eksternal secara langsung.

## Konvensi
- Nama kelas, tabel, dan kolom berbahasa Inggris. Semua teks antarmuka berbahasa Indonesia di `lang/id`. Zona waktu `Asia/Makassar` (WITA).
- PSR-12 lewat Pint. Pesan commit mengikuti Conventional Commits, misalnya `feat(hub): ...`.
- Tidak ada URL, kredensial, atau IP yang ditulis langsung di kode: semua lewat `.env`, `config/`, atau menu Pengaturan.
- Setiap migrasi harus bisa di-rollback. Seeder harus aman dijalankan ulang (idempotent).

## Keamanan dan kepatuhan (wajib)
- Ikuti 13 kategori kontrol Peraturan BSSN 4/2021, sesuai tabel di dokumen rancangan.
- Login Google hanya untuk email yang terdaftar dan aktif. TOTP wajib untuk administrator dan operator.
- URL aplikasi yang wajib login atau khusus jaringan kantor tidak boleh tercetak di HTML katalog.
- IP disimpan dalam bentuk hash. Data pegawai seminimal mungkin. Jangan mencatat kata sandi, token, atau isi berkas ke log.
- Data dan berkas tetap di hosting di Indonesia (PP 71/2019). Jangan mengirim data pribadi ke layanan luar.
- Fitur Tahap 5 (Google Drive, otomasi NAS, pengecekan cerdas, AI, API katalog) belum boleh dibangun kecuali diminta secara eksplisit.

## Perintah
- Tes: `php artisan test` atau `./vendor/bin/pest`. Saat memperbaiki, jalankan dulu hanya tes yang gagal.
- Analisis statis: `./vendor/bin/phpstan analyse`
- Gaya kode: `./vendor/bin/pint`
- Lokal: Laragon, folder `barito-hub`, alamat `http://barito-hub.test` (diputuskan saat S0; dokumen rancangan menyebut `hub-barito`)
- PHP lokal saat ini 8.3 (Laragon belum punya 8.5); `composer.json` memakai `"php": "^8.3"`, dan CI menguji PHP 8.5 serta 8.3. Jangan memakai fitur khusus PHP 8.4/8.5 selama lokal masih 8.3.
- Biner Laragon belum ada di PATH shell Claude Code: pakai `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe`, `C:\laragon\bin\composer\composer.phar`, dan `C:\laragon\bin\nodejs\node-v22`.

## Definition of Done (setiap sprint)
1. Pint, Larastan, dan seluruh tes Pest lulus. Cakupan minimal 70% pada folder Actions dan Infrastructure.
2. Kriteria penerimaan (AC) sprint itu punya tes otomatis.
3. `CHANGELOG.md` diperbarui. Keputusan penting dicatat sebagai ADR di `docs/adr/`.
4. Akhiri sesi dengan ringkasan: apa yang dibuat, perintah yang dijalankan beserta hasilnya, hal yang belum selesai, dan usulan pesan commit.
