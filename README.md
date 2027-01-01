# KostKu

Aplikasi manajemen untuk **satu lokasi kost khusus putri** dengan sistem sewa bulanan.

## Teknologi
- PHP 8.1+
- MySQL / MariaDB
- PDO dan prepared statements
- HTML, CSS, JavaScript

## Menjalankan secara lokal dengan XAMPP
1. Salin/clone repository ini ke `C:\xampp\htdocs\kostku`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka phpMyAdmin, lalu impor `database/schema.sql`.
4. Periksa `config/database.php`. Default XAMPP: host `127.0.0.1`, database `kostku`, user `root`, password kosong.
5. Buat akun pemilik pertama melalui Command Prompt:
   `C:\xampp\php\php.exe C:\xampp\htdocs\kostku\scripts\create-owner.php "Nama Pemilik" email@contoh.com 08xxxxxxxxxx`
   Masukkan kata sandi saat diminta (minimal 12 karakter).
6. Buka `http://localhost/kostku/` untuk halaman calon penyewa atau `http://localhost/kostku/login.php` untuk masuk.

## Fitur yang tersedia
### Halaman publik
- Informasi KostKu khusus putri, kamar tersedia, harga bulanan, dan formulir pengajuan sewa.

### Akun dan dashboard (Tahap 2)
- Login terpusat untuk pemilik dan penyewa.
- Password disimpan dengan `password_hash` dan diverifikasi dengan `password_verify`.
- Session ID diperbarui setelah login; logout memakai POST dan CSRF.
- Dashboard pemilik: ringkasan kamar, penyewa aktif, pengajuan, dan tagihan.
- Dashboard penyewa: informasi kontrak aktif dan riwayat pembayaran.
- Pembuatan pemilik pertama hanya melalui CLI; tidak ada password bawaan atau pendaftaran pemilik publik.

## Tahap berikutnya
Pengelolaan kamar, persetujuan pengajuan menjadi kontrak, pembuatan tagihan bulanan, unggah bukti transfer, dan verifikasi pembayaran. Akun penyewa dibuat oleh pemilik saat aktivasi sewa, bukan melalui pendaftaran publik.

## Keamanan sebelum deployment
Gunakan HTTPS, kredensial database khusus, backup berkala, validasi upload, dan konfigurasi server produksi yang aman. Jangan unggah kredensial atau kata sandi.
