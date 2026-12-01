# SERAH-TERIMA — Perpustakaan Skaju Pustaka

> File ini untuk melanjutkan pekerjaan di komputer lain (opencode teman).
> Baca sampai habis sebelum mengubah kode. Terakhir diperbarui: 1 Des 2026.

## 1. Apa ini

Aplikasi perpustakaan sekolah (PHP native + MySQL, tanpa framework) untuk SMK Negeri 7 Batam.

- Repo: `https://github.com/altadinatarafiff-create/perpustakaan.git` (branch `main`).
- Situs live: `https://skajupustaka.my.id`.
- **Penting:** di hosting, aplikasi dipasang di **akar domain** (folder yang berisi `index.php`,
  `koneksi.php`, `push-config.php`). Bukan di `/perpustakaan/`.
- PHP 8.2 (XAMPP lokal), database hosting: TiDB (MySQL compatible). Database lokal: MariaDB.

Struktur penting:

| Bagian | Lokasi |
|---|---|
| Halaman desktop | root repo (`index.php`, `katalog.php`, `admin-*.php`, ...) |
| Halaman HP | `mobile/` (halaman terpisah, bukan versi kecil desktop) |
| Redirect HP → mobile | `mobile_guard.php` (hanya GET) |
| Notifikasi | `helper_notif.php`, `push-sender-lib.php`, `push-client.js`, `sw.js`, `save-subscription.php` |
| Alamat dasar otomatis | `skaju-base.php` (baru) |
| Diagnosa push | `cek-push.php` (hapus dari hosting setelah normal) |

## 2. Aturan deploy (jangan dilanggar)

1. **Jangan unggah ulang seluruh aplikasi.** Kirim hanya file yang berubah, lewat zip.
2. **Jangan pernah menimpa** `koneksi.php` dan `push-config.php` di hosting (kredensial DB + kunci VAPID).
3. **Jangan impor ulang SQL / database** hosting. File `database-perpustakaan-hosting.sql` memakai `DROP TABLE`.
4. **Jangan hapus** folder `vendor/` di hosting (dipakai web-push).
5. Extract zip **di folder yang sama dengan `index.php`** (akar situs), bukan di dalam `mobile/`.
6. Setelah selesai: hapus zip dan `cek-push.php` dari hosting.

Paket deploy terbaru:

```
D:\deploy-perpustakaan\update-20261201-perbaikan-alamat.zip
61.592 byte · 15 file · MD5 20FE00EF756A67ECE91A63F1E390C429
```

Zip sebelumnya `update-20261201-mobile-notif.zip` (68 file) **sudah terpasang** di hosting.
Zip `update-20261201-mobile.zip` tidak perlu dipakai lagi.

## 3. Yang sudah selesai

### 3a. Versi mobile (sudah live)

- Halaman khusus di `mobile/`, guard di 18 halaman root (`mobile_guard.php`).
- Nav bawah berlabel "Pinjam Buku", `pilihan.php` ikut ditautkan.
- Label hero `index.php` "Cari di katalog" sudah diganti "Pinjam buku" (baris ~604).

### 3b. Notifikasi (kode selesai, deploy paket alamat belum)

- `save-subscription.php`: kolom `push_subscriptions.origin` (ALTER otomatis), `user_id` admin = 0,
  siswa = `UserID`, tamu = -1, langganan lama tanpa origin dibersihkan.
- `push-sender-lib.php`: kirim hanya ke langganan dengan origin host yang sama, cek hasil kirim,
  VAPID subject jatuh ke alamat situs bila `push-config.php` masih "localhost".
- `push-key.php` menyajikan kunci publik VAPID; `push-client.js` mengambil kunci dari server.
- Tombol "Aktifkan Notifikasi" eksplisit (tanpa prompt izin otomatis) di halaman notifikasi/profil
  desktop dan mobile, serta `cek-push.php` untuk admin.
- Notifikasi admin ditambahkan ke `kunjungan.php` dan `aksi_ulasan.php`.

### 3c. Perbaikan alamat (paket yang menunggu deploy)

Akar masalah yang dilaporkan user:

- klik notifikasi → 404, tombol "Aktifkan Notifikasi" nyangkut di "Status: memeriksa...".

Sebabnya bukan ngrok/database: kode memanggil `/perpustakaan/...`, sedangkan situs ada di akar domain.

Bukti status HTTP (1 Des 2026):

```
200  /mobile/login.php            404  /perpustakaan/mobile/login.php
200  /push-client.js              404  /perpustakaan/push-client.js
200  /push-key.php                404  /perpustakaan/peminjaman-siswa.php
```

Perbaikan: `skaju-base.php` mendeteksi lokasi aplikasi dari `DOCUMENT_ROOT` vs `__DIR__`.

```php
skaju_base()        // '/' atau '/perpustakaan/' (selalu diawali & diakhiri /)
skaju_url('sw.js')  // '/' . 'sw.js' sesuai lokasi aplikasi
skaju_path_lokal()  // perbaiki path lama yang masih berawalan /perpustakaan/
```

Dipasang di `helper_notif.php`, `push-sender-lib.php`, `push-client.js` (BASE dari
`document.currentScript`), `sw.js` (BASE dari `self.location`, CACHE_NAME `skajupus-v3`),
`manifest.json` (path relatif), dan tag `<script>`/manifest di `index.php`, `Landing.php`,
`tentang.php`, `mobile/header.php`, 4 navbar, `cek-push.php`.

`skaju_link_lokal()` sekarang juga merapikan query, fragmen, dan tautan lama dari database,
jadi baris `notifikasi.link` lama (`/perpustakaan/...`) otomatis benar saat ditampilkan.

## 4. Yang belum

