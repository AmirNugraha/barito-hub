# ADR 0011: ULID di URL record dan tautan unduh bertanda tangan

- Status: Diterima
- Tanggal: 13 Desember 2026
- Sprint: pengerasan lanjutan setelah S8b (Tahap 4, v1.3)
- Acuan: `docs/RANCANGAN-TEKNIS.md` v1.7, bagian Halaman dan rute serta kontrol BSSN kategori c, j, dan k; ADR 0002, 0004, 0007, 0008, 0009

## Konteks

Pengguna meminta agar URL modul dan menu "memakai kode terenkripsi agar tidak mudah dirusak dan diretas". Setelah dikaji:

1. Mengenkripsi seluruh URL (misalnya `/layanan/persuratan`) tidak menambah keamanan. Hak akses sudah diperiksa di server pada setiap permintaan: rantai `AccessRule` di `/go/{slug}`, Policy di setiap halaman panel, dan TOTP untuk staf. Enkripsi justru merusak QR beranda, QR layanan, dan label QR BMN yang sudah dicetak, serta tautan dari WordPress.
2. Ada dua celah kecil yang nyata:
   - URL record di panel memakai ID angka berurutan (`/bmn/items/42`), sehingga orang yang berhak masuk panel bisa menebak ID lain dan mengetahui jumlah data. Policy tetap menolak record yang tidak berhak, tetapi pola ini memudahkan enumerasi.
   - Tautan unduh (`/berkas/{uuid}`, unduh template, unduh laporan bulanan) berlaku selamanya dan bisa disimpan atau diteruskan.

Pengguna memilih untuk mengerjakan dua perbaikan itu (opsi 1 dan 2), bukan mengenkripsi seluruh URL.

## Keputusan

### 1. Pengenal publik ULID untuk URL record

- Kolom baru `public_id` (char 26, ULID huruf kecil, unik, wajib) di tabel yang record-nya tampil di URL:
  - `users`, `units`, `services`, `announcements`, `monthly_reports`;
  - `surat_templates`, `surat_template_versions`;
  - `bmn_items`.
- ID angka tetap menjadi kunci utama dan dipakai semua relasi. Tidak ada foreign key yang berubah.
- Trait `App\Shared\Models\Concerns\HasPublicId`:
  - mengisi ULID saat record dibuat;
  - menolak perubahan setelah record dibuat (kolomnya tidak fillable);
  - menjadikan `public_id` sebagai `getRouteKeyName()`.
  - Akibatnya `route()` dan `getUrl()` Filament membentuk URL dengan ULID, dan resource Filament mencari record lewat `$recordRouteKeyName = 'public_id'`.
- Contoh: `/admin/services/01jf…/edit`, `/bmn/items/01jf…`, `/admin/laporan-bulanan/01jf…/unduh`. URL dengan ID angka menghasilkan 404.
- Rute unduh dibatasi pola `PublicId::PATTERN` (alfabet Crockford base32 huruf kecil).
- Halaman cetak label `/bmn/label/cetak?items=…` menerima ULID barang, bukan ID angka.
- Migrasi memakai `App\Shared\Database\PublicIdColumn`: tambah kolom nullable, isi record lama dengan ULID baru, lalu jadikan wajib dan unik. Rollback menghapus kolom.
- **Tidak berubah**:
  - slug layanan dan aplikasi (`/layanan/{slug}`, `/go/{slug}`) serta QR beranda dan layanan;
  - kode inventaris di label QR BMN (`/bmn/barang/{kode}`).
  - Alasannya, semua itu memang tercetak atau dibagikan, dan perlindungannya ada di pemeriksaan akses, bukan di kerahasiaan alamat.
- Pinjaman, perbaikan, register surat, dan usulan layanan tidak punya halaman record sendiri; tindakan atasnya berjalan di modal Livewire. Karena itu tabel-tabel tersebut tidak diberi `public_id`.

### 2. Tautan unduh bertanda tangan dan berbatas waktu

- `App\Shared\Support\SignedLink::route()` membentuk tautan `temporarySignedRoute` **relatif** (tanpa host), sehingga tetap sah di balik proxy dan saat domain diakses lewat alias.
- Berlaku untuk `files.show` (`/berkas/{uuid}`), `persuratan.templates.download`, `persuratan.template-versions.download`, dan `reports.monthly.download`.
  - Rutenya memakai middleware `signed:relative`.
  - Urutan middleware: login dulu (bila rute wajib login), lalu tanda tangan, lalu batas laju.
  - Tamu yang membuka tautan diarahkan ke halaman masuk, lalu kembali ke tautan yang sama selama tautan itu masih berlaku.
- Masa berlaku dasar `SIGNED_LINK_MINUTES` (bawaan 30 menit). Waktu kedaluwarsa dibulatkan ke jendela tetap, sehingga:
  - tautan yang sama dibentuk ulang selama satu jendela dan gambar (logo, foto barang) tetap bisa di-cache browser;
  - masa berlaku nyata antara 30 dan 60 menit sejak halaman dibuka.
- Tanda tangan **tidak menggantikan** Policy. Tautan yang sah tetap ditolak bila pembukanya tidak berhak (misalnya laporan seksi lain atau berkas terbatas milik orang lain).
- Tautan tanpa tanda tangan, kedaluwarsa, atau yang diubah (ID berkas ditukar, `expires` diperpanjang) menghasilkan 403 dengan halaman "Tautan tidak berlaku" yang meminta pengguna memuat ulang halaman.
- Tautan dibentuk saat halaman dirender, tidak disimpan di cache katalog.

## Konsekuensi

- Enumerasi ID di panel tidak lagi mungkin, dan jumlah record tidak terbaca dari URL.
- Tautan unduh yang tersimpan di riwayat browser, chat, atau email tidak bisa dipakai lagi setelah paling lama 60 menit.
- Bookmark ke halaman record panel yang dibuat sebelum perubahan ini (berisi ID angka) tidak berlaku lagi. Bookmark ke halaman daftar tetap berlaku.
- Halaman yang dibiarkan terbuka lebih dari 30–60 menit perlu dimuat ulang sebelum mengunduh.
- Rotasi `APP_KEY` membatalkan semua tautan unduh yang sedang beredar. Ini tidak berdampak pada QR yang tercetak, karena QR tidak memakai tanda tangan.
- Tabel baru yang record-nya kelak tampil di URL perlu memakai `HasPublicId` dan migrasi `PublicIdColumn`.
