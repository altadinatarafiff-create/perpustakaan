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

$adminNama = $adminNama ?? $_SESSION['username'] ?? 'Admin';
$adminHuruf = strtoupper(substr((string)$adminNama, 0, 1));
$activePage = $activePage ?? 'dashboard';

// Foto profil admin (fallback ke huruf depan)
$adminUserID = (int)($_SESSION['UserID'] ?? 0);
$fotoProfilAdmin = ambilFotoProfil($conn, $adminUserID);
$punyaFotoAdmin = $fotoProfilAdmin !== '' && file_exists(__DIR__ . '/' . $fotoProfilAdmin);

// Format nama panggilan untuk tombol profil
$pecahNamaAdmin = explode(' ', trim($adminNama));
$namaPanggilanAdmin = $pecahNamaAdmin[0];
$namaTampilAdmin = (count($pecahNamaAdmin) > 1) ? $namaPanggilanAdmin . '...' : $namaPanggilanAdmin;

// Hitung notifikasi belum dibaca untuk admin (UserID = 0)
$jmlNotifAdmin = hitungNotifBelumDibaca($conn, 0, 'admin');

if (!function_exists('skaju_admin_grup_aktif')) {
    function skaju_admin_grup_aktif($halaman, $aktif)
    {
        return in_array($aktif, $halaman, true) ? ' current' : '';
    }
}

if (!function_exists('skaju_admin_sub_aktif')) {
    function skaju_admin_sub_aktif($nama, $aktif)
    {
        if ($nama !== $aktif) {
            return ' class="admin-dropdown-link"';
        }

        return ' class="admin-dropdown-link active" aria-current="page"';
    }
}
?>

<script src="<?= skaju_url('push-client.js') ?>"></script>

<!-- TOPBAR ADMIN -->
<div class="topbar" style="background: #0052b4 !important; color: #ffffff !important; border-bottom: 1px solid rgba(255, 255, 255, 0.18) !important;">
    <div class="container topbar-inner">
        <p style="color: #ffffff !important; margin: 0;">
            Perpustakaan SMK Negeri 7 Batam, Portal Administrasi
        </p>
        <p class="topbar-sub" style="color: #e0f2fe !important; margin: 0;">
            Masuk sebagai <?= skaju_admin_aman($adminNama); ?> (Administrator)
        </p>
    </div>
</div>

