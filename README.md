# KostKu

Aplikasi manajemen untuk **satu lokasi kost khusus putri** dengan sistem pembayaran sewa per enam bulan (2 kali dalam setahun).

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

### Akun dan dashboard
- Login terpusat untuk pemilik dan penyewa.
- Password disimpan dengan `password_hash` dan diverifikasi dengan `password_verify`.
- Session ID diperbarui setelah login; logout memakai POST dan CSRF.
- Dashboard pemilik: ringkasan kamar, penyewa aktif, pengajuan, dan tagihan.
- Dashboard penyewa: informasi kontrak aktif dan riwayat pembayaran.
- Pembuatan pemilik pertama hanya melalui CLI; tidak ada password bawaan atau pendaftaran pemilik publik.

### Fitur operasional
- Pemilik dapat menambah dan mengubah kamar, harga, fasilitas, dan status kamar.
- Pemilik dapat meninjau pengajuan, menghubungi/menolak, atau menyetujui pengajuan untuk mengaktifkan akun penyewa dan kontrak.
- Aktivasi penyewa mengunci kamar yang dipilih dan menggunakan kata sandi awal yang ditentukan pemilik (minimal 12 karakter).
- Tagihan sewa mencakup **6 bulan** dengan nominal harga sewa bulanan dikali enam.
- Penjadwal CLI `scripts/generate-bills.php` memeriksa kontrak aktif dan membuat tagihan saat periode enam bulanan dimulai. Periode unik per kontrak sehingga aman dijalankan berulang kali tanpa tagihan ganda.
- Pemilik memverifikasi pembayaran dan menandai lunas atau menolak.
- Penyewa dapat memilih pembayaran tunai atau transfer bank.

## Mengaktifkan tagihan otomatis di Windows
Impor migrasi `database/migrations/2027_01_01_add_billing_end.sql` hanya jika database KostKu sudah dibuat dari versi sebelumnya. Jika instalasi baru, impor `database/schema.sql` saja.

Agar tagihan benar-benar dibuat otomatis, buat tugas harian di **Windows Task Scheduler**:
1. Buka Task Scheduler → Create Basic Task.
2. Nama: `KostKu - Generate Tagihan 6 Bulanan`.
3. Trigger: Daily, misalnya pukul 00:05.
4. Action: Start a program.
5. Program: `C:\xampp\php\php.exe`.
6. Arguments: `C:\xampp\htdocs\kostku\scripts\generate-bills.php`.
7. Selesaikan wizard. Pastikan MySQL/XAMPP aktif ketika tugas berjalan.

Uji manual melalui Command Prompt:
```bat
C:\xampp\php\php.exe C:\xampp\htdocs\kostku\scripts\generate-bills.php
```
Jalankan ulang untuk memastikan tagihan yang sama tidak dibuat dua kali.

## Pengembangan lanjutan
Unggah bukti transfer, pengaturan rekening/QR, pengingat jatuh tempo, laporan keuangan, akhir kontrak dan pengosongan kamar, serta pengujian menyeluruh di XAMPP.

## Keamanan sebelum deployment
Gunakan HTTPS, kredensial database khusus, backup berkala, validasi upload, dan konfigurasi server produksi yang aman. Jangan unggah kredensial atau kata sandi.
