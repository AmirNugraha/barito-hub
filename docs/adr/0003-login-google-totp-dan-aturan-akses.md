# ADR 0003: Login Google, langkah TOTP sendiri, akun darurat, dan hasil pemeriksaan akses

- Status: Diterima
- Tanggal: 10 Desember 2026
- Sprint: S2 Login dan akses (Tahap 1, v1.0)
- Acuan: `docs/RANCANGAN-TEKNIS.md` v1.4, bagian Login dan keamanan, Model data, AC02–AC05, AC07, AC14, AC17
- Menggantikan sebagian: [ADR 0002](0002-katalog-tanpa-url-dan-placeholder-go.md) keputusan 3 (placeholder `/go`)

## Konteks

S2 mengganti placeholder `/go` dari S1 dengan pemeriksaan akses sungguhan, dan menambahkan login pegawai lewat Google. Ada lima hal yang tidak dijawab tuntas oleh dokumen rancangan atau yang bertabrakan dengan cara kerja paket:

1. Tantangan TOTP di Filament v5 (`MultiFactorChallenge`) melekat pada halaman login sandi Filament (`Filament\Auth\Pages\Login::authenticate`). Pegawai masuk lewat Google, bukan form sandi, sehingga tantangan bawaan itu tidak pernah terpanggil.
2. Rancangan meminta satu administrator darurat bersandi (minimal 12 karakter) bila Google tidak dapat diakses, tetapi tidak menyebut di mana akun itu masuk. Login sandi Filament harus dimatikan agar pegawai tidak punya jalan masuk kedua.
3. Model data v1.4 memberi `click_logs.result` lima nilai. AC17 meminta penolakan karena seksi tercatat dengan alasan yang jelas, dan aplikasi yang nonaktif atau terhapus perlu ditangani tanpa 404 yang membingungkan.
4. `login_logs` perlu cukup informasi untuk melacak percobaan berulang, tetapi data pegawai harus seminimal mungkin.
5. Pengaturan > Login di rancangan punya sakelar 2FA, padahal CLAUDE.md dan AC07 mewajibkan TOTP untuk administrator dan operator.

## Keputusan

### 1. Langkah TOTP dibuat sendiri dengan verifikator Filament

- Setelah identitas diterima (Google atau akun darurat), `CompleteLogin` memeriksa apakah pengguna sudah punya TOTP.
  - Bila ya, pengguna **belum** dimasukkan. Penanda `hub.mfa.pending` (id pengguna, cara login, kedaluwarsa 5 menit) disimpan di sesi, lalu pengguna diarahkan ke `/masuk/verifikasi`.
  - Bila tidak, pengguna langsung masuk.
- `/masuk/verifikasi` memakai `AppAuthentication::verifyCode(..., shouldPreventCodeReuse: true)` dan `verifyRecoveryCode()` milik Filament. Algoritma, jendela waktu, pencegahan pemakaian ulang, dan kode pemulihan tetap dari Filament; yang dibuat sendiri hanya halaman dan alurnya.
- Pemaksaan setup tetap fitur Filament: `multiFactorAuthentication([AppAuthentication::make()->recoverable()], isRequired: true)`. Administrator atau operator tanpa TOTP diarahkan ke `/admin/multi-factor-authentication/set-up` dan tidak bisa memakai panel sebelum mengaktifkannya.
- Administrator bisa **Reset 2FA** pengguna lain (event `user.mfa_reset`); pengguna itu wajib setup ulang saat membuka panel berikutnya.

### 2. Akun darurat di `/masuk/darurat`

- Login sandi Filament (`->login()`) dihapus dari panel. Semua tamu yang membuka `/admin` diarahkan ke `/masuk`.
- `/masuk/darurat` tidak ditautkan dari halaman mana pun. Hanya akun bertanda `users.is_emergency_admin` yang juga administrator aktif yang diterima; administrator biasa dengan sandi yang benar tetap ditolak.
- Setelah sandi lolos, akun darurat melewati langkah TOTP yang sama.
- Akun dibuat atau direset dengan `php artisan hub:emergency-admin {email}`. Sandi acak 20 karakter (huruf besar dan kecil, angka, simbol) ditampilkan sekali. Hanya satu akun darurat; menggantinya butuh `--replace`.
- Lokal: `AdminUserSeeder` menandai admin lokal sebagai akun darurat, karena lokal tidak punya OAuth Google.

