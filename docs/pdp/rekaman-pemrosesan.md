# Rekaman aktivitas pemrosesan data pribadi: Barito Hub

- **Dasar:** UU 27/2022 tentang Pelindungan Data Pribadi (Pasal 31: pengendali wajib merekam seluruh kegiatan pemrosesan); PP 33/2026 (berlaku penuh 16 Januari 2027)
- **Pengendali data:** BPDAS Barito, Kementerian Kehutanan
- **Pengelola sistem:** Staf IT BPDAS Barito (administrator Barito Hub)
- **Pejabat/petugas pelindungan data:** dikoordinasikan dengan pejabat PDP Kementerian Kehutanan (diisi instansi: ………………)
- **Versi:** 1.0, 11 Desember 2026. Ditinjau setiap ada fitur baru yang memproses data pribadi, paling lambat setahun sekali.

## Ringkasan sistem

Barito Hub adalah portal internal: katalog layanan, login pegawai dengan Google, dan pemeriksaan akses ke aplikasi instansi.

- **Lokasi data**: semua data disimpan di hosting Rumahweb di Indonesia (database MySQL dan disk privat).
- **Google**: hanya dipakai untuk autentikasi (OAuth).
- **Pengiriman ke luar**: tidak ada data pribadi yang dikirim ke layanan analitik, AI, atau penyimpanan luar negeri.

## Aktivitas pemrosesan

### P1. Pengelolaan akun pegawai

| Butir | Isi |
| --- | --- |
| Tujuan | Menentukan siapa yang boleh login dan hak aksesnya (peran, unit kerja) |
| Dasar pemrosesan | Pelaksanaan tugas dan kewenangan instansi (UU 27/2022 Pasal 20 ayat (2) huruf e) |
| Subjek data | Pegawai BPDAS Barito yang didaftarkan staf IT |
| Data | Nama, NIP, email Google, ID akun Google, unit kerja, peran, status aktif. Administrator dan operator juga punya rahasia TOTP dan kode pemulihan (terenkripsi). Akun darurat punya sandi (hash bcrypt) |
| Sumber | Input administrator, impor CSV dari data kepegawaian, dan ID Google saat login pertama |
| Penerima | Administrator (staf IT). Operator layanan hanya melihat daftar operator layanannya |
| Tabel | `users`, `model_has_roles`, `units` |
| Masa simpan | Selama pegawai bertugas. Saat pindah atau pensiun, akun dinonaktifkan; penghapusan atas permintaan atau sesuai ketentuan kearsipan |
| Pengamanan | Hak akses berbasis peran, TOTP wajib untuk pengelola, enkripsi rahasia, log audit perubahan (`activity_log`, `app_events` `user.*`, `role.changed`) |
| Catatan | Berkas CSV impor dihapus segera setelah diproses dan tidak ikut backup |

### P2. Login dan sesi

| Butir | Isi |
| --- | --- |
| Tujuan | Autentikasi pegawai dan pengamanan dari percobaan masuk tanpa hak |
| Dasar | Pelaksanaan tugas instansi; kewajiban keamanan SPBE (Peraturan BSSN 4/2021) |
| Subjek | Pegawai, termasuk orang yang mencoba login dengan email tidak terdaftar |
| Data | Waktu, metode, hasil, alasan; email tersamar (`bu***@gmail.com`) dan HMAC-nya; IP sebagai HMAC; sesi aktif (tabel `sessions` menyimpan IP dan user agent selama sesi berlaku) |
| Sumber | Google OAuth (nama, email, ID Google) dan permintaan HTTP |
| Penerima | Administrator lewat log audit. Google menerima permintaan login sesuai kebijakan privasi Google |
| Tabel | `login_logs`, `sessions`, `app_events` (`auth.*`) |
| Masa simpan | `login_logs` sesuai Pengaturan > Data (bawaan 12 bulan); `sessions` sampai kedaluwarsa (bawaan 120 menit tanpa aktivitas) |
| Pengamanan | HTTPS, cookie `Secure`/`HttpOnly`/`SameSite=Lax`, ID sesi diganti setelah login, rate limit |

### P3. Katalog dan klik layanan

