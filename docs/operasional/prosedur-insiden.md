# Prosedur penanganan insiden keamanan: Barito Hub

- **Dasar:**
  - Peraturan BSSN 1/2024 tentang Pengelolaan Insiden Siber;
  - UU 27/2022 Pasal 46 (pemberitahuan kegagalan pelindungan data pribadi paling lambat 3 × 24 jam);
  - Peraturan BSSN 4/2021.
- **Penanggung jawab insiden:** Staf IT BPDAS Barito, ditunjuk karena belum ada kontak CSIRT sektoral (konfirmasi instansi, 7 Desember 2026).
- **Simulasi:** minimal sekali dua tahun (BSSN 1/2024). Simulasi pertama dijadwalkan setelah rilis v1.0.

## Contoh insiden

- Akun administrator atau operator dipakai orang lain.
- Halaman hub atau WordPress berubah tanpa izin (defacement), atau ada berkas asing di hosting.
- Data pegawai, log, atau arsip backup bocor.
- `.env` atau `APP_KEY` terungkap.
- Lonjakan `auth.login.failed`, `access.denied`, atau `system.error` yang tidak wajar.
- Backup gagal berhari-hari, atau data rusak atau hilang.

## Daftar kontak (diisi instansi)

| Peran | Nama | Telepon | Email dinas |
| --- | --- | --- | --- |
| Penanggung jawab insiden (staf IT) | | | |
| Cadangan staf IT | | | |
| Kepala Subbagian Tata Usaha | | | |
| Kepala Balai | | | |
| Pejabat PDP / pengelola TIK Kementerian Kehutanan | | | |
| BSSN: pelaporan insiden | Lihat kanal resmi di bssn.go.id | | |
| Rumahweb: dukungan teknis | Lewat client area | | |

## Langkah penanganan

### 1. Deteksi dan catat (menit pertama)

1. Catat waktu diketahui, siapa yang melapor, dan gejala yang terlihat. Gunakan templat laporan di bawah.
2. Periksa:
   - menu **Log audit** di `/admin`;
   - tabel `app_events` (`auth.login.failed`, `access.denied`, `system.error`, `settings.changed`, `user.*`, `role.changed`, `file.*`);
   - `storage/logs/laravel-*.log`;
   - log akses di cPanel (Metrics > Raw Access).
3. Jalankan `php artisan hub:health`.

### 2. Batasi kerusakan

1. Bila hub disusupi atau sumbernya belum jelas, matikan hub:

   ```bash
   cd ~/hub-barito && php artisan down --retry=600
   ```

   Pegawai akan melihat halaman 503 "sedang dalam pemeliharaan".
2. Bila ada akun yang dibobol:
   - nonaktifkan akunnya di menu Pengguna;
   - tekan **Reset 2FA**;
   - minta pegawai mengganti sandi Google dan memeriksa perangkat yang login di akun Google-nya.
3. Bila ada dugaan WordPress disusupi, aktifkan mode pemeliharaan WordPress juga. Akun cPanel yang sama bisa membaca berkas hub.
4. Jangan menghapus berkas mencurigakan sebelum diamankan (langkah 3).

### 3. Amankan bukti

1. Salin ke folder bukti yang tidak bisa diakses web, misalnya `~/insiden-YYYYMMDD/`:
   - `storage/logs`;
   - log akses cPanel;
   - arsip backup terakhir sebelum insiden.
2. Ekspor baris `app_events` dan `activity_log` pada rentang waktu insiden:

   ```bash
   mysqldump --where="occurred_at >= 'YYYY-MM-DD'" hub_db app_events > app_events.sql
   ```

3. Unduh folder bukti ke perangkat kantor, lalu catat hash SHA-256 setiap berkas.

### 4. Nilai dampak

- Data apa yang terungkap atau berubah? Data pegawai, log, berkas, atau kredensial?
- Berapa pegawai terdampak, dan sejak kapan?
- Apakah ada data pribadi? Bila ya, berlaku kewajiban pemberitahuan di langkah 5.
- Tingkat insiden:
  - **Rendah**: tidak ada data keluar, layanan pulih cepat.
  - **Sedang**: akun disalahgunakan tanpa bukti data keluar.
  - **Tinggi**: data pribadi atau kredensial keluar, atau sistem dikuasai pihak lain.

