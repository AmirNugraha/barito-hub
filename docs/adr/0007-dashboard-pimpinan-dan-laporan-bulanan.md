# ADR 0007: Cakupan unit pimpinan, dashboard pimpinan, dan laporan bulanan per seksi

- Status: Diterima
- Tanggal: 12 Desember 2026
- Sprint: S8a Penguatan lintas seksi (Tahap 4, v1.3)
- Acuan: `docs/RANCANGAN-TEKNIS.md` v1.7, bagian Pengguna dan peran, F23, Tahapan pengembangan dan peluncuran lintas seksi, AC18

## Konteks

Rancangan menetapkan bahwa pimpinan mendapat dashboard dan laporan hanya-baca. Cakupannya mengikuti unit kerja: pimpinan balai melihat semua seksi, sedangkan kepala seksi atau subbagian hanya seksinya (AC18). Beberapa hal belum diatur:

1. Di mana dashboard pimpinan berada, sementara stack tetap tiga panel (`/admin`, `/persuratan`, `/bmn`).
2. Bagaimana cakupan unit ditegakkan di semua modul tanpa melanggar aturan modul (ADR 0001): Hub tidak boleh memakai model Persuratan atau BMN.
3. Bentuk laporan bulanan: dibuat saat diminta atau disimpan sebagai berkas, dan siapa yang boleh mengunduh berkas mana.
4. Arti angka BMN per bulan. Posisi barang (dipinjam, rusak) adalah keadaan saat ini, sedangkan biaya perbaikan terjadi pada tanggal tertentu.

S8 dipecah. S8a berisi peran pimpinan, dashboard, laporan bulanan, dan kejadian. S8b menyusul dengan favorit dan usulan layanan serta cek status aplikasi (F12).

## Keputusan

### 1. Pimpinan masuk `/admin`, tetapi hanya melihat dua halaman

Diputuskan pengguna pada sesi S8.

- `User::canAccessPanel('admin')` juga mengizinkan pimpinan aktif (`User::ROLE_LEADER`, `isLeader()`). Panel tetap tiga.
- TOTP wajib, sama seperti pengguna panel lain (AC07).
- Pimpinan hanya melihat grup menu **Pimpinan**, yang berisi Dashboard pimpinan (`/admin/pimpinan`) dan Laporan bulanan (`/admin/laporan-bulanan`).
- Resource dan halaman lain sudah tertutup lewat Policy dan `canAccess` yang ada; tes memeriksa tiap menu.
- Dashboard admin adalah beranda panel (`/admin`), jadi tidak bisa ditutup dengan 403. Pengguna yang hanya pimpinan diarahkan dari sana ke Dashboard pimpinan.
- Administrator juga bisa membuka kedua halaman dengan cakupan semua unit.

### 2. `UnitScope` sebagai satu-satunya penentu cakupan

`App\Shared\Support\UnitScope::for(User)` menghasilkan nilai readonly:

| Pengguna | Cakupan |
| --- | --- |
| Administrator | semua unit |
| Pimpinan di unit dengan `sees_all_units` | semua unit |
| Pimpinan di unit lain (kepala seksi atau subbagian) | unitnya sendiri |
| Pimpinan tanpa unit, nonaktif, atau peran lain | kosong |

- `apply($query, $column)` adalah query scope yang dipakai semua sumber data. Cakupan kosong menghasilkan kueri tanpa baris.
- `narrow($unitId)` menyempitkan cakupan ke satu seksi untuk filter dashboard. Unit di luar cakupan diabaikan, karena filter Filament datang dari URL dan bisa diubah pengguna.
- Policy `MonthlyReportPolicy` dan halaman Laporan bulanan memakai nilai yang sama.

### 3. Angka per seksi lewat kontrak bersama `UnitReportSource`

- Setiap modul menyediakan angkanya sendiri lewat kontrak `App\Shared\Contracts\UnitReportSource` dengan tag `reports.unit_sources`:
  - Hub: `ServiceUsageSource`;
  - Persuratan: `LetterNumberSource`;
  - BMN: `ItemSource`.
- Hub (dashboard dan laporan) hanya mengenal kontraknya lewat `ReportSources`. Modul yang dimatikan otomatis tidak ikut.
- Isinya hanya angka agregat per unit. Tidak ada nama pegawai, perihal atau tujuan surat, keperluan pinjam, atau uraian kerusakan.

Definisi metrik:

