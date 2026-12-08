# Invitation Builder Update

## Perubahan
- Menambahkan kolom `template_snapshot` pada `wedding_invitations` melalui migration baru.
- Saat undangan dibuat dari template, schema template disalin ke snapshot milik undangan.
- Editor user sekarang membaca blok dari snapshot dan tidak menyediakan kontrol untuk menambah, menghapus, atau mengurutkan blok.
- Izin edit teks, penggantian media, perubahan warna, dan perataan disimpan pada masing-masing blok.
- `InvitationController::update()` memeriksa izin dari snapshot server, bukan mempercayai izin yang dikirim browser.
- Halaman publik merender blok template, bukan selalu memaksakan desain hero generik.
- Menambahkan `public/assets/js/cms-editor.js` dan `public/assets/css/cms-editor.css` yang sebelumnya direferensikan oleh editor Master tetapi tidak tersedia dalam arsip.
- Memperbaiki pembacaan `style.align` agar tidak menghasilkan `Undefined array key "align"`.

## Cara menerapkan
1. Gabungkan isi arsip ini ke root project Laravel Anda.
2. Jalankan `php artisan migrate` untuk menambahkan kolom snapshot.
3. Buka Admin Master, edit/simpan template, lalu buat undangan baru untuk menguji snapshot dan hak akses.

## Catatan tentang arsip sumber
Arsip yang diberikan tidak menyertakan beberapa file root Laravel seperti `artisan`, `composer.json`, direktori `config`, dan `public/index.php`. Karena itu arsip hasil ini berisi seluruh isi arsip sumber yang tersedia beserta perubahan, tetapi bukan salinan Laravel mandiri yang dapat dijalankan tanpa file project lengkap tersebut.

## Batasan tahap ini
Builder saat ini memperluas editor blok yang sudah ada. Library berisi tipe blok dasar (heading, text, image, gallery, audio, video, file, button, quote, divider, spacer, columns, countdown, HTML). Builder bersarang penuh seperti Gutenberg/Elementor (container/section dengan child tree, breakpoint CSS lanjutan, animasi visual, modal builder, dan kontrol izin tambah/hapus/duplikasi/reorder per section) belum diimplementasikan pada tahap ini.
