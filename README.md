# Barito Hub

Portal internal BPDAS Barito (`hub.bpdasbarito.or.id`): katalog layanan dan tautan aplikasi, login pegawai, serta modul Persuratan (register nomor) dan BMN.

- Acuan tunggal: [docs/RANCANGAN-TEKNIS.md](docs/RANCANGAN-TEKNIS.md)
- Aturan kerja untuk Claude Code: [CLAUDE.md](CLAUDE.md)
- Keputusan arsitektur: [docs/adr/](docs/adr/)
- Kamus data: [docs/data/kamus-data.md](docs/data/kamus-data.md)
- Riwayat perubahan: [CHANGELOG.md](CHANGELOG.md)

## Stack

Laravel 13, Filament v5 (panel `/admin`, `/persuratan`, dan `/bmn`), Livewire 4, Blade, Tailwind 4, MySQL 8 atau MariaDB 10.6+. Kualitas kode dijaga Pest 4 (termasuk `arch()`), Larastan level 6, Laravel Pint, dan GitHub Actions.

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

6. Bangun aset dan salin aset panel Filament (font Inter lokal, tanpa layanan luar):

   ```bash
   npm run build
   php artisan filament:assets
   ```

7. Pastikan virtual host mengarah ke folder `public`. Laragon membuat `http://barito-hub.test` otomatis. Bila virtual host dibuat sebelum folder `public` ada, Laragon mengarahkannya ke root proyek dan isi folder (termasuk `.env`) ikut terbuka. Perbaiki lewat **Menu Laragon › Apache › Reload** (atau Stop lalu Start All) agar berkas `auto.barito-hub.test.conf` dibuat ulang dengan `DocumentRoot .../barito-hub/public`.

8. Buka:
   - `http://barito-hub.test`: katalog layanan (tekan `/` untuk mencari)
   - `http://barito-hub.test/layanan/{slug}`: halaman layanan; `http://barito-hub.test/tentang`: tentang hub dan kebijakan privasi (`#privasi`)
   - `http://barito-hub.test/masuk`: login pegawai dengan Google (perlu langkah 9)
   - `http://barito-hub.test/masuk/darurat`: login akun administrator darurat (email dan sandi dari langkah 5, lalu kode TOTP). Di lokal, admin dari seeder otomatis menjadi akun darurat
   - `http://barito-hub.test/admin`: panel administrator dan operator layanan. Saat pertama masuk, panel meminta Anda mendaftarkan aplikasi autentikator (TOTP); simpan kode pemulihannya

   Tambahkan `?src=qr` atau `?src=wordpress` untuk menandai sumber kunjungan; nilainya tercatat di `app_events`.

   Alternatif tanpa virtual host: `php artisan serve`, lalu buka `http://127.0.0.1:8000`.

9. (Opsional) Login Google. Buat OAuth client di Google Cloud Console:
   - **APIs & Services › OAuth consent screen**: tipe *Internal* bila memakai Google Workspace, atau *External* dengan status *Testing* dan daftar pengguna uji.
   - **Credentials › Create credentials › OAuth client ID**, tipe *Web application*. Authorized redirect URI: `{APP_URL}/auth/google/callback`, misalnya `http://barito-hub.test/auth/google/callback` (lokal) dan `https://hub.bpdasbarito.or.id/auth/google/callback` (produksi).
   - Isi `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` di `.env`. Kredensial ini sengaja tidak ada di menu Pengaturan.
   - Hub hanya meminta cakupan `openid email profile`. Hanya email yang didaftarkan di menu **Pengguna** (manual atau **Impor CSV**) dan aktif yang bisa masuk.

### Akun administrator darurat

Dipakai bila login Google tidak dapat digunakan. Hanya ada satu.

```bash
php artisan hub:emergency-admin admin.darurat@contoh.go.id
```

