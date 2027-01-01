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
3. Buka phpMyAdmin, lalu impor `database/schema.sql`. Jika database sudah pernah dibuat sebelum fitur notifikasi ditambahkan, jalankan juga `database/migrations/2027_01_01_create_notifications.sql`.
4. Periksa `config/database.php`. Default XAMPP: host `127.0.0.1`, database `kostku`, user `root`, password kosong.
5. Buat akun pemilik pertama melalui Command Prompt:
   `C:\xampp\php\php.exe C:\xampp\htdocs\kostku\scripts\create-owner.php "Nama Pemilik" email@contoh.com 08xxxxxxxxxx`
   Masukkan kata sandi saat diminta (minimal 12 karakter).
6. Buka `http://localhost/kostku/` untuk halaman calon penyewa atau `http://localhost/kostku/login.php` untuk masuk.

## Fitur
- Halaman publik kost khusus putri, informasi kamar dan pengajuan sewa.
- Login terpisah berbasis peran, dashboard pemilik dan penyewa.
- Manajemen kamar, pengajuan sewa, aktivasi penyewa, dan pengelolaan kontrak (tanggal mulai/akhir, perpanjangan, serta riwayat kontrak).
- Penutupan kontrak otomatis setelah tanggal akhir terlewati melalui tugas harian, sekaligus mengubah kamar menjadi tersedia.
- Tagihan enam bulanan hanya dibuat untuk periode penuh yang masih tercakup dalam masa kontrak.
- Tagihan otomatis per enam bulan dengan nominal harga bulanan × 6.
- Pembayaran tunai atau transfer bank, unggah bukti transfer, dan verifikasi oleh pemilik.
- Pengaturan rekening bank dan nomor kontak melalui dashboard pemilik.
- Laporan keuangan dengan filter bulanan/tahunan, ringkasan uang masuk dan tagihan belum lunas, serta cetak atau simpan sebagai PDF melalui browser.
- Upload bukti dibatasi JPG/PNG/WEBP maksimal 2 MB dengan nama file acak.
- Pusat notifikasi dalam aplikasi untuk tagihan baru, pembayaran yang menunggu verifikasi, serta hasil verifikasi pembayaran; notifikasi dapat ditandai sudah dibaca.

## Notifikasi dalam aplikasi
Notifikasi muncul di menu **Notifikasi** pada dashboard pemilik dan penyewa. Sistem memberi pemberitahuan saat tagihan enam bulanan dibuat, saat penyewa mengirim konfirmasi pembayaran, dan setelah pemilik menyetujui atau menolak pembayaran. Notifikasi disimpan di database, dapat ditandai dibaca satu per satu atau sekaligus, dan tidak memerlukan layanan pesan eksternal.

## Pengaturan otomatis tagihan
Buat tugas harian Windows Task Scheduler untuk menjalankan:
- Program: `C:\xampp\php\php.exe`
- Arguments: `C:\xampp\htdocs\kostku\scripts\generate-bills.php`
- Jadwal: setiap hari, misalnya pukul 00:05.

## Pengaturan rekening
Login sebagai pemilik, buka menu **Pengaturan rekening**, lalu isi nama bank, nomor rekening, nama pemilik rekening, dan nomor kontak.

## Keamanan
Gunakan HTTPS dan kredensial database khusus pada server produksi. Backup database berkala. Folder bukti transfer dilindungi dari eksekusi skrip melalui `.htaccess`. Jangan unggah kredensial atau kata sandi.


## Keamanan dan backup database
- Sesi menggunakan strict mode, cookie HttpOnly dan SameSite=Lax; header keamanan dasar dikirim pada respons.
- Halaman dashboard dibatasi berdasarkan peran dan formulir yang memakai CSRF token diverifikasi di server.
- Folder bukti transfer tidak mengizinkan eksekusi file skrip dan directory listing dinonaktifkan.
- Pemilik dapat membuka menu **Backup database** untuk membuat dan mengunduh backup SQL, atau memulihkan database dari backup KostKu.
- Sebelum pemulihan, sistem membuat backup kondisi database saat itu. File pemulihan maksimal 20 MB dan harus berasal dari format backup KostKu.
- Folder backup default berada di luar direktori publik, yaitu `C:\xampp\htdocs\kostku-backups` pada instalasi XAMPP. Atur lokasi alternatif melalui environment variable `KOSTKU_BACKUP_DIR`.
- Simpan salinan backup secara berkala di media lain. Gunakan HTTPS dan akun database dengan hak akses minimum pada server produksi.



## Penyempurnaan tampilan dan responsivitas
- Navigasi halaman publik pada ponsel dapat digulir secara horizontal sehingga tautan Tentang, Pilihan Kamar, Login, dan Ajukan Sewa tetap dapat diakses.
- Navigasi dashboard pemilik menjadi bar menu horizontal yang tetap terlihat saat halaman digulir pada layar kecil.
- Kartu statistik menyesuaikan lebar layar; tabel memiliki area gulir horizontal agar kolom tidak terpotong.
- Formulir dan tombol memiliki ukuran sentuh yang lebih nyaman, serta indikator fokus keyboard yang lebih jelas.
- Tata letak halaman penyewa, kartu kamar, formulir, dan area header dirapikan untuk ponsel dan tablet.
- Preferensi reduced motion dihormati untuk membantu pengguna yang membatasi animasi.
- Identitas visual navy, ungu, dan cyan tetap dipertahankan.


## Pemeriksaan kesiapan sistem
- Pemilik dapat membuka menu **Kesiapan sistem** pada dashboard untuk memeriksa struktur tabel/kolom, akun pemilik aktif, konsistensi status kamar dan kontrak, data tagihan, serta izin folder upload dan backup.
- Pemeriksaan kesiapan bersifat baca-saja dan tidak menjalankan generator tagihan atau mengubah data.
- Pemeriksaan otomatis tidak menggantikan pengujian browser, Apache, MySQL, maupun Windows Task Scheduler.
- Checklist pengujian penerimaan setelah instalasi XAMPP tersedia di `docs/FINAL-QA-CHECKLIST.md`.