- **Deploy paket alamat** ke hosting (belum dikerjakan; lihat bagian 2).
- Verifikasi di HP: buka `cek-push.php` → "Aktifkan Notifikasi" → "Tes ke HP admin".
- Setiap siswa perlu menekan "Aktifkan Notifikasi" sekali di HP masing-masing.
- 57 file masih **belum di-commit** di repo (semua pekerjaan mobile + notifikasi + alamat).
- Belum diputuskan: `cek-push.php`, `debug_push.php`, `debug_push2.php`, `send-push.php`,
  `tes.php`, `tmp_preview_login.php` adalah sisa alat uji. Jangan hapus tanpa konfirmasi pemilik.
- `PANDUAN-UPDATE.md` di `D:\deploy-perpustakaan` sudah ditambah bagian "Lokasi folder di hosting".

## 5. Cara menguji di lokal (dari nol)

Database lokal saat ini **sudah dihapus** (dibersihkan setelah uji). Langkah membuat ulang:

```powershell
# 1. Import dump + kolom tambahan
$mysql = "D:\xampp\mysql\bin\mysql.exe"
& $mysql -u root -e "CREATE DATABASE perpustakaan CHARACTER SET utf8mb4"
Get-Content "C:\Users\sakha\AppData\Local\Temp\opencode\perpustakaan-lokal.sql" -Raw | & $mysql -u root perpustakaan
cd D:\xampp\htdocs\perpustakaan
foreach ($f in @('ADD_COLUMN_TELEPON.sql','ADD_COLUMN_VERIFIKASI_TELEPON.sql','ADD_TABLE_KATEGORI_BUKU.sql')) {
  Get-Content $f -Raw | & $mysql -u root perpustakaan
}
& $mysql -u root perpustakaan -e "ALTER TABLE push_subscriptions ADD COLUMN origin VARCHAR(120) NULL DEFAULT NULL"

# 2. Arahkan koneksi ke lokal (BACKUP dulu, wajib dikembalikan setelah uji)
D:\xampp\php\php.exe C:\Users\sakha\AppData\Local\Temp\opencode\koneksi-lokal.php
#    koneksi asli (TiDB) tersimpan di C:\Users\sakha\AppData\Local\Temp\opencode\koneksi.asli.php
#    MD5 koneksi asli: A1B31631D42789E0B5F78A2B3653288F

# 3. Buat user uji (uji-admin / uji-siswa, password uji12345)
D:\xampp\php\php.exe C:\Users\sakha\AppData\Local\Temp\opencode\buat-user-uji.php

# 4. Server HARUS ber-docroot htdocs, port 8080 (skrip uji memakai URL /perpustakaan/...)
D:\xampp\php\php.exe -S 127.0.0.1:8080 -t D:\xampp\htdocs

# 5. Jalankan uji
cd C:\Users\sakha\AppData\Local\Temp\opencode
D:\xampp\php\php.exe uji-notif-cli.php   # harap: 13 lulus, 0 gagal
D:\xampp\php\php.exe uji-notif.php       # harap: 26 lulus, 0 gagal
D:\xampp\php\php.exe uji-http.php        # harap: 0 gagal
D:\xampp\php\php.exe uji-aksi.php        # harap: 0 gagal
D:\xampp\php\php.exe uji-base.php        # uji alamat dasar (perlu env UJI_DOCROOT/UJI_APP/UJI_BASE)
D:\xampp\php\php.exe uji-link.php        # uji normalisasi tautan notifikasi

# 6. Bersih
Copy-Item C:\Users\sakha\AppData\Local\Temp\opencode\koneksi.asli.php D:\xampp\htdocs\perpustakaan\koneksi.php
& $mysql -u root -e "DROP DATABASE perpustakaan"
```

Hasil terakhir (1 Des 2026): `uji-notif` 26/26, `uji-notif-cli` 13/13, `uji-http` 0 gagal,
`uji-aksi` 0 gagal, lint 82 file PHP bersih, simulasi deploy 0 file beda + 210 `require` valid.

## 6. Jebakan yang sudah pernah kena

- `php.exe` ada di `D:\xampp\php\php.exe` (bukan `C:\xampp`).
- Server uji WAJIB docroot `D:\xampp\htdocs`, karena skrip uji memanggil `/perpustakaan/...`.
- Ekstensi `gmp` tidak ada di PHP lokal → "Call to undefined function gmp_init()" saat kirim push.
  Itu wajar di lokal; push nyata hanya bisa diuji di hosting (HTTPS).
- `koneksi.php` hosting memakai `$conn->ssl_set(...)` untuk TiDB; MariaDB lokal gagal connect
  ("MySQL server has gone away") kalau baris itu tidak dibuang.
- `add_push_subscriptions.sql` **tidak** memuat kolom `origin`; aplikasi menambahkannya otomatis.
- Uji notifikasi memakai port **8080** (hardcode di `uji-notif.php`), bukan 8000.
- Jangan `git push` tanpa izin pemilik; jangan taruh kredensial di file/prompt.

## 7. Keputusan desain (jangan diubah tanpa alasan kuat)

1. Halaman HP terpisah di `mobile/`, bukan mengecilkan halaman desktop.
2. Alamat dasar dihitung otomatis (`skaju-base.php`), tidak dipatok `/perpustakaan/`.
3. Langganan push dipisah per host (`push_subscriptions.origin`) supaya data uji (ngrok) tidak ikut terkirim.
4. Admin = `user_id` 0, tamu = -1 di `push_subscriptions`; notifikasi admin = `notifikasi.UserID` 0.
5. Tombol aktivasi eksplisit, bukan prompt izin otomatis saat halaman dibuka.
6. Deploy parsial (zip file berubah), bukan upload ulang seluruh aplikasi.
