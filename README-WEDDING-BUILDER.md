# Wedding Studio — fitur Wedding Invitation Builder

Paket ini menambahkan fondasi fitur undangan digital ke source Laravel yang diberikan.

## Fitur yang ditambahkan

- Role `user`, `admin`, dan `admin_master` serta status akun aktif/ditangguhkan/diblokir.
- Dashboard user untuk membuat dan mengelola undangan.
- Generator slug otomatis dari nama mempelai, misalnya `erik-nani`.
- Editor konten dan pengurutan section dengan drag-and-drop.
- Pilihan template gratis/premium.
- Dashboard Admin untuk pengguna, status akun, dan pengaturan paket.
- Dashboard Admin Master untuk membuat template visual berbasis section, mengurutkan section, mengatur kategori, status publikasi, dan status premium.
- Halaman undangan publik dan route subdomain.
- Paket awal Gratis (7 hari, 3 template) dan Premium (9 bulan, template premium).

## Penting: source ZIP asal tidak lengkap

ZIP yang diberikan hanya berisi sebagian source Laravel. Di dalam ZIP asal tidak terdapat `composer.json`, `composer.lock`, `package.json`, folder `vendor`, maupun file `.env`. Karena itu aplikasi belum dapat dijalankan atau dites end-to-end hanya dengan arsip tersebut. Gabungkan perubahan ini dengan root project Laravel lengkap yang digunakan untuk membuat ZIP awal, terutama manifest Composer dan dependensi aslinya.

## Instalasi setelah digabungkan ke project Laravel lengkap

1. Pastikan `.env` sudah dibuat dari `.env.example` dan sesuaikan koneksi MySQL.
2. Atur `INVITATION_DOMAIN` ke domain utama, misalnya `invitation.com`.
3. Jalankan `composer install` menggunakan `composer.json` asli project.
4. Jalankan `php artisan key:generate` jika APP_KEY belum ada.
5. Jalankan `php artisan migrate --seed`.
6. Jalankan `php artisan storage:link` jika menggunakan upload foto.
7. Jalankan aplikasi sesuai konfigurasi hosting.

## Membuat Admin Master pertama

Daftarkan akun melalui halaman register, lalu ubah role akun tersebut melalui database:

```sql
UPDATE users SET role = 'admin_master', status = 'active' WHERE email = 'email-admin-anda@example.com';
```

Role yang tersedia: `user`, `admin`, `admin_master`.

## Konfigurasi domain undangan

Agar `erik-nani.invitation.com` benar-benar mengarah ke aplikasi:

- Buat DNS wildcard `*.invitation.com` menuju IP/server aplikasi.
- Konfigurasikan virtual host/web server agar menerima wildcard subdomain dan meneruskannya ke public directory Laravel.
- Pasang sertifikat SSL wildcard untuk domain tersebut.
- Set `INVITATION_DOMAIN=invitation.com`.

Untuk pengembangan lokal, gunakan domain wildcard lokal seperti `*.invitation.test` atau gunakan route fallback `/i/erik-nani`.

## Catatan fungsional

- Pengaturan paket Admin memengaruhi undangan baru yang dibuat setelah paket diterapkan. Penyesuaian masa aktif undangan yang sudah terbit memerlukan kebijakan perpanjangan tersendiri.
- Admin dapat menetapkan paket ke pengguna melalui panel pengguna. Integrasi payment gateway belum disertakan; status langganan dapat dikelola Admin sampai payment provider ditentukan.
- Editor template saat ini menyimpan schema section (jenis, label, urutan, visibilitas). Komponen lanjutan seperti editor warna/font per-section, upload media, RSVP dengan database tamu, buku tamu, musik, amplop digital, dan analytics belum diimplementasikan.
- Aset gambar dan audio template perlu ditambahkan melalui sistem media/storage sebelum dipakai pada produksi.