### 5. Laporkan

| Kepada | Kapan | Isi |
| --- | --- | --- |
| Kepala Subbagian TU dan Kepala Balai | Segera, paling lambat hari yang sama | Ringkasan, tingkat, tindakan awal |
| Pengelola TIK / pejabat PDP Kementerian Kehutanan | Insiden tingkat Sedang atau Tinggi, paling lambat 1 × 24 jam | Templat laporan di bawah |
| BSSN (kanal pelaporan insiden) | Insiden tingkat Tinggi, segera setelah dinilai | Templat laporan di bawah, sesuai BSSN 1/2024 |
| Pegawai yang datanya terdampak | Bila data pribadi terungkap: **paling lambat 3 × 24 jam** (UU 27/2022 Pasal 46) | Templat pemberitahuan di bawah |

### 6. Pulihkan

1. Tutup celahnya: perbarui paket (`composer update` lalu deploy), perbarui WordPress dan plugin, ganti sandi cPanel, FTP, dan database.
2. Bila `.env` atau `APP_KEY` bocor:
   - ganti `DB_PASSWORD`, `GOOGLE_CLIENT_SECRET` (Google Cloud Console), `BACKUP_ARCHIVE_PASSWORD`, dan sandi SMTP;
   - jalankan `php artisan key:generate --force`. Akibatnya:
     - semua sesi berakhir;
     - rahasia TOTP yang terenkripsi dengan kunci lama tidak terbaca, sehingga semua administrator dan operator harus **Reset 2FA**: akun darurat lewat `php artisan hub:emergency-admin {email} --replace`, lalu reset 2FA yang lain dari panel;
     - hash IP dan email di log lama tidak bisa dicocokkan lagi dengan yang baru.
   - Catat waktu rotasi.
3. Bila data rusak, pulihkan dari backup terakhir yang bersih. Ikuti `docs/operasional/backup-dan-pemulihan.md` bagian Pemulihan di server.
4. Jalankan `php artisan hub:health` sampai semua OK, lalu `php artisan up`.
5. Pantau `app_events` dan log selama 7 hari.

### 7. Evaluasi (paling lambat 14 hari)

- Rapat singkat: penyebab, apa yang berjalan baik, dan apa yang perlu diubah.
- Perbarui daftar periksa BSSN, penilaian dampak, dan dokumen ini bila perlu.
- Simpan laporan akhir bersama bukti.

## Templat laporan insiden

```text
Nomor laporan     : INS-YYYY-NN
Sistem            : Barito Hub (hub.bpdasbarito.or.id)
Waktu diketahui   : [tanggal, jam WITA]
Pelapor           : [nama, jabatan]
Penanggung jawab  : [nama staf IT]
Jenis insiden     : [akun dibobol / defacement / kebocoran data / malware / lainnya]
Tingkat           : [Rendah / Sedang / Tinggi]
Kronologi         : [urutan kejadian]
Dampak            : [data dan pegawai terdampak, durasi gangguan]
Tindakan awal     : [langkah 2 dan 3 yang sudah dilakukan]
Rencana pemulihan : [langkah 6]
Kontak            : [telepon dan email dinas]
```

## Templat pemberitahuan ke pegawai terdampak

```text
Yth. [nama pegawai],

Pada [tanggal], kami menemukan kegagalan pelindungan data pribadi pada Barito Hub.

Data yang terungkap : [misalnya nama, email, NIP]
Kapan dan bagaimana : [ringkasan singkat]
Yang sudah kami lakukan : [misalnya akun diamankan, celah ditutup]
Yang perlu Anda lakukan : [misalnya ganti sandi Google, waspadai email mencurigakan]

Pertanyaan dapat disampaikan ke [kontak staf IT].

[Nama], Staf IT BPDAS Barito
```

## Catatan simulasi

| Tanggal | Skenario | Peserta | Hasil dan perbaikan |
| --- | --- | --- | --- |
| | | | |
