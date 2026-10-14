-- Migrasi ACC Admin untuk pendaftaran anggota perpustakaan
-- Tanggal: 2026-10-09
-- Tujuan: pendaftar baru status 'pending' (menunggu ACC admin), bukan langsung aktif.
--
-- Cara pakai (phpMyAdmin / mysql):
--   1. Backup dulu tabel user.
--   2. Jalankan file ini sekali.
--   3. Pendaftar baru otomatis pending via daftar.php, admin ACC via admin-anggota.php.

-- 1) Normalisasi data lama ke huruf kecil (aman bila sudah kecil).
UPDATE `user` SET `status` = LOWER(TRIM(`status`)) WHERE `status` IS NOT NULL;

-- 2) Tambah nilai 'pending' ke enum status.
--    Dari: ENUM('aktif','nonaktif')  ->  Menjadi: ENUM('pending','aktif','nonaktif')
ALTER TABLE `user`
  MODIFY `status` ENUM('pending','aktif','nonaktif') NOT NULL DEFAULT 'pending';

-- 3) Verifikasi:
-- SELECT `status`, COUNT(*) FROM `user` GROUP BY `status`;
-- SHOW COLUMNS FROM `user` LIKE 'status';
