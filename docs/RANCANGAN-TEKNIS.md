# Dokumen Rancangan Teknis Barito Hub

Dec 8, 2026 · @BPDAS BARITO

**Status: Versi 1.7 (12 Desember 2026), menambah keputusan S8a dashboard pimpinan dan laporan bulanan; versi 1.6 (12 Desember 2026) menambah keputusan S6 BMN; versi 1.5 (11 Desember 2026) menyesuaikan model data dengan hasil S0 sampai S3 dan keputusan S4 Persuratan (lihat Riwayat revisi). Versi 1.4 final untuk review (8 Desember 2026) menambah pemakaian lintas seksi dan tahapan pengembangan v1.0 sampai v1.3. Konsep sistem sudah disetujui pimpinan pada 8 Desember 2026. Rancangan sudah dicocokkan dengan seluruh regulasi SPBE yang berlaku (lihat Matriks kepatuhan SPBE); MVP hanya memakai penyimpanan di Indonesia; fitur yang rumit disimpan sebagai konsep.** Dokumen ini menjadi acuan tunggal untuk implementasi dan untuk menyusun prompt Claude Code di VS Code. Setelah disetujui, setiap perubahan dicatat sebagai revisi (v1.1, v1.2, dan seterusnya) dan keputusan penting ditulis sebagai ADR di `docs/adr`.

## Ringkasan

Barito Hub dibangun sebagai aplikasi Laravel di subdomain sendiri (misalnya `hub.bpdasbarito.or.id`), pada akun cPanel yang sama dengan website resmi WordPress tetapi dengan kode, database, dan kredensial terpisah. Pegawai masuk lewat tombol atau menu di WordPress, QR code, atau alamat langsung. Katalog sekitar 10 layanan (Persuratan, Keuangan, Kepegawaian, Barang Milik Negara, Pengadaan Barang dan Jasa, Klinik Rehabilitasi DAS dan Reklamasi Hutan, dan seterusnya) terbuka tanpa login; membuka layanan memerlukan login dengan akun Google pegawai yang sudah didaftarkan. Setiap layanan bisa diatur aksesnya (perlu login atau tidak, hanya jaringan kantor atau dari mana saja) lewat menu Pengaturan. Staf IT menjadi administrator, dan tiap layanan punya staf penanggung jawab sebagai operator. Persuratan dan Barang Milik Negara akan dibangun sendiri sebagai modul di dalam hub (template dan nomor surat keluar; data, lokasi, peminjaman, dan perbaikan perangkat elektronik); layanan lain menautkan ke sistem yang sudah ada. Rancangan mengikuti Permenkomdigi 6/2025 tentang pembangunan aplikasi SPBE dan Peraturan BSSN 4/2021 tentang keamanan SPBE. Data terstruktur disimpan di MySQL, berkas disimpan di disk privat hosting dengan backup harian terenkripsi (salinan otomatis ke NAS Synology kantor menyusul setelah rilis), dan setiap kejadian di hub dicatat. Google Drive 1 TB, pengecekan cerdas, dan analisis AI sudah dirancang sebagai konsep dan dibangun setelah MVP serta modul stabil. MVP diperkirakan selesai dalam sekitar 8 minggu.

Latar belakang: aplikasi instansi saat ini tersebar di alamat yang berbeda-beda, sehingga pegawai harus mengingat atau menyimpan banyak tautan. Website WordPress lama berfungsi sebagai wajah publik instansi dan tidak cocok dijadikan tempat katalog internal karena usia, tema, dan plugin-nya sulit dikendalikan.

## Ringkasan keputusan

Tabel ini merangkum semua keputusan yang sudah ditetapkan. Bagian lain dokumen menjelaskan alasan dan rinciannya.

| No | Topik | Keputusan |
| --- | --- | --- |
| K1 | Lokasi aplikasi | Subdomain hub.bpdasbarito.or.id di akun cPanel yang sama dengan WordPress; kode di \~/hub-barito di luar public\_html; database dan user database sendiri |
| K2 | Stack | Laravel 13, PHP 8.5, Filament v5, Blade + Livewire + Tailwind, MySQL 8 atau MariaDB |
| K3 | Arsitektur | Modular monolith: app/Modules/Hub, app/Modules/Persuratan, app/Modules/Bmn, dan app/Shared; batas modul dijaga tes arsitektur |
| K4 | Pintu masuk | Tombol atau menu di WordPress (?src=wordpress), QR code (?src=qr), atau alamat langsung |
| K5 | Login | Google OAuth dengan daftar email terdaftar (Gmail pribadi); TOTP wajib untuk administrator dan operator; satu akun administrator darurat |
| K6 | Aturan akses | Katalog terbuka tanpa login; membuka layanan wajib login secara bawaan; per layanan atau aplikasi bisa diatur wajib login, cakupan jaringan (kantor saja atau di mana saja), dan peran |
| K7 | Jaringan kantor | Tanpa IP statis: DDNS router kantor dibaca tiap 5 menit, ditambah daftar CIDR manual dan tombol IP sementara |
| K8 | Peran | Tamu, Pegawai, Pimpinan, Operator layanan, Operator Persuratan, Operator BMN, Administrator (staf IT); setiap pegawai terdaftar pada satu unit kerja (seksi atau subbagian) |
| K9 | Layanan yang dibangun | Persuratan dan BMN sebagai modul di dalam hub (tahap 2); layanan lain hanya ditautkan ke sistemnya masing-masing |
| K10 | Persuratan | Pustaka template surat dan register nomor; hub satu-satunya penerbit nomor surat keluar dan naskah lain, hanya nomor tanpa berkas; surat keluar tetap dibuat dan dikirim di SRIKANDI; nomor surat masuk SRIKANDI tidak dicatat |
| K11 | BMN | Pencatatan operasional barang (terutama perangkat elektronik): lokasi, peminjaman, perbaikan; menyimpan kode barang dan NUP; bukan penatausahaan BMN resmi |
| K12 | SSO | Tidak dibangun; Laravel Passport hanya bila kelak ada aplikasi lokal terpisah |
| K13 | Deployment | GitHub Actions (tes dan build aset) lalu rsync lewat SSH; cron schedule:run tiap menit; queue lewat scheduler |
| K14 | Regulasi | Lima belas regulasi di Matriks kepatuhan SPBE, antara lain Perpres 95/2018, 132/2022, 82/2023, 39/2019, PP 71/2019, Permenkomdigi 6/2025, PermenPANRB 5/2020 dan 59/2020, Peraturan BSSN 4/2021, 8/2024, 1/2024, UU 27/2022 dan PP 33/2026, serta Permenhut 4/2026; kementerian tidak mewajibkan permohonan pertimbangan maupun pusat data nasional |
| K15 | Frontend | Livewire 4 untuk sisi pengguna dan Filament v5 untuk panel, satu teknologi (diputuskan 8 Desember 2026); realtime lewat polling |
| K16 | Penyimpanan berkas | Data terstruktur di MySQL; berkas di disk privat hosting; setelah rilis, salinan otomatis ke NAS Synology kantor (di Indonesia); Google Drive 1 TB milik instansi untuk berkas umum pada tahap konsep; data pribadi dan dokumen terbatas tidak pernah ke Drive |
| K17 | Pencatatan dan analisis | Semua kejadian dicatat di app\_events; pengecekan cerdas berbasis aturan berjalan lokal; analisis AI lewat Laravel AI SDK dengan API Claude atau Gemini berbayar, hanya menerima data agregat tersamar |
| K18 | Cakupan MVP | MVP fokus pada katalog, login, aturan akses, Pengaturan, pencatatan kejadian, dan backup harian terenkripsi; Persuratan dan BMN menyusul; Google Drive, pengecekan cerdas, AI, cek status, favorit, dan API katalog disimpan sebagai konsep |
| K19 | Lintas seksi | Hub dipakai seluruh seksi dan subbagian di balai; unit kerja diatur di panel admin; akses bisa dibatasi per seksi; data surat dan BMN mencatat seksi; dikembangkan dalam tahap v1.0 sampai v1.3 dengan uji coba satu seksi sebelum dibuka untuk semua |

## Tujuan, ruang lingkup, dan asumsi

Tujuan utama: satu pintu masuk bagi pegawai untuk menemukan dan membuka seluruh aplikasi instansi dalam dua klik.

**Termasuk dalam lingkup MVP**

- Beranda berisi kartu layanan dengan pencarian, terbuka tanpa login
- Login pegawai dengan akun Google, hanya untuk email yang sudah didaftarkan admin
- Pengelolaan layanan secara CRUD lewat panel admin; tiap layanan berisi satu atau lebih tautan aplikasi serta informasi layanan
- Aturan akses per layanan dan per aplikasi: perlu login atau tidak, hanya jaringan kantor atau dari mana saja, peran yang boleh membuka
- Menu Pengaturan untuk rentang IP jaringan kantor dan aturan akses bawaan
- Peran administrator (staf IT) dan operator per layanan
- QR code untuk hub dan tiap layanan, statistik klik per sumber, cek status aplikasi

**Di luar lingkup MVP (tahap 2)**

- Modul Persuratan dan modul BMN (tahap 2, setelah MVP hub stabil)
- Favorit pribadi, usulan layanan, dan API katalog untuk WordPress
- Hub sebagai penyedia login tunggal (SSO) hanya bila kelak ada aplikasi lokal yang dibangun terpisah

Barito Hub hanya menautkan ke aplikasi tujuan. Hub tidak menyimpan kata sandi aplikasi lain dan tidak mengubah aplikasi tujuan.

**Asumsi**

| No | Asumsi / fakta | Dampak bila berubah |
| --- | --- | --- |
| A1 | Domain bpdasbarito.or.id dan hosting sepenuhnya dikendalikan tim pengembang (staf IT); subdomain bisa dibuat sendiri | Tidak perlu permohonan DNS ke pihak lain |
| A2 | Hub memakai akun cPanel Rumahweb (server di Indonesia) yang sama dengan WordPress; tersedia SSH, Terminal, dan PHP 8.5 | Keamanan WordPress ikut menentukan keamanan hub (lihat bagian keamanan) |
| A3 | Pengembangan memakai Laravel di Laragon (Windows), folder proyek `hub-barito` (tanda hubung, tanpa spasi, agar alamat lokal menjadi `hub-barito.test`) | Stack tetap PHP, hanya alur kerja lokal yang berubah |
| A4 | Sekitar 10 layanan; hanya Persuratan dan BMN yang dibangun (sebagai modul di dalam hub), sisanya cukup ditautkan; pengguna internal di bawah 500 orang | Bila jauh lebih besar, perlu cache dan hosting lebih kuat |
| A5 | Katalog terbuka tanpa login; membuka layanan memerlukan login (bisa diatur per layanan) | Aturan diubah lewat menu Pengaturan, tanpa ubah kode |
| A6 | Pegawai memakai email Google pribadi masing-masing (bukan Google Workspace instansi) | Login dibatasi dengan daftar email terdaftar, bukan dengan domain email |
| A7 | Administrator adalah staf IT; tiap layanan dikelola operator yang ditunjuk | Peran dan cakupan operator diatur di panel admin |
| A8 | Kantor tidak punya IP statis; router kantor diasumsikan mendukung DDNS (belum dikonfirmasi) | Bila tidak didukung atau ISP memakai CGNAT, layanan khusus kantor perlu IP statis atau VPN kantor |
| A9 | Nomor surat keluar hanya diterbitkan oleh hub; nomor surat masuk tetap dikelola di SRIKANDI | Bila penomoran keluar pindah ke sistem lain, register hub berubah menjadi pencatatan saja |

## Pengguna dan peran

Tujuh peran (Tamu adalah pengunjung yang belum login; enam lainnya disimpan sebagai role: pegawai, pimpinan, operator\_layanan, operator\_persuratan, operator\_bmn, administrator), dikelola dengan paket `spatie/laravel-permission`. Operator layanan hanya bisa mengelola layanan yang ditugaskan kepadanya. Satu pegawai boleh memegang lebih dari satu peran, misalnya operator layanan sekaligus Operator BMN.

| Peran | Siapa | Hak akses |
| --- | --- | --- |
| Tamu | Siapa saja yang belum login | Melihat katalog dan halaman layanan; tidak bisa membuka layanan yang wajib login |
| Pegawai | Login Google dengan email yang sudah didaftarkan | Membuka layanan sesuai aturan akses (login, jaringan, peran) |
| Operator layanan | Staf penanggung jawab yang ditunjuk untuk tiap layanan | Mengelola isi layanannya: deskripsi, daftar aplikasi, kontak, jam layanan, berkas, pengumuman layanan; mengunduh QR; melihat statistik layanannya. Tidak bisa mengubah aturan akses dan pengaturan sistem |
| Administrator | Staf IT | Semua hak operator untuk seluruh layanan, ditambah kelola pengguna dan peran, aturan akses, menu Pengaturan, log audit, backup |
| Operator Persuratan | Staf penanggung jawab surat keluar | Panel /persuratan: ambil dan batalkan nomor surat keluar dan naskah lain, kelola template, kategori, klasifikasi, dan format nomor |
| Operator BMN | Staf penanggung jawab BMN | Panel /bmn: kelola barang, kategori, lokasi, peminjaman, pengembalian, perbaikan, cetak label QR, laporan dan ekspor |
| Pimpinan | Kepala balai, kepala subbagian, kepala seksi | Hak pegawai ditambah dashboard dan laporan hanya-baca. Cakupan mengikuti unit kerjanya: pimpinan balai melihat semua seksi, kepala seksi atau subbagian melihat seksinya sendiri (tahap 4) |

## Kebutuhan fungsional dan non-fungsional

**Kebutuhan fungsional**

| Kode | Fitur | Keterangan | Prioritas |
| --- | --- | --- | --- |
| F01 | Beranda layanan | Grid kartu layanan (ikon, nama, deskripsi singkat, ikon gembok bila wajib login, ikon gedung bila hanya jaringan kantor), banner pengumuman | MVP |
| F02 | Pencarian | Cari nama layanan, aplikasi, deskripsi, dan tag secara instan; pintasan keyboard `/` | MVP |
| F03 | CRUD layanan | Tambah, ubah, hapus (soft delete), urutkan, aktif/nonaktif. Data awal: Persuratan, Keuangan, Kepegawaian, Barang Milik Negara, Pengadaan Barang dan Jasa, Klinik Rehabilitasi DAS dan Reklamasi Hutan | MVP |
| F04 | CRUD aplikasi per layanan | Tiap layanan memuat satu atau lebih tautan aplikasi; bila hanya satu, kartu langsung membuka aplikasi itu | MVP |
| F05 | Halaman layanan | Deskripsi, daftar aplikasi, kontak operator, jam layanan, SOP dan formulir unduhan | MVP |
| F06 | Login Google | Login dengan akun Google pribadi; hanya email yang terdaftar dan aktif yang diterima; impor daftar pegawai dari CSV | MVP |
| F07 | Aturan akses | Per layanan, dapat ditimpa per aplikasi: wajib login (ya/tidak), cakupan jaringan (jaringan kantor saja / di mana saja), peran dan seksi yang diizinkan | MVP |
| F08 | Menu Pengaturan | Rentang IP kantor, aturan akses bawaan untuk layanan baru, batas waktu sesi, retensi log, identitas instansi | MVP |
| F09 | Operator per layanan | Administrator menugaskan operator ke layanan; operator hanya melihat dan mengubah layanannya | MVP |
| F10 | Tautan keluar terlacak | `/go/{slug}` memeriksa aturan akses, mencatat hasil dan sumber kunjungan, lalu mengarahkan ke aplikasi | MVP |
| F11 | QR code | Unduh QR (PNG/SVG) untuk beranda dan tiap layanan, dengan penanda `?src=qr` | MVP |
| F12 | Status aplikasi | Cek HTTP setiap 5 menit untuk aplikasi yang bisa dijangkau dari hosting | Tahap 4 |
| F13 | Statistik dan log audit | Klik per layanan, sumber, dan hasil (berhasil/ditolak); log perubahan data dan login | MVP |
| F14 | Pengumuman | Banner umum dan banner per layanan | MVP |
| F15 | Modul Persuratan dan BMN | Modul Persuratan (template, nomor surat keluar) dan modul BMN (barang, lokasi, peminjaman, perbaikan), rincian di bagian Rancangan modul. SSO lewat Laravel Passport hanya bila kelak ada aplikasi lokal terpisah | Tahap 2 |
| F16 | Favorit dan usulan layanan | Pegawai menyematkan layanan; unit mengusulkan layanan baru | Tahap 4 |
| F17 | API katalog | Endpoint JSON read-only untuk website WordPress | Konsep |
| F18 | Penyimpanan berkas Google Drive | Koneksi Google Drive di menu Pengaturan, kebijakan penyimpanan per kategori berkas, unggah lewat antrean, unduh lewat hub dengan pemeriksaan hak akses. Di MVP berkas disimpan lokal | Konsep |
| F19 | Pencatatan kejadian terpusat | Setiap login, akses, perubahan data, pengaturan, berkas, transaksi modul, eror, dan permintaan AI dicatat di app\_events | MVP |
| F20 | Pengecekan cerdas dan Pemantauan | Aturan deteksi lokal tiap 5 menit, dashboard Pemantauan di /admin, notifikasi ke staf IT | Konsep |
| F21 | Analisis AI | Ringkasan mingguan, penjelasan temuan, tanya data, dan saran anomali lewat API Claude atau Gemini; bisa dimatikan | Konsep, opsional |
| F22 | Unit kerja dan akses per seksi | CRUD unit kerja (subbagian, seksi, kelompok fungsional); pegawai, layanan, surat, dan barang terhubung ke unit; layanan bisa dibatasi untuk seksi tertentu; statistik per seksi | MVP |
| F23 | Dashboard pimpinan dan laporan per seksi | Rekap pemakaian layanan, nomor surat, dan BMN per seksi; laporan bulanan XLSX; cakupan sesuai unit pimpinan | Tahap 4 |

