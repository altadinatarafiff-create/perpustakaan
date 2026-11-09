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

## Poin Siswa

- Total poin tersimpan di kolom `user.poin`.
- Riwayat perubahan tersimpan di tabel `log_poin`.
- Jangan mengubah `log_poin` sendirian. Gunakan tombol **Atur** di halaman **Data Siswa** agar `user.poin` dan `log_poin` selalu sinkron.
