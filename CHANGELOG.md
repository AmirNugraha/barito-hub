# Changelog

Semua perubahan penting pada Barito Hub dicatat di berkas ini.

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/), dan versi mengikuti [Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased]

### Ditambahkan (akun uji per peran, khusus lokal)

- **`/masuk/uji`** ([ADR 0012](docs/adr/0012-akun-uji-per-peran-khusus-lokal.md)): pilih akun uji untuk menguji tiap peran tanpa akun Google.
  - Rute hanya didaftarkan bila `APP_ENV` `local`/`testing`, dan aktif hanya bila `HUB_LOCAL_LOGIN=true`.
  - Hanya akun `@uji.barito-hub.test` yang bisa dipakai; TOTP tetap diminta untuk peran yang mewajibkannya (kode ditampilkan di halaman uji).
  - Berpindah akun mengakhiri sesi lama; setiap percobaan dicatat dengan metode `local_test`.
- **`Database\Seeders\DemoUserSeeder`** (manual, menolak berjalan di luar lokal): delapan akun uji untuk administrator, operator layanan (Keuangan), Operator Persuratan, Operator BMN, pimpinan balai, kepala seksi RHL, pegawai, dan pegawai nonaktif.
- **Tes** `tests/Feature/Hub/LocalLoginTest.php`, termasuk penjaga bahwa `.env.production.example` tidak menyalakan fitur ini.
### Keamanan (ULID di URL dan tautan unduh bertanda tangan)

- **URL record memakai ULID** ([ADR 0011](docs/adr/0011-ulid-di-url-dan-tautan-unduh-bertanda-tangan.md)):
  - kolom `public_id` (ULID huruf kecil, unik, wajib) di `users`, `units`, `services`, `announcements`, `monthly_reports`, `surat_templates`, `surat_template_versions`, dan `bmn_items`; record lama diisi oleh migrasi (`App\Shared\Database\PublicIdColumn`);
  - trait `App\Shared\Models\Concerns\HasPublicId` (isi otomatis, tidak bisa diubah, menjadi kunci rute); resource Filament memakai `$recordRouteKeyName = 'public_id'`;
  - URL seperti `/admin/services/{ulid}/edit` dan `/bmn/items/{ulid}`; ID angka menghasilkan 404;
  - halaman cetak label `/bmn/label/cetak` menerima ULID barang.
- **Tautan unduh bertanda tangan dan berbatas waktu** (`App\Shared\Support\SignedLink`, middleware `signed:relative`):
  - `/berkas/{uuid}`, unduh template, unduh versi template, dan unduh laporan bulanan;
  - berlaku 30–60 menit (`SIGNED_LINK_MINUTES`, bawaan 30); Policy tetap diperiksa;
  - tautan tanpa tanda tangan, kedaluwarsa, atau diubah mendapat halaman 403 "Tautan tidak berlaku".
- **Tidak berubah**: `/layanan/{slug}`, `/go/{slug}`, QR beranda dan layanan, serta label QR BMN `/bmn/barang/{kode}`.
- **Tes**: `tests/Feature/Shared/PublicIdTest.php` dan `SignedLinksTest.php`; tes unduh lama kini memakai tautan bertanda tangan (`signedRoute()` di `tests/Pest.php`).
### Ditambahkan (S8b Favorit, usulan layanan, dan cek status aplikasi, Tahap 4, v1.3.0)

- **Favorit layanan (F16)** ([ADR 0010](docs/adr/0010-favorit-usulan-dan-cek-status-aplikasi.md)):
  - pegawai yang login menyematkan layanan lewat tombol bintang pada kartu (`ToggleFavorite`, paling banyak 12);
  - bagian **Favorit saya** di beranda saat pencarian kosong; tamu tidak melihat tombol dan bagian ini;
  - tabel `service_favorites`.
