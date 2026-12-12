# ADR 0010: Favorit, usulan layanan, dan cek status aplikasi

- Status: Diterima
- Tanggal: 12 Desember 2026
- Sprint: S8b Penguatan lintas seksi (Tahap 4, v1.3)
- Acuan: `docs/RANCANGAN-TEKNIS.md` v1.7, F12, F16, catatan risiko F12; ADR 0002 dan 0007

## Konteks

S8a menyelesaikan peran pimpinan dan laporan bulanan (ADR 0007). Sisa cakupan S8 adalah F16 (favorit dan usulan layanan) dan F12 (cek status aplikasi). Ada lima hal yang belum diatur:

1. Di mana pegawai mengirim usulan, dan siapa yang meninjau.
2. Aplikasi mana yang dicek. Rancangan mencatat bahwa aplikasi khusus jaringan kantor selalu terbaca "tidak terjangkau" dari hosting.
3. Arti "aktif" bagi aplikasi yang wajib login dan mengalihkan ke halaman masuk.
4. Cara menampilkan status di katalog tanpa membocorkan URL (ADR 0002).
5. Retensi tabel `health_checks` (30 hari), padahal `RetentionTarget` yang ada menghitung dalam bulan.

## Keputusan

### 1. Favorit di beranda

- Pegawai yang login menyematkan layanan lewat tombol bintang pada kartu (`ToggleFavorite`). Tabelnya `service_favorites`, unik per pengguna dan layanan.
- Hanya layanan yang tampil di katalog (`CatalogRepository::find`) yang bisa disematkan. Batasnya 12 layanan per pegawai.
- Bagian **Favorit saya** tampil di atas daftar saat pencarian kosong, urut waktu disematkan. Layanan yang kemudian nonaktif atau dihapus tidak tampil, tetapi barisnya tetap ada sampai dilepas atau layanannya dihapus permanen.
- Tamu tidak melihat tombol dan bagian ini. Memanggil aksi favorit sebagai tamu diarahkan ke halaman masuk.
- Tombol bintang diletakkan di luar `<a>` kartu, karena tombol di dalam tautan bukan HTML yang sah.

### 2. Usulan di sisi pengguna, tinjauan di `/admin`

- Halaman Livewire `/usulan-layanan` (middleware `auth`) berisi formulir dan daftar usulan milik sendiri (20 terakhir). Seksi pengusul diambil dari akun, bukan dari formulir.
- Isian: nama layanan (5–150 karakter), kebutuhan dan manfaat (20–2.000 karakter), tautan rujukan opsional (http atau https).
- Satu pegawai paling banyak punya 5 usulan yang belum ditinjau.
- Administrator meninjau di menu **Usulan layanan** (`/admin/usulan-layanan`): **Terima** atau **Tolak**. Penolakan wajib disertai catatan, yang dilihat pengusul. Usulan yang sudah ditinjau tidak bisa diubah.
- Usulan hanya mencatat keputusan. Layanan baru tetap dibuat lewat menu Layanan, agar aturan akses dan URL selalu diisi administrator.
- Pimpinan dan operator tidak meninjau usulan (`ServiceProposalPolicy`).

### 3. Cek status per aplikasi, bawaan mati

- Kolom `applications.health_check_enabled` (sudah ada sejak S1) dinyalakan administrator lewat sakelar **Cek status** di tabel aplikasi (`SetApplicationHealthCheck`).
- Aplikasi khusus jaringan kantor (aturan efektif, termasuk yang mewarisi dari layanan) tidak bisa ditandai, dan dilewati pemeriksaan bila aturannya berubah kemudian.
- Kontrak `App\Shared\Contracts\HealthChecker` dengan implementasi `HttpHealthChecker`:
  - satu GET tanpa cookie, tanpa mengikuti pengalihan, dengan batas waktu `HEALTH_CHECK_TIMEOUT` (bawaan 5 detik);
  - kode di bawah 500 berarti aktif (3xx ke halaman login dan 401/403 tetap berarti server hidup); 5xx, waktu habis, dan galat koneksi berarti tidak aktif.
- `hub:check-applications` dijadwalkan tiap 5 menit dengan `withoutOverlapping`. Pemeriksaan berurutan, sehingga waktu terburuk sama dengan jumlah aplikasi yang ditandai dikali batas waktu.

### 4. Katalog hanya menampilkan titik status

- Kartu layanan menampilkan titik hijau (semua aplikasi yang dicek aktif) atau merah (ada yang tidak aktif). Halaman layanan menampilkan titik per aplikasi.
- `ApplicationHealth` hanya membawa slug aplikasi dan `up` atau `down`, di-cache 60 detik terpisah dari cache katalog. URL, kode status, dan waktu respons tidak pernah dikirim ke HTML.
- Hasil yang lebih tua dari 15 menit (`fresh_minutes`) tidak ditampilkan, supaya titik tidak menyesatkan bila cron berhenti.

### 5. Kejadian dan retensi

- `health_checks` menyimpan setiap hasil (kode status, waktu respons, naik atau turun). Baris yang lebih tua dari 30 hari dihapus di akhir setiap `hub:check-applications`, bukan lewat `hub:prune-logs`, karena `RetentionTarget` dihitung per bulan dan tabel ini tidak perlu direkap.
- `app_events` hanya mencatat perubahan naik ke turun atau sebaliknya (`application.health_changed`), bukan setiap pemeriksaan, agar log tidak dibanjiri 288 baris per aplikasi per hari.
- Kejadian lain: `catalog.favorite.added`, `catalog.favorite.removed`, `proposal.submitted`, `proposal.reviewed`, `application.health_check_toggled`. Isi usulan dan URL tidak masuk metadata.

## Konsekuensi

- Pemeriksaan butuh koneksi HTTP keluar dari hosting. Bila diblokir penyedia, semua aplikasi yang ditandai akan terbaca tidak aktif; administrator cukup mematikan sakelarnya.
- Status "aktif" berarti server menjawab, bukan berarti login atau fitur aplikasi berjalan.
- Jumlah aplikasi yang ditandai sebaiknya dijaga kecil (puluhan), karena pemeriksaan berjalan dalam satu proses cron.
- Usulan yang diterima tidak otomatis menjadi layanan; administrator tetap membuatnya secara manual.
