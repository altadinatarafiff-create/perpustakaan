<?php
// Sumber tunggal aturan genre buku.
//
// Admin mengetik genre pada kolom buku.kategori. Beberapa genre dipisah koma,
// contoh: "Thriller, Psikologis". Katalog membaca kolom yang sama, jadi genre
// baru langsung muncul sebagai tombol filter tanpa mengubah kode.

// Nama genre jadi kunci URL yang aman, contoh "Bacaan Anak" -> "bacaan-anak".
function genre_slug($nama) {
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', (string)$nama));
    $slug = trim($slug, '-');
    if ($slug === '') {
        $slug = 'genre-' . substr(md5((string)$nama), 0, 6);
    }
    return $slug;
}

// Pecah kolom kategori menjadi pasangan slug => nama tampil, urut sesuai ketikan.
// Genre yang sama (beda huruf besar/kecil) hanya dihitung sekali.
function genre_pecah($teks) {
    $hasil = [];

    foreach (preg_split('/\s*[,;|\/]\s*/', (string)$teks) as $bagian) {
        $bagian = trim(preg_replace('/\s+/', ' ', $bagian));
        if ($bagian === '') {
            continue;
        }

        $nama = mb_convert_case($bagian, MB_CASE_TITLE, 'UTF-8');
        $slug = genre_slug($nama);
        if (!isset($hasil[$slug])) {
            $hasil[$slug] = $nama;
        }
    }

    return $hasil;
}

// Bentuk teks yang disimpan di database: "Thriller, Psikologis".
function genre_rapikan($teks) {
    return implode(', ', array_values(genre_pecah($teks)));
}
