# Prompt S1: Katalog layanan dan panel admin (Tahap 1, v1.0)

Baca `CLAUDE.md` dan bagian berikut dari `docs/RANCANGAN-TEKNIS.md`:
- Kebutuhan fungsional (F01 sampai F05, F09, F11, F14, F22)
- Model data (services, applications, service_user, tags, announcements)
- Halaman dan rute (/, /layanan/{slug}, /tentang, /admin)
- Pedoman tampilan
- Kajian frontend
- Kriteria penerimaan AC01, AC06, AC08

Susun rencana dulu.

## Tugas
1. Buat migrasi dan model untuk services, applications, service_user, tags dan taggables, serta announcements, termasuk soft delete. Layanan punya kolom `owner_unit_id` dan `allowed_units`. Aturan akses cukup disimpan dulu; pemeriksaannya dibuat di S2.
2. Buat `ServiceSeeder` berisi enam layanan awal: Persuratan, Keuangan, Kepegawaian, Barang Milik Negara, Pengadaan Barang dan Jasa, Klinik Rehabilitasi DAS dan Reklamasi Hutan. Klinik RHL dimiliki unit RHL; Persuratan dan BMN dimiliki unit TU. Seeder harus idempotent.
3. Buat Action, DTO, dan Policy: CreateService, UpdateService, ReorderServices, dan sejenisnya untuk aplikasi dan pengumuman.
4. Buat resource Filament di `/admin`: Layanan (urutan drag-and-drop, aktif/nonaktif), Aplikasi per layanan, Pengguna (dengan unit dan peran), Unit kerja, penugasan Operator, dan Pengumuman. Operator layanan hanya melihat dan mengubah layanan yang ditugaskan kepadanya (AC06).
5. Buat sisi pengguna dengan Livewire 4 dan `wire:navigate`:
   - Beranda: grid kartu layanan dengan ikon gembok untuk layanan wajib login dan ikon gedung untuk layanan khusus kantor, banner pengumuman, pencarian instan dengan pintasan `/`, katalog di-cache 10 menit.
   - Halaman layanan `/layanan/{slug}` dengan tombol Buka yang mengarah ke `/go/{slug}`. Di sprint ini `/go` cukup berupa placeholder.
   - Halaman `/tentang`.
6. Pastikan URL aplikasi yang wajib login atau khusus kantor tidak tercetak di HTML (AC01).
7. Buat QR code PNG dan SVG untuk beranda dan setiap layanan dengan `?src=qr` (AC08), lewat interface `QrCodeGenerator` dan implementasi `ChillerlanQrCodeGenerator`.
8. Simpan parameter `?src=` di sesi, lalu catat kejadian katalog ke `app_events`.
9. Tampilan harus responsif, memakai Bahasa Indonesia, memenuhi kontras WCAG 2.1 AA, dan membuka tautan di tab baru dengan `rel="noopener noreferrer"`.

## Selesai bila
- AC01, AC06, dan AC08 punya tes yang lulus.
- Beranda tampil di `http://hub-barito.test`.
- CI hijau.

Akhiri sesi dengan ringkasan sesuai Definition of Done.
