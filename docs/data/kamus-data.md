# Kamus data Barito Hub

Versi: ULID di URL (ADR 0011, 13 Desember 2026; sebelumnya S8b favorit, usulan, dan cek status; S8a dashboard pimpinan; S6 BMN; pertama disusun S0, 8 Desember 2026). Acuan: bagian **Model data** di `docs/RANCANGAN-TEKNIS.md`.

Kamus ini wajib diperbarui setiap kali ada migrasi baru. Basis data adalah MySQL 8 (atau MariaDB 10.6+) dengan charset `utf8mb4_unicode_ci`. Waktu disimpan dalam zona aplikasi `Asia/Makassar` (WITA).

Klasifikasi data: **Publik** (boleh tampil tanpa login), **Internal** (pegawai dan admin), **Pribadi** (data pribadi menurut UU 27/2022; akses terbatas, minimal), **Rahasia** (kredensial; selalu terenkripsi atau di-hash, tidak pernah dicatat ke log).

## Pengenal publik `public_id` (ADR 0011)

Tabel berikut punya kolom `public_id` untuk URL panel dan rute unduh: `users`, `units`, `services`, `announcements`, `monthly_reports`, `surat_templates`, `surat_template_versions`, `bmn_items`.

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| public_id | char(26) | tidak | ULID huruf kecil, unik (`{tabel}_public_id_unique`). Diisi trait `HasPublicId` saat record dibuat dan tidak pernah berubah; record lama diisi migrasi `2026_12_13_*_add_public_id_*`. ID angka (`id`) tetap kunci utama dan dipakai semua relasi | Internal |

## Tabel inti Hub

### `units`: unit kerja

Unit kerja (pimpinan, subbagian, seksi, kelompok jabatan fungsional). Model: `App\Shared\Models\Unit`. Data awal: `UnitSeeder`. Perubahan dicatat di `app_events` (`unit.created/updated/deleted`) dan `activity_log` (`log_name = unit`).

| Kolom | Tipe | Null | Bawaan | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | auto | Kunci utama | Internal |
| code | varchar(20) | tidak | | Kode unit, unik, huruf besar. Dipakai di nomor surat (misalnya PIMP, TU, PK, PE, RHL) | Internal |
| name | varchar(255) | tidak | | Nama unit kerja | Publik |
| type | varchar(30) | tidak | | Jenis: `pimpinan`, `subbagian`, `seksi`, `kelompok_fungsional` (enum `UnitType`) | Internal |
| head_user_id | bigint unsigned | ya | null | FK ke `users.id` (kepala unit), `ON DELETE SET NULL` | Internal |
| sees_all_units | tinyint(1) | tidak | 0 | 1 bila unit melihat rekap semua unit (Pimpinan Balai) | Internal |
| is_active | tinyint(1) | tidak | 1 | Unit masih berlaku menurut SOTK | Internal |
| sort_order | int unsigned | tidak | 0 | Urutan tampil | Internal |
| created_at, updated_at | timestamp | ya | | Waktu dibuat dan diubah | Internal |

Indeks: `units_code_unique`, indeks `head_user_id`.

### `users`: pengguna (pegawai)

Model: `App\Shared\Models\User`. Peran lewat `model_has_roles` (spatie/laravel-permission). Data pegawai disimpan seminimal mungkin.

| Kolom | Tipe | Null | Bawaan | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | auto | Kunci utama | Internal |
| name | varchar(255) | tidak | | Nama pegawai | Pribadi |
| email | varchar(255) | tidak | | Email Google terdaftar, unik; dasar izin login | Pribadi |
| nip | varchar(18) | ya | null | NIP, unik bila diisi | Pribadi |
| unit_id | bigint unsigned | ya | null | FK ke `units.id`, `ON DELETE SET NULL` | Internal |
| google_id | varchar(255) | ya | null | ID akun Google (diisi saat login pertama, S2), unik | Pribadi |
| avatar_url | varchar(2048) | ya | null | URL foto profil Google | Pribadi |
| is_active | tinyint(1) | tidak | 1 | 0 = tidak boleh login dan tidak bisa membuka panel | Internal |
| is_emergency_admin | tinyint(1) | tidak | 0 | 1 = akun administrator darurat yang boleh masuk lewat `/masuk/darurat` (sandi + TOTP). Dibuat perintah `hub:emergency-admin`; paling banyak satu akun (S2, ADR 0003) | Internal |
| email_verified_at | timestamp | ya | null | Bawaan Laravel | Internal |
| password | varchar(255) | ya | null | Hash bcrypt; hanya dipakai akun bertanda `is_emergency_admin`. Pegawai login lewat Google | Rahasia |
| two_factor_secret | text | ya | null | Rahasia TOTP, terenkripsi (`encrypted` cast). Wajib untuk pengguna panel `/admin` (administrator dan operator layanan); diisi lewat halaman setup MFA Filament | Rahasia |
| two_factor_recovery_codes | text | ya | null | Hash bcrypt kode pemulihan 2FA, terenkripsi (`encrypted:array`); setiap kode sekali pakai | Rahasia |
| last_login_at | timestamp | ya | null | Waktu login terakhir, diisi listener `RecordAppEvent` | Internal |
| remember_token | varchar(100) | ya | null | Bawaan Laravel | Rahasia |
| created_at, updated_at | timestamp | ya | | | Internal |

Indeks: unik `email`, `nip`, `google_id`; indeks `unit_id`.

### `app_events`: catatan kejadian (lapis 1)

Model: `App\Shared\Models\AppEvent`. Ditulis hanya lewat kontrak `App\Shared\Contracts\EventRecorder` (implementasi `DatabaseEventRecorder`). **Hanya ditambah**: model menolak `update` dan `delete`. Baris yang lebih tua dari masa simpan (Pengaturan > Data, bawaan 12 bulan) dihapus hanya oleh `hub:prune-logs` setelah harinya direkap ke `event_stats_daily` (ADR 0004).

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| occurred_at | timestamp(3) | tidak | Waktu kejadian (milidetik) | Internal |
| event_type | varchar(100) | tidak | Jenis kejadian bertitik, misalnya `auth.login.success`, `auth.login.failed`, `unit.updated` | Internal |
| module | varchar(30) | tidak | Asal: `shared`, `hub`, `persuratan`, `bmn` | Internal |
| outcome | varchar(10) | tidak | `success`, `denied`, `failed` (enum `EventOutcome`) | Internal |
| actor_id | bigint unsigned | ya | ID pengguna pelaku. **Tanpa FK** agar catatan tetap utuh walau pengguna dihapus | Internal |
| actor_role | varchar(50) | ya | Role pertama pelaku saat kejadian | Internal |
| subject_type | varchar(100) | ya | Kelas atau morph model yang terdampak | Internal |
| subject_id | varchar(64) | ya | ID model yang terdampak | Internal |
| ip_hash | char(64) | ya | HMAC-SHA256 alamat IP dengan kunci `APP_KEY`; IP mentah tidak disimpan | Internal |
| request_id | varchar(36) | ya | UUID per request (middleware `AssignRequestId`, header `X-Request-Id`) | Internal |
| metadata | json | ya | Data pendukung. Kunci yang mengandung password, token, secret, api key, credential, remember, atau recovery dibuang otomatis. Email ditulis sebagai `email_hash`, bukan teks asli | Internal |
| created_at | timestamp | ya | Waktu baris ditulis | Internal |

Indeks: `(event_type, occurred_at)`, `(actor_id, occurred_at)`, `request_id`.

Jenis kejadian yang sudah dicatat pada S0:

