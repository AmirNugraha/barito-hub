# ADR 0012: Akun uji per peran, khusus lingkungan lokal

- Status: Diterima
- Tanggal: 13 Desember 2026
- Konteks kerja: persiapan UAT setelah S8 (Tahap 4, v1.3)
- Acuan: `docs/RANCANGAN-TEKNIS.md` v1.7, bagian Login, aturan akses, dan keamanan; ADR 0003

## Konteks

Pengguna ingin menguji sistem sebagai setiap peran: pegawai, pimpinan balai, kepala seksi, operator layanan, Operator Persuratan, Operator BMN, dan administrator. Di komputer pengembang ada dua kendala:

1. Login pegawai hanya lewat Google. Kredensial OAuth lokal belum diisi, dan menguji tujuh peran berarti butuh tujuh akun Google yang berbeda.
2. Login sandi hanya untuk satu akun administrator darurat (ADR 0003).

Membuka login sandi untuk semua akun akan menambah jalan masuk kedua di produksi, sehingga tidak dipilih.

## Keputusan

- **Halaman `/masuk/uji`** menampilkan akun uji beserta peran dan unitnya. Pengguna memilih satu akun dan menekan **Masuk**.
- **Dua syarat sekaligus** (`App\Modules\Hub\Auth\LocalLogin::available()`):
  - `APP_ENV` bernilai `local` atau `testing`. Di lingkungan lain, termasuk `production` dan `staging`, rutenya **tidak didaftarkan sama sekali**;
  - `HUB_LOCAL_LOGIN=true`. Bila tidak, controller dan Action menjawab 404.
- **Hanya akun uji** berdomain `@uji.barito-hub.test` (TLD `.test` dicadangkan dan tidak bisa menerima email) yang bisa dipakai. Akun pegawai sungguhan, termasuk administrator awal, tidak bisa dimasuki lewat jalur ini.
- **Akun uji dibuat oleh `Database\Seeders\DemoUserSeeder`**:
  - dijalankan manual, tidak dipanggil `DatabaseSeeder`, dan menolak berjalan di luar `local`/`testing`;
  - aman dijalankan ulang; rahasia TOTP yang sudah ada dipertahankan.
- **Delapan akun uji**:

  | Akun | Peran | Unit |
  | --- | --- | --- |
  | Uji Administrator | administrator | TU |
  | Uji Operator Layanan (Keuangan) | operator layanan, ditugaskan ke layanan Keuangan | TU |
  | Uji Operator Persuratan | Operator Persuratan | TU |
  | Uji Operator BMN | Operator BMN | TU |
  | Uji Pimpinan Balai | pimpinan | PIMP, melihat semua seksi |
  | Uji Kepala Seksi RHL | pimpinan | RHL, hanya seksinya |
  | Uji Pegawai PK | pegawai | PK |
  | Uji Pegawai Nonaktif | pegawai, nonaktif | PE, untuk menguji penolakan |
- **TOTP tetap diuji.** Login melewati `CompleteLogin` yang sama dengan login Google, sehingga peran yang wajib TOTP tetap diarahkan ke `/masuk/verifikasi`.
  - Setiap akun uji staf punya rahasia TOTP sendiri.
  - Halaman `/masuk/uji` menampilkan kode saat ini, hanya untuk akun uji, sehingga tidak perlu memasang aplikasi autentikator.
- **Berpindah akun** dari halaman yang sama mengakhiri sesi lama lebih dulu (logout, invalidasi sesi, token CSRF baru), agar peran tidak tercampur.
- **Pencatatan.** Setiap percobaan dicatat di `login_logs` dan `app_events` dengan metode `local_test`, baik berhasil maupun ditolak (bukan akun uji atau nonaktif). Batas laju 30 permintaan per menit.

## Konsekuensi

- Semua peran bisa diuji di Laragon tanpa akun Google, termasuk langkah TOTP dan penolakan akun nonaktif.
- Akun uji hanya ada di DB yang di-seed manual. DB produksi tidak pernah berisi akun uji, karena seeder menolak berjalan di sana.
- Tes otomatis memastikan:
  - rute dan halaman tidak tersedia bila flag mati atau lingkungannya `production`/`staging`;
  - akun sungguhan ditolak;
  - `.env.production.example` tidak pernah menyalakan `HUB_LOCAL_LOGIN`.
- Karena kode TOTP akun uji ditampilkan di halaman, fitur ini **tidak boleh** dipakai di server yang bisa diakses orang lain, termasuk staging bersama. Untuk staging, pakai akun Google sungguhan.
