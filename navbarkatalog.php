<?php

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

if (!function_exists('skaju_siswa_aman')) {

    function skaju_siswa_aman($data)
    {
        return htmlspecialchars(
            (string)($data ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

$siswaNama = $siswaNama ?? $_SESSION['username'] ?? 'Siswa';
$siswaHuruf = strtoupper(substr((string)$siswaNama, 0, 1));
$activePage = $activePage ?? 'katalog';

// Ambil ID dan peran user untuk menghitung notif
$userRole = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');
$sessUserId = (int)($_SESSION['UserID'] ?? 0);
$jmlNotif = hitungNotifBelumDibaca($conn, $sessUserId, $userRole);
$linkNotif = ($userRole === 'admin') ? 'notifikasi-admin.php' : 'notifikasi-siswa.php';

function skaju_siswa_aktif($nama, $aktif)
{
    return $nama === $aktif ? ' aria-current="page"' : '';
}

?>

<!-- =========================================================
     TOPBAR SISWA
========================================================= -->

<div class="topbar">

    <div class="container topbar-inner">

        <p>
            Perpustakaan SMK Negeri 7 Batam
        </p>

        <p class="topbar-sub">
            Masuk sebagai <?= skaju_siswa_aman($siswaNama); ?> (<?= skaju_siswa_aman($userRole); ?>)
        </p>

    </div>

</div>


<!-- =========================================================
     NAVBAR SISWA
========================================================= -->

<header class="site-header">

    <div class="container header-inner">

        <!-- BRAND -->

        <a
            href="dashboard_siswa.php"
            class="brand"
            aria-label="Dashboard siswa"
        >

            <img
                src="pic/logobuk.jpg"
                alt="Logo Perpustakaan Skaju"
                class="brand-logo-img"
                width="40"
                height="40"
            >

            <span class="brand-text">

                <span class="brand-title">
                    Perpustakaan Skaju
                </span>
            </span>

        </a>


        <!-- NAVIGASI DESKTOP -->

        <nav
            class="main-nav"
            aria-label="Navigasi siswa"
        >

            <a
                href="index.php"
                <?= skaju_siswa_aktif('beranda', $activePage); ?>
            >
                Beranda
            </a>

            <a
                href="dashboard_siswa.php"
                <?= skaju_siswa_aktif('dashboard', $activePage); ?>
            >
                Dashboard
            </a>

            <a
                href="katalog.php"
                <?= skaju_siswa_aktif('katalog', $activePage); ?>
            >
                Katalog
            </a>

            <a
                href="peminjaman-siswa.php"
                <?= skaju_siswa_aktif('peminjaman', $activePage); ?>
            >
                Peminjaman
            </a>

            <a
                href="riwayat-peminjaman.php"
                <?= skaju_siswa_aktif('riwayat', $activePage); ?>
            >
                Riwayat
            </a>

            <a
                href="kunjungan-siswa.php"
                <?= skaju_siswa_aktif('kunjungan', $activePage); ?>
            >
                Kunjungan
            </a>

        </nav>


        <!-- ACTION -->

        <div class="header-actions">

            <!-- ICON NOTIFIKASI -->
            <a
                href="<?= $linkNotif; ?>"
                class="notif-btn"
                aria-label="Notifikasi"
                style="position: relative; display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 10px; border: 1px solid #dbeafe; background: #fff; color: #2563eb; text-decoration: none;"
            >
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                <?php if ($jmlNotif > 0): ?>
                    <span style="position: absolute; top: -3px; right: -3px; background: #dc2626; color: #ffffff; font-size: 10px; font-weight: 700; min-width: 18px; height: 18px; border-radius: 99px; display: flex; align-items: center; justify-content: center; padding: 0 3px; border: 2px solid #fff;">
                        <?= $jmlNotif; ?>
                    </span>
                <?php endif; ?>
            </a>

            <a
                href="dashboard_siswa.php"
                class="profile-btn"
            >

                <span class="profile-letter">
                    <?= skaju_siswa_aman($siswaHuruf); ?>
                </span>

                <span class="profile-name">
                    <?= skaju_siswa_aman($siswaNama); ?>
                </span>

            </a>


            <a
                href="logout.php"
                class="btn btn-outline btn-sm-inline"
            >
                Keluar
            </a>


            <!-- MOBILE MENU BUTTON -->

            <button
                id="menu-btn"
                type="button"
                class="menu-btn"
                aria-expanded="false"
                aria-controls="menu-mobile"
                aria-label="Buka menu"
            >

                <svg
                    width="20"
                    height="20"
                    viewBox="0 0 20 20"
                    fill="none"
                    aria-hidden="true"
                >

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


    <!-- =====================================================
         MOBILE MENU
    ====================================================== -->

    <div
        id="menu-mobile"
        class="mobile-menu"
    >

        <nav
            class="mobile-nav"
            aria-label="Navigasi seluler siswa"
        >

            <a href="index.php">
                Beranda
            </a>

            <a href="dashboard_siswa.php">
                Dashboard
            </a>

            <a href="<?= $linkNotif; ?>">
                Notifikasi (<?= $jmlNotif; ?>)
            </a>

            <a href="katalog.php">
                Katalog
            </a>

            <a href="peminjaman-siswa.php">
                Peminjaman
            </a>

            <a href="riwayat-peminjaman.php">
                Riwayat
            </a>

            <a href="kunjungan-siswa.php">
                Kunjungan
            </a>

            <a href="logout.php">
                Keluar
            </a>

        </nav>

    </div>

</header>


<!-- =========================================================
     STYLE KHUSUS NAVBAR SISWA
========================================================= -->

<style>

    /* =====================================================
       TOPBAR
    ===================================================== */

    .topbar {
        background: #eff6ff;
        color: #2563eb;
        border-bottom: 1px solid #dbeafe;
    }

    .topbar-sub {
        color: #64748b;
    }


    /* =====================================================
       NAVBAR LIGHT
    ===================================================== */

    .site-header {
        background: rgba(255, 255, 255, 0.94);
        border-bottom: 1px solid #dbeafe;
    }

    .main-nav a {
        color: #475569;
    }

    .main-nav a:hover {
        color: #2563eb !important;
        background: rgba(37, 99, 235, 0.08);
    }

    .main-nav a[aria-current="page"] {
        color: #2563eb !important;
        background: rgba(37, 99, 235, 0.10);
        font-weight: 700;
    }


    /* =====================================================
       PROFILE
    ===================================================== */

    .profile-btn {
        transition: all 0.2s ease;
    }

    .profile-letter {
        background: #dbeafe !important;
        color: #2563eb !important;
    }

    .profile-btn:hover .profile-letter {
        background: #bfdbfe !important;
    }


    /* =====================================================
       BUTTON KELUAR
    ===================================================== */

    .btn-outline {
        color: #2563eb !important;
        border-color: #bfdbfe !important;
        background: transparent;
    }

    .btn-outline:hover {
        color: #1d4ed8 !important;
        background: #eff6ff !important;
        border-color: #93c5fd !important;
    }


    /* =====================================================
       DARK MODE — BIRU, BUKAN KUNING
    ===================================================== */

    .dark .topbar {
        background: #172554 !important;
        color: #7dd3fc !important;
        border-bottom-color: #1e3a5f !important;
    }

    .dark .topbar-sub {
        color: #94a3b8 !important;
    }


    .dark .site-header {
        background: rgba(15, 23, 42, 0.96) !important;
        border-bottom-color: #334155 !important;
    }

    .dark .notif-btn {
        background: #1e293b !important;
        border-color: #334155 !important;
        color: #7dd3fc !important;
    }

    .dark .notif-btn span {
        border-color: #1e293b !important;
    }

    .dark .main-nav a {
        color: #94a3b8 !important;
    }

    .dark .main-nav a:hover {
        color: #38bdf8 !important;
        background: rgba(56, 189, 248, 0.10) !important;
    }

    .dark .main-nav a[aria-current="page"] {
        color: #38bdf8 !important;
        background: rgba(56, 189, 248, 0.12) !important;
        font-weight: 700;
    }


    /* =====================================================
       DARK PROFILE
    ===================================================== */

    .dark .profile-letter {
        background: #1e3a5f !important;
        color: #7dd3fc !important;
    }

    .dark .profile-btn:hover .profile-letter {
        background: #264b70 !important;
    }


    /* =====================================================
       DARK BUTTON KELUAR
    ===================================================== */

    .dark .btn-outline {
        color: #7dd3fc !important;
        border-color: #3b82f6 !important;
        background: transparent !important;
    }

    .dark .btn-outline:hover {
        color: #bae6fd !important;
        background: rgba(56, 189, 248, 0.10) !important;
        border-color: #38bdf8 !important;
    }


    /* =====================================================
       MOBILE MENU
    ===================================================== */

    .dark .mobile-menu {
        background: #0f172a !important;
        border-color: #334155 !important;
    }

    .dark .mobile-nav a {
        color: #cbd5e1 !important;
        border-bottom-color: #334155 !important;
    }

    .dark .mobile-nav a:hover {
        color: #38bdf8 !important;
        background: rgba(56, 189, 248, 0.08) !important;
    }

</style>


<!-- =========================================================
     MOBILE MENU SCRIPT
========================================================= -->

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const menuBtn = document.getElementById('menu-btn');
        const mobileMenu = document.getElementById('menu-mobile');

        if (!menuBtn || !mobileMenu) {
            return;
        }

        menuBtn.addEventListener('click', function () {

            const isOpen =
                menuBtn.getAttribute('aria-expanded') === 'true';

            menuBtn.setAttribute(
                'aria-expanded',
                isOpen ? 'false' : 'true'
            );

            mobileMenu.classList.toggle('open', !isOpen);
            mobileMenu.classList.toggle('is-open', !isOpen);

        });

    });

</script> 