- **Usulan layanan (F16)**:
  - halaman `/usulan-layanan` (Livewire, wajib login) berisi formulir dan daftar usulan sendiri; seksi diambil dari akun (`SubmitServiceProposal`, paling banyak 5 usulan menunggu);
  - menu **Usulan layanan** di `/admin` untuk administrator: **Tinjau** (Terima atau Tolak dengan catatan wajib saat menolak) lewat `ReviewServiceProposal`; jumlah usulan menunggu tampil di menu;
  - tautan **Usulkan layanan** di kepala halaman bagi pegawai yang login;
  - tabel `service_proposals`, Policy `ServiceProposalPolicy`, enum `ProposalStatus`.
- **Cek status aplikasi (F12)**:
  - kontrak `App\Shared\Contracts\HealthChecker` dan `HttpHealthChecker` (GET tanpa mengikuti pengalihan, kode di bawah 500 = aktif, batas waktu `HEALTH_CHECK_TIMEOUT`);
  - perintah `hub:check-applications` (`CheckApplicationHealth`), dijadwalkan tiap 5 menit; hasil di tabel `health_checks`, dihapus setelah 30 hari;
  - sakelar **Cek status** per aplikasi di tabel aplikasi (khusus administrator, bawaan mati); aplikasi khusus jaringan kantor tidak bisa ditandai (`SetApplicationHealthCheck`);
  - titik status di kartu katalog dan per aplikasi di halaman layanan (`ApplicationHealth`, cache 60 detik); URL tidak pernah tercetak, hasil lebih tua dari 15 menit tidak ditampilkan.
- **Kejadian** `catalog.favorite.added`, `catalog.favorite.removed`, `proposal.submitted`, `proposal.reviewed`, `application.health_changed` (hanya saat status berubah), `application.health_check_toggled`.
- **Bahasa** `lang/id/proposals.php`; kunci baru di `catalog.php` dan `hub.php`.
- **Konfigurasi** `hub.health_check` (`timeout`, `fresh_minutes`, `retention_days`).
- **Tes** `tests/Feature/Hub`: `FavoritesTest.php`, `ServiceProposalTest.php`, `HealthCheckTest.php`; aturan arsitektur `HttpHealthChecker`.
### Ditambahkan (S7 BMN: panel, label QR, laporan, dan impor, Tahap 3, v1.2.0)

- **Panel `/bmn`** ([ADR 0009](docs/adr/0009-panel-bmn-label-qr-impor-dan-laporan.md)), disusun `ModulePanel`:
  - semua pegawai aktif melihat daftar dan detail barang serta menu **Pinjaman saya**;
  - nama peminjam, keperluan, riwayat pinjaman, dan perbaikan hanya untuk Operator BMN (`BmnPolicy::viewCustody`);
  - Policy baru `LoanPolicy`, `RepairPolicy`, `MasterDataPolicy`.
- **Barang (AC10)**:
  - daftar dengan saringan kategori, lokasi, seksi, status, dan kondisi;
  - daftarkan barang dengan foto (`AttachItemPhoto`, `FileCategory::ItemPhoto`) dan ubah data (`UpdateItem`, `ItemDetailsData`); lokasi, status, dan kondisi tidak diubah di formulir;
  - halaman detail: data, lokasi, status, peminjam saat ini, riwayat lokasi, riwayat pinjaman, dan riwayat perbaikan;
  - aksi **Pinjamkan**, **Terima kembali**, **Pindahkan**, **Laporkan kerusakan**, dan **Perbarui perbaikan** (tahap hanya maju), semuanya lewat Action S6.
- **Peminjaman** dan **Perbaikan**: daftar dengan saringan keadaan (belum kembali, terlambat, sudah kembali) dan tahap.
- **Data rujukan**: kategori dan lokasi lewat Action `SaveMasterData`.
- **Ringkasan** untuk Operator BMN: jumlah barang aktif, dipinjam, terlambat, diperbaiki, dan rusak; tabel pinjaman lewat jatuh tempo; polling 60 detik.
- **Label QR (AC10)**:
  - `GET /bmn/barang/{kode}` meneruskan ke detail barang setelah login (`FindItemByLabel`);
  - aksi massal **Cetak label QR** membuka halaman HTML siap cetak `/bmn/label/cetak` (`BuildItemLabels`, SVG QR, kode inventaris, nama, lokasi; maksimal 200 label).
