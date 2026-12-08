# Prompt S3: Pengerasan keamanan, backup, dan kesiapan UAT (Tahap 1, v1.0)

Baca `CLAUDE.md` dan bagian berikut dari `docs/RANCANGAN-TEKNIS.md`:
- Kontrol keamanan sesuai Peraturan BSSN 4/2021 (13 kategori)
- Mitigasi karena satu akun cPanel dengan WordPress
- Hosting, infrastruktur, dan deployment
- Pemeliharaan, backup, dan monitoring
- Kombinasi penyimpanan, bagian "Backup sementara sampai NAS diotomasi"
- Kepatuhan, terutama UU 27/2022 dan PP 71/2019
- Kriteria penerimaan AC11, AC12

Susun rencana dulu.

## Tugas
1. Pasang middleware header keamanan: CSP, HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy. Uji agar Filament dan Livewire tetap berjalan dengan CSP tersebut.
2. Atur sesi: cookie Secure, HttpOnly, SameSite=Lax, batas waktu dari Pengaturan, dan ID sesi dibuat ulang setelah login.
3. Validasi semua unggahan: tipe MIME, ekstensi, ukuran, dan sanitasi SVG. Berkas internal disimpan di disk privat dan diunduh lewat controller yang memeriksa Policy.
4. Atur backup dengan spatie/laravel-backup: arsip harian pukul 01.00 WITA berisi database dan disk privat, dienkripsi dengan kata sandi dari `.env`, disimpan 30 hari di folder di luar `public_html`. Kirim email ke staf IT bila backup gagal, dan catat kejadiannya.
5. Buat retensi dan rekap: click_logs, login_logs, dan app_events dibersihkan setelah 12 bulan (nilainya dari Pengaturan); rekap harian disimpan permanen.
6. Buat halaman `/tentang` berisi kebijakan privasi (data apa yang diproses, untuk apa, berapa lama disimpan, dan kontak staf IT), sesuai UU PDP.
7. Siapkan dokumen pendukung:
   - `docs/keamanan/daftar-periksa-bssn.md`: 13 kategori kontrol, bukti, dan status;
   - `docs/pdp/rekaman-pemrosesan.md` dan `docs/pdp/penilaian-dampak.md` (versi singkat);
   - `docs/operasional/prosedur-insiden.md`;
   - `docs/operasional/backup-dan-pemulihan.md`, termasuk langkah unduh mingguan dan uji pulih ke Laragon.
8. Siapkan `docs/uat/skenario-uat.md` berisi skenario uji untuk uji coba satu seksi dan UAT 5 sampai 10 pegawai.
9. Pastikan `APP_DEBUG=false` di konfigurasi produksi, pesan eror umum, dan log tanpa data rahasia.

## Selesai bila
- AC11 dan AC12, sejauh bisa diuji otomatis, lulus.
- Daftar periksa BSSN terisi.
- `php artisan backup:run` berhasil di lokal.
- CI hijau.

Akhiri sesi dengan ringkasan sesuai Definition of Done.