| event_type | Pemicu | Metadata |
| --- | --- | --- |
| `auth.login.success` | `Illuminate\Auth\Events\Login` | `guard`, `remember` |
| `auth.login.failed` | `Illuminate\Auth\Events\Failed` | `guard`, `email_hash`, `reason` (`invalid_credentials` / `unknown_user`) |
| `unit.created`, `unit.updated`, `unit.deleted` | model event `Unit` → `UnitChanged` | `code`, `changed_fields` (nama kolom saja, tanpa nilai) |

Jenis kejadian tambahan pada S1 (modul `hub`, pelaku = pengguna panel):

| event_type | Pemicu | Metadata |
| --- | --- | --- |
| `service.created`, `service.updated`, `service.deleted`, `service.restored` | Action layanan | `slug`, `changed_fields` |
| `service.activated`, `service.deactivated` | `SetServiceActive` | |
| `service.reordered` | `ReorderServices` | `order` (daftar id) |
| `service.access_changed` | `UpdateServiceAccess` | aturan akses baru |
| `service.operators_changed` | `AssignServiceOperators` | `attached`, `detached` (id pengguna) |
| `application.created`, `application.updated`, `application.deleted`, `application.reordered` | Action aplikasi | `service_id`, `slug`, `changed_fields` (tanpa nilai URL) |
| `application.access_changed` | `UpdateApplication` | `inherit_access`, `effective` |
| `announcement.created`, `announcement.updated`, `announcement.deleted` | Action pengumuman | `service_id`, `changed_fields` |
| `user.created`, `user.updated` | Action pengguna | `unit_id`, `changed_fields` |
| `role.changed` | `CreateUser`, `UpdateUser` | `before`, `after` (nama role) |
| `catalog.viewed` | Beranda dibuka | `source` (`web`, `wordpress`, `qr`, `direct`) |
| `service.viewed` | Halaman layanan dibuka | `service`, `source` |
| ~~`application.open_requested`~~ | `/go/{slug}` (S1) | Tidak dipakai lagi sejak S2; diganti `access.allowed` / `access.denied` |

Jenis kejadian tambahan pada S2 (login dan akses):

| event_type | Modul | Pemicu | Metadata |
| --- | --- | --- | --- |
| `access.allowed` | hub | `/go/{slug}` lolos pemeriksaan (subjek = aplikasi, pelaku = pengguna atau tamu) | `service`, `source`, `result` |
| `access.denied` | hub | `/go/{slug}` ditolak, outcome `denied` | `service`, `source`, `result` (`need_login`, `not_registered`, `role_denied`, `unit_denied`, `outside_office`, `unavailable`) |
| `auth.login.failed` | hub | Penolakan login Google, akun darurat, atau TOTP (`LoginAudit`) | `method` (`google`/`emergency`/`local_test`), `reason` (lihat `login_logs.reason`), `email_hash` |
| `auth.logout` | shared | `Illuminate\Auth\Events\Logout` | `guard` |
| `auth.mfa.enabled`, `auth.mfa.disabled` | shared | Pengguna mengaktifkan atau mematikan TOTP sendiri | |
| `user.mfa_reset` | hub | Administrator menekan **Reset 2FA** | |
| `user.imported` | hub | Impor CSV pegawai | `created`, `updated`, `failed` (jumlah saja) |
| `user.emergency_admin_set` | hub | Perintah `hub:emergency-admin` | `replaced_others` |
| `settings.changed` | hub | Simpan menu Pengaturan | `group`, `changed_fields` (nama kolom saja) |
| `office_ip.temporary_added`, `office_ip.temporary_removed` | hub | Tombol **Tambahkan IP saya saat ini** / hapus | `group`, `changed_fields` |
| `office_ip.changed` | hub | Hasil DDNS berubah (`hub:refresh-office-ip`) | `host`, `had_previous` (IP tidak ditulis) |
| `office_ip.refresh_failed` | hub | Nama host DDNS gagal dibaca; IP terakhir tetap dipakai | `host` |

Jenis kejadian tambahan pada S3 (pengerasan, berkas, retensi, backup):

| event_type | Modul | Pemicu | Metadata |
| --- | --- | --- | --- |
| `system.error` | shared | Eksepsi tak tertangani (`RecordSystemError`), paling banyak 1 per menit per kelas | `exception` (nama kelas saja, tanpa pesan) |
| `file.uploaded` | shared | `StoreUploadedFile` (subjek = `stored_files`) | `category`, `mime`, `size` |
| `file.downloaded` | shared | `/berkas/{id}` untuk berkas internal atau terbatas (berkas umum tidak dicatat) | `category` |
| `file.deleted` | shared | `DeleteStoredFile`, misalnya logo lama diganti, atau berkas yatim yang dihapus `hub:prune-files` | `category`, `reason` (`orphan` untuk `hub:prune-files`, `replaced` untuk laporan bulanan yang dibuat ulang) |
| `data.pruned` | shared | `hub:prune-logs`; outcome `failed` bila berhenti karena rekap gagal | `table`, `deleted`, `before` (tanggal batas), `retention_months` |
| `backup.succeeded` | shared | `BackupWasSuccessful` | `disk`, `encrypted` |
| `backup.unencrypted` | shared | Backup berhasil tanpa `BACKUP_ARCHIVE_PASSWORD` di production (outcome `failed`) | `disk` |
| `backup.failed` | shared | `BackupHasFailed` | `disk`, `exception` (nama kelas saja) |
| `backup.unhealthy` | shared | `UnhealthyBackupWasFound` (`backup:monitor`) | `disk`, `checks` |
| `backup.cleanup_failed` | shared | `CleanupHasFailed` | `disk` |

Jenis kejadian tambahan pada S4 (Persuratan):

| event_type | Modul | Pemicu | Metadata |
| --- | --- | --- | --- |
| `surat.number.issued` | persuratan | `IssueLetterNumber` (subjek = `surat_outgoing`, pelaku = operator) | `full_number`, `document_type` (kode), `channel`, `unit_id`, `classification` (kode). Perihal dan tujuan **tidak** dicatat |
| `surat.number.cancelled` | persuratan | `CancelLetterNumber` | `full_number`, `document_type_id`. Alasan hanya disimpan di `surat_outgoing` |

Jenis kejadian tambahan pada S5 (panel Persuratan):

| event_type | Modul | Pemicu | Metadata |
| --- | --- | --- | --- |
| `surat.template.created` | persuratan | `CreateTemplate` (subjek = template) | `category_id` |
| `surat.template.updated` | persuratan | `UpdateTemplate` | `changed_fields` (nama kolom saja) |
| `surat.template.deleted` | persuratan | `DeleteTemplate` (soft delete) | tanpa metadata |
| `surat.template.version_uploaded` | persuratan | `UploadTemplateVersion` (subjek = versi) | `template_id`, `version`, `size` (byte) |
| `surat.template.version_activated` | persuratan | `ActivateTemplateVersion` | `template_id`, `version` |
| `surat.template.downloaded` | persuratan | `DownloadTemplate` (rute unduh template) | `template_id`, `version` |
| `surat.reference.saved` | persuratan | `SaveReferenceData` | `kind` (`template_category`, `classification`, `number_format`, `document_type`), `created`, `changed_fields` |
| `surat.reference.deleted` | persuratan | `DeleteTemplateCategory` | `kind` |
| `surat.classification.imported` | persuratan | Impor CSV di panel | `imported` (jumlah baris) |
| `surat.register.exported` | persuratan | `ExportLetterRegister` | `rows`, `filters` (id jenis naskah, jalur, id unit, tahun, status). Isi register **tidak** dicatat |

Jenis kejadian tambahan pada S6 (BMN):

