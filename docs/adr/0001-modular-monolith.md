# ADR 0001: Modular monolith dengan batas modul yang dijaga tes

- Status: Diterima
- Tanggal: 8 Desember 2026
- Sprint: S0 Fondasi (Tahap 1, v1.0)
- Acuan: `docs/RANCANGAN-TEKNIS.md` keputusan K2, K3, K15, K17; bagian Arsitektur kode

## Konteks

Barito Hub dikembangkan dan dirawat oleh satu pengembang utama, berjalan di shared hosting cPanel (tanpa proses yang berjalan terus, tanpa Redis atau WebSocket), dan akan bertambah modul secara bertahap: Hub (v1.0), Persuratan (v1.1), BMN (v1.2), dan nanti Insight. Modul-modul ini berbagi pengguna, peran, unit kerja, dan pencatatan kejadian, tetapi punya aturan bisnis dan pemilik layanan yang berbeda.

Pilihan yang dipertimbangkan:

1. Satu aplikasi Laravel biasa (semua di `app/Models`, `app/Http`).
2. Beberapa aplikasi terpisah (microservice) dengan SSO.
3. Satu aplikasi Laravel yang dibagi menjadi modul dengan batas yang jelas (modular monolith).

Pilihan 1 cepat di awal, tetapi ketergantungan antarbagian tumbuh tanpa kendali. Pilihan 2 tidak cocok untuk shared hosting dan satu pengembang (SSO, deploy, dan basis data ganda).

## Keputusan

Barito Hub dibangun sebagai **modular monolith**:

- Kode modul di `app/Modules/{Hub,Persuratan,Bmn}`, masing-masing punya service provider sendiri (`HubServiceProvider`, `PersuratanServiceProvider`, `BmnServiceProvider`).
- Kode bersama di `app/Shared`: kontrak (`Contracts`), model bersama (`Models`), enum, event dan listener terpusat, dukungan (`Support`), dan provider (`SharedServiceProvider`, `ModuleServiceProvider`).
- `config/modules.php` menentukan modul yang aktif (`MODULE_*_ENABLED`). `ModuleServiceProvider` hanya mendaftarkan provider modul yang aktif, jadi rute, panel, migrasi, dan listener modul nonaktif tidak dimuat.
- Panel Filament dimiliki modulnya: `/admin` didaftarkan oleh `HubServiceProvider` (`App\Modules\Hub\Filament\AdminPanelProvider`). Panel `/persuratan` dan `/bmn` menyusul di modulnya masing-masing.
- Tabel modul memakai prefiks (`surat_`, `bmn_`). Migrasi modul diletakkan di `app/Modules/*/database/migrations` dan dimuat lewat `loadMigrationsFrom`. Migrasi inti (users, units, app_events, tabel paket) tetap di `database/migrations`.

### Aturan ketergantungan

| Dari | Boleh memakai | Tidak boleh memakai |
| --- | --- | --- |
| Modul X | `App\Shared\*`, framework, paket | Kelas apa pun dari modul lain, termasuk modelnya |
| `App\Shared` | Framework, paket | `App\Modules\*` |
| Controller (semua) | Action, Form Request, DTO, Policy | Eloquent, Query Builder, facade `DB`, namespace `Models` |

Komunikasi antarmodul hanya lewat interface di `App\Shared\Contracts` (misalnya `EventRecorder`, nanti `UserDirectory`) atau lewat event.

Aturan ini dijaga otomatis oleh tes Pest `arch()` di `tests/Arch`:

- `ModulesTest`: setiap pasangan modul tidak saling memakai kelas dan model; `App\Shared` tidak memakai `App\Modules`; `App\Shared\Contracts` hanya berisi interface.
- `ControllersTest`: controller tidak memakai Eloquent, Query Builder, `DB`, atau model secara langsung.
- `GlobalsTest`: tidak ada `dd`, `dump`, `ray`, `var_dump`, `die`, atau `exit`; `env()` hanya di `config/`; preset keamanan Pest.

Catatan teknis: setiap expectation arch ditulis untuk **satu namespace target**. Pada Pest 4.7, `expect([...])` dengan beberapa namespace target tidak memeriksa semua target dengan andal (sudah dicoba dengan kelas uji yang melanggar aturan).

### Model bersama: `User` dan `Unit` di `App\Shared\Models`

Dokumen rancangan meletakkan `User` di `app/Shared/Models`. `Unit` juga diletakkan di sana, bukan di modul Hub, karena unit kerja dirujuk oleh semua modul (`services.owner_unit_id`, seksi pengusul di `surat_*`, seksi penanggung jawab di `bmn_*`). Bila `Unit` berada di Hub, modul Persuratan dan BMN akan melanggar larangan memakai model modul lain.

### Pencatatan kejadian hanya-tambah

`app_events` ditulis lewat `EventRecorder`. Implementasinya (`DatabaseEventRecorder`) dipanggil oleh listener terpusat `RecordAppEvent`, yang menerima event framework (`Login`, `Failed`) dan event domain (`UnitChanged`). Penjagaan "hanya tambah" dilakukan di tingkat aplikasi: model `AppEvent` melempar `LogicException` pada `updating` dan `deleting`, dan tabelnya tidak punya `updated_at`.

Keterbatasan yang diterima: query builder massal (`DB::table('app_events')->delete()`) secara teknis masih bisa melewati penjagaan model. Trigger MySQL tidak dipakai karena hak `TRIGGER` di shared hosting tidak selalu tersedia. Pembersihan data mentah setelah 12 bulan akan dibuat sebagai satu perintah terjadwal khusus yang terdokumentasi, bukan lewat model.

## Konsekuensi

Positif:

- Batas modul terlihat di struktur folder dan diperiksa CI di setiap push dan pull request.
- Modul baru (misalnya Insight) cukup ditambah folder, provider, dan satu entri di `config/modules.php`.
- Satu deploy, satu basis data, dan satu sesi login, sesuai batasan shared hosting.

Negatif atau yang perlu dijaga:

- Controller tidak boleh memakai route model binding dengan model secara langsung. Data dibaca lewat Action atau kelas kueri yang menerima pengenal (slug atau ID) atau DTO. Bila aturan ini terlalu ketat untuk kasus tertentu, ubah tes arch lewat ADR baru, bukan dengan pengecualian diam-diam.
- Model bersama di `App\Shared\Models` harus tetap sedikit. Model baru masuk ke modulnya kecuali benar-benar dirujuk lintas modul.