<!-- NAVBAR ADMIN -->
<header class="site-header">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <div class="container header-inner" style="display: flex; align-items: center; justify-content: space-between;">
        
        <!-- WRAPPER KIRI: TOMBOL BACK & BRAND LOGO -->
        <div style="display: inline-flex; align-items: center; gap: 10px;">
            <!-- BACK BUTTON -->
            <a href="index.php" class="back-btn" aria-label="Kembali ke Beranda" style="display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; min-width: 38px; border-radius: 10px; border: 1px solid #dbeafe; background: #fff; color: #1e293b; text-decoration: none; margin: 0;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            </a>

            <!-- BRAND LOGO DAN TEKS SEJAJAR TANPA KOTAK PUTIH -->
            <a href="dashboard_admin.php" class="brand" aria-label="Dashboard Admin" style="display: inline-flex; align-items: center; gap: 5px; background: transparent !important; padding: 0 !important; margin: 0 !important; border: none !important; box-shadow: none !important; text-decoration: none;">
                <img
                    src="pic/logo-skaju.png"
                    alt="Logo Skaju Pustaka"
                    class="brand-logo-img"
                    style="width: 54px; height: 54px; max-height: 54px; object-fit: contain; background: transparent !important; border: none !important; box-shadow: none !important; padding: 0 !important; display: block;"
                    onerror="this.src='logo-skaju.png'"
                >
                <span class="brand-text" style="display: flex; flex-direction: column; justify-content: center; margin-left: -2px;">
                    <span class="brand-title" style="font-size: 17px; font-weight: 800; line-height: 1.15; letter-spacing: -0.3px;">Skaju Pustaka</span>
                    <span class="brand-sub" style="font-size: 10px; font-weight: 700; letter-spacing: 0.5px; opacity: 0.85;">PANEL ADMINISTRATOR</span>
                </span>
            </a>
        </div>

        <!-- MENU UTAMA ADMIN: 3 GRUP DROPDOWN -->
        <nav class="main-nav" aria-label="Navigasi admin">
            <div class="nav-dropdown<?= skaju_admin_grup_aktif(['dashboard', 'laporan'], $activePage); ?>">
                <button type="button" class="nav-dropdown-btn" aria-expanded="false" aria-controls="menuDashboard">
                    Dashboard
                    <svg class="nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6"></path>
                    </svg>
                </button>
                <div class="nav-dropdown-menu" id="menuDashboard">
                    <a href="dashboard_admin.php"<?= skaju_admin_sub_aktif('dashboard', $activePage); ?>>Ringkasan</a>
                    <a href="laporan-admin.php"<?= skaju_admin_sub_aktif('laporan', $activePage); ?>>Statistik Peminjaman Buku</a>
                    <a href="dashboard_admin.php#pilihan-pustakawan"<?= skaju_admin_sub_aktif('pilihan', $activePage); ?>>Pilihan Pustakawan</a>
                    <a href="admin-transaksi.php"<?= skaju_admin_sub_aktif('transaksi-dashboard', $activePage); ?>>Transaksi Peminjaman Buku</a>
                </div>
            </div>

            <div class="nav-dropdown<?= skaju_admin_grup_aktif(['pengguna', 'buku', 'kunjungan', 'data-admin'], $activePage); ?>">
                <button type="button" class="nav-dropdown-btn" aria-expanded="false" aria-controls="menuData">
                    Data
                    <svg class="nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6"></path>
                    </svg>
                </button>
                <div class="nav-dropdown-menu" id="menuData">
                    <a href="admin-pengguna.php"<?= skaju_admin_sub_aktif('pengguna', $activePage); ?>>Data Siswa</a>
                    <a href="admin-admin.php"<?= skaju_admin_sub_aktif('data-admin', $activePage); ?>>Data Admin</a>
                    <a href="admin-buku.php"<?= skaju_admin_sub_aktif('buku', $activePage); ?>>Data Buku</a>
                    <a href="admin-kunjungan.php"<?= skaju_admin_sub_aktif('kunjungan', $activePage); ?>>Data Kunjungan</a>
                </div>
            </div>

            <div class="nav-dropdown<?= skaju_admin_grup_aktif(['transaksi', 'perpanjangan', 'pengembalian'], $activePage); ?>">
                <button type="button" class="nav-dropdown-btn" aria-expanded="false" aria-controls="menuPengajuan">
                    Pengajuan
                    <svg class="nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6"></path>
                    </svg>
                </button>
                <div class="nav-dropdown-menu" id="menuPengajuan">
                    <a href="admin-transaksi.php"<?= skaju_admin_sub_aktif('transaksi', $activePage); ?>>Data Peminjaman</a>
                    <a href="admin-perpanjangan.php"<?= skaju_admin_sub_aktif('perpanjangan', $activePage); ?>>Data Perpanjangan</a>
                    <a href="admin-pengembalian.php"<?= skaju_admin_sub_aktif('pengembalian', $activePage); ?>>Data Pengembalian</a>
                </div>
            </div>
        </nav>

        <div class="header-actions" style="display: flex; align-items: center; gap: 10px;">
            <!-- ICON NOTIFIKASI -->
            <a
                href="notifikasi-admin.php"
                class="notif-btn"
                aria-label="Pemberitahuan Admin"
                style="position: relative; display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 10px; border: 1px solid #dbeafe; background: #fff; color: #1e293b; text-decoration: none;"
            >
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                <?php if ($jmlNotifAdmin > 0): ?>
                    <span style="position: absolute; top: -3px; right: -3px; background: #dc2626; color: #ffffff; font-size: 10px; font-weight: 700; min-width: 18px; height: 18px; border-radius: 99px; display: flex; align-items: center; justify-content: center; padding: 0 3px; border: 2px solid #fff;">
                        <?= $jmlNotifAdmin; ?>
                    </span>
                <?php endif; ?>
            </a>

            <!-- DROPDOWN PROFIL ADMIN -->
            <div class="profile-wrap" style="position: relative;">
                <button
                    type="button"
                    class="profile-btn"
                    id="profileBtn"
                    aria-expanded="false"
                    aria-haspopup="true"
                    style="display: flex; align-items: center; gap: 8px; background: transparent; border: 0; cursor: pointer; padding: 0;"
                >
                    <?php if ($punyaFotoAdmin): ?>
                        <img class="profile-letter" src="<?= skaju_admin_aman($fotoProfilAdmin); ?>" alt="Foto profil" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover; display: block; flex-shrink: 0;">
                    <?php else: ?>
                        <span class="profile-letter" style="width: 38px; height: 38px; border-radius: 50%; background: #2563eb; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 15px;">
                            <?= skaju_admin_aman($adminHuruf); ?>
                        </span>
                    <?php endif; ?>
                </button>

                <div class="profile-menu" id="profileMenu" style="position: absolute; right: 0; top: calc(100% + 8px); width: 220px; background: #fff; border: 1px solid #dbeafe; border-radius: 14px; box-shadow: 0 12px 30px rgba(15, 23, 42, 0.15); padding: 8px; display: none; z-index: 100;">
                    
                    <div class="profile-menu-inner" style="padding: 10px; border-bottom: 1px solid #dbe5f0;">
                        <div class="profile-menu-header" style="display: flex; align-items: center; gap: 10px;">
                            <?php if ($punyaFotoAdmin): ?>
                                <img class="profile-letter" src="<?= skaju_admin_aman($fotoProfilAdmin); ?>" alt="Foto profil" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover; display: block; flex-shrink: 0;">
                            <?php else: ?>
                                <span class="profile-letter" style="width: 36px; height: 36px; font-size: 14px; display: flex; align-items: center; justify-content: center; background: #2563eb; color: white; border-radius: 50%; font-weight: bold; flex-shrink: 0;">
                                    <?= skaju_admin_aman($adminHuruf); ?>
                                </span>
                            <?php endif; ?>
                            <div style="overflow: hidden;">
                                <span class="profile-name1" style="font-size: 13px; font-weight: bold; color: #2563eb; display: block; overflow-wrap: break-word; line-height: 1.3;">
                                    <?= skaju_admin_aman($adminNama); ?>
                                </span>
                                <span class="profile-menu-name" style="font-size: 11px; color: #64748b;">
                                    Administrator
                                </span>
                            </div>
                        </div>
                    </div>

                    <div style="padding: 6px 0 0;">
                        <!-- PROFILE -->
                        <a href="profil.php" style="display: flex; align-items: center; gap: 10px; padding: 9px 12px; font-size: 13px; color: inherit; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>Profile</span>
                        </a>

                        <!-- DASHBOARD -->
                        <a href="dashboard_admin.php" style="display: flex; align-items: center; gap: 10px; padding: 9px 12px; font-size: 13px; color: inherit; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            <span>Dashboard</span>
                        </a>

                        <!-- LEADERBOARD (MODE PEMANTAU) -->
                        <a href="leaderboard.php" style="display: flex; align-items: center; gap: 10px; padding: 9px 12px; font-size: 13px; color: inherit; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                                <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                                <path d="M4 22h16"></path>
                                <path d="M10 14.66V17c0 .55-.45 1-1 1H7"></path>
                                <path d="M14 14.66V17c0 .55.45 1 1 1h2"></path>
                                <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                            </svg>
                            <span>Leaderboard</span>
                        </a>

                        <!-- KATALOG -->
                        <a href="katalog.php" style="display: flex; align-items: center; gap: 10px; padding: 9px 12px; font-size: 13px; color: inherit; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span>Katalog</span>
                        </a>

                        <!-- PENGATURAN -->
                        <a href="pengaturan.php" style="display: flex; align-items: center; gap: 10px; padding: 9px 12px; font-size: 13px; color: inherit; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="3"></circle>
                                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                            </svg>
                            <span>Pengaturan</span>
                        </a>

                        <hr style="border: 0; border-top: 1px solid #dbe5f0; margin: 6px 0;">

                        <a href="logout.php" style="display: flex; align-items: center; gap: 10px; padding: 9px 12px; font-size: 13px; color: #dc2626 !important; text-decoration: none; border-radius: 8px;">
                            <svg width="16" height="16" fill="none" stroke="#dc2626" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            <span style="color: #dc2626 !important; font-weight: 600;">Keluar</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- TOMBOL DARK MODE NAVBAR -->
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

    <!-- MENU MOBILE -->
    <div id="menu-mobile" class="mobile-menu">
        <nav class="mobile-nav" aria-label="Navigasi seluler admin">
            <a href="index.php">Beranda</a>
            <details class="mobile-group">
                <summary>
                    Dashboard
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6"></path>
                    </svg>
                </summary>
                <div class="mobile-sub">
                    <a href="dashboard_admin.php">Ringkasan</a>
                    <a href="laporan-admin.php">Statistik Peminjaman Buku</a>
                    <a href="dashboard_admin.php#pilihan-pustakawan">Pilihan Pustakawan</a>
                    <a href="admin-transaksi.php">Transaksi Peminjaman Buku</a>
                </div>
            </details>

            <details class="mobile-group">
                <summary>
                    Data
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6"></path>
                    </svg>
                </summary>
                <div class="mobile-sub">
                    <a href="admin-pengguna.php">Data Siswa</a>
                    <a href="admin-admin.php">Data Admin</a>
                    <a href="admin-buku.php">Data Buku</a>
                    <a href="admin-kunjungan.php">Data Kunjungan</a>
                </div>
            </details>

            <details class="mobile-group">
                <summary>
                    Pengajuan
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6"></path>
                    </svg>
                </summary>
                <div class="mobile-sub">
                    <a href="admin-transaksi.php">Data Peminjaman</a>
                    <a href="admin-perpanjangan.php">Data Perpanjangan</a>
                    <a href="admin-pengembalian.php">Data Pengembalian</a>
                </div>
            </details>

            <a href="leaderboard.php">Leaderboard</a>
            <a href="notifikasi-admin.php">Notifikasi (<?= $jmlNotifAdmin; ?>)</a>
            <a href="profil.php">Profile</a>
            <a href="pengaturan.php">Pengaturan</a>
            <a href="logout.php" style="color: #dc2626;">Keluar</a>
        </nav>
    </div>
