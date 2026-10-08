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

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="style-skaju-murni.css">

    <script>
        if (
            localStorage.theme === 'dark' ||
            (
                !('theme' in localStorage) &&
                window.matchMedia('(prefers-color-scheme: dark)').matches
            )
        ) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

   <style>
:root {
    --bg-body: #f0f6ff;
    --card-bg: #ffffff;
    --ink: #0f172a;
    --muted: #64748b;
    --line: #dbeafe;
    --primary: #2563eb;
    --primary-soft: rgba(37, 99, 235, 0.08);
    --yellow-accent: #2563eb;
}

.dark {
    --bg-body: #0f172a;
    --card-bg: #1e293b;
    --ink: #f1f5f9;
    --muted: #94a3b8;
    --line: #334155;
    --primary: #38bdf8;
    --primary-soft: rgba(56, 189, 248, 0.10);
    --yellow-accent: #38bdf8;
}


/* =========================================================
   BODY
========================================================= */

body {
    background: var(--bg-body) !important;
    color: var(--ink) !important;
    font-family: var(--font-body);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    transition:
        background-color 0.3s ease,
        color 0.3s ease;
}


/* =========================================================
   NAVBAR
========================================================= */

.site-header {
    background: rgba(255, 255, 255, 0.9) !important;
    border-bottom: 1px solid var(--line) !important;
    transition: background 0.3s ease, border-color 0.3s ease;
}

.dark .site-header {
    background: rgba(30, 41, 59, 0.9) !important;
}


/* Nav biasa */
.main-nav a {
    padding: 6px 12px;
    border-radius: 8px;
    transition: all 0.2s ease;
}


/* Hover light */
.main-nav a:hover {
    color: #2563eb !important;
    background: rgba(37, 99, 235, 0.08);
}


/* Active light */
.main-nav a.active,
.main-nav a[aria-current="page"] {
    color: #2563eb !important;
    background: rgba(37, 99, 235, 0.10);
    font-weight: 700;
}


/* Dark navbar */
.dark .main-nav a {
    color: #94a3b8 !important;
}

.dark .main-nav a:hover,
.dark .main-nav a.active,
.dark .main-nav a[aria-current="page"] {
    color: #38bdf8 !important;
    background: rgba(56, 189, 248, 0.10) !important;
}


/* =========================================================
   JUDUL
========================================================= */

h1,
h2,
h3 {
    color: var(--ink);
}

.dark h1,
.dark h3 {
    color: var(--yellow-accent);
}


/* =========================================================
   THEME TOGGLE
========================================================= */

.theme-toggle {
    position: fixed;
    top: 92px;
    right: 24px;
    z-index: 100;

    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;

    min-height: 44px;
    padding: 0 15px;

    border: 1px solid var(--line);
    border-radius: 999px;

    background: var(--card-bg);
    color: var(--ink);

    box-shadow:
        0 8px 22px rgba(15, 23, 42, 0.12);

    font: 600 12px/1 var(--font-body);

    cursor: pointer;

    transition:
        background-color 0.25s ease,
        color 0.25s ease,
        border-color 0.25s ease,
        box-shadow 0.25s ease,
        transform 0.25s ease;
}

.theme-toggle:hover {
    transform: translateY(-2px);

    box-shadow:
        0 12px 26px rgba(37, 99, 235, 0.18);

    border-color: #93c5fd;
}

.theme-toggle:focus-visible {
    outline: 3px solid rgba(59, 130, 246, 0.35);
    outline-offset: 3px;
}

.theme-icon {
    width: 18px;
    height: 18px;
    flex: 0 0 18px;
}

#sunIcon {
    display: none;
}

.dark #moonIcon {
    display: none;
}

.dark #sunIcon {
    display: block;
}

.dark .theme-toggle {
    color: #38bdf8;
    border-color: #475569;
    background: #1e293b;
}


/* =========================================================
   WELCOME SISWA
========================================================= */

.student-welcome {
    background: linear-gradient(
        120deg,
        #2563eb,
        #38bdf8
    );

    border-radius: 18px;
    padding: 24px 28px;

    color: white;

    margin-bottom: 28px;

    box-shadow:
        0 12px 30px -12px rgba(37, 99, 235, 0.35);

    position: relative;
    overflow: hidden;
}


/* efek halus */
.student-welcome::after {
    content: "";
    position: absolute;
    width: 180px;
    height: 180px;
    right: -60px;
    top: -80px;

    border-radius: 50%;

    background: rgba(255, 255, 255, 0.08);
}


.student-welcome h2 {
    font-family: var(--font-display);
    font-size: 22px;
    font-weight: 800;
    margin-bottom: 6px;
    color: #ffffff !important;
}

