# Perpustakaan Skaju

Project perpustakaan digital SMK Negeri 7 Batam.

## Setup

File berikut **tidak disimpan di Git** (lihat `.gitignore`) dan harus disiapkan manual setelah clone:

1. **`koneksi.php`** — koneksi database TiDB. Isi host, port, user, password, dan nama database sesuai kredensialmu.
2. **`isrgrootx1.pem`** — sertifikat SSL TiDB. Unduh dari https://letsencrypt.org/certs/isrgrootx1.pem
3. **`vendor/`** — dependency Composer untuk push notification. Jalankan:

   ```bash
   composer install
   ```

   Jika `vendor/` belum ada, aplikasi tetap berjalan; fitur push notification otomatis nonaktif.

## Cover Buku

- Cover baru disimpan sebagai BLOB di kolom `buku.cover_data`, dengan tipe file di `buku.cover_mime`.
- Skema kolom yang dipakai:

  ```sql
  ALTER TABLE buku
    ADD COLUMN cover_data LONGBLOB NULL AFTER cover_path,
    ADD COLUMN cover_mime VARCHAR(50) NULL AFTER cover_data,
    ADD COLUMN cover_updated INT UNSIGNED NULL AFTER cover_mime;
  ```

- Jika file lokal di folder `buku/` tersedia, aplikasi memakai file lokal tersebut agar lebih cepat.
- Jika file lokal tidak ada (misalnya di laptop lain), cover dimuat dari database lewat `cover.php`.
- `cover.php` menyimpan cache sementara di folder temp sistem, sehingga permintaan berikutnya tidak perlu koneksi database lagi.
- Jika cover benar-benar tidak tersedia, aplikasi memakai placeholder `perpus-images/no-cover.svg`.
- Dengan cara ini, laptop lain yang memakai database yang sama tetap bisa melihat cover baru tanpa harus menyalin file fotonya.

## Poin Siswa

- Total poin tersimpan di kolom `user.poin`.
- Riwayat perubahan tersimpan di tabel `log_poin`.
- Jangan mengubah `log_poin` sendirian. Gunakan tombol **Atur** di halaman **Data Siswa** agar `user.poin` dan `log_poin` selalu sinkron.