| Butir | Isi |
| --- | --- |
| Tujuan | Pemeriksaan akses ke aplikasi dan statistik pemakaian layanan |
| Dasar | Pelaksanaan tugas instansi |
| Subjek | Pegawai yang login dan tamu (tanpa identitas) |
| Data | Waktu, layanan, aplikasi, hasil pemeriksaan, sumber kunjungan, id pengguna (bila login), IP sebagai HMAC |
| Penerima | Administrator (dashboard statistik) |
| Tabel | `click_logs`, `app_events` (`access.*`, `catalog.viewed`, `service.viewed`), rekap `click_stats_daily` |
| Masa simpan | `click_logs` sesuai Pengaturan > Data (bawaan 12 bulan); rekap harian permanen (tanpa IP dan tanpa id pengguna, hanya per seksi) |
| Pengamanan | URL aplikasi tidak dicetak di HTML; statistik khusus administrator |

### P4. Catatan kejadian dan audit

| Butir | Isi |
| --- | --- |
| Tujuan | Jejak audit keamanan (BSSN 4/2021 kategori f) dan bahan audit keamanan (BSSN 8/2024) |
| Dasar | Kewajiban keamanan SPBE |
| Subjek | Pengguna yang melakukan tindakan, termasuk administrator |
| Data | Jenis kejadian, waktu, id dan peran pelaku, subjek, IP sebagai HMAC, request id, metadata tanpa rahasia. `activity_log` menyimpan nilai lama dan baru perubahan data (tanpa sandi dan 2FA) |
| Penerima | Administrator (menu Log audit) |
| Tabel | `app_events`, `activity_log`, rekap `event_stats_daily` |
| Masa simpan | `app_events` sesuai Pengaturan > Data (bawaan 12 bulan, minimal 3); rekap harian permanen (jumlah dan pelaku unik, tanpa identitas). `activity_log` belum dibersihkan otomatis; ditinjau saat S8 |
| Pengamanan | Hanya ditambah oleh aplikasi. Hapus hanya oleh `hub:prune-logs` setelah rekap (ADR 0004). Log Laravel menyamarkan email dan menyembunyikan rahasia |

### P5. Berkas unggahan

| Butir | Isi |
| --- | --- |
| Tujuan | Logo instansi (Tahap 1); template surat (Tahap 2) |
| Data | Isi berkas; metadata (nama asli, ukuran, MIME, SHA-256, id pengunggah) |
| Tabel/lokasi | `stored_files`, disk privat `storage/app/private` |
| Masa simpan | Sampai diganti atau dihapus; metadata tetap (soft delete) untuk audit |
| Pengamanan | Validasi jenis dari isi berkas, sanitasi SVG, unduhan lewat Policy, catatan `file.*` |

### P6. Backup

| Butir | Isi |
| --- | --- |
| Tujuan | Pemulihan saat insiden atau kerusakan data |
| Data | Salinan seluruh database dan disk privat (termasuk semua data P1 sampai P5) |
| Lokasi | Folder hosting di luar `public_html` (`BACKUP_PATH`); salinan mingguan di komputer atau NAS kantor; backup bawaan Rumahweb |
| Masa simpan | 30 hari di hosting; salinan mingguan di kantor sesuai `docs/operasional/backup-dan-pemulihan.md` |
| Pengamanan | Enkripsi AES-256 dengan kata sandi di brankas instansi; akses hanya staf IT |

## Hak subjek data: prosedur manual

Permintaan diterima staf IT lewat kontak di `/tentang#privasi`. Setiap permintaan dicatat di buku register (tanggal, pemohon, jenis, tindakan, tanggal selesai) dan ditanggapi sesuai jangka waktu UU 27/2022.

| Permintaan | Langkah |
| --- | --- |
| Akses atau salinan data | Verifikasi identitas pemohon (email dinas atau tatap muka). Ekspor baris `users` pemohon dan ringkasan log (jumlah klik dan login) dari panel atau database. Serahkan secara langsung, bukan lewat email publik |
| Perbaikan data | Ubah lewat menu Pengguna di `/admin`. Perubahan tercatat di log audit |
| Penghapusan | Nonaktifkan akun. Bila tidak ada kewajiban simpan, hapus akun di menu Pengguna. Log mentah terhapus otomatis setelah masa simpan; rekap tidak memuat identitas. Data di backup ikut hilang setelah 30 hari |
| Keberatan | Catat dan teruskan ke Kepala Subbagian Tata Usaha untuk diputuskan |

## Riwayat perubahan

| Tanggal | Perubahan | Oleh |
| --- | --- | --- |
| 11 Desember 2026 | Versi awal (S3) | Tim pengembang |
