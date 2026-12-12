# ADR 0009: Panel `/bmn`, label QR, impor data awal, dan laporan XLSX

- Status: Diterima
- Tanggal: 12 Desember 2026
- Sprint: S7 BMN: panel, label QR, laporan, dan impor (Tahap 3, v1.2)
- Acuan: `docs/RANCANGAN-TEKNIS.md` v1.7, bagian Peta halaman, F15, AC10; ADR 0006 dan 0008

## Konteks

S6 menyiapkan tabel dan Action BMN tanpa antarmuka. Hal-hal berikut belum diatur:

1. Seberapa banyak data barang yang boleh dilihat pegawai biasa. Rancangan menyebut pegawai melihat barang dan pinjamannya sendiri, tetapi detail barang juga memuat peminjam saat ini.
2. Rute label QR `/bmn/barang/{kode}` berada di dalam awalan panel `/bmn` dan bisa berbenturan dengan rute resource panel.
3. Bentuk cetak label. Hosting tidak punya Node atau pembuat PDF, dan pengguna memilih HTML siap cetak.
4. Perilaku impor data awal bila sebagian baris salah.
5. Arti "laporan per seksi" untuk operator, yang berbeda dari laporan bulanan pimpinan (ADR 0007).

## Keputusan

### 1. Hak lihat pegawai: barang ya, peminjam tidak

- `BmnPolicy::viewAny` dan `view`: semua pegawai aktif melihat daftar dan detail barang, termasuk lokasi, kondisi, status, dan riwayat lokasi.
- `BmnPolicy::viewCustody` (hanya Operator BMN) membuka nama peminjam, keperluan, riwayat pinjaman, dan riwayat perbaikan. Pegawai lain hanya melihat "Sedang dipinjam sampai {tanggal}". Ini sesuai prinsip data pegawai seminimal mungkin.
- Menu Peminjaman (`LoanPolicy`) menampilkan semua pinjaman bagi operator, dan hanya pinjaman sendiri bagi pegawai ("Pinjaman saya").
- Perbaikan, kategori, lokasi, ringkasan, laporan, impor, dan cetak label hanya untuk Operator BMN (`RepairPolicy`, `MasterDataPolicy`, `BmnPolicy`).
- Panel memakai `ModulePanel` (ADR 0008): semua pegawai aktif boleh masuk, TOTP wajib untuk operator.
- Barang, pinjaman, dan perbaikan tidak bisa dihapus dari panel. Barang yang tidak dipakai lagi berstatus tidak aktif, karena riwayatnya dipakai laporan.

### 2. Rute label QR di luar panel, resource memakai slug `items`

- `GET /bmn/barang/{kode}` (`bmn.items.label`, middleware `web` dan `auth`) diteruskan ke `/bmn/items/{id}` setelah login. Kode tidak peka huruf besar dan kecil; kode tak dikenal menghasilkan 404.
- Resource barang di panel memakai slug `items`, bukan `barang`, agar rute label tidak tertimpa rute detail Filament (`/bmn/{slug}/{record}`).
- Controller tipis memanggil Action `FindItemByLabel`.

### 3. Label dicetak dari HTML

- Aksi massal **Cetak label QR** di daftar barang membuka `GET /bmn/label/cetak?items=…` (Operator BMN, paling banyak 200 label sekali cetak).
- Action `BuildItemLabels` membuat SVG QR lewat kontrak `QrCodeGenerator`, disisipkan sebagai data URI (`img-src data:` sudah diizinkan CSP).
- Isi QR adalah URL label yang dibentuk `route()` dari `APP_URL`, tidak ditulis langsung di kode.
- Halaman cetak berupa grid tiga kolom A4 dengan CSS `@media print`. Tombol Cetak memakai satu skrip ber-nonce CSP.
- Tidak ada paket PDF baru.

### 4. Impor data awal: semua atau tidak sama sekali

- Action `ImportItems` menerima CSV (pemisah koma atau titik koma dideteksi dari baris pertama) atau XLSX lewat `App\Shared\Files\SpreadsheetReader` (OpenSpout). Batasnya 2 MB dan 1.000 baris.
- Kolom wajib: `nama`, `kategori`, `gedung`, `ruang`, `kode_unit`. Kategori, lokasi, dan unit dicocokkan dengan nama atau kode yang aktif, tidak peka huruf besar dan kecil.
- Setiap baris diperiksa dengan aturan formulir (`ItemData`). Pasangan kode barang dan NUP juga diperiksa ganda di dalam berkas dan terhadap data tersimpan.
- Bila satu baris salah, tidak ada yang disimpan, dan semua galat dilaporkan dengan nomor baris berkas. Unggah ulang setelah diperbaiki tidak membuat barang ganda.
- Pendaftaran tetap lewat `RegisterItem` dalam satu transaksi, sehingga kode inventaris dan riwayat lokasi pertama terbentuk seperti input manual.

### 5. Laporan operator dibuat langsung

- Action `ExportBmnReport` menyediakan lima XLSX: barang per lokasi, barang per seksi, barang dipinjam, barang rusak, dan biaya perbaikan per tahun (menurut tanggal selesai, dengan baris jumlah).
- Laporan dibuat sinkron lewat `XlsxWorkbook`, tanpa berkas tersimpan, seperti ekspor register (ADR 0008).
- Laporan ini berisi daftar barang untuk pengelola dan memuat nama peminjam. Laporan bulanan pimpinan (ADR 0007) tetap berisi angka agregat per seksi.

### 6. Ringkasan dengan polling

Halaman Ringkasan (Operator BMN) memuat jumlah barang per keadaan dan tabel pinjaman lewat jatuh tempo (`Loan::overdue()`). Keduanya diperbarui tiap 60 detik lewat polling Livewire, karena hosting tanpa WebSocket.

### 7. Foto dan data barang

- Foto diunggah di formulir barang lewat Action `AttachItemPhoto` (`FileCategory::ItemPhoto`). Berkasnya terikat ke barang lewat `fileable`, dan foto lama dihapus saat diganti.
- Foto ditampilkan lewat `/berkas/{uuid}`, karena klasifikasinya internal dan semua pegawai yang login boleh melihat barang.
- Ubah data memakai Action `UpdateItem` dengan DTO `ItemDetailsData`. Lokasi, status, dan kondisi tidak bisa diubah di formulir, hanya lewat pindah, pinjam, kembali, dan perbaikan, agar riwayatnya lengkap (ADR 0006).

## Konsekuensi

- Pegawai bisa mencari barang dan lokasinya tanpa melihat siapa peminjamnya.
- Label yang sudah dicetak tetap berlaku selama `APP_URL` tidak berubah. Pergantian domain mengharuskan label dicetak ulang.
- Berkas impor dengan banyak galat harus diperbaiki seluruhnya sebelum ada data yang masuk. Ini disengaja agar data awal konsisten.
- Ekspor besar membebani satu permintaan PHP, sama seperti ADR 0008.