Perintah ini membuat atau mereset akun, memberi peran administrator, dan menampilkan sandi acak 20 karakter **sekali**. Simpan di brankas sandi. Mengganti akun darurat ke email lain butuh `--replace`. Akun darurat tetap wajib TOTP.

### Menguji semua peran di lokal (akun uji)

Login pegawai memakai Google, jadi untuk menguji tiap peran di Laragon tersedia akun uji fiktif ([ADR 0012](docs/adr/0012-akun-uji-per-peran-khusus-lokal.md)). Fitur ini hanya ada bila `APP_ENV=local` dan tidak pernah aktif di produksi.

1. Di `.env` lokal isi `HUB_LOCAL_LOGIN=true`, lalu `php artisan config:clear`.
2. Buat akun uji (aman diulang): `php artisan db:seed --class=DemoUserSeeder`.
3. Buka `http://barito-hub.test/masuk/uji` (atau tombol **Masuk dengan akun uji** di halaman Masuk), lalu tekan **Masuk** pada akun yang ingin diuji.
4. Peran yang wajib TOTP diarahkan ke halaman verifikasi: salin kode di kolom **Kode TOTP** pada `/masuk/uji`. Kode berganti tiap 30 detik dan sekali pakai; bila ditolak, muat ulang `/masuk/uji`.
5. Untuk berganti peran, buka lagi `/masuk/uji` dan pilih akun lain; sesi lama diakhiri otomatis.

| Akun uji | Peran | Yang bisa diuji |
| --- | --- | --- |
| `administrator@uji.barito-hub.test` | Administrator | Semua menu `/admin`, Usulan layanan, sakelar Cek status, Pengaturan, Log audit |
| `operator.layanan@uji.barito-hub.test` | Operator layanan (Keuangan) | Hanya layanan Keuangan di `/admin`; tidak bisa mengubah aturan akses |
| `operator.persuratan@uji.barito-hub.test` | Operator Persuratan | Panel `/persuratan`: ambil/batalkan nomor, template, register, ekspor |
| `operator.bmn@uji.barito-hub.test` | Operator BMN | Panel `/bmn`: barang, pinjam, perbaikan, label QR, laporan, impor |
| `pimpinan.balai@uji.barito-hub.test` | Pimpinan (PIMP) | Dashboard pimpinan dan laporan bulanan semua seksi |
| `kepala.seksi@uji.barito-hub.test` | Pimpinan (RHL) | Dashboard dan laporan hanya Seksi RHL |
| `pegawai@uji.barito-hub.test` | Pegawai (PK) | Katalog, favorit, usulan layanan, `/go`, pustaka template, barang dan pinjaman sendiri |
| `nonaktif@uji.barito-hub.test` | Pegawai nonaktif | Login harus ditolak |

Jangan menyalakan `HUB_LOCAL_LOGIN` di server yang bisa diakses orang lain, karena halaman ini menampilkan kode TOTP akun uji.

### Backup lokal (opsional)

Isi di `.env`:

- `DB_DUMP_BINARY_PATH=C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin` (garis miring biasa, sesuaikan versi MySQL Laragon);
- `BACKUP_ARCHIVE_PASSWORD` (acak).

Lalu jalankan:

```bash
php artisan backup:run
php artisan backup:list
```

Arsip terenkripsi ada di `storage/app/backups/barito-hub/`, yang diabaikan Git. Cara membuka dan menguji pemulihannya ada di [docs/operasional/backup-dan-pemulihan.md](docs/operasional/backup-dan-pemulihan.md).

### Cron dan produksi

Cukup satu cron setiap menit:

```
* * * * * cd /home/USER/hub-barito && php artisan schedule:run >> /dev/null 2>&1
```

Jadwal (WITA):

