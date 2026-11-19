-- Tambah kolom nomor telepon pada tabel user.
-- Dipakai form pendaftaran anggota (daftar.php).
ALTER TABLE `user`
  ADD COLUMN `telepon` VARCHAR(20) NOT NULL DEFAULT '' AFTER `email`;
