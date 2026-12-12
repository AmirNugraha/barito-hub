# ADR 0006: Kode inventaris, peminjaman dan perbaikan BMN, dan pengaman pinjaman ganda

- Status: Diterima
- Tanggal: 12 Desember 2026
- Sprint: S6 BMN, data, peminjaman, dan perbaikan (Tahap 3, v1.2)
- Acuan: `docs/RANCANGAN-TEKNIS.md` v1.6, bagian Keputusan modul Persuratan dan BMN, Modul BMN (perangkat elektronik), AC10

## Konteks

Modul BMN mencatat lokasi, peminjaman, dan perbaikan perangkat elektronik. Ini pencatatan operasional, bukan penatausahaan BMN resmi. Rancangan v1.5 menyisakan beberapa hal terbuka:

1. Label QR mengarah ke `/bmn/barang/{kode}`, tetapi tidak jelas kode mana yang dipakai. Kode barang dan NUP resmi panjang (`3.10.02.01.002` dan NUP), dan belum tentu terisi untuk setiap barang saat data awal dimasukkan.
2. AC10 menolak peminjaman barang yang dipinjam atau diperbaiki. Belum diatur dua hal: barang rusak berat yang statusnya masih tersedia, dan dua operator yang menekan tombol pinjam bersamaan.
3. Tabel `bmn_repairs` punya status `dilaporkan`/`dikerjakan`/`selesai`/`tidak_bisa_diperbaiki`, tetapi pengaruhnya ke status barang belum ditetapkan.
4. `bmn_items.photo_path` menyimpan path berkas langsung, berbeda dengan aturan berkas lewat `stored_files` (ADR 0004).
5. Belum jelas apakah barang yang sedang dipinjam boleh dipindah lokasinya.

## Keputusan

### 1. Kode inventaris hub untuk label QR

Diputuskan pengguna pada sesi S6.

- `bmn_items.inventory_code` = `BMN-` + id 5 digit, misalnya `BMN-00042`. Kode ini unik dan diisi `RegisterItem` tepat setelah insert, di dalam transaksi yang sama.
- Label QR dan rute `/bmn/barang/{kode}` (S7) memakai kode ini:
  - selalu ada walau kode barang atau NUP belum diisi;
  - QR-nya kecil;
  - kode barang resmi tidak terpampang di URL.
- `asset_code` (kode barang) dan `nup` tetap disimpan untuk dicocokkan dengan SIMAN. Keduanya opsional tetapi diisi berpasangan, dan pasangannya unik, termasuk terhadap barang yang sudah dihapus (soft delete).

### 2. Aturan peminjaman

- Barang bisa dipinjam hanya bila status `tersedia` **dan** kondisi bukan `rusak_berat`. Aturan rusak berat diputuskan pengguna. Barang rusak ringan masih bisa dipinjam, dan kondisinya tercatat di `condition_out`.
- Peminjam harus pegawai aktif. Jatuh tempo harus setelah sekarang; tanggal tanpa jam dianggap akhir hari itu.
- Pengembalian:
  - `returned_at` diisi;
  - `condition_in` wajib dan menjadi kondisi barang;
  - status kembali `tersedia`.

  Bila `condition_in` rusak berat, barang memang tersedia tetapi tidak bisa dipinjam sampai diperbaiki.
- Pinjam, kembali, pindah, dan perbaikan hanya dicatat Operator BMN aktif (`BmnPolicy`). Administrator tidak otomatis boleh. Hak lihat pegawai dibangun bersama panel di S7.

### 3. Dua lapis pengaman terhadap pinjaman ganda

1. **Kunci baris**: setiap Action BMN mengunci baris barang dengan `SELECT ... FOR UPDATE` di dalam transaksi. Operator kedua menunggu, lalu melihat status `dipinjam` dan mendapat pesan validasi yang jelas.
2. **Indeks unik di basis data**: `bmn_loans.open_item_id` adalah kolom generated `CASE WHEN returned_at IS NULL THEN item_id END` dengan indeks unik. Satu barang tidak mungkin punya dua pinjaman terbuka, walaupun ada kode lain yang lupa mengunci.