.student-welcome p {
    font-size: 13px;
    color: rgba(255, 255, 255, 0.88);
    line-height: 1.7;
    margin: 0;
}

.student-welcome .welcome-date {
    display: inline-block;

    margin-top: 14px;
    padding: 7px 11px;

    border: 1px solid rgba(255, 255, 255, 0.35);
    background: rgba(255, 255, 255, 0.12);

    border-radius: 8px;

    font-size: 12px;
}


/* =========================================================
   STATISTIC CARDS
========================================================= */

.stat-card,
.card-table {
    background: var(--card-bg) !important;
    border-color: var(--line) !important;
    color: var(--ink) !important;

    transition:
        background-color 0.3s ease,
        border-color 0.3s ease,
        transform 0.2s ease,
        box-shadow 0.2s ease;
}


/* Card statistik hover */
.stat-card:hover {
    transform: translateY(-2px);

    box-shadow:
        0 12px 28px -10px rgba(15, 23, 42, 0.10) !important;
}


/* angka */
.stat-card div[style*="font-family"] {
    color: var(--ink) !important;
}


/* label */
.stat-card div[style*="font-size: 11px"],
.stat-card div[style*="font-size: 12px"] {
    color: var(--muted) !important;
}


/* =========================================================
   AKSES CEPAT
========================================================= */

.student-shortcuts {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(190px, 1fr));

    gap: 16px;
    margin-bottom: 28px;
}


.shortcut-link {
    display: flex;
    align-items: center;
    gap: 14px;

    padding: 18px;

    background: var(--card-bg);

    border: 1px solid var(--line);
    border-radius: 14px;

    text-decoration: none;
    color: var(--ink) !important;

    transition:
        transform 0.2s ease,
        box-shadow 0.2s ease,
        border-color 0.2s ease;
}


.shortcut-link:hover {
    transform: translateY(-3px);

    border-color: #93c5fd;

    box-shadow:
        0 10px 24px -10px rgba(37, 99, 235, 0.25);
}


/* icon */
.shortcut-icon {
    width: 43px;
    height: 43px;

    flex-shrink: 0;

    display: flex;
    justify-content: center;
    align-items: center;

    background: #eff6ff;
    color: #2563eb;

    border-radius: 12px;

    font-size: 21px;
}


.dark .shortcut-icon {
    background: #263d59;
    color: #7dd3fc;
}


/* teks shortcut */
.shortcut-link strong {
    display: block;

    font-size: 13px;
    margin-bottom: 4px;

    color: var(--ink);
}

.shortcut-link small {
    color: var(--muted);
    font-size: 11px;
}


/* =========================================================
   TABLE
========================================================= */

.table-wrap {
    border-color: var(--line) !important;
}

table.data {
    width: 100%;
    border-collapse: collapse;
}

table.data th {
    background: rgba(0, 0, 0, 0.02);

    color: var(--muted);

    border-bottom: 1px solid var(--line);

    text-transform: uppercase;

    font-size: 11px;
    font-weight: 700;

    letter-spacing: 0.5px;
}

table.data td {
    border-bottom: 1px solid var(--line);
    color: var(--ink) !important;

    font-size: 13px;
}

table.data tr:hover td {
    background: rgba(37, 99, 235, 0.025);
}


/* Dark table */
.dark table.data th {
    background: #111827 !important;
    color: #94a3b8 !important;
    border-bottom: 1px solid #334155 !important;
}

.dark table.data td {
    background: #1e293b !important;
    color: #f1f5f9 !important;
    border-bottom: 1px solid #334155 !important;
}

.dark table.data tr:hover td {
    background: #273548 !important;
}


/* =========================================================
   STATUS PEMINJAMAN
========================================================= */

.status {
    display: inline-flex;
    align-items: center;

    padding: 5px 9px;

    border-radius: 999px;

    font-size: 11px;
    font-weight: 700;
}


/* dipinjam */
.status.dipinjam {
    background: #dbeafe;
    color: #1d4ed8;
}


/* dikembalikan */
.status.dikembalikan {
    background: #dcfce7;
    color: #15803d;
}


/* menunggu */
.status.menunggu {
    background: #fef3c7;
    color: #b45309;
}


/* dark */
.dark .status.dipinjam {
    background: rgba(59, 130, 246, 0.15);
    color: #60a5fa;
}

.dark .status.dikembalikan {
    background: rgba(34, 197, 94, 0.15);
    color: #4ade80;
}

.dark .status.menunggu {
    background: rgba(245, 158, 11, 0.15);
    color: #fbbf24;
}