</header>

<style>
/* Reset class brand bawaan css agar tidak membuat kotak putih */
.site-header .brand {
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    padding: 0 !important;
}

.site-header .brand-logo-img {
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    border-radius: 0 !important;
}

/* DROPDOWN NAVIGASI ADMIN */
.main-nav {
    gap: 2px;
}

.nav-dropdown {
    position: relative;
}

.nav-dropdown-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-height: 40px;
    padding: 8px 12px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: inherit;
    font: inherit;
    font-weight: 600;
    cursor: pointer;
}

.nav-dropdown-btn:hover,
.nav-dropdown.open > .nav-dropdown-btn,
.nav-dropdown.current > .nav-dropdown-btn {
    color: #1d4ed8;
    background: #eff6ff;
}

.nav-chevron {
    transition: transform 0.18s ease;
}

.nav-dropdown.open .nav-chevron {
    transform: rotate(180deg);
}

.nav-dropdown-menu {
    position: absolute;
    top: calc(100% + 8px);
    left: 0;
    z-index: 60;
    display: none;
    min-width: 250px;
    padding: 8px;
    border: 1px solid #dbeafe;
    border-radius: 12px;
    background: #ffffff;
    box-shadow: 0 14px 34px rgba(15, 23, 42, 0.16);
}

.nav-dropdown.open .nav-dropdown-menu {
    display: block;
}