| event_type | Modul | Pemicu | Metadata |
| --- | --- | --- | --- |
| `bmn.item.created` | bmn | `RegisterItem` (subjek = barang) | `inventory_code`, `unit_id`, `location_id` |
| `bmn.loan.created` | bmn | `BorrowItem` (subjek = pinjaman) | `inventory_code`, `unit_id`, `borrower_id`, `due_at`. Keperluan **tidak** dicatat |
| `bmn.loan.returned` | bmn | `ReturnItem` | `inventory_code`, `unit_id`, `condition_in`, `late` |
| `bmn.item.moved` | bmn | `MoveItem` | `inventory_code`, `from_location_id`, `to_location_id` |
| `bmn.repair.created` | bmn | `RecordRepair` (subjek = perbaikan) | `inventory_code`, `unit_id`. Uraian kerusakan **tidak** dicatat |
| `bmn.repair.updated` | bmn | `UpdateRepairStatus` | `inventory_code`, `status`, `cost` |

Jenis kejadian tambahan pada S7 (panel BMN):

| event_type | Modul | Pemicu | Metadata |
| --- | --- | --- | --- |
| `bmn.item.updated` | bmn | `UpdateItem` (subjek = barang) | `inventory_code`, `changed_fields` (nama kolom saja) |
| `bmn.item.photo_updated` | bmn | `AttachItemPhoto` | `inventory_code`, `replaced` |
| `bmn.item.imported` | bmn | `ImportItems` | `rows` (jumlah barang). Setiap barang juga mencatat `bmn.item.created` |
| `bmn.reference.saved` | bmn | `SaveMasterData` | `kind` (`category`, `location`), `created`, `changed_fields` |
| `bmn.report.exported` | bmn | `ExportBmnReport` | `report`, `rows`, `year` (khusus biaya perbaikan). Isi laporan **tidak** dicatat |
| `bmn.label.printed` | bmn | `BuildItemLabels` (`/bmn/label/cetak`) | `count` |

Jenis kejadian tambahan pada S8a (laporan pimpinan):

| event_type | Modul | Pemicu | Metadata |
| --- | --- | --- | --- |
| `report.monthly.generated` | hub | `GenerateMonthlyReports` lewat `hub:monthly-report` atau tombol Buat ulang (subjek = rekap balai) | `period` (YYYY-MM), `files` (jumlah berkas), `trigger` (`command` untuk `hub:monthly-report`, `manual` untuk tombol Buat ulang) |
| `report.monthly.downloaded` | hub | `DownloadMonthlyReport` (`/admin/laporan-bulanan/{id}/unduh`) | `period`, `scope_key` |

Jenis kejadian tambahan pada S8b (favorit, usulan, cek status):

| event_type | Modul | Pemicu | Metadata |
| --- | --- | --- | --- |
| `catalog.favorite.added` | hub | `ToggleFavorite` (subjek = layanan) | tanpa metadata |
| `catalog.favorite.removed` | hub | `ToggleFavorite` (subjek = layanan) | tanpa metadata |
| `proposal.submitted` | hub | `SubmitServiceProposal` (subjek = usulan) | `unit_id`. Isi usulan **tidak** dicatat |
| `proposal.reviewed` | hub | `ReviewServiceProposal` | `status` (`diterima`, `ditolak`). Catatan peninjau **tidak** dicatat |
| `application.health_changed` | hub | `CheckApplicationHealth`, hanya saat status naik atau turun berubah (aktor kosong; hasil `success` = naik, `failed` = turun) | `is_up`, `status_code` (null bila galat koneksi). URL **tidak** dicatat |
| `application.health_check_toggled` | hub | `SetApplicationHealthCheck` (sakelar Cek status) | `enabled` |

## Tabel log modul Hub (S2)

### `click_logs`: klik tombol Buka

Model: `App\Modules\Hub\Models\ClickLog`. Ditulis lewat kontrak `App\Shared\Contracts\ClickRecorder` (implementasi `DatabaseClickRecorder`) oleh listener `RecordApplicationClick`. Retensi sesuai Pengaturan > Data (bawaan 12 bulan). Setiap hari direkap ke `click_stats_daily` (`hub:rollup-daily` 00.30 WITA), lalu baris lewat masa simpan dihapus `hub:prune-logs` (02.00 WITA).

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| service_id | bigint unsigned | tidak | ID layanan (tanpa FK agar log tetap utuh) | Internal |
| application_id | bigint unsigned | tidak | ID aplikasi (tanpa FK) | Internal |
| user_id | bigint unsigned | ya | ID pengguna; null = tamu | Internal |
| source | varchar(20) | tidak | `web`, `wordpress`, `qr`, `direct` | Internal |
| result | varchar(20) | tidak | Enum `AccessResult`: `allowed`, `need_login`, `not_registered`, `role_denied`, `unit_denied`, `outside_office`, `unavailable`. Dua nilai terakhir menambah Model data v1.4 (ADR 0003) | Internal |
| ip_hash | char(64) | tidak | HMAC-SHA256 IP; IP mentah tidak disimpan | Internal |
| clicked_at | timestamp | tidak | Waktu klik | Internal |

Indeks: `clicked_at`, `(service_id, clicked_at)`, `(result, clicked_at)`, `(user_id, clicked_at)`.

### `login_logs`: percobaan login

Model: `App\Modules\Hub\Models\LoginLog`. Ditulis kelas `LoginAudit`. Retensi sesuai Pengaturan > Data (bawaan 12 bulan), dihapus `hub:prune-logs`. Jumlah login harian tetap tersedia di `event_stats_daily` (`auth.*`).

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| user_id | bigint unsigned | ya | ID pengguna bila dikenali | Internal |
| email_masked | varchar(100) | ya | Email tersamar, misalnya `bu***@gmail.com`; email utuh tidak disimpan | Pribadi |
| email_hash | char(64) | ya | HMAC-SHA256 email huruf kecil, untuk mencocokkan percobaan berulang | Internal |
| success | tinyint(1) | tidak | 1 = berhasil masuk | Internal |
| reason | varchar(40) | ya | Alasan gagal: `google_disabled`, `google_failed`, `email_unverified`, `not_registered`, `google_id_mismatch`, `inactive`, `invalid_credentials`, `mfa_invalid`, `mfa_expired` | Internal |
| method | varchar(20) | tidak | `google`, `emergency`, atau `local_test` (akun uji khusus lokal, ADR 0012) | Internal |
| ip_hash | char(64) | ya | HMAC-SHA256 IP | Internal |
| created_at | timestamp | ya | Waktu percobaan | Internal |

Indeks: `created_at`, `(email_hash, created_at)`, `(user_id, created_at)`.

## Tabel rekap harian (S3)

Rekap disimpan **permanen**, tanpa IP dan tanpa id pengguna. Satu hari direkap ulang dengan cara dihapus lalu ditulis lagi dalam satu transaksi (idempoten). Hari yang log mentahnya sudah dibersihkan tidak direkap ulang (ADR 0004).

### `click_stats_daily`: rekap klik per hari (modul Hub)

Ditulis `App\Modules\Hub\Retention\ClickDailyRollup`.

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| date | date | tidak | Tanggal WITA | Internal |
| service_id | bigint unsigned | tidak | ID layanan (tanpa FK) | Internal |
| application_id | bigint unsigned | tidak | ID aplikasi (tanpa FK) | Internal |
| unit_id | bigint unsigned | ya | Unit pengguna saat direkap; null = tamu atau pengguna tanpa unit. **Tambahan atas Model data v1.4** agar laporan per seksi bertahan setelah log mentah dibersihkan | Internal |
| source | varchar(20) | tidak | Sumber kunjungan | Internal |
| result | varchar(20) | tidak | Hasil `AccessResult` | Internal |
| total | int unsigned | tidak | Jumlah klik | Internal |

Indeks: `(date, service_id)`, `(date, unit_id)`. Tidak unik karena `unit_id` bisa null.

### `event_stats_daily`: rekap kejadian per hari

