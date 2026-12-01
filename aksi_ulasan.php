<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
$isAdmin = ($role === 'admin');

// Halaman ini untuk user yang sudah login (siswa untuk menilai, admin untuk moderasi)
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || (!$isAdmin && $role !== 'siswa')) {
    header("Location: login.php");
    exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: katalog.php");
    exit;
}

$action = (string)($_POST['action'] ?? 'simpan');
$bukuID = (int)($_POST['buku_id'] ?? 0);

function balikKeBuku($bukuID, $pesan, $tipe) {
    $isMobile = (($_POST['redirect'] ?? '') === 'mobile');
    $baseDetail = $isMobile ? 'mobile/detail-buku.php' : 'detail-buku.php';
    $baseKatalog = $isMobile ? 'mobile/katalog.php' : 'katalog.php';
    if ($bukuID > 0) {
        header("Location: " . $baseDetail . "?id=" . $bukuID . "&pesan=" . rawurlencode($pesan) . "&tipe=" . $tipe);
    } else {
        header("Location: " . $baseKatalog);
    }
    exit;
}

// --- Admin: sematkan / lepas sematan ulasan ---
if ($action === 'pin' || $action === 'unpin') {
    if (!$isAdmin) balikKeBuku($bukuID, 'Hanya admin yang bisa menyematkan ulasan.', 'gagal');
    $ulasanID = (int)($_POST['ulasan_id'] ?? 0);
    if ($ulasanID <= 0 || $bukuID <= 0) balikKeBuku($bukuID, 'Ulasan tidak ditemukan.', 'gagal');
    $semat = ($action === 'pin') ? 1 : 0;
    $stmt = $conn->prepare("UPDATE ulasan SET is_pinned = ? WHERE UlasanID = ? AND BukuID = ?");
    if (!$stmt) balikKeBuku($bukuID, 'Sematan gagal disimpan.', 'gagal');
    $stmt->bind_param("iii", $semat, $ulasanID, $bukuID);
    $stmt->execute();
    $stmt->close();
    balikKeBuku($bukuID, $action === 'pin' ? 'Ulasan disematkan ke atas.' : 'Sematan ulasan dilepas.', 'ok');
}

// --- Admin: hapus ulasan siapa pun ---
if ($action === 'hapus_ulasan') {
    if (!$isAdmin) balikKeBuku($bukuID, 'Hanya admin yang bisa menghapus ulasan ini.', 'gagal');
    $ulasanID = (int)($_POST['ulasan_id'] ?? 0);
    if ($ulasanID <= 0 || $bukuID <= 0) balikKeBuku($bukuID, 'Ulasan tidak ditemukan.', 'gagal');
    $stmt = $conn->prepare("DELETE FROM ulasan WHERE UlasanID = ? AND BukuID = ?");
    if (!$stmt) balikKeBuku($bukuID, 'Ulasan gagal dihapus.', 'gagal');
    $stmt->bind_param("ii", $ulasanID, $bukuID);
    $stmt->execute();
    $stmt->close();
    balikKeBuku($bukuID, 'Ulasan berhasil dihapus.', 'ok');
}

// --- Siswa: hapus ulasan milik sendiri ---
if ($action === 'hapus') {
    if ($isAdmin || $userID <= 0 || $bukuID <= 0) balikKeBuku($bukuID, 'Aksi tidak diizinkan.', 'gagal');
    $stmt = $conn->prepare("DELETE FROM ulasan WHERE UserID = ? AND BukuID = ?");
    if (!$stmt) balikKeBuku($bukuID, 'Ulasan gagal dihapus.', 'gagal');
    $stmt->bind_param("ii", $userID, $bukuID);
    $stmt->execute();
    $stmt->close();
    balikKeBuku($bukuID, 'Ulasan kamu sudah dihapus.', 'ok');
}

// --- Siswa: simpan ulasan baru atau ubah yang sudah ada ---
if ($isAdmin) balikKeBuku($bukuID, 'Hanya siswa yang bisa memberi ulasan.', 'gagal');

// Gerbang: rating hanya untuk siswa yang pernah meminjam buku ini (disetujui, selesai, atau dilaporkan hilang)
$pernahPinjam = 0;
$stmtPinjam = $conn->prepare("SELECT COUNT(*) AS total FROM peminjaman WHERE UserID = ? AND BukuID = ? AND status_peminjaman IN ('dipinjam', 'kembali', 'hilang')");
if ($stmtPinjam) {
    $stmtPinjam->bind_param("ii", $userID, $bukuID);
    $stmtPinjam->execute();
    $resPinjam = $stmtPinjam->get_result();
    if ($rowPinjam = $resPinjam->fetch_assoc()) $pernahPinjam = (int)$rowPinjam['total'];
    $stmtPinjam->close();
}
if ($pernahPinjam === 0) balikKeBuku($bukuID, 'Rating hanya bisa diberikan setelah kamu meminjam buku ini.', 'gagal');

$rating = (int)($_POST['rating'] ?? 0);
$komentar = trim((string)($_POST['komentar'] ?? ''));
if (mb_strlen($komentar) > 1000) $komentar = mb_substr($komentar, 0, 1000);

if ($userID <= 0 || $bukuID <= 0) balikKeBuku($bukuID, 'Data ulasan tidak lengkap.', 'gagal');
if ($rating < 1 || $rating > 5) balikKeBuku($bukuID, 'Pilih rating bintang 1 sampai 5 dulu.', 'gagal');

