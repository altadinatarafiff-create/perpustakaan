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

// Nama panggilan untuk tombol (jika panjang, ambil kata pertama + ...)
$pecahNama = explode(' ', trim($navUsername));
$namaPanggilan = $pecahNama[0];
if (count($pecahNama) > 1) {
    $namaTampilTombol = $namaPanggilan . '...';
} else {
    $namaTampilTombol = $namaPanggilan;
}

// Hitung notifikasi belum dibaca
$jmlNotifUser = hitungNotifBelumDibaca($conn, $sessUserId, $navRole);
$linkNotifikasi = ($navRole === 'admin') ? 'notifikasi-admin.php' : 'notifikasi-siswa.php';
?>

<div class="topbar">
    <div class="container topbar-inner">
        <p>
            Perpustakaan SMK Negeri 7 Batam,
            Senin sampai Jumat, 07.00 sampai 15.30 WIB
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

        <!-- MENU KATALOG -->
        <nav class="main-nav" aria-label="Navigasi utama">
            <a href="index.php">Beranda</a>
            <a href="katalog.php" class="active">Katalog Buku</a>
            <a href="pilihan.php">Pilihan Pustakawan</a>
        </nav>

        <div class="header-actions" style="display: flex; align-items: center; gap: 10px;">
            <!-- TOMBOL BUKU DENGAN ICON PENCARIAN -->
            <a href="katalog.php" class="btn btn-outline" style="display: inline-flex; align-items: center; gap: 6px; padding: 0 14px; height: 38px; min-height: 38px; border-radius: 10px; font-size: 13px;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <span>Buku</span>
            </a>

            <!-- ICON NOTIFIKASI LONCENG SVG -->
            <a
                href="<?= $linkNotifikasi; ?>"
                class="notif-btn"
                aria-label="Pemberitahuan"
                style="position: relative; display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 10px; border: 1px solid #dbeafe; background: #fff; color: #1e293b; text-decoration: none;"
            >
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                <?php if ($jmlNotifUser > 0): ?>
                    <span style="position: absolute; top: -3px; right: -3px; background: #dc2626; color: #ffffff; font-size: 10px; font-weight: 700; min-width: 18px; height: 18px; border-radius: 99px; display: flex; align-items: center; justify-content: center; padding: 0 3px; border: 2px solid #fff;">
                        <?= $jmlNotifUser; ?>
                    </span>
                <?php endif; ?>
            </a>

            <!-- DROPDOWN PROFIL -->
            <div class="profile-wrap">
                <button
                    type="button"
                    class="profile-btn"
                    id="profileBtn"
                    aria-expanded="false"
                    aria-haspopup="true"
                    style="display: flex; align-items: center; gap: 8px; background: transparent; border: 0; cursor: pointer; padding: 0;"
                >
                    <span class="profile-letter" style="width: 38px; height: 38px; border-radius: 50%; background: #2563eb; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 15px;">
                        <?= skaju_nav_aman($navHuruf); ?>
                    </span>
                    <span class="profile-name" style="font-size: 13px; font-weight: 600; color: #2563eb; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        <?= skaju_nav_aman($namaTampilTombol); ?>
                    </span>
                    <span class="profile-arrow" style="font-size: 11px; color: #64748b;">
                        ▾
                    </span>
                </button>

                <div class="profile-menu" id="profileMenu" style="position: absolute; right: 0; top: calc(100% + 8px); width: 230px; background: #fff; border: 1px solid #dbeafe; border-radius: 14px; box-shadow: 0 12px 30px rgba(15, 23, 42, 0.15); padding: 8px; display: none; z-index: 100;">
                    <div class="profile-menu-inner" style="padding: 10px; border-bottom: 1px solid #dbe5f0;">
                        <div class="profile-menu-header" style="display: flex; align-items: center; gap: 10px;">
                            <span class="profile-letter" style="width: 34px; height: 34px; font-size: 14px; display: flex; align-items: center; justify-content: center; background: #2563eb; color: white; border-radius: 50%; font-weight: bold;">
                                <?= skaju_nav_aman($navHuruf); ?>
                            </span>
                            <div style="overflow: hidden;">
                                <span class="profile-name1" style="font-size: 13px; font-weight: bold; color: #2563eb; display: block; overflow-wrap: break-word; line-height: 1.3;">
                                    <?= skaju_nav_aman($navUsername); ?>
                                </span>
                                <span class="profile-menu-name" style="font-size: 11px; color: #64748b;">
                                    <?= skaju_nav_aman($navRole); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div style="padding: 6px 0 0;">
                        <a href="<?= skaju_nav_aman($navProfile); ?>" style="display: flex; align-items: center; gap: 10px; padding: 10px 12px; font-size: 13px; color: inherit; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>Profile</span>
                        </a>

                        <a href="<?= $navRole === 'admin' ? 'dashboard_admin.php' : 'dashboard_siswa.php'; ?>" style="display: flex; align-items: center; gap: 10px; padding: 10px 12px; font-size: 13px; color: inherit; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            <span>Dashboard</span>
                        </a>

                        <a href="katalog.php" style="display: flex; align-items: center; gap: 10px; padding: 10px 12px; font-size: 13px; color: inherit; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span>Katalog</span>
                        </a>

                        <!-- MENU PENGATURAN -->
                        <a href="pengaturan.php" style="display: flex; align-items: center; gap: 10px; padding: 10px 12px; font-size: 13px; color: inherit; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="3"></circle>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"></path>
                            </svg>
                            <span>Pengaturan</span>
                        </a>

                        <hr style="border: 0; border-top: 1px solid #dbe5f0; margin: 6px 0;">

                        <!-- KELUAR MERAH BESERTA ICONNYA -->
                        <a href="logout.php" style="display: flex; align-items: center; gap: 10px; padding: 10px 12px; font-size: 13px; color: #dc2626 !important; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="#dc2626" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            <span style="color: #dc2626 !important; font-weight: 600;">Keluar</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- TOMBOL DARK MODE -->
            <button
                id="themeToggle"
                type="button"
                onclick="toggleTheme()"
                aria-label="Ganti mode tampilan"
                style="width: 38px; height: 38px; min-width: 38px; min-height: 38px; border-radius: 50%; background: #ffffff; color: #1E3A5F; border: 1px solid #dbeafe; display: flex; align-items: center; justify-content: center; cursor: pointer; padding: 0; transition: all 0.25s ease;"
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
            <a href="pengaturan.php">Pengaturan</a>
            <a href="logout.php" style="color: #dc2626;">Keluar</a>
        </nav>
    </div>