Ditulis `App\Shared\Retention\EventDailyRollup`.

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| date | date | tidak | Tanggal WITA | Internal |
| event_type | varchar(100) | tidak | Jenis kejadian | Internal |
| module | varchar(30) | tidak | Modul asal | Internal |
| outcome | varchar(10) | tidak | `success`, `denied`, `failed` | Internal |
| total | int unsigned | tidak | Jumlah kejadian | Internal |
| unique_actors | int unsigned | tidak | Jumlah pelaku berbeda (tamu tidak dihitung) | Internal |

Indeks: unik `(date, event_type, module, outcome)`, `(event_type, date)`.

### `daily_rollups`: buku catatan rekap

Hari mana yang sudah selesai direkap per jenis rekap. `hub:prune-logs` hanya menghapus hari yang tercatat di sini.

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| name | varchar(50) | tidak | Nama rekap: `click_logs`, `app_events` | Internal |
| date | date | tidak | Tanggal yang direkap | Internal |
| rows | int unsigned | tidak | Jumlah baris rekap yang ditulis | Internal |
| completed_at | timestamp | tidak | Waktu rekap selesai | Internal |

Indeks: unik `(name, date)`.

## Tabel berkas (S3)

### `stored_files`: metadata berkas unggahan

Model: `App\Shared\Models\StoredFile` (UUID, soft delete). Isi berkas ada di disk privat `config('hub.files_disk')` (bawaan `local` = `storage/app/private`) dengan path `{kategori}/{YYYY}/{MM}/{uuid}.{ekstensi}`. Ditulis lewat Action `StoreUploadedFile` (unggahan) atau `StoreGeneratedFile` (berkas buatan sistem, misalnya laporan XLSX) dan dibaca lewat `/berkas/{id}` (`ServeStoredFile` + `StoredFilePolicy`). Laporan bulanan dibaca lewat rutenya sendiri dengan `MonthlyReportPolicy`.

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | char(36) | tidak | UUID v7, kunci utama dan pengenal di URL | Internal |
| category | varchar(40) | tidak | Enum `FileCategory`: `identity_logo`, `employee_import`, `letter_template`, `item_photo`, `monthly_report` | Internal |
| classification | varchar(10) | tidak | Enum `FileClassification`: `umum`, `internal`, `terbatas` | Internal |
| disk | varchar(40) | tidak | Nama disk Laravel | Internal |
| path | varchar(255) | tidak | Path di disk (nama UUID, bukan nama asli) | Internal |
| original_name | varchar(255) | tidak | Nama asli yang sudah dibersihkan; hanya metadata untuk unduhan | Internal |
| mime | varchar(100) | tidak | MIME hasil deteksi isi berkas (finfo), bukan dari klien | Internal |
| extension | varchar(10) | tidak | Ekstensi yang diizinkan kategori (`jpeg` dinormalkan ke `jpg`) | Internal |
| size | bigint unsigned | tidak | Ukuran dalam byte (setelah sanitasi SVG) | Internal |
| sha256 | char(64) | tidak | SHA-256 isi berkas yang disimpan | Internal |
| owner_id | bigint unsigned | ya | Pengunggah (tanpa FK) | Internal |
| fileable_type, fileable_id | varchar, bigint | ya | Pemilik polimorfik (template surat mulai S5). Berkas tanpa pemilik yang tidak dirujuk modul (tag `files.references`, misalnya logo di Pengaturan) dihapus `hub:prune-files` setelah 24 jam | Internal |
| created_at, updated_at, deleted_at | timestamp | ya | `deleted_at` = isi berkas sudah dihapus dari disk | Internal |

Indeks: `(category, created_at)`, `owner_id`, `(fileable_type, fileable_id)`. Kolom sinkronisasi Google Drive ditunda ke Tahap 5 (ADR 0004).

Aturan kategori:

| Kategori | Ekstensi | Maks | Klasifikasi | Catatan |
| --- | --- | --- | --- | --- |
| `identity_logo` | png, jpg/jpeg, webp, svg | 1 MB | umum | SVG dibersihkan `SvgSanitizer`; gambar raster diperiksa `getimagesize` |
| `employee_import` | csv | 1 MB | terbatas | Berkas impor sementara (`storage/app/private/imports`), dihapus setelah diproses dan tidak dicatat di `stored_files` |
| `letter_template` | docx | 10 MB | internal | Template surat Persuratan (S4); semua pegawai aktif boleh mengunduh versi aktif |
| `item_photo` | jpg/jpeg, webp, png | 2 MB | internal | Foto barang BMN (S6; unggah di panel S7); gambar raster diperiksa `getimagesize` |
| `monthly_report` | xlsx | 10 MB | terbatas | Laporan bulanan per seksi (S8a); dibuat sistem, tidak bisa diunggah; pemilik = `monthly_reports` |

## Tabel modul Persuratan (S4)

Migrasi di `app/Modules/Persuratan/database/migrations`, prefiks `surat_`. Hub hanya menerbitkan dan mencatat nomor surat keluar dan naskah lain. Berkas surat tidak disimpan, karena dikelola di SRIKANDI, dan nomor surat masuk SRIKANDI tidak dicatat. Keputusan penomoran ada di [ADR 0005](../adr/0005-penomoran-surat-per-jenis-naskah.md).

### `surat_number_formats`: format nomor

Model: `App\Modules\Persuratan\Models\NumberFormat` (activitylog `persuratan`).

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| name | varchar(100) | tidak | Nama format, unik (bawaan `Bawaan`) | Internal |
| pattern | varchar(200) | tidak | Pola, misalnya `{jenis}.{urut}/{klasifikasi}/{unit}/{bulan_romawi}/{tahun}`. Wajib memuat `{urut}`, `{jenis}`, `{tahun}`; placeholder lain: `{urut:N}`, `{klasifikasi}`, `{unit}`, `{bulan}`, `{bulan_romawi}` | Internal |
| reset_period | varchar(20) | tidak | `yearly`: urutan dimulai dari 1 tiap tahun | Internal |
| is_default | boolean | tidak | Format untuk jenis naskah baru | Internal |
| is_active | boolean | tidak | Format nonaktif tidak bisa dipakai menerbitkan nomor | Internal |
| created_at, updated_at | timestamp | ya | | Internal |

### `surat_document_types`: jenis naskah

Model: `App\Modules\Persuratan\Models\DocumentType`. Urutan nomor terpisah per jenis naskah.

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| code | varchar(20) | tidak | Kode unik untuk `{jenis}`. Bawaan: `S`, `ND`, `ST`, `SK`, `BA`, `SE`, `KET`, `UND` (dicek staf TU) | Internal |
| name | varchar(100) | tidak | Nama jenis naskah | Internal |
| format_id | bigint unsigned | tidak | FK `surat_number_formats` (RESTRICT) | Internal |
| is_active | boolean | tidak | | Internal |
| sort_order | int unsigned | tidak | Urutan tampil | Internal |
| created_at, updated_at | timestamp | ya | | Internal |

### `surat_counters`: nomor terakhir

Model: `App\Modules\Persuratan\Models\Counter`. Hanya diubah `IssueLetterNumber` di dalam transaksi, dengan baris dikunci `SELECT ... FOR UPDATE`.

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| document_type_id | bigint unsigned | tidak | FK `surat_document_types` (RESTRICT) | Internal |
| year | smallint unsigned | tidak | Tahun tanggal surat | Internal |
| last_number | int unsigned | tidak | Nomor urut terakhir yang diterbitkan; tidak pernah turun (nomor batal tidak dipakai ulang) | Internal |
| created_at, updated_at | timestamp | ya | | Internal |

Indeks: unik `(document_type_id, year)`.

### `surat_classifications`: klasifikasi arsip