| Tugas | Jadwal |
| --- | --- |
| Antrean (`queue:work --stop-when-empty`) dan detak cron | tiap menit |
| `hub:refresh-office-ip` | tiap 5 menit |
| `hub:check-applications` (cek status aplikasi yang ditandai) | tiap 5 menit |
| `hub:rollup-daily` | 00.30 |
| `backup:clean` | 00.50 |
| `backup:run` | 01.00 |
| `hub:prune-logs` | 02.00 |
| `hub:prune-files` (berkas unggahan yatim > 24 jam) | 02.15 |
| `backup:monitor` | 08.00 |
| `hub:monthly-report` (laporan bulanan per seksi untuk bulan lalu) | tanggal 1, 07.00 |

Konfigurasi produksi ada di `.env.production.example` (`APP_DEBUG=false`, `FORCE_HTTPS=true`, `SESSION_SECURE_COOKIE=true`, `BACKUP_*`). Langkah lengkapnya ada di [docs/operasional/deploy.md](docs/operasional/deploy.md).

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
| Perbarui IP kantor dari DDNS sekarang | `php artisan hub:refresh-office-ip` |
| Buat atau reset akun darurat | `php artisan hub:emergency-admin {email}` |
| Rekap harian (hari yang terlewat, atau satu tanggal) | `php artisan hub:rollup-daily [--date=Y-m-d] [--from=Y-m-d]` |
| Rekap lalu bersihkan log yang lewat masa simpan | `php artisan hub:prune-logs` |
| Hapus berkas unggahan yatim (> 24 jam, tidak dipakai) | `php artisan hub:prune-files` |
| Cek status aplikasi yang ditandai sekarang | `php artisan hub:check-applications` |
| Buat laporan bulanan per seksi (bawaan bulan lalu) | `php artisan hub:monthly-report [--period=YYYY-MM] [--force]` |
| Impor ulang klasifikasi arsip dari `docs/data/klasifikasi-arsip.csv` | `php artisan db:seed --class="App\Modules\Persuratan\database\seeders\ClassificationSeeder"` |
| Pemeriksaan kesehatan (DB, disk, backup, cron, antrean, rekap) | `php artisan hub:health` |
| Backup sekarang / daftar arsip | `php artisan backup:run` / `php artisan backup:list` |
| Audit paket JavaScript | `npm audit --audit-level=high` |

Tes memakai SQLite in-memory, sehingga tidak menyentuh database `hub_barito`.

Tes konkurensi penomoran surat (AC09) dan peminjaman barang (AC10) memerlukan MySQL sungguhan dan dilewati di SQLite. Jalankan ke database terpisah (isinya dihapus oleh `migrate:fresh`):

```bash
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS hub_barito_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
DB_CONNECTION=mysql DB_DATABASE=hub_barito_test ./vendor/bin/pest tests/Concurrency
```

Di PowerShell: `$env:DB_CONNECTION='mysql'; $env:DB_DATABASE='hub_barito_test'; ./vendor/bin/pest tests/Concurrency`.

## Struktur singkat

