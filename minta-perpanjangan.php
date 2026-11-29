<?php

session_start();

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';


// ========================================
// FUNGSI PESAN DAN REDIRECT
// ========================================

function selesai_perpanjangan(
    $pesan,
    $berhasil = false
) {
    $_SESSION['flash_perpanjangan'] = [
        'pesan' => $pesan,
        'berhasil' => $berhasil
    ];

    $target = (($_POST['redirect'] ?? '') === 'mobile')
        ? 'mobile/peminjaman.php'
        : 'peminjaman-siswa.php';
    header('Location: ' . $target);
    exit;
}


// ========================================
// CEK LOGIN SISWA
// ========================================

$role = strtolower(
    $_SESSION['level'] ?? $_SESSION['role'] ?? ''
);

if (
    ($_SESSION['login'] ?? false) !== true ||
    $role !== 'siswa'
) {
    header('Location: login.php');
    exit;
}


// ========================================
// PASTIKAN REQUEST MENGGUNAKAN POST
// ========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Location: peminjaman-siswa.php');
    exit;

}


// ========================================
// AMBIL ID SISWA DAN PEMINJAMAN
// ========================================

$userID = (int) (
    $_SESSION['UserID'] ?? 0
);

$idPeminjaman = (int) (
    $_POST['peminjaman_id'] ?? 0
);

// Ambil durasi hari (default 3 jika tidak dikirim)
$durasiHari = isset($_POST['durasi_hari']) ? (int)$_POST['durasi_hari'] : 3;
if ($durasiHari < 1) $durasiHari = 1;
if ($durasiHari > 5) $durasiHari = 5;


// ========================================
// VALIDASI ID
// ========================================

if (
    $userID <= 0 ||
    $idPeminjaman <= 0
) {

    selesai_perpanjangan(
        'Data peminjaman tidak valid.'
    );

}


// ========================================
// PROSES PENGAJUAN PERPANJANGAN
// ========================================

try {

    // ------------------------------------
    // AMBIL STATUS PEMINJAMAN
    // ------------------------------------

    $statusPeminjaman = '';

    $stmt = $conn->prepare(
        "SELECT status_peminjaman
         FROM peminjaman
         WHERE PeminjamanID = ?
         AND UserID = ?
         LIMIT 1"
    );

    $stmt->bind_param(
        'ii',
        $idPeminjaman,
        $userID
    );

    $stmt->execute();

    $stmt->bind_result(
        $statusPeminjaman
    );

    $dataDitemukan = $stmt->fetch();

    $stmt->close();


    // ------------------------------------
    // PASTIKAN DATA PEMINJAMAN DITEMUKAN
    // ------------------------------------

    if ($dataDitemukan !== true) {

        selesai_perpanjangan(
            'Data peminjaman tidak ditemukan.'
        );

    }


    // ------------------------------------
    // PASTIKAN BUKU SEDANG DIPINJAM
    // ------------------------------------

    if (
        strtolower((string) $statusPeminjaman) !== 'dipinjam'
    ) {

        selesai_perpanjangan(
            'Perpanjangan hanya dapat diajukan untuk buku yang sedang dipinjam.'
        );

    }


    // ------------------------------------
    // PERIKSA PERMINTAAN YANG MASIH PENDING
    // ------------------------------------

    $stmt = $conn->prepare(
        "SELECT PerpanjanganID
         FROM permintaan_perpanjangan
         WHERE PeminjamanID = ?
         AND status = 'pending'
         LIMIT 1"
    );

    $stmt->bind_param(
        'i',
        $idPeminjaman
    );

    $stmt->execute();

    $stmt->store_result();

    $adaPermintaanPending = (
        $stmt->num_rows > 0
    );

    $stmt->close();


    // ------------------------------------
    // CEGAH PENGAJUAN GANDA
    // ------------------------------------

    if ($adaPermintaanPending) {

        selesai_perpanjangan(
            'Permintaan perpanjangan untuk buku ini masih menunggu admin.'
        );

    }


    // ------------------------------------
    // SIMPAN PERMINTAAN KE DATABASE (dengan durasi_hari)
    // ------------------------------------

    $stmt = $conn->prepare(
        "INSERT INTO permintaan_perpanjangan
            (PeminjamanID, UserID, durasi_hari)
         VALUES (?, ?, ?)"
    );

    $stmt->bind_param(
        'iii',
        $idPeminjaman,
        $userID,
        $durasiHari
    );

    $stmt->execute();

    $stmt->close();

    // ------------------------------------
    // NOTIFIKASI KE ADMIN
    // ------------------------------------
    $namaSiswa = (string)($_SESSION['username'] ?? 'Siswa');
    kirimNotifAdmin(
        $conn,
        'Pengajuan Perpanjangan Buku',
        'Siswa ' . $namaSiswa . ' mengajukan perpanjangan peminjaman selama ' . $durasiHari . ' hari. Silakan setujui atau tolak.',
        'info',
        '/perpustakaan/admin-perpanjangan.php'
    );

    // ------------------------------------
    // TAMPILKAN PESAN BERHASIL
    // ------------------------------------

    selesai_perpanjangan(
        'Permintaan perpanjangan ' . $durasiHari . ' hari berhasil dikirim ke admin.',
        true
    );


} catch (Throwable $exception) {

    // Catat detail error pada log PHP

    error_log(
        'minta-perpanjangan.php: ' .
        $exception->getMessage()
    );


    // Tampilkan pesan kepada siswa

    selesai_perpanjangan(
        'Permintaan gagal diproses. Pastikan tabel permintaan_perpanjangan dan struktur database sudah benar.'
    );

}

?>
