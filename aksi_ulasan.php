<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

// Pastikan user telah login sebagai siswa
$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'siswa') {
    header("Location: login.php");
    exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bukuID = (int)($_POST['buku_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 5);
    $ulasan = trim($_POST['ulasan'] ?? '');

    // Batasi rating 1 sampai 5
    if ($rating < 1) $rating = 1;
    if ($rating > 5) $rating = 5;

    if ($userID > 0 && $bukuID > 0 && !empty($ulasan)) {
        $conn->begin_transaction();
        try {
            // 1. Simpan ulasan ke tabel ulasan (bukan ulasanbuku)
            $stmt = $conn->prepare("INSERT INTO ulasan (UserID, BukuID, ulasan, rating) VALUES (?, ?, ?, ?)");
            if (!$stmt) {
                // Alternatif jika nama kolom rating/ulasan berbeda huruf besar/kecil
                $stmt = $conn->prepare("INSERT INTO ulasan (UserID, BukuID, Ulasan, Rating) VALUES (?, ?, ?, ?)");
            }
            if (!$stmt) {
                throw new Exception("Gagal menyiapkan data ulasan.");
            }
            $stmt->bind_param("iisi", $userID, $bukuID, $ulasan, $rating);
            $stmt->execute();
            $stmt->close();

            // 2. Berikan poin dasar menulis ulasan (+1 poin)
            kelolaPoinSiswa($conn, $userID, 1, "Menulis ulasan buku");

            // 3. Cek Tantangan Literasi: 30 Hari, 2 Buku Selesai, 1 Ulasan (Minimal 150 Kata)
            $jumlahKata = str_word_count($ulasan);

            // Hitung buku yang telah berhasil dikembalikan
            $stmtCekBuku = $conn->prepare("SELECT COUNT(*) AS total_selesai FROM peminjaman WHERE UserID = ? AND status_peminjaman = 'kembali'");
            $totalSelesai = 0;
            if ($stmtCekBuku) {
                $stmtCekBuku->bind_param("i", $userID);
                $stmtCekBuku->execute();
                $resCek = $stmtCekBuku->get_result();
                if ($rowCek = $resCek->fetch_assoc()) {
                    $totalSelesai = (int)$rowCek['total_selesai'];
                }
                $stmtCekBuku->close();
            }

            // Cek apakah sudah pernah dapat reward tantangan sebelumnya
            $stmtKlaim = $conn->prepare("SELECT COUNT(*) AS sudah_klaim FROM log_poin WHERE UserID = ? AND keterangan LIKE '%Tantangan Membaca 30 Hari%'");
            $sudahKlaim = 0;
            if ($stmtKlaim) {
                $stmtKlaim->bind_param("i", $userID);
                $stmtKlaim->execute();
                $resKlaim = $stmtKlaim->get_result();
                if ($rowKlaim = $resKlaim->fetch_assoc()) {
                    $sudahKlaim = (int)$rowKlaim['sudah_klaim'];
                }
                $stmtKlaim->close();
            }

            // Syarat: Minimal 2 buku selesai + Minimal 150 kata ulasan + Belum pernah klaim
            if ($totalSelesai >= 2 && $jumlahKata >= 150 && $sudahKlaim === 0) {
                kelolaPoinSiswa($conn, $userID, 10, "Menyelesaikan Tantangan Membaca 30 Hari (2 buku & ulasan 150+ kata)");
            }

            $conn->commit();
            header("Location: detail-buku.php?id=" . $bukuID . "&status=ulasan_berhasil");
            exit;
        } catch (Throwable $e) {
            $conn->rollback();
            error_log("Gagal menambahkan ulasan: " . $e->getMessage());
            header("Location: detail-buku.php?id=" . $bukuID . "&status=ulasan_gagal");
            exit;
        }
    } else {
        header("Location: katalog.php");
        exit;
    }
} else {
    header("Location: katalog.php");
    exit;
}
?>