```
app/
  Modules/
    Hub/          HubServiceProvider, panel /admin (Layanan, Pengumuman, Pengguna, Unit kerja, QR code, Pengaturan, Log audit, Usulan layanan; Dashboard pimpinan dan Laporan bulanan)
      Access/       AccessRule berantai (login, terdaftar, peran, seksi, jaringan kantor) untuk /go (ADR 0003)
      Actions/      satu use case satu kelas (layanan, aplikasi, pengumuman, pengguna, katalog, login, pengaturan)
      Auth/         LoginAudit, langkah TOTP tertunda, alasan penolakan login
      Infrastructure/ penyedia IP kantor (manual dan DDNS), pencatat klik, HttpHealthChecker (ADR 0010)
      Retention/    target retensi click_logs dan login_logs, rekap klik harian
      Support/      InstitutionIdentity (identitas dari Pengaturan untuk view)
      Settings/     kelas spatie/laravel-settings per kelompok Pengaturan
      Stats/        kueri statistik klik untuk dashboard
      Reports/      sumber laporan layanan dan daftar sumber (tag reports.unit_sources) (ADR 0007)
      Catalog/      CatalogRepository dan DTO katalog tanpa URL aplikasi (ADR 0002), favorit, status aplikasi, usulan sendiri
      Data/         DTO readonly dari form
      Livewire/     Beranda (dengan favorit), halaman layanan, dan usulan layanan
      Policies/     hak akses administrator dan operator layanan
    Persuratan/   register nomor surat keluar dan pustaka template (S4: data dan penomoran; S5: panel /persuratan)
      Actions/      IssueLetterNumber, CancelLetterNumber, ExportLetterRegister, SaveReferenceData, ImportClassifications, Templates/ (buat, unggah versi, aktifkan, unduh)
      Filament/     panel /persuratan: Pustaka template, Register nomor, Template, data rujukan (ADR 0008)
      Http/, routes/ rute unduh template /persuratan/template/... (TemplatePolicy)
      Policies/     LetterNumberPolicy, TemplatePolicy, ReferenceDataPolicy
      Register/     LetterRegisterQuery (saringan bersama tabel dan ekspor)
      Numbering/    LetterNumberFormatter (pola nomor, murni tanpa DB)
      Reports/      LetterNumberSource (nomor surat per seksi untuk laporan pimpinan)
      Models/       surat_* (format, jenis naskah, counter, klasifikasi, register, template)
      database/     migrasi surat_* dan seeder (format, jenis naskah, klasifikasi dari CSV)
    Bmn/          barang, lokasi, peminjaman, dan perbaikan (S6: data dan Action; S7: panel /bmn, label QR, laporan, impor)
      Actions/      RegisterItem, UpdateItem, AttachItemPhoto, BorrowItem, ReturnItem, MoveItem, RecordRepair, UpdateRepairStatus, SaveMasterData, ImportItems, ExportBmnReport, BuildItemLabels, FindItemByLabel
      Filament/     panel /bmn: Ringkasan, Barang, Peminjaman, Perbaikan, Laporan, Kategori, Lokasi (ADR 0009)
      Http/, routes/ label QR /bmn/barang/{kode} dan halaman cetak /bmn/label/cetak
      Policies/     BmnPolicy, LoanPolicy, RepairPolicy, MasterDataPolicy
      Reports/      ItemSource (BMN per seksi untuk laporan pimpinan)
      Models/       bmn_* (kategori, lokasi, barang, riwayat lokasi, pinjaman, perbaikan)
      database/     migrasi bmn_* dan seeder kategori
  Shared/
    Actions/      unggah, hapus, dan sajikan berkas; rekap harian dan pembersihan log
    Console/      hub:rollup-daily, hub:prune-logs, hub:prune-files, hub:health
    Contracts/    EventRecorder, QrCodeGenerator, OfficeIpProvider, ClickRecorder, FileStorage, DailyRollup, RetentionTarget, StoredFileReferences, UnitReferences, UnitReportSource
    Data/         ReportPeriod (bulan laporan, WITA)
    Support/      UnitScope (cakupan unit pimpinan), UnitDirectory, IdentifierHasher, MetadataSanitizer
    Events/       DatabaseEventRecorder, RecordAppEvent, RecordBackupEvent, RecordSystemError, UnitChanged
    Files/        LocalFileStorage, UploadInspector, SvgSanitizer, XlsxWorkbook dan SpreadsheetReader (OpenSpout)
    Filament/     ModulePanel (susunan panel modul), PanelUser, InitialsAvatarProvider
    Http/         SecurityHeaders, ForceHttps, AssignRequestId, RequireTwoFactorForStaff, FileDownloadController (/berkas/{uuid})
    Logging/      RedactSensitiveData (tap Monolog)
    Models/       User, Unit, AppEvent, StoredFile
    Retention/    rekap app_events, buku daily_rollups, batas masa simpan
    Providers/    SharedServiceProvider, ModuleServiceProvider
config/modules.php   aktif/nonaktif tiap modul
tests/Arch           tes batas modul dan larangan global
tests/Concurrency    tes konkurensi penomoran surat dan peminjaman barang (MySQL, proses paralel)
```

