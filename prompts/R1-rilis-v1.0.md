# Prompt R1: Persiapan rilis v1.0 ke cPanel Rumahweb

Baca `CLAUDE.md` dan bagian "Hosting, infrastruktur, dan deployment" di `docs/RANCANGAN-TEKNIS.md`. Susun rencana dulu.

## Tugas
1. Buat workflow GitHub Actions untuk deploy dari tag `v*`:
   - jalankan tes, `composer install --no-dev --optimize-autoloader`, dan `npm run build`;
   - kirim hasilnya ke `~/hub-barito` lewat rsync dan SSH, memakai secret `SSH_HOST`, `SSH_USER`, `SSH_KEY`, dan `SSH_PORT`;
   - di server jalankan `php artisan down`, `migrate --force`, `optimize`, `filament:optimize`, lalu `up`.
2. Tulis `docs/operasional/panduan-deploy.md` untuk langkah manual di cPanel:
   - membuat subdomain `hub` dengan document root `~/hub-barito/public` (dan cara alternatif bila tidak diizinkan);
   - mengaktifkan AutoSSL dan memilih PHP 8.5 lewat MultiPHP;
   - memasang ekstensi PHP yang dibutuhkan;
   - membuat database dan user database khusus;
   - memasang cron `* * * * * cd ~/hub-barito && php artisan schedule:run`;
   - mengisi `.env` produksi dengan izin 600;
   - mendaftarkan OAuth Google dengan redirect URI produksi.
3. Buat `docs/operasional/checklist-rilis.md`:
   - backup sebelum rilis;
   - smoke test;
   - tautan di WordPress (`?src=wordpress`);
   - cetak QR;
   - sosialisasi per seksi;
   - pendaftaran aplikasi (Repositori Aplikasi SPBE dan sistem elektronik lingkup publik lewat surat dinas);
   - berita acara serah terima.
4. Tulis panduan pengguna singkat dalam Bahasa Indonesia di `docs/panduan/`: pegawai, operator layanan, dan administrator.
5. Perbarui CHANGELOG dengan versi v1.0.0.

Jangan menjalankan deploy ke produksi. Cukup siapkan workflow dan dokumennya. Akhiri sesi dengan ringkasan.
