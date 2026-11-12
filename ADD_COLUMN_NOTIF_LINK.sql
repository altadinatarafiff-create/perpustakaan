-- Jalankan sekali di TiDB Cloud SQL Editor atau phpMyAdmin
-- Menambahkan kolom 'link' ke tabel notifikasi agar notifikasi bisa diarahkan ke halaman spesifik saat diklik
ALTER TABLE notifikasi ADD COLUMN link VARCHAR(500) DEFAULT NULL AFTER tipe;
