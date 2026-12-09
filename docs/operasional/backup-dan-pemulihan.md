# Backup dan pemulihan: Barito Hub

Panduan staf IT untuk backup harian, pengunduhan mingguan, dan uji pemulihan ke Laragon. Berlaku sampai backup ke NAS Synology diotomasi (Tahap 5).

## 1. Ringkasan

| Butir | Nilai |
| --- | --- |
| Isi arsip | Dump database MySQL (`db-dumps/mysql-<nama_db>.sql`) dan disk privat `storage/app/private` (logo dan berkas unggahan; tanpa `livewire-tmp` dan `imports`) |
| Jadwal (WITA) | 00.50 `backup:clean`, 01.00 `backup:run`, 08.00 `backup:monitor` |
| Lokasi di server | `BACKUP_PATH`, misalnya `/home/<akun>/backups/hub` (di luar `public_html`), subfolder `barito-hub/` |
| Nama berkas | `barito-hub-YYYY-MM-DD-HH-mm-ss.zip` |
| Enkripsi | AES-256, kata sandi `BACKUP_ARCHIVE_PASSWORD` di `.env` |
| Masa simpan | 30 hari di hosting. Bila ukuran total melewati `BACKUP_MAX_STORAGE_MB` (bawaan 5000 MB), arsip tertua dihapus |
| Notifikasi | Email ke `BACKUP_NOTIFICATION_EMAIL` hanya saat gagal atau tidak sehat. Semua hasil dicatat di `app_events` (`backup.succeeded`, `backup.failed`, `backup.unhealthy`, `backup.unencrypted`, `backup.cleanup_failed`) |
| Lapis kedua | Backup bawaan akun Rumahweb (cek cakupan dan masa simpannya di client area, lalu catat di bagian 7) |
| Lapis ketiga | Salinan mingguan yang diunduh staf IT ke komputer atau NAS kantor |

## 2. Kata sandi arsip

- Buat sekali dengan generator sandi minimal 32 karakter, lalu isi di `.env` server (`BACKUP_ARCHIVE_PASSWORD=`).
- Simpan juga di **brankas sandi instansi** atau amplop tersegel di brankas fisik. Tanpa kata sandi ini, arsip **tidak bisa dibuka sama sekali**.
- Jangan disimpan di repositori, email, atau chat.
- Bila sandi diganti, arsip lama tetap memakai sandi lama. Simpan keduanya sampai arsip lama habis masa simpannya (30 hari).
- `php artisan hub:health` gagal bila sandi kosong.

## 3. Memeriksa backup

```bash
cd ~/hub-barito
php artisan backup:list     # daftar arsip, umur, ukuran, status sehat
php artisan hub:health      # baris "backup": terakhir <tanggal>, terenkripsi
```

Kejadian `backup.*` juga bisa dilihat di menu **Log audit** `/admin`.

## 4. Unduh mingguan (setiap Senin)

