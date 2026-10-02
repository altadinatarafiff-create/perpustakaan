<?php
session_start();
require_once __DIR__ . '/koneksi.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo json_encode([
        'success' => false,
        'message' => 'Silakan login terlebih dahulu.'
    ]);
    exit;
}
global $koneksi;
$userID = (int)($_SESSION['UserID'] ?? 0);
$bukuID = (int)($_POST['buku_id'] ?? 0);

if ($userID <= 0 || $bukuID <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Data pengajuan tidak valid.'
    ]);
    exit;
}

$stmt = mysqli_prepare(
    $koneksi,
    "DELETE FROM peminjaman
     WHERE UserID = ?
       AND BukuID = ?
       AND status_peminjaman = 'pending'
     LIMIT 1"
);

if (!$stmt) {
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyiapkan pembatalan: ' . mysqli_error($koneksi)
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, 'ii', $userID, $bukuID);

if (!mysqli_stmt_execute($stmt)) {
    echo json_encode([
        'success' => false,
        'message' => 'Gagal membatalkan pengajuan: ' . mysqli_stmt_error($stmt)
    ]);
    mysqli_stmt_close($stmt);
    exit;
}

$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if ($affected > 0) {
    echo json_encode([
        'success' => true,
        'message' => 'Pengajuan berhasil dibatalkan.'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Pengajuan tidak ditemukan atau sudah diproses admin.'
    ]);
}