.main-nav .admin-dropdown-link {
    display: flex;
    align-items: center;
    min-height: 40px;
    padding: 8px 12px;
    border-radius: 8px;
    color: #1e293b;
    font-size: 13px;
    font-weight: 500;
    line-height: 1.35;
    text-decoration: none;
    white-space: nowrap;
}

.main-nav .admin-dropdown-link:hover {
    color: #1d4ed8;
    background: #eff6ff;
}

.main-nav .admin-dropdown-link.active {
    color: #1d4ed8;
    background: #dbeafe;
    font-weight: 700;
}

/* GRUP MENU MOBILE */
.mobile-nav > a {
    min-height: 44px;
    display: flex;
    align-items: center;
}

.mobile-group {
    border-radius: 8px;
}

.mobile-group summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 44px;
    padding: 12px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    list-style: none;
}

.mobile-group summary::-webkit-details-marker {
    display: none;
}

.mobile-group summary::marker {
    content: "";
}

.mobile-group summary:hover {
    background: var(--cream);
}

.mobile-group[open] summary {
    color: #1d4ed8;
    background: #eff6ff;
}

.mobile-group summary svg {
    flex-shrink: 0;
    transition: transform 0.18s ease;
}

.mobile-group[open] summary svg {
    transform: rotate(180deg);
}

