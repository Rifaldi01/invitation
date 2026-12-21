# Konfigurasi Gmail SMTP untuk Verifikasi Email SATYAINVITE

Fitur verifikasi email menggunakan Laravel Fortify dan Laravel Mail. Aplikasi sudah menyediakan route verifikasi dan halaman pemberitahuan; pengiriman email melalui Gmail memerlukan konfigurasi SMTP lokal.

## 1. Buat Google App Password

1. Aktifkan 2-Step Verification pada akun Google yang akan digunakan untuk mengirim email.
2. Buka halaman Google App Passwords: https://myaccount.google.com/apppasswords
3. Buat App Password untuk SATYAINVITE.
4. Simpan password tersebut secara privat. Jangan gunakan password login Gmail biasa.

Jika Google Workspace atau kebijakan akun tidak mengizinkan App Password, gunakan akun SMTP lain yang didukung.

## 2. Isi file .env lokal

Tambahkan atau sesuaikan nilai berikut di file .env pada server/local machine:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=alamatgmailanda@gmail.com
MAIL_PASSWORD=GOOGLE_APP_PASSWORD_16_DIGIT
MAIL_FROM_ADDRESS=alamatgmailanda@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

Ganti alamat dan password contoh dengan milik sendiri. Hilangkan spasi pada App Password jika Google menampilkannya dalam kelompok.

## 3. Bersihkan cache konfigurasi

Jalankan dari folder project:

```bash
php artisan optimize:clear
php artisan config:cache
```

## 4. Uji pengiriman

1. Pastikan koneksi internet server mengizinkan koneksi SMTP keluar melalui port 587.
2. Daftarkan akun baru menggunakan alamat email yang dapat diakses.
3. Buka inbox dan folder Spam/Promotions.
4. Klik tautan verifikasi.
5. Jika email tidak terkirim, periksa `storage/logs/laravel.log` dan pastikan App Password serta alamat pengirim benar.

## Keamanan

- Jangan commit file `.env`.
- Jangan menaruh App Password di source code, GitHub, screenshot, atau chat.
- Gunakan alamat Gmail yang memang disediakan untuk pengiriman email aplikasi.
