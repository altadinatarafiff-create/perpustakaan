<?php
session_start();
require_once __DIR__ . '/koneksi.php';

/*
==================================================
CEK LOGIN SISWA
==================================================
*/
$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');

if (
    !isset($_SESSION['login']) ||
    $_SESSION['login'] !== true ||
    $role !== 'siswa'
) {
    header("Location: login.php");
    exit;
}

$UserID = (int) ($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'Siswa Skaju';
$hurufProfil = strtoupper(substr($username, 0, 1));

/*
==================================================
BUKU YANG SEDANG DIPINJAM SISWA
==================================================
*/
$bukuDipinjam = 0;

$stmtPinjam = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM peminjaman
     WHERE UserID = ? AND status_peminjaman = 'dipinjam'"
);

if ($stmtPinjam) {
    mysqli_stmt_bind_param($stmtPinjam, "i", $UserID);
    mysqli_stmt_execute($stmtPinjam);

    $resPinjam = mysqli_stmt_get_result($stmtPinjam);

    if ($resPinjam) {
        $bukuDipinjam = (int) mysqli_fetch_assoc($resPinjam)['total'];
    }

    mysqli_stmt_close($stmtPinjam);
}

/*
==================================================
TOTAL RIWAYAT PEMINJAMAN SISWA
==================================================
*/
$totalRiwayat = 0;

$stmtRiwayat = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM peminjaman
     WHERE UserID = ?"
);

if ($stmtRiwayat) {
    mysqli_stmt_bind_param($stmtRiwayat, "i", $UserID);
    mysqli_stmt_execute($stmtRiwayat);

    $resRiwayat = mysqli_stmt_get_result($stmtRiwayat);

    if ($resRiwayat) {
        $totalRiwayat = (int) mysqli_fetch_assoc($resRiwayat)['total'];
    }

    mysqli_stmt_close($stmtRiwayat);
}

/*
==================================================
PENGAJUAN KUNJUNGAN MENUNGGU
==================================================
*/
$kunjunganMenunggu = 0;

$stmtKunjungan = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM kunjungan
     WHERE UserID = ? AND status = 'Menunggu'"
);

if ($stmtKunjungan) {
    mysqli_stmt_bind_param($stmtKunjungan, "i", $UserID);
    mysqli_stmt_execute($stmtKunjungan);

    $resKunjungan = mysqli_stmt_get_result($stmtKunjungan);

    if ($resKunjungan) {
        $kunjunganMenunggu = (int) mysqli_fetch_assoc($resKunjungan)['total'];
    }

    mysqli_stmt_close($stmtKunjungan);
}

/*
==================================================
RIWAYAT PEMINJAMAN TERAKHIR MILIK SISWA
==================================================
*/
$transaksiTerakhir = [];

$stmtTransaksi = mysqli_prepare(
    $conn,
    "SELECT
        p.PeminjamanID,
        b.judul,
        p.tgl_pinjam,
        p.status_peminjaman
     FROM peminjaman p
     JOIN buku b ON p.BukuID = b.BukuID
     WHERE p.UserID = ?
     ORDER BY p.PeminjamanID DESC
     LIMIT 5"
);

