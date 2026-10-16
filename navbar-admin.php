<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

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

// Hitung notifikasi belum dibaca untuk admin
$jmlNotifAdmin = hitungNotifBelumDibaca($conn, 0, 'admin');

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
            <a href="index.php">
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
            <a href="admin-perpanjangan.php"<?= skaju_admin_aktif('perpanjangan', $activePage); ?>>
                Perpanjangan
            </a>
        </nav>

        <div class="header-actions">
            <!-- Ikon Notifikasi Admin -->
            <a href="notifikasi-admin.php" class="notif-btn" aria-label="Pemberitahuan Admin" style="position:relative; display:inline-flex; align-items:center; justify-content:center; width:38px; height:38px; border-radius:10px; border:1px solid #dbeafe; background:#fff; color:#1e293b; text-decoration:none;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                <?php if ($jmlNotifAdmin > 0): ?>
                    <span style="position:absolute; top:-3px; right:-3px; background:#dc2626; color:#ffffff; font-size:10px; font-weight:700; min-width:18px; height:18px; border-radius:99px; display:flex; align-items:center; justify-content:center; padding:0 3px; border:2px solid #fff;">
                        <?= $jmlNotifAdmin; ?>
                    </span>
                <?php endif; ?>
            </a>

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
            <a href="notifikasi-admin.php">Pemberitahuan (<?= $jmlNotifAdmin; ?>)</a>
            <a href="admin-buku.php">Buku</a>
            <a href="admin-anggota.php">Anggota</a>
            <a href="admin-perpanjangan.php">Perpanjangan</a>
            <a href="admin-transaksi.php">Transaksi</a>
            <a href="laporan-admin.php">Laporan</a>
            <a href="logout.php">Keluar</a>
        </nav>
    </div>
</header>