Model: `App\Modules\Persuratan\Models\Classification`. Kode resmi Lampiran II Permenhut 4/2026 diimpor dari `docs/data/klasifikasi-arsip.csv`. CSV itu diisi staf TU dengan kolom `kode,nama[,aktif]`, pemisah koma atau titik koma; contoh baris: `KEU.01.03,Pelaksanaan anggaran,1`. Impor dilakukan lewat `ClassificationSeeder` atau Action `ImportClassifications`.

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| code | varchar(50) | tidak | Kode unik, huruf besar dan angka dengan titik, misalnya `KEU.01.03` | Internal |
| name | varchar(255) | tidak | Uraian klasifikasi | Internal |
| parent_id | bigint unsigned | ya | Induk, diturunkan dari kode (`KEU.01` untuk `KEU.01.03`); FK ke tabel ini (SET NULL) | Internal |
| level | tinyint unsigned | tidak | Jumlah segmen kode (1 sampai 6) | Internal |
| is_active | boolean | tidak | Klasifikasi nonaktif tidak bisa dipakai menerbitkan nomor | Internal |
| created_at, updated_at | timestamp | ya | | Internal |

Indeks: unik `code`, `(is_active, code)`. Di environment local, `PersuratanLocalSeeder` menambah kode `UJI` dan `UJI.01` untuk uji coba; kode ini tidak dibuat di production.

### `surat_outgoing`: register nomor surat keluar dan naskah lain

Model: `App\Modules\Persuratan\Models\OutgoingLetter` (Policy `LetterNumberPolicy`, activitylog `persuratan` untuk `status` dan `cancel_reason`). Baris tidak pernah dihapus: model menolak `delete`, dan nomor batal tetap tercatat.

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| full_number | varchar(150) | tidak | Nomor lengkap hasil format, **unik** | Internal |
| sequence | int unsigned | tidak | Nomor urut dalam (jenis, tahun) | Internal |
| year | smallint unsigned | tidak | Tahun tanggal surat | Internal |
| document_type_id | bigint unsigned | tidak | FK `surat_document_types` (RESTRICT) | Internal |
| format_id | bigint unsigned | tidak | Format yang dipakai saat terbit; FK (RESTRICT) | Internal |
| classification_id | bigint unsigned | tidak | FK `surat_classifications` (RESTRICT) | Internal |
| unit_id | bigint unsigned | tidak | Seksi pengusul; FK `units` (RESTRICT). Unit yang dirujuk tidak bisa dihapus (`UnitPolicy`), hanya dinonaktifkan | Internal |
| operator_id | bigint unsigned | tidak | Operator Persuratan penerbit; FK `users` (RESTRICT) | Internal |
| letter_date | date | tidak | Tanggal surat: tahun berjalan atau tahun sebelumnya | Internal |
| subject | varchar(500) | tidak | Perihal. **Tidak** ikut dicatat ke `app_events` | Internal |
| recipient | varchar(255) | tidak | Tujuan surat. Bisa berisi nama orang; **tidak** ikut ke `app_events` | Pribadi |
| signatory | varchar(150) | tidak | Penandatangan (jabatan atau nama) | Internal |
| channel | varchar(20) | tidak | Enum `LetterChannel`: `srikandi`, `non_srikandi` | Internal |
| srikandi_ref | varchar(100) | ya | Nomor referensi SRIKANDI untuk penelusuran (opsional) | Internal |
| status | varchar(20) | tidak | Enum `LetterStatus`: `terpakai`, `batal` | Internal |
| cancel_reason | varchar(500) | ya | Alasan pembatalan (10 sampai 500 karakter) | Internal |
| cancelled_by | bigint unsigned | ya | Pembatal; FK `users` (RESTRICT) | Internal |
| cancelled_at | timestamp | ya | | Internal |
| created_at, updated_at | timestamp | ya | `created_at` = waktu nomor diambil | Internal |

Indeks:

- unik `full_number` dan unik `(document_type_id, year, sequence)`;
- `(year, document_type_id)`, `(unit_id, year)`, `(status, year)`, `letter_date`.

### `surat_template_categories`, `surat_templates`, `surat_template_versions`: pustaka template

Tabelnya dibuat di S4; panel unggah dan unduh dibangun di S5. Berkas versi diunduh lewat rute khusus `/persuratan/template/...` (ADR 0008), bukan `/berkas/{uuid}`: pegawai hanya mendapat versi aktif, versi lain hanya untuk Operator Persuratan dengan TOTP.

| Tabel | Kolom utama | Catatan |
| --- | --- | --- |
| `surat_template_categories` | id, name (unik), sort_order | Nota dinas, surat undangan, dan seterusnya |
| `surat_templates` | id, category_id (FK RESTRICT), title, description, is_active, current_version_id (FK ke versi, SET NULL), soft delete | Pegawai hanya melihat versi yang ditunjuk `current_version_id` |
| `surat_template_versions` | id, template_id (FK CASCADE), version, file_id (UUID `stored_files`, RESTRICT), notes, uploaded_by (FK `users`, SET NULL), created_at; unik `(template_id, version)` | Riwayat versi tidak hilang saat template diganti |

## Tabel modul BMN (S6)

Migrasi di `app/Modules/Bmn/database/migrations`, prefiks `bmn_`. Ini pencatatan operasional perangkat elektronik, bukan penatausahaan BMN resmi. Status barang hanya diubah lewat Action (`BorrowItem`, `ReturnItem`, `RecordRepair`, `UpdateRepairStatus`), dan lokasinya hanya lewat `RegisterItem` dan `MoveItem`. Keputusan rinci ada di [ADR 0006](../adr/0006-bmn-peminjaman-perbaikan-dan-kode-inventaris.md).

### `bmn_categories`: kategori barang

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| name | varchar(100) | tidak | Nama unik. Bawaan: Laptop, PC, Printer, Proyektor, Kamera, GPS, Drone, Lainnya | Internal |
| sort_order | int unsigned | tidak | Urutan tampil | Internal |
| is_active | boolean | tidak | Kategori nonaktif tidak bisa dipakai untuk barang baru | Internal |
| created_at, updated_at | timestamp | ya | | Internal |

### `bmn_locations`: lokasi simpan

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| building | varchar(100) | tidak | Gedung | Internal |
| room | varchar(100) | tidak | Ruang; unik bersama gedung | Internal |
| description | varchar(255) | ya | | Internal |
| is_active | boolean | tidak | Lokasi nonaktif tidak bisa menjadi tujuan pindah | Internal |
| created_at, updated_at | timestamp | ya | | Internal |

### `bmn_items`: barang

Model: `App\Modules\Bmn\Models\Item` (Policy `BmnPolicy`, activitylog `bmn`, soft delete).

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| inventory_code | varchar(20) | ya | Kode inventaris hub `BMN-00042`, unik; diisi `RegisterItem` setelah insert. Dipakai label QR `/bmn/barang/{kode}` (S7) | Internal |
| category_id | bigint unsigned | tidak | FK `bmn_categories` (RESTRICT) | Internal |
| location_id | bigint unsigned | tidak | Lokasi simpan sekarang; FK `bmn_locations` (RESTRICT) | Internal |
| unit_id | bigint unsigned | tidak | Seksi penanggung jawab; FK `units` (RESTRICT). Unit yang dirujuk tidak bisa dihapus | Internal |
| asset_code | varchar(30) | ya | Kode barang resmi; diisi berpasangan dengan `nup` | Internal |
| nup | int unsigned | ya | Nomor urut pendaftaran; unik bersama `asset_code` | Internal |
| name | varchar(150) | tidak | Nama barang | Internal |
| brand, model, serial_number | varchar(100) | ya | Merek, model, nomor seri | Internal |
| acquisition_year | smallint unsigned | ya | Tahun perolehan (1950 sampai tahun berjalan) | Internal |
| condition | varchar(20) | tidak | Enum `ItemCondition`: `baik`, `rusak_ringan`, `rusak_berat` | Internal |
| status | varchar(20) | tidak | Enum `ItemStatus`: `tersedia`, `dipinjam`, `diperbaiki`, `tidak_aktif` | Internal |
| photo_file_id | char(36) | ya | Foto barang; FK `stored_files` (SET NULL), kategori `item_photo` (unggah di S7) | Internal |
| notes | text | ya | Catatan | Internal |
| created_at, updated_at, deleted_at | timestamp | ya | | Internal |