.mobile-sub {
    display: grid;
    gap: 2px;
    padding: 4px 0 6px 10px;
}

.mobile-sub a {
    display: flex;
    align-items: center;
    min-height: 44px;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 14px;
}

.mobile-sub a:hover {
    background: var(--cream);
}

@media (max-width: 1023px) {
    .header-inner {
        gap: 8px;
    }

    .header-actions {
        gap: 8px !important;
    }

    .profile-name,
    .profile-arrow {
        display: none;
    }
}

@media (max-width: 520px) {
    .brand-text {
        display: none;
    }

    .back-btn {
        margin-right: 0 !important;
    }
}

/* SAAT DARK MODE AKTIF */
html.dark .site-header,
html.dark-mode .site-header {
    background: rgba(15, 23, 42, 0.96) !important;
    border-bottom: 1px solid #334155 !important;
}

html.dark .brand-title,
html.dark-mode .brand-title {
    color: #F1F5F9 !important;
}

html.dark .brand-sub,
html.dark-mode .brand-sub {
    color: #94A3B8 !important;
}

html.dark .main-nav a,
html.dark-mode .main-nav a {
    color: #CBD5E1 !important;
}

html.dark .main-nav a:hover,
html.dark-mode .main-nav a:hover {
    color: #38BDF8 !important;
    background: rgba(56, 189, 248, 0.12) !important;
}

html.dark .main-nav a.active,
html.dark-mode .main-nav a.active {
    color: #38BDF8 !important;
    background: rgba(56, 189, 248, 0.15) !important;
    font-weight: 700 !important;
}

html.dark .profile-name,
html.dark-mode .profile-name {
    color: #F1F5F9 !important;
}