| Sumber | Angka | Dasar waktu |
| --- | --- | --- |
| Layanan | Klik diizinkan dan ditolak per seksi dan layanan; tren klik per bulan | `click_stats_daily` untuk hari yang sudah lewat, ditambah `click_logs` hari ini untuk bulan berjalan. Klik tamu atau pegawai tanpa seksi hanya tampil di cakupan semua unit |
| Surat | Nomor terpakai dan batal per seksi dan jenis naskah; tren nomor terpakai | `letter_date` |
| BMN | Barang aktif, dipinjam, terlambat kembali, rusak ringan, rusak berat, sedang diperbaiki | posisi saat data diambil |
| BMN | Perbaikan selesai dan biaya perbaikan; tren biaya | `finished_at` pada periode. Biaya pemeriksaan perbaikan yang tidak berhasil ikut dihitung |

Posisi barang tidak direkam per bulan di S8a. Laporan terjadwal dibuat pada tanggal 1, jadi posisinya mendekati akhir bulan laporan. Hal ini tertulis di dashboard dan di lembar Keterangan.

### 4. Dashboard hanya-baca dengan polling 60 detik

- Satu tabel per sumber dan satu grafik tren 12 bulan per sumber.
- Filter bulan; filter seksi hanya untuk cakupan semua unit.
- Tanpa aksi, tombol, atau formulir ubah.
- Pembaruan lewat polling 60 detik (`wire:poll.60s`, `$pollingInterval`), karena hosting tanpa WebSocket.

### 5. Laporan bulanan disimpan sebagai berkas

Diputuskan pengguna pada sesi S8.

- `hub:monthly-report` dijadwalkan tiap tanggal 1 pukul 07.00 WITA untuk bulan lalu. Perintah ini idempoten; `--force` membuat ulang.
- Action `GenerateMonthlyReports` membuat satu rekap balai ditambah satu berkas per unit aktif.
- Setiap berkas berisi satu lembar per sumber dan lembar Keterangan, ditulis dengan OpenSpout v4.
- Berkas disimpan lewat `StoreGeneratedFile` (kategori `monthly_report`, klasifikasi terbatas, disk privat) dan dicatat di tabel `monthly_reports`.
- Keunikan bulan dan cakupan dijaga `scope_key` (`all` atau `unit-{id}`), karena MySQL tidak menghitung NULL sebagai nilai unik.
- Unduh lewat `/admin/laporan-bulanan/{id}/unduh`, diperiksa `MonthlyReportPolicy::download`:
  - laporan unit hanya untuk cakupan yang memuat unit itu;
  - rekap balai hanya untuk cakupan semua unit;
  - TOTP wajib aktif, karena rute ini di luar middleware panel.

  Rute berkas umum `/berkas/{id}` tetap menolak pimpinan, karena berkas terbatas di sana hanya untuk pemilik dan administrator.
- **Buat ulang** hanya untuk administrator dan pimpinan bercakupan semua unit, karena satu bulan menyentuh berkas semua unit.
  - Bulan yang bisa dipilih: bulan yang sudah lewat, paling lama 24 bulan ke belakang.
  - Berkas baru dipasang di dalam transaksi dengan baris laporan dikunci (`lockForUpdate`).
  - Berkas lama dihapus lewat `DeleteStoredFile` dengan alasan `replaced`.
  - Aksi ini hanya membuat berkas dan tidak mengubah data layanan, surat, atau BMN.
- Respons unduhan dipakai bersama lewat `StreamStoredFile`: `private, no-store`, `nosniff`, dan nama berkas aman.

### 6. Kejadian

- `report.monthly.generated`: metadata `period`, `files`, dan `trigger` (`command` untuk `hub:monthly-report`, `manual` untuk tombol Buat ulang).
- `report.monthly.downloaded`: metadata `period` dan `scope_key`.

Keduanya dicatat lewat `EventRecorder` tanpa teks bebas.

## Akibat

- AC18 punya tes otomatis:
  - `tests/Feature/Hub/LeaderDashboardTest.php`;
  - `tests/Feature/Hub/MonthlyReportTest.php`;
  - `tests/Feature/Hub/LeaderReportSourcesTest.php`;
  - `tests/Feature/Hub/UnitScopeTest.php`.
- Modul baru cukup menandai kelas `UnitReportSource` miliknya agar ikut dashboard dan laporan. Hub tidak perlu diubah.
- Retensi berkas laporan belum dibatasi. Berkas punya pemilik (`fileable`), jadi tidak tersentuh `hub:prune-files`. Ukurannya kecil (6 berkas per bulan).
- Posisi stok BMN per bulan tidak bisa direkonstruksi untuk bulan lampau. Bila dibutuhkan, perlu tabel rekap bulanan BMN di tahap berikutnya.
- OpenSpout kini dipakai langsung oleh aplikasi (sebelumnya hanya lewat Filament), jadi dicantumkan di `composer.json`.
