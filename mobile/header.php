<?php
/**
 * Mobile Header Component
 * Requires: $pageTitle, session started, $conn
 */
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_notif.php';
require_once __DIR__ . '/helper.php';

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
    $mFoto = ambilFotoProfil($conn, $mUserID);
}
$mPunyaFoto = $mFoto !== '' && file_exists(__DIR__ . '/../' . $mFoto);

// Notifikasi
$mNotifCount = 0;
if ($mLoggedIn && ($mUserID > 0 || $mRole === 'admin')) {
    $mNotifCount = hitungNotifBelumDibaca($conn, $mUserID, $mRole);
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
    <link rel="manifest" href="<?= skaju_url('manifest.json') ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style-mobile.css?v=20261129">
    <script src="<?= skaju_url('push-client.js') ?>"></script>
    <script>
        (function(){
            var t = localStorage.getItem('theme');
            if (t === 'dark' || (!t && matchMedia('(prefers-color-scheme:dark)').matches)) {
                document.documentElement.classList.add('dark');
                document.documentElement.classList.add('dark-mode');
            }
        })();
    </script>
</head>
<body>

<header class="m-header">
    <a href="index.php" class="m-header-brand">
        <img src="../pic/logo-skaju.png" alt="Logo Skaju Pustaka" class="m-header-logo" onerror="this.style.display='none'">
        <div>
            <div class="m-header-title">Skaju Pustaka</div>
            <div class="m-header-sub">Perpustakaan Digital</div>
        </div>
    </a>

    <div class="m-header-actions">
        <?php if ($mLoggedIn): ?>
            <a href="notifikasi.php" class="m-icon-btn" aria-label="Notifikasi">
                <i class="bi bi-bell"></i>
                <?php if ($mNotifCount > 0): ?>
                    <span class="m-badge"><?= $mNotifCount ?></span>
                <?php endif; ?>
            </a>

            <a href="profil.php" class="m-avatar" aria-label="Profil">
                <?php if ($mPunyaFoto): ?>
                    <img src="../<?= mAman($mFoto) ?>" alt="Foto profil">
                <?php else: ?>
                    <?= mAman($mHuruf) ?>
                <?php endif; ?>
            </a>
        <?php else: ?>
            <a href="login.php" class="m-btn m-btn-primary m-btn-sm">Masuk</a>
        <?php endif; ?>

        <button type="button" class="m-icon-btn m-theme-btn" onclick="toggleDark()" aria-label="Ganti mode tampilan">
            <i class="bi bi-sun sun-icon" style="display:none"></i>
            <i class="bi bi-moon moon-icon"></i>
        </button>
    </div>
</header>
