<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_notif.php';
require_once __DIR__ . '/helper.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php"); exit;
}

$userID   = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'User';
$role     = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');

$userData = [];
$st = mysqli_prepare($conn, "SELECT * FROM user WHERE UserID = ? LIMIT 1");
if ($st) { mysqli_stmt_bind_param($st,"i",$userID); mysqli_stmt_execute($st); $r=mysqli_stmt_get_result($st); if($r) $userData=mysqli_fetch_assoc($r)??[]; mysqli_stmt_close($st); }

$namaLengkap = $userData['nama'] ?? $username;
$email = $userData['email'] ?? '-';
$nis   = $userData['nis'] ?? '-';
$kelas = $userData['kelas'] ?? '-';
$foto  = $userData['foto'] ?? '';
$huruf = strtoupper(substr($namaLengkap, 0, 1));
$punyaFoto = $foto !== '' && file_exists(__DIR__ . '/../' . $foto);

$poin = 0; $rank = '-'; $totalDibaca = 0; $bukuAktif = [];
if ($role === 'siswa') {
    $dataRank = ambilPeringkatDanPoinSiswa($conn, $userID);
    $poin = $dataRank['poin'];
    $rank = $dataRank['rank'];

    $st = mysqli_prepare($conn, "SELECT COUNT(*) as t FROM peminjaman WHERE UserID = ? AND status_peminjaman = 'kembali'");
    if ($st) { mysqli_stmt_bind_param($st,"i",$userID); mysqli_stmt_execute($st); $r=mysqli_stmt_get_result($st); if($r && $row=mysqli_fetch_assoc($r)) $totalDibaca=(int)$row['t']; mysqli_stmt_close($st); }

    $stA = mysqli_prepare($conn, "SELECT p.PeminjamanID, p.tgl_jatuh_tempo, b.BukuID, b.judul, b.cover_path, b.cover_mime, b.cover_updated FROM peminjaman p JOIN buku b ON p.BukuID = b.BukuID WHERE p.UserID = ? AND p.status_peminjaman = 'dipinjam' ORDER BY p.PeminjamanID DESC");
    if ($stA) { mysqli_stmt_bind_param($stA,"i",$userID); mysqli_stmt_execute($stA); $rA=mysqli_stmt_get_result($stA); if($rA) while($row=mysqli_fetch_assoc($rA)) $bukuAktif[]=$row; mysqli_stmt_close($stA); }
}

$pageTitle = 'Profil';
$activePage = 'profil';
include 'header.php';
?>

<div class="m-page">
    <?php include __DIR__ . '/../push-aktifkan.php'; ?>

    <div class="m-profile-header">
        <div class="m-avatar m-avatar-xl">
            <?php if ($punyaFoto): ?>
                <img src="../<?= mAman($foto) ?>" alt="Foto profil">
            <?php else: ?>
                <?= mAman($huruf) ?>
            <?php endif; ?>
        </div>
        <div class="m-profile-name"><?= mAman($namaLengkap) ?></div>
        <div class="m-profile-role"><?= ucfirst($role) ?> &middot; <?= mAman($kelas) ?></div>

        <?php if ($role === 'siswa'): ?>
        <div class="m-profile-badges">
            <span class="m-pill m-pill-gold">
                <i class="bi bi-award"></i>
                Rank #<?= $rank ?>
            </span>
            <span class="m-pill m-pill-blue">
                <i class="bi bi-star-fill" style="font-size:10px;"></i>
                <?= $poin ?> Poin
            </span>
        </div>
        <?php endif; ?>
    </div>

    <div class="m-card">
        <div class="m-table-row">
            <span class="m-table-label">Email</span>
            <span class="m-table-value"><?= mAman($email) ?></span>
        </div>
        <div class="m-table-row">
            <span class="m-table-label"><?= $role === 'admin' ? 'NIP / ID' : 'NIS' ?></span>
            <span class="m-table-value"><?= mAman($nis) ?></span>
        </div>
        <div class="m-table-row">
            <span class="m-table-label">Kelas</span>
            <span class="m-table-value"><?= mAman($kelas) ?></span>
        </div>
        <?php if ($role === 'siswa'): ?>
        <div class="m-table-row">
            <span class="m-table-label">Buku Dibaca</span>
            <span class="m-table-value"><?= $totalDibaca ?></span>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($role === 'siswa' && !empty($bukuAktif)): ?>
    <div class="m-section-title">Sedang Dipinjam</div>
    <div class="m-card">
        <?php foreach ($bukuAktif as $bk): ?>
        <a href="detail-buku.php?id=<?= (int)$bk['BukuID'] ?>" class="m-list-item">
            <img src="<?= mAman(mCoverUrl($bk)) ?>" alt="Cover <?= mAman($bk['judul']) ?>" class="m-thumb" onerror="this.onerror=null;this.src='<?= mAman(mCoverFallback()) ?>'">
            <div class="m-list-content">
                <div class="m-list-title"><?= mAman($bk['judul']) ?></div>
                <div class="m-list-sub">Jatuh tempo: <?= date('d M Y', strtotime($bk['tgl_jatuh_tempo'])) ?></div>
            </div>
            <span class="m-pill m-pill-blue">Dipinjam</span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="m-profile-menu">
        <a href="pengaturan.php" class="m-profile-menu-item">
            <div class="m-profile-menu-icon"><i class="bi bi-gear"></i></div>
            <span>Edit Profil & Pengaturan</span>
        </a>

        <?php if ($role === 'siswa'): ?>
        <a href="riwayat.php" class="m-profile-menu-item">
            <div class="m-profile-menu-icon"><i class="bi bi-clock-history"></i></div>
            <span>Riwayat Peminjaman</span>
        </a>
        <a href="kunjungan.php" class="m-profile-menu-item">
            <div class="m-profile-menu-icon"><i class="bi bi-calendar-event"></i></div>
            <span>Kunjungan Perpustakaan</span>
        </a>
        <a href="leaderboard.php" class="m-profile-menu-item">
            <div class="m-profile-menu-icon"><i class="bi bi-trophy"></i></div>
            <span>Leaderboard Literasi</span>
        </a>
        <?php else: ?>
        <a href="admin.php" class="m-profile-menu-item">
            <div class="m-profile-menu-icon"><i class="bi bi-grid"></i></div>
            <span>Panel Administrator</span>
        </a>
        <a href="laporan-admin.php" class="m-profile-menu-item">
            <div class="m-profile-menu-icon"><i class="bi bi-bar-chart"></i></div>
            <span>Laporan Perpustakaan</span>
        </a>
        <?php endif; ?>

        <a href="../index.php?desktop=1" class="m-profile-menu-item">
            <div class="m-profile-menu-icon"><i class="bi bi-display"></i></div>
            <span>Buka Versi Desktop</span>
        </a>

        <a href="../logout.php" class="m-profile-menu-item" style="color: var(--danger);" onclick="return confirm('Keluar dari akun?')">
            <div class="m-profile-menu-icon" style="background: rgba(220,38,38,0.1); color: var(--danger);">
                <i class="bi bi-box-arrow-right"></i>
            </div>
            <span>Keluar</span>
        </a>
    </div>
</div>

<?php include 'footer.php'; ?>
