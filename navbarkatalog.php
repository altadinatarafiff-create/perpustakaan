<?php

if (!function_exists('skaju_katalog_aman')) {

    function skaju_katalog_aman($data)
    {
        return htmlspecialchars(
            (string)($data ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

$username = $username ?? 'Siswa';
$hurufProfil = strtoupper(substr((string)$username, 0, 1));
$role = $role ?? 'siswa';
$linkProfile = ($role === 'admin') ? 'dashboard_admin.php' : 'dashboard_siswa.php';

?>

<div class="topbar">
    <div class="container topbar-inner">
        <p>
            Perpustakaan SMK Negeri 7 Batam,
            Senin sampai Jumat, 07.00 sampai 16.00
        </p>
        <p class="topbar-sub">
            Selamat datang, <?= skaju_katalog_aman($username); ?>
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

        <nav class="main-nav" aria-label="Navigasi katalog">
            <a href="index.php">Beranda</a>
            <a href="katalog.php">Katalog Buku</a>
            <a href="pilihan.php">Pilihan Pustakawan</a>
        </nav>

        <div class="header-actions" style="display: flex; align-items: center; gap: 10px;">
            <a href="katalog.php" class="btn btn-outline btn-sm-inline">
                Cari buku
            </a>

            <!-- IKON NOTIFIKASI -->
            <a
                href="notifiksi-siswa.php"
                aria-label="Pusat Notifikasi"
                style="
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
                    position: relative !important;
                    text-decoration: none !important;
                    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08) !important;
                "
                title="Notifikasi"
            >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                <span style="
                    position: absolute;
                    top: 6px;
                    right: 6px;
                    width: 8px;
                    height: 8px;
                    background-color: #dc2626;
                    border-radius: 50%;
                    border: 1px solid #ffffff;
                "></span>
            </a>

            <div class="profile-wrap">
                <button
                    type="button"
                    class="profile-btn"
                    id="profileBtnKatalog"
                    aria-expanded="false"
                    aria-haspopup="true"
                >
                    <span class="profile-letter">
                        <?= skaju_katalog_aman($hurufProfil); ?>
                    </span>
                    <span class="profile-name">
                        Profile
                    </span>
                    <span class="profile-arrow">
                        ▾
                    </span>
                </button>

                <div class="profile-menu" id="profileMenuKatalog">
                    <div class="profile-menu-inner" style="padding: 10px;">
                        <div class="profile-menu-header" style="display: flex; align-items: center; gap: 10px;">
                            <span class="profile-letter" style="width: 32px; height: 32px; font-size: 14px; display: flex; align-items: center; justify-content: center; background: var(--grad); color: white; border-radius: 50%;">
                                <?= skaju_katalog_aman($hurufProfil); ?>
                            </span>
                            <div>
                                <span class="profile-name1" style="font-size: 13px; font-weight: bold; color: #2563eb; display: block;">
                                    <?= skaju_katalog_aman($username); ?>
                                </span>
                                <span class="profile-menu-name" style="font-size: 11px; color: #64748b;">
                                    <?= skaju_katalog_aman($role); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div style="padding: 6px;">
                        <a href="<?= skaju_katalog_aman($linkProfile); ?>" style="display: flex; align-items: center; gap: 10px; padding: 10px; font-size: 13px; color: inherit; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>Profile</span>
                        </a>

                        <a href="<?= $role === 'admin' ? 'dashboard_admin.php' : 'dashboard_siswa.php'; ?>" style="display: flex; align-items: center; gap: 10px; padding: 10px; font-size: 13px; color: inherit; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            <span>Dashboard</span>
                        </a>

                        <hr style="border: 0; border-top: 1px solid var(--line); margin: 6px 0;">

                        <a href="logout.php" style="display: flex; align-items: center; gap: 10px; padding: 10px; font-size: 13px; color: #dc2626; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            <span style="color: #dc2626 !important;">Keluar</span>
                        </a>
                    </div>
                </div>
            </div>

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
        <nav class="mobile-nav" aria-label="Navigasi seluler katalog">
            <a href="index.php">Beranda</a>
            <a href="katalog.php">Katalog Buku</a>
            <a href="pilihan.php">Pilihan Pustakawan</a>
            <a href="notifiksi-siswa.php">Notifikasi</a>
            <a href="logout.php">Keluar</a>
        </nav>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const profileBtn = document.getElementById('profileBtnKatalog');
    const profileMenu = document.getElementById('profileMenuKatalog');
    const profileWrap = profileBtn ? profileBtn.closest('.profile-wrap') : null;

    if (!profileBtn || !profileMenu || !profileWrap) return;

    profileBtn.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();
        profileWrap.classList.toggle('open');
        profileBtn.setAttribute('aria-expanded', profileWrap.classList.contains('open') ? 'true' : 'false');
    });

    document.addEventListener('click', function (event) {
        if (!profileWrap.contains(event.target)) {
            profileWrap.classList.remove('open');
            profileBtn.setAttribute('aria-expanded', 'false');
        }
    });
});
</script>