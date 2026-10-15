<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);
$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');
$isAdmin = ($role === 'admin');

function kembali($bukuID, $pesan = '', $tipe = 'ok') {
    $url = 'detail-buku.php?id=' . (int)$bukuID;
    if ($pesan !== '') {
        $url .= '&pesan=' . urlencode($pesan) . '&tipe=' . urlencode($tipe);
    }
    header("Location: " . $url);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: katalog.php");
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'simpan') {
    $bukuID = (int)($_POST['buku_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $komentar = trim($_POST['komentar'] ?? '');

    if ($bukuID <= 0) kembali($bukuID, 'Buku tidak valid.', 'gagal');
    if ($rating < 1 || $rating > 5) kembali($bukuID, 'Pilih rating bintang 1 sampai 5.', 'gagal');
    if (mb_strlen($komentar) > 1000) kembali($bukuID, 'Komentar maksimal 1000 karakter.', 'gagal');

    // pastikan buku ada
    $cek = mysqli_prepare($conn, "SELECT BukuID FROM buku WHERE BukuID = ? LIMIT 1");
    mysqli_stmt_bind_param($cek, "i", $bukuID);
    mysqli_stmt_execute($cek);
    mysqli_stmt_store_result($cek);
    $ada = mysqli_stmt_num_rows($cek) > 0;
    mysqli_stmt_close($cek);
    if (!$ada) kembali($bukuID, 'Buku tidak ditemukan.', 'gagal');

    // satu ulasan per user per buku
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO ulasan (BukuID, UserID, rating, komentar) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE rating = VALUES(rating), komentar = VALUES(komentar), updated_at = CURRENT_TIMESTAMP"
    );
    mysqli_stmt_bind_param($stmt, "iiis", $bukuID, $userID, $rating, $komentar);
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        kembali($bukuID, 'Ulasan kamu tersimpan. Terima kasih sudah memberi penilaian.');
    } else {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        kembali($bukuID, 'Gagal menyimpan ulasan. ' . $err, 'gagal');
    }
}

if ($action === 'hapus') {
    $bukuID = (int)($_POST['buku_id'] ?? 0);
    $ulasanID = (int)($_POST['ulasan_id'] ?? 0);

    if ($bukuID <= 0) kembali($bukuID, 'Buku tidak valid.', 'gagal');

    if ($isAdmin && $ulasanID > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM ulasan WHERE UlasanID = ? AND BukuID = ?");
        mysqli_stmt_bind_param($stmt, "ii", $ulasanID, $bukuID);
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM ulasan WHERE BukuID = ? AND UserID = ?");
        mysqli_stmt_bind_param($stmt, "ii", $bukuID, $userID);
    }
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    kembali($bukuID, 'Ulasan dihapus.');
}

if ($action === 'pin' || $action === 'unpin') {
    if (!$isAdmin) {
        $bukuID = (int)($_POST['buku_id'] ?? 0);
        kembali($bukuID, 'Hanya admin yang bisa menyematkan ulasan.', 'gagal');
    }
    $bukuID = (int)($_POST['buku_id'] ?? 0);
    $ulasanID = (int)($_POST['ulasan_id'] ?? 0);
    if ($bukuID <= 0 || $ulasanID <= 0) kembali($bukuID, 'Data pin tidak valid.', 'gagal');

    if ($action === 'pin') {
        // hanya satu yang disematkan per buku
        $stmt = mysqli_prepare($conn, "UPDATE ulasan SET is_pinned = 0 WHERE BukuID = ?");
        mysqli_stmt_bind_param($stmt, "i", $bukuID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conn, "UPDATE ulasan SET is_pinned = 1 WHERE UlasanID = ? AND BukuID = ?");
        mysqli_stmt_bind_param($stmt, "ii", $ulasanID, $bukuID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        kembali($bukuID, 'Ulasan disematkan ke paling atas.');
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE ulasan SET is_pinned = 0 WHERE UlasanID = ? AND BukuID = ?");
        mysqli_stmt_bind_param($stmt, "ii", $ulasanID, $bukuID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        kembali($bukuID, 'Sematan ulasan dilepas.');
    }
}

header("Location: katalog.php");
exit;
