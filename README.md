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

## Fitur operasional (Tahap 3)
- Pemilik dapat menambah dan mengubah kamar, harga, fasilitas, dan status kamar.
- Pemilik dapat meninjau pengajuan, menghubungi/menolak, atau menyetujui pengajuan untuk mengaktifkan akun penyewa dan kontrak.
- Aktivasi penyewa mengunci kamar yang dipilih dan menggunakan kata sandi awal yang ditentukan pemilik (minimal 12 karakter).
- Pemilik dapat membuat tagihan bulan berjalan untuk kontrak aktif; indeks unik mencegah tagihan ganda per kontrak per bulan.
- Penyewa dapat memilih pembayaran tunai atau transfer bank dan mengirim status pembayaran untuk ditindaklanjuti.
- Pemilik dapat memverifikasi pembayaran dan menandai lunas atau menolak.

## Pengembangan lanjutan
Unggah bukti transfer, pengaturan rekening/QR, pengingat jatuh tempo, laporan keuangan, akhir kontrak dan pengosongan kamar, serta pengujian menyeluruh di XAMPP.

## Keamanan sebelum deployment
Gunakan HTTPS, kredensial database khusus, backup berkala, validasi upload, dan konfigurasi server produksi yang aman. Jangan unggah kredensial atau kata sandi.
