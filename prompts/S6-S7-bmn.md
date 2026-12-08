# Prompt S6 dan S7: Modul BMN (Tahap 3, v1.2)

Baca `CLAUDE.md` dan bagian berikut dari `docs/RANCANGAN-TEKNIS.md`:
- Keputusan modul Persuratan dan BMN
- Modul BMN (perangkat elektronik)
- Halaman dan rute (/bmn, /bmn/barang/{kode})
- Kriteria penerimaan AC10

Susun rencana dulu. Karena pekerjaannya sekitar 4 minggu, bagi menjadi dua sesi:
- S6: data, peminjaman, dan perbaikan;
- S7: panel, label QR, dashboard, laporan, dan impor.

## Tugas
1. Buat migrasi `bmn_*`: categories, locations, items (dengan unit_id seksi penanggung jawab, asset_code, dan nup), location_histories, loans, dan repairs. Gunakan enum ItemCondition, ItemStatus, dan RepairStatus.
2. Buat Action berikut:
   - `BorrowItem`: tolak bila barang sedang dipinjam, diperbaiki, atau tidak aktif.
   - `ReturnItem`: status kembali menjadi tersedia dan returned_at terisi.
   - `MoveItem`: otomatis membuat riwayat lokasi.
   - `RecordRepair`: mengubah status sesuai tahap perbaikan.
   Setiap Action diuji.
3. Buat panel Filament `/bmn`:
   - Operator BMN mengelola semua data;
   - pegawai melihat barang dan riwayat pinjamannya sendiri;
   - halaman detail barang menampilkan data, lokasi, peminjam saat ini, serta riwayat pinjam, perbaikan, dan lokasi.
4. Buat label QR per barang yang mengarah ke `/bmn/barang/{kode}`. Halaman itu wajib login, lalu meneruskan ke detail barang di panel. Sediakan cetak label massal dalam PDF atau HTML siap cetak.
5. Buat widget dashboard peminjaman yang lewat jatuh tempo, dengan polling.
6. Buat laporan XLSX lewat Export Action Filament: barang per lokasi, barang per seksi, barang sedang dipinjam, barang rusak, dan biaya perbaikan per tahun.
7. Buat impor data awal barang dari Excel atau CSV, dengan validasi per baris, untuk input barang elektronik tiap seksi.
8. Foto barang disimpan di disk privat dengan batas ukuran dan tipe file.
9. Catat bmn.loan.created, bmn.loan.returned, bmn.repair.created, dan bmn.item.moved ke `app_events`, lalu perbarui kartu BMN di katalog agar mengarah ke `/bmn`.

## Selesai bila
- AC10 lulus.
- Tes arsitektur lulus.
- CI hijau.
- CHANGELOG v1.2.0 diperbarui.

Akhiri setiap sesi dengan ringkasan sesuai Definition of Done.
