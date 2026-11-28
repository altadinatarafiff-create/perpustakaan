<?php
/**
 * Mobile Header Component
 * Requires: $pageTitle, session started, $conn
 */
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_notif.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$mUserID   = (int)($_SESSION['UserID'] ?? 0);
$mUsername = $_SESSION['username'] ?? 'Pengguna';
$mRole     = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');
$mHuruf    = strtoupper(substr($mUsername, 0, 1));
$mPageTitle = $pageTitle ?? 'Skaju Pustaka';
$mLoggedIn  = isset($_SESSION['login']) && $_SESSION['login'] === true;

// Foto profil
$mFoto = '';
if ($mLoggedIn && $mUserID > 0) {
    $stFoto = mysqli_prepare($conn, "SELECT foto FROM user WHERE UserID = ? LIMIT 1");
    if ($stFoto) {
        mysqli_stmt_bind_param($stFoto, "i", $mUserID);
        mysqli_stmt_execute($stFoto);
        $rFoto = mysqli_stmt_get_result($stFoto);
        if ($rFoto && ($fRow = mysqli_fetch_assoc($rFoto))) {
            $mFoto = $fRow['foto'] ?? '';
        }
        mysqli_stmt_close($stFoto);
    }
}
$mPunyaFoto = $mFoto !== '' && file_exists(__DIR__ . '/../' . $mFoto);

// Notifikasi
$mNotifCount = 0;
if ($mLoggedIn && $mUserID > 0) {
    $mNotifCount = hitungNotifBelumDibaca($conn, $mUserID, $mRole);
}

function mAman($s) {
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="theme-color" content="#2563EB">
    <title><?= mAman($mPageTitle) ?> | Skaju Pustaka Mobile</title>
    <link rel="stylesheet" href="style-mobile.css">
    <script>
        (function(){
            var t = localStorage.getItem('theme');
            if (t === 'dark' || (!t && matchMedia('(prefers-color-scheme:dark)').matches))
                document.documentElement.classList.add('dark');
        })();
    </script>
</head>
<body>

<!-- MOBILE HEADER -->
<header class="m-header">
    <a href="index.php" class="m-header-brand">
        <img src="../pic/logo-skaju.png" alt="Logo" class="m-header-logo" onerror="this.style.display='none'">
        <div>
            <div class="m-header-title">Skaju Pustaka</div>
            <div class="m-header-sub">Perpustakaan Digital</div>
        </div>
    </a>

    <div class="m-header-actions">
        <?php if ($mLoggedIn): ?>
            <!-- Notifikasi -->
            <a href="notifikasi.php" class="m-icon-btn" aria-label="Notifikasi">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                <?php if ($mNotifCount > 0): ?>
                    <span class="m-badge"><?= $mNotifCount ?></span>
                <?php endif; ?>
            </a>

            <!-- Profile -->
            <a href="profil.php" class="m-avatar" aria-label="Profil">
                <?php if ($mPunyaFoto): ?>
                    <img src="../<?= mAman($mFoto) ?>" alt="Foto">
                <?php else: ?>
                    <?= mAman($mHuruf) ?>
                <?php endif; ?>
            </a>
        <?php else: ?>
            <a href="login.php" class="m-btn m-btn-primary m-btn-sm">Masuk</a>
        <?php endif; ?>

        <!-- Dark Mode Toggle -->
        <button class="m-icon-btn" onclick="toggleDark()" aria-label="Toggle Mode">
            <svg class="sun-icon" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="display:none"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>
            <svg class="moon-icon" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
        </button>
    </div>
</header>