Indeks:

- unik `inventory_code` dan unik `(asset_code, nup)`;
- `(status, condition)`, `(unit_id, status)`, `location_id`.

Barang bisa dipinjam hanya bila berstatus `tersedia` dan kondisinya bukan `rusak_berat`.

### `bmn_location_histories`: riwayat lokasi

Model: `LocationHistory` (menolak delete).

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| item_id | bigint unsigned | tidak | FK `bmn_items` (CASCADE) | Internal |
| from_location_id | bigint unsigned | ya | Lokasi asal; null = penempatan pertama saat didaftarkan | Internal |
| to_location_id | bigint unsigned | tidak | Lokasi tujuan | Internal |
| moved_at | timestamp | tidak | | Internal |
| moved_by | bigint unsigned | ya | Operator; FK `users` (RESTRICT) | Internal |
| notes | varchar(255) | ya | | Internal |
| created_at | timestamp | ya | | Internal |

### `bmn_loans`: peminjaman

Model: `Loan` (menolak delete; scope `open()` dan `overdue()`).

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| item_id | bigint unsigned | tidak | FK `bmn_items` (RESTRICT) | Internal |
| borrower_id | bigint unsigned | tidak | Pegawai peminjam (aktif); FK `users` (RESTRICT) | Pribadi |
| purpose | varchar(255) | tidak | Keperluan; **tidak** ikut ke `app_events` | Internal |
| borrowed_at | timestamp | tidak | | Internal |
| due_at | timestamp | tidak | Jatuh tempo; tanggal tanpa jam berarti 23.59.59 | Internal |
| returned_at | timestamp | ya | Diisi `ReturnItem`; kosong = pinjaman terbuka | Internal |
| condition_out, condition_in | varchar(20) | tidak/ya | Kondisi saat keluar dan kembali (`ItemCondition`) | Internal |
| handled_by | bigint unsigned | tidak | Operator yang mencatat pinjam | Internal |
| returned_handled_by | bigint unsigned | ya | Operator yang mencatat kembali | Internal |
| open_item_id | bigint unsigned | ya | **Kolom generated** `item_id` selama `returned_at` kosong; indeks unik: satu pinjaman terbuka per barang | Internal |
| created_at, updated_at | timestamp | ya | | Internal |

Indeks: unik `open_item_id`, `(item_id, borrowed_at)`, `(borrower_id, borrowed_at)`, `(returned_at, due_at)`.

### `bmn_repairs`: perbaikan

Model: `Repair` (menolak delete).

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| item_id | bigint unsigned | tidak | FK `bmn_items` (RESTRICT) | Internal |
| reported_at, reported_by | timestamp, bigint | tidak | Waktu dan operator pelapor | Internal |
| problem | varchar(1000) | tidak | Uraian kerusakan; **tidak** ikut ke `app_events` | Internal |
| action_taken | varchar(1000) | ya | Tindakan | Internal |
| technician_or_vendor | varchar(150) | ya | Teknisi atau penyedia jasa | Internal |
| cost | decimal(14,2) | ya | Biaya (rupiah) | Internal |
| finished_at | timestamp | ya | Diisi di tahap `selesai` atau `tidak_bisa_diperbaiki` | Internal |
| status | varchar(30) | tidak | Enum `RepairStatus`: `dilaporkan`, `dikerjakan`, `selesai`, `tidak_bisa_diperbaiki`; hanya maju | Internal |
| open_item_id | bigint unsigned | ya | **Kolom generated** `item_id` selama tahap `dilaporkan`/`dikerjakan`; indeks unik: satu perbaikan terbuka per barang | Internal |
| created_at, updated_at | timestamp | ya | | Internal |

Pengaruh tahap ke barang:

| Tahap | Status barang | Kondisi barang |
| --- | --- | --- |
| `dilaporkan`, `dikerjakan` | `diperbaiki` | tetap |
| `selesai` | `tersedia` | `baik` atau `rusak_ringan` |
| `tidak_bisa_diperbaiki` | `tidak_aktif` | `rusak_berat` |

## Tabel laporan pimpinan (modul Hub, S8a)

### `monthly_reports`: laporan bulanan per seksi

Model: `App\Modules\Hub\Models\MonthlyReport` (`MonthlyReportPolicy`). Satu baris per bulan dan cakupan: rekap balai (`unit_id` null) atau satu unit aktif. Dibuat `hub:monthly-report` tiap tanggal 1 pukul 07.00 WITA untuk bulan sebelumnya, atau tombol **Buat ulang** di halaman Laporan bulanan (ADR 0007).

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| period | date | tidak | Tanggal 1 bulan laporan | Internal |
| unit_id | bigint unsigned | ya | FK `units` (RESTRICT); null = rekap balai | Internal |
| scope_key | varchar(30) | tidak | `all` atau `unit-{id}`; unik bersama `period` (NULL tidak dihitung unik oleh MySQL) | Internal |
| stored_file_id | char(36) | tidak | FK `stored_files` (RESTRICT), kategori `monthly_report`, klasifikasi terbatas. Saat dibuat ulang diganti berkas baru; berkas lama dihapus (soft delete) | Internal |
| generated_at | timestamp | tidak | Waktu berkas dibuat | Internal |
| generated_by | bigint unsigned | ya | FK `users` (SET NULL); null = terjadwal | Internal |
| created_at, updated_at | timestamp | ya | | Internal |

Indeks: unik `(period, scope_key)`, `unit_id`.

Isi berkas XLSX (OpenSpout): satu lembar per sumber `UnitReportSource` ditambah lembar Keterangan. Hanya angka agregat; tanpa nama pegawai, perihal surat, tujuan pinjam, atau uraian kerusakan.

| Lembar | Kolom | Sumber |
| --- | --- | --- |
| Pemakaian layanan | Seksi, Layanan, Diizinkan, Ditolak, Jumlah | `click_stats_daily` (klik hari ini dari `click_logs`) |
| Nomor surat | Seksi, Jenis naskah, Terpakai, Batal | `surat_outgoing` menurut `letter_date` |
| BMN | Seksi, Barang aktif, Dipinjam, Terlambat kembali, Rusak ringan, Rusak berat, Sedang diperbaiki, Perbaikan selesai, Biaya perbaikan (Rp) | `bmn_items`, `bmn_loans` (posisi saat dibuat); `bmn_repairs` menurut `finished_at` |

## Tabel katalog (modul Hub, S1)

Migrasi di `app/Modules/Hub/database/migrations`. Aturan akses disimpan di layanan dan, bila perlu, di aplikasi. Kolom JSON `allowed_roles` dan `allowed_units` yang kosong atau null berarti tidak dibatasi. Rangkaian pemeriksaan `AccessRule` dibangun di S2; pada S1 aturan disimpan dan dipakai untuk penanda di katalog serta placeholder `/go` (ADR 0002).

### `services`: layanan

Model: `App\Modules\Hub\Models\Service` (soft delete). Perubahan dicatat di `app_events` (`service.*`) dan `activity_log` (`log_name = service`). Data awal: `ServiceSeeder` (enam layanan).

