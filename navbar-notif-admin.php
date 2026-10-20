<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

if (!function_exists('skaju_notif_aman')) {
    function skaju_notif_aman($data)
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

$adminUserID = (int)($_SESSION['UserID'] ?? 0);
$fotoProfilAdmin = ambilFotoProfil($conn, $adminUserID);
$punyaFotoAdmin = $fotoProfilAdmin !== '' && file_exists(__DIR__ . '/' . $fotoProfilAdmin);

$pecahNamaAdmin = explode(' ', trim($adminNama));
$namaPanggilanAdmin = $pecahNamaAdmin[0];
$namaTampilAdmin = (count($pecahNamaAdmin) > 1) ? $namaPanggilanAdmin . '...' : $namaPanggilanAdmin;

$jmlNotifAdmin = hitungNotifBelumDibaca($conn, 0, 'admin');
?>

<header class="site-header notif-navbar">
    <div class="container notif-navbar-inner">
        <div class="notif-navbar-left">
            <a href="dashboard_admin.php" class="notif-back" aria-label="Kembali ke dashboard admin">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"></path>
                </svg>
            </a>

            <a href="notifikasi-admin.php" class="brand notif-brand" aria-label="Pusat notifikasi Perpustakaan Skaju">
                <img
                    src="pic/logobuk.jpg"
                    alt="Logo Perpustakaan Skaju"
                    class="brand-logo-img"
                    width="40"
                    height="40"
                >
                <span class="brand-text">
                    <span class="brand-title">Pusat Notifikasi</span>
                    <span class="brand-sub">PERPUSTAKAAN SKAJU</span>
                </span>
            </a>
        </div>

        <nav class="notif-links" aria-label="Navigasi pusat notifikasi">
            <a href="dashboard_admin.php">Dashboard</a>
            <a href="notifikasi-admin.php" class="active" aria-current="page">
                Notifikasi
                <?php if ($jmlNotifAdmin > 0): ?>
                    <span class="notif-count"><?= $jmlNotifAdmin; ?><span class="sr-only"> notifikasi belum dibaca</span></span>
                <?php endif; ?>
            </a>
            <a href="admin-transaksi.php">Sirkulasi</a>
        </nav>

        <div class="notif-actions">
            <button
                id="themeToggle"
                type="button"
                onclick="toggleTheme()"
                aria-label="Ganti mode tampilan"
                class="notif-icon-btn"
            >
                <svg id="sunIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: none; width: 19px; height: 19px; pointer-events: none;" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"></circle>
                    <path d="M12 2v2m0 16v2m-10-10h2m16 0h2m-3.07-6.93l-1.41 1.41m-10 10l-1.41 1.41m0-12.82l1.41 1.41m10 10l1.41 1.41"></path>
                </svg>
                <svg id="moonIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: block; width: 19px; height: 19px; pointer-events: none;" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"></path>
                </svg>
            </button>

            <div class="profile-wrap">
                <button
                    type="button"
                    class="profile-btn notif-profile-btn"
                    id="profileBtn"
                    aria-expanded="false"
                    aria-haspopup="true"
                    aria-controls="profileMenu"
                    aria-label="Menu akun <?= skaju_notif_aman($adminNama); ?>"
                >
                    <?php if ($punyaFotoAdmin): ?>
                        <img class="profile-letter" src="<?= skaju_notif_aman($fotoProfilAdmin); ?>" alt="" width="40" height="40">
                    <?php else: ?>
                        <span class="profile-letter" aria-hidden="true"><?= skaju_notif_aman($adminHuruf); ?></span>
                    <?php endif; ?>
                    <span class="profile-name"><?= skaju_notif_aman($namaTampilAdmin); ?></span>
                    <span class="profile-arrow" aria-hidden="true">&#9662;</span>
                </button>

                <div class="profile-menu" id="profileMenu">
                    <div class="profile-menu-inner">
                        <div class="profile-menu-header">
                            <?php if ($punyaFotoAdmin): ?>
                                <img class="profile-letter" src="<?= skaju_notif_aman($fotoProfilAdmin); ?>" alt="" width="36" height="36">
                            <?php else: ?>
                                <span class="profile-letter profile-letter-sm" aria-hidden="true"><?= skaju_notif_aman($adminHuruf); ?></span>
                            <?php endif; ?>
                            <div class="profile-menu-identity">
                                <span class="profile-name1"><?= skaju_notif_aman($adminNama); ?></span>
                                <span class="profile-menu-name">Administrator</span>
                            </div>
                        </div>
                    </div>

                    <div class="profile-menu-links">
                        <a href="dashboard_admin.php" class="profile-menu-link">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            <span>Dashboard</span>
                        </a>
                        <a href="profil.php" class="profile-menu-link">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>Profile</span>
                        </a>
                        <a href="pengaturan.php" class="profile-menu-link">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="3"></circle>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"></path>
                            </svg>
                            <span>Pengaturan</span>
                        </a>

                        <div class="profile-menu-divider"></div>

                        <a href="logout.php" class="profile-menu-link profile-menu-logout">
                            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            <span>Keluar</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<style>
    .notif-navbar {
        background: rgba(255, 255, 255, 0.96) !important;
        border-bottom: 1px solid var(--line) !important;
    }

    .notif-navbar-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px 16px;
        min-height: 68px;
        padding-top: 10px;
        padding-bottom: 10px;
    }

    .notif-navbar-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .notif-back,
    .notif-icon-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        min-width: 44px;
        min-height: 44px;
        border-radius: 10px;
        border: 1px solid #dbeafe;
        background: #ffffff;
        color: #1e293b;
        text-decoration: none;
        padding: 0;
        transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
    }

    .notif-back:hover,
    .notif-icon-btn:hover {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1d4ed8;
    }

    .notif-brand {
        gap: 10px;
        min-width: 0;
    }

    .notif-brand .brand-logo-img {
        border-radius: 9px;
        object-fit: cover;
        flex-shrink: 0;
    }

    .notif-brand .brand-text {
        min-width: 0;
    }

    .notif-brand .brand-title {
        font-size: 16px;
        white-space: nowrap;
    }

    .notif-brand .brand-sub {
        font-size: 10px;
        letter-spacing: 0.06em;
        white-space: nowrap;
    }

    .notif-links {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        gap: 4px;
        order: 3;
        width: 100%;
        overflow-x: auto;
        border-top: 1px solid var(--line);
        padding-top: 8px;
        scrollbar-width: none;
    }

    .notif-links::-webkit-scrollbar {
        display: none;
    }

    .notif-links a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 44px;
        padding: 0 12px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        white-space: nowrap;
        text-decoration: none;
    }

    .notif-links a:hover {
        background: #eff6ff;
        color: #1d4ed8;
    }

    .notif-links a.active {
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 700;
    }

    .notif-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        height: 20px;
        padding: 0 5px;
        border-radius: 99px;
        background: #dc2626;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        line-height: 1;
    }

    .notif-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-left: auto;
    }

    .notif-profile-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-width: 44px;
        min-height: 44px;
        padding: 2px;
        border: 0;
        background: transparent;
        border-radius: 99px;
        color: inherit;
        cursor: pointer;
    }

    .notif-profile-btn .profile-letter {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #2563eb;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 15px;
        object-fit: cover;
        flex-shrink: 0;
    }

    .notif-profile-btn .profile-name {
        font-size: 13px;
        font-weight: 600;
        color: #2563eb;
        max-width: 120px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .notif-profile-btn .profile-arrow {
        font-size: 11px;
        color: #64748b;
    }

    .profile-wrap {
        position: relative;
    }

    .profile-menu {
        position: absolute;
        right: 0;
        top: calc(100% + 8px);
        width: 232px;
        background: #ffffff;
        border: 1px solid #dbeafe;
        border-radius: 14px;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.15);
        padding: 8px;
        display: none;
        z-index: 100;
    }

    .profile-menu-inner {
        padding: 10px;
        border-bottom: 1px solid #dbe5f0;
    }

    .profile-menu-header {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .profile-menu-header .profile-letter {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: #2563eb;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 14px;
        object-fit: cover;
        flex-shrink: 0;
    }

    .profile-menu-identity {
        overflow: hidden;
    }

    .profile-name1 {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: #2563eb;
        line-height: 1.3;
        overflow-wrap: break-word;
    }

    .profile-menu-name {
        font-size: 11px;
        color: #64748b;
    }

    .profile-menu-links {
        padding-top: 6px;
    }

    .profile-menu-link {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 40px;
        padding: 7px 12px;
        border-radius: 8px;
        font-size: 13px;
        color: #1e293b;
        text-decoration: none;
    }

    .profile-menu-link:hover {
        background: #eff6ff;
    }

    .profile-menu-divider {
        height: 1px;
        background: #dbe5f0;
        margin: 6px 0;
    }

    .profile-menu-logout {
        color: #dc2626;
        font-weight: 600;
    }

    .profile-menu-logout svg {
        stroke: #dc2626;
    }

    .profile-menu-logout:hover {
        background: #fef2f2;
    }

    html.dark .notif-navbar,
    html.dark-mode .notif-navbar {
        background: rgba(15, 23, 42, 0.96) !important;
        border-bottom-color: #334155 !important;
    }

    html.dark .notif-brand .brand-title,
    html.dark-mode .notif-brand .brand-title {
        color: #f1f5f9 !important;
    }

    html.dark .notif-brand .brand-sub,
    html.dark-mode .notif-brand .brand-sub {
        color: #94a3b8 !important;
    }

    html.dark .notif-back,
    html.dark-mode .notif-back,
    html.dark .notif-icon-btn,
    html.dark-mode .notif-icon-btn {
        background: #1e293b;
        border-color: #334155;
        color: #7dd3fc;
    }

    html.dark .notif-back:hover,
    html.dark-mode .notif-back:hover,
    html.dark .notif-icon-btn:hover,
    html.dark-mode .notif-icon-btn:hover {
        background: #263449;
        color: #bae6fd;
    }

    html.dark .notif-links,
    html.dark-mode .notif-links {
        border-top-color: #334155;
    }

    html.dark .notif-links a,
    html.dark-mode .notif-links a {
        color: #cbd5e1;
    }

    html.dark .notif-links a:hover,
    html.dark-mode .notif-links a:hover {
        background: rgba(56, 189, 248, 0.12);
        color: #38bdf8;
    }

    html.dark .notif-links a.active,
    html.dark-mode .notif-links a.active {
        background: rgba(56, 189, 248, 0.15);
        color: #38bdf8;
    }

    html.dark .notif-profile-btn .profile-name,
    html.dark-mode .notif-profile-btn .profile-name {
        color: #f1f5f9;
    }

    html.dark .notif-profile-btn .profile-arrow,
    html.dark-mode .notif-profile-btn .profile-arrow {
        color: #94a3b8;
    }

    html.dark .profile-menu,
    html.dark-mode .profile-menu {
        background: #1e293b;
        border-color: #334155;
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.45);
    }

    html.dark .profile-menu-inner,
    html.dark-mode .profile-menu-inner {
        border-bottom-color: #334155;
    }

    html.dark .profile-name1,
    html.dark-mode .profile-name1 {
        color: #7dd3fc;
    }

    html.dark .profile-menu-name,
    html.dark-mode .profile-menu-name {
        color: #94a3b8;
    }

    html.dark .profile-menu-link,
    html.dark-mode .profile-menu-link {
        color: #f1f5f9;
    }

    html.dark .profile-menu-link:hover,
    html.dark-mode .profile-menu-link:hover {
        background: #263449;
    }

    html.dark .profile-menu-divider,
    html.dark-mode .profile-menu-divider {
        background: #334155;
    }

    html.dark .profile-menu-logout,
    html.dark-mode .profile-menu-logout {
        color: #f87171;
    }

    html.dark .profile-menu-logout:hover,
    html.dark-mode .profile-menu-logout:hover {
        background: rgba(239, 68, 68, 0.12);
    }

    html.dark-mode #themeToggle,
    html.dark #themeToggle {
        background: transparent !important;
        color: #fbbf24 !important;
        border-color: rgba(251, 191, 36, 0.35) !important;
        box-shadow: 0 0 12px rgba(251, 191, 36, 0.15) !important;
    }

    html.dark-mode #sunIcon,
    html.dark #sunIcon {
        display: block !important;
    }

    html.dark-mode #moonIcon,
    html.dark #moonIcon {
        display: none !important;
    }

    @media (max-width: 639px) {
        .notif-profile-btn .profile-name,
        .notif-profile-btn .profile-arrow {
            display: none;
        }

        .notif-profile-btn .profile-letter {
            width: 38px;
            height: 38px;
        }
    }

    @media (max-width: 374px) {
        .notif-brand .brand-text {
            display: none;
        }
    }

    @media (min-width: 768px) {
        .notif-navbar-inner {
            flex-wrap: nowrap;
        }

        .notif-links {
            order: 0;
            width: auto;
            overflow: visible;
            border-top: 0;
            padding-top: 0;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const profileBtn = document.getElementById('profileBtn');
    const profileMenu = document.getElementById('profileMenu');
    const profileWrap = document.querySelector('.notif-navbar .profile-wrap');

    if (!profileBtn || !profileMenu || !profileWrap) return;

    function closeProfileMenu() {
        profileMenu.style.display = 'none';
        profileBtn.setAttribute('aria-expanded', 'false');
    }

    profileBtn.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();
        const isOpen = profileMenu.style.display === 'block';
        profileMenu.style.display = isOpen ? 'none' : 'block';
        profileBtn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
    });

    document.addEventListener('click', function (event) {
        if (!profileWrap.contains(event.target)) {
            closeProfileMenu();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeProfileMenu();
        }
    });
});
</script>
