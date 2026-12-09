# Penilaian dampak pelindungan data pribadi (ringkas): Barito Hub v1.0

- **Dasar:** UU 27/2022 Pasal 34 (penilaian dampak untuk pemrosesan berisiko tinggi)
- **Versi:** 1.0, 11 Desember 2026, disusun tim pengembang untuk ditinjau staf IT dan pejabat PDP kementerian

## 1. Apakah penilaian dampak wajib?

Barito Hub tidak memproses data pribadi spesifik: data kesehatan, biometrik, genetika, keuangan pribadi, data anak, atau catatan kejahatan. Sistem ini juga tidak membuat keputusan otomatis berdampak hukum, dan tidak memantau secara sistematis di luar lingkup pekerjaan.

Namun sistem ini **mencatat aktivitas pegawai** (klik dan login), menggabungkan data dari Google, dan berbagi akun hosting dengan website WordPress. Karena itu penilaian ringkas ini disusun sebagai praktik baik dan bahan audit.

## 2. Gambaran pemrosesan

Rinciannya ada di [rekaman-pemrosesan.md](rekaman-pemrosesan.md).

- **Volume**: sekitar 50 sampai 150 pegawai dan sekitar 10 layanan. Log klik dan login diperkirakan di bawah 100 ribu baris per tahun.
- **Pemrosesan otomatis**: hanya aturan akses (peran, seksi, jaringan kantor). Pegawai yang ditolak mendapat alasan yang jelas dan dapat menghubungi staf IT.

## 3. Risiko dan mitigasi

Skala: Kemungkinan (K) dan Dampak (D) masing-masing Rendah, Sedang, atau Tinggi.

| No | Risiko | K | D | Mitigasi yang sudah diterapkan | Risiko sisa |
| --- | --- | --- | --- | --- | --- |
| R1 | WordPress di akun cPanel yang sama disusupi, lalu penyerang membaca `.env` dan database hub | Sedang | Tinggi | `.env` izin 600 di luar `public_html`; user database terpisah; pembaruan WordPress mingguan; WAF; rencana pemisahan akun (daftar periksa BSSN) | Sedang, sampai akun cPanel dipisah |
| R2 | Akun Google pegawai dibobol, lalu penyerang masuk hub | Sedang | Sedang | Hanya email terdaftar; TOTP wajib untuk administrator dan operator; pegawai biasa hanya bisa membuka tautan; `login_logs` dan rate limit | Rendah |
| R3 | Log aktivitas dipakai memantau pegawai di luar tujuan | Rendah | Sedang | Statistik hanya agregat dan khusus administrator; IP di-hash; retensi 12 bulan; rekap permanen tanpa identitas; tujuan tertulis di kebijakan privasi | Rendah |
| R4 | Backup bocor dari hosting atau dari komputer staf IT | Rendah | Tinggi | Arsip AES-256 dengan sandi di brankas; folder di luar `public_html`; salinan mingguan di perangkat kantor yang terkunci | Rendah |
| R5 | Data dikirim ke layanan luar tanpa sengaja (font, avatar, analitik) | Rendah | Sedang | Font dan avatar lokal; CSP `'self'`; tes otomatis memastikan tidak ada domain luar di panel dan `/tentang` | Rendah |
| R6 | Berkas unggahan berbahaya (XSS lewat SVG, skrip berekstensi gambar) | Rendah | Sedang | Pemeriksaan MIME dari isi, sanitasi SVG, disk privat, unduhan dengan `nosniff` dan CSP `sandbox` | Rendah |
| R7 | Pegawai pindah atau pensiun tetap punya akses | Sedang | Sedang | Daftar email adalah gerbang tunggal; akun dinonaktifkan oleh staf IT; peninjauan daftar pengguna per 3 bulan (prosedur UAT dan pemeliharaan) | Sedang, bergantung disiplin administrasi |
| R8 | Log Laravel memuat data pribadi atau rahasia | Rendah | Sedang | Tap `RedactSensitiveData` menyembunyikan kunci rahasia dan menyamarkan email; log harian disimpan 30 hari | Rendah |
| R9 | Hak subjek data tidak terlayani tepat waktu | Rendah | Rendah | Prosedur manual dan kontak di `/tentang#privasi`; register permintaan | Rendah |
| R10 | Kegagalan pelindungan tidak dilaporkan dalam 3 × 24 jam | Rendah | Tinggi | `docs/operasional/prosedur-insiden.md` dengan templat pemberitahuan; staf IT ditunjuk sebagai penanggung jawab | Rendah |

## 4. Kesimpulan

Risiko sisa tertinggi adalah **R1** (akun hosting bersama WordPress) dan **R7** (disiplin penonaktifan akun). Keduanya bersifat organisasi dan hosting, bukan kode. Barito Hub layak dirilis v1.0 dengan syarat:

1. Langkah mitigasi WordPress di daftar periksa BSSN dicentang sebelum rilis.
2. Staf IT menjadwalkan peninjauan daftar pengguna aktif per 3 bulan, bersama Subbagian Tata Usaha (kepegawaian).
3. Penilaian ini ditinjau ulang sebelum Tahap 2 (Persuratan: dokumen dinas) dan sebelum fitur Tahap 5 (Google Drive dan AI), karena keduanya mengubah profil risiko.

| Peran | Nama | Tanggal | Paraf |
| --- | --- | --- | --- |
| Penyusun | | | |
| Staf IT | | | |
| Kepala Subbagian Tata Usaha | | | |
