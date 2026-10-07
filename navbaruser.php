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
            <a href="#baru">Katalog</a>
            <a href="#pilihan">Pilihan Pustakawan</a>
            <a href="#baru">Buku Baru</a>
            <a href="#kunjungan">Kunjungan</a>
        </nav>

        <div class="header-actions">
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


    <div
        class="profile-menu"
        id="profileMenu"
    >
    <div class="profile-menu-inner">
    <div class="profile-menu-header">
        <span class="profile-letter">
            <?= skaju_nav_aman($navHuruf); ?>
        </span>
        <span class="profile-name1">
            <?= skaju_nav_aman($navUsername); ?>
        </span>
</div>
<span class="profile-menu-name">
    <?= skaju_nav_aman($navRole); ?>
</span>
    </div>
        <a href="<?= skaju_nav_aman($navProfile); ?>">
            <span>Profile</span>
        </a>
        <a href="<?= $navRole === 'admin'
    ? 'dashboard_admin.php'
    : 'dashboard_siswa.php'; ?>">
    <span>Dashboard</span>
</a>

        <a href="katalog.php">
            <span>Katalog</span>
        </a>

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
            <a href="#baru">Katalog</a>
            <a href="#pilihan">Pilihan Pustakawan</a>
            <a href="#kolaborasi">Kolaborasi</a>
            <a href="#baru">Buku Baru</a>
            <a href="#kunjungan">Kunjungan</a>
            <a href="<?= skaju_nav_aman($navProfile); ?>">Profile</a>
        </nav>
    </div>
</header>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const profileBtn = document.getElementById('profileBtn');
    const profileMenu = document.getElementById('profileMenu');
    const profileWrap = document.querySelector('.profile-wrap');

    if (!profileBtn || !profileMenu || !profileWrap) {
        console.log('Profile dropdown tidak ditemukan.');
        return;
    }

    profileBtn.addEventListener('click', function (event) {

        event.preventDefault();
        event.stopPropagation();

        profileWrap.classList.toggle('open');

        const isOpen =
            profileWrap.classList.contains('open');

        profileBtn.setAttribute(
            'aria-expanded',
            isOpen ? 'true' : 'false'
        );

    });


    document.addEventListener('click', function (event) {

        if (!profileWrap.contains(event.target)) {

            profileWrap.classList.remove('open');

            profileBtn.setAttribute(
                'aria-expanded',
                'false'
            );

        }

    });

});
</script>
