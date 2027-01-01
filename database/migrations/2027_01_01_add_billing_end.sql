-- Jalankan satu kali pada database KostKu yang sudah terpasang.
-- Menambahkan batas akhir periode tagihan tanpa menghapus riwayat pembayaran.
ALTER TABLE payments
 ADD COLUMN billing_end DATE DEFAULT NULL AFTER billing_month;

-- Tagihan lama dipertahankan sebagai riwayat dengan rentang tanggal satu hari.
UPDATE payments
 SET billing_end = billing_month
 WHERE billing_end IS NULL;