Aturan ketergantungan antarmodul dijelaskan di [ADR 0001](docs/adr/0001-modular-monolith.md). Katalog tanpa URL dijelaskan di [ADR 0002](docs/adr/0002-katalog-tanpa-url-dan-placeholder-go.md). Login Google, TOTP, akun darurat, dan hasil pemeriksaan akses dijelaskan di [ADR 0003](docs/adr/0003-login-google-totp-dan-aturan-akses.md). Header keamanan, berkas, retensi setelah rekap, dan backup dijelaskan di [ADR 0004](docs/adr/0004-pengerasan-berkas-retensi-dan-backup.md). Penomoran surat per jenis naskah dan penguncian counter dijelaskan di [ADR 0005](docs/adr/0005-penomoran-surat-per-jenis-naskah.md). Kode inventaris, peminjaman, dan perbaikan BMN dijelaskan di [ADR 0006](docs/adr/0006-bmn-peminjaman-perbaikan-dan-kode-inventaris.md). Cakupan unit pimpinan, dashboard pimpinan, dan laporan bulanan dijelaskan di [ADR 0007](docs/adr/0007-dashboard-pimpinan-dan-laporan-bulanan.md). Panel modul, TOTP khusus staf, unduh template, dan ekspor register dijelaskan di [ADR 0008](docs/adr/0008-panel-persuratan-template-dan-ekspor.md). Panel BMN, label QR, impor data awal, dan laporan BMN dijelaskan di [ADR 0009](docs/adr/0009-panel-bmn-label-qr-impor-dan-laporan.md). Favorit, usulan layanan, dan cek status aplikasi dijelaskan di [ADR 0010](docs/adr/0010-favorit-usulan-dan-cek-status-aplikasi.md). ULID di URL record dan tautan unduh bertanda tangan dijelaskan di [ADR 0011](docs/adr/0011-ulid-di-url-dan-tautan-unduh-bertanda-tangan.md). Akun uji per peran khusus lokal dijelaskan di [ADR 0012](docs/adr/0012-akun-uji-per-peran-khusus-lokal.md).

Dokumen keamanan dan operasional:

- [docs/keamanan/daftar-periksa-bssn.md](docs/keamanan/daftar-periksa-bssn.md)
- [docs/pdp/](docs/pdp/) (rekaman pemrosesan dan penilaian dampak)
- [docs/operasional/](docs/operasional/) (deploy, backup dan pemulihan, prosedur insiden)
- [docs/uat/skenario-uat.md](docs/uat/skenario-uat.md)

## CI

Workflow [.github/workflows/ci.yml](.github/workflows/ci.yml) berjalan di setiap push ke `main` dan setiap pull request:

1. **quality** (PHP 8.5): `composer install`, Pint `--test`, Larastan, `composer audit`
2. **tests** (PHP 8.5 dan 8.3, MySQL 8.4):
   - `migrate:fresh --seed`, rollback, migrasi ulang, seeder ulang;
   - `hub:rollup-daily` dan `hub:prune-logs` dua kali;
   - Pest dengan batas cakupan 70% pada folder Actions, Infrastructure, dan `app/Shared/Files` (`phpunit.coverage.xml`);
   - tes konkurensi penomoran surat dan peminjaman barang ke MySQL (`tests/Concurrency`, `--fail-on-skipped`).
3. **assets** (Node 22): `npm ci`, `npm audit --audit-level=high`, `npm run build`
4. **zap** (setelah assets): aplikasi dijalankan dengan `APP_ENV=production` dan SQLite, lalu dipindai OWASP ZAP baseline (`.zap/rules.tsv`). Job gagal bila ada temuan High; laporan diunggah sebagai artefak `zap-baseline`.
