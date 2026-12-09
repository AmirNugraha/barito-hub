# Panduan deploy Barito Hub ke cPanel Rumahweb

Untuk staf IT. Lingkungan: akun cPanel yang sama dengan website WordPress, PHP 8.5, MySQL/MariaDB, SSH/Terminal, dan cron. Tidak ada Node, Redis, atau Supervisor di server.

## 1. Persiapan sekali saja

### 1.1 Subdomain dan folder

```text
/home/<akun>/
  public_html/           WordPress (tidak diubah)
  hub-barito/            kode Laravel
    public/              document root hub.bpdasbarito.or.id
  backup-hub/            BACKUP_PATH (arsip backup harian)
```

1. Di cPanel, buka **Domains**, lalu **Create A New Domain**:
   - domain: `hub.bpdasbarito.or.id`;
   - document root: `hub-barito/public`.

   Bila cPanel tidak mengizinkan document root di luar `public_html`, lihat catatan di `docs/RANCANGAN-TEKNIS.md` bagian Struktur folder.
2. Buka **SSL/TLS Status**, lalu pastikan AutoSSL aktif untuk `hub.bpdasbarito.or.id`.
3. Di **MultiPHP Manager**, pilih PHP 8.5 untuk subdomain hub saja.
4. Di **Select PHP Version > Extensions**, aktifkan:

   ```text
   bcmath ctype curl fileinfo gd intl mbstring openssl pdo_mysql tokenizer xml zip
   ```

5. Di **MultiPHP INI Editor**, atur: `memory_limit 256M`, `max_execution_time 60`, `upload_max_filesize 10M`, `post_max_size 12M`, `expose_php Off`.

### 1.2 Database

1. Buka **MySQL Databases** dan buat database `<akun>_hub` serta user `<akun>_hub`. Sandi minimal 24 karakter acak.
2. Beri user itu hak **hanya** ke database hub. User WordPress tidak boleh punya akses ke database hub, begitu pula sebaliknya.

### 1.3 `.env`

```bash
cd ~/hub-barito
cp .env.production.example .env
chmod 600 .env
php artisan key:generate --force
```

Isi nilai yang kosong:

- `DB_*`;
- `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` (redirect URI `https://hub.bpdasbarito.or.id/auth/google/callback` di Google Cloud Console);
- `MAIL_*`;
- `BACKUP_PATH=/home/<akun>/backup-hub`;
- `BACKUP_ARCHIVE_PASSWORD` (lihat `backup-dan-pemulihan.md` bagian 2);
- `BACKUP_NOTIFICATION_EMAIL`.

Cari folder `mysqldump` dengan `which mysqldump`. Bila tidak ada di PATH cron, isi `DB_DUMP_BINARY_PATH`.

Nilai yang **wajib** di production:

```dotenv
APP_ENV=production
APP_DEBUG=false
FORCE_HTTPS=true
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
LOG_LEVEL=warning
```

`TRUSTED_PROXIES` dibiarkan kosong, kecuali Rumahweb memasang proxy atau CDN di depan server. Cara mengeceknya: login, lalu lihat apakah IP di **Log audit** sama dengan IP publik kantor (cek di whatismyip). Bila semua permintaan tercatat dengan IP yang sama milik server/proxy, tanyakan IP proxy ke Rumahweb dan isi di `TRUSTED_PROXIES`.

### 1.4 Cron

Buka **Cron Jobs** dan tambahkan satu cron yang berjalan setiap menit:

```text
* * * * * cd /home/<akun>/hub-barito && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

Sesuaikan path PHP dengan `which php` di Terminal. Gunakan biner PHP 8.5, bukan versi bawaan akun.

Cron ini menjalankan seluruh tugas terjadwal (WITA):

| Tugas | Jadwal |
| --- | --- |
| Detak cron untuk `hub:health` | tiap menit |
| `queue:work --stop-when-empty --max-time=50` | tiap menit |
| `hub:refresh-office-ip` (DDNS kantor) | tiap 5 menit |
| `hub:rollup-daily` | 00.30 |
| `backup:clean` | 00.50 |
| `backup:run` | 01.00 |
| `hub:prune-logs` | 02.00 |
| `backup:monitor` | 08.00 |

### 1.5 Data awal

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan hub:emergency-admin <email-staf-it>
```

- `db:seed` membuat unit kerja dan peran. Aman dijalankan ulang.
- `hub:emergency-admin` membuat akun darurat. Sandi tampil sekali: simpan di brankas.

Masuk ke `https://hub.bpdasbarito.or.id/masuk/darurat`, aktifkan TOTP, lalu isi menu **Pengaturan**:

