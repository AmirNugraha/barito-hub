# Kamus data Barito Hub

Versi: S0 Fondasi (8 Desember 2026). Acuan: bagian **Model data** di `docs/RANCANGAN-TEKNIS.md`.

Kamus ini wajib diperbarui setiap kali ada migrasi baru. Basis data adalah MySQL 8 (atau MariaDB 10.6+) dengan charset `utf8mb4_unicode_ci`. Waktu disimpan dalam zona aplikasi `Asia/Makassar` (WITA).

Klasifikasi data: **Publik** (boleh tampil tanpa login), **Internal** (pegawai dan admin), **Pribadi** (data pribadi menurut UU 27/2022; akses terbatas, minimal), **Rahasia** (kredensial; selalu terenkripsi atau di-hash, tidak pernah dicatat ke log).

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
| email_verified_at | timestamp | ya | null | Bawaan Laravel | Internal |
| password | varchar(255) | ya | null | Hash bcrypt; hanya untuk akun administrator darurat atau lokal. Pegawai login lewat Google | Rahasia |
| two_factor_secret | text | ya | null | Rahasia TOTP, terenkripsi (`encrypted` cast); wajib untuk administrator dan operator (S2) | Rahasia |
| two_factor_recovery_codes | text | ya | null | Kode pemulihan 2FA, terenkripsi (`encrypted:array`) | Rahasia |
| last_login_at | timestamp | ya | null | Waktu login terakhir, diisi listener `RecordAppEvent` | Internal |
| remember_token | varchar(100) | ya | null | Bawaan Laravel | Rahasia |
| created_at, updated_at | timestamp | ya | | | Internal |

Indeks: unik `email`, `nip`, `google_id`; indeks `unit_id`.

### `app_events`: catatan kejadian (lapis 1)

Model: `App\Shared\Models\AppEvent`. Ditulis hanya lewat kontrak `App\Shared\Contracts\EventRecorder` (implementasi `DatabaseEventRecorder`). **Hanya ditambah**: model menolak `update` dan `delete`. Retensi data mentah 12 bulan (perintah pembersihan menyusul bersama `event_stats_daily`).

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
| `application.open_requested` | `/go/{slug}` | `service`, `source`, `reason` (`public` / `access_check_pending`); outcome `success` bila diteruskan, `denied` bila ditahan |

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
| health_check_enabled | tinyint(1) | tidak | 0 | Disiapkan untuk cek status (Tahap 4) | Internal |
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

Mencatat perubahan isi data (nilai lama dan baru) untuk model yang memakai `LogsActivity`. Pada S0: `Unit` (`log_name = unit`). Pada S1: `Service` (`log_name = service`) dan `Application` (`log_name = application`). Hanya kolom fillable yang berubah; riwayat ini hanya terlihat oleh administrator.

Kolom: id, log_name, description, subject_type, subject_id, event, causer_type, causer_id, properties (json: `old`, `attributes`), batch_uuid, timestamps.

### spatie/laravel-settings: `settings`

Kolom: id, group, name, locked, payload (json), timestamps. Belum berisi data pada S0. Grup pengaturan (`office_networks`, aturan akses bawaan, identitas instansi) dibuat di S2.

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
```
