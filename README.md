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

## Fitur
- Halaman publik kost khusus putri, informasi kamar dan pengajuan sewa.
- Login terpisah berbasis peran, dashboard pemilik dan penyewa.
- Manajemen kamar dan pengajuan sewa, aktivasi kontrak.
- Tagihan otomatis per enam bulan dengan nominal harga bulanan × 6.
- Pembayaran tunai atau transfer bank, unggah bukti transfer, dan verifikasi oleh pemilik.
- Pengaturan rekening bank dan nomor kontak melalui dashboard pemilik.
- Laporan keuangan dengan filter bulanan/tahunan, ringkasan uang masuk dan tagihan belum lunas, serta cetak atau simpan sebagai PDF melalui browser.
- Notifikasi otomatis melalui WhatsApp Business Platform Cloud API untuk pengajuan sewa, tagihan enam bulanan, pengajuan pembayaran, dan hasil verifikasi pembayaran.
- Log permintaan WhatsApp pada dashboard pemilik.
- Upload bukti dibatasi JPG/PNG/WEBP maksimal 2 MB dengan nama file acak.

## Pengaturan otomatis tagihan
Buat tugas harian Windows Task Scheduler untuk menjalankan:
- Program: `C:\xampp\php\php.exe`
- Arguments: `C:\xampp\htdocs\kostku\scripts\generate-bills.php`
- Jadwal: setiap hari, misalnya pukul 00:05.

## Pengaturan rekening
Login sebagai pemilik, buka menu **Pengaturan rekening**, lalu isi nama bank, nomor rekening, nama pemilik rekening, dan nomor WhatsApp.

## Integrasi WhatsApp otomatis
1. Siapkan WhatsApp Business Platform Cloud API melalui Meta for Developers.
2. Buat dan minta persetujuan template pesan yang dijelaskan pada `docs/whatsapp-setup.md`.
3. Impor `database/migrations/2027_01_01_create_whatsapp_message_logs.sql` satu kali melalui phpMyAdmin.
4. Atur environment variables server: `WHATSAPP_ACCESS_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_GRAPH_VERSION`, dan opsional `WHATSAPP_TEMPLATE_LANGUAGE`.
5. Aktifkan ekstensi PHP cURL dan restart Apache.
6. Isi nomor WhatsApp pemilik pada menu Pengaturan rekening. Minta persetujuan penyewa/calon penyewa untuk menerima notifikasi.
7. Pantau menu Log WhatsApp pada dashboard pemilik.

Detail isi template, konfigurasi Meta, dan pengujian ada di [docs/whatsapp-setup.md](docs/whatsapp-setup.md). Tanpa kredensial Meta, template disetujui, migrasi, dan nomor penerima yang benar, pesan tidak akan dikirim.

## Keamanan
Gunakan HTTPS dan kredensial database khusus pada server produksi. Backup database berkala. Folder bukti transfer dilindungi dari eksekusi skrip melalui `.htaccess`. Jangan unggah kredensial atau kata sandi.