- **Laporan XLSX (AC10)** di halaman Laporan: barang per lokasi, barang per seksi, barang dipinjam, barang rusak, dan biaya perbaikan per tahun (`ExportBmnReport`).
- **Impor data awal** CSV atau XLSX dengan pemeriksaan per baris, semua atau tidak sama sekali (`ImportItems`, `App\Shared\Files\SpreadsheetReader`).
- **Kejadian** `bmn.item.updated`, `bmn.item.photo_updated`, `bmn.item.imported`, `bmn.reference.saved`, `bmn.report.exported`, `bmn.label.printed`.
- **Tes** `tests/Feature/Bmn`: `BmnPanelTest.php`, `BmnItemPanelTest.php`, `BmnImportExportTest.php`.

### Diubah (S7)

- `App\Modules\Bmn\Data\Input::validate()` menerima nama atribut pengganti (misalnya "nama kategori").
- Tes metadata kejadian BMN dan Shared memakai `toEqual`, karena MySQL menyusun ulang kunci JSON.

### Ditambahkan (S5 Persuratan: panel dan pustaka template, Tahap 2, v1.1.0)

- **Panel `/persuratan`** ([ADR 0008](docs/adr/0008-panel-persuratan-template-dan-ekspor.md)):
  - disusun `App\Shared\Filament\ModulePanel` (login hub, font lokal, avatar inisial, MFA), dipakai juga panel `/bmn` di S7;
  - semua pegawai aktif boleh masuk; TOTP hanya wajib untuk staf (`RequireTwoFactorForStaff`, `User::requiresTwoFactor()`);
  - menu operator tertutup lewat Policy.
- **Pustaka template (AC09)**:
  - halaman Pustaka template untuk semua pegawai: hanya template aktif dengan versi aktif, saring per kategori;
  - resource Template untuk Operator Persuratan: buat template beserta versi pertama, ubah, hapus (soft delete), riwayat versi, unggah versi baru, jadikan versi aktif;
  - berkas DOCX (diperiksa isinya, maksimal 10 MB) di disk privat;
  - Action `CreateTemplate`, `UpdateTemplate`, `DeleteTemplate`, `UploadTemplateVersion`, `ActivateTemplateVersion`, `DownloadTemplate`; Policy `TemplatePolicy`.
- **Rute unduh template** `GET /persuratan/template/{id}/unduh` (versi aktif) dan `GET /persuratan/template/versi/{id}/unduh` (versi tertentu, hanya operator dengan TOTP). Berkas template tidak lagi bisa diambil lewat `/berkas/{uuid}`.
- **Register nomor (AC09)**:
  - tabel dengan saringan jenis naskah, jalur, seksi, tahun, dan status;
  - tombol **Ambil nomor** (`IssueLetterNumber`) dan **Batalkan nomor** dengan alasan (`CancelLetterNumber`);
  - **Ekspor XLSX** sesuai saringan aktif, 13 kolom (Action `ExportLetterRegister`, sinkron lewat OpenSpout).
- **Data rujukan**: kategori template, klasifikasi arsip (termasuk impor CSV), format nomor, dan jenis naskah, semuanya lewat Action `SaveReferenceData` dan `ReferenceDataPolicy`.
- **Kejadian** di `app_events`:
  - `surat.template.created`, `.updated`, `.deleted`, `.version_uploaded`, `.version_activated`, `.downloaded`;
  - `surat.reference.saved`, `surat.reference.deleted`, `surat.classification.imported`;
  - `surat.register.exported`.
- **Tes** `tests/Feature/Persuratan`: `PersuratanPanelTest.php`, `TemplateLibraryTest.php`, `ReferenceDataPanelTest.php`, `LetterRegisterPanelTest.php`. Helper `fakeDocx()` dan `createTemplate()` di `tests/Pest.php`.

### Diubah (S5)

