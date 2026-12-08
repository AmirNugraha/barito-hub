# Prompt S4 dan S5: Modul Persuratan, register nomor (Tahap 2, v1.1)

Baca `CLAUDE.md` dan bagian berikut dari `docs/RANCANGAN-TEKNIS.md`:
- Keputusan modul Persuratan dan BMN (termasuk catatan kepatuhan dan keputusan SRIKANDI)
- Modul Persuratan
- Matriks kepatuhan, baris Permenhut 4/2026
- Halaman dan rute (/persuratan)
- Kriteria penerimaan AC09

Susun rencana dulu. Karena pekerjaannya sekitar 3 minggu, bagi menjadi dua sesi:
- S4: data, penomoran, dan tes konkurensi;
- S5: panel, template, register, dan ekspor.

## Keputusan penting
Surat keluar dibuat dan dikirim di SRIKANDI. Hub hanya menerbitkan dan mencatat nomor, tanpa menyimpan berkas surat. Register yang sama juga menomori naskah lain yang tidak terdata di SRIKANDI. Hub satu-satunya penerbit nomor. Nomor surat masuk SRIKANDI tidak dicatat.

## Tugas
1. Buat migrasi `surat_*` di dalam modul Persuratan:
   - template_categories, templates (berversi), classifications (kode Lampiran II Permenhut 4/2026, misalnya KEU.01.03, dengan parent dan level), number_formats, counters;
   - outgoing, dengan kolom unit_id (seksi pengusul), document_type, channel (srikandi atau non_srikandi), srikandi_ref (opsional), status terpakai atau batal, dan cancel_reason.
2. Buat seeder klasifikasi yang bisa diimpor dari CSV (`docs/data/klasifikasi-arsip.csv`, diisi staf TU), plus seeder format nomor bawaan `{urut}/{klasifikasi}/{unit}/{bulan_romawi}/{tahun}` yang bisa diubah.
3. Buat Action `IssueLetterNumber` di dalam transaksi database dengan `SELECT ... FOR UPDATE` pada `surat_counters`.
   - Nomor urut dimulai dari 1 tiap tahun.
   - `full_number` diberi indeks unik.
   - `LetterNumberFormatter` mengisi pola nomor, termasuk bulan Romawi dan kode unit.
4. Buat Action `CancelLetterNumber`: wajib alasan, nomor tidak dipakai ulang, dan tetap tampil di register.
5. Tulis tes konkurensi: dua permintaan bersamaan harus mendapat dua nomor berbeda dan berurutan. Buat juga tes pergantian tahun.
6. Buat panel Filament `/persuratan`:
   - semua pegawai bisa melihat dan mengunduh template versi aktif;
   - Operator Persuratan bisa mengambil dan membatalkan nomor, serta mengelola template, kategori, klasifikasi, dan format;
   - register bisa disaring per jenis naskah, jalur, seksi, dan tahun, lalu diekspor XLSX dengan Export Action Filament.
7. Template DOCX disimpan di disk privat dan diunduh lewat controller yang memeriksa Policy.
8. Catat surat.number.issued dan surat.number.cancelled ke `app_events`, lalu perbarui kartu Persuratan di katalog agar mengarah ke `/persuratan`.

## Selesai bila
- AC09 lulus, termasuk tes konkurensi.
- Tes arsitektur memastikan modul Persuratan tidak memakai model modul lain.
- CI hijau.
- CHANGELOG v1.1.0 diperbarui.

Akhiri setiap sesi dengan ringkasan sesuai Definition of Done.
