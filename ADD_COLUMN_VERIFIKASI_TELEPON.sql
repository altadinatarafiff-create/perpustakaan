-- Verifikasi nomor telepon siswa.
-- Dipakai untuk mencegah peminjam iseng: hanya nomor yang sudah
-- dikonfirmasi admin yang boleh mengajukan peminjaman.
ALTER TABLE `user`
  ADD COLUMN `telepon_terverifikasi` TINYINT(1) NOT NULL DEFAULT 0 AFTER `telepon`,
  ADD COLUMN `telepon_diverifikasi_at` DATETIME NULL AFTER `telepon_terverifikasi`,
  ADD COLUMN `telepon_diverifikasi_oleh` INT NULL AFTER `telepon_diverifikasi_at`;
