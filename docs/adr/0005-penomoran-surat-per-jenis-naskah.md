# ADR 0005: Penomoran surat keluar per jenis naskah, penguncian counter, dan struktur data Persuratan

- Status: Diterima
- Tanggal: 11 Desember 2026
- Sprint: S4 Persuratan, data dan penomoran (Tahap 2, v1.1)
- Acuan: `docs/RANCANGAN-TEKNIS.md` v1.5, bagian Keputusan modul Persuratan dan BMN, Modul Persuratan, Matriks kepatuhan (Permenhut 4/2026), AC09

## Konteks

Hub menjadi satu-satunya penerbit nomor surat keluar dan naskah lain (keputusan 8 Desember 2026). Surat tetap dibuat dan dikirim di SRIKANDI; hub hanya menerbitkan dan mencatat nomor, tanpa berkas surat. Nomor surat masuk SRIKANDI tidak dicatat.

Rancangan v1.4 menyisakan beberapa hal terbuka:

1. `surat_counters` dikunci per `(format_id, year)`. Padahal tata naskah dinas biasanya menomori tiap jenis naskah (surat dinas, nota dinas, surat tugas, SK, dan seterusnya) dengan urutan sendiri.
2. `surat_outgoing.document_type` berupa teks bebas, sehingga register tidak bisa disaring dengan andal dan format nomor tidak bisa diatur per jenis.
3. `surat_templates` menyimpan `file_path` dan `version` dalam satu baris, sehingga riwayat versi hilang saat template diganti.
4. Pola bawaan `{urut}/{klasifikasi}/{unit}/{bulan_romawi}/{tahun}` tidak memuat jenis naskah.
5. Tahun penomoran belum ditentukan: tahun saat tombol ditekan, atau tahun tanggal surat.
6. AC09 meminta bukti bahwa dua permintaan bersamaan tidak mendapat nomor yang sama. SQLite, yang dipakai tes Feature, tidak punya `SELECT ... FOR UPDATE`.

## Keputusan

### 1. Urutan nomor terpisah per jenis naskah, direset tiap tahun

Diputuskan pengguna pada sesi S4. Tabel baru `surat_document_types` (kode, nama, format, aktif, urutan) menggantikan kolom teks `document_type`.

- `surat_counters` unik per `(document_type_id, year)`.
- `surat_outgoing` menyimpan `document_type_id` dan `format_id`. Format disimpan agar register tetap bisa dijelaskan bila format jenis naskah diganti kemudian.
- Jenis awal dari seeder: `S`, `ND`, `ST`, `SK`, `BA`, `SE`, `KET`, `UND`. Kode final dicek staf TU terhadap tata naskah dinas Kementerian Kehutanan dan bisa diubah di panel `/persuratan` (S5).

### 2. `{jenis}` wajib ada di pola nomor

Karena urutan terpisah per jenis, nomor 1 surat dinas dan nomor 1 nota dinas akan bertabrakan di indeks unik `full_number` bila pola tidak memuat jenis naskah.

- `LetterNumberFormatter` mewajibkan `{urut}`, `{jenis}`, dan `{tahun}`, dan menolak placeholder yang tidak dikenal.
- Placeholder: `{urut}`, `{urut:N}` (nol di depan, N 1 sampai 6), `{jenis}`, `{klasifikasi}`, `{unit}`, `{bulan}`, `{bulan_romawi}`, `{tahun}`.
- Pola bawaan: `{jenis}.{urut}/{klasifikasi}/{unit}/{bulan_romawi}/{tahun}`, contohnya `S.12/KEU.01.03/TU/XII/2026`. Ini menyimpang dari pola di prompt S4; pola bisa diubah operator (S5).

### 3. Tahun nomor diambil dari tanggal surat

- `letter_date` boleh di tahun berjalan atau tahun sebelumnya. Tahun sebelumnya untuk penomoran susulan di awal Januari. Tanggal setelah 31 Desember tahun berjalan ditolak.
- Nomor susulan melanjutkan urutan tahun suratnya, bukan tahun saat tombol ditekan. Nomor urut dimulai dari 1 tiap tahun karena counter baru dibuat per tahun.

### 4. Penguncian baris counter

`IssueLetterNumber`:

1. Gate `issue`: hanya Operator Persuratan aktif. Administrator tidak otomatis boleh, karena setiap nomor harus punya operator yang bertanggung jawab.
2. Memeriksa jenis naskah dan formatnya, klasifikasi, dan seksi pengusul; semuanya harus aktif.
3. Bila baris counter `(jenis, tahun)` belum ada, membuatnya dengan `INSERT IGNORE` **di luar transaksi**. Pemanggil serentak yang kalah cukup mengabaikan baris ganda.
4. `DB::transaction(..., 3)`:
   1. `SELECT ... FOR UPDATE` baris counter;
   2. `last_number + 1`, lalu nomor dibentuk lewat formatter;
   3. update counter, lalu insert `surat_outgoing`.
