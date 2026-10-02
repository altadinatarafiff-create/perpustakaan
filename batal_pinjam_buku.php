<?php
session_start();

require_once __DIR__ . '/koneksi.php';
global $koneksi;
header('Content-Type: application/json; charset=utf-8');

function jsonResponse(bool $success, string $message, array $extra = []): void
{
    echo json_encode(
        array_merge([
            'success' => $success,
            'message' => $message
        ], $extra),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    jsonResponse(false, 'Silakan login terlebih dahulu.');
}

$userID = (int)($_SESSION['UserID'] ?? 0);
$bukuID = (int)($_POST['buku_id'] ?? 0);

if ($userID <= 0) {
    jsonResponse(false, 'User tidak ditemukan. Silakan login ulang.');
}

if ($bukuID <= 0) {
    jsonResponse(false, 'Buku tidak valid.');
}

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    jsonResponse(false, 'koneksi database tidak tersedia.');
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
    jsonResponse(
        false,
        'Gagal menyiapkan pembatalan: ' . mysqli_error($koneksi)
    );
}

mysqli_stmt_bind_param($stmt, 'ii', $userID, $bukuID);

if (!mysqli_stmt_execute($stmt)) {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);

    jsonResponse(
        false,
        'Gagal membatalkan pengajuan: ' . $error
    );
}

$affected = mysqli_stmt_affected_rows($stmt);

mysqli_stmt_close($stmt);

if ($affected > 0) {
    jsonResponse(
        true,
        'Pengajuan berhasil dibatalkan.',
        [
            'status' => null
        ]
    );
}

jsonResponse(
    false,
    'Pengajuan tidak ditemukan atau sudah diproses admin.'
);
?>