1. Masuk cPanel, buka **File Manager**, lalu folder `BACKUP_PATH/barito-hub/`. Bisa juga lewat SFTP: `sftp <akun>@<server>`.
2. Unduh arsip terbaru, yaitu yang bertanggal hari itu dini hari.
3. Simpan di komputer atau NAS kantor, misalnya `\\NAS\backup\barito-hub\YYYY\`. Perangkat dan folder itu harus terkunci dan hanya bisa dibuka staf IT.
4. Hapus salinan di kantor yang lebih tua dari 12 minggu.
5. Isi log unduhan di bagian 8.

## 5. Uji pemulihan ke Laragon

Lakukan setiap 3 bulan, sesudah perubahan besar struktur database, dan sebelum rilis mayor. Gunakan komputer staf IT, bukan server produksi.

### 5.1 Ekstrak arsip

Pilih salah satu cara:

- **Pakai 7-Zip (Windows)**: klik kanan arsip, pilih *7-Zip > Extract to "barito-hub-…\"*, lalu masukkan kata sandi. Explorer bawaan Windows tidak bisa membuka zip AES-256.
- **Pakai PHP**: tidak perlu memasang aplikasi lain. Simpan skrip berikut sebagai `ekstrak-backup.php` **di luar** folder arsip:

  ```php
  <?php
  // php ekstrak-backup.php <arsip.zip> <folder-tujuan>; kata sandi dari env BACKUP_ARCHIVE_PASSWORD
  [$_, $zipPath, $target] = $argv;
  $zip = new ZipArchive();
  if ($zip->open($zipPath) !== true) { fwrite(STDERR, "Arsip tidak bisa dibuka\n"); exit(1); }
  $zip->setPassword((string) getenv('BACKUP_ARCHIVE_PASSWORD'));
  if (! $zip->extractTo($target)) { fwrite(STDERR, "Gagal ekstrak: kata sandi salah?\n"); exit(1); }
  for ($i = 0; $i < $zip->numFiles; $i++) { echo $zip->getNameIndex($i), PHP_EOL; }
  ```

  Jalankan di Git Bash Laragon:

  ```bash
  read -s -p "Kata sandi arsip: " BACKUP_ARCHIVE_PASSWORD; export BACKUP_ARCHIVE_PASSWORD
  php ekstrak-backup.php ~/Downloads/barito-hub-2026-12-09-01-00-03.zip ~/pulih
  unset BACKUP_ARCHIVE_PASSWORD
  ```

Hasil ekstrak: `pulih/db-dumps/mysql-<nama_db>.sql` dan `pulih/private/…`.

### 5.2 Pulihkan database

```bash
MYSQL=/c/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe
$MYSQL -u root -e "DROP DATABASE IF EXISTS hub_barito_restore; CREATE DATABASE hub_barito_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
$MYSQL -u root hub_barito_restore < ~/pulih/db-dumps/mysql-hub_barito.sql
```

### 5.3 Periksa hasilnya

```bash
cd /c/laragon/www/barito-hub
# Jumlah tabel dan baris penting
$MYSQL -u root -e "SELECT COUNT(*) AS tabel FROM information_schema.tables WHERE table_schema='hub_barito_restore';
  SELECT (SELECT COUNT(*) FROM hub_barito_restore.users) pengguna,
         (SELECT COUNT(*) FROM hub_barito_restore.services) layanan,
         (SELECT MAX(occurred_at) FROM hub_barito_restore.app_events) kejadian_terakhir;"
# Aplikasi bisa membaca database hasil pulih
DB_DATABASE=hub_barito_restore php artisan migrate:status
```

Uji dianggap **berhasil** bila:

- semua migrasi berstatus *Ran*;
- jumlah pengguna dan layanan sesuai produksi pada tanggal arsip;
- `kejadian_terakhir` mendekati jam backup.

Bila ingin membuka aplikasinya, salin `pulih/private/*` ke `storage/app/private/`, ubah `DB_DATABASE` di `.env` lokal sementara, lalu buka `http://barito-hub.test`. Kembalikan `.env` sesudahnya.

### 5.4 Bersihkan

```bash
$MYSQL -u root -e "DROP DATABASE hub_barito_restore;"
rm -rf ~/pulih
```

Data pegawai asli tidak boleh tertinggal di komputer setelah uji selesai.

## 6. Pemulihan di server (saat insiden atau data rusak)

1. `php artisan down --retry=600`
2. Backup kondisi sekarang dulu, walau rusak: `php artisan backup:run --only-db`.
3. Pilih arsip bersih terakhir (`php artisan backup:list`), lalu ekstrak di folder di luar `public_html` dengan skrip PHP di 5.1.
4. Pulihkan database. Pakai kredensial dari `.env`; mysql akan meminta sandinya:

   ```bash
   mysql -u <DB_USERNAME> -p <DB_DATABASE> < ~/pulih/db-dumps/mysql-<DB_DATABASE>.sql
   ```

5. Pulihkan berkas bila perlu: `rsync -a ~/pulih/private/ ~/hub-barito/storage/app/private/`.
6. Jalankan `php artisan migrate --force` (bila arsip lebih tua dari rilis terakhir), `php artisan optimize`, lalu `php artisan hub:health`.
7. `php artisan up`, kemudian hapus `~/pulih`.
8. Catat di laporan insiden: arsip yang dipakai dan rentang data yang hilang (sejak jam backup sampai insiden).

## 7. Backup bawaan Rumahweb (diisi staf IT)

| Butir | Hasil pengecekan |
| --- | --- |
| Frekuensi | |
| Masa simpan | |
| Cakupan (berkas, database, email) | |
| Cara memulihkan (self-service / tiket) | |
| Tanggal dicek | |

## 8. Log unduhan mingguan dan uji pemulihan

| Tanggal | Kegiatan (unduh / uji pulih) | Arsip | Hasil | Petugas |
| --- | --- | --- | --- | --- |
| 9 Desember 2026 | Uji pulih lokal (S3, lingkungan pengembangan) | `barito-hub-2026-12-09-23-35-42.zip` | Berhasil: ekstrak dengan sandi; sandi salah ditolak; 30 dari 30 tabel; jumlah `users`, `services`, `migrations` sama; `migrate:status` semua *Ran* | Tim pengembang |
| | | | | |
