<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

if (!function_exists('skaju_nav_aman')) {
    function skaju_nav_aman($data)
    {
        return htmlspecialchars(
            (string)($data ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

// Ambil data akun yang sedang login dari session
$navRole = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');
$sessUserId = (int)($_SESSION['UserID'] ?? 0);
$navUsername = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'User';
$navHuruf = strtoupper(substr((string)$navUsername, 0, 1));
$navProfile = ($navRole === 'admin') ? 'dashboard_admin.php' : 'dashboard_siswa.php';

// Hitung notifikasi belum dibaca
$jmlNotifUser = hitungNotifBelumDibaca($conn, $sessUserId, $navRole);
$linkNotifikasi = ($navRole === 'admin') ? 'notifikasi-admin.php' : 'notifikasi-siswa.php';
?>

<div class="topbar">
    <div class="container topbar-inner">
        <p>
            Perpustakaan SMK Negeri 7 Batam,
            Senin sampai Jumat, 07.00 sampai 16.00
        </p>
        <p class="topbar-sub">
            Selamat datang, <?= skaju_nav_aman($navUsername); ?>
        </p>
    </div>
</div>

<header class="site-header">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <div class="container header-inner">

        <a href="index.php" class="brand" aria-label="Perpustakaan beranda">
            <img
                src="pic/logobuk.jpg"
                alt="Logo Perpustakaan Skaju"
                class="brand-logo-img"
                width="40"
                height="40"
            >
            <span class="brand-text">
                <span class="brand-title">Perpustakaan Skaju</span>
                <span class="brand-sub">PERPUSTAKAAN DIGITAL</span>
            </span>
        </a>

        <!-- MENU ASLI KATALOG -->
        <nav class="main-nav" aria-label="Navigasi utama">
            <a href="index.php">Beranda</a>
            <a href="katalog.php" class="active">Katalog Buku</a>
            <a href="pilihan.php">Pilihan Pustakawan</a>
        </nav>

        <div class="header-actions" style="display: flex; align-items: center; gap: 10px;">
            <!-- TOMBOL CARI BUKU REVISI: ICON PENCARIAN + TEKS BUKU -->
            <a href="katalog.php" class="btn btn-outline btn-sm-inline" style="display: inline-flex; align-items: center; gap: 6px; padding: 0 14px; height: 38px;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <span>Buku</span>
            </a>

            <!-- ICON NOTIFIKASI LONCENG SVG SEPERTI DI ADMIN -->
            <a
                href="<?= $linkNotifikasi; ?>"
                class="notif-btn"
                aria-label="Pemberitahuan"
                style="position: relative; display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 10px; border: 1px solid #dbeafe; background: #fff; color: #1e293b; text-decoration: none;"
            >
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                <?php if ($jmlNotifUser > 0): ?>
                    <span style="position: absolute; top: -3px; right: -3px; background: #dc2626; color: #ffffff; font-size: 10px; font-weight: 700; min-width: 18px; height: 18px; border-radius: 99px; display: flex; align-items: center; justify-content: center; padding: 0 3px; border: 2px solid #fff;">
                        <?= $jmlNotifUser; ?>
                    </span>
                <?php endif; ?>
            </a>

            <!-- PROFIL DENGAN NAMA ASLI SESI -->
            <div class="profile-wrap">
                <button
                    type="button"
                    class="profile-btn"
                    id="profileBtn"
                    aria-expanded="false"
                    aria-haspopup="true"
                    style="display: flex; align-items: center; gap: 8px; background: transparent; border: 0; cursor: pointer; padding: 0;"
                >
                    <span class="profile-letter" style="width: 34px; height: 34px; border-radius: 50%; background: #2563eb; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px;">
                        <?= skaju_nav_aman($navHuruf); ?>
                    </span>
                    <span class="profile-name" style="font-size: 13px; font-weight: 600; color: #2563eb; max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        <?= skaju_nav_aman($navUsername); ?>
                    </span>
                    <span class="profile-arrow" style="font-size: 11px; color: #64748b;">
                        ▾
                    </span>
                </button>

                <div class="profile-menu" id="profileMenu" style="position: absolute; right: 0; top: calc(100% + 8px); width: 200px; background: #fff; border: 1px solid #dbeafe; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); padding: 8px; display: none; z-index: 100;">
                    <a href="<?= skaju_nav_aman($navProfile); ?>" style="display: flex; align-items: center; gap: 10px; padding: 9px 12px; font-size: 13px; color: #1e293b; text-decoration: none; border-radius: 8px;">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="<?= $linkNotifikasi; ?>" style="display: flex; align-items: center; gap: 10px; padding: 9px 12px; font-size: 13px; color: #1e293b; text-decoration: none; border-radius: 8px;">
                        <i class="bi bi-bell"></i>
                        <span>Notifikasi</span>
                    </a>
                    <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 6px 0;">
                    <a href="logout.php" style="display: flex; align-items: center; gap: 10px; padding: 9px 12px; font-size: 13px; color: #dc2626; text-decoration: none; border-radius: 8px;">
                        <i class="bi bi-box-arrow-right"></i>
                        <span style="color: #dc2626 !important;">Keluar</span>
                    </a>
                </div>
            </div>

            <!-- TOMBOL DARK MODE SEJAJAR DI KANAN PROFIL -->
            <button
                id="themeToggle"
                type="button"
                onclick="toggleTheme()"
                aria-label="Ganti mode tampilan"
                style="width: 38px; height: 38px; border-radius: 50%; background: #ffffff; color: #1E3A5F; border: 1px solid #dbeafe; display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; flex-shrink: 0;"
            >
                <svg id="sunIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: none; width: 18px; height: 18px; pointer-events: none;">
                    <circle cx="12" cy="12" r="4"/>
                    <path d="M12 2v2m0 16v2m-10-10h2m16 0h2m-3.07-6.93l-1.41 1.41m-10 10l-1.41 1.41m0-12.82l1.41 1.41m10 10l1.41 1.41"/>
                </svg>
                <svg id="moonIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: block; width: 18px; height: 18px; pointer-events: none;">
                    <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                </svg>
            </button>

            <!-- TOMBOL MENU MOBILE -->
            <button
                id="menu-btn"
                type="button"
                class="menu-btn"
                aria-expanded="false"
                aria-controls="menu-mobile"
                aria-label="Buka menu"
            >
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M3 5h14M3 10h14M3 15h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
            </button>
        </div>

    </div>

    <div id="menu-mobile" class="mobile-menu">
        <nav class="mobile-nav" aria-label="Navigasi seluler">
            <a href="index.php">Beranda</a>
            <a href="katalog.php">Katalog Buku</a>
            <a href="pilihan.php">Pilihan Pustakawan</a>
            <a href="<?= $linkNotifikasi; ?>">Notifikasi (<?= $jmlNotifUser; ?>)</a>
            <a href="<?= skaju_nav_aman($navProfile); ?>">Dashboard</a>
            <a href="logout.php" style="color: #dc2626;">Keluar</a>
        </nav>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const profileBtn = document.getElementById('profileBtn');
    const profileMenu = document.getElementById('profileMenu');
    const profileWrap = document.querySelector('.profile-wrap');

    if (!profileBtn || !profileMenu || !profileWrap) return;

    profileBtn.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();
        const isOpen = profileMenu.style.display === 'block';
        profileMenu.style.display = isOpen ? 'none' : 'block';
        profileBtn.setAttribute('aria-expanded', !isOpen);
    });

    document.addEventListener('click', function (event) {
        if (!profileWrap.contains(event.target)) {
            profileMenu.style.display = 'none';
            profileBtn.setAttribute('aria-expanded', 'false');
        }
    });
});
</script>