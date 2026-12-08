# Barito Hub

Portal internal BPDAS Barito (`hub.bpdasbarito.or.id`): katalog layanan dan tautan aplikasi, login pegawai, serta modul Persuratan (register nomor) dan BMN.

- Acuan tunggal: [docs/RANCANGAN-TEKNIS.md](docs/RANCANGAN-TEKNIS.md)
- Aturan kerja untuk Claude Code: [CLAUDE.md](CLAUDE.md)
- Keputusan arsitektur: [docs/adr/](docs/adr/)
- Kamus data: [docs/data/kamus-data.md](docs/data/kamus-data.md)
- Riwayat perubahan: [CHANGELOG.md](CHANGELOG.md)

## Stack

Laravel 13, Filament v5 (panel `/admin`; `/persuratan` dan `/bmn` menyusul), Livewire 4, Blade, Tailwind 4, MySQL 8 atau MariaDB 10.6+. Kualitas kode dijaga Pest 4 (termasuk `arch()`), Larastan level 6, Laravel Pint, dan GitHub Actions.

Versi PHP: produksi dan CI memakai **PHP 8.5**. Proyek juga mendukung PHP 8.3 dan 8.4 (`"php": "^8.3"`), sehingga Laragon dengan PHP 8.3 tetap bisa dipakai; CI menguji keduanya.

## Instalasi di Laragon (Windows)

### Prasyarat

- Laragon dengan PHP 8.3 atau lebih baru (disarankan 8.5), MySQL 8, Composer 2, Node.js 22, dan Git.
- Ekstensi PHP: `pdo_mysql`, `pdo_sqlite` (untuk tes), `mbstring`, `intl`, `zip`, `gd`, `bcmath`, `sodium`.

Gunakan **Terminal Laragon** (Cmder) agar `php`, `composer`, `node`, dan `mysql` dikenali.

### Langkah

1. Kloning repositori ke `C:\laragon\www\barito-hub`:

   ```bash
   cd C:\laragon\www
   git clone https://github.com/AmirNugraha/barito-hub.git
   cd barito-hub
   ```

2. Pasang dependensi PHP dan JavaScript:

   ```bash
   composer install
   npm install
   ```

3. Siapkan `.env`:

   ```bash
   copy .env.example .env
   php artisan key:generate
   ```

   Isi `INITIAL_ADMIN_EMAIL` (dan bila ingin, `INITIAL_ADMIN_PASSWORD`) untuk akun administrator lokal. Bila sandi dikosongkan, seeder membuat sandi acak dan menampilkannya sekali di konsol.

4. Buat database `hub_barito`, lewat HeidiSQL atau dengan perintah:

   ```bash
   mysql -uroot -e "CREATE DATABASE IF NOT EXISTS hub_barito CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   ```

5. Jalankan migrasi dan seeder:

   ```bash
   php artisan migrate:fresh --seed
   ```

   Seeder mengisi lima unit kerja (PIMP, TU, PK, PE, RHL), enam role, enam layanan katalog, dan akun administrator lokal. Semua seeder aman dijalankan ulang. URL aplikasi eksternal tidak ditanam di seeder; isi lewat panel.

6. Bangun aset:

   ```bash
   npm run build
   ```

7. Pastikan virtual host mengarah ke folder `public`. Laragon membuat `http://barito-hub.test` otomatis. Bila virtual host dibuat sebelum folder `public` ada, Laragon mengarahkannya ke root proyek dan isi folder (termasuk `.env`) ikut terbuka. Perbaiki lewat **Menu Laragon › Apache › Reload** (atau Stop lalu Start All) agar berkas `auto.barito-hub.test.conf` dibuat ulang dengan `DocumentRoot .../barito-hub/public`.

8. Buka:
   - `http://barito-hub.test`: katalog layanan (tekan `/` untuk mencari)
   - `http://barito-hub.test/layanan/{slug}`: halaman layanan; `http://barito-hub.test/tentang`: tentang hub
   - `http://barito-hub.test/admin`: panel administrator dan operator layanan (masuk dengan akun dari langkah 3)

   Tambahkan `?src=qr` atau `?src=wordpress` untuk menandai sumber kunjungan; nilainya tercatat di `app_events`.

   Alternatif tanpa virtual host: `php artisan serve`, lalu buka `http://127.0.0.1:8000`.

## Perintah sehari-hari

| Keperluan | Perintah |
| --- | --- |
| Seluruh tes (Arch, Unit, Feature) | `php artisan test` atau `./vendor/bin/pest` |
| Hanya tes arsitektur | `./vendor/bin/pest --testsuite=Arch` |
| Analisis statis (Larastan level 6) | `./vendor/bin/phpstan analyse` atau `composer analyse` |
| Cek gaya kode | `./vendor/bin/pint --test` atau `composer lint` |
| Rapikan gaya kode | `./vendor/bin/pint` atau `composer fix` |
| Semua pemeriksaan | `composer check` |
| Audit keamanan dependensi | `composer audit` |

Tes memakai SQLite in-memory, sehingga tidak menyentuh database `hub_barito`.

## Struktur singkat

```
app/
  Modules/
    Hub/          HubServiceProvider, panel /admin (Layanan, Pengumuman, Pengguna, Unit kerja, QR code)
      Actions/      satu use case satu kelas (layanan, aplikasi, pengumuman, pengguna, katalog)
      Catalog/      CatalogRepository dan DTO katalog tanpa URL aplikasi (ADR 0002)
      Data/         DTO readonly dari form
      Livewire/     Beranda dan halaman layanan
      Policies/     hak akses administrator dan operator layanan
    Persuratan/   PersuratanServiceProvider (dibangun di S4–S5)
    Bmn/          BmnServiceProvider (dibangun di S6–S7)
  Shared/
    Contracts/    EventRecorder, QrCodeGenerator
    Events/       DatabaseEventRecorder, RecordAppEvent, UnitChanged
    Models/       User, Unit, AppEvent
    Providers/    SharedServiceProvider, ModuleServiceProvider
config/modules.php   aktif/nonaktif tiap modul
tests/Arch           tes batas modul dan larangan global
```

Aturan ketergantungan antarmodul dijelaskan di [ADR 0001](docs/adr/0001-modular-monolith.md). Katalog tanpa URL dan placeholder `/go` dijelaskan di [ADR 0002](docs/adr/0002-katalog-tanpa-url-dan-placeholder-go.md).

## CI

Workflow [.github/workflows/ci.yml](.github/workflows/ci.yml) berjalan di setiap push ke `main` dan setiap pull request:

1. **quality** (PHP 8.5): `composer install`, Pint `--test`, Larastan, `composer audit`
2. **tests** (PHP 8.5 dan 8.3, MySQL 8.4): `migrate:fresh --seed`, rollback, migrasi ulang, seeder ulang, lalu Pest dengan batas cakupan 70% pada folder Actions dan Infrastructure (`phpunit.coverage.xml`)
3. **assets** (Node 22): `npm ci`, `npm run build`