// Judul buku dipakai untuk catatan poin, supaya poin hanya diberikan sekali per buku
$judulBuku = '';
$stmtJudul = $conn->prepare("SELECT judul FROM buku WHERE BukuID = ? LIMIT 1");
if ($stmtJudul) {
    $stmtJudul->bind_param("i", $bukuID);
    $stmtJudul->execute();
    $resJudul = $stmtJudul->get_result();
    if ($rowJudul = $resJudul->fetch_assoc()) $judulBuku = (string)$rowJudul['judul'];
    $stmtJudul->close();
}

$conn->begin_transaction();
try {
    // 1. Cek ulasan lama milik siswa ini untuk buku ini
    $stmtCek = $conn->prepare("SELECT UlasanID FROM ulasan WHERE BukuID = ? AND UserID = ? LIMIT 1");
    if (!$stmtCek) throw new Exception('Gagal memeriksa ulasan lama.');
    $stmtCek->bind_param("ii", $bukuID, $userID);
    $stmtCek->execute();
    $resCek = $stmtCek->get_result();
    $ulasanLama = $resCek->fetch_assoc();
    $stmtCek->close();

    if ($ulasanLama) {
        // Ubah ulasan yang sudah ada, tanpa poin tambahan
        $ulasanID = (int)$ulasanLama['UlasanID'];
        $stmt = $conn->prepare("UPDATE ulasan SET rating = ?, komentar = ? WHERE UlasanID = ?");
        if (!$stmt) throw new Exception('Gagal menyiapkan pembaruan ulasan.');
        $stmt->bind_param("isi", $rating, $komentar, $ulasanID);
        $stmt->execute();
        $stmt->close();
        $pesanSukses = 'Ulasan kamu berhasil diperbarui.';
    } else {
        $stmt = $conn->prepare("INSERT INTO ulasan (UserID, BukuID, rating, komentar) VALUES (?, ?, ?, ?)");
        if (!$stmt) throw new Exception('Gagal menyiapkan data ulasan.');
        $stmt->bind_param("iiis", $userID, $bukuID, $rating, $komentar);
        $stmt->execute();
        $stmt->close();

        kirimNotifAdmin(
            $conn,
            'Ulasan Baru Masuk',
            ($_SESSION['username'] ?? 'Siswa') . ' menulis ulasan untuk buku "' . ($judulBuku !== '' ? $judulBuku : ('#' . $bukuID)) . '".',
            'info',
            '/perpustakaan/detail-buku.php?id=' . $bukuID
        );

        // 2. Poin +1 untuk ulasan pertama per buku (tidak bisa diulang dengan hapus lalu tulis lagi)
        $catatanPoin = 'Menulis ulasan buku: ' . ($judulBuku !== '' ? $judulBuku : ('#' . $bukuID));
        $sudahPoinUlasan = 0;
        $stmtCekPoin = $conn->prepare("SELECT COUNT(*) AS sudah FROM log_poin WHERE UserID = ? AND keterangan = ?");
        if ($stmtCekPoin) {
            $stmtCekPoin->bind_param("is", $userID, $catatanPoin);
            $stmtCekPoin->execute();
            $resCekPoin = $stmtCekPoin->get_result();
            if ($rowCekPoin = $resCekPoin->fetch_assoc()) $sudahPoinUlasan = (int)$rowCekPoin['sudah'];
            $stmtCekPoin->close();
        }
        if ($sudahPoinUlasan === 0) {
            kelolaPoinSiswa($conn, $userID, 1, $catatanPoin);
            $pesanSukses = 'Ulasan kamu berhasil dikirim. Poin +1 sudah masuk.';
        } else {
            $pesanSukses = 'Ulasan kamu berhasil dikirim.';
        }
    }

    // 3. Tantangan Literasi: 30 Hari, 2 Buku Selesai, 1 Ulasan (Minimal 150 Kata)
    $jumlahKata = str_word_count($komentar);

    $stmtCekBuku = $conn->prepare("SELECT COUNT(*) AS total_selesai FROM peminjaman WHERE UserID = ? AND status_peminjaman = 'kembali'");
    $totalSelesai = 0;
    if ($stmtCekBuku) {
        $stmtCekBuku->bind_param("i", $userID);
        $stmtCekBuku->execute();
        $resCek = $stmtCekBuku->get_result();
        if ($rowCek = $resCek->fetch_assoc()) $totalSelesai = (int)$rowCek['total_selesai'];
        $stmtCekBuku->close();
    }

    $sudahKlaim = 0;
    $stmtKlaim = $conn->prepare("SELECT COUNT(*) AS sudah_klaim FROM log_poin WHERE UserID = ? AND keterangan LIKE '%Tantangan Membaca 30 Hari%'");
    if ($stmtKlaim) {
        $stmtKlaim->bind_param("i", $userID);
        $stmtKlaim->execute();
        $resKlaim = $stmtKlaim->get_result();
        if ($rowKlaim = $resKlaim->fetch_assoc()) $sudahKlaim = (int)$rowKlaim['sudah_klaim'];
        $stmtKlaim->close();
    }

    // Syarat: Minimal 2 buku selesai + Minimal 150 kata ulasan + Belum pernah klaim
    if ($totalSelesai >= 2 && $jumlahKata >= 150 && $sudahKlaim === 0) {
        kelolaPoinSiswa($conn, $userID, 10, "Menyelesaikan Tantangan Membaca 30 Hari (2 buku & ulasan 150+ kata)");
    }

    $conn->commit();
    balikKeBuku($bukuID, $pesanSukses, 'ok');
} catch (Throwable $e) {
    $conn->rollback();
    error_log("Gagal menyimpan ulasan: " . $e->getMessage());
    balikKeBuku($bukuID, 'Ulasan gagal disimpan. Coba lagi sebentar lagi.', 'gagal');
}
