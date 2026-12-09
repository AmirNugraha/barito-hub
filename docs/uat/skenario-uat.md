# Skenario uji coba dan UAT Barito Hub v1.0

- **Tujuan:** memastikan Barito Hub layak dipakai seluruh pegawai sebelum rilis v1.0. Hasilnya dituangkan dalam berita acara UAT (syarat selesai S3 di rancangan).
- **Lingkungan:** staging `hub-staging.bpdasbarito.or.id` dengan data layanan asli dan akun peserta. Bila staging belum ada, gunakan produksi sebelum diumumkan.
- **Koordinator:** Staf IT

## Tahapan

| Tahap | Peserta | Lama | Keluaran |
| --- | --- | --- | --- |
| 1. Uji coba satu seksi | 3 sampai 5 pegawai dari satu seksi (disarankan Subbagian Tata Usaha, karena memakai layanan terbanyak) dan 1 operator layanan | 3 hari kerja | Daftar temuan; perbaikan sebelum tahap 2 |
| 2. UAT | 5 sampai 10 pegawai lintas unit: Pimpinan, Subbagian TU, Seksi Penguatan Kelembagaan, Seksi Perencanaan dan Evaluasi, Seksi RHL; minimal 1 operator layanan dan 1 administrator | 5 hari kerja | Formulir hasil per peserta; berita acara UAT |

**Kriteria lulus UAT:**

- tidak ada temuan **Kritis** yang terbuka;
- semua skenario wajib (tanda ★) berhasil untuk minimal 80% peserta;
- temuan **Tinggi** punya jadwal perbaikan yang disetujui koordinator.

**Tingkat temuan:**

- **Kritis**: data bocor, akses tanpa hak, atau aplikasi tidak bisa dipakai.
- **Tinggi**: fungsi utama gagal dan tidak ada jalan lain.
- **Sedang**: fungsi gagal tetapi ada jalan lain.
- **Rendah**: tampilan atau teks.

## Persiapan (staf IT)

| No | Langkah | Selesai |
| --- | --- | --- |
| 1 | Daftarkan email Google peserta di menu Pengguna dengan unit kerja yang benar (atau impor CSV) | ☐ |
| 2 | Tetapkan peran: pegawai; satu operator layanan dengan satu layanan ditugaskan; satu administrator | ☐ |
| 3 | Isi Pengaturan: DDNS atau CIDR kantor, identitas (logo, kontak IT), masa simpan | ☐ |
| 4 | Pastikan ada layanan dengan aturan berbeda: terbuka untuk tamu, wajib login, khusus jaringan kantor, khusus satu seksi | ☐ |
| 5 | Buat satu pengumuman aktif dan cetak satu QR layanan | ☐ |
| 6 | Siapkan satu email Google yang **tidak** terdaftar untuk skenario penolakan | ☐ |
| 7 | Bagikan panduan singkat dan formulir hasil ke peserta | ☐ |

## Skenario per peran

Kolom hasil diisi peserta: **B** (berhasil), **G** (gagal, tulis di catatan), **L** (dilewati).

### A. Tamu (tanpa login)

| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil | Catatan |
| --- | --- | --- | --- | --- | --- |
| A1 ★ | Membuka katalog | Buka `hub.bpdasbarito.or.id` di HP dan laptop | Katalog tampil di bawah 2 detik dari jaringan kantor; logo dan nama instansi tampil | | |
| A2 ★ | Mencari layanan | Ketik nama aplikasi atau kata kunci, misalnya "surat" | Layanan yang cocok tampil; pesan jelas bila tidak ada | | |
| A3 | Membuka layanan terbuka | Klik **Buka** pada layanan yang tidak wajib login | Aplikasi tujuan terbuka di tab baru | | |
| A4 ★ | Layanan wajib login | Klik **Buka** pada layanan wajib login | Diarahkan ke halaman Masuk; setelah login kembali ke layanan itu | | |
| A5 | QR code | Pindai QR layanan dengan HP | Halaman layanan terbuka | | |
| A6 | Kebijakan privasi | Klik **Kebijakan privasi** di kaki halaman | Halaman Tentang bagian privasi tampil lengkap dengan kontak staf IT | | |

### B. Pegawai

| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil | Catatan |
| --- | --- | --- | --- | --- | --- |
| B1 ★ | Login Google | Klik **Masuk**, lalu **Masuk dengan Google** dengan email terdaftar | Masuk; nama tampil di kepala halaman | | |
| B2 ★ | Email tidak terdaftar | Login dengan email yang tidak terdaftar | Ditolak dengan pesan "belum terdaftar, hubungi staf IT" | | |
| B3 ★ | Layanan khusus kantor dari kantor | Dari Wi-Fi kantor, buka layanan khusus jaringan kantor | Aplikasi terbuka | | |
| B4 ★ | Layanan khusus kantor dari luar | Dari data seluler, buka layanan yang sama | Ditolak dengan penjelasan "hanya dari jaringan kantor" | | |
| B5 | Layanan khusus seksi lain | Buka layanan yang dibatasi untuk seksi lain | Ditolak dengan alasan seksi | | |
| B6 | Keluar | Klik **Keluar** | Kembali sebagai tamu; tombol Masuk tampil | | |
| B7 | Sesi habis | Biarkan halaman terbuka lebih dari lama sesi (bawaan 120 menit), lalu buka layanan wajib login | Diminta login ulang | | |

### C. Operator layanan

| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil | Catatan |
| --- | --- | --- | --- | --- | --- |
| C1 ★ | Aktivasi TOTP | Login Google, lalu buka `/admin` pertama kali | Diminta memindai QR TOTP (Google Authenticator atau aplikasi sejenis) dan menyimpan kode pemulihan | | |
| C2 ★ | Login berikutnya | Keluar, lalu login lagi | Setelah Google, diminta kode 6 digit | | |
| C3 ★ | Ubah layanan sendiri | Ubah deskripsi dan tambah satu aplikasi di layanan yang ditugaskan | Tersimpan; tampil di katalog | | |
| C4 | Layanan lain | Coba buka layanan yang tidak ditugaskan di panel | Tidak tampil atau tidak bisa diubah | | |
| C5 | Pengumuman | Buat pengumuman untuk layanannya | Tampil di halaman layanan selama periode berlaku | | |

### D. Administrator

| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil | Catatan |
| --- | --- | --- | --- | --- | --- |
| D1 ★ | Tambah pegawai | Tambah satu pegawai, lalu impor CSV contoh berisi 3 baris (1 salah) | 2 berhasil, 1 dilaporkan dengan alasan; laporan gagal bisa diunduh | | |
| D2 ★ | Nonaktifkan pegawai | Nonaktifkan satu akun peserta, lalu minta peserta itu login | Login ditolak | | |
| D3 ★ | Jaringan kantor | Di Pengaturan, cek IP DDNS terbaca; coba **Tambahkan IP saya saat ini** | IP tampil dan berlaku untuk layanan khusus kantor | | |
| D4 | Logo dan identitas | Unggah logo PNG atau SVG di Pengaturan > Identitas; isi kontak staf IT | Logo tampil di katalog; kontak tampil di kebijakan privasi | | |
| D5 | Unggahan berbahaya | Ubah ekstensi berkas teks menjadi `.png`, lalu unggah sebagai logo | Ditolak "Isi berkas tidak sesuai dengan jenisnya" | | |
| D6 ★ | Statistik | Buka dashboard; saring per seksi dan periode | Angka klik peserta UAT tampil per layanan, sumber, hasil, dan seksi | | |
| D7 ★ | Log audit | Buka Log audit | Perubahan yang dilakukan peserta C dan D tercatat | | |
| D8 | Reset 2FA | Reset 2FA operator | Operator diminta setup ulang TOTP saat membuka panel | | |
| D9 | Kesehatan | Minta staf IT menjalankan `php artisan hub:health` | Semua OK | | |

### E. Nonfungsional (koordinator)

| ID | Skenario | Cara | Hasil yang diharapkan | Hasil | Catatan |
| --- | --- | --- | --- | --- | --- |
| E1 ★ | Kecepatan beranda (AC12) | Dari PC kantor, buka DevTools > Network, lalu muat ulang beranda 5 kali | Rata-rata *Load* di bawah 2 detik | | rata-rata: … detik |
| E2 ★ | HTTPS | Buka `http://hub.bpdasbarito.or.id` | Dialihkan ke `https://` | | |
| E3 | Tampilan HP | Coba A1, A2, B1 di HP Android dan iPhone | Tata letak rapi, tombol mudah ditekan | | |
| E4 | Backup | Cek `php artisan backup:list` sehari setelah UAT dimulai | Ada arsip 01.00 WITA yang sehat dan terenkripsi | | |

## Formulir hasil peserta

```text
Nama peserta : ................................   Unit kerja : ...........................
Peran        : Tamu / Pegawai / Operator / Administrator
Perangkat    : PC / Laptop / HP (merek, peramban) ..................................
Tanggal      : ............

Skenario yang dijalankan beserta hasilnya: (isi kolom Hasil dan Catatan di tabel di atas)

Temuan:
No | ID skenario | Uraian | Tingkat (Kritis/Tinggi/Sedang/Rendah) | Tangkapan layar (ada/tidak)
...

Kesan umum (1 = sangat sulit, 5 = sangat mudah): 1  2  3  4  5
Saran: ..............................................................................

Tanda tangan peserta: ..................
```

## Rekap temuan (koordinator)

| No | ID | Uraian | Tingkat | Pelapor | Status (terbuka/diperbaiki/ditunda) | Tanggal selesai |
| --- | --- | --- | --- | --- | --- | --- |
| | | | | | | |

## Berita acara UAT

```text
BERITA ACARA USER ACCEPTANCE TEST (UAT)
Aplikasi Barito Hub versi 1.0

Pada hari ini ........, tanggal ........ bulan ........ tahun ........, bertempat di
BPDAS Barito, telah dilaksanakan User Acceptance Test (UAT) aplikasi Barito Hub
(hub.bpdasbarito.or.id) dengan rincian:

1. Periode uji coba satu seksi : ........ s.d. ........ (seksi: ........)
2. Periode UAT                 : ........ s.d. ........
3. Jumlah peserta              : ........ orang dari ........ unit kerja
4. Skenario wajib berhasil     : ........ dari ........ (........%)
5. Temuan                      : Kritis ...., Tinggi ...., Sedang ...., Rendah ....
6. Temuan yang belum selesai beserta jadwal perbaikan: terlampir

Berdasarkan hasil tersebut, aplikasi Barito Hub versi 1.0 dinyatakan:
[ ] DITERIMA dan layak dirilis
[ ] DITERIMA DENGAN CATATAN (perbaikan terlampir sebelum/sesudah rilis)
[ ] BELUM DITERIMA, perlu UAT ulang setelah perbaikan

Lampiran: rekap temuan, formulir hasil peserta, hasil pemeriksaan AC11/AC12.

Mengetahui,
Kepala Subbagian Tata Usaha          Koordinator UAT (Staf IT)          Perwakilan peserta

(..........................)        (..........................)      (..........................)
NIP.                                  NIP.                               NIP.
```