- `XlsxWorkbook` dipindah ke `App\Shared\Files` dan `InitialsAvatarProvider` ke `App\Shared\Filament`, karena kini dipakai lebih dari satu modul.
- `FileCategory::hasDedicatedRoute()`: `StoredFilePolicy` menolak unduh `letter_template` dan `monthly_report` lewat rute berkas umum.
- Tes metadata kejadian memakai `toEqual`, karena MySQL menyusun ulang kunci JSON.

### Ditambahkan (S8a Penguatan lintas seksi: pimpinan, dashboard, dan laporan bulanan, Tahap 4, v1.3.0)

- **Peran pimpinan dengan cakupan unit** ([ADR 0007](docs/adr/0007-dashboard-pimpinan-dan-laporan-bulanan.md)):
  - `User::ROLE_LEADER` dan `isLeader()`;
  - `App\Shared\Support\UnitScope`: administrator dan pimpinan di unit "melihat semua seksi" mendapat semua unit; kepala seksi atau subbagian hanya unitnya; selain itu kosong;
  - query scope `apply()` dan filter aman `narrow()`.
- **Pimpinan di `/admin` dengan TOTP**: hanya grup menu Pimpinan (Dashboard pimpinan dan Laporan bulanan). Menu lain tetap tertutup lewat Policy dan `canAccess`, dan beranda `/admin` mengarahkan pimpinan ke Dashboard pimpinan.
- **Dashboard pimpinan hanya-baca (AC18)** di `/admin/pimpinan`:
  - pemakaian layanan per seksi dan layanan;
  - nomor surat per seksi dan jenis naskah (terpakai dan batal);
  - BMN per seksi: barang aktif, dipinjam, terlambat kembali, rusak, diperbaiki, perbaikan selesai, dan biaya;
  - tren 12 bulan per sumber;
  - filter bulan dan seksi (seksi hanya untuk cakupan semua unit); polling 60 detik.
- **Kontrak `UnitReportSource`** (tag `reports.unit_sources`): `ServiceUsageSource` (Hub), `LetterNumberSource` (Persuratan), `ItemSource` (BMN). Hub tidak memakai model modul lain.
- **Laporan bulanan XLSX per seksi (AC18)**:
  - perintah `hub:monthly-report` (`--period=YYYY-MM`, `--force`), dijadwalkan tiap tanggal 1 pukul 07.00 WITA untuk bulan lalu;
  - satu rekap balai ditambah satu berkas per unit aktif; satu lembar per sumber ditambah lembar Keterangan (OpenSpout);
  - tabel `monthly_reports` dan kategori berkas `monthly_report` (terbatas, disk privat);
  - halaman Laporan bulanan dengan unduh sesuai cakupan (`MonthlyReportPolicy`, wajib TOTP);
  - tombol **Buat ulang** untuk administrator dan pimpinan balai.
- **Kejadian** `report.monthly.generated` dan `report.monthly.downloaded` di `app_events`.
- **Berkas**: Action `StoreGeneratedFile` untuk berkas buatan sistem, dan `StreamStoredFile` (respons unduhan dipisah dari `ServeStoredFile`).
- **Tes**:
  - `tests/Feature/Hub/UnitScopeTest.php`, `LeaderReportSourcesTest.php`, `LeaderDashboardTest.php`, `MonthlyReportTest.php`;
  - aturan arsitektur untuk sumber laporan dan `App\Shared\Data`;
  - cakupan juga mengukur `app/Shared/Support`.

### Diubah (S8a)

- Dependensi `openspout/openspout` dicantumkan langsung di `composer.json`, karena kini dipakai aplikasi, bukan hanya oleh Filament.
- Tes panel: peran pimpinan kini boleh membuka `/admin` (dengan menu terbatas).

### Keamanan (S8a)