html.dark .profile-arrow,
html.dark-mode .profile-arrow {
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

html.dark-mode .back-btn,
.dark .back-btn {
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

/* DROPDOWN SAAT DARK MODE */
html.dark .nav-dropdown-btn,
html.dark-mode .nav-dropdown-btn,
.dark .nav-dropdown-btn {
    color: #CBD5E1 !important;
}

html.dark .nav-dropdown-btn:hover,
html.dark-mode .nav-dropdown-btn:hover,
.dark .nav-dropdown-btn:hover,
html.dark .nav-dropdown.open > .nav-dropdown-btn,
html.dark-mode .nav-dropdown.open > .nav-dropdown-btn,
.dark .nav-dropdown.open > .nav-dropdown-btn,
html.dark .nav-dropdown.current > .nav-dropdown-btn,
html.dark-mode .nav-dropdown.current > .nav-dropdown-btn,
.dark .nav-dropdown.current > .nav-dropdown-btn {
    color: #38BDF8 !important;
    background: rgba(56, 189, 248, 0.12) !important;
}

html.dark .nav-dropdown-menu,
html.dark-mode .nav-dropdown-menu,
.dark .nav-dropdown-menu {
    background: #1e293b !important;
    border-color: #334155 !important;
    box-shadow: 0 14px 34px rgba(0, 0, 0, 0.45) !important;
}

html.dark .main-nav .admin-dropdown-link,
html.dark-mode .main-nav .admin-dropdown-link,
.dark .main-nav .admin-dropdown-link {
    color: #F1F5F9 !important;
}

html.dark .main-nav .admin-dropdown-link:hover,
html.dark-mode .main-nav .admin-dropdown-link:hover,
.dark .main-nav .admin-dropdown-link:hover {
    color: #7DD3FC !important;
    background: #263449 !important;
}

html.dark .main-nav .admin-dropdown-link.active,
html.dark-mode .main-nav .admin-dropdown-link.active,
.dark .main-nav .admin-dropdown-link.active {
    color: #38BDF8 !important;
    background: rgba(56, 189, 248, 0.15) !important;
}

html.dark .mobile-menu,
html.dark-mode .mobile-menu,
.dark .mobile-menu {
    background: #0f172a !important;
    border-top-color: #334155 !important;
}

html.dark .mobile-nav > a,
html.dark-mode .mobile-nav > a,
.dark .mobile-nav > a,
html.dark .mobile-sub a,
html.dark-mode .mobile-sub a,
.dark .mobile-sub a {
    color: #CBD5E1 !important;
}

html.dark .mobile-group summary:hover,
html.dark-mode .mobile-group summary:hover,
.dark .mobile-group summary:hover,
html.dark .mobile-sub a:hover,
html.dark-mode .mobile-sub a:hover,
.dark .mobile-sub a:hover {
    background: #1e293b !important;
}

html.dark .mobile-group[open] summary,
html.dark-mode .mobile-group[open] summary,
.dark .mobile-group[open] summary {
    color: #38BDF8 !important;
    background: rgba(56, 189, 248, 0.12) !important;
}
</style>
<link rel="stylesheet" href="style-admin-fresh.css?v=20261120-admin4">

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

document.addEventListener('DOMContentLoaded', function () {
    const dropdowns = Array.from(document.querySelectorAll('.main-nav .nav-dropdown'));
    if (!dropdowns.length) return;

    function tutupDropdown(kecuali) {
        dropdowns.forEach(function (drop) {
            if (drop === kecuali) return;
            drop.classList.remove('open');
            const tombol = drop.querySelector('.nav-dropdown-btn');
            if (tombol) tombol.setAttribute('aria-expanded', 'false');
        });
    }

    dropdowns.forEach(function (drop) {
        const tombol = drop.querySelector('.nav-dropdown-btn');
        const menu = drop.querySelector('.nav-dropdown-menu');
        if (!tombol || !menu) return;

        tombol.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            const akanBuka = !drop.classList.contains('open');
            tutupDropdown(drop);
            drop.classList.toggle('open', akanBuka);
            tombol.setAttribute('aria-expanded', akanBuka ? 'true' : 'false');

            if (akanBuka) {
                const tautanPertama = menu.querySelector('a');
                if (tautanPertama) tautanPertama.focus();
            } else {
                tombol.focus();
            }
        });

        drop.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                drop.classList.remove('open');
                tombol.setAttribute('aria-expanded', 'false');
                tombol.focus();
            }
        });
    });

    document.addEventListener('pointerdown', function (event) {
        if (!event.target.closest('.main-nav .nav-dropdown')) {
            tutupDropdown(null);
        }
    }, true);

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.main-nav .nav-dropdown')) {
            tutupDropdown(null);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            tutupDropdown(null);
        }
    });
});
</script>
<script src="table-cards.js" defer></script>