`bmn_repairs.open_item_id` memakai pola yang sama untuk status `dilaporkan` dan `dikerjakan`. Ekspresinya berlaku sama di MySQL dan SQLite. Di MySQL, FK `item_id` bertipe RESTRICT, sehingga boleh dipakai di kolom generated.

Tes konkurensi `tests/Concurrency/BorrowConcurrencyTest.php` menjalankan tiga proses yang meminjam barang yang sama bersamaan; hanya satu yang berhasil. Saat diuji tanpa kunci baris, indeks unik tetap mencegah pinjaman ganda, tetapi pengguna mendapat galat basis data. Karena itu keduanya dipertahankan.

### 4. Tahap perbaikan mengatur status barang

| Tahap | Status barang | Kondisi barang |
| --- | --- | --- |
| `dilaporkan` (`RecordRepair`) | `diperbaiki`, sehingga tidak bisa dipinjam (AC10) | tetap |
| `dikerjakan` | `diperbaiki` | tetap |
| `selesai` | `tersedia` | `baik` (bawaan) atau `rusak_ringan`, dari masukan |
| `tidak_bisa_diperbaiki` | `tidak_aktif` | `rusak_berat` |

- Tahap hanya maju (`RepairStatus::canMoveTo`). Tahap akhir tidak bisa diubah lagi.
- `finished_at` terisi di tahap akhir. Biaya, tindakan, dan teknisi bisa dilengkapi di tahap mana pun; isian kosong tidak menimpa catatan tahap sebelumnya.
- Barang yang sedang dipinjam tidak bisa dilaporkan rusak sebelum dikembalikan, agar kondisi saat kembali tercatat.

### 5. Riwayat lokasi lengkap sejak didaftarkan

- `RegisterItem` menulis penempatan pertama (`from_location_id` null).
- `MoveItem` menulis setiap perpindahan beserta pelaku dan catatan.
- Barang yang sedang dipinjam boleh dipindah, karena lokasi berarti tempat simpan barang, bukan posisi peminjam.
- `location_id` hanya diubah lewat dua Action itu.
- Riwayat lokasi, pinjaman, dan perbaikan menolak delete di model.

### 6. Foto barang lewat `stored_files`

- `photo_path` diganti `photo_file_id` (UUID `stored_files`, SET NULL).
- Kategori baru `FileCategory::ItemPhoto`: jpg/jpeg, webp, png; maksimal 2 MB; klasifikasi internal; gambar raster diperiksa.
- Unggahnya dibangun di panel S7, dengan berkas terikat ke barang lewat `fileable` agar tidak dihapus `hub:prune-files`.

### 7. Unit penanggung jawab tidak bisa dihapus

`BmnUnitReferences` mendaftar ke kontrak `UnitReferences` (ADR 0005). Seksi yang menjadi penanggung jawab barang, termasuk barang yang sudah dihapus, hanya bisa dinonaktifkan.

### 8. Kejadian tanpa isian bebas

`app_events` mencatat:

- `bmn.item.created`, `bmn.loan.created`, `bmn.loan.returned`, `bmn.item.moved`, `bmn.repair.created`, `bmn.repair.updated`;
- metadatanya: kode inventaris, unit, lokasi, ID peminjam, jatuh tempo, flag terlambat, tahap, dan biaya.

Keperluan pinjam dan uraian kerusakan tidak ikut dicatat.

## Akibat

- Label QR (S7) cukup memuat `BMN-00042` dan bisa dicetak sebelum kode barang resmi diisi.
- Data barang asli dan lokasi tidak dibuat seeder. Keduanya diisi Operator BMN lewat panel atau impor (S7). Seeder hanya membuat kategori awal; di environment local ada data berlabel "UJI".
- Scope `Loan::overdue()` siap dipakai widget jatuh tempo (S7).
- Langkah CI "Tes konkurensi (MySQL)" kini menjalankan tes penomoran surat dan tes peminjaman.
