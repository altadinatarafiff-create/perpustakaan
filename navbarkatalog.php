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
$navHuruf = $hurufProfil
    ?? strtoupper(substr((string)$navUsername, 0, 1));
$navProfile = $linkProfile ?? 'dashboard_siswa.php';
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
            <a href="index.php">beranda</a>
            <a href="#pilihan">Pilihan Pustakawan</a>
            <a href="#kolaborasi">Kolaborasi</a>
            <a href="#baru">Buku Baru</a>
            <a href="#kunjungan">Kunjungan</a>
        </nav>

        <div class="header-actions">
            <a href="katalog.php" class="btn btn-outline btn-sm-inline">
                Cari buku
            </a>

            <a href="<?= skaju_nav_aman($navProfile); ?>" class="profile-btn">
                <span class="profile-letter">
                    <?= skaju_nav_aman($navHuruf); ?>
                </span>
                <span class="profile-name">Profile</span>
            </a>

            <button
                id="menu-btn"
                type="button"
                class="menu-btn"
                aria-expanded="false"
                aria-controls="menu-mobile"
                aria-label="Buka menu"
            >
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path
                        d="M3 5h14M3 10h14M3 15h14"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                    />
                </svg>
            </button>
        </div>

    </div>

    <div id="menu-mobile" class="mobile-menu">
        <nav class="mobile-nav" aria-label="Navigasi seluler">
            <a href="#katalog">Katalog</a>
            <a href="#pilihan">Pilihan Pustakawan</a>
            <a href="#kolaborasi">Kolaborasi</a>
            <a href="#baru">Buku Baru</a>
            <a href="#kunjungan">Kunjungan</a>
            <a href="<?= skaju_nav_aman($navProfile); ?>">Profile</a>
        </nav>
    </div>
</header>
