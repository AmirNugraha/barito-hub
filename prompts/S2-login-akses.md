# Prompt S2: Login Google, aturan akses, dan Pengaturan (Tahap 1, v1.0)

Baca `CLAUDE.md` dan bagian berikut dari `docs/RANCANGAN-TEKNIS.md`:
- Login, aturan akses, dan keamanan (seluruhnya, termasuk "Mengenali jaringan kantor tanpa IP statis" dan "Menu Pengaturan")
- Arsitektur kode, contoh AccessRule
- Model data (click_logs, login_logs, settings)
- Halaman dan rute (/go, /masuk, /auth/google/callback, /akses-ditolak)
- Kriteria penerimaan AC02 sampai AC05, AC07, AC14, AC17

Susun rencana dulu.

## Tugas
1. Siapkan login Google dengan Socialite, scope `openid email profile`.
   - Hanya email yang terverifikasi, terdaftar, dan aktif yang diterima.
   - Simpan `google_id` saat login pertama, lalu cocokkan dengan ID itu di login berikutnya.
   - Penolakan dicatat di `login_logs` dan `app_events`.
   - Matikan halaman login bawaan Filament; semua login lewat `/masuk`.
   - Setelah login, pengguna kembali ke layanan yang tadi dituju.
2. Buat impor CSV pegawai (nama, NIP, email, kode unit) di panel admin, dengan validasi per baris dan laporan hasil impor.
3. Wajibkan TOTP (MFA Filament) untuk administrator dan operator sebelum mereka bisa memakai panel (AC07). Siapkan satu akun administrator darurat dengan kata sandi minimal 12 karakter.
4. Buat rangkaian `AccessRule`: LoginRequiredRule, RegisteredUserRule, RoleRule, UnitRule, OfficeNetworkRule, dirangkai `CheckServiceAccess`.
   - Aturan aplikasi menimpa aturan layanan bila `inherit_access` dimatikan (AC04).
   - Setiap aturan diuji sendiri.
5. Buat `/go/{slug}` dengan urutan: periksa akses, catat ke `click_logs` dan `app_events`, lalu redirect 302 atau tampilkan `/akses-ditolak` dengan alasan yang jelas (AC03).
   - Rate limit 60 per menit untuk `/go` dan 5 per menit untuk login.
6. Buat menu Pengaturan dengan spatie/laravel-settings, hanya untuk administrator: Jaringan kantor, Akses bawaan, Login, Data, Identitas (lihat tabel Menu Pengaturan).
   - Jaringan kantor diambil lewat interface `OfficeIpProvider` dengan dua implementasi: `ManualOfficeIpProvider` (daftar CIDR) dan `DdnsOfficeIpProvider` (resolve nama host tiap 5 menit lewat scheduler).
   - Sediakan tombol "Tambahkan IP saya saat ini" dengan masa berlaku (AC05).
7. Tampilkan statistik dasar di dashboard `/admin`: klik per layanan, sumber, hasil, dan seksi, bisa disaring per seksi (AC17).
8. Pasang log audit (activitylog) untuk perubahan layanan, aplikasi, pengguna, unit, dan pengaturan.

## Batasan
- Kredensial Google (client ID dan secret) disimpan di `.env`, bukan di menu Pengaturan.
- Jangan membangun cek status aplikasi (F12); itu masuk Tahap 4.

## Selesai bila
- AC02 sampai AC05, AC07, AC14, dan AC17 punya tes yang lulus. Login Google diuji dengan Socialite yang dipalsukan (mock).
- CI hijau.

Akhiri sesi dengan ringkasan sesuai Definition of Done.
