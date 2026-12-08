# Prompt S0: Fondasi proyek (Tahap 1, v1.0)

Baca `CLAUDE.md` dan bagian berikut dari `docs/RANCANGAN-TEKNIS.md`:
- Ringkasan keputusan
- Arsitektur kode
- Tech stack
- Model data (users, units, app_events)
- Pengguna dan peran
- Tahapan pengembangan dan peluncuran lintas seksi (tabel unit kerja)
- Pencatatan kejadian dan analisis cerdas (lapis 1 saja)

Setelah itu, susun rencana kerja sebelum menulis kode.

## Tujuan
Membuat kerangka proyek Barito Hub yang siap dikembangkan modul demi modul, dengan kualitas kode dijaga otomatis sejak hari pertama.

## Tugas
1. Buat proyek Laravel 13 baru di folder ini, tanpa starter kit. Atur `APP_NAME=Barito Hub`, locale `id`, dan timezone `Asia/Makassar`. Siapkan koneksi MySQL `hub_barito` di `.env.example`.
2. Pasang Livewire 4, Filament v5, spatie/laravel-permission, spatie/laravel-activitylog, spatie/laravel-settings, spatie/laravel-backup, Pest (dengan plugin arch), Larastan, dan Pint. Pastikan setiap versi kompatibel dengan PHP 8.5 dan Laravel 13.
3. Buat struktur `app/Modules/Hub`, `app/Modules/Persuratan`, `app/Modules/Bmn`, dan `app/Shared`, masing-masing dengan service provider sendiri. Buat juga `config/modules.php` untuk mengaktifkan atau mematikan tiap modul. Modul Persuratan dan BMN cukup berisi provider kosong.
4. Buat tabel `units` sesuai Model data, plus `UnitSeeder` berisi Pimpinan Balai (PIMP, sees_all_units = true), Subbagian Tata Usaha (TU), Seksi Penguatan Kelembagaan (PK), Seksi Perencanaan dan Evaluasi (PE), dan Seksi Rehabilitasi Hutan dan Lahan (RHL).
5. Ubah tabel `users` sesuai Model data: nip, unit_id, google_id, avatar_url, is_active, last_login_at, dan kolom 2FA. Buat `RoleSeeder` berisi enam role: pegawai, pimpinan, operator_layanan, operator_persuratan, operator_bmn, administrator.
6. Buat panel Filament `/admin` (AdminPanelProvider) dengan resource Unit kerja, sementara hanya untuk administrator. Untuk pengembangan lokal, buat akun administrator awal lewat seeder dengan email dari `.env`.
7. Buat tabel `app_events`, kontrak `EventRecorder` di `app/Shared/Contracts`, implementasi `DatabaseEventRecorder`, dan listener terpusat `RecordAppEvent`. Catat setidaknya auth.login.success, auth.login.failed, dan perubahan unit. Aplikasi tidak boleh mengubah atau menghapus baris di tabel ini.
8. Siapkan disk privat `storage/app/private` sebagai disk bawaan berkas.
9. Tulis tes arsitektur `tests/Arch`:
   - modul tidak saling memakai model modul lain;
   - controller tidak memakai Eloquent secara langsung untuk logika bisnis;
   - tidak ada `dd`, `dump`, atau `env()` di luar config.
10. Buat workflow GitHub Actions: composer install, Pint `--test`, Larastan, Pest, `composer audit`, dan `npm run build`.
11. Buat `docs/data/kamus-data.md` (kamus data untuk tabel yang sudah ada), `docs/adr/0001-modular-monolith.md`, `CHANGELOG.md`, dan `README.md` berisi cara instalasi di Laragon.

## Batasan
- Jangan membangun login Google, katalog, atau modul dulu. Itu untuk sprint berikutnya.
- Jangan memasang React, Inertia, Redis, Reverb, atau paket Google Drive.

## Selesai bila
- `php artisan migrate:fresh --seed` berhasil.
- Panel `/admin` bisa dibuka oleh administrator lokal.
- Tes Pest, tes arch, Larastan, dan Pint lulus.
- Workflow CI siap.

Akhiri sesi dengan ringkasan sesuai Definition of Done di `CLAUDE.md`.