| Kolom | Tipe | Null | Bawaan | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | auto | Kunci utama | Internal |
| name | varchar(255) | tidak | | Nama layanan | Publik |
| slug | varchar(120) | tidak | | Alamat `/layanan/{slug}` dan isi QR; unik, juga terhadap baris terhapus | Publik |
| icon | varchar(80) | ya | null | Nama heroicon dari daftar `ServiceIcon` | Publik |
| short_description | varchar(160) | ya | null | Satu baris di kartu beranda | Publik |
| description | text | ya | null | Penjelasan di halaman layanan | Publik |
| contact_name | varchar(255) | ya | null | Nama atau jabatan kontak layanan | Internal |
| contact_phone | varchar(30) | ya | null | Nomor kontak layanan (nomor kantor, bukan nomor pribadi) | Internal |
| service_hours | varchar(255) | ya | null | Jam layanan | Publik |
| guide_url | varchar(2048) | ya | null | Tautan panduan atau SOP. Ditampilkan di halaman layanan, jadi jangan diisi tautan internal yang rahasia | Publik |
| requires_login | tinyint(1) | tidak | 1 | Wajib login untuk membuka aplikasi | Internal |
| network_scope | varchar(20) | tidak | anywhere | `anywhere` atau `office_only` (enum `NetworkScope`) | Internal |
| allowed_roles | json | ya | null | Daftar nama role yang boleh membuka | Internal |
| allowed_units | json | ya | null | Daftar `units.id` yang boleh membuka | Internal |
| owner_unit_id | bigint unsigned | ya | null | FK ke `units.id` (unit pengelola), `ON DELETE SET NULL` | Internal |
| is_featured | tinyint(1) | tidak | 0 | Layanan unggulan | Internal |
| is_active | tinyint(1) | tidak | 1 | 0 = tidak tampil di katalog | Internal |
| sort_order | int unsigned | tidak | 0 | Urutan di beranda (seret-urut di panel) | Internal |
| created_at, updated_at, deleted_at | timestamp | ya | | Waktu dibuat, diubah, dan dihapus lunak | Internal |

Indeks: `services_slug_unique`, `(is_active, sort_order)`, `owner_unit_id`.

### `applications`: aplikasi per layanan

Model: `App\Modules\Hub\Models\Application` (soft delete). Perubahan dicatat di `app_events` (`application.*`) dan `activity_log` (`log_name = application`). **URL tidak pernah dikirim ke view katalog**; katalog hanya memuat `/go/{slug}` (AC01).

| Kolom | Tipe | Null | Bawaan | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | auto | Kunci utama | Internal |
| service_id | bigint unsigned | tidak | | FK ke `services.id`, `ON DELETE CASCADE` | Internal |
| name | varchar(255) | tidak | | Nama aplikasi | Publik |
| slug | varchar(120) | tidak | | Alamat `/go/{slug}`; unik global | Publik |
| description | varchar(500) | ya | null | Keterangan singkat | Publik |
| url | varchar(2048) | tidak | | URL tujuan (`https://...`) atau jalur di hub (`/persuratan`). Hanya terlihat di panel | Internal |
| icon_path | varchar(255) | ya | null | Path ikon di disk privat (unggahan menyusul di S3) | Internal |
| owner_unit | varchar(255) | ya | null | Pemilik aplikasi berupa teks, misalnya Kemenkeu atau BKN | Publik |
| inherit_access | tinyint(1) | tidak | 1 | 1 = memakai aturan akses layanan; 0 = memakai kolom akses di bawah | Internal |
| requires_login | tinyint(1) | tidak | 1 | Aturan akses sendiri | Internal |
| network_scope | varchar(20) | tidak | anywhere | Aturan akses sendiri | Internal |
| allowed_roles | json | ya | null | Aturan akses sendiri | Internal |
| allowed_units | json | ya | null | Aturan akses sendiri. **Tambahan di luar Model data v1.4** (ADR 0002) | Internal |
| is_active | tinyint(1) | tidak | 1 | 0 = tidak tampil dan `/go` mengembalikan 404 | Internal |
| sort_order | int unsigned | tidak | 0 | Urutan di halaman layanan | Internal |
| health_check_enabled | tinyint(1) | tidak | 0 | Sakelar **Cek status** (S8b, ADR 0010); tidak bisa dinyalakan untuk aplikasi khusus jaringan kantor | Internal |
| created_at, updated_at, deleted_at | timestamp | ya | | | Internal |

Indeks: `applications_slug_unique`, `(service_id, is_active, sort_order)`.

### `service_user`: penugasan operator layanan

Operator (`operator_layanan`) hanya bisa melihat dan mengubah layanan yang ditugaskan kepadanya (AC06).

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| service_id | bigint unsigned | tidak | FK ke `services.id`, `ON DELETE CASCADE` | Internal |
| user_id | bigint unsigned | tidak | FK ke `users.id`, `ON DELETE CASCADE` | Internal |
| created_at | timestamp | ya | Tanggal penugasan; tidak berubah saat operator lain ditambahkan | Internal |

Kunci utama: `(service_id, user_id)`. Indeks: `user_id`.

### `tags` dan `taggables`: kata kunci pencarian

| Tabel | Kolom | Keterangan |
| --- | --- | --- |
| `tags` | id, name (varchar 60), slug (varchar 80, unik), timestamps | Kata kunci; slug mencegah tag ganda beda huruf besar |
| `taggables` | tag_id (FK `ON DELETE CASCADE`), taggable_type, taggable_id | Relasi polimorfik; unik `(tag_id, taggable_id, taggable_type)` |

### `announcements`: pengumuman

Model: `App\Modules\Hub\Models\Announcement`. `service_id` kosong berarti pengumuman umum di beranda (khusus administrator).

| Kolom | Tipe | Null | Bawaan | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | auto | Kunci utama | Internal |
| service_id | bigint unsigned | ya | null | FK ke `services.id`, `ON DELETE CASCADE` | Internal |
| title | varchar(255) | tidak | | Judul | Publik |
| body | text | ya | null | Isi | Publik |
| level | varchar(10) | tidak | info | `info`, `warning`, `danger` (enum `AnnouncementLevel`) | Internal |
| starts_at, ends_at | timestamp | ya | null | Rentang tampil; kosong berarti tanpa batas | Internal |
| is_active | tinyint(1) | tidak | 1 | | Internal |
| created_at, updated_at | timestamp | ya | | | Internal |

Indeks: `(is_active, starts_at, ends_at)`.

## Tabel favorit, usulan, dan cek status (modul Hub, S8b)

Migrasi di `app/Modules/Hub/database/migrations` (ADR 0010).

### `service_favorites`: layanan favorit pegawai

Model: `App\Modules\Hub\Models\ServiceFavorite`. Ditulis `ToggleFavorite`; paling banyak 12 per pegawai.

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| user_id | bigint unsigned | tidak | FK `users` (CASCADE) | Internal |
| service_id | bigint unsigned | tidak | FK `services` (CASCADE). Layanan nonaktif atau terhapus (soft delete) tidak ditampilkan | Internal |
| created_at | timestamp | ya | Urutan di bagian Favorit saya | Internal |

Indeks: unik `(user_id, service_id)`.

### `service_proposals`: usulan layanan

Model: `App\Modules\Hub\Models\ServiceProposal` (`ServiceProposalPolicy`). Dikirim di `/usulan-layanan`, ditinjau administrator di `/admin/usulan-layanan`.

| Kolom | Tipe | Null | Bawaan | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | auto | Kunci utama | Internal |
| user_id | bigint unsigned | tidak | | FK `users` (RESTRICT), pengusul | Internal |
| unit_id | bigint unsigned | ya | null | FK `units` (RESTRICT), diambil dari akun saat mengirim | Internal |
| title | varchar(150) | tidak | | Nama layanan yang diusulkan (5–150 karakter) | Internal |
| description | text | tidak | | Kebutuhan dan manfaat (20–2.000 karakter) | Internal |
| reference_url | varchar(500) | ya | null | Tautan rujukan http atau https | Internal |
| status | varchar(20) | tidak | `diajukan` | `diajukan`, `diterima`, `ditolak` (enum `ProposalStatus`) | Internal |
| review_note | varchar(1000) | ya | null | Catatan peninjau; wajib saat ditolak; dilihat pengusul | Internal |
| reviewed_by | bigint unsigned | ya | null | FK `users` (SET NULL) | Internal |
| reviewed_at | timestamp | ya | null | Waktu tinjauan | Internal |
| created_at, updated_at | timestamp | ya | | | Internal |