</header>

<style>
/* =========================================================
   STYLE STANDAR TOPBAR
========================================================= */
.topbar {
    background: #0052b4 !important;
    color: #ffffff !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.18) !important;
}

.topbar-sub {
    color: #e0f2fe !important;
}

/* =========================================================
   SAAT DARK MODE AKTIF: KUNCI WARNA IDENTIK DENGAN NAVBARUSER & INDEX
========================================================= */
html.dark-mode .topbar,
html.dark .topbar {
    background: #0052b4 !important;
    color: #ffffff !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.18) !important;
}

html.dark-mode .topbar-sub,
html.dark .topbar-sub {
    color: #e0f2fe !important;
}

html.dark-mode .site-header,
html.dark .site-header {
    background: rgba(15, 23, 42, 0.96) !important;
    border-bottom: 1px solid #334155 !important;
}

html.dark-mode .brand-title,
html.dark .brand-title {
    color: #F1F5F9 !important;
}

html.dark-mode .brand-sub,
html.dark .brand-sub {
    color: #94A3B8 !important;
}

html.dark-mode .main-nav a,
html.dark .main-nav a {
    color: #CBD5E1 !important;
}

html.dark-mode .main-nav a:hover,
html.dark .main-nav a:hover {
    color: #38BDF8 !important;
    background: rgba(56, 189, 248, 0.12) !important;
}

html.dark-mode .main-nav a.active,
html.dark-mode .main-nav a[aria-current="page"],
html.dark .main-nav a.active,
html.dark .main-nav a[aria-current="page"] {
    color: #38BDF8 !important;
    background: rgba(56, 189, 248, 0.15) !important;
    font-weight: 700 !important;
}

html.dark-mode .profile-name,
html.dark .profile-name {
    color: #F1F5F9 !important;
}

html.dark-mode .profile-arrow,
html.dark .profile-arrow {
    color: #94A3B8 !important;
}

html.dark-mode #themeToggle,
.dark #themeToggle {
    background: transparent !important;
    color: #fbbf24 !important;
    border-color: rgba(251, 191, 36, 0.35) !important;
    box-shadow: 0 0 12px rgba(251, 191, 36, 0.15) !important;
}

html.dark-mode #sunIcon,
.dark #sunIcon {
    display: block !important;
}

html.dark-mode #moonIcon,
.dark #moonIcon {
    display: none !important;
}

html.dark-mode .notif-btn,
.dark .notif-btn {
    background: #1e293b !important;
    border-color: #334155 !important;
    color: #7dd3fc !important;
}

html.dark-mode .profile-menu,
.dark .profile-menu {
    background: #1e293b !important;
    border-color: #334155 !important;
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.45) !important;
}

html.dark-mode .profile-menu a,
.dark .profile-menu a {
    color: #f1f5f9 !important;
}

html.dark-mode .profile-menu a:hover,
.dark .profile-menu a:hover {
    background: #263449 !important;
}

html.dark-mode .profile-menu-inner,
.dark .profile-menu-inner {
    border-bottom-color: #334155 !important;
}
</style>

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

    const menuBtn = document.getElementById('menu-btn');
    const mobileMenu = document.getElementById('menu-mobile');
    if (menuBtn && mobileMenu) {
        menuBtn.addEventListener('click', function () {
            const isOpen = menuBtn.getAttribute('aria-expanded') === 'true';
            menuBtn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            mobileMenu.classList.toggle('open', !isOpen);
        });
    }
});
</script>