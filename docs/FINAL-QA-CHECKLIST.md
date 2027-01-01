# KostKu — Checklist Pengujian Akhir

Checklist ini digunakan setelah seluruh file proyek disalin ke XAMPP. Jalankan pengujian pada database uji atau salinan backup terlebih dahulu. Jangan menguji pemulihan database pada data operasional tanpa salinan cadangan.

## 1. Persiapan instalasi
- [ ] Salin repository ke C:\xampp\htdocs\kostku.
- [ ] Jalankan Apache dan MySQL.
- [ ] Buat database kostku dan impor database/schema.sql untuk instalasi baru.
- [ ] Untuk database lama, pastikan migrasi 2027_01_01_add_billing_end.sql dan 2027_01_01_create_notifications.sql sudah dijalankan.
- [ ] Periksa pengaturan koneksi pada config/database.php atau environment variable.
- [ ] Buat akun pemilik menggunakan scripts/create-owner.php.
- [ ] Login pemilik dan buka menu Kesiapan sistem.

## 2. Halaman publik dan pengajuan
- [ ] Halaman utama terbuka tanpa error PHP.
- [ ] Daftar kamar hanya menampilkan kamar tersedia.
- [ ] Formulir menolak email/tanggal yang tidak valid.
- [ ] Pengajuan valid tersimpan dan muncul di dashboard pemilik.
- [ ] Token CSRF yang tidak valid ditolak.

## 3. Kamar, penyewa, dan kontrak
- [ ] Pemilik dapat menambah dan mengubah kamar.
- [ ] Nomor kamar duplikat ditolak.
- [ ] Pemilik dapat menghubungi/menolak pengajuan.
- [ ] Pengajuan yang disetujui membuat akun penyewa dan kontrak.
- [ ] Kamar yang disewa berubah menjadi terisi.
- [ ] Penyewa hanya dapat melihat data miliknya sendiri.
- [ ] Perubahan dan pengakhiran kontrak memperbarui status kamar dengan benar.
- [ ] Riwayat pembayaran tetap tersedia setelah kontrak berakhir.

## 4. Tagihan enam bulanan
- [ ] Jalankan scripts/generate-bills.php melalui PHP CLI.
- [ ] Tagihan mencakup enam bulan penuh dan bernilai harga bulanan × 6.
- [ ] Menjalankan generator berulang tidak membuat tagihan ganda.
- [ ] Kontrak dengan akhir masa sewa kurang dari enam bulan penuh tidak menerima tagihan enam bulan yang tidak tercakup.
- [ ] Kontrak yang telah kedaluwarsa ditutup dan kamar dibebaskan sesuai aturan.
- [ ] Periksa notifikasi ketika tagihan baru dibuat.

## 5. Pembayaran dan laporan
- [ ] Penyewa dapat mengirim konfirmasi pembayaran tunai.
- [ ] Transfer meminta bukti JPG, PNG, atau WEBP maksimal 2 MB.
- [ ] File yang bukan gambar valid ditolak.
- [ ] Pemilik dapat menyetujui atau menolak pembayaran.
- [ ] Status pembayaran dan notifikasi penyewa berubah sesuai hasil verifikasi.
- [ ] Laporan hanya menghitung pemasukan dari pembayaran lunas.
- [ ] Filter laporan bulanan dan tahunan menghasilkan periode yang sesuai.

## 6. Notifikasi, keamanan, dan backup
- [ ] Notifikasi pemilik dan penyewa tampil pada akun yang benar.
- [ ] Pengguna tidak dapat membuka dashboard dengan peran yang salah.
- [ ] Logout hanya menerima permintaan POST dengan token CSRF valid.
- [ ] Folder bukti pembayaran tidak dapat menjalankan skrip.
- [ ] Pemilik dapat membuat dan mengunduh backup SQL.
- [ ] Uji pemulihan hanya pada database uji, setelah membuat backup tambahan.
- [ ] Pastikan file backup berada di luar folder publik dan disimpan di lokasi aman lain.

## 7. Tampilan dan perangkat
- [ ] Periksa halaman publik pada desktop dan ponsel.
- [ ] Periksa navigasi dashboard pemilik pada layar kecil.
- [ ] Periksa dashboard penyewa, formulir, tabel, dan tombol.
- [ ] Pastikan tidak ada konten terpotong atau gulir horizontal pada seluruh halaman (gulir horizontal pada navigasi/tabel memang disengaja).
- [ ] Pastikan tampilan tetap dapat digunakan dengan keyboard dan preferensi reduced motion.

## 8. Penjadwalan otomatis
Buat Windows Task Scheduler harian:
- Program: C:\xampp\php\php.exe
- Arguments: C:\xampp\htdocs\kostku\scripts\generate-bills.php
- Jadwal: setiap hari, misalnya pukul 00:05.

Catat hasil setiap pengujian, versi PHP/MariaDB, dan pesan error lengkap jika ditemukan. Jangan menandai aplikasi siap produksi sebelum seluruh pengujian inti lulus.