- `laravel/framework` dinaikkan dari v13.45.0 ke v13.46.0, untuk menutup enam advisory tingkat sedang (diumumkan 9 Desember 2026) yang membuat langkah `composer audit` di CI gagal. Di antaranya: operator injection pada `whereRelation()`/`wherePivot()`, `X-Forwarded-Prefix` dari proxy tepercaya, dan open redirect pada `RedirectResponse::enforceSameOrigin()`.

### Ditambahkan (S6 BMN: data, peminjaman, dan perbaikan, Tahap 3, v1.2.0)

- **Tabel `bmn_*`** di modul BMN ([ADR 0006](docs/adr/0006-bmn-peminjaman-perbaikan-dan-kode-inventaris.md)):
  - `bmn_categories`, `bmn_locations`;
  - `bmn_items`: seksi penanggung jawab, kode barang + NUP unik berpasangan, kode inventaris `BMN-00042` untuk label QR, foto lewat `stored_files`;
  - `bmn_location_histories`, `bmn_loans`, `bmn_repairs`.

  Semua migrasi bisa di-rollback. Enum `ItemCondition`, `ItemStatus`, `RepairStatus`.
- **Action (AC10)**:
  - `RegisterItem`: kode inventaris dan penempatan pertama di riwayat lokasi;
  - `BorrowItem`: menolak barang yang dipinjam, diperbaiki, tidak aktif, atau rusak berat;
  - `ReturnItem`: `returned_at` terisi, kondisi diperbarui, status kembali tersedia;
  - `MoveItem`: riwayat lokasi otomatis;
  - `RecordRepair` dan `UpdateRepairStatus`: tahap perbaikan mengatur status barang. Tahap hanya maju; selesai membuat barang tersedia, tidak bisa diperbaiki membuat barang tidak aktif dan rusak berat.

  Hanya Operator BMN aktif (`BmnPolicy`, `User::isBmnOperator()`).
- **Pengaman pinjaman ganda**: baris barang dikunci `SELECT ... FOR UPDATE`, ditambah kolom generated `open_item_id` berindeks unik. Hasilnya, satu barang paling banyak punya satu pinjaman terbuka dan satu perbaikan terbuka.
- **Kejadian** `bmn.item.created`, `bmn.loan.created`, `bmn.loan.returned`, `bmn.item.moved`, `bmn.repair.created`, `bmn.repair.updated` di `app_events`, tanpa keperluan pinjam maupun uraian kerusakan.
- **Kategori berkas** `FileCategory::ItemPhoto` (jpg, webp, png; 2 MB; internal).
- **Data awal** (idempoten): delapan kategori perangkat elektronik. Lokasi dan barang asli diisi lewat panel atau impor di S7; di environment local ada data berlabel "UJI".
- **Unit penanggung jawab** barang tidak bisa dihapus (`BmnUnitReferences`, kontrak `UnitReferences`).
- **Tes**:
  - `tests/Feature/Bmn`: pendaftaran, pinjam dan kembali, pindah lokasi, perbaikan;
  - `tests/Arch/BmnTest.php`;
  - `tests/Concurrency/BorrowConcurrencyTest.php`: tiga peminjaman bersamaan, hanya satu yang berhasil.

  Helper `runWorkers()` dan `prepareConcurrencyDatabase()` kini dipakai bersama tes konkurensi.
- **CI**: langkah konkurensi berganti nama menjadi **Tes konkurensi (MySQL)**; cakupan juga mengukur `app/Modules/Bmn/Actions`.

### Ditambahkan (S4 Persuratan: data dan penomoran, Tahap 2, v1.1.0)

- **Tabel `surat_*`** di modul Persuratan ([ADR 0005](docs/adr/0005-penomoran-surat-per-jenis-naskah.md)):
  - `surat_number_formats`;
  - `surat_document_types`: jenis naskah, tabel baru;
  - `surat_counters`: unik per jenis naskah dan tahun;
  - `surat_classifications`: dengan induk dan tingkat;
  - `surat_outgoing`: dengan seksi pengusul, jenis naskah, jalur `srikandi`/`non_srikandi`, `srikandi_ref`, status `terpakai`/`batal`, dan alasan batal;
  - `surat_template_categories`, `surat_templates`, `surat_template_versions`: versi template di tabel sendiri.

  Semua migrasi bisa di-rollback. Hub hanya menerbitkan dan mencatat nomor, tanpa berkas surat.