if ($stmtTransaksi) {
    mysqli_stmt_bind_param($stmtTransaksi, "i", $UserID);
    mysqli_stmt_execute($stmtTransaksi);

    $resTransaksi = mysqli_stmt_get_result($stmtTransaksi);

    if ($resTransaksi) {
        while ($row = mysqli_fetch_assoc($resTransaksi)) {
            $transaksiTerakhir[] = $row;
        }
    }

    mysqli_stmt_close($stmtTransaksi);
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa | Perpustakaan Skaju</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style-skaju-murni.css">

    <script>
        (function () {
            const savedTheme = localStorage.getItem('theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
                document.documentElement.classList.add('dark');
                document.documentElement.classList.add('dark-mode');
            } else {
                document.documentElement.classList.remove('dark');
                document.documentElement.classList.remove('dark-mode');
            }
        })();
    </script>

    <style>
    :root {
        --bg-body: #FFFDF7;
        --card-bg: #FFFFFF;
        --ink: #17233C;
        --muted: #64748B;
        --line: #E2E8F0;
        --primary: #2563EB;
        --accent-orange: #EA580C;
        --accent-yellow: #F59E0B;
        --font-body: 'Inter', sans-serif;
        --font-display: 'Plus Jakarta Sans', sans-serif;
    }

    /* PALET MODE GELAP SESUAI DASHBOARD ADMIN */
    html.dark,
    html.dark-mode {
        --bg-body: #0B132B;
        --card-bg: #14233C;
        --ink: #F1F5F9;
        --muted: #94A3B8;
        --line: #1E3A5F;
        --primary: #38BDF8;
        --accent-orange: #F97316;
        --accent-yellow: #FBBF24;
    }

    body {
        margin: 0;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        background: var(--bg-body) !important;
        color: var(--ink) !important;
        font-family: var(--font-body);
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    /* PERCAMPURAN WARNA MODE TERANG: NAVY + OREN + KUNING */
    html:not(.dark):not(.dark-mode) body {
        background:
            radial-gradient(circle at 4% 8%, rgba(251, 191, 36, 0.18), transparent 28%),
            radial-gradient(circle at 96% 12%, rgba(234, 88, 12, 0.10), transparent 26%),
            radial-gradient(circle at 50% 90%, rgba(23, 35, 60, 0.05), transparent 35%),
            linear-gradient(180deg, #FFFDF5 0%, #F8FAFC 100%) !important;
    }

    /* BASE KARTU */
    .stat-card,
    .card-table,
    .shortcut-link,
    .date-badge {
        background: var(--card-bg) !important;
        border: 1px solid var(--line) !important;
        color: var(--ink) !important;
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }

    .stat-card:hover,
    .shortcut-link:hover {
        transform: translateY(-3px);
        border-color: #93C5FD !important;
        box-shadow: 0 12px 28px -8px rgba(23, 35, 60, 0.12) !important;
    }

    /* JUDUL DAN LABEL EMAS PADA MODE GELAP */
    html.dark .dash-title,
    html.dark-mode .dash-title,
    html.dark .section-heading,
    html.dark-mode .section-heading,
    html.dark .stat-card-label,
    html.dark-mode .stat-card-label,
    html.dark .table-head-th,
    html.dark-mode .table-head-th {
        color: #FBBF24 !important;
    }

    /* BANNER HALO BIRU */
    .student-welcome {
        background: linear-gradient(135deg, #0369a1 0%, #0284c7 50%, #2563eb 100%) !important;
        border-radius: 20px;
        padding: 28px 32px;
        color: #FFFFFF !important;
        margin-bottom: 28px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 14px 34px -10px rgba(2, 132, 199, 0.40);
        border: 1px solid rgba(255, 255, 255, 0.15);
    }

    .student-welcome::after {
        content: "";
        position: absolute;
        width: 220px;
        height: 220px;
        right: -60px;
        top: -80px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.22), transparent 70%);
        pointer-events: none;
    }

    .student-welcome h2 {
        font-family: var(--font-display);
        font-size: 24px;
        font-weight: 800;
        margin: 0 0 8px;
        color: #FFFFFF !important;
        letter-spacing: -0.5px;
    }

    .student-welcome p {
        font-size: 13px;
        color: #E0F2FE !important;
        line-height: 1.7;
        margin: 0;
        max-width: 650px;
    }

    .student-welcome .welcome-tag {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-top: 16px;
        padding: 6px 14px;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.28);
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
        color: #FFFFFF !important;
    }

    /* PINTASAN SHORTCUTS */
    .student-shortcuts {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
        margin-bottom: 28px;
    }

    .shortcut-link {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 18px 20px;
        border-radius: 16px;
        text-decoration: none;
    }

    .shortcut-icon {
        width: 44px;
        height: 44px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #EFF6FF;
        color: #2563EB;
        border-radius: 12px;
    }

    html.dark .shortcut-icon,
    html.dark-mode .shortcut-icon {
        background: #0B132B !important;
        color: #38BDF8 !important;
    }

    /* TABEL PEMINJAMAN SELARAS DENGAN DASHBOARD ADMIN */
    .table-wrap {
        overflow-x: auto;
        border: 1px solid var(--line);
        border-radius: 14px;
    }

    table.data {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    table.data th {
        background: rgba(15, 23, 42, 0.04);
        color: var(--muted);
        border-bottom: 1px solid var(--line);
        padding: 14px 18px;
        text-align: left;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }

    table.data td {
        padding: 14px 18px;
        border-bottom: 1px solid var(--line);
        color: var(--ink);
    }

    table.data tr:last-child td {
        border-bottom: 0;
    }

    /* WARNA TABEL MODE GELAP PERSIS FOTO 2 */
    html.dark .card-table,
    html.dark-mode .card-table {
        background: #14233C !important;
        border-color: #1E3A5F !important;
    }

    html.dark .table-wrap,
    html.dark-mode .table-wrap {
        border-color: #1E3A5F !important;
        background: #101B30 !important;
    }

    html.dark table.data th,
    html.dark-mode table.data th {
        background: #0B132B !important;
        border-bottom-color: #1E3A5F !important;
        color: #FBBF24 !important;
    }

    html.dark table.data td,
    html.dark-mode table.data td {
        background: transparent !important;
        border-bottom-color: rgba(30, 58, 95, 0.5) !important;
        color: #E2E8F0 !important;
    }

    html.dark .empty-box-siswa,
    html.dark-mode .empty-box-siswa {
        background: #101B30 !important;
        color: #94A3B8 !important;
    }

    /* STATUS PILL ROUNDED */
    .status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 5px 14px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        line-height: 1;
    }

    .status.dipinjam {
        background: rgba(37, 99, 235, 0.12);
        color: #1D4ED8;
    }

    .status.kembali,
    .status.dikembalikan {
        background: rgba(22, 163, 74, 0.12);
        color: #15803D;
    }

    .status.pending,
    .status.menunggu {
        background: rgba(245, 158, 11, 0.14);
        color: #B45309;
    }

    .status.ditolak {
        background: rgba(220, 38, 38, 0.12);
        color: #DC2626;
    }

    html.dark .status.dipinjam,
    html.dark-mode .status.dipinjam {
        background: rgba(56, 189, 248, 0.18);
        color: #7DD3FC;
    }

    html.dark .status.kembali,
    html.dark-mode .status.kembali,
    html.dark .status.dikembalikan,
    html.dark-mode .status.dikembalikan {
        background: rgba(34, 197, 94, 0.18);
        color: #86EFAC;
    }

    html.dark .status.pending,
    html.dark-mode .status.pending,
    html.dark .status.menunggu,
    html.dark-mode .status.menunggu {
        background: rgba(245, 158, 11, 0.20);
        color: #FCD34D;
    }

    /* FOOTER NAVY GELAP SESUAI FOTO 4 */
    .site-footer-navy {
        background: #14233C;
        color: #EAF0F7;
        margin-top: auto;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
    }

    .footer-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #F97316;
        display: inline-block;
        flex-shrink: 0;
        margin-top: 6px;
    }

    .footer-navy-heading {
        font-family: var(--font-display);
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #F59E0B !important;
        margin: 0 0 16px;
    }

    .footer-navy-top {
        min-height: 40px;
        display: inline-flex;
        align-items: center;
        padding: 0 18px;
        border-radius: 10px;
        background: #FFFFFF;
        color: #14233C !important;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    html.dark .site-footer-navy,
    html.dark-mode .site-footer-navy {
        background: #14233C !important;
        border-top: 1px solid #1E3A5F !important;
    }
    </style>
</head>

<body>

    <?php
    $siswaNama = $username;
    $activePage = 'dashboard';
    require __DIR__ . '/Navbar-siswa.php';
    ?>

    <main id="atas" class="container" style="flex:1; padding:32px 16px;">

        <!-- Header Dashboard -->
        <div style="margin-bottom:24px; display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:14px;">
            <div>
                <h1 class="dash-title" style="font-family:var(--font-display); font-size:26px; font-weight:800; letter-spacing:-0.5px; margin:0 0 6px;">
                    Dashboard Siswa
                </h1>
                <p style="color:var(--muted); font-size:13px; margin:0;">
                    Ruang belajar dan informasi peminjaman Perpustakaan Skaju.
                </p>
            </div>

            <div class="date-badge" style="display:inline-flex; align-items:center; gap:8px; padding:9px 16px; border-radius:12px; font-size:12px; font-weight:700;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <span><?= date('d M Y'); ?></span>
            </div>
        </div>

        <!-- Banner Sapaan Siswa -->
        <section class="student-welcome">
            <h2>
                Halo, <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>!
            </h2>
            <p>
                Selamat datang di Perpustakaan Digital SMK Negeri 7 Batam. Yuk, temukan buku favoritmu dan pantau aktivitas sirkulasi belajarmu di sini.
            </p>
            <div class="welcome-tag">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                </svg>
                <span>Semangat membaca dan terus berkarya</span>
            </div>
        </section>

        <!-- Kartu Statistik -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:18px; margin-bottom:28px;">

            <div class="stat-card" style="border-radius:18px; padding:22px; border-top:3px solid #2563EB;">
                <div class="stat-card-label" style="font-size:11px; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:0.5px;">
                    Buku Dipinjam
                </div>
                <div style="font-family:var(--font-display); font-size:32px; font-weight:800; margin-top:8px;">
                    <?= $bukuDipinjam; ?>
                </div>
                <div style="font-size:12px; color:var(--muted); margin-top:4px;">
                    Peminjaman yang masih aktif
                </div>
            </div>

            <div class="stat-card" style="border-radius:18px; padding:22px; border-top:3px solid #EA580C;">
                <div class="stat-card-label" style="font-size:11px; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:0.5px;">
                    Riwayat Peminjaman
                </div>
                <div style="font-family:var(--font-display); font-size:32px; font-weight:800; margin-top:8px;">
                    <?= $totalRiwayat; ?>
                </div>
                <div style="font-size:12px; color:var(--muted); margin-top:4px;">
                    Total transaksi yang pernah tercatat
                </div>
            </div>

            <div class="stat-card" style="border-radius:18px; padding:22px; border-top:3px solid #F59E0B;">
                <div class="stat-card-label" style="font-size:11px; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:0.5px;">
                    Kunjungan Menunggu
                </div>
                <div style="font-family:var(--font-display); font-size:32px; font-weight:800; margin-top:8px; color:#F59E0B;">
                    <?= $kunjunganMenunggu; ?>
                </div>
                <div style="font-size:12px; color:var(--muted); margin-top:4px;">
                    Pengajuan yang menunggu konfirmasi
                </div>
            </div>

        </div>

        <!-- Menu Pintasan Cepat -->
        <div style="margin-bottom:14px;">
            <h3 class="section-heading" style="font-family:var(--font-display); font-size:17px; font-weight:800; margin:0 0 4px;">
                Akses Cepat
            </h3>
            <p style="font-size:12px; color:var(--muted); margin:0;">
                Pilih menu sirkulasi buku yang ingin kamu tuju.
            </p>
        </div>

        <div class="student-shortcuts">

            <a href="peminjaman-siswa.php" class="shortcut-link">
                <div class="shortcut-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                    </svg>
                </div>
                <div>
                    <strong style="display:block; font-size:13px; font-weight:700; margin-bottom:2px;">Peminjaman Saya</strong>
                    <small style="color:var(--muted); font-size:11px;">Pantau buku yang dipinjam</small>
                </div>
            </a>

            <a href="riwayat-peminjaman.php" class="shortcut-link">
                <div class="shortcut-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </div>
                <div>
                    <strong style="display:block; font-size:13px; font-weight:700; margin-bottom:2px;">Riwayat Peminjaman</strong>
                    <small style="color:var(--muted); font-size:11px;">Lihat transaksi sebelumnya</small>
                </div>
            </a>

            <a href="kunjungan-siswa.php" class="shortcut-link">
                <div class="shortcut-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                </div>
                <div>
                    <strong style="display:block; font-size:13px; font-weight:700; margin-bottom:2px;">Kunjungan Kelas</strong>
                    <small style="color:var(--muted); font-size:11px;">Jadwalkan kunjungan baru</small>
                </div>
            </a>

        </div>

        <!-- Tabel Peminjaman Terakhir -->
        <div class="card-table" style="border-radius:18px; padding:22px; margin-bottom:28px;">

            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
                <h3 class="section-heading" style="font-family:var(--font-display); font-size:16px; font-weight:800; margin:0;">
                    Peminjaman Terakhir
                </h3>

                <a href="riwayat-peminjaman.php" style="font-size:12px; font-weight:700; color:var(--primary); text-decoration:none;">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th class="table-head-th">ID Transaksi</th>
                            <th class="table-head-th">Judul Buku</th>
                            <th class="table-head-th">Tanggal Pinjam</th>
                            <th class="table-head-th">Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($transaksiTerakhir)): ?>
                            <tr>
                                <td colspan="4" class="empty-box-siswa" style="text-align:center; padding:38px 16px; font-weight:600; font-size:13px;">
                                    Belum ada transaksi peminjaman. Jelajahi katalog untuk menemukan bacaan favoritmu!
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transaksiTerakhir as $trx): ?>
                                <tr>
                                    <td>
                                        <strong>TRX-<?= str_pad((int)$trx['PeminjamanID'], 4, '0', STR_PAD_LEFT); ?></strong>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($trx['judul'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td>
                                        <?= date('d M Y', strtotime($trx['tgl_pinjam'])); ?>
                                    </td>
                                    <td>
                                        <span class="status <?= htmlspecialchars(strtolower($trx['status_peminjaman']), ENT_QUOTES, 'UTF-8'); ?>">
                                            <?= htmlspecialchars(ucfirst($trx['status_peminjaman']), ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </main>

    <!-- FOOTER NAVY SELARAS TABEL & FOOTER ADMIN (FOTO 4) -->
    <footer class="site-footer site-footer-navy" style="padding-top:45px;">

        <div class="container footer-navy-grid">

            <div>
                <a href="#atas" class="footer-navy-brand">
                    <img src="pic/logobuk.jpg" alt="Logo Perpustakaan Skaju" class="footer-navy-logo">
                    <span>
                        <span class="footer-navy-name">Perpustakaan Skaju</span>
                        <span class="footer-navy-sub">SMK Negeri 7 Batam</span>
                    </span>
                </a>

                <p class="footer-navy-desc">
                    Perpustakaan digital sekolah untuk menemukan koleksi buku, informasi, dan kegiatan literasi.
                </p>

                <ul class="footer-navy-list">
                    <li class="footer-navy-row">
                        <span class="footer-dot" aria-hidden="true"></span>
                        <span><strong>Lokasi:</strong> Samping Lab TKJ, SMK Negeri 7 Batam</span>
                    </li>
                    <li class="footer-navy-row">
                        <span class="footer-dot" aria-hidden="true"></span>
                        <span><strong>Jam buka:</strong> Senin sampai Jumat, 07.00 sampai 15.30 WIB</span>
                    </li>
                </ul>
            </div>

            <nav aria-label="Layanan perpustakaan">
                <h2 class="footer-navy-heading">Layanan</h2>
                <ul class="footer-navy-list">
                    <li class="footer-navy-row">
                        <span class="footer-dot" aria-hidden="true"></span>
                        <span>Maksimal 3 buku selama 7 hari</span>
                    </li>
                    <li class="footer-navy-row">
                        <span class="footer-dot" aria-hidden="true"></span>
                        <span>Verifikasi dengan kartu pelajar</span>
                    </li>
                    <li>
                        <a href="pilihan.php" class="footer-navy-link">Pilihan pustakawan</a>
                    </li>
                    <li>
                        <a href="index.php#baru" class="footer-navy-link">Buku baru per rak</a>
                    </li>
                </ul>
            </nav>

            <nav aria-label="Tautan cepat">
                <h2 class="footer-navy-heading">Tautan</h2>
                <ul class="footer-navy-list">
                    <li>
                        <a href="index.php" class="footer-navy-link">Beranda</a>
                    </li>
                    <li>
                        <a href="katalog.php" class="footer-navy-link">Katalog buku</a>
                    </li>
                    <li>
                        <a href="riwayat-peminjaman.php" class="footer-navy-link">Riwayat peminjaman</a>
                    </li>
                    <li>
                        <a href="kunjungan-siswa.php" class="footer-navy-link">Kunjungan saya</a>
                    </li>
                </ul>
            </nav>

        </div>

        <div class="container footer-navy-bottom" style="margin-top:35px; padding:20px 0;">
            <div>
                <p class="footer-navy-title">Perpustakaan Skaju, Platform Digital SMK Negeri 7 Batam</p>
                <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
            </div>

            <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
        </div>

    </footer>

    <!-- SCRIPT TOGGLE THEME LENGKAP -->
    <script>
        function updateThemeIcons(isDark) {
            const sunIcon = document.getElementById('sunIcon');
            const moonIcon = document.getElementById('moonIcon');
            if (!sunIcon || !moonIcon) return;

            if (isDark) {
                sunIcon.style.display = 'block';
                moonIcon.style.display = 'none';
            } else {
                sunIcon.style.display = 'none';
                moonIcon.style.display = 'block';
            }
        }

        function toggleTheme() {
            const html = document.documentElement;
            const isDark = html.classList.contains('dark') || html.classList.contains('dark-mode');

            if (isDark) {
                html.classList.remove('dark');
                html.classList.remove('dark-mode');
                localStorage.setItem('theme', 'light');
                updateThemeIcons(false);
            } else {
                html.classList.add('dark');
                html.classList.add('dark-mode');
                localStorage.setItem('theme', 'dark');
                updateThemeIcons(true);
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const html = document.documentElement;
            const isDark = html.classList.contains('dark') || html.classList.contains('dark-mode');
            updateThemeIcons(isDark);
        });
    </script>

</body>
</html>