### 3. Dua nilai tambahan `click_logs.result`

- `unit_denied`: ditolak karena seksi pengguna tidak termasuk `allowed_units` (AC17). Tanpa nilai ini, penolakan seksi tercampur dengan `role_denied`.
- `unavailable`: aplikasi atau layanannya nonaktif atau terhapus. Pengguna melihat "Layanan sedang tidak tersedia" dan klik tetap tercatat. Slug yang tidak pernah ada tetap 404 dan tidak dicatat.
- Urutan pemeriksaan didaftarkan di `HubServiceProvider::ACCESS_RULES`: login → terdaftar/aktif → peran → seksi → jaringan kantor. Tamu yang membuka aplikasi wajib login selalu diminta login lebih dulu, walau aplikasinya juga khusus kantor.

### 4. `login_logs` menyimpan email tersamar dan hash

- `email_masked` (`bu***@gmail.com`) untuk dibaca manusia, `email_hash` (HMAC-SHA256 dengan `APP_KEY`) untuk mencocokkan percobaan berulang. Email utuh tidak disimpan.
- `app_events` (`auth.login.failed`) hanya berisi `method`, `reason`, dan `email_hash`.

### 5. 2FA tampil terkunci di Pengaturan

Pengaturan > Login menampilkan sakelar 2FA dalam keadaan aktif dan nonaktif-ubah dengan keterangan "Wajib, tidak dapat dimatikan". Nilainya tidak disimpan di `settings`.

### Hal lain yang diputuskan saat implementasi

- **Rate limit login Google**: 5/menit per kombinasi IP dan sesi, ditambah 30/menit per IP. Pegawai kantor berbagi satu IP publik (NAT), sehingga 5/menit per IP saja bisa mengunci banyak orang di pagi hari. Batas per IP mencegah pembatasan dilewati dengan membuang cookie. Login sandi darurat dan `/masuk/verifikasi` tetap 5/menit per IP. `/go` 60/menit per pengguna (tamu: per IP).
- **Tipe array di kelas Settings** ditulis di `@phpstan-var`, bukan `@var`: spatie/laravel-settings membaca `@var` untuk menentukan cast dan gagal mengurai array shape.

## Akibat

- `/go` kini memeriksa akses penuh; `application.open_requested` dari S1 tidak dipakai lagi dan diganti `access.allowed` / `access.denied`.
- Ada dua jalan masuk: Google untuk semua pegawai, dan `/masuk/darurat` untuk satu akun. Keduanya bertemu di langkah TOTP yang sama, sehingga kebijakan 2FA hanya ditulis sekali.
- Bila Filament mengubah API `AppAuthentication`, `VerifyTwoFactorLogin` perlu disesuaikan. Tes AC07 akan mendeteksinya.
- Dokumen rancangan v1.4 perlu diperbarui pada versi berikutnya: nilai `click_logs.result`, kolom `users.is_emergency_admin`, kolom `login_logs.email_masked`/`email_hash`, dan rute `/masuk/darurat` serta `/masuk/verifikasi`.

## Alternatif yang ditolak

- **Mengaktifkan login sandi Filament untuk akun darurat.** Membuka form sandi untuk semua email di `/admin/login` dan membuat dua alur MFA yang berbeda.
- **Memanggil halaman tantangan Filament setelah Google.** Halaman itu bergantung pada state Livewire dari `Login::authenticate`; memaksanya berarti bergantung pada detail internal paket.
- **Memetakan penolakan seksi ke `role_denied`.** Statistik per seksi (AC17) tidak bisa membedakan penolakan peran dan seksi.
- **Menyimpan email utuh di `login_logs`.** Bertentangan dengan prinsip data pegawai seminimal mungkin; hash sudah cukup untuk pelacakan.
