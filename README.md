# KostKu

Aplikasi manajemen untuk **satu lokasi kost khusus putri**. Tahap pertama menyediakan halaman informasi publik dan formulir pengajuan sewa bulanan.

## Teknologi
- PHP 8.1+
- MySQL / MariaDB
- PDO dan prepared statements
- HTML, CSS, JavaScript

## Menjalankan secara lokal dengan XAMPP
1. Salin/clone repository ini ke `C:\xampp\htdocs\kostku`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka phpMyAdmin, lalu impor file `database/schema.sql`.
4. Periksa `config/database.php`. Default XAMPP: host `127.0.0.1`, database `kostku`, user `root`, password kosong.
5. Buka `http://localhost/kostku/`.

## Tahap 1 yang tersedia
- Halaman publik KostKu dengan informasi kost khusus putri.
- Daftar kamar yang tersedia dan harga sewa bulanan dari database.
- Formulir pengajuan sewa yang tersimpan di database.
- Skema awal untuk akun pemilik/penyewa, kamar, pengajuan, kontrak sewa, pembayaran tunai/transfer, dan pengaturan.

## Tahap berikutnya
Autentikasi akun pemilik dan penyewa, dashboard pemilik, pengelolaan kamar dan penyewa, tagihan bulanan, serta verifikasi pembayaran. Belum ada akun bawaan; akun pemilik pertama perlu dibuat melalui prosedur setup yang aman pada tahap autentikasi.

## Keamanan
Jangan unggah kredensial produksi. Sebelum deployment, gunakan HTTPS, kredensial database khusus, validasi upload, backup, dan konfigurasi server yang aman.