5. Setelah commit, kejadian `surat.number.issued` dicatat.

Alasan langkah 3 dikerjakan di luar transaksi: bila baris dibuat di dalam transaksi, dua transaksi yang sama-sama tidak menemukan baris akan memegang gap lock lalu saling menunggu (deadlock) saat pergantian tahun. Dengan cara ini transaksi hanya mengunci baris yang sudah ada, sehingga permintaan bersamaan cukup antre.

Pengaman tambahan di basis data:

- `full_number` unik;
- `(document_type_id, year, sequence)` unik.

Bila pola format rusak, transaksi dibatalkan dan nomor tidak terpakai.

### 5. Pembatalan tidak mengembalikan nomor

`CancelLetterNumber`:

- alasan wajib, 10 sampai 500 karakter;
- baris dikunci dan hanya status `terpakai` yang bisa dibatalkan;
- status menjadi `batal` beserta `cancelled_by` dan `cancelled_at`;
- counter tidak diubah, sehingga nomor tidak pernah dipakai ulang dan tetap tampil di register.

Baris register tidak bisa dihapus lewat Eloquent.

Unit yang pernah mengusulkan nomor tidak bisa dihapus, hanya dinonaktifkan. Mekanismenya:

- kontrak Shared `UnitReferences` dengan tag `units.references`;
- `UnitPolicy::delete` memeriksa kontrak itu.

Dengan begitu administrator tidak menabrak galat foreign key.

### 6. Versi template di tabel sendiri

- `surat_template_versions` menyimpan `template_id`, `version`, `file_id` (UUID `stored_files`), `notes`, dan `uploaded_by`.
- `surat_templates.current_version_id` menunjuk versi yang tampil ke pegawai.
- Berkas memakai kategori baru `FileCategory::LetterTemplate`: DOCX, 10 MB, klasifikasi internal, karena semua pegawai aktif boleh mengunduh versi aktif.
- Unggah dan unduh dibangun di S5.

### 7. Klasifikasi arsip dari CSV staf TU

- Isi Lampiran II Permenhut 4/2026 tidak dikarang di kode. `docs/data/klasifikasi-arsip.csv` dibuat hanya berisi header `kode,nama,aktif`.
- `ImportClassifications` menurunkan induk dan tingkat dari segmen kode (`KEU` → `KEU.01` → `KEU.01.03`) dan melakukan upsert per kode. Pemisah koma dan titik koma sama-sama diterima, begitu juga BOM dari Excel. Baris yang salah dilaporkan.
- Di environment local, `PersuratanLocalSeeder` menambah dua kode berlabel "UJI" untuk mencoba penomoran.

### 8. Tes konkurensi dengan MySQL dan proses paralel

`tests/Concurrency` menjalankan `tests/Concurrency/issue-worker.php` sebagai beberapa proses PHP yang menunggu barrier waktu yang sama. Tiap proses punya koneksi MySQL sendiri, persis dua operator yang menekan tombol bersamaan.

| Skenario | Yang diharapkan |
| --- | --- |
| Dua permintaan; pekerja pertama menahan transaksinya 500 ms | Nomor 1 dan 2. Pekerja kedua baru selesai setelah yang pertama commit |
| 6 pekerja × 10 nomor | 60 nomor unik 1 sampai 60, counter 60 |
| Pergantian tahun serentak (counter tahun baru belum ada) dan satu nomor susulan | 1 sampai 4 di tahun baru, nomor susulan melanjutkan tahun lalu |

Saat diuji tanpa `lockForUpdate()`, ketiga skenario gagal.

- Di SQLite tes ini dilewati otomatis.
- CI menjalankannya di langkah tersendiri dengan `--fail-on-skipped`.

### 9. TOTP panel `/persuratan` (S5)

TOTP wajib untuk Operator Persuratan dan administrator, lewat `isRequired` berupa Closure di Filament. Pegawai yang hanya melihat dan mengunduh template cukup login Google.

## Akibat

- Register bisa disaring per jenis naskah, jalur, seksi, dan tahun (S5) tanpa mengurai teks.
- Menambah jenis naskah tidak memerlukan migrasi.
- Mengganti format sebuah jenis di tengah tahun tidak mengubah urutannya, karena counter tetap per jenis. Nomor lama tetap tersimpan utuh di `full_number`.
- `app_events` hanya menyimpan nomor, kode jenis, jalur, unit, dan kode klasifikasi. Perihal dan tujuan surat hanya ada di `surat_outgoing`.
- Unit yang dirujuk register tidak bisa dihapus dari panel; administrator menonaktifkannya.
