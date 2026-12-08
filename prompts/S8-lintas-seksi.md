# Prompt S8: Penguatan lintas seksi (Tahap 4, v1.3)

Baca `CLAUDE.md` dan bagian berikut dari `docs/RANCANGAN-TEKNIS.md`:
- Tahapan pengembangan dan peluncuran lintas seksi
- Pengguna dan peran (Pimpinan)
- Kebutuhan fungsional F12, F16, F23
- Kriteria penerimaan AC17 dan AC18

Susun rencana dulu.

## Tugas
1. Atur peran `pimpinan` dengan cakupan sesuai unit: pengguna di unit dengan `sees_all_units` melihat semua seksi; kepala seksi atau subbagian hanya melihat seksinya. Terapkan lewat Policy dan query scope, lalu uji.
2. Buat dashboard pimpinan yang hanya-baca. Isinya:
   - pemakaian layanan per seksi;
   - nomor surat per seksi, jenis naskah, dan bulan;
   - ringkasan BMN per seksi (jumlah barang, dipinjam, rusak, biaya perbaikan);
   - tren bulanan.
   Gunakan widget Filament dengan polling 30 sampai 60 detik.
3. Buat laporan bulanan per seksi yang bisa diekspor XLSX, ditambah job terjadwal yang menyiapkan laporan bulan lalu setiap tanggal 1 pukul 07.00 WITA.
4. Buat fitur favorit, agar pegawai bisa menyematkan layanan di beranda, dan usulan layanan dari seksi lewat formulir. Usulan ditinjau administrator.
5. Buat cek status aplikasi (F12): interface `HealthChecker` dengan implementasi `HttpHealthChecker`, cek tiap 5 menit lewat scheduler untuk aplikasi yang bisa dijangkau dari hosting, titik status di kartu, dan `health_checks` disimpan 30 hari.
6. Catat kejadian baru ke `app_events`.

## Selesai bila
- AC17 dan AC18 lulus.
- CI hijau.
- CHANGELOG v1.3.0 diperbarui.

Akhiri sesi dengan ringkasan sesuai Definition of Done.
