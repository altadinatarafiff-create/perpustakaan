<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

function selesai_pengembalian($pesan, $berhasil = false)
{
    $_SESSION['flash_pengembalian'] = [
        'pesan' => $pesan,
        'berhasil' => $berhasil
    ];

    $target = (($_POST['redirect'] ?? '') === 'mobile')
        ? 'mobile/peminjaman.php'
        : 'peminjaman-siswa.php';
    header('Location: ' . $target);
    exit;
}

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');

if (($_SESSION['login'] ?? false) !== true || $role !== 'siswa') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: peminjaman-siswa.php');
    exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);
$idPeminjaman = (int)($_POST['peminjaman_id'] ?? 0);

if ($userID <= 0 || $idPeminjaman <= 0) {
    selesai_pengembalian('Data peminjaman tidak valid.');
}

try {
    // Peminjaman harus milik siswa ini dan masih berstatus dipinjam.
    $stmt = $conn->prepare("
        SELECT p.PeminjamanID, b.judul
        FROM peminjaman p
        INNER JOIN buku b ON b.BukuID = p.BukuID
        WHERE p.PeminjamanID = ?
          AND p.UserID = ?
          AND p.status_peminjaman = 'dipinjam'
        LIMIT 1
    ");

    if (!$stmt) {
        throw new Exception('Gagal menyiapkan query peminjaman: ' . $conn->error);
    }

    $stmt->bind_param('ii', $idPeminjaman, $userID);
    $stmt->execute();
    $dataPinjam = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$dataPinjam) {
        selesai_pengembalian('Pengembalian hanya bisa diajukan untuk buku yang sedang kamu pinjam.');
    }

    // Cegah pengajuan ganda yang masih menunggu konfirmasi admin.
    $stmt = $conn->prepare("
        SELECT PengembalianID
        FROM permintaan_pengembalian
        WHERE PeminjamanID = ?
          AND status = 'pending'
        LIMIT 1
    ");

    if (!$stmt) {
        throw new Exception('Gagal menyiapkan cek pengajuan: ' . $conn->error);
    }

    $stmt->bind_param('i', $idPeminjaman);
    $stmt->execute();
    $stmt->store_result();
    $adaPengajuan = $stmt->num_rows > 0;
    $stmt->close();

    if ($adaPengajuan) {
        selesai_pengembalian('Pengajuan pengembalian untuk buku ini masih menunggu konfirmasi admin.');
    }

    $stmt = $conn->prepare("
        INSERT INTO permintaan_pengembalian
            (PeminjamanID, UserID)
        VALUES (?, ?)
    ");

    if (!$stmt) {
        throw new Exception('Gagal menyiapkan pengajuan: ' . $conn->error);
    }

    $stmt->bind_param('ii', $idPeminjaman, $userID);
    $stmt->execute();
    $stmt->close();

    $namaSiswa = (string)($_SESSION['username'] ?? 'Siswa');
    kirimNotifAdmin(
        $conn,
        'Pengajuan Pengembalian Buku',
        'Siswa ' . $namaSiswa . ' mengajukan pengembalian buku "' . $dataPinjam['judul'] . '". Konfirmasi setelah buku diterima.',
        'info',
        '/perpustakaan/admin-pengembalian.php'
    );

    selesai_pengembalian(
        'Pengajuan pengembalian berhasil dikirim. Serahkan buku ke perpustakaan agar admin bisa konfirmasi, ya.',
        true
    );
} catch (Throwable $exception) {
    error_log('minta-pengembalian.php: ' . $exception->getMessage());

    selesai_pengembalian('Pengajuan gagal diproses. Coba lagi sebentar lagi.');
}
