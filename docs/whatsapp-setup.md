# Integrasi WhatsApp otomatis KostKu

KostKu menggunakan WhatsApp Business Platform Cloud API resmi dari Meta. Pengiriman memakai **template message yang sudah disetujui Meta**. Nama template dan jumlah/urutan variabel harus sama persis dengan template yang dibuat di WhatsApp Manager.

## 1. Siapkan akun Meta
1. Masuk ke Meta for Developers dan buat aplikasi bertipe Business.
2. Tambahkan produk WhatsApp, lalu ikuti WhatsApp > API Setup.
3. Siapkan WhatsApp Business Account (WABA), nomor WhatsApp Business, dan Phone Number ID.
4. Buat token akses yang sesuai untuk server produksi dan berikan izin messaging yang diperlukan.
5. Buat dan ajukan persetujuan template kategori Utility dengan nama dan isi berikut (gunakan bahasa Indonesian/id). Jangan mengirim pesan produksi sebelum template berstatus approved.

## 2. Template yang harus dibuat

Semua template menggunakan body text dengan placeholder berurutan:

### tenant_bill_created
`Halo {{1}}, tagihan KostKu untuk kamar {{2}} periode {{3}} telah diterbitkan sebesar Rp{{4}}. Silakan buka aplikasi KostKu untuk informasi pembayaran. Jika sudah membayar, abaikan pengingat ini.`

### owner_new_application
`KostKu: Pengajuan sewa baru dari {{1}}. WhatsApp: {{2}}. Kamar pilihan: {{3}}. Rencana masuk: {{4}}. Silakan periksa dashboard.`

### owner_new_payment
`KostKu: Pembayaran baru dari {{1}}, kamar {{2}}, sebesar Rp{{3}}, metode {{4}}. Silakan periksa bukti dan verifikasi melalui dashboard.`

### tenant_payment_status
`Halo {{1}}, pembayaran KostKu untuk kamar {{2}} sebesar Rp{{3}} telah diperbarui. Status: {{4}}. Silakan periksa dashboard penyewa untuk detail.`

### tenant_application_result
`Halo {{1}}, pengajuan sewa KostKu untuk kamar {{2}} mulai {{3}} telah diperbarui. Hasil: {{4}}. Silakan hubungi pemilik jika memerlukan informasi lanjutan.`

Catatan: sesuaikan kata-kata template sesuai kebijakan Meta. Jika template ditolak atau namanya berbeda, ubah variabel environment di bawah atau nama template pada pemanggilan event. Pemilik harus mendapatkan persetujuan dari calon penyewa/penyewa untuk menerima pesan WhatsApp.

## 3. Konfigurasi server

Atur environment variables pada server PHP/Apache (jangan masukkan token ke file PHP, Git, JavaScript, atau database):

- `WHATSAPP_ACCESS_TOKEN`: token akses Cloud API.
- `WHATSAPP_PHONE_NUMBER_ID`: Phone Number ID dari WhatsApp API Setup.
- `WHATSAPP_GRAPH_VERSION`: versi Graph API yang aktif dan didukung akun Anda, misalnya format `vXX.X` sesuai dokumentasi Meta saat konfigurasi.
- `WHATSAPP_TEMPLATE_LANGUAGE`: `id` untuk template Bahasa Indonesia (opsional).

Aktifkan ekstensi PHP cURL. Setelah mengubah environment variables, restart Apache/PHP agar konfigurasi terbaca. Nomor WhatsApp pemilik untuk notifikasi admin diatur pada Pengaturan rekening > Nomor WhatsApp / kontak kost, dengan format Indonesia seperti 08xxxxxxxxxx atau 628xxxxxxxxxx.

Untuk XAMPP Windows, environment variables dapat diatur pada Windows Environment Variables atau konfigurasi service Apache. Jangan pernah mengirim token ke chat atau mengunggahnya ke repository.

## 4. Migrasi database

Impor satu kali file `database/migrations/2027_01_01_create_whatsapp_message_logs.sql` melalui phpMyAdmin pada database `kostku`. Tabel ini mencatat penerimaan permintaan pengiriman API (accepted/failed), kode HTTP, dan respons API.

## 5. Event yang terhubung

- Pengajuan baru: notifikasi ke nomor pemilik.
- Tagihan enam bulanan baru: notifikasi ke nomor penyewa ketika generator membuat tagihan baru.
- Penyewa mengirim konfirmasi pembayaran: notifikasi ke pemilik.
- Pemilik memverifikasi pembayaran: notifikasi status ke penyewa.
- Pemilik menyetujui pengajuan: notifikasi hasil ke calon penyewa.

Pengiriman dilakukan ketika event aplikasi terjadi. Generator tagihan tetap harus dijalankan melalui Windows Task Scheduler sebagaimana petunjuk README. API `accepted` berarti Meta menerima permintaan, bukan bukti pesan telah dibaca penerima. Periksa WhatsApp Manager/webhook untuk status delivery lanjutan.

## 6. Catatan pengujian dan produksi

Uji lebih dulu dengan nomor penerima yang diizinkan pada mode pengembangan/test. Pastikan nomor bisnis, template, token, izin, dan konfigurasi produksi sudah valid. API dapat mengenakan biaya sesuai kategori pesan dan negara penerima; periksa harga terkini Meta. Gunakan HTTPS untuk aplikasi yang dapat diakses publik. Jangan menaruh access token di browser.
