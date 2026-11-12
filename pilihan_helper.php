<?php
require_once __DIR__ . '/cover_helper.php';

// Sumber tunggal ranking Pilihan Pustakawan.
// - Rating jadi penentu utama: buku berating rata-rata tertinggi (minimal 1 ulasan) mengisi slot lebih dulu.
// - Sisa slot diisi buku sematan admin (is_pilihan = 1), supaya pustakawan tetap bisa mengubah tampilan.
// - Bila masih kurang, slot diisi buku stok tersedia terbaru.
// Kembalian per buku: BukuID, judul, penulis, cover_path, cover_mime, cover_updated, stok, is_pilihan,
// rata (float atau null bila belum ada ulasan), total_ulasan (int),
// sumber ('manual', 'rating', atau 'terbaru').

function pilihan_pustakawan($conn, $limit = 3) {
    $semua = [];

    $r = mysqli_query(
        $conn,
        "SELECT b.BukuID, b.judul, b.penulis, b.cover_path, b.cover_mime, b.cover_updated, b.stok, b.is_pilihan,
            (SELECT AVG(u.rating) FROM ulasan u WHERE u.BukuID = b.BukuID) AS rata,
            (SELECT COUNT(*) FROM ulasan u WHERE u.BukuID = b.BukuID) AS total_ulasan
         FROM buku b"
    );

    if ($r) {
        while ($row = mysqli_fetch_assoc($r)) {
            $row['BukuID'] = (int)$row['BukuID'];
            $row['stok'] = (int)$row['stok'];
            $row['is_pilihan'] = (int)($row['is_pilihan'] ?? 0);
            $row['rata'] = $row['rata'] !== null ? (float)$row['rata'] : null;
            $row['total_ulasan'] = (int)($row['total_ulasan'] ?? 0);
            $semua[] = $row;
        }
        mysqli_free_result($r);
    }

    $bandingRating = function ($a, $b) {
        $ra = $a['rata'] !== null ? $a['rata'] : -1;
        $rb = $b['rata'] !== null ? $b['rata'] : -1;
        if ($ra !== $rb) return $rb <=> $ra;
        if ($a['total_ulasan'] !== $b['total_ulasan']) return $b['total_ulasan'] <=> $a['total_ulasan'];
        return $b['BukuID'] <=> $a['BukuID'];
    };

    $terpilih = [];
    $terpakai = [];

    // 1. Rating utama: buku berating tertinggi (minimal 1 ulasan) mengisi slot lebih dulu.
    $berating = array_values(array_filter($semua, function ($x) { return $x['total_ulasan'] > 0; }));
    usort($berating, $bandingRating);
    foreach ($berating as $k) {
        if (count($terpilih) >= $limit) break;
        $k['sumber'] = 'rating';
        $terpilih[] = $k;
        $terpakai[$k['BukuID']] = true;
    }

    // 2. Admin tetap bisa mengubah: sisa slot diisi buku sematan (is_pilihan = 1).
    if (count($terpilih) < $limit) {
        $manual = array_values(array_filter($semua, function ($x) use ($terpakai) {
            return !isset($terpakai[$x['BukuID']]) && $x['is_pilihan'] === 1;
        }));
        usort($manual, $bandingRating);
        foreach ($manual as $m) {
            if (count($terpilih) >= $limit) break;
            $m['sumber'] = 'manual';
            $terpilih[] = $m;
            $terpakai[$m['BukuID']] = true;
        }
    }

    // 3. Fallback terakhir: stok tersedia terbaru.
    if (count($terpilih) < $limit) {
        $sisa = array_values(array_filter($semua, function ($x) use ($terpakai) {
            return !isset($terpakai[$x['BukuID']]) && $x['stok'] > 0;
        }));
        usort($sisa, function ($a, $b) { return $b['BukuID'] <=> $a['BukuID']; });
        foreach ($sisa as $s) {
            if (count($terpilih) >= $limit) break;
            $s['sumber'] = 'terbaru';
            $terpilih[] = $s;
            $terpakai[$s['BukuID']] = true;
        }
    }

    return $terpilih;
}

// Bintang teks untuk kartu pilihan, selaras dengan katalog dan detail buku.
function pilihan_bintang($rata) {
    if ($rata === null) return '☆☆☆☆☆';
    $bulat = (int)round($rata);
    $out = '';
    for ($i = 1; $i <= 5; $i++) $out .= $i <= $bulat ? '★' : '☆';
    return $out;
}

// Label jujur asal kartu: manual, rating, atau terbaru (R-38).
function pilihan_label_sumber($sumber) {
    if ($sumber === 'rating') return 'Rating tertinggi';
    if ($sumber === 'terbaru') return 'Koleksi terbaru';
    return 'Pilihan pustakawan';
}

// Teks ringkas "4,8 (6 ulasan)" atau "Belum ada rating".
function pilihan_teks_rating($rata, $total) {
    if ($total <= 0 || $rata === null) return 'Belum ada rating';
    return number_format((float)$rata, 1, ',', '.') . ' (' . (int)$total . ' ulasan)';
}
