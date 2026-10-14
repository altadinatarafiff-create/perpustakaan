<?php


if (!function_exists('skaju_admin_aman')) {
    function skaju_admin_aman($data)
    {
        return htmlspecialchars(
            (string)($data ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

$adminNama = $adminNama ?? 'Admin';
$adminHuruf = strtoupper(substr((string)$adminNama, 0, 1));
$activePage = $activePage ?? 'dashboard';

function skaju_admin_aktif($nama, $aktif)
{
    return $nama === $aktif ? ' aria-current="page"' : '';
}
?>


<div class="topbar">
    <div class="container topbar-inner">
        <p>
            Panel Admin Perpustakaan SMK Negeri 7 Batam
        </p>
        <p class="topbar-sub">
            Masuk sebagai <?= skaju_admin_aman($adminNama); ?> (admin)
        </p>
    </div>
</div>


<header class="site-header">
    <div class="container header-inner">

        <a href="dashboard_admin.php" class="brand" aria-label="Dashboard admin">
            <img
                src="pic/logobuk.jpg"
                alt="Logo Perpustakaan Skaju"
                class="brand-logo-img"
                width="40"
                height="40"
            >
            <span class="brand-text">
                <span class="brand-title">Perpustakaan Skaju</span>
                <span class="brand-sub">PANEL ADMIN</span>
            </span>
        </a>

        <nav class="main-nav" aria-label="Navigasi admin">
            <a href="index.php ">
                Beranda
            </a>
            <a href="dashboard_admin.php"<?= skaju_admin_aktif('dashboard', $activePage); ?>>
                Dashboard
            </a>
            <a href="admin-buku.php"<?= skaju_admin_aktif('buku', $activePage); ?>>
                Buku
            </a>
            <a href="admin-anggota.php"<?= skaju_admin_aktif('anggota', $activePage); ?>>
                Anggota
            </a>
            <a href="admin-transaksi.php"<?= skaju_admin_aktif('transaksi', $activePage); ?>>
                Transaksi
            </a>
<<<<<<< HEAD
            <a href="admin-perpanjangan.php"<?= skaju_admin_aktif('perpanjangan', $activePage); ?>>
                Perpanjangan
=======
            <a href="laporan-admin.php"<?= skaju_admin_aktif('laporan', $activePage); ?>>
                Laporan
>>>>>>> 7d8a9c23af78757c14ee1d2586d633e921032e27
            </a>
        </nav>

        <div class="header-actions">
            <a href="dashboard_admin.php" class="profile-btn">
                <span class="profile-letter">
                    <?= skaju_admin_aman($adminHuruf); ?>
                </span>
                <span class="profile-name">
                    <?= skaju_admin_aman($adminNama); ?>
                </span>
            </a>

            <a href="logout.php" class="btn btn-outline btn-sm-inline">
                Keluar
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
        <nav class="mobile-nav" aria-label="Navigasi seluler admin">
            <a href="dashboard_admin.php">Dashboard</a>
            <a href="admin-buku.php">Buku</a>
            <a href="admin-anggota.php">Anggota</a>
<<<<<<< HEAD
            <a href="admin-perpanjangan.php">Perpanjangan</a>
=======
            <a href="admin-transaksi.php">Transaksi</a>
            <a href="laporan-admin.php">Laporan</a>
>>>>>>> 7d8a9c23af78757c14ee1d2586d633e921032e27
            <a href="logout.php">Keluar</a>
        </nav>
    </div>
</header>