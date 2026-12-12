# ADR 0008: Panel `/persuratan`, unduh template, dan ekspor register XLSX

- Status: Diterima
- Tanggal: 12 Desember 2026
- Sprint: S5 Persuratan: panel dan pustaka template (Tahap 2, v1.1)
- Acuan: `docs/RANCANGAN-TEKNIS.md` v1.7, bagian Peta halaman, F15, AC07, AC09; ADR 0003, 0004, 0005

## Konteks

S4 menyiapkan tabel dan penomoran Persuratan tanpa antarmuka. S5 membangun panel `/persuratan`. Beberapa hal belum diatur rancangan:

1. Panel `/persuratan` dibuka semua pegawai aktif (pustaka template), tetapi AC07 mewajibkan TOTP bagi administrator dan operator. Pegawai biasa tidak boleh dipaksa memasang TOTP hanya untuk mengunduh template.
2. Template disimpan sebagai `stored_files` (ADR 0004). Rute berkas umum `/berkas/{uuid}` memeriksa `StoredFilePolicy`: berkas internal boleh diunduh pegawai mana pun yang login. Dengan rute itu, versi lama atau template nonaktif bisa diambil siapa saja yang mengetahui UUID-nya.
3. Ekspor XLSX bawaan Filament (`ExportAction`) membutuhkan antrean (job batch), tabel `exports`, dan notifikasi basis data. Hosting tidak punya worker tetap; antrean hanya jalan lewat cron tiap menit.
4. Panel `/bmn` (S7) memerlukan susunan yang sama: login hub, TOTP untuk operator, dan font lokal.

## Keputusan

### 1. Panel modul bersama dan TOTP hanya untuk staf

- `App\Shared\Filament\ModulePanel::configure()` menyusun panel modul. Isinya:
  - login hub (tanpa halaman login Filament);
  - font Inter lokal dan avatar inisial (`InitialsAvatarProvider`, dipindah dari Hub ke Shared);
  - MFA `AppAuthentication` dengan kode pemulihan.
- MFA dipasang dengan `isRequired: true`, tetapi middleware penegaknya diganti `RequireTwoFactorForStaff`. Middleware ini hanya mengarahkan ke halaman pasang TOTP bila `User::requiresTwoFactor()` benar (administrator, operator layanan, Operator Persuratan, Operator BMN, pimpinan) dan TOTP belum aktif.
- Pegawai biasa membuka pustaka template tanpa TOTP, karena isi pustaka adalah template kosong berklasifikasi internal.
- `User::canAccessPanel('persuratan'|'bmn')` mengizinkan semua pengguna aktif. Menu dibatasi Policy:
  - pustaka template: `TemplatePolicy::viewAny`;
  - register: `LetterNumberPolicy`;
  - template dan data rujukan: `TemplatePolicy::manage` dan `ReferenceDataPolicy`.
- Panel tanpa halaman beranda. `/persuratan` diteruskan ke menu pertama yang boleh dibuka, yaitu pustaka template.

### 2. Template diunduh lewat rute khusus, bukan `/berkas`

- `FileCategory::hasDedicatedRoute()` bernilai benar untuk `letter_template` dan `monthly_report`. `StoredFilePolicy::download` menolak kategori itu, termasuk untuk administrator.
- Rute khusus (middleware `web`, `auth`, `throttle:files`):
  - `GET /persuratan/template/{template}/unduh`: versi aktif (`TemplatePolicy::download`);
  - `GET /persuratan/template/versi/{version}/unduh`: versi tertentu (`TemplatePolicy::downloadVersion`).
- Controller tipis meneruskan id ke Action `DownloadTemplate`, yang mengalirkan berkas lewat `StreamStoredFile` (`Cache-Control: no-store`) dan mencatat `surat.template.downloaded`.
- Pegawai hanya mendapat versi aktif dari template aktif yang belum dihapus.
- Rute ini di luar panel, jadi middleware TOTP panel tidak berlaku. Hak khusus operator (versi lama, template nonaktif) karena itu mensyaratkan TOTP aktif di Policy, sama seperti `MonthlyReportPolicy` (ADR 0007).

### 3. Ekspor register langsung, tanpa antrean

- Action `ExportLetterRegister` membangun XLSX secara sinkron dengan `App\Shared\Files\XlsxWorkbook` (OpenSpout, dipindah dari Hub ke Shared). Isinya 13 kolom, dengan saringan yang sama dengan tabel (`LetterRegisterQuery`).
- Alasannya: register satu balai berisi ratusan sampai beberapa ribu baris per tahun, sehingga XLSX selesai dalam hitungan detik. Antrean lewat cron akan menunda unduhan sampai satu menit dan menambah tabel `exports`.
- Berkas tidak disimpan. Unduhan dikirim langsung (`streamDownload`) dan dicatat sebagai `surat.register.exported` dengan jumlah baris dan saringan, tanpa isi register.
- Bila register kelak terlalu besar untuk satu permintaan, ekspor dipindah ke antrean lewat scheduler dengan berkas tersimpan, seperti laporan bulanan.

### 4. Data rujukan lewat satu Action

- `SaveReferenceData` menyimpan kategori template, klasifikasi arsip, format nomor, dan jenis naskah dari `ReferenceData` (DTO). Aturannya:
  - kode diseragamkan ke huruf kapital dan harus unik;
  - pola nomor diperiksa `LetterNumberFormatter`;
  - tingkat dan induk klasifikasi diturunkan dari kode, dan induk harus sudah ada;
  - hanya satu format bawaan.
- Kejadian `surat.reference.saved` mencatat jenis data dan nama kolom yang berubah, bukan nilainya.
- Data rujukan tidak dihapus, hanya dinonaktifkan. Pengecualiannya kategori template yang belum pernah dipakai.

## Konsekuensi

- Panel `/bmn` (S7) cukup memanggil `ModulePanel::configure()`.
- Pegawai tanpa TOTP bisa membuka `/persuratan`. Tes memastikan menu operator tetap 403 bagi mereka.
- Unduhan template tidak bisa memakai tautan `/berkas/{uuid}` yang dibagikan. Ini disengaja.
- Ekspor besar membebani satu permintaan PHP. Batas waktu eksekusi hosting perlu dipantau saat register melewati puluhan ribu baris.