- **Penomoran (AC09)**:
  - `LetterNumberFormatter`: placeholder `{urut}`, `{urut:N}`, `{jenis}`, `{klasifikasi}`, `{unit}`, `{bulan}`, `{bulan_romawi}`, `{tahun}`; `{urut}`, `{jenis}`, dan `{tahun}` wajib;
  - Action `IssueLetterNumber`: `SELECT ... FOR UPDATE` pada baris counter di dalam transaksi; urutan per jenis naskah, mulai dari 1 tiap tahun; tahun dari tanggal surat, termasuk penomoran susulan tahun lalu; `full_number` unik;
  - Action `CancelLetterNumber`: alasan wajib 10 sampai 500 karakter, nomor tidak dipakai ulang dan tetap ada di register;
  - hanya Operator Persuratan aktif (`LetterNumberPolicy`, `User::isLetterOperator()`).
- **Kejadian** `surat.number.issued` dan `surat.number.cancelled` di `app_events`, tanpa perihal dan tujuan.
- **Data awal** (idempoten):
  - format bawaan `{jenis}.{urut}/{klasifikasi}/{unit}/{bulan_romawi}/{tahun}`;
  - delapan jenis naskah (`S`, `ND`, `ST`, `SK`, `BA`, `SE`, `KET`, `UND`);
  - klasifikasi arsip dari `docs/data/klasifikasi-arsip.csv`. Berkas ini hanya berisi header sampai diisi staf TU dari Lampiran II Permenhut 4/2026; diimpor lewat Action `ImportClassifications`, dengan induk dan tingkat diturunkan dari kode.

    Kode `UJI` hanya dibuat di environment local.
- **Kategori berkas** `FileCategory::LetterTemplate` (DOCX, 10 MB, internal) untuk pustaka template di S5.
- **Kontrak `UnitReferences`** (tag `units.references`): unit yang dirujuk register nomor tidak bisa dihapus, hanya dinonaktifkan.
- **Tes**:
  - `tests/Feature/Persuratan`: formatter, penerbitan, pembatalan, impor klasifikasi, seeder;
  - `tests/Arch/PersuratanTest.php`: tanpa model modul lain, Action final, DTO readonly, formatter tanpa DB;
  - `tests/Concurrency`: proses PHP paralel ke MySQL sungguhan. Tiga skenario: dua permintaan bersamaan dengan transaksi tertahan 500 ms, 6 × 10 nomor, dan pergantian tahun serentak. Dilewati di SQLite.
- **CI**: langkah **Tes konkurensi penomoran (MySQL)** dengan `--fail-on-skipped`; cakupan juga mengukur `app/Modules/Persuratan/Actions`.

### Ditambahkan (sisa S3)

- **Logo instansi di panel `/admin`**: logo dari Pengaturan > Identitas tampil sebagai brand panel bersama nama Barito Hub. Tanpa logo, hanya nama yang tampil.
- **`hub:prune-files`** (02.15) menghapus berkas unggahan yatim yang lebih tua dari 24 jam. Berkas yatim adalah berkas tanpa pemilik yang tidak dirujuk modul, misalnya logo yang diunggah tetapi form Pengaturan tidak disimpan. Kriterianya:
  - Action `PruneOrphanFiles`;
  - modul mendaftarkan berkas yang masih dipakai lewat kontrak `StoredFileReferences` (tag `files.references`);
  - kejadian `file.deleted` dengan `reason: orphan`.

### Diubah (S4)

- `docs/RANCANGAN-TEKNIS.md` v1.5:
  - model data menyesuaikan hasil S3 (`click_stats_daily.unit_id`, `daily_rollups`, kolom Drive ditunda, pembersihan `app_events` setelah rekap, backup berkas harian 30 hari);
  - tabel Persuratan menyesuaikan keputusan S4.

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