**Kebutuhan non-fungsional**

- Kinerja: beranda tampil di bawah 2 detik pada jaringan kantor; respons server di bawah 500 ms
- Ketersediaan: target 99% per bulan di jam kerja
- Responsif: nyaman dipakai di ponsel, tablet, dan desktop
- Aksesibilitas: kontras warna dan navigasi keyboard mengikuti WCAG 2.1 AA
- Bahasa: antarmuka Bahasa Indonesia
- Keamanan: HTTPS wajib, admin dengan autentikasi dua faktor (detail di bagian keamanan)
- Kemudahan kelola: operator dapat menambah dan mengubah isi layanan tanpa bantuan pengembang

## Koeksistensi dengan WordPress

Rekomendasi: **opsi A, subdomain terpisah**. WordPress tetap di `bpdasbarito.or.id`, Barito Hub di `hub.bpdasbarito.or.id`, dan website WordPress cukup diberi menu atau tombol "Barito Hub" yang menautkan ke hub.

| Opsi | Contoh alamat | Kelebihan | Kekurangan | Penilaian |
| --- | --- | --- | --- | --- |
| A. Subdomain terpisah | `hub.bpdasbarito.or.id` | Terisolasi penuh dari WordPress; bisa beda server; deploy dan upgrade tanpa risiko ke website; sertifikat dan cookie terpisah | Perlu menambah record DNS (dibuat sendiri oleh staf IT di cPanel) | **Direkomendasikan** |
| B. Path di domain yang sama | `bpdasbarito.or.id/hub` | Tidak perlu DNS baru | Aturan rewrite web server bercampur dengan permalink WordPress; risiko bentrok `.htaccess`; satu server, satu titik gagal; cookie berbagi domain | Cadangan bila DNS tidak bisa ditambah |
| C. Plugin atau halaman di dalam WordPress | `bpdasbarito.or.id/aplikasi` | Paling cepat untuk daftar sederhana | Mewarisi utang teknis WordPress lama; sulit menambah SSO, statistik, cek status; keamanan bergantung pada plugin | Tidak disarankan |
| D. Domain berbeda | `baritohub.id` | Bebas total | Biaya domain; kurang resmi untuk instansi pemerintah (sebaiknya tetap `.go.id`) | Tidak disarankan |

**Integrasi ringan dengan WordPress**

- Tambahkan tombol atau menu "Barito Hub" di website WordPress yang menautkan ke `hub.bpdasbarito.or.id/?src=wordpress`
- Cetak QR code dari panel admin untuk ditempel di ruang layanan, poster, atau materi sosialisasi; QR mengarah ke beranda hub atau langsung ke halaman layanan tertentu
- Opsional tahap 2: widget di WordPress menarik daftar layanan dari API hub (F17)
- Jangan berbagi database atau akun pengguna dengan WordPress

**Bila terpaksa memakai opsi B (path)**, jalankan hub sebagai aplikasi terpisah dan arahkan path lewat `folder public_html/hub yang berisi isi folder public Laravel, tambahkan pengecualian di .htaccess WordPress agar /hub tidak ditangani permalink, lalu set APP_URL ke https://bpdasbarito.or.id/hub`. Uji permalink WordPress setelah perubahan.

## Arsitektur sistem

Barito Hub adalah aplikasi web monolit Laravel di subdomain sendiri pada hosting cPanel; WordPress dan aplikasi tujuan tidak diubah, hanya ditautkan.

&#91;embedded content: arsitektur Barito Hub · MVP dan tahap 2\]

Pegawai membuka hub langsung atau lewat menu di WordPress. Tombol "Buka" melewati redirect yang mencatat klik, lalu meneruskan ke aplikasi tujuan. Modul Persuratan dan BMN berjalan di dalam aplikasi yang sama, sehingga memakai login, peran, dan aturan akses hub tanpa SSO.

**Alur utama**

1. Pengguna membuka `hub.bpdasbarito.or.id` (dari WordPress, QR, atau langsung); web server hosting meneruskan ke Laravel.
2. Laravel menampilkan katalog layanan aktif dari database (di-cache 10 menit) tanpa perlu login.
3. Pengguna menekan "Buka"; `/go/{slug}` memeriksa aturan akses (login, peran, jaringan kantor).
4. Bila perlu login, pengguna diarahkan ke Google, dicocokkan dengan daftar email terdaftar, lalu kembali ke layanan.
5. Bila lolos, klik dicatat dan pengguna diarahkan ke aplikasi; bila tidak, halaman penjelasan ditampilkan.
6. Scheduler (lewat cron) mengecek status aplikasi tiap 5 menit, merekap statistik, dan menjalankan backup harian.

## Arsitektur kode: SOLID dan maintainability

Kode dibagi menjadi empat lapisan dengan arah ketergantungan satu jalur (presentasi ke aplikasi ke domain), dan setiap ketergantungan pada pihak luar disembunyikan di balik interface. Repository pattern penuh tidak dipakai karena Eloquent sudah cukup sebagai lapisan data; interface hanya dibuat untuk hal yang memang bisa diganti (cek status, QR, pencatat klik, penyedia login).

**Lapisan**

- **Presentasi:** controller tipis, komponen Livewire (katalog, pencarian), resource Filament di tiga panel (`/admin`, `/persuratan`, `/bmn`). Tidak berisi logika bisnis.
- **Aplikasi:** kelas Action, satu kelas untuk satu use case (`CreateService`, `ReorderServices`, `OpenApplication`, `RefreshOfficeIp`; `IssueLetterNumber`, `CancelLetterNumber`; `BorrowItem`, `ReturnItem`, `MoveItem`, `RecordRepair`), Form Request untuk validasi, objek data (DTO) untuk masukan.
- **Domain:** model Eloquent per modul (`Service`, `Application`; `Template`, `OutgoingLetter`; `Item`, `Loan`, `Repair`), enum (`NetworkScope`, `ClickSource`, `AccessResult`, `ItemStatus`, `LetterStatus`), Policy untuk hak akses, Event (`ApplicationOpened`, `LetterNumberIssued`, `ItemBorrowed`).
- **Infrastruktur:** implementasi interface, misalnya `HttpHealthChecker`, `ChillerlanQrCodeGenerator`, `DatabaseClickRecorder`, `ManualOfficeIpProvider`, `DdnsOfficeIpProvider`. Didaftarkan di service provider tiap modul.

**Struktur folder**

```
app/
  Modules/
    Hub/
      Access/           AccessRule, AccessContext, AccessDecision, CheckServiceAccess, Rules/
      Actions/          CreateService, UpdateService, ReorderServices, OpenApplication, RefreshOfficeIp
      Data/             ServiceData, ApplicationData (DTO)
      Enums/            NetworkScope, ClickSource, AccessResult, HealthStatus
      Events/           ApplicationOpened
      Listeners/        RecordApplicationClick
      Filament/         AdminPanelProvider, Resources (Service, Application, User, Announcement), Pages/Settings
      Http/             Controllers (Catalog, Service, Redirect, GoogleAuth), Requests
      Infrastructure/   HttpHealthChecker, ChillerlanQrCodeGenerator, DatabaseClickRecorder,
                        ManualOfficeIpProvider, DdnsOfficeIpProvider
      Livewire/         ServiceCatalog, SearchBox
      Models/           Service, Application, Tag, Announcement, ClickLog, LoginLog, HealthCheck
      Policies/         ServicePolicy, ApplicationPolicy
      Settings/         OfficeNetworkSettings, AccessDefaultSettings, LoginSettings, IdentitySettings
      database/         migrations, seeders (RoleSeeder, ServiceSeeder 6 layanan awal)
      routes/web.php
      HubServiceProvider.php
    Persuratan/
      Actions/          IssueLetterNumber, CancelLetterNumber, PublishTemplateVersion
      Enums/            LetterStatus
      Models/           TemplateCategory, Template, Classification, NumberFormat, Counter, OutgoingLetter
      Support/          LetterNumberFormatter (pola nomor, bulan romawi)
      Filament/         PersuratanPanelProvider, Resources
      Policies/
      database/         migrations surat_*, seeders
      PersuratanServiceProvider.php
    Bmn/
      Actions/          BorrowItem, ReturnItem, MoveItem, RecordRepair
      Enums/            ItemCondition, ItemStatus, RepairStatus
      Models/           Category, Location, Item, LocationHistory, Loan, Repair
      Filament/         BmnPanelProvider, Resources, Widgets (jatuh tempo), Exporters (laporan XLSX)
      Policies/
      database/         migrations bmn_*, seeders
      routes/web.php    /bmn/barang/{kode} untuk label QR
      BmnServiceProvider.php
    Insight/
      Rules/            InsightRule, FailedLoginBurst, DeniedSpike, AppDown, LetterCancelRate, OverdueLoan, ...
      Ai/               Agents (WeeklySummary, ExplainInsight, AskData), Tools (kueri agregat), Anonymizer
      Models/           Insight, AiRequest, EventStatDaily
      Filament/         halaman Pemantauan, widget, resource Insight
      InsightServiceProvider.php
  Shared/
    Contracts/          HealthChecker, QrCodeGenerator, ClickRecorder, OfficeIpProvider, UserDirectory, EventRecorder
    Files/              StoredFile, StoreFile, FileDiskResolver (kategori ke disk), UploadToRemoteDisk (job)
    Events/             DatabaseEventRecorder, RecordAppEvent (listener terpusat)
    Models/             User
    Auth/               peran, izin, 2FA bersama
config/modules.php      aktif/nonaktif tiap modul
docs/adr/               catatan keputusan arsitektur
lang/id/                seluruh teks antarmuka
tests/Unit/{Hub,Persuratan,Bmn}, tests/Feature/{Hub,Persuratan,Bmn}, tests/Arch
```

**Penerapan SOLID**

| Prinsip | Penerapan di Barito Hub | Contoh |
| --- | --- | --- |
| S: Single Responsibility | Setiap kelas punya satu alasan untuk berubah | `RedirectController` hanya mengarahkan dan memicu event `ApplicationOpened`; pencatatan klik dikerjakan listener `RecordApplicationClick` |
| O: Open/Closed | Perilaku baru ditambah dengan kelas baru, bukan mengubah kelas lama | Cek status lewat TCP atau API cukup menambah implementasi `HealthChecker` baru; penyedia SSO baru cukup menambah driver Socialite |
| L: Liskov Substitution | Semua implementasi interface bisa saling menggantikan | Setiap `HealthChecker` mengembalikan objek `HealthResult` yang sama; satu tes kontrak dijalankan untuk semua implementasi |
| I: Interface Segregation | Interface kecil dan spesifik | `QrCodeGenerator::generate()`, `ClickRecorder::record()`, `HealthChecker::check()`, bukan satu kelas `HubManager` besar |
| D: Dependency Inversion | Action bergantung pada interface, bukan kelas konkret | `OpenApplication` menerima `ClickRecorder` lewat constructor; di tes diganti versi palsu (fake) |

**Contoh penerapan: pemeriksaan akses**

Aturan akses disusun sebagai rangkaian aturan kecil, sehingga aturan baru (misal "hanya jam kerja") cukup ditambah sebagai kelas baru tanpa mengubah kode lama.

```php
interface AccessRule
{
    public function check(AccessContext $context): AccessDecision;
}

final class LoginRequiredRule implements AccessRule { /* wajib login */ }
final class RegisteredUserRule implements AccessRule { /* email terdaftar dan aktif */ }
final class RoleRule implements AccessRule { /* peran diizinkan */ }
final class UnitRule implements AccessRule { /* seksi pengguna diizinkan */ }
final class OfficeNetworkRule implements AccessRule
{
    public function __construct(private OfficeNetworkSettings $settings) {}
    // cocokkan IP pengguna dengan daftar CIDR di Pengaturan
}

final class CheckServiceAccess
{
    /** @param iterable<AccessRule> $rules */
    public function __construct(private iterable $rules) {}

    public function __invoke(AccessContext $context): AccessDecision
    {
        foreach ($this->rules as $rule) {
            $decision = $rule->check($context);
            if ($decision->denied()) {
                return $decision;
            }
        }
        return AccessDecision::allow();
    }
}
```

Daftar aturan dan urutannya didaftarkan di `AppServiceProvider`. Setiap aturan diuji sendiri dengan tes unit, dan `CheckServiceAccess` diuji dengan aturan palsu. Sumber IP kantor juga diletakkan di balik interface OfficeIpProvider (implementasi: daftar manual dan DDNS), sehingga bila kelak kantor punya IP statis atau VPN, cukup tambah atau ganti implementasinya.

**Standar maintainability**

| Area | Standar |
| --- | --- |
| Gaya kode | PSR-12, dirapikan otomatis dengan Laravel Pint |
| Analisis statis | Larastan (PHPStan) minimal level 6 |
| Pengujian | Pest: tes unit untuk Action dan Infrastruktur, tes fitur untuk rute, Policy, dan panel admin; cakupan minimal 70% pada `folder Actions dan Infrastructure di setiap modul; tes arsitektur (tests/Arch) menjaga batas modul` |
| CI | GitHub Actions di setiap pull request: Pint, Larastan, Pest, `composer audit`; merge ke `main` hanya bila semua lulus dan sudah di-review |
| Git | Cabang `main` selalu siap rilis, cabang fitur per issue, pesan commit mengikuti Conventional Commits, rilis diberi tag Semantic Versioning |
| Konfigurasi | Tidak ada URL atau kredensial yang ditulis langsung di kode; semua lewat `.env` dan `config/` |
| Bahasa | Nama kelas, tabel, dan kolom berbahasa Inggris; seluruh teks antarmuka berbahasa Indonesia di `lang/id` |
| Dokumentasi | README, panduan deploy, panduan admin, dan ADR untuk setiap keputusan penting (misal pemilihan subdomain, Filament, modul di dalam hub, penomoran surat) |
| Dependensi | Paket pihak ketiga dibatasi pada yang aktif dirawat; dicek bulanan dengan `composer outdated` dan `composer audit` |

## Tech stack

Stack dipilih agar sesuai dengan alur kerja yang sudah ada (Laragon, Laravel, VS Code) dan mudah dirawat satu orang.