Indeks: `(status, created_at)`, `(user_id, status)`.

### `health_checks`: hasil cek status aplikasi

Model: `App\Modules\Hub\Models\HealthCheck`. Ditulis `hub:check-applications` tiap 5 menit untuk aplikasi dengan `health_check_enabled = 1` yang bukan khusus jaringan kantor. Baris lebih tua dari 30 hari dihapus di akhir setiap pemeriksaan.

| Kolom | Tipe | Null | Keterangan | Klasifikasi |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | tidak | Kunci utama | Internal |
| application_id | bigint unsigned | tidak | FK `applications` (CASCADE) | Internal |
| status_code | smallint unsigned | ya | Kode HTTP; null bila waktu habis atau galat koneksi | Internal |
| response_ms | int unsigned | tidak | Waktu respons dalam milidetik | Internal |
| is_up | tinyint(1) | tidak | 1 bila kode di bawah 500 | Internal |
| checked_at | timestamp | tidak | Waktu pemeriksaan | Internal |

Indeks: `(application_id, checked_at)`, `checked_at`.

## Tabel paket

### spatie/laravel-permission

| Tabel | Kolom | Keterangan |
| --- | --- | --- |
| `roles` | id, name, guard_name, timestamps | Enam role: `pegawai`, `pimpinan`, `operator_layanan`, `operator_persuratan`, `operator_bmn`, `administrator` (guard `web`) |
| `permissions` | id, name, guard_name, timestamps | Belum dipakai pada S0 |
| `model_has_roles` | role_id, model_type, model_id | Penugasan role ke pengguna |
| `model_has_permissions` | permission_id, model_type, model_id | Izin langsung ke pengguna (dihindari) |
| `role_has_permissions` | permission_id, role_id | Izin per role |

### spatie/laravel-activitylog: `activity_log`

Mencatat perubahan isi data (nilai lama dan baru) untuk model yang memakai `LogsActivity`. Pada S0: `Unit` (`log_name = unit`). Pada S1: `Service` (`log_name = service`) dan `Application` (`log_name = application`). Pada S2: `User` (`log_name = user`; hanya name, email, nip, unit_id, is_active, is_emergency_admin, tanpa sandi dan 2FA) dan pengaturan (`log_name = settings`, ditulis Action `SettingsChange`, properti `group`, `old`, `attributes`). Dibaca lewat menu **Log audit** (khusus administrator). Hanya kolom fillable yang berubah; riwayat ini hanya terlihat oleh administrator.

Kolom: id, log_name, description, subject_type, subject_id, event, causer_type, causer_id, properties (json: `old`, `attributes`), batch_uuid, timestamps.

### spatie/laravel-settings: `settings`

Kolom: id, group, name, locked, payload (json), timestamps. Diisi migrasi settings di `app/Modules/Hub/database/settings` (S2):

| group | Kelas | name | Bawaan | Keterangan |
| --- | --- | --- | --- | --- |
| `office_network` | `OfficeNetworkSettings` | `ddns_host` | null | Nama host DDNS router kantor |
| | | `ddns_ip`, `ddns_resolved_at` | null | IP hasil DDNS terakhir dan waktunya (ISO-8601), diisi `hub:refresh-office-ip` |
| | | `manual_networks` | `[]` | Daftar `{cidr, label}` (IPv4/IPv6, CIDR) |
| | | `temporary_ips` | `[]` | Daftar `{ip, label, expires_at, added_by}`; diabaikan setelah kedaluwarsa |
| `access_defaults` | `AccessDefaultSettings` | `requires_login`, `network_scope` | true, `anywhere` | Aturan awal layanan baru |
| `login` | `LoginSettings` | `google_enabled`, `session_lifetime` | true, 120 | Lama sesi dalam menit (15–720). 2FA tidak bisa dimatikan |
| `data` | `DataSettings` | `click_log_retention_months`, `login_log_retention_months`, `event_retention_months` | 12, 12, 12 | Masa simpan log mentah `click_logs`, `login_logs`, `app_events` (3–60 bulan, S3). Rekap harian permanen |
| `identity` | `IdentitySettings` | `institution_name`, `footer_text`, `privacy_url`, `support_contact`, `privacy_updated_at`, `logo_file_id` | BPDAS Barito, null, null, null, 2026-12-11, null | Identitas instansi. `privacy_url` kosong = `/tentang#privasi`. `logo_file_id` = UUID `stored_files` kategori `identity_logo` (S3) |

Kredensial Google tidak disimpan di sini, hanya di `.env`.

## Tabel bawaan Laravel

| Tabel | Kegunaan |
| --- | --- |
| `sessions` | Sesi login (driver `database`). `ip_address` dan `user_agent` disimpan Laravel untuk sesi aktif saja (Pribadi) |
| `password_reset_tokens` | Token atur ulang sandi (Rahasia). Tidak dipakai pegawai (login Google) |
| `cache`, `cache_locks` | Cache driver `database` (shared hosting tanpa Redis) |
| `jobs`, `job_batches`, `failed_jobs` | Antrean driver `database`, dijalankan lewat scheduler |
| `migrations` | Riwayat migrasi |

## Relasi

```
units 1 ──< users          (users.unit_id, SET NULL)
users 1 ──< units          (units.head_user_id, SET NULL, kepala unit)
users 1 ──< model_has_roles >── 1 roles
units/users ··· app_events (subject_type/subject_id, actor_id; tanpa FK)
units ··· activity_log     (subject_type/subject_id; tanpa FK)
units 1 ──< services       (services.owner_unit_id, SET NULL)
services 1 ──< applications  (CASCADE)
services 1 ──< announcements (CASCADE; null = pengumuman umum)
services >──< users         (service_user: operator layanan)
tags >──< services          (taggables, polimorfik)
surat_number_formats 1 ──< surat_document_types (RESTRICT)
surat_document_types 1 ──< surat_counters       (RESTRICT; unik per tahun)
surat_document_types/formats/classifications 1 ──< surat_outgoing (RESTRICT)
units 1 ──< surat_outgoing (unit_id, RESTRICT; unit dirujuk tidak bisa dihapus)
users 1 ──< surat_outgoing (operator_id, cancelled_by; RESTRICT)
surat_classifications 1 ──< surat_classifications (parent_id, SET NULL)
surat_template_categories 1 ──< surat_templates 1 ──< surat_template_versions >── 1 stored_files
bmn_categories/bmn_locations 1 ──< bmn_items (RESTRICT)
units 1 ──< bmn_items (unit_id, RESTRICT; unit dirujuk tidak bisa dihapus)
bmn_items 1 ──< bmn_location_histories (CASCADE), bmn_loans, bmn_repairs (RESTRICT)
users 1 ──< bmn_loans (borrower_id, handled_by, returned_handled_by; RESTRICT)
bmn_items >── 1 stored_files (photo_file_id, SET NULL)
units 1 ──< monthly_reports (unit_id, RESTRICT; null = rekap balai)
monthly_reports >── 1 stored_files (stored_file_id, RESTRICT)
users >──< services (service_favorites: favorit pegawai; CASCADE)
users 1 ──< service_proposals (user_id RESTRICT, reviewed_by SET NULL)
units 1 ──< service_proposals (unit_id, RESTRICT)
applications 1 ──< health_checks (CASCADE)
```
