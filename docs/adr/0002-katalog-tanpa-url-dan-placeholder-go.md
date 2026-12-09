# ADR 0002: Katalog tanpa URL aplikasi, `allowed_units` di aplikasi, dan placeholder `/go`

- Status: Diterima; keputusan 3 (placeholder `/go`) digantikan [ADR 0003](0003-login-google-totp-dan-aturan-akses.md) pada S2
- Tanggal: 8 Desember 2026
- Sprint: S1 Katalog (Tahap 1, v1.0)
- Acuan: `docs/RANCANGAN-TEKNIS.md` v1.4, F04, F07, AC01, AC04, AC06, AC08; tabel Model data

## Konteks

S1 membangun katalog layanan publik dan panel pengelolaannya. Ada tiga hal yang perlu diputuskan sebelum S2 (login Google dan rangkaian `AccessRule`):

1. **AC01** melarang URL aplikasi yang wajib login atau khusus jaringan kantor tercetak di HTML katalog. Larangan ini perlu dijaga dengan cara yang tidak bergantung pada kehati-hatian setiap view.
2. **F07/AC04** membolehkan aturan akses dibatasi per unit kerja, dan aplikasi boleh punya aturan akses sendiri yang berbeda dari layanannya. Tabel Model data v1.4 memberi `applications` kolom `requires_login`, `network_scope`, dan `allowed_roles`, tetapi tidak `allowed_units`.
3. Tombol **Buka** mengarah ke `/go/{slug}` (F04), padahal pemeriksaan akses yang sebenarnya baru dibangun di S2.

## Keputusan

### 1. URL aplikasi tidak pernah sampai ke view katalog

- `CatalogRepository` membaca model, lalu mengubahnya menjadi DTO readonly `CatalogService`, `CatalogApplication`, dan `CatalogAnnouncement`. **DTO ini tidak punya field URL aplikasi.** Satu-satunya tautan aplikasi adalah `CatalogApplication::goUrl()` = `route('go', $slug)`.
- Tes arsitektur memastikan DTO katalog readonly dan tidak memakai model atau `Illuminate\Database`. Komponen Livewire juga tidak boleh memakai model atau facade `DB`. Jadi view tidak punya jalan untuk mengambil URL.
- Tes AC01 membuka `/`, `/?q=...`, dan `/layanan/*`, lalu memastikan URL dan nama host semua aplikasi (wajib login, khusus kantor, maupun publik) tidak ada di HTML.
- Cache katalog (10 menit) menyimpan array hasil `toArray()` dari DTO, bukan model, karena `cache.serializable_classes = false`. Akibatnya cache juga tidak memuat URL.
- URL aplikasi hanya terlihat di panel `/admin` (form aplikasi) dan di `activity_log` (khusus administrator).

### 2. `applications.allowed_units` ditambahkan

- Kolom JSON `allowed_units` ditambahkan ke `applications`, sejajar dengan `services.allowed_units`. Ini **menambah tabel Model data v1.4** dan disetujui pemilik proyek pada sesi S1.
- Dengan begitu aturan akses layanan dan aplikasi punya bentuk yang sama (value object `AccessRules`), dan `Application::effectiveAccess()` cukup memilih salah satunya berdasarkan `inherit_access`.
- Aturan akses aplikasi hanya bisa diubah administrator (`ApplicationPolicy::manageAccess`). Operator layanan tidak melihat bagian aturan akses di form aplikasi, dan Action menolak bila data aturan akses tetap dikirim.

### 3. `/go/{slug}` sebagai placeholder sampai S2

- `GoController` (tipis) memanggil Action `OpenApplication`.
- Aplikasi yang **sepenuhnya publik** (tanpa login, dari mana saja, tanpa batas peran dan unit) dialihkan dengan 302. Jalur hub seperti `/persuratan` diubah menjadi URL lengkap.
- Aplikasi lain menampilkan halaman "Pemeriksaan akses segera tersedia" (HTTP 403) **tanpa URL tujuan**.
- Aplikasi atau layanan yang nonaktif atau terhapus menghasilkan 404.
- Setiap permintaan dicatat ke `app_events` sebagai `application.open_requested`, dengan `source` (dari `?src=`, disimpan di sesi) dan `reason` (`public` atau `access_check_pending`). Outcome-nya `success` bila diteruskan dan `denied` bila ditahan.
- Di S2, `OpenApplication` diganti rangkaian `CheckServiceAccess` (LoginRequired, RegisteredUser, Role, Unit, OfficeNetwork). Kontrak rute, nama rute `go`, dan jenis kejadian tetap.

## Akibat

- Positif: AC01 terjaga secara struktural dan diuji otomatis. Menambah view baru tidak bisa membocorkan URL tanpa mengubah DTO, dan perubahan DTO akan terlihat jelas di review.
- Positif: aturan akses per unit bisa disimpan sejak S1, jadi admin tidak perlu mengisi ulang di S2.
- Negatif: selama S1, pegawai tidak bisa membuka aplikasi yang wajib login atau khusus kantor lewat hub. Halaman placeholder menjelaskan hal ini dan mengarahkan ke operator layanan.
- Negatif: `applications` berbeda dari dokumen rancangan v1.4. Dokumen rancangan perlu diperbarui (tabel Model data) pada revisi berikutnya.

## Alternatif yang ditolak

- **Menyaring URL di setiap view.** Mudah terlewat saat view baru ditambahkan, dan tidak bisa dijaga tes arsitektur.
- **Menyembunyikan URL dengan `#[Hidden]` di model.** Form Filament mengisi data lewat `attributesToArray()`, sehingga kolom `url` hilang dari form edit.
- **Meneruskan semua aplikasi di `/go` selama S1.** Melanggar AC01 secara tidak langsung, karena URL khusus kantor atau wajib login terbuka bagi siapa pun yang tahu slug-nya.
