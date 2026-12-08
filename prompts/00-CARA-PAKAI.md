# Cara memakai paket prompt Barito Hub di VS Code

## Isi paket
- `CLAUDE.md`: aturan tetap proyek. Letakkan di root repositori; Claude Code membacanya otomatis di setiap sesi.
- `docs/RANCANGAN-TEKNIS.md`: dokumen rancangan teknis v1.4, acuan tunggal.
- `prompts/S0-...md` sampai `S8-...md`: satu prompt untuk satu sprint, dijalankan berurutan.
- `prompts/R1-rilis-v1.0.md`: persiapan rilis produksi setelah S3.

## Persiapan satu kali
1. Pastikan Laragon memakai PHP 8.5, MySQL atau MariaDB, Composer, Node LTS, dan Git.
2. Buat repositori Git kosong (GitHub, privat), misalnya `bpdasbarito/hub-barito`.
3. Buat folder `C:\laragon\www\hub-barito`, lalu salin ke dalamnya `CLAUDE.md`, folder `docs/`, dan folder `prompts/`.
4. Buka folder itu di VS Code dan jalankan Claude Code (ekstensi atau terminal `claude`).
5. Buat database `hub_barito` di Laragon.

## Cara menjalankan satu sprint
1. Mulai sesi baru Claude Code untuk setiap sprint.
2. Aktifkan Plan Mode (Shift+Tab), lalu tempel isi prompt sprint, misalnya `S0-fondasi.md`.
3. Tinjau rencana yang diajukan Claude. Setujui atau koreksi dulu sebelum Claude mulai menulis kode.
4. Biarkan Claude bekerja. Bila Claude bertanya soal hal yang tidak ada di dokumen, jawab dan catat jawabannya di `docs/adr/`.
5. Di akhir sprint, periksa:
   - `php artisan test`, `./vendor/bin/phpstan analyse`, dan `./vendor/bin/pint --test` semuanya lulus;
   - setiap kriteria penerimaan (AC) sprint itu dicoba manual di `http://hub-barito.test`.
6. Commit, push, lalu demo ke penghubung seksi sesuai bagian Tahapan.

## Urutan
| Prompt | Tahap | Hasil |
|---|---|---|
| S0 Fondasi | Tahap 1 | Kerangka proyek, CI, unit kerja, peran, pencatatan kejadian |
| S1 Katalog | Tahap 1 | Katalog layanan, panel /admin, QR |
| S2 Login dan akses | Tahap 1 | Login Google, aturan akses, Pengaturan |
| S3 Pengerasan | Tahap 1 | Keamanan, backup, siap UAT |
| R1 Rilis v1.0 | Tahap 1 | Deploy ke cPanel Rumahweb |
| S4 dan S5 Persuratan | Tahap 2 (v1.1) | Register nomor surat dan naskah |
| S6 dan S7 BMN | Tahap 3 (v1.2) | Barang, peminjaman, perbaikan |
| S8 Lintas seksi | Tahap 4 (v1.3) | Dashboard pimpinan, laporan per seksi |

## Tips
- Satu sesi untuk satu sprint, agar konteks Claude tetap bersih. Bila sesi terlalu panjang, minta Claude merangkum progres ke `docs/progress.md`, lalu mulai sesi baru.
- Jangan meminta fitur Tahap 5 (Google Drive, NAS, AI) sebelum Tahap 4 selesai dan disetujui pimpinan.
- Bila dokumen rancangan berubah, perbarui `docs/RANCANGAN-TEKNIS.md` di repositori dan beri tahu Claude di awal sesi berikutnya.