/* =========================================================
   EMPTY STATE
========================================================= */

.empty-state {
    text-align: center;
    padding: 30px 15px !important;
    color: var(--muted) !important;
}


/* =========================================================
   FOOTER
========================================================= */

.site-footer {
    background: var(--card-bg) !important;
    border-top: 1px solid var(--line) !important;

    transition:
        background-color 0.3s ease,
        border-color 0.3s ease;
}

.dark .site-footer {
    background: #1e293b !important;
    border-top-color: #334155 !important;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 768px) {

    .theme-toggle {
        top: 82px;
        right: 14px;

        min-height: 40px;
        padding: 0 12px;
        gap: 7px;
    }

    .theme-label {
        font-size: 11px;
    }

    main.container {
        padding-top: 24px !important;
    }

    .student-welcome {
        padding: 21px;
    }

    .student-welcome h2 {
        font-size: 20px;
    }

    .card-table {
        padding: 16px !important;
    }
}


@media (max-width: 600px) {

    .student-shortcuts {
        grid-template-columns: 1fr;
    }

    .stat-card {
        padding: 20px !important;
    }

    table.data {
        min-width: 600px;
    }

    .table-wrap {
        overflow-x: auto;
    }
}
</style>

</head>

<body>

    <!-- Tombol Tema -->
    <button
        type="button"
        id="themeToggle"
        class="theme-toggle"
        onclick="toggleTheme()"
        aria-label="Aktifkan tema gelap"
        title="Ganti tema">
        <svg id="moonIcon" class="theme-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M20.35 15.35A9 9 0 0 1 8.65 3.65 9 9 0 1 0 20.35 15.35Z"
                stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <svg id="sunIcon" class="theme-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="1.8"/>
            <path d="M12 2.5v2M12 19.5v2M4.93 4.93l1.42 1.42M17.65 17.65l1.42 1.42M2.5 12h2M19.5 12h2M4.93 19.07l1.42-1.42M17.65 6.35l1.42-1.42"
                stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
        <span id="themeLabel" class="theme-label">Mode Gelap</span>
    </button>

    <?php
    $siswaNama = $username;
    $activePage = 'dashboard';

    /*
     * Pastikan nama file navbar sesuai dengan
     * file navbar siswa yang kamu miliki.
     */
    require __DIR__ . '/Navbar-siswa.php';
    ?>

    <main id="atas" class="container" style="flex:1; padding:36px 0;">

        <!-- Judul Dashboard -->
        <div style="margin-bottom:24px; display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:12px;">
            <div>
                <h1 style="font-family:var(--font-display); font-size:26px; font-weight:800; letter-spacing:-0.5px;">
                    Dashboard Siswa
                </h1>

                <p style="color:var(--muted); font-size:13px; margin-top:4px;">
                    Ruang belajar dan informasi peminjaman Perpustakaan Skaju.
                </p>
            </div>

            <div style="background:var(--card-bg); border:1px solid var(--line); padding:8px 16px; border-radius:10px; font-size:13px; font-weight:600;">
                📅 <?= date('d M Y'); ?>
            </div>
        </div>

        <!-- Sapaan Siswa -->
        <section class="student-welcome">
            <h2>
                Halo, <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>! 👋
            </h2>

            <p>
                Selamat datang di Perpustakaan Skaju.
                Yuk, temukan bacaan baru dan pantau aktivitas peminjaman bukumu di sini.
            </p>

            <span class="welcome-date">
                📚 Semangat membaca dan belajar!
            </span>
        </section>

        <!-- Kartu Statistik -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:20px; margin-bottom:28px;">

            <div class="stat-card" style="border:1px solid var(--line); border-radius:16px; padding:24px; box-shadow:0 10px 25px -5px rgba(15,23,42,0.03);">
                <div style="font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase;">
                    Buku Dipinjam
                </div>

                <div style="font-family:var(--font-display); font-size:32px; font-weight:800; margin-top:10px;">
                    <?= $bukuDipinjam; ?>
                </div>

                <div style="font-size:12px; color:var(--muted); margin-top:6px;">
                    Peminjaman yang masih aktif
                </div>
            </div>

            <div class="stat-card" style="border:1px solid var(--line); border-radius:16px; padding:24px; box-shadow:0 10px 25px -5px rgba(15,23,42,0.03);">
                <div style="font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase;">
                    Riwayat Peminjaman
                </div>

                <div style="font-family:var(--font-display); font-size:32px; font-weight:800; margin-top:10px;">
                    <?= $totalRiwayat; ?>
                </div>

                <div style="font-size:12px; color:var(--muted); margin-top:6px;">
                    Total transaksi peminjamanmu
                </div>
            </div>

            <div class="stat-card" style="border:1px solid var(--line); border-radius:16px; padding:24px; box-shadow:0 10px 25px -5px rgba(15,23,42,0.03); position:relative; overflow:hidden;">
                <div style="position:absolute; top:0; left:0; width:4px; height:100%; background:#d97706;"></div>

                <div style="font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase;">
                    Kunjungan Menunggu
                </div>

                <div style="font-family:var(--font-display); font-size:32px; font-weight:800; margin-top:10px; color:#d97706;">
                    <?= $kunjunganMenunggu; ?>
                </div>

                <div style="font-size:12px; color:var(--muted); margin-top:6px;">
                    Pengajuan yang belum diproses
                </div>
            </div>

        </div>

        <!-- Menu Pintasan -->
        <div style="margin-bottom:15px;">
            <h3 style="font-family:var(--font-display); font-size:17px; font-weight:700;">
                Akses Cepat
            </h3>

            <p style="font-size:12px; color:var(--muted); margin-top:4px;">
                Akses menu perpustakaan yang kamu butuhkan.
            </p>
        </div>

        <div class="student-shortcuts">

            <a href="peminjaman-siswa.php" class="shortcut-link">
                <div class="shortcut-icon">📖</div>
                <div>
                    <strong>Peminjaman Saya</strong>
                    <small>Pantau buku yang dipinjam</small>
                </div>
            </a>

            <a href="riwayat-peminjaman.php" class="shortcut-link">
                <div class="shortcut-icon">🕘</div>
                <div>
                    <strong>Riwayat Peminjaman</strong>
                    <small>Lihat transaksi sebelumnya</small>
                </div>
            </a>

            <a href="kunjungan-siswa.php" class="shortcut-link">
                <div class="shortcut-icon">🏫</div>
                <div>
                    <strong>Kunjungan Perpustakaan</strong>
                    <small>Lihat menu kunjungan</small>
                </div>
            </a>

        </div>

        <!-- Tabel Peminjaman Terakhir -->
        <div class="card-table" style="border:1px solid var(--line); border-radius:18px; padding:24px; margin-bottom:28px; box-shadow:0 10px 25px -5px rgba(15,23,42,0.03);">

            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:18px;">
                <h3 style="font-family:var(--font-display); font-size:17px; font-weight:700;">
                    Peminjaman Terakhir
                </h3>

                <a href="riwayat-peminjaman.php" style="font-size:13px; font-weight:600; color:#2563eb;">
                    Lihat Riwayat &gt;&gt;
                </a>
            </div>

            <div class="table-wrap" style="overflow-x:auto; border:1px solid var(--line); border-radius:12px;">
                <table class="data" style="width:100%;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Judul Buku</th>
                            <th>Tanggal Pinjam</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($transaksiTerakhir)): ?>

                            <tr>
                                <td colspan="4" class="empty-state">
                                    Belum ada riwayat peminjaman.
                                    Yuk, temukan buku yang ingin kamu baca!
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($transaksiTerakhir as $trx): ?>
                                <tr>
                                    <td>
                                        <strong>
                                            TRX-0<?= (int) $trx['PeminjamanID']; ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($trx['judul'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($trx['tgl_pinjam'], ENT_QUOTES, 'UTF-8'); ?>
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

    <!-- Footer -->
    <!-- ==================== FOOTER ==================== -->

    <footer class="site-footer site-footer-navy">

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
                    Perpustakaan digital sekolah untuk
                    menemukan koleksi buku, informasi,
                    dan kegiatan literasi.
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


        <div class="container footer-navy-bottom">

            <div>
                <p class="footer-navy-title">Perpustakaan Skaju, Platform Digital SMK Negeri 7 Batam</p>
                <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
            </div>

            <a href="#atas" class="footer-navy-top">Kembali ke atas ↑</a>

        </div>

    </footer>

    <script>
        function syncThemeButton() {
            const isDark = document.documentElement.classList.contains('dark');
            const button = document.getElementById('themeToggle');
            const label = document.getElementById('themeLabel');

            if (!button || !label) return;

            label.textContent = isDark ? 'Mode Terang' : 'Mode Gelap';
            button.setAttribute(
                'aria-label',
                isDark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap'
            );
            button.setAttribute(
                'title',
                isDark ? 'Beralih ke tema terang' : 'Beralih ke tema gelap'
            );
        }

        function toggleTheme() {
            const root = document.documentElement;
            const isDark = root.classList.toggle('dark');

            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            syncThemeButton();
        }

        document.addEventListener('DOMContentLoaded', syncThemeButton);
    </script>

</body>
</html>