| Lapisan | Pilihan | Alasan |
| --- | --- | --- |
| Bahasa | PHP 8.5 | Tersedia di hosting; didukung Laravel 13 (PHP 8.3 sampai 8.5) |
| Framework | Laravel 13 | Rilis Maret 2026, perbaikan keamanan sampai Maret 2028 ([rilis Laravel](https://laravel.com/docs/13.x/releases)); kode sumber terbuka sesuai Permenkomdigi 6/2025 Pasal 4 |
| Panel admin | Filament v5, tiga panel: /admin, /persuratan, /bmn | CRUD, tabel, form, unggah file, dashboard, 2FA ([Filament](https://filamentphp.com)) |
| Antarmuka katalog | Blade + Livewire 4 + Tailwind CSS (lihat Kajian frontend) | Pencarian instan dalam satu codebase |
| Basis data | MySQL 8 atau MariaDB (sesuai hosting) | Tersedia di cPanel dan Laragon |
| Login pegawai | Laravel Socialite (Google OAuth 2.0) | Pegawai memakai akun Google pribadi; tanpa kata sandi baru |
| Penyedia SSO (opsional, di luar rencana) | Laravel Passport (OAuth 2.0 / OpenID Connect) | Tidak dipasang; hanya dipakai bila kelak ada aplikasi lokal terpisah yang perlu login lewat hub |
| Pengaturan | spatie/laravel-settings | Nilai Pengaturan tersimpan di database, bertipe, dan bisa diubah dari panel |
| Hak akses | spatie/laravel-permission | Peran dan izin standar Laravel |
| Log audit | spatie/laravel-activitylog | Mencatat perubahan data dan pengaturan |
| Backup | spatie/laravel-backup | Backup database dan file ke penyimpanan terpisah |
| QR code | chillerlan/php-qrcode | Sudah menjadi dependensi Filament |
| Kualitas kode | Pest, Larastan, Laravel Pint, GitHub Actions | Tes, analisis statis, gaya kode, CI |
| Lingkungan lokal | Laragon (Windows), VS Code + ekstensi Laravel, Git | Sesuai kebiasaan pengembang |
| Ekspor laporan | Export Action bawaan Filament (XLSX/CSV, memakai OpenSpout) | Laporan BMN dan register nomor surat tanpa paket tambahan; berjalan lewat queue di scheduler |
| Tes arsitektur | Pest arch() | Menjaga batas modul dan larangan pemanggilan antarmodul |
| Penyimpanan berkas | Laravel Filesystem dengan adapter Flysystem untuk Google Drive (misal masbug/flysystem-google-drive-ext; dipastikan saat S4) | Kode memakai disk Laravel, jadi Drive bisa diganti lokal atau S3 Indonesia lewat Pengaturan |
| AI | Laravel AI SDK (laravel/ai) | Paket resmi Laravel; mendukung Anthropic (Claude) dan Gemini, agent, tool, keluaran terstruktur, antrean, dan fake untuk tes |
| Notifikasi | Laravel Notifications (email; Telegram opsional) | Peringatan pengecekan cerdas tingkat tinggi ke staf IT |

### Kajian frontend: React atau Livewire

**Keputusan (8 Desember 2026): Livewire 4** untuk sisi pengguna (beranda, pencarian, halaman layanan) dan Filament v5 untuk panel. React 19 lewat Inertia 3 layak dipakai, tetapi tidak membuat hub lebih realtime dan menambah teknologi frontend kedua yang harus dirawat.

| Aspek | Livewire 4 + Filament v5 | React 19 + Inertia 3 |
| --- | --- | --- |
| Kehalusan navigasi | wire:navigate memuat halaman tanpa reload penuh; islands memperbarui bagian halaman secara terpisah | SPA penuh; interaksi di browser paling halus |
| Realtime | Polling bawaan (wire:poll, polling widget Filament); push butuh server WebSocket | Sama: push butuh server WebSocket; tanpa itu juga polling |
| Panel admin, Persuratan, BMN | Filament v5 berjalan di atas Livewire 4, satu teknologi | Filament tetap Livewire, jadi proyek memakai dua teknologi frontend |
| Muat awal dan ponsel | HTML dirender server, cepat di ponsel | Perlu SSR (proses Node) agar setara; proses Node tidak tersedia di cPanel |
| Shared hosting | Tidak perlu Node di server; aset dibangun di CI | Sama; bundel JavaScript lebih besar |
| Perawatan oleh satu pengembang | Satu bahasa (PHP dan Blade) | PHP ditambah TypeScript dan React, dependensi npm dan tes frontend lebih banyak |
| Paling cocok untuk | CRUD, form, dashboard, tim kecil | Tim yang sudah mahir React, UI sangat interaktif |

**Tentang realtime.** Pembaruan instan tanpa refresh butuh server WebSocket yang berjalan terus, misalnya Laravel Reverb. Shared hosting cPanel tidak mengizinkan proses yang berjalan terus, sehingga pilihannya sama untuk React maupun Livewire: polling tiap 10 sampai 30 detik untuk dashboard, notifikasi, dan status (cukup untuk ratusan pengguna), atau layanan push terkelola seperti Pusher atau Ably bila kelak butuh detik-ke-detik, dengan catatan data melewati server di luar negeri.

**Bila memilih React:** pakai starter kit resmi Laravel React (Inertia 3, React 19, TypeScript, shadcn/ui) hanya untuk sisi pengguna, panel tetap Filament. Perkiraan tambahan waktu 1 sampai 2 minggu di S1, dan struktur kode menambah folder resources/js per modul.

## Model data

Layanan adalah entitas utama: satu layanan (misal Keuangan) memuat satu atau lebih aplikasi. Tabel inti di bawah, ditambah tabel bawaan Laravel dan paket (`roles`, `permissions`, `activity_log`, `jobs`, `sessions`).

| Tabel | Kolom utama | Relasi |
| --- | --- | --- |
| `services` (layanan) | id, name, slug, icon, short\_description, description, contact\_name, contact\_phone, service\_hours, guide\_url, requires\_login, network\_scope (`anywhere`/`office_only`), allowed\_roles (JSON, kosong = semua pegawai), allowed\_units (JSON, kosong = semua seksi), owner\_unit\_id (seksi pemilik layanan), is\_featured, is\_active, sort\_order, timestamps, soft delete | punya banyak `applications`; banyak-ke-banyak operator lewat `service_user` |
| `applications` | id, service\_id, name, slug, description, url, icon\_path, owner\_unit, inherit\_access, requires\_login, network\_scope, allowed\_roles, is\_active, sort\_order, health\_check\_enabled, timestamps, soft delete | milik `services` |
| `service_user` | service\_id, user\_id | penugasan operator |
| `tags`, `taggables` | id, name, slug; tag\_id, taggable\_id, taggable\_type | pivot polimorfik |
| `users` | id, name, email (unik), nip, unit\_id (seksi atau subbagian), google\_id, avatar\_url, is\_active, two\_factor\_secret (khusus admin/operator), last\_login\_at | peran via `model_has_roles` |
| `click_logs` | id, service\_id, application\_id, user\_id (nullable), source (`web`/`wordpress`/`qr`/`direct`), result (`allowed`/`need_login`/`not_registered`/`outside_office`/`role_denied`), ip\_hash, clicked\_at | milik `services` dan `applications` |
| `login_logs` | id, user\_id (nullable), email\_attempted, success, reason, ip\_hash, created\_at | untuk audit login |
| `click_stats_daily` | service\_id, application\_id, unit\_id (seksi pengguna saat direkap; null = tamu), source, result, date, total | rekap harian permanen; statistik per seksi tetap ada setelah `click_logs` dibersihkan |
| `health_checks` | id, application\_id, status\_code, response\_ms, is\_up, checked\_at | simpan 30 hari |
| `announcements` | id, service\_id (nullable = umum), title, body, level, starts\_at, ends\_at, is\_active | opsional milik `services` |
| `settings` | group, name, payload | dikelola spatie/laravel-settings: `office_networks` (daftar CIDR manual), office\_ddns\_host (nama host DDNS router kantor), office\_ip\_cache (IP hasil DDNS terakhir), `default_requires_login`, `default_network_scope`, `session_lifetime`, `click_log_retention_months`, identitas instansi |
| stored\_files | id (UUID), category, classification (umum/internal/terbatas), disk, path, original\_name, mime, extension, size, sha256, owner\_id, fileable\_type, fileable\_id, timestamps, soft delete. Kolom Google Drive (remote\_id, status, attempts) ditunda ke Tahap 5 (ADR 0004) | polimorfik ke layanan, template surat, barang; berkas tanpa pemilik yang tidak dirujuk modul dihapus `hub:prune-files` setelah 24 jam |
| app\_events | id, occurred\_at, event\_type, module, outcome (success/denied/failed), actor\_id (nullable), actor\_role, subject\_type, subject\_id, ip\_hash, request\_id, metadata (JSON tanpa rahasia); hanya tambah, tidak pernah diubah | indeks (event\_type, occurred\_at) dan (actor\_id, occurred\_at); simpan 12 bulan (Pengaturan > Data), lalu dihapus `hub:prune-logs` hanya setelah harinya direkap ke event\_stats\_daily |
| event\_stats\_daily | date, event\_type, module, outcome, total, unique\_actors | rekap harian permanen, bahan analisis |
| daily\_rollups | name (`click_logs`/`app_events`), date, rows, completed\_at; unik (name, date) | buku rekap: log mentah sebuah hari hanya dihapus bila harinya tercatat di sini |
| insights | id, source (rule/ai), rule\_key, severity (info/rendah/sedang/tinggi), title, evidence (JSON), status (baru/dilihat/selesai/diabaikan), assigned\_to, ai\_explanation, detected\_at, resolved\_at | hasil pengecekan cerdas |
| ai\_requests | id, purpose (ringkasan/jelaskan/tanya/anomali), provider, model, requested\_by, input\_tokens, output\_tokens, est\_cost, status, created\_at | audit dan kendali biaya AI |
| units (unit kerja) | id, code (dipakai di nomor surat), name, type (pimpinan/subbagian/seksi/kelompok fungsional), head\_user\_id, sees\_all\_units (untuk pimpinan balai), is\_active, sort\_order | punya banyak users, services, bmn\_items, surat\_outgoing; diisi administrator sesuai SOTK balai |

**Data awal (seeder)**: `ServiceSeeder` mengisi enam layanan: Persuratan, Keuangan, Kepegawaian, Barang Milik Negara, Pengadaan Barang dan Jasa, Klinik Rehabilitasi DAS dan Reklamasi Hutan. Kartu Persuratan dan BMN menautkan ke panel modul di hub sendiri (/persuratan dan /bmn). RoleSeeder membuat enam role, dan UnitSeeder membuat lima unit: Pimpinan Balai, Subbagian Tata Usaha, Seksi Penguatan Kelembagaan, Seksi Perencanaan dan Evaluasi, dan Seksi Rehabilitasi Hutan dan Lahan. Setelah itu semua perubahan dilakukan admin lewat panel, bukan lewat kode.

Catatan: alamat IP disimpan dalam bentuk hash agar statistik tetap berguna tanpa menyimpan data pribadi mentah. `click_logs` dibersihkan setelah 12 bulan; rekap harian disimpan permanen. Hapus layanan memakai soft delete agar statistik lama tetap utuh dan data bisa dipulihkan.

Tabel modul Persuratan (prefiks `surat_`) dan BMN (prefiks `bmn_`) dirinci di bagian Rancangan modul Persuratan dan BMN. Tabel modul boleh merujuk `users.id`; tabel inti hub tidak merujuk tabel modul.

## Halaman dan rute

Sisi pengguna terdiri atas halaman publik dan halaman login; sisi pengelola memakai tiga panel Filament (`/admin`, `/persuratan`, `/bmn`) yang berbagi sesi login hub. Halaman login bawaan Filament dimatikan dan diarahkan ke `/masuk`.

| Rute | Halaman | Isi |
| --- | --- | --- |
| `/` | Beranda | Pencarian, pengumuman, kartu layanan dengan penanda wajib login atau jaringan kantor |
| `/layanan/{slug}` | Halaman layanan | Deskripsi, daftar aplikasi dengan tombol "Buka", kontak operator, jam layanan, berkas |
| `/go/{slug}` | Pemeriksa akses dan pengalihan | Cek aturan akses, catat hasil, redirect 302 ke aplikasi atau tampilkan alasan penolakan |
| `/masuk` dan `/auth/google/callback` | Login Google | Tombol "Masuk dengan Google", kembali ke layanan yang dituju setelah login |
| `/akses-ditolak` | Penjelasan penolakan | Contoh: "Layanan ini hanya dapat dibuka dari jaringan kantor" atau "Email Anda belum terdaftar, hubungi staf IT" |
| `/tentang` | Tentang dan bantuan | Penjelasan hub, kebijakan privasi, kontak staf IT |
| `/admin` | Panel admin | Dashboard, Layanan, Aplikasi, Pengguna, Operator, Pengumuman, QR code, Pengaturan, Log audit |
| /persuratan | Panel Persuratan | Pustaka template (semua pegawai: lihat dan unduh versi aktif); ambil dan batalkan nomor, register nomor surat keluar, kelola template (Operator Persuratan) |
| /bmn | Panel BMN | Dashboard jatuh tempo, barang, kategori, lokasi, peminjaman, perbaikan, laporan (Operator BMN); pegawai melihat barang dan riwayat pinjamannya sendiri |
| /bmn/barang/{kode} | Tujuan label QR barang | Wajib login; meneruskan ke halaman detail barang di panel BMN |

Parameter `?src=wordpress` atau `?src=qr` pada URL masuk disimpan di sesi agar klik berikutnya tercatat dengan sumber yang benar.

Catatan v1.7 (ADR 0011): URL record di ketiga panel memakai ULID (`public_id`), bukan ID angka, misalnya `/bmn/items/{ulid}`. Tautan unduh (`/berkas/{uuid}`, template, laporan bulanan) bertanda tangan dan berlaku 30–60 menit; hak akses tetap diperiksa Policy. Slug layanan, `/go/{slug}`, QR, dan label QR BMN tidak berubah.

**Pedoman tampilan**

- Kartu layanan: ikon 48 px, nama, satu baris deskripsi, label kategori, titik status
- Warna dan logo mengikuti identitas BPDAS Barito / kementerian
- Mode gelap opsional, mengikuti pengaturan perangkat
- Seluruh tautan aplikasi dibuka di tab baru dengan `rel="noopener noreferrer"`

## Keputusan modul Persuratan dan BMN

Keputusan (7 Desember 2026): **Persuratan dan Barang Milik Negara dibangun sendiri dengan cakupan terbatas; layanan lain sudah ada di sistemnya masing-masing dan cukup ditautkan dari hub.** Karena cakupan keduanya kecil, rekomendasinya adalah membangun Persuratan dan BMN sebagai **modul di dalam Barito Hub** (modular monolith), dengan batas kode yang tegas agar bisa dipecah menjadi aplikasi sendiri bila kelak membesar.

**Mengapa modul di dalam hub, bukan proyek terpisah**

1. **Cakupan kecil.** BMN hanya data barang, lokasi, peminjaman, dan perbaikan; Persuratan hanya template dan register nomor surat keluar. Masing-masing cukup 4 sampai 6 tabel.
2. **Isolasi tidak bertambah.** Semua aplikasi berada di akun cPanel yang sama, jadi memisah proyek hampir tidak menambah keamanan.
3. **Satu login, satu deploy.** Pegawai, peran, dan penonaktifan akun dikelola di satu tempat; fitur hub sebagai penyedia SSO tidak perlu dibangun dulu, menghemat sekitar 2 minggu.
4. **Tetap rapi.** Tiap modul punya folder, tabel berprefiks, panel Filament, dan tes sendiri; modul lain hanya boleh memakainya lewat interface.

**Pemetaan layanan**

| Layanan | Status | Wujud di Barito Hub |
| --- | --- | --- |
| Persuratan | Dibangun sendiri | Modul di dalam hub, panel `/persuratan` |
| Barang Milik Negara | Dibangun sendiri | Modul di dalam hub, panel `/bmn` |
| Keuangan, Kepegawaian, Pengadaan Barang dan Jasa, Klinik RHL, dan layanan lain | Sudah ada di sistem masing-masing | Kartu layanan berisi tautan, panduan, dan kontak staf penanggung jawab |
| Informasi layanan (jam layanan, SOP, formulir) | Konten | Halaman layanan, lewat CRUD layanan |

**Catatan kepatuhan (Permenkomdigi 6/2025 Pasal 39)**: kedua modul berfokus pada kebutuhan internal yang tidak dilayani aplikasi nasional. BMN di sini adalah pencatatan operasional (lokasi, peminjaman, perbaikan perangkat elektronik), bukan penatausahaan dan pelaporan BMN resmi, sehingga setiap barang menyimpan kode barang dan NUP agar bisa dicocokkan dengan aplikasi nasional. Untuk Persuratan, keputusan 8 Desember 2026: nomor surat keluar diambil dari hub sebagai satu-satunya sumber penomoran. Nomor surat masuk dari SRIKANDI tidak dicatat di hub. Keputusan lanjutan: surat keluar tetap dibuat dan dikirim di SRIKANDI, sedangkan hub hanya menerbitkan dan mencatat nomornya, tanpa menyimpan berkas surat. Register yang sama juga menomori naskah lain yang tidak terdata di SRIKANDI.

## Rancangan modul Persuratan dan BMN

Kedua modul memakai login, peran, log audit, dan aturan akses yang sama dengan hub. Setiap modul punya peran operatornya sendiri.

### Modul BMN (perangkat elektronik)

Tujuan: mengetahui setiap barang ada di mana, sedang dipinjam siapa, dan pernah diperbaiki apa saja.

| Tabel | Kolom utama |
| --- | --- |
| `bmn_categories` | id, name (laptop, PC, printer, proyektor, kamera, GPS, drone, dan seterusnya) |
| `bmn_locations` | id, building, room, description |
| `bmn_items` | id, category\_id, location\_id, unit\_id (seksi penanggung jawab), asset\_code (kode barang), nup, name, brand, model, serial\_number, acquisition\_year, condition (`baik`/`rusak_ringan`/`rusak_berat`), status (`tersedia`/`dipinjam`/`diperbaiki`/`tidak_aktif`), photo\_path, notes, timestamps, soft delete |
| `bmn_location_histories` | id, item\_id, from\_location\_id, to\_location\_id, moved\_at, moved\_by |
| `bmn_loans` | id, item\_id, borrower\_id (pegawai), purpose, borrowed\_at, due\_at, returned\_at, condition\_out, condition\_in, handled\_by (operator) |
| `bmn_repairs` | id, item\_id, reported\_at, problem, action\_taken, technician\_or\_vendor, cost, finished\_at, status (`dilaporkan`/`dikerjakan`/`selesai`/`tidak_bisa_diperbaiki`) |

Fitur:

- CRUD barang, kategori, dan lokasi; pindah lokasi tercatat otomatis di riwayat
- Peminjaman dan pengembalian: status barang berubah otomatis; barang yang sedang dipinjam atau diperbaiki tidak bisa dipinjam lagi
- Riwayat perbaikan per barang, termasuk biaya dan teknisi
- Halaman detail barang: data, lokasi, peminjam saat ini, riwayat peminjaman, riwayat perbaikan, riwayat lokasi
- Label QR per barang; dipindai dengan ponsel, membuka halaman detail barang (wajib login)
- Pengingat peminjaman lewat jatuh tempo di dashboard operator
- Laporan: barang per lokasi, barang sedang dipinjam, barang rusak, biaya perbaikan per tahun; ekspor Excel

Peran: Operator BMN (kelola semua data), Pegawai (lihat barang dan riwayat pinjamannya sendiri).

Catatan v1.6 (ADR 0006):

- `bmn_items` mendapat `inventory_code` (`BMN-00042`, unik) untuk label QR `/bmn/barang/{kode}`; `asset_code` dan `nup` diisi berpasangan dan unik.
- `photo_path` diganti `photo_file_id` (UUID `stored_files`, kategori `item_photo`).
- `bmn_location_histories` juga mencatat penempatan pertama (from kosong) beserta catatan.
- `bmn_loans` mendapat `returned_handled_by`; `bmn_repairs` mendapat `reported_by`.
- Kolom generated `open_item_id` berindeks unik menjamin paling banyak satu pinjaman terbuka dan satu perbaikan terbuka per barang.
- Barang bisa dipinjam hanya bila berstatus tersedia dan tidak rusak berat.
- Tahap perbaikan mengatur status barang: dilaporkan atau dikerjakan berarti diperbaiki; selesai berarti tersedia; tidak bisa diperbaiki berarti tidak aktif dan rusak berat.

### Modul Persuratan (template dan nomor surat keluar)

Tujuan: satu tempat untuk mengambil template surat dan mencatat nomor surat keluar tanpa nomor ganda.

| Tabel | Kolom utama |
| --- | --- |
| `surat_template_categories` | id, name (unik; nota dinas, surat undangan, surat tugas, surat keterangan, dan seterusnya), sort\_order |
| `surat_templates` | id, category\_id, title, description, is\_active, current\_version\_id (versi yang tampil ke pegawai), timestamps, soft delete |
| `surat_template_versions` | id, template\_id, version, file\_id (UUID `stored_files`, DOCX), notes, uploaded\_by, created\_at; unik (template\_id, version) |
| `surat_classifications` | id, code (unik; kode klasifikasi arsip Lampiran II Permenhut 4/2026, misal KEU.01.03), name, parent\_id, level, is\_active; diimpor dari CSV yang diisi staf TU |
| `surat_number_formats` | id, name, pattern (bawaan `{jenis}.{urut}/{klasifikasi}/{unit}/{bulan_romawi}/{tahun}`; `{urut}`, `{jenis}`, `{tahun}` wajib), reset\_period (`yearly`), is\_default, is\_active |
| `surat_document_types` | id, code (unik, dipakai `{jenis}`: S, ND, ST, SK, BA, SE, KET, UND), name, format\_id, is\_active, sort\_order |
| `surat_counters` | document\_type\_id, year, last\_number; unik (document\_type\_id, year): urutan nomor terpisah per jenis naskah dan dimulai dari 1 tiap tahun |
| `surat_outgoing` | id, full\_number (unik), sequence, year (tahun tanggal surat), document\_type\_id, format\_id, classification\_id, unit\_id (seksi pengusul), operator\_id, letter\_date, subject, recipient, signatory, channel (srikandi/non\_srikandi), srikandi\_ref (opsional), status (`terpakai`/`batal`), cancel\_reason, cancelled\_by, cancelled\_at, timestamps; unik (document\_type\_id, year, sequence) |

Catatan v1.5 (ADR 0005): urutan nomor terpisah per jenis naskah dan direset tiap tahun, sehingga counter dikunci per (jenis naskah, tahun) dan `{jenis}` wajib ada di pola nomor. Tahun nomor mengikuti tanggal surat; penomoran susulan tahun sebelumnya melanjutkan urutan tahun itu. Unit yang dirujuk register tidak bisa dihapus, hanya dinonaktifkan.

Fitur:

- Pustaka template: kategori, pencarian, unduh DOCX, versi; hanya versi aktif yang tampil ke pegawai
- Ambil nomor surat keluar: operator mengisi tanggal, perihal, tujuan, klasifikasi, penandatangan; sistem membuat nomor berikutnya sesuai format
- Nomor dibuat di dalam transaksi database dengan penguncian baris (`SELECT ... FOR UPDATE` pada `surat_counters`), sehingga dua operator yang menekan bersamaan tidak mendapat nomor yang sama; dibuktikan tes konkurensi dengan MySQL dan proses paralel (`tests/Concurrency`)
- Nomor yang dibatalkan tidak dipakai ulang; ditandai `batal` beserta alasannya
- Hub tidak menyimpan berkas surat: berkas surat keluar dikelola di SRIKANDI. Setiap nomor diberi jenis naskah dan tanda jalur (lewat SRIKANDI atau tidak), dengan kolom nomor referensi SRIKANDI yang boleh diisi untuk penelusuran
- Daftar nomor surat keluar dengan filter tanggal, klasifikasi, operator; ekspor Excel

Peran: Operator surat keluar (ambil dan batalkan nomor, kelola template), Pegawai (lihat dan unduh template).

**Batas modul:** kode tiap modul berada di `app/Modules/Persuratan` dan `app/Modules/Bmn` (struktur lengkap di bagian Arsitektur kode); tabel memakai prefiks modul (`bmn_`, `surat_`); modul tidak saling memanggil model secara langsung, hanya lewat interface di `app/Shared/Contracts`; tiap modul punya tes sendiri dan bisa dimatikan lewat `config/modules.php`. Aturan ini diperiksa otomatis di CI dengan tes arsitektur Pest (`arch()`).

## Penyimpanan berkas dan Google Drive

Data terstruktur (layanan, pengguna, surat, barang, log) tetap di MySQL. Berkas (dokumen, gambar, suara, video) memakai kombinasi disk privat hosting, NAS Synology kantor, dan Google Drive 1 TB milik instansi (lihat Kombinasi penyimpanan di bawah). Di MVP dan modul Persuratan serta BMN, berkas disimpan di hosting; koneksi Google Drive di bawah ini adalah konsep yang dibangun setelahnya. Kode tidak pernah memanggil Google Drive secara langsung: semua berkas lewat disk Laravel Filesystem dan tabel stored\_files, sehingga lokasi penyimpanan bisa diganti dari menu Pengaturan tanpa mengubah kode.

**Cara koneksi.** Instansi memakai Gmail pribadi, bukan Google Workspace, sehingga service account tidak bisa dipakai: service account tidak punya kuota penyimpanan sendiri, dan Shared Drive hanya tersedia di Workspace. Hub memakai OAuth 2.0 dengan satu akun Google khusus kantor sebagai pemilik semua berkas.

1. Dengan akun Google kantor, buat project di Google Cloud Console dan aktifkan Google Drive API.
2. Buat OAuth client jenis Web application dengan redirect URI https://hub.bpdasbarito.or.id/admin/pengaturan/google-drive/callback.
3. Minta scope drive.file saja, sehingga hub hanya bisa melihat berkas yang dibuatnya sendiri, bukan seluruh isi Drive.
4. Ubah status aplikasi OAuth menjadi In production. Selama berstatus Testing, token Google kedaluwarsa setelah 7 hari dan unggahan akan gagal.
5. Di Pengaturan, bagian Penyimpanan, administrator menekan Hubungkan Google Drive, masuk dengan akun kantor, lalu memilih folder induk. Refresh token disimpan terenkripsi di database.
6. Tombol Uji koneksi mengunggah dan menghapus berkas kecil, lalu menampilkan sisa kuota.

**Alur unggah dan unduh**

- Berkas diterima ke folder sementara di hosting, divalidasi (tipe MIME, ukuran, ekstensi), lalu dicatat di stored\_files dengan status pending.
- Job antrean mengunggah ke Drive dengan resumable upload ke folder /Barito Hub/{modul}/{tahun}/{bulan}/ dengan nama UUID; nama asli disimpan di database. Setelah berhasil, status menjadi uploaded dan salinan lokal dihapus.
- Bila gagal, job dicoba ulang 5 kali dengan jeda bertambah; setelah itu status failed, berkas lokal dipertahankan, dan staf IT diberi tahu.
- Unduhan selalu lewat hub: controller memeriksa Policy, lalu meneruskan isi berkas dari Drive. Berkas tidak pernah dibagikan dengan tautan publik Drive.
- Berkas besar (rekaman suara atau video, maksimal 50 MB) diunggah bertahap dari browser agar tidak terbentur batas unggah hosting; batas upload PHP dinaikkan bila penyedia mengizinkan.

**Kebijakan per kategori berkas** (bisa diubah administrator di Pengaturan)

| Kategori | Contoh | Penyimpanan bawaan |
| --- | --- | --- |
| Berkas layanan | SOP, formulir, ikon | Google Drive |
| Template surat | DOCX template | Google Drive |
| Foto barang BMN | JPG, WebP | Google Drive |
| Rekaman suara dan video | Catatan rapat, pengaduan suara | Google Drive |
| Arsip surat keluar | Tidak disimpan di hub; berkas surat ada di SRIKANDI | Tidak berlaku |
| Data pegawai | Impor CSV, hasil ekspor | Lokal, dihapus otomatis setelah diproses |

**Catatan kepatuhan.** PP 71/2019 Pasal 20 mewajibkan penyelenggara sistem elektronik lingkup publik mengelola, memproses, dan menyimpan data di wilayah Indonesia, kecuali teknologi penyimpanannya tidak tersedia di dalam negeri. Google Drive akun pribadi tidak menjamin lokasi data di Indonesia. Karena itu kategori yang berisi data pribadi atau dokumen dinas terbatas disimpan lokal secara bawaan, dan pemakaian Drive untuk kategori lain sebaiknya dikuatkan dengan keputusan pimpinan. Bila kelak diwajibkan, cukup tambah disk object storage S3-compatible di pusat data Indonesia lalu ubah kebijakan kategori.

### Kombinasi penyimpanan: hosting, NAS Synology, dan Google Drive

Instansi punya akun Google berkapasitas 1 TB dan NAS Synology di kantor. Ketiganya dipakai bersama dengan pembagian peran berikut, agar sesuai PP 71/2019 Pasal 20 dan UU PDP.

| Tempat | Lokasi fisik | Peran | Isi |
| --- | --- | --- | --- |
| MySQL di hosting | Server Rumahweb di Indonesia | Penyimpanan utama data terstruktur | Semua tabel |
| Disk privat hosting (storage/app/private) | Server penyedia hosting | Penyimpanan utama berkas di MVP dan modul; selamanya untuk berkas terbatas | Arsip surat, data pegawai; di MVP semua berkas |
| NAS Synology kantor | Kantor BPDAS Barito | Salinan cadangan dan arsip jangka panjang di Indonesia; tidak pernah diakses langsung oleh hub | Backup database terenkripsi, salinan berkas hosting, salinan folder Barito Hub dari Google Drive |
| Google Drive 1 TB (akun milik instansi) | Pusat data Google, lokasi tidak dijamin di Indonesia | Penyimpanan utama berkas umum setelah konsep Drive dibangun | SOP, formulir, template, foto barang, rekaman suara |

**Mekanisme (dibangun setelah rilis v1.0, di Tahap 5)**

1. NAS tidak dibuka ke internet. NAS yang menarik data dari hosting dan Drive, sehingga tidak perlu port forwarding, QuickConnect, maupun IP statis.
2. Pukul 01.00 WITA, hosting membuat backup database dan berkas privat dalam arsip terenkripsi (spatie/laravel-backup dengan kata sandi arsip). Bila gagal, staf IT menerima email.
3. Pukul 02.00 WITA, tugas terjadwal di NAS (Task Scheduler DSM) menjalankan rsync lewat SSH dengan kunci khusus untuk menarik arsip backup dan folder berkas privat dari hosting. Synology mengirim email bila tugas gagal.
4. Setelah konsep Drive aktif: Synology Cloud Sync dengan arah unduh satu arah menyalin folder Barito Hub dari Google Drive ke NAS, sehingga setiap berkas di Drive punya salinan di Indonesia dan perubahan di NAS tidak menimpa Drive.
5. NAS menyimpan versi: snapshot harian disimpan 30 hari dan bulanan 12 bulan (Snapshot Replication bila volume NAS berformat Btrfs; bila ext4, versi disimpan lewat Hyper Backup), ditambah Hyper Backup ke disk eksternal sebagai salinan ketiga.
6. Uji pemulihan dari NAS ke Laragon setiap 3 bulan.

Pola ini memenuhi aturan 3-2-1: tiga salinan (hosting atau Drive, NAS, disk eksternal), dua jenis media, dan satu salinan di luar kantor.

**Backup sementara sampai NAS diotomasi.** Selama Tahap 1 sampai 4, spatie/laravel-backup membuat arsip harian terenkripsi berisi database dan berkas privat di folder hosting di luar public\_html, disimpan 30 hari. Backup bawaan akun Rumahweb menjadi lapis kedua (cakupan dan masa simpannya dicek ke penyedia). Setiap minggu staf IT mengunduh arsip terbaru ke komputer atau NAS kantor secara manual, dan hub mengirim email bila backup gagal.

**Batas sesuai regulasi.** Data pribadi dan dokumen dinas terbatas tidak pernah dikirim ke Google Drive. Untuk berkas umum, salinan di NAS memastikan data juga tersimpan di Indonesia, tetapi menjadikan Drive sebagai penyimpanan utama tetap perlu keputusan pimpinan. Akun 1 TB harus milik instansi, bukan akun pribadi pegawai. Akun ini adalah langganan Google One milik instansi (dikonfirmasi 8 Desember 2026), bukan Google Workspace, sehingga koneksi memakai OAuth seperti dijelaskan di atas. Berkas yang terhapus tetap ada di sampah Drive selama 30 hari dan di snapshot NAS.

## Pencatatan kejadian dan analisis cerdas

Semua yang terjadi di hub dicatat, lalu dianalisis dalam tiga lapis. Lapis 1 dan 2 berjalan sepenuhnya di hosting sendiri; lapis 3 memakai API AI dan bisa dimatikan. Untuk MVP hanya lapis 1 yang dibangun; lapis 2 dan 3 disimpan sebagai konsep dan dijadwalkan setelah modul Persuratan dan BMN stabil.

**Lapis 1: catat semua kejadian (MVP).** Setiap kejadian ditulis ke tabel app\_events lewat satu EventRecorder yang dipanggil listener event domain. Tabel ini hanya bisa ditambah, tidak diubah. Contoh jenis kejadian: auth.login.success, auth.login.failed, access.allowed, access.denied, service.updated, settings.changed, role.changed, file.uploaded, file.downloaded, surat.number.issued, surat.number.cancelled, bmn.loan.created, bmn.loan.returned, bmn.repair.created, system.error, system.app\_down, backup.failed, ai.request. Perubahan isi data (nilai lama dan baru) tetap dicatat spatie/laravel-activitylog. Data mentah disimpan 12 bulan (bisa diatur di Pengaturan > Data), lalu dihapus `hub:prune-logs` hanya setelah harinya direkap; rekap harian di event\_stats\_daily disimpan permanen. Itulah satu-satunya penghapusan baris app\_events, dan aplikasi tidak pernah mengubahnya.

**Lapis 2: pengecekan cerdas berbasis aturan (lokal, tanpa AI).** Scheduler menjalankan setiap aturan tiap 5 menit. Setiap aturan adalah kelas yang menerapkan interface InsightRule, sehingga aturan baru cukup ditambah tanpa mengubah kode lama. Hasilnya disimpan di tabel insights dan tampil di halaman Pemantauan di /admin yang diperbarui dengan polling tiap 30 detik. Temuan tingkat tinggi dikirim lewat email (Telegram opsional). Ambang batas bisa diubah di Pengaturan.

| Aturan | Pemicu awal | Tingkat |
| --- | --- | --- |
| Percobaan login gagal beruntun | 5 kali gagal dari IP yang sama dalam 10 menit, atau 10 kali untuk satu email dalam 1 jam | Tinggi |
| Login di luar kebiasaan | Administrator atau operator login pukul 22.00 sampai 05.00 WITA, atau dari luar jaringan kantor untuk pertama kali | Sedang |
| Lonjakan penolakan akses | Penolakan per jam melebihi rata-rata 28 hari ditambah 3 simpangan baku | Sedang |
| Aplikasi tujuan tidak terjangkau | Cek status gagal 3 kali berturut-turut | Sedang |
| Masalah sistem | Backup gagal, unggah Drive gagal, kuota Drive di bawah 10%, antrean tertahan lebih dari 30 menit, lonjakan eror | Tinggi |
| Perubahan pengaturan sensitif | IP kantor, aturan akses, atau peran administrator berubah | Info, selalu dilaporkan |
| Pembatalan nomor surat tinggi | Lebih dari 10% nomor bulan berjalan dibatalkan, atau nomor dibatalkan lebih dari 7 hari setelah diambil | Rendah |
| Peminjaman BMN lewat jatuh tempo | Tanggal kembali lewat dan barang belum kembali | Rendah |
| Barang sering rusak | 3 kali perbaikan atau lebih dalam 12 bulan | Rendah |
| Akun tidak aktif | Pengguna tidak login selama 90 hari | Info, usulan penonaktifan |

**Lapis 3: analisis AI (tahap 2, opsional).** Dibangun dengan Laravel AI SDK (laravel/ai), paket resmi Laravel yang mendukung Anthropic (Claude) dan Gemini, sehingga penyedia dan model dipilih dari Pengaturan tanpa mengubah kode.

- Ringkasan mingguan: setiap Senin 07.00 WITA, AI membaca rekap minggu lalu (pemakaian per layanan, penolakan, temuan, surat, BMN) dan menulis laporan singkat beserta saran untuk pimpinan dan staf IT.
- Penjelasan temuan: tombol Jelaskan pada setiap temuan; AI menguraikan kemungkinan penyebab dan langkah yang disarankan berdasarkan bukti.
- Tanya data: administrator bertanya dalam Bahasa Indonesia, misalnya layanan apa yang paling sering ditolak bulan ini. AI tidak menulis SQL; AI hanya memanggil fungsi kueri yang sudah disediakan (tool) dan menerima angka agregat.
- Saran anomali: AI meninjau pola mingguan yang tidak tertangkap aturan; hasilnya ditandai saran AI dan wajib ditinjau manusia.

Pengaman AI:

- Yang dikirim ke AI hanya data agregat dan kode samaran: tanpa nama, email, NIP, IP, isi surat, atau isi berkas.
- AI hanya memberi saran; AI tidak pernah mengubah data, peran, atau pengaturan.
- Setiap permintaan dicatat di ai\_requests (tujuan, penyedia, model, token, perkiraan biaya, peminta). Batas biaya bulanan diatur di Pengaturan, dan fitur berhenti otomatis bila terlampaui.
- Kunci API disimpan terenkripsi dan hanya bisa diubah administrator. Tes otomatis memakai fake dari AI SDK tanpa memanggil API.

**Langganan dan API.** Langganan Claude Pro atau Google AI Pro hanya untuk aplikasi chat dan tidak bisa dipakai aplikasi lain. Hub membutuhkan kunci API terpisah: Anthropic API dari Claude Console, atau Gemini API dari Google AI Studio, dibayar sesuai pemakaian. Untuk Gemini wajib tingkat berbayar, karena pada tingkat gratis Google memakai masukan untuk mengembangkan produknya dan melarang data pribadi.

**Membangun AI sendiri.** Menjalankan model AI di hosting cPanel tidak memungkinkan (tanpa GPU, dan proses tidak boleh berjalan terus). Bagian yang dibangun sendiri adalah lapis 1 dan 2, yang tetap bekerja walau API AI dimatikan.

## Login, aturan akses, dan keamanan

Pegawai login dengan akun Google pribadinya, tetapi hanya email yang sudah didaftarkan staf IT yang diterima. Setiap klik "Buka" diperiksa terhadap aturan akses layanan sebelum diarahkan. Kontrol keamanan mengikuti 13 kategori standar teknis keamanan aplikasi SPBE berbasis web dalam Peraturan BSSN 4/2021 Pasal 26 dan 27.

**Login Google dengan daftar email terdaftar**

1. Staf IT mendaftarkan pegawai (nama, NIP, unit, email Google) satu per satu atau lewat impor CSV.
2. Pegawai menekan "Masuk dengan Google"; hub menerima nama, email, dan ID Google (cakupan `openid email profile` saja).
3. Hub hanya menerima email yang terverifikasi Google, terdaftar, dan aktif. Email lain ditolak dengan pesan "Email Anda belum terdaftar, hubungi staf IT" dan dicatat di `login_logs`.
4. Setelah login pertama, ID Google disimpan; login berikutnya dicocokkan dengan ID itu agar tetap aman bila pegawai mengganti alamat email.
5. Administrator dan operator wajib menambah verifikasi dua langkah (TOTP) saat membuka `panel /admin, /persuratan, atau /bmn dengan hak kelola`.
6. Satu akun administrator darurat dengan kata sandi kuat dan 2FA disimpan untuk keadaan Google tidak bisa diakses.

Karena memakai Gmail pribadi, pembatasan tidak bisa dilakukan dengan domain email. Daftar email terdaftar adalah satu-satunya gerbang, jadi pegawai yang pindah atau pensiun harus segera dinonaktifkan.

**Pemeriksaan akses di `/go/{slug}`**

1. Layanan dan aplikasi aktif? Bila tidak, tampilkan "Layanan sedang tidak tersedia".
2. Wajib login dan pengguna belum login? Arahkan ke login Google, lalu kembali ke layanan yang dituju.
3. Peran dan seksi pengguna termasuk yang diizinkan? Bila tidak, tolak.
4. Cakupan jaringan "jaringan kantor saja" dan IP pengguna di luar rentang IP kantor di Pengaturan? Tolak dengan penjelasan.
5. Lolos semua: catat klik dengan hasil `allowed`, lalu redirect 302 ke URL aplikasi.

URL aplikasi yang wajib login atau hanya jaringan kantor tidak pernah dicetak di HTML katalog; URL hanya keluar dari `/go/{slug}` setelah lolos pemeriksaan.

**Batasan yang perlu dipahami**: hub hanya menjaga pintu masuknya sendiri. Bila sebuah aplikasi tujuan punya alamat publik, orang yang sudah tahu alamatnya tetap bisa membukanya langsung. Pembatasan jaringan yang sesungguhnya harus juga dipasang di aplikasi tujuan; Persuratan dan BMN berada di dalam hub, sehingga aturan aksesnya otomatis berlaku.

**Mengenali jaringan kantor tanpa IP statis**

Kantor tidak punya IP statis, sehingga IP publiknya bisa berganti sewaktu-waktu. Rekomendasinya memakai DDNS (Dynamic DNS) di router kantor:

1. Aktifkan DDNS di router kantor, misal fitur IP Cloud di MikroTik atau layanan DDNS bawaan router lain. Router akan memperbarui nama host, misal `kantor-bpdas.sn.mynetname.net`, setiap kali IP berganti.
2. Isi nama host itu di menu Pengaturan, bagian Jaringan kantor.
3. Scheduler hub membaca IP dari nama host itu setiap 5 menit dan menyimpannya sebagai IP kantor yang berlaku. Bila IP berganti, hub ikut berganti paling lambat 5 menit kemudian.
4. Cadangan: administrator bisa menekan "Tambahkan IP saya saat ini" dari dalam kantor, dengan masa berlaku (misal 24 jam), bila DDNS sedang bermasalah.

Dua hal perlu dicek ke penyedia internet. Pertama, bila koneksi kantor memakai CGNAT (IP publik dipakai bersama pelanggan lain), pengguna lain di belakang IP yang sama juga akan terbaca "di kantor", sehingga untuk layanan sensitif lebih aman memakai IP statis atau VPN kantor. Kedua, bila kantor punya lebih dari satu jalur internet, setiap jalur perlu DDNS sendiri.

**Menu Pengaturan (hanya administrator)**

| Kelompok | Isi pengaturan |
| --- | --- |
| Jaringan kantor | Nama host DDNS router kantor (dibaca tiap 5 menit) dan IP terakhir yang terbaca; daftar IP/CIDR manual beserta label; tombol "Tambahkan IP saya saat ini" dengan masa berlaku |
| Akses bawaan | Nilai awal untuk layanan baru: wajib login (ya/tidak), cakupan jaringan (kantor saja / di mana saja) |
| Login | Aktif/nonaktif login Google, batas waktu sesi (bawaan 120 menit), wajib 2FA untuk admin dan operator |
| Data | Retensi log klik (bawaan 12 bulan), retensi log login |
| Identitas | Nama instansi, logo, teks footer, tautan kebijakan privasi |
| Penyimpanan | Hubungkan atau putuskan Google Drive (OAuth), folder induk, uji koneksi dan sisa kuota; kebijakan disk per kategori berkas; ukuran maksimum per kategori |
| Pemantauan | Aktif atau nonaktif tiap aturan pengecekan cerdas, ambang batasnya, penerima notifikasi email, token bot Telegram (opsional) |
| AI | Aktif atau nonaktif, penyedia (Claude atau Gemini), model, kunci API (terenkripsi), batas biaya bulanan, fitur yang diizinkan (ringkasan, jelaskan, tanya data, anomali), jadwal ringkasan mingguan |

Kunci rahasia (Google client secret, kunci aplikasi, kredensial database) tetap di `.env`, tidak di menu Pengaturan.

**Kontrol keamanan sesuai Peraturan BSSN 4/2021**

| Kategori BSSN (Pasal 26) | Penerapan di Barito Hub |
| --- | --- |
| a. Autentikasi | Login Google (OAuth 2.0); TOTP wajib untuk admin dan operator; kunci sementara setelah 5 gagal login; akun darurat dengan kata sandi minimal 12 karakter yang di-hash bcrypt/argon2 |
| b. Manajemen sesi | Pengendali sesi bawaan Laravel, ID sesi diperbarui setelah login, sesi habis setelah 120 menit tidak aktif, cookie `Secure`, `HttpOnly`, `SameSite=Lax` |
| c. Kontrol akses | Policy per model, operator dibatasi ke layanannya, panel `terpisah di /admin, /persuratan, dan /bmn dengan Policy per peran; panel /admin` opsional dibatasi IP kantor |
| d. Validasi input | Form Request di sisi server untuk semua masukan; URL aplikasi wajib `https://`; Eloquent/parameter binding mencegah SQL injection; Blade escaping mencegah XSS |
| e. Kriptografi | Algoritma bawaan Laravel (AES-256 untuk enkripsi, bcrypt/argon2 untuk hash); `APP_KEY` dirotasi bila bocor |
| f. Penanganan eror dan log | `APP_DEBUG=false` di produksi; pesan eror umum; log tanpa token atau kata sandi; waktu server tersinkron (NTP penyedia) |
| g. Proteksi data | Data pribadi minimum (nama, NIP, unit, email); IP di-hash; ekspor dan penghapusan data pegawai atas permintaan; berkas berisi data pribadi tetap lokal; AI hanya menerima agregat tersamar |
| h. Keamanan komunikasi | HTTPS wajib dengan AutoSSL, HSTS, redirect HTTP ke HTTPS; koneksi keluar (Google, cek status) lewat HTTPS |
| i. Pengendalian kode berbahaya | `composer audit` dan `npm audit` di CI; hanya paket aktif dirawat; review kode sebelum merge |
| j. Logika bisnis | Pemeriksaan akses berurutan dan tidak bisa dilompati; rate limit 60 permintaan/menit untuk `/go`, 5/menit untuk login |
| k. File | Ikon, berkas layanan, foto barang, dan template DOCX: tipe dibatasi (PNG, JPG, WebP, SVG tersanitasi, PDF, DOCX), maksimal 5 MB (template 10 MB); template diunduh lewat controller yang memeriksa Policy, disimpan di luar folder publik bila berkas internal |
| l. Keamanan API | API katalog (tahap 2) read-only, rate limit, tanpa data pribadi; Passport hanya dipasang bila SSO kelak diperlukan; refresh token Google Drive dan kunci API AI disimpan terenkripsi; panggilan AI dibatasi anggaran |
| m. Keamanan konfigurasi | `.env` izin 600 di luar `public_html`; direktori listing mati; header keamanan (CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy) |

**Mitigasi karena satu akun cPanel dengan WordPress**: semua file berjalan sebagai satu pengguna sistem, sehingga WordPress yang disusupi bisa membaca `.env` hub. Karena itu: perbarui WordPress, tema, dan plugin setiap minggu; hapus plugin yang tidak dipakai; pasang plugin keamanan atau WAF; gunakan user database terpisah dengan hak hanya ke database masing-masing; batasi akses FTP; dan rencanakan pemisahan ke akun cPanel tersendiri bila hosting memungkinkan.

## Hosting, infrastruktur, dan deployment

Hub dipasang sebagai subdomain di akun cPanel yang sama dengan WordPress (SSH, Terminal, dan PHP 8.5 tersedia), dengan kode Laravel di luar `public_html` dan database tersendiri. Alur kerja: Laragon (lokal) ke repositori Git, lalu dideploy ke cPanel lewat SSH.

Catatan regulasi: Permenkomdigi 6/2025 Pasal 5 mengarahkan aplikasi SPBE ke pusat data nasional, tetapi kementerian tidak mewajibkannya untuk hub ini (dikonfirmasi 7 Desember 2026). Aplikasi tetap dibuat portabel (konfigurasi lewat `.env`, tanpa ketergantungan khusus cPanel) agar mudah dipindah bila kebijakan berubah.

**Syarat hosting cPanel yang perlu dicek ke penyedia**

| Kebutuhan | Syarat minimum | Fitur cPanel terkait |
| --- | --- | --- |
| Versi PHP | PHP 8.5 (sudah tersedia); versi untuk subdomain hub bisa diatur terpisah dari WordPress | MultiPHP Manager / Select PHP Version |
| Ekstensi PHP | bcmath, ctype, curl, fileinfo, gd, intl, mbstring, openssl, pdo\_mysql, tokenizer, xml, zip | Select PHP Version, tab Extensions |
| Batas PHP | memory\_limit 256 MB, max\_execution\_time 60 detik, upload 10 MB | MultiPHP INI Editor |
| Basis data | MySQL 8 atau MariaDB 10.6+; database dan user khusus hub | MySQL Databases |
| Akses perintah | SSH atau Terminal untuk `composer` dan `php artisan` (sangat disarankan) | Terminal / SSH Access |
| Penjadwal | Cron per menit | Cron Jobs |
| Subdomain | Document root bisa diarahkan ke folder di luar `public_html` | Domains / Subdomains |
| SSL | Sertifikat otomatis untuk subdomain | SSL/TLS Status (AutoSSL) |
| Ruang disk | Minimal 2 GB tersisa (kode, vendor, log, backup lokal) | Disk Usage |

**Struktur folder di server**

```text
/home/<akun>/
  public_html/          website WordPress (tidak diubah)
  hub-barito/           kode Laravel (di luar public_html)
    public/             document root subdomain hub.bpdasbarito.or.id
    storage/            log, cache, file unggahan
    .env                konfigurasi produksi (izin 600)
```

Bila cPanel tidak mengizinkan document root di luar `public_html`, buat folder `public_html/hub` sebagai document root yang hanya berisi isi folder `public`, lalu ubah jalur di `index.php` agar menunjuk ke `/home/<akun>/hub-barito`. Folder kode tetap di luar `public_html`.

**Penyesuaian karena shared hosting**

- Tidak ada Supervisor: queue dijalankan oleh Scheduler (`queue:work --stop-when-empty` tiap menit) lewat satu cron.
- Cron: `* * * * * cd ~/hub-barito && php artisan schedule:run >> /dev/null 2>&1`
- Cache dan sesi memakai driver `database` atau `file`; tidak perlu Redis.
- Node.js biasanya tidak tersedia, jadi aset (`npm run build`) dibangun di lokal atau di CI, lalu folder `public/build` ikut diunggah.
- Cek status aplikasi (F12) butuh koneksi HTTP keluar dari server hosting; pastikan tidak diblokir penyedia. Aplikasi yang hanya bisa diakses dari jaringan kantor akan selalu terbaca "tidak terjangkau", sehingga cek status untuk aplikasi itu dimatikan.
- Batas sumber daya akun (CPU, RAM, entry process) cukup untuk di bawah 500 pengguna internal bila `php artisan optimize` dan OPcache aktif.

**Lingkungan**

| Lingkungan | Lokasi | Kegunaan |
| --- | --- | --- |
| Lokal | Laragon, folder `hub-barito`, alamat `hub-barito.test` | Pengembangan harian |
| Staging (opsional) | Subdomain `hub-staging` di akun cPanel yang sama, database terpisah | Uji sebelum rilis, UAT |
| Produksi | `hub.bpdasbarito.or.id` | Dipakai pegawai |

**Alur deployment**

1. Pengembang push ke cabang `main`; GitHub Actions menjalankan tes, `composer install --no-dev --optimize-autoloader`, dan `npm run build`.
2. Bila semua lulus, hasil build dikirim ke `~/hub-barito` lewat SSH (rsync). Bila SSH tidak tersedia, pakai FTP Deploy Action atau fitur Git Version Control cPanel.
3. Lewat SSH/Terminal: `php artisan down`, `php artisan migrate --force`, `php artisan optimize`, `php artisan filament:optimize`, `php artisan up`.
4. Sebelum tiap rilis, backup database otomatis dijalankan; rollback dengan memulihkan backup dan men-deploy ulang tag rilis sebelumnya.

**Langkah subdomain**: buat subdomain `hub` di cPanel (domain dan DNS dikelola sendiri oleh staf IT), arahkan document root ke `~/hub-barito/public`, lalu aktifkan AutoSSL.

## Pemeliharaan, backup, dan monitoring

Pemeliharaan rutin butuh sekitar 2 jam per bulan dari pengelola TI, ditambah pembaruan data layanan oleh operator.

| Kegiatan | Frekuensi | Penanggung jawab | Alat |
| --- | --- | --- | --- |
| Backup database | Harian 01.00 WITA, simpan 30 hari | Otomatis | spatie/laravel-backup membuat arsip terenkripsi di hosting (simpan 30 hari), ditambah backup bawaan Rumahweb; staf IT mengunduh salinan mingguan sampai backup ke NAS diotomasi setelah rilis |
| Backup file unggahan | Harian 01.00 WITA bersama database, simpan 30 hari | Otomatis | Satu arsip terenkripsi berisi database dan `storage/app/private` (ADR 0004); jumlah berkas unggahan kecil sehingga tidak perlu jadwal mingguan terpisah |
| Uji pemulihan backup | Per 3 bulan | Pengelola TI | Pulihkan ke Laragon lokal |
| Monitoring hub sendiri | Setiap 1 menit | Otomatis | Uptime Kuma atau UptimeRobot, notifikasi ke Telegram/email |
| Pemantauan error | Harian | Pengelola TI | Log Laravel (`storage/logs`), opsional Sentry |
| Pembaruan paket | Bulanan | Pengelola TI | `composer update`, `composer audit`, `npm audit` |
| Pembaruan OS | Bulanan | Pengelola TI | Dikelola penyedia hosting; pengelola TI cek versi PHP dan pengumuman penyedia |
| Peninjauan katalog | Per 3 bulan | Operator layanan | Cek tautan mati, data pengelola, aplikasi yang tidak dipakai |
| Upgrade versi mayor Laravel | Tahunan | Pengembang | Sebelum dukungan keamanan berakhir |

**Dokumentasi yang wajib ada**: README instalasi lokal, panduan deploy, panduan administrator dan operator layanan (cara menambah layanan dan aplikasi), panduan Operator Persuratan dan Operator BMN, dan daftar kontak pengelola tiap aplikasi.

## Metodologi pengembangan (SDLC)

Pengembangan mengikuti tujuh tahap pembangunan aplikasi SPBE dalam Permenkomdigi 6/2025 Pasal 6: analisis kebutuhan, perencanaan, rancang bangun, implementasi, uji kelaikan, pemeliharaan, dan evaluasi. Kerangka kerjanya agile (diperbolehkan peraturan tersebut): implementasi berjalan dalam sprint 2 minggu dengan demo ke pemilik layanan di akhir tiap sprint. Setiap tahap punya artefak tertulis dan gerbang persetujuan.

| No | Tahap (Permenkomdigi 6/2025) | Kegiatan utama | Artefak / keluaran | Gerbang lanjut | Fase jadwal |
| --- | --- | --- | --- | --- | --- |
| 1 | Analisis kebutuhan | Inventarisasi 10 layanan, cek mana yang sudah punya Aplikasi Umum, wawancara operator, user story dan kriteria penerimaan | Dokumen analisis kebutuhan, daftar user story, data layanan awal | Disahkan pemilik produk | Fase 0 |
| 2 | Perencanaan | Tujuan, ruang lingkup, tim, jadwal, manajemen risiko; koordinasi dengan tim SPBE kementerian (permohonan pertimbangan tidak diwajibkan) | Kerangka Acuan Kerja (KAK), jadwal, register risiko | KAK disetujui pimpinan | Fase 0 |
| 3 | Rancang bangun | Arsitektur sistem dan kode, model data (ERD), wireframe, desain keamanan sesuai Peraturan BSSN 4/2021 | Dokumen desain (dokumen ini), ERD, wireframe, ADR | Review desain oleh staf IT | Fase 1 |
| 4 | Implementasi | Sprint 2 minggu; setiap perubahan lewat pull request, code review, dan CI | Kode di repositori, migrasi, seeder, tes otomatis | Seluruh tes dan CI lulus | Fase 2 |
| 5 | Uji kelaikan | Uji fungsi, uji integrasi (login Google, tautan), uji beban, uji keamanan (OWASP ZAP dan daftar kontrol BSSN), UAT oleh 5 sampai 10 pegawai | Laporan uji kelaikan, berita acara UAT | Berita acara ditandatangani | Fase 3 |
| 6 | Pemeliharaan | Rilis produksi, pendaftaran di Repositori Aplikasi SPBE, penetapan oleh pimpinan instansi, penyimpanan kode sumber; lalu perbaikan, pembaruan keamanan, helpdesk, backup | CHANGELOG, panduan pengguna dan admin, bukti pendaftaran | Berita acara serah terima | Fase 4, lalu berjalan |
| 7 | Evaluasi | Evaluasi minimal dua kali setahun: pemakaian, uptime, insiden, kepuasan pengguna; audit keamanan SPBE minimal dua tahun sekali | Laporan evaluasi semesteran, rencana perbaikan | Usulan masuk siklus berikutnya | Per 6 bulan |

**Manajemen perubahan**

- Setiap permintaan perubahan dicatat sebagai issue di repositori (GitHub/GitLab Issues), diberi label `fitur`, `bug`, atau `keamanan`.
- Prioritas ditetapkan di awal tiap sprint oleh pemilik produk bersama pengembang.
- Penambahan atau perubahan data layanan cukup lewat panel admin dan tidak memerlukan siklus pengembangan.
- Versi rilis memakai Semantic Versioning (`v1.0.0`, `v1.1.0`, dan seterusnya) dan dicatat di `CHANGELOG.md`.

## Jadwal dan tahapan

MVP siap dipakai pegawai dalam 8 minggu sejak pekerjaan dimulai, dengan satu pengembang utama; modul Persuratan (sekitar 3 minggu) dan modul BMN (sekitar 4 minggu) menyusul di bulan ke-3 sampai ke-4. Google Drive, pengecekan cerdas, analisis AI, dan fitur tambahan lain disimpan sebagai konsep dan dijadwalkan setelah modul stabil.

&#91;embedded content: tahapan pekerjaan · 5 fase MVP dan tahap 2\]

Fase 0 sampai 4 sama dengan tahap SDLC 1 sampai 6 di bagian Metodologi; Fase 2 terdiri atas dua sprint 2 minggu. Jalur kritis ada di Fase 0: daftar email pegawai, data 10 layanan beserta operatornya, dan nama host DDNS router kantor harus terkumpul sebelum Fase 2 selesai, karena ketiganya datang dari luar tim pengembang.

## Tahapan pengembangan dan peluncuran lintas seksi

Barito Hub dipakai oleh seluruh subbagian, seksi, dan kelompok jabatan fungsional di balai. Karena itu pengembangan dibagi menjadi tahap berurutan. Setiap tahap menghasilkan rilis yang langsung bisa dipakai, punya pemilik, dan punya gerbang selesai sebelum tahap berikutnya dimulai. Struktur unit kerja tidak ditulis di kode: administrator mengisinya di menu Unit kerja sesuai SOTK balai yang berlaku.

**Prinsip lintas seksi**

- Setiap pegawai terdaftar pada satu unit kerja.
- Setiap layanan punya seksi pemilik dan operator dari seksi itu.
- Akses layanan bisa dibatasi per seksi, selain per peran dan jaringan.
- Data modul mencatat seksi: nomor surat per seksi pengusul (kode unit masuk ke nomor), barang BMN per seksi penanggung jawab.
- Pimpinan melihat rekap sesuai cakupannya: pimpinan balai semua seksi, kepala seksi atau subbagian seksinya sendiri.

Catatan v1.7 (ADR 0007):

- Pimpinan masuk panel `/admin` dengan TOTP, tetapi hanya melihat Dashboard pimpinan (`/admin/pimpinan`) dan Laporan bulanan (`/admin/laporan-bulanan`). Panel tetap tiga.
- Cakupan ditentukan `UnitScope` (Shared): administrator dan unit `sees_all_units` melihat semua unit; pimpinan lain hanya unitnya.
- Angka per seksi disediakan tiap modul lewat kontrak `UnitReportSource`, sehingga Hub tidak memakai model modul lain.
- Laporan bulanan XLSX disimpan sebagai berkas terbatas di tabel `monthly_reports` (period, unit_id null = rekap balai, scope_key unik, stored_file_id, generated_at, generated_by). Dibuat `hub:monthly-report` tiap tanggal 1 pukul 07.00 WITA, atau dibuat ulang oleh administrator dan pimpinan balai.
- Posisi barang BMN adalah keadaan saat laporan dibuat; biaya perbaikan menurut tanggal selesai.

Catatan v1.7 (ADR 0008, S5):

- Panel `/persuratan` dibuka semua pegawai aktif. TOTP hanya wajib bagi staf dengan hak kelola atau lihat lintas seksi (administrator, operator, pimpinan), sesuai butir AC07.
- Template diunduh lewat rute khusus `/persuratan/template/...`. Pegawai hanya mendapat versi aktif; berkas template tidak disajikan lewat `/berkas/{uuid}`.
- Ekspor register XLSX dibuat langsung dalam satu permintaan, tanpa antrean dan tanpa berkas tersimpan.

Catatan v1.7 (ADR 0009, S7):

- Panel `/bmn` dibuka semua pegawai aktif untuk melihat barang dan pinjaman sendiri. Nama peminjam, keperluan, dan riwayat pinjaman serta perbaikan hanya untuk Operator BMN.
- Label QR berisi URL `/bmn/barang/{kode}` dan dicetak dari halaman HTML; resource barang di panel memakai slug `items`.
- Impor data awal barang (CSV atau XLSX) berlaku semua atau tidak sama sekali, dengan galat per nomor baris.

Catatan v1.7 (ADR 0010, S8b):

- Favorit (paling banyak 12) disimpan di `service_favorites`. Usulan layanan dikirim di `/usulan-layanan` dan ditinjau administrator di `/admin`; tabel `service_proposals`.
- Cek status hanya untuk aplikasi yang ditandai administrator; aplikasi khusus jaringan kantor tidak bisa ditandai. Kode di bawah 500 berarti aktif; pengalihan tidak diikuti.
- Tabel `health_checks` (id, application_id, status_code, response_ms, is_up, checked_at) dipangkas 30 hari oleh `hub:check-applications` sendiri. Katalog hanya menampilkan titik status, dan `app_events` hanya mencatat perubahan status.
- Setiap seksi menunjuk satu penghubung untuk uji coba, umpan balik, dan sosialisasi.

**Unit kerja BPDAS Barito** (data awal UnitSeeder; kode bisa diubah administrator agar sesuai kode unit di tata naskah dinas)

| Kode usulan | Unit kerja | Jenis | Catatan |
| --- | --- | --- | --- |
| PIMP | Pimpinan Balai (Kepala Balai) | Pimpinan | Melihat rekap semua unit |
| TU | Subbagian Tata Usaha | Subbagian | Diasumsikan pemilik produk Persuratan dan BMN |
| PK | Seksi Penguatan Kelembagaan | Seksi |  |
| PE | Seksi Perencanaan dan Evaluasi | Seksi |  |
| RHL | Seksi Rehabilitasi Hutan dan Lahan | Seksi | Calon seksi pemilik layanan Klinik RHL |

| Tahap | Rilis | Tujuan | Isi | Seksi yang terlibat | Gerbang selesai | Perkiraan waktu |
| --- | --- | --- | --- | --- | --- | --- |
| 0 Persiapan | Tanpa rilis | Data dan persetujuan siap | Penetapan pemilik produk dan tim, daftar unit kerja dan pegawai beserta email Google, inventarisasi layanan dan operatornya, penunjukan penghubung tiap seksi, register risiko SPBE, surat dinas ke kementerian, persetujuan dokumen ini | Semua seksi mengisi data; dikoordinasikan pemilik produk | Data lengkap dan dokumen disetujui kepala balai (konsep sistem sudah disetujui pimpinan 8 Desember 2026) | 1 sampai 2 minggu, berjalan bersama S0 |
| 1 Hub inti | v1.0 | Semua pegawai bisa menemukan dan membuka layanan | S0 sampai S3: katalog, login Google, unit kerja, aturan akses per peran, seksi, dan jaringan, Pengaturan, pencatatan kejadian, backup harian terenkripsi | Uji coba satu seksi selama 1 minggu, lalu semua seksi | UAT lulus, berita acara ditandatangani, aplikasi didaftarkan | 8 minggu |
| 2 Persuratan | v1.1 | Satu register nomor untuk seluruh seksi | S4 dan S5 | Pemilik: unit yang mengelola persuratan (biasanya Subbagian Tata Usaha); pengguna: semua seksi | AC09 lulus; 2 minggu pemakaian tanpa nomor ganda | Sekitar 3 minggu |
| 3 BMN | v1.2 | Setiap barang jelas lokasi, seksi penanggung jawab, peminjam, dan riwayat perbaikannya | S6 dan S7, ditambah input data awal barang elektronik tiap seksi | Pemilik: pengelola BMN (biasanya Subbagian Tata Usaha); semua seksi | AC10 lulus; data barang elektronik semua seksi sudah masuk | Sekitar 4 minggu |
| 4 Penguatan lintas seksi | v1.3 | Pimpinan dan seksi bisa melihat pemakaian dan kinerja layanan | S8: dashboard pimpinan, laporan bulanan per seksi, favorit dan usulan layanan, cek status aplikasi | Pimpinan balai, kepala seksi dan subbagian | AC18 lulus | Sekitar 2 minggu |
| 5 Konsep lanjutan | v2.x | Sesuai kebutuhan | Otomasi backup ke NAS Synology, Google Drive dan Cloud Sync ke NAS, pengecekan cerdas, analisis AI, API katalog untuk WordPress | Staf IT, atas keputusan pimpinan | Disetujui pimpinan sebelum dimulai | 1 sampai 1,5 minggu per fitur |

Total tahap 1 sampai 4 sekitar 17 minggu (sekitar 4 bulan) dengan satu pengembang utama.

**Langkah peluncuran di setiap tahap**

1. Uji coba dengan satu seksi selama 1 minggu; penghubung seksi mengumpulkan masukan.
2. Perbaikan cepat dari hasil uji coba.
3. Sosialisasi 30 sampai 60 menit per seksi, panduan singkat di halaman /tentang, dan QR code di ruang kerja.
4. Dibuka untuk semua seksi; operator dari tiap seksi dilatih mengelola layanannya.
5. Evaluasi 2 minggu setelah rilis: pemakaian per seksi dari statistik, keluhan, dan usulan perbaikan masuk backlog.

**Tata kelola pengembangan**

- Pemilik produk ditetapkan kepala balai dan memutuskan prioritas.
- Staf IT menjadi tim pengembang dan administrator.
- Penghubung seksi ikut demo setiap akhir sprint (2 minggu) dan menguji fitur yang menyangkut seksinya.
- Usulan fitur dari seksi dicatat sebagai issue di repositori dan diprioritaskan pemilik produk.
- Tahap berikutnya baru dimulai setelah gerbang tahap sebelumnya lulus. Prompt Claude Code disusun per sprint sesuai tabel urutan implementasi di bawah.

## Urutan implementasi (backlog per sprint)

Urutan ini sekaligus menjadi pembagian prompt untuk Claude Code di VS Code: satu prompt per sprint, dengan dokumen ini sebagai acuan. Setiap sprint dianggap selesai bila memenuhi Definition of Done dan kriteria penerimaan terkait di bagian berikutnya.

| Sprint | Tahap | Isi pekerjaan | Fitur | Selesai bila |
| --- | --- | --- | --- | --- |
| S0 Fondasi | Tahap 1 (v1.0) | Proyek Laravel 13 di Laragon (hub-barito), Filament v5, struktur app/Modules dan app/Shared, config/modules.php, tabel users dan units, RoleSeeder enam role, UnitSeeder, tabel app\_events dan EventRecorder, disk privat, kamus data, Pint, Larastan, Pest, tes arsitektur, GitHub Actions, deploy ke staging cPanel | Dasar, F19 | CI hijau; halaman kosong hub tampil di staging lewat HTTPS |
| S1 Katalog | Tahap 1 (v1.0) | Tabel services, applications, tags, announcements, service\_user; resource Unit kerja; seksi pemilik layanan; ServiceSeeder 6 layanan; panel /admin (Layanan, Aplikasi, Pengguna, Unit kerja, Operator, Pengumuman); beranda, pencarian, halaman layanan; QR code | F01 sampai F05, F09, F11, F14, F22 | AC01, AC06, AC08 lulus |
| S2 Login dan akses | Tahap 1 (v1.0) | Login Google dengan daftar email, impor CSV pegawai beserta unit, 2FA, akun darurat; rangkaian AccessRule termasuk UnitRule dan /go/{slug}; menu Pengaturan; DDNS dan IP sementara; click\_logs, login\_logs, log audit; statistik dasar per seksi | F06 sampai F08, F10, F13, F22 | AC02 sampai AC05, AC07, AC14, AC17 lulus |
| S3 Pengerasan dan backup | Tahap 1 (v1.0) | Header keamanan, rate limit, validasi unggahan, backup harian terenkripsi di hosting, pengecekan backup bawaan Rumahweb, halaman /tentang dan kebijakan privasi, uji OWASP ZAP, daftar periksa BSSN, uji coba satu seksi lalu UAT | Keamanan | AC11, AC12 lulus; berita acara UAT |
| Rilis v1.0 | Tahap 1 | Deploy produksi, tautan di WordPress, cetak QR, sosialisasi per seksi, pendaftaran aplikasi, serah terima | Semua MVP | Semua seksi memakai hub |
| S4 dan S5 Persuratan (sekitar 3 minggu) | Tahap 2 (v1.1) | Tabel surat\_\* dengan seksi pengusul, panel /persuratan, pustaka template berversi, format nomor dengan kode unit, ambil dan batalkan nomor dengan penguncian baris, register per jenis naskah, jalur, dan seksi, ekspor XLSX | F15 (Persuratan) | AC09 lulus |
| S6 dan S7 BMN (sekitar 4 minggu) | Tahap 3 (v1.2) | Tabel bmn\_\* dengan seksi penanggung jawab, panel /bmn, barang, kategori, lokasi, riwayat lokasi, peminjaman dan pengembalian, perbaikan, label QR barang, dashboard jatuh tempo, laporan XLSX per seksi, impor data awal | F15 (BMN) | AC10 lulus |
| S8 Penguatan lintas seksi (sekitar 2 minggu) | Tahap 4 (v1.3) | Peran pimpinan dengan cakupan unit, dashboard pimpinan, laporan bulanan per seksi, favorit dan usulan layanan dari seksi, cek status aplikasi | F12, F16, F23 | AC18 lulus |
| Konsep, belum dijadwalkan | Tahap 5 (v2.x) | Otomasi backup ke NAS Synology (sekitar 2 hari), Google Drive dan Cloud Sync ke NAS (sekitar 1 minggu), pengecekan cerdas (sekitar 1,5 minggu), analisis AI (sekitar 1,5 minggu), API katalog | F17, F18, F20, F21 | AC13, AC15, AC16 saat dibangun |

## Kriteria penerimaan

**Definition of Done (berlaku untuk setiap pekerjaan):** Pint, Larastan level 6, dan seluruh tes Pest lulus di CI; cakupan tes minimal 70% pada folder Actions dan Infrastructure; tes arsitektur lulus; semua teks antarmuka berbahasa Indonesia di lang/id; migrasi bisa di-rollback; tidak ada URL atau kredensial di kode; CHANGELOG diperbarui; fitur sudah didemokan ke pemilik layanan.

| Kode | Area | Kriteria |
| --- | --- | --- |
| AC01 | Katalog | Tamu melihat hanya layanan aktif, urut sesuai sort\_order; pencarian menemukan layanan dari nama, aplikasi, deskripsi, atau tag; URL aplikasi yang wajib login atau khusus kantor tidak muncul di HTML |
| AC02 | Login | Email terdaftar dan aktif berhasil masuk lalu kembali ke layanan tujuan; email tidak terdaftar atau pengguna nonaktif ditolak dengan pesan yang jelas dan tercatat di login\_logs; google\_id tersimpan setelah login pertama |
| AC03 | Pemeriksaan akses | /go/{slug} memeriksa urutan aktif, login, peran, jaringan; setiap hasil (allowed, need\_login, not\_registered, outside\_office, role\_denied) tercatat di click\_logs beserta sumbernya; lolos berarti redirect 302 |
| AC04 | Aturan per aplikasi | Bila inherit\_access dimatikan, aturan aplikasi menimpa aturan layanan; bila dinyalakan, aplikasi mengikuti layanan |
| AC05 | Pengaturan | Perubahan daftar CIDR dan aturan bawaan berlaku tanpa deploy; job DDNS memperbarui IP kantor; IP sementara kedaluwarsa sesuai masa berlaku |
| AC06 | Operator layanan | Operator hanya melihat dan mengubah layanan yang ditugaskan; membuka aturan akses atau Pengaturan menghasilkan 403 |
| AC07 | Dua langkah | Administrator dan operator tanpa TOTP diminta mengaktifkannya sebelum bisa memakai panel |
| AC08 | QR code | QR beranda dan layanan bisa diunduh PNG dan SVG, berisi ?src=qr, dan kunjungannya tercatat dengan sumber qr |
| AC09 | Persuratan | Dua permintaan nomor bersamaan menghasilkan dua nomor berbeda dan berurutan (tes konkurensi); nomor mengikuti pola format; nomor urut mulai dari 1 tiap tahun; nomor batal tidak dipakai ulang dan tetap tampil di register beserta alasannya; pegawai hanya melihat dan mengunduh template versi aktif |
| AC10 | BMN | Barang berstatus dipinjam atau diperbaiki tidak bisa dipinjam; pengembalian mengubah status menjadi tersedia dan mengisi returned\_at; pindah lokasi tercatat di riwayat; label QR membuka detail barang setelah login; laporan bisa diekspor XLSX |
| AC11 | Keamanan | HTTP dialihkan ke HTTPS; header keamanan terpasang; rate limit /go 60 per menit dan login 5 per menit aktif; APP\_DEBUG mati di produksi; pemindaian OWASP ZAP tanpa temuan tingkat tinggi; daftar periksa 13 kategori BSSN terisi |
| AC12 | Operasional | Beranda tampil di bawah 2 detik dari jaringan kantor; backup harian berjalan dan uji pemulihan ke Laragon berhasil; cron dan queue berjalan di cPanel |
| AC13 | Google Drive | Administrator bisa menghubungkan dan memutus Drive dari Pengaturan; uji koneksi menampilkan sisa kuota; berkas kategori Drive terunggah lewat antrean dan salinan lokal terhapus; unggah gagal dicoba ulang lalu dilaporkan; unduhan ditolak bila Policy tidak mengizinkan; kategori lokal tidak pernah terkirim ke Drive; tidak ada tautan publik Drive |
| AC14 | Pencatatan kejadian | Setiap jenis kejadian di daftar lapis 1 menghasilkan satu baris app\_events dengan aktor, subjek, hasil, dan waktu; metadata tidak memuat kata sandi, token, atau isi berkas; baris tidak bisa diubah lewat aplikasi |
| AC15 | Pengecekan cerdas | Setiap aturan punya tes yang memicu dan tidak memicu temuan; temuan yang sama tidak dibuat ganda; temuan tingkat tinggi mengirim notifikasi; halaman Pemantauan menampilkan temuan baru dalam 30 detik; ambang batas yang diubah di Pengaturan langsung berlaku |
| AC16 | Analisis AI | Tes memastikan isi yang dikirim ke AI tidak memuat nama, email, NIP, atau IP; penyedia bisa diganti dari Pengaturan; fitur berhenti saat batas biaya tercapai; setiap permintaan tercatat di ai\_requests; saat AI dimatikan, lapis 1 dan 2 tetap berjalan |
| AC17 | Lintas seksi | Administrator bisa menambah, mengubah, dan menonaktifkan unit kerja; setiap pegawai terhubung ke satu unit; layanan yang dibatasi untuk seksi tertentu menolak pegawai seksi lain dengan alasan yang jelas dan tercatat; statistik bisa disaring per seksi |
| AC18 | Dashboard pimpinan | Kepala seksi hanya melihat data seksinya; pimpinan balai melihat semua seksi; dashboard hanya-baca; laporan bulanan per seksi bisa diekspor XLSX |

## Kepatuhan regulasi SPBE, keamanan siber, dan data pribadi

Barito Hub diperlakukan sebagai Aplikasi Khusus SPBE milik BPDAS Barito, sehingga tunduk pada aturan pembangunan aplikasi SPBE, keamanan SPBE, dan pelindungan data pribadi. Regulasi di bawah dicek per 7 Desember 2026.

| Regulasi | Ketentuan pokok yang relevan | Penerapan di Barito Hub |
| --- | --- | --- |
| Perpres 95/2018 tentang SPBE | Dasar penyelenggaraan SPBE, termasuk kewajiban keamanan SPBE dan audit TIK | Payung seluruh rancangan |
| [Permenkomdigi 6/2025](https://jdih.komdigi.go.id/produk_hukum/unduh/id/963/t/peraturan+menteri+komunikasi+dan+digital+nomor+6+tahun+2025) tentang Standar Teknis dan Prosedur Pembangunan dan Pengembangan Aplikasi SPBE (ditetapkan 25 Maret 2025; penyesuaian paling lambat 1 tahun) | Tujuh tahap pembangunan (Pasal 6); uji kelaikan fungsi, integrasi, beban, keamanan (Pasal 11 sampai 12); evaluasi minimal dua kali setahun (Pasal 14); interoperabilitas lewat API (Pasal 16); utamakan kode sumber terbuka, simpan kode sumber dan dokumentasi, daftarkan aplikasi (Pasal 4, 30 sampai 36); pusat data nasional (Pasal 5); permohonan pertimbangan (Pasal 22 sampai 24); cegah duplikasi Aplikasi Umum (Pasal 39) | Tahapan SDLC mengikuti Pasal 6; Laravel dan seluruh paket berlisensi terbuka; repositori dan dokumentasi disimpan; pendaftaran di Repositori Aplikasi SPBE saat rilis; API katalog tahap 2; Persuratan dan BMN dibatasi pada kebutuhan internal yang tidak dilayani aplikasi nasional (BMN operasional, bukan penatausahaan resmi; nomor surat keluar, bukan tata naskah dinas elektronik SRIKANDI); kementerian tidak mewajibkan permohonan pertimbangan maupun pusat data nasional untuk hub ini (dikonfirmasi 7 Desember 2026) |
| [Peraturan BSSN 4/2021](https://peraturan.go.id/files/bn541-2021.pdf) tentang Pedoman Manajemen Keamanan Informasi SPBE dan Standar Teknis dan Prosedur Keamanan SPBE | 13 kategori kontrol keamanan aplikasi berbasis web (Pasal 26 sampai 27) | Dipetakan satu per satu di tabel kontrol keamanan; dipakai sebagai daftar periksa uji kelaikan |
| [Peraturan BSSN 8/2024](https://peraturan.go.id/filespengundangan/peraturan-bssn-no-8-tahun-2024.pdf) tentang Standar dan Tata Cara Pelaksanaan Audit Keamanan SPBE | Aplikasi Khusus diaudit keamanannya minimal dua tahun sekali, oleh auditor internal, LATIK terakreditasi, atau LATIK pemerintah | Audit keamanan dijadwalkan di tahap evaluasi; log audit, dokumentasi konfigurasi, dan laporan uji disiapkan sebagai bahan audit |
| [Peraturan BSSN 1/2024](https://www.peraturan.go.id/files/peraturan-bssn-no-1-tahun-2024.pdf) tentang Pengelolaan Insiden Siber | Insiden berisiko tinggi dilaporkan ke CSIRT sektoral (tembusan CSIRT nasional); instansi menyusun rencana tanggap insiden dan menyimulasikannya minimal sekali dua tahun | Prosedur insiden singkat: nonaktifkan hub (`php artisan down`), simpan log, laporkan ke kementerian induk dan BSSN (belum ada kontak CSIRT sektoral; staf IT ditunjuk sebagai penanggung jawab insiden), pulihkan dari backup; simulasi dijadwalkan |
| [Perpres 47/2023](https://peraturan.go.id/files/perpres-no-47-tahun-2023.pdf) tentang Strategi Keamanan Siber Nasional dan Manajemen Krisis Siber | Kerangka nasional keamanan siber | Rujukan umum untuk kebijakan keamanan instansi |
| UU 27/2022 tentang Pelindungan Data Pribadi dan [PP 33/2026](https://katadata.co.id/finansial/makro/6a9979b7c5745/pp-pelindungan-data-pribadi-berlaku-januari-2027-ini-aturan-baru-data-anak) (berlaku penuh 16 Januari 2027) | Pemrosesan data pribadi harus punya dasar, terbatas, aman; pemberitahuan kegagalan pelindungan data; pejabat pelindungan data untuk pemrosesan layanan publik | Data pegawai minimum; IP di-hash; kebijakan privasi di `/tentang`; retensi log 12 bulan; prosedur pemberitahuan bila terjadi kebocoran; koordinasi dengan pejabat PDP kementerian |
| PP 71/2019 tentang Penyelenggaraan Sistem dan Transaksi Elektronik | Pasal 20: penyelenggara sistem elektronik lingkup publik wajib mengelola, memproses, dan menyimpan sistem dan data elektronik di wilayah Indonesia, kecuali teknologi penyimpanannya tidak tersedia di dalam negeri | Database dan berkas berisi data pribadi atau dokumen terbatas tetap di hosting; Google Drive untuk kategori umum dengan keputusan pimpinan; seluruh berkas Drive disalin ke NAS Synology kantor di Indonesia; disk S3 di pusat data Indonesia sebagai alternatif |
| UU 27/2022 Pasal 56 (transfer data pribadi ke luar negeri) | Transfer data pribadi ke luar wilayah hukum Indonesia wajib memenuhi syarat pelindungan yang setara, pengaman yang memadai, atau persetujuan subjek data | AI hanya menerima agregat dan kode samaran, sehingga tidak ada data pribadi yang dikirim ke penyedia AI; Gemini hanya tingkat berbayar |

Konfirmasi instansi (7 Desember 2026): kementerian tidak mewajibkan permohonan pertimbangan maupun penempatan di pusat data nasional untuk hub ini, dan belum ada kontak CSIRT sektoral. Karena itu staf IT ditunjuk sebagai penanggung jawab insiden internal, dan prosedur insiden mencatat kanal pelaporan ke kementerian induk dan BSSN.

Catatan domain: hub memakai `bpdasbarito.or.id`. Aturan lama Permenkominfo 5/2015 tentang registrar domain instansi penyelenggara negara sudah dicabut oleh Permenkomdigi 5/2025, dan domain `.go.id` didaftarkan lewat [domain.go.id](https://domain.go.id/file-landing/Standar%20Pelayanan%20Nama%20Domain%20Pemerintah%202025.pdf) dengan biaya Rp50.000 per tahun. Domain `.or.id` tidak menghalangi pembangunan, tetapi bila kelak instansi memakai alamat `.go.id`, cukup ubah `APP_URL` dan subdomain karena seluruh alamat diatur lewat konfigurasi.

### Matriks kepatuhan SPBE dan tindak lanjut

Matriks ini memeriksa rancangan terhadap setiap regulasi SPBE, keamanan siber, data, dan kearsipan yang berlaku per 8 Desember 2026. BPDAS Barito berada di bawah Kementerian Kehutanan, sehingga aturan kearsipan dan tata naskah dinas mengikuti kementerian tersebut. Status Dirancang berarti sudah tertuang di dokumen ini; Tindakan berarti ada langkah administratif di luar kode.

| No | Regulasi | Kewajiban pokok | Pemenuhan di Barito Hub | Status | Kapan |
| --- | --- | --- | --- | --- | --- |
| 1 | Perpres 95/2018 tentang SPBE | Aplikasi SPBE dibangun sesuai standar, aman, diaudit, dan dipantau | Aplikasi Khusus dengan SDLC Permenkomdigi 6/2025, kontrol BSSN, audit, evaluasi semesteran | Dirancang | Seluruh fase |
| 2 | Perpres 132/2022 tentang Arsitektur SPBE Nasional | Aplikasi selaras dengan Arsitektur SPBE instansi | Hub dicatat sebagai aplikasi pendukung layanan internal dalam Arsitektur SPBE Kementerian Kehutanan. Belum ada kontak unit pengelola SPBE, sehingga pencatatan dan pendaftaran diajukan lewat surat dinas BPDAS Barito ke kementerian | Tindakan | Fase 0 |
| 3 | Perpres 82/2023 tentang Transformasi Digital dan Keterpaduan Layanan Digital Nasional | Keterpaduan dan interoperabilitas; aplikasi prioritas (minimal 200.000 pengguna) dikoordinasikan nasional | Hub bukan aplikasi prioritas (pengguna internal di bawah 500); prinsip keterpaduan dipenuhi karena hub hanya menautkan aplikasi yang ada dan tidak menduplikasinya | Tidak berlaku langsung, prinsip dipenuhi | Tidak perlu tindakan |
| 4 | Perpres 39/2019 tentang Satu Data Indonesia | Standar data, metadata, kode referensi, interoperabilitas | Kode referensi resmi disimpan (kode barang, NUP, kode klasifikasi arsip); kamus data seluruh tabel di docs/data; API katalog read-only (konsep) | Dirancang | S0 (kamus data), konsep (API) |
| 5 | PP 71/2019 tentang Penyelenggaraan Sistem dan Transaksi Elektronik | Pendaftaran penyelenggara sistem elektronik lingkup publik (Pasal 6); data disimpan di Indonesia (Pasal 20); keandalan dan keamanan | Database dan berkas di server Rumahweb di Indonesia, salinan di NAS kantor; Google Drive hanya untuk berkas umum dan hanya bila konsep dibangun; hub didaftarkan sebelum dipakai pegawai | Dirancang dan Tindakan (pendaftaran) | Fase 4, sebelum rilis |
| 6 | Permenkomdigi 6/2025 tentang Standar Teknis dan Prosedur Pembangunan Aplikasi SPBE | Tujuh tahap SDLC, uji kelaikan, evaluasi dua kali setahun, kode sumber terbuka, penyimpanan kode dan dokumentasi, pendaftaran di Repositori Aplikasi SPBE, cegah duplikasi | Seluruhnya dipetakan di bagian Metodologi dan Kepatuhan | Dirancang dan Tindakan (pendaftaran) | Fase 4 |
| 7 | PermenPANRB 5/2020 tentang Pedoman Manajemen Risiko SPBE | Register risiko SPBE dengan kategori, kemungkinan, dampak, besaran risiko, dan rencana penanganan | Tabel Risiko di dokumen ini diformat ulang menjadi register risiko SPBE lengkap dan ditinjau tiap semester | Tindakan | Fase 0, lalu per semester |
| 8 | PermenPANRB 59/2020 dan Pedoman MenPANRB 3/2024 tentang Pemantauan dan Evaluasi SPBE | Bukti dukung untuk evaluasi indeks SPBE | Dokumen rancangan, SK penetapan aplikasi, laporan uji kelaikan, laporan audit, laporan evaluasi semesteran, dan statistik pemakaian dari hub diserahkan ke unit pengelola SPBE kementerian | Dirancang | Per evaluasi |
| 9 | Peraturan BSSN 4/2021 tentang Manajemen Keamanan Informasi dan Standar Teknis Keamanan SPBE | 13 kategori kontrol keamanan aplikasi berbasis web | Dipetakan satu per satu di tabel kontrol keamanan dan diuji di S3 | Dirancang | S0 sampai S3 |
| 10 | Peraturan BSSN 8/2024 tentang Audit Keamanan SPBE | Audit keamanan Aplikasi Khusus minimal dua tahun sekali | Log audit, dokumentasi konfigurasi, dan laporan uji disiapkan; audit pertama dijadwalkan setelah rilis | Tindakan | Tahun pertama setelah rilis |
| 11 | Peraturan BSSN 1/2024 tentang Pengelolaan Insiden Siber | Rencana tanggap insiden, pelaporan, simulasi minimal dua tahun sekali | Prosedur insiden, staf IT sebagai penanggung jawab, pelaporan ke kementerian dan BSSN, simulasi terjadwal | Dirancang | Fase 4, lalu dua tahunan |
| 12 | Perpres 47/2023 tentang Strategi Keamanan Siber Nasional | Kerangka keamanan siber nasional | Rujukan kebijakan keamanan instansi | Dirancang | Tidak perlu tindakan |
| 13 | UU 27/2022 tentang Pelindungan Data Pribadi dan PP 33/2026 | Dasar pemrosesan, minimisasi, keamanan, rekaman kegiatan pemrosesan, penilaian dampak untuk pemrosesan berisiko tinggi, pemberitahuan kegagalan pelindungan, batas transfer ke luar negeri | Data pegawai minimum; IP di-hash; kebijakan privasi; retensi log; tidak ada data pribadi ke Google Drive atau AI; rekaman kegiatan pemrosesan disusun; penilaian dampak singkat dibuat walau risikonya rendah | Dirancang dan Tindakan (dokumen PDP) | Fase 3, sebelum 16 Januari 2027 |
| 14 | Permenhut 4/2026 tentang Penyelenggaraan Kearsipan Kementerian Kehutanan | Kode klasifikasi arsip (Lampiran II) menjadi dasar penomoran naskah dinas; pengelolaan arsip dinamis | Tabel klasifikasi Persuratan memakai kode resmi Lampiran II (misal KEU.01.03) dan diisi dari lampiran; format nomor mengikuti tata naskah dinas Kementerian Kehutanan; berkas surat keluar dikelola di SRIKANDI, hub hanya register nomor | Dirancang | S4 dan S5 |
| 15 | Permenkomdigi 5/2025 tentang nama domain instansi | Pengelolaan nama domain instansi penyelenggara negara | Hub memakai bpdasbarito.or.id; seluruh alamat diatur lewat konfigurasi sehingga mudah pindah ke .go.id bila diminta | Dirancang | Bila diminta |

Dengan matriks ini, tidak ada kewajiban SPBE yang belum punya pemenuhan. Sisanya adalah tindakan administratif: pencatatan di Arsitektur SPBE, register risiko, pendaftaran sistem elektronik dan Repositori Aplikasi SPBE, dokumen PDP, dan audit keamanan.

## Risiko

| Risiko | Kemungkinan | Mitigasi |
| --- | --- | --- |
| WordPress di akun cPanel yang sama disusupi dan file hub ikut terbaca | Sedang | Pengerasan WordPress mingguan, user database terpisah, `.env` di luar `public_html`, rencana pindah ke akun terpisah |
| Hosting swasta tidak sesuai arahan pusat data nasional | Sedang | Saat ini tidak diwajibkan kementerian; aplikasi tetap dibuat portabel bila kebijakan berubah |
| Pegawai yang sudah pindah masih bisa login dengan Gmail pribadinya | Sedang | Nonaktifkan akun saat mutasi; tinjauan daftar pengguna tiap 3 bulan |
| Pembatasan jaringan kantor dilewati dengan membuka URL aplikasi langsung | Tinggi untuk aplikasi publik | Pasang pembatasan juga di aplikasi tujuan atau firewall-nya; URL tidak dicetak di katalog |
| Kantor tidak punya IP statis sehingga IP publik berubah-ubah | Sedang | DDNS di router kantor dibaca otomatis tiap 5 menit; bila ISP memakai CGNAT, pakai IP statis atau VPN kantor |
| Modul Persuratan dan BMN dinilai menduplikasi aplikasi nasional (SRIKANDI, SIMAN, SAKTI) | Sedang | Cakupan dibatasi sesuai bagian Keputusan modul dan Pasal 39 Permenkomdigi 6/2025; kode barang dan NUP disimpan agar cocok dengan data nasional; surat masuk tetap di SRIKANDI |
| Data layanan dan operator tidak lengkap | Tinggi | Formulir inventarisasi ke tiap operator di Fase 0 |
| Pengembang tunggal berhalangan | Sedang | Dokumentasi, ADR, dan akses repositori minimal 2 orang staf IT |
| Nomor surat keluar ganda atau loncat | Rendah | Penguncian baris di surat\_counters, indeks unik full\_number, nomor batal tidak dipakai ulang, tes konkurensi di CI |
| Modul membesar dan mengganggu stabilitas hub | Rendah | Batas modul dijaga tes arsitektur; modul bisa dimatikan lewat config/modules.php atau dipecah menjadi aplikasi sendiri dengan SSO |
| Berkas di Google Drive dinilai melanggar kewajiban data di Indonesia | Sedang | Kategori sensitif tetap lokal; keputusan pimpinan untuk kategori lain; ganti disk ke S3 Indonesia tanpa ubah kode |
| Token Google Drive kedaluwarsa atau kuota penuh sehingga unggahan gagal | Sedang | Aplikasi OAuth berstatus In production; berkas lokal dipertahankan sampai unggah berhasil; peringatan kuota dan unggah gagal di Pemantauan |
| AI memberi kesimpulan keliru atau biaya API membengkak | Sedang | AI hanya memberi saran yang ditinjau manusia; jawaban menyertakan angka sumber dari tool; batas biaya bulanan dan log ai\_requests |
| Tabel app\_events membesar dan memperlambat hosting | Rendah | Indeks yang tepat, rekap harian, pembersihan data mentah setelah 12 bulan |
| NAS kantor diserang bila dibuka ke internet | Rendah | NAS hanya menarik data (rsync keluar dan Cloud Sync), tanpa port forwarding atau QuickConnect; kunci SSH khusus; DSM dan paket diperbarui rutin |

## Riwayat revisi

| Versi | Tanggal | Perubahan |
| --- | --- | --- |
| 1.4 | 8 Desember 2026 | Versi final untuk review: pemakaian lintas seksi, tahapan pengembangan v1.0 sampai v1.3 |
| 1.5 | 11 Desember 2026 | Menyesuaikan Model data dengan hasil S0 sampai S3 dan keputusan S4 Persuratan: `click_stats_daily.unit_id` untuk statistik per seksi, tabel `daily_rollups`, kolom Google Drive di `stored_files` ditunda ke Tahap 5, baris `app_events` hanya dihapus `hub:prune-logs` setelah harinya direkap (ADR 0004), backup berkas harian bersama database dan disimpan 30 hari, berkas yatim dibersihkan setelah 24 jam. Persuratan: tabel jenis naskah, urutan nomor per jenis naskah dan tahun tanggal surat, `{jenis}` wajib di pola nomor, versi template di tabel sendiri (ADR 0005) |
| 1.6 | 12 Desember 2026 | S6 BMN: kode inventaris untuk label QR, foto lewat `stored_files`, satu pinjaman dan satu perbaikan terbuka per barang (kolom generated berindeks unik), barang rusak berat tidak bisa dipinjam, pemetaan tahap perbaikan ke status barang (ADR 0006) |
| 1.7 | 12 Desember 2026 | S8a: pimpinan di `/admin` dengan menu terbatas dan TOTP, cakupan unit lewat `UnitScope`, kontrak `UnitReportSource` per modul, tabel `monthly_reports` dan laporan bulanan XLSX terbatas tiap tanggal 1 pukul 07.00 WITA; S8 dipecah menjadi S8a dan S8b (favorit, usulan layanan, cek status) (ADR 0007) |

## Pertanyaan terbuka

- [ ] Apakah koneksi internet kantor memakai CGNAT, dan apakah router kantor mendukung DDNS (misal MikroTik IP Cloud)?
- [ ] Daftar nama dan email Google staf penanggung jawab untuk tiap layanan.
- [ ] Alamat dan nama sistem yang sudah ada untuk Keuangan, Kepegawaian, Pengadaan Barang dan Jasa, Klinik RHL, dan layanan lain.
- [ ] Kebutuhan lokal apa saja yang harus dipenuhi Persuratan dan BMN dan tidak dipenuhi aplikasi nasional (bahan analisis kebutuhan di Fase 0; rancangan modulnya sudah ada di dokumen ini).
- [ ] Format nomor surat keluar yang berlaku (urutan bagian, kode unit, reset tahunan) dan daftar kode klasifikasi arsip yang dipakai.
- [ ] Kategori awal barang BMN, daftar lokasi (gedung dan ruang), dan apakah ada data barang yang perlu diimpor dari Excel.
- [ ] Daftar template surat awal beserta versi terbarunya.
- [ ] Kode jenis naskah final (bawaan S, ND, ST, SK, BA, SE, KET, UND) dan isi `docs/data/klasifikasi-arsip.csv` dari Lampiran II Permenhut 4/2026 (staf TU).
- [ ] Format volume NAS Synology (Btrfs atau ext4), dicek di DSM: Storage Manager, lalu pilih volume. Menentukan cara penyimpanan versi backup.
- [ ] Keputusan pimpinan tentang kategori berkas yang boleh disimpan di Google Drive (terutama arsip surat keluar).
- [ ] Penyedia AI yang dipilih (Claude atau Gemini) dan batas biaya API per bulan.

## Sumber

- [Permenkomdigi 6/2025, JDIH Komdigi](https://jdih.komdigi.go.id/produk_hukum/unduh/id/963/t/peraturan+menteri+komunikasi+dan+digital+nomor+6+tahun+2025)
- [Peraturan BSSN 4/2021, peraturan.go.id](https://peraturan.go.id/files/bn541-2021.pdf)
- [Peraturan BSSN 8/2024, peraturan.go.id](https://peraturan.go.id/filespengundangan/peraturan-bssn-no-8-tahun-2024.pdf)
- [Peraturan BSSN 1/2024, peraturan.go.id](https://www.peraturan.go.id/files/peraturan-bssn-no-1-tahun-2024.pdf)
- [Perpres 47/2023, peraturan.go.id](https://peraturan.go.id/files/perpres-no-47-tahun-2023.pdf)
- [PP 33/2026 berlaku Januari 2027, Katadata](https://katadata.co.id/finansial/makro/6a9979b7c5745/pp-pelindungan-data-pribadi-berlaku-januari-2027-ini-aturan-baru-data-anak)
- [Rilis Laravel 13](https://laravel.com/docs/13.x/releases)
- [PP 71/2019, peraturan.go.id](https://peraturan.go.id/files/LN185-PP71.pdf)
- [Perpres 82/2023, JDIH Kemenkeu](https://jdih.kemenkeu.go.id/download/bee40d26-52fb-4c69-ae8b-d63fc0413ffa/2023perpres082.pdf)
- [Permenhut 4/2026 tentang Penyelenggaraan Kearsipan, peraturan.go.id](https://www.peraturan.go.id/files/permenhut-no-4-tahun-2026.pdf)
- [PermenPANRB 5/2020 tentang Manajemen Risiko SPBE, peraturan.go.id](https://peraturan.go.id/files/bn261-2020.pdf)
- [Pedoman MenPANRB 3/2024 tentang Pemantauan dan Evaluasi SPBE, JDIH Kemenko Infrastruktur](https://jdih.kemenkoinfra.go.id/en/pedoman-menteri-panrb-no-3-tahun-2024)
