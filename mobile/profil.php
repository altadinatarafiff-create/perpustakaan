<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_notif.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php"); exit;
}

$userID   = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'User';
$role     = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');

// Ambil data user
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

// Stats siswa
$poin = 0; $rank = '-'; $totalDibaca = 0;
if ($role === 'siswa') {
    $dataRank = ambilPeringkatDanPoinSiswa($conn, $userID);
    $poin = $dataRank['poin'];
    $rank = $dataRank['rank'];

    $st = mysqli_prepare($conn, "SELECT COUNT(*) as t FROM peminjaman WHERE UserID = ? AND status_peminjaman = 'kembali'");
    if ($st) { mysqli_stmt_bind_param($st,"i",$userID); mysqli_stmt_execute($st); $r=mysqli_stmt_get_result($st); if($r && $row=mysqli_fetch_assoc($r)) $totalDibaca=(int)$row['t']; mysqli_stmt_close($st); }
}

$pageTitle = 'Profil';
$activePage = 'profil';
include 'header.php';
?>

<div class="m-page">
    <!-- PROFILE HEADER -->
    <div class="m-profile-header m-animate">
        <div class="m-avatar m-avatar-xl">
            <?php if ($punyaFoto): ?>
                <img src="../<?= mAman($foto) ?>" alt="Foto">
            <?php else: ?>
                <?= mAman($huruf) ?>
            <?php endif; ?>
        </div>
        <div class="m-profile-name"><?= mAman($namaLengkap) ?></div>
        <div class="m-profile-role"><?= ucfirst($role) ?> • <?= mAman($kelas) ?></div>

        <?php if ($role === 'siswa'): ?>
        <div class="m-profile-badges">
            <span class="m-pill m-pill-gold">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 9H4.5a2.5 2.5 0 010-5H6M18 9h1.5a2.5 2.5 0 000-5H18M4 22h16M18 2H6v7a6 6 0 0012 0V2z"/></svg>
                Rank #<?= $rank ?>
            </span>
            <span class="m-pill m-pill-blue">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                <?= $poin ?> Poin
            </span>
        </div>
        <?php endif; ?>
    </div>

    <!-- INFO CARD -->
    <div class="m-card m-animate m-animate-delay-1">
        <div class="m-table-row">
            <span class="m-table-label">Email</span>
            <span class="m-table-value"><?= mAman($email) ?></span>
        </div>
        <div class="m-table-row">
            <span class="m-table-label">NIS</span>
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

    <!-- MENU -->
    <div class="m-profile-menu m-animate m-animate-delay-2">
        <a href="../profil.php" class="m-profile-menu-item">
            <div class="m-profile-menu-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </div>
            Edit Profil
        </a>

        <?php if ($role === 'siswa'): ?>
        <a href="../pengaturan.php" class="m-profile-menu-item">
            <div class="m-profile-menu-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/></svg>
            </div>
            Pengaturan
        </a>
        <?php endif; ?>

        <a href="../index.php" class="m-profile-menu-item">
            <div class="m-profile-menu-icon" style="background: var(--primary-light);">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            </div>
            Versi Desktop
        </a>

        <a href="../logout.php" class="m-profile-menu-item" style="color: var(--danger);" onclick="return confirm('Keluar dari akun?')">
            <div class="m-profile-menu-icon" style="background: rgba(220,38,38,0.1); color: var(--danger);">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            </div>
            Keluar
        </a>
    </div>
</div>

<?php include 'footer.php'; ?>
