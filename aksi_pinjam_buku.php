<?php
session_start();

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';
require_once __DIR__ . '/helper_telepon.php';
global $conn;
header('Content-Type: application/json; charset=utf-8');

/*
 * Endpoint AJAX pengajuan peminjaman.
 * Status baru selalu "pending". Jatuh tempo sementara +3 hari, ditetapkan ulang 7 hari oleh admin saat disetujui.
 * Stok TIDAK dikurangi saat pengajuan; stok diproses ketika admin menerima.
 */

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

if (!isset($conn) || !($conn instanceof mysqli)) {
    jsonResponse(false, 'conn database tidak tersedia.');
}

// Gerbang utama: nomor telepon harus sudah dikonfirmasi admin.
$statusTelp = ambilStatusTelepon($conn, $userID);
$alasanTelp = alasanTidakBolehPinjam($statusTelp);

if ($alasanTelp !== null) {
    jsonResponse(
        false,
        $alasanTelp,
        ['butuh_verifikasi' => true]
    );
}

try {
    /*
     * 1. Cek buku.
     */
    $stmt = mysqli_prepare(
        $conn,
        "SELECT BukuID, judul, stok
         FROM buku
         WHERE BukuID = ?
         LIMIT 1"
    );

    if (!$stmt) {
        throw new Exception('Gagal menyiapkan pengecekan buku: ' . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, 'i', $bukuID);

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception('Gagal mengecek buku: ' . $error);
    }

    mysqli_stmt_bind_result($stmt, $idBukuDB, $judulBuku, $stok);

    if (!mysqli_stmt_fetch($stmt)) {
        mysqli_stmt_close($stmt);
        jsonResponse(false, 'Buku tidak ditemukan.');
    }

    mysqli_stmt_close($stmt);

    $stok = (int)$stok;

    if ($stok <= 0) {
        jsonResponse(false, 'Maaf, stok buku sedang habis.');
    }

    /*
     * 2. Cek apakah user masih mempunyai peminjaman aktif
     *    untuk buku yang sama.
     *
     * pending  = menunggu admin
     * dipinjam = sudah diterima / sedang dipinjam
     *
     * Ditolak dan kembali boleh mengajukan lagi.
     */
    $stmt = mysqli_prepare(
        $conn,
        "SELECT PeminjamanID, status_peminjaman
         FROM peminjaman
         WHERE UserID = ?
           AND BukuID = ?
           AND status_peminjaman IN ('pending', 'dipinjam')
         ORDER BY PeminjamanID DESC
         LIMIT 1"
    );

    if (!$stmt) {
        throw new Exception(
            'Gagal menyiapkan pengecekan pengajuan: ' .
            mysqli_error($conn)
        );
    }

    mysqli_stmt_bind_param($stmt, 'ii', $userID, $bukuID);

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception('Gagal mengecek pengajuan: ' . $error);
    }

    mysqli_stmt_bind_result($stmt, $peminjamanID, $statusLama);

    $adaPeminjaman = mysqli_stmt_fetch($stmt);

    mysqli_stmt_close($stmt);

    if ($adaPeminjaman) {
        if ($statusLama === 'pending') {
            jsonResponse(
                true,
                'Kamu sudah memiliki pengajuan yang sedang menunggu admin.',
                [
                    'already' => true,
                    'pending' => true,
                    'status' => 'pending'
                ]
            );
        }

        jsonResponse(
            false,
            'Kamu masih memiliki peminjaman buku ini.',
            [
                'already' => true,
                'pending' => false,
                'status' => 'dipinjam'
            ]
        );
    }

    /*
     * 3. Buat pengajuan baru.
     *
     * tgl_kembali sengaja NULL karena buku belum dikembalikan.
     */
    $tglPinjam = date('Y-m-d');
    $tglJatuhTempo = date('Y-m-d', strtotime($tglPinjam . ' +3 days'));
    $status = 'pending';

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO peminjaman
            (UserID, BukuID, tgl_pinjam, tgl_jatuh_tempo, tgl_kembali, status_peminjaman)
         VALUES
            (?, ?, ?, ?, NULL, ?)"
    );

    if (!$stmt) {
        throw new Exception(
            'Gagal menyiapkan pengajuan: ' .
            mysqli_error($conn)
        );
    }

    mysqli_stmt_bind_param(
        $stmt,
        'iisss',
        $userID,
        $bukuID,
        $tglPinjam,
        $tglJatuhTempo,
        $status
    );

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception('Pengajuan gagal disimpan: ' . $error);
    }

    mysqli_stmt_close($stmt);

    // Notifikasi ke admin bahwa ada pengajuan peminjaman baru
    $namaSiswa = (string)($_SESSION['username'] ?? 'Siswa');
    kirimNotifAdmin(
        $conn,
        'Pengajuan Peminjaman Buku Baru',
        'Siswa ' . $namaSiswa . ' mengajukan peminjaman buku "' . $judulBuku . '". Silakan setujui atau tolak.',
        'info',
        '/perpustakaan/admin-transaksi.php'
    );

    jsonResponse(
        true,
        'Pengajuan berhasil dikirim. Silakan tunggu persetujuan admin.',
        [
            'already' => false,
            'pending' => true,
            'status' => 'pending'
        ]
    );

} catch (Throwable $e) {
    error_log('Error aksi_pinjam_buku.php: ' . $e->getMessage());

    jsonResponse(
        false,
        'Pengajuan gagal diproses: ' . $e->getMessage()
    );
}
?>