- **Identitas**: logo, kontak staf IT, tanggal kebijakan privasi;
- **Jaringan kantor**: DDNS;
- **Data**: masa simpan.

## 2. Setiap rilis

CI (GitHub Actions) harus hijau dulu: Pint, Larastan, Pest, `composer audit`, `npm audit`, build aset, dan ZAP baseline.

### 2.1 Siapkan paket di komputer staf IT atau CI

```bash
git checkout vX.Y.Z
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build          # menghasilkan public/build
```

Aset `public/build` dari artefak CI `public-build` juga boleh dipakai.

### 2.2 Unggah dan pasang

```bash
# dari komputer staf IT (SSH dengan kunci, bukan sandi)
rsync -az --delete \
  --exclude .env --exclude storage --exclude .git --exclude node_modules --exclude public/fonts \
  ./ <akun>@<server>:hub-barito/

# di server
cd ~/hub-barito
php artisan down --retry=60
php artisan backup:run --only-db          # backup sebelum migrasi
php artisan migrate --force
php artisan filament:assets               # font dan aset panel ke public/ (wajib, tidak ada di Git)
php artisan optimize                      # cache config, route, event, view
php artisan filament:optimize             # cache komponen dan ikon Filament
php artisan up
php artisan hub:health
```

### 2.3 Periksa setelah rilis

```bash
curl -sI http://hub.bpdasbarito.or.id/ | head -3          # 301 ke https://
curl -sI https://hub.bpdasbarito.or.id/ | grep -iE 'strict-transport|content-security|x-frame|x-content-type|referrer-policy'
curl -s  https://hub.bpdasbarito.or.id/build/ -o /dev/null -w '%{http_code}\n'   # 403 atau 404, bukan daftar berkas
curl -s  https://hub.bpdasbarito.or.id/.env -o /dev/null -w '%{http_code}\n'     # 404
```

- Buka `/`, `/tentang#privasi`, `/masuk`, lalu login dan buka `/admin`. Pastikan tidak ada galat CSP di konsol peramban (F12 > Console).
- Klik **Buka** pada satu layanan, lalu cek kejadian `access.allowed` di **Log audit**.

### 2.4 Rollback

1. `php artisan down`.
2. Deploy ulang tag rilis sebelumnya (langkah 2.1 dan 2.2 tanpa `migrate`).
3. Bila migrasi baru sudah mengubah data, pulihkan database dari arsip `--only-db` yang dibuat sebelum migrasi (`backup-dan-pemulihan.md` bagian 6).
4. `php artisan optimize`, `php artisan up`, `php artisan hub:health`.

## 3. Pengalihan HTTPS di server (opsional)

Aplikasi sudah mengalihkan HTTP ke HTTPS (`FORCE_HTTPS=true`). Bila ingin pengalihan terjadi sebelum PHP berjalan, tambahkan di **awal** `public/.htaccess`, sebelum `RewriteEngine On` bawaan:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{HTTPS} !=on
    RewriteCond %{HTTP:X-Forwarded-Proto} !=https
    RewriteCond %{REQUEST_URI} !^/up$
    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</IfModule>
```

Bila daftar folder (`/build/`) masih tampil, tambahkan `Options -Indexes` di luar blok `IfModule`. Bila server membalas 500, hapus kembali baris itu dan minta Rumahweb mematikan *directory listing*.

## 4. Pemantauan

- **Uptime monitor** (UptimeRobot atau Uptime Kuma) ke `https://hub.bpdasbarito.or.id/up` setiap 1 menit.
- **`php artisan hub:health`** dijalankan staf IT setiap pagi atau setelah ada email gagal backup. Kode keluar 1 berarti ada pemeriksaan yang gagal.
- Log ada di `storage/logs/laravel-YYYY-MM-DD.log` (30 hari, level warning ke atas). Rahasia disembunyikan dan email disamarkan.

## 5. Daftar periksa rilis

| Langkah | Selesai |
| --- | --- |
| CI hijau (termasuk ZAP baseline tanpa High) | ☐ |
| `CHANGELOG.md` dan tag rilis | ☐ |
| Backup sebelum migrasi | ☐ |
| `migrate`, `filament:assets`, `optimize`, `filament:optimize` | ☐ |
| `hub:health` semua OK | ☐ |
| Header keamanan dan pengalihan HTTPS dicek (2.3) | ☐ |
| Uji klik dan login oleh satu pegawai | ☐ |
| Pemberitahuan ke operator layanan bila ada perubahan tampilan | ☐ |
