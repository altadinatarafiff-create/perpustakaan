<?php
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

$navUsername = $username ?? 'Pengunjung';
$navHuruf = $hurufProfil ?? strtoupper(substr((string)$navUsername, 0, 1));
$navProfile = $linkProfile ?? 'dashboard_siswa.php';
$navRole = $role ?? 'siswa';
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

        <a href="#atas" class="brand" aria-label="Perpustakaan beranda">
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

        <nav class="main-nav" aria-label="Navigasi utama">
            <a href="#katalog">Katalog</a>
            <a href="#pilihan">Pilihan Pustakawan</a>
            <a href="#baru">Buku Baru</a>
            <a href="#kunjungan">Kunjungan</a>
        </nav>

        <div class="header-actions" style="display: flex; align-items: center; gap: 10px;">
            <a href="katalog.php" class="btn btn-outline btn-sm-inline">
                Cari buku
            </a>

            <div class="profile-wrap">
                <button
                    type="button"
                    class="profile-btn"
                    id="profileBtn"
                    aria-expanded="false"
                    aria-haspopup="true"
                >
                    <span class="profile-letter">
                        <?= skaju_nav_aman($navHuruf); ?>
                    </span>
                    <span class="profile-name">
                        Profile
                    </span>
                    <span class="profile-arrow">
                        ▾
                    </span>
                </button>

                <div class="profile-menu" id="profileMenu">
                    <div class="profile-menu-inner" style="padding: 10px;">
                        <div class="profile-menu-header" style="display: flex; align-items: center; gap: 10px;">
                            <span class="profile-letter" style="width: 32px; height: 32px; font-size: 14px; display: flex; align-items: center; justify-content: center; background: var(--grad); color: white; border-radius: 50%;">
                                <?= skaju_nav_aman($navHuruf); ?>
                            </span>
                            <div>
                                <span class="profile-name1" style="font-size: 13px; font-weight: bold; color: #2563eb; display: block;">
                                    <?= skaju_nav_aman($navUsername); ?>
                                </span>
                                <span class="profile-menu-name" style="font-size: 11px; color: #64748b;">
                                    <?= skaju_nav_aman($navRole); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div style="padding: 6px;">
                        <a href="<?= skaju_nav_aman($navProfile); ?>" style="display: flex; align-items: center; gap: 10px; padding: 10px; font-size: 13px; color: inherit; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>Profile</span>
                        </a>

                        <a href="<?= $navRole === 'admin' ? 'dashboard_admin.php' : 'dashboard_siswa.php'; ?>" style="display: flex; align-items: center; gap: 10px; padding: 10px; font-size: 13px; color: inherit; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            <span>Dashboard</span>
                        </a>

                        <a href="katalog.php" style="display: flex; align-items: center; gap: 10px; padding: 10px; font-size: 13px; color: inherit; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span>Katalog</span>
                        </a>

                        <hr style="border: 0; border-top: 1px solid var(--line); margin: 6px 0;">

                        <a href="logout.php" style="display: flex; align-items: center; gap: 10px; padding: 10px; font-size: 13px; color: #dc2626; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            <span>Keluar</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- TOMBOL DARK MODE DI NAVBAR (FIXED STYLING) -->
            <button
                id="themeToggle"
                type="button"
                onclick="toggleTheme()"
                aria-label="Ganti mode tampilan"
                class="navbar-theme-btn"
            >
                <svg id="sunIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: none; width: 18px; height: 18px;">
                    <circle cx="12" cy="12" r="4"/>
                    <path d="M12 2v2m0 16v2m-10-10h2m16 0h2m-3.07-6.93l-1.41 1.41m-10 10l-1.41 1.41m0-12.82l1.41 1.41m10 10l1.41 1.41"/>
                </svg>
                <svg id="moonIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: block; width: 18px; height: 18px;">
                    <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                </svg>
            </button>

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
            <a href="#katalog">Katalog</a>
            <a href="#pilihan">Pilihan Pustakawan</a>
            <a href="#baru">Buku Baru</a>
            <a href="#kunjungan">Kunjungan</a>
            <a href="<?= skaju_nav_aman($navProfile); ?>">Profile</a>
        </nav>
    </div>
</header>

<style>
.navbar-theme-btn {
    width: 38px !important;
    height: 38px !important;
    min-width: 38px !important;
    min-height: 38px !important;
    border-radius: 50% !important;
    background: #ffffff !important;
    color: #1E3A5F !important;
    border: 1px solid #dbeafe !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    cursor: pointer !important;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08) !important;
    transition: transform 0.2s ease, background-color 0.2s ease, color 0.2s ease !important;
    padding: 0 !important;
}

html.dark-mode .navbar-theme-btn {
    background: #1E293B !important;
    color: #FBBF24 !important;
    border-color: #334155 !important;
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
        profileWrap.classList.toggle('open');
        const isOpen = profileWrap.classList.contains('open');
        profileBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    document.addEventListener('click', function (event) {
        if (!profileWrap.contains(event.target)) {
            profileWrap.classList.remove('open');
            profileBtn.setAttribute('aria-expanded', 'false');
        }
    });
});
</script>