<?php
session_start();
require_once __DIR__ . '/koneksi.php';

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/kunjungan.php');

/* ==================================================
   CEK LOGIN SISWA
================================================== */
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

/* ==================================================
   AMBIL DATA KUNJUNGAN SISWA
================================================== */
$dataKunjungan = [];

$stmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM kunjungan
     WHERE UserID = ?
     ORDER BY KunjunganID DESC"
);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $UserID);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $dataKunjungan[] = $row;
        }
    }

    mysqli_stmt_close($stmt);
}

/* ==================================================
   HITUNG STATUS
================================================== */
$totalKunjungan = count($dataKunjungan);
$menunggu = 0;
$disetujui = 0;
$ditolak = 0;

foreach ($dataKunjungan as $kunjungan) {
    $status = strtolower(trim($kunjungan['status'] ?? ''));

    if ($status === 'menunggu') {
        $menunggu++;
    } elseif ($status === 'disetujui') {
        $disetujui++;
    } elseif ($status === 'ditolak') {
        $ditolak++;
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kunjungan Perpustakaan | Skaju Pustaka</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style-skaju-murni.css?v=20261109-table3">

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
            --font-body: 'Inter', sans-serif;
            --font-display: 'Plus Jakarta Sans', sans-serif;
        }

        html.dark, html.dark-mode {
            --bg-body: #0B132B;
            --card-bg: #14233C;
            --ink: #F1F5F9;
            --muted: #94A3B8;
            --line: #1E3A5F;
            --primary: #38BDF8;
        }

        body {
            background: var(--bg-body) !important;
            color: var(--ink) !important;
            font-family: var(--font-body);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: background-color 0.3s ease, color 0.3s ease;
            margin: 0;
        }

        /* PAGE HEADER */
        .page-header {
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 16px;
        }

        .page-header h1 {
            font-family: var(--font-display);
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -0.6px;
            margin: 0 0 6px;
            color: var(--ink);
        }

        .page-header p {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.7;
            margin: 0;
        }

        /* AKSEN KUNING EMAS SAAT DARK MODE */
        html.dark .page-header h1,
        html.dark-mode .page-header h1,
        html.dark .visit-card-header h3,
        html.dark-mode .visit-card-header h3,
        html.dark .visit-stat-label,
        html.dark-mode .visit-stat-label,
        html.dark table.data th,
        html.dark-mode table.data th,
        html.dark .footer-navy-heading,
        html.dark-mode .footer-navy-heading {
            color: #FBBF24 !important;
        }

        .date-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            background: var(--card-bg) !important;
            border: 1px solid var(--line) !important;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
            color: var(--ink) !important;
        }

        /* WELCOME CARD */
        .visit-welcome {
            background: linear-gradient(135deg, #0369a1 0%, #0284c7 50%, #2563eb 100%) !important;
            border-radius: 20px;
            padding: 28px 32px;
            color: #FFFFFF !important;
            margin-bottom: 28px;
            box-shadow: 0 14px 34px -10px rgba(2, 132, 199, 0.40);
            border: 1px solid rgba(255, 255, 255, 0.15);
            position: relative;
            overflow: hidden;
        }

        .visit-welcome h2 {
            font-family: var(--font-display);
            font-size: 24px;
            font-weight: 800;
            color: #FFFFFF !important;
            margin: 0 0 8px;
        }

        .visit-welcome p {
            color: #E0F2FE !important;
            font-size: 13px;
            line-height: 1.7;
            max-width: 650px;
            margin: 0;
        }

        /* STAT CARDS */
        .visit-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .visit-stat {
            background: var(--card-bg) !important;
            border: 1px solid var(--line) !important;
            border-radius: 18px;
            padding: 22px;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }

        .visit-stat:nth-child(1) { border-top: 3px solid #2563EB !important; }
        .visit-stat:nth-child(2) { border-top: 3px solid #F59E0B !important; }
        .visit-stat:nth-child(3) { border-top: 3px solid #16A34A !important; }
        .visit-stat:nth-child(4) { border-top: 3px solid #DC2626 !important; }

        .visit-stat:hover {
            transform: translateY(-3px);
            border-color: #93C5FD !important;
            box-shadow: 0 12px 28px -8px rgba(23, 35, 60, 0.12) !important;
        }

        .visit-stat-label {
            color: var(--muted);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* ANGKA STATISTIK WARNA BIRU */
        .visit-stat-number {
            font-family: var(--font-display);
            color: #2563EB;
            font-size: 32px;
            font-weight: 800;
            margin-top: 8px;
        }

        html.dark .visit-stat-number,
        html.dark-mode .visit-stat-number {
            color: #38BDF8 !important;
        }

        .visit-stat-desc {
            color: var(--muted);
            font-size: 12px;
            margin-top: 4px;
        }

        /* CONTENT CARD */
        .visit-card {
            background: var(--card-bg) !important;
            border: 1px solid var(--line) !important;
            border-radius: 18px;
            padding: 24px;
            margin-bottom: 28px;
        }

        /* Di layar lebar: teks kiri lebih sempit, tabel sedikit lebih lebar */
        @media (min-width: 1024px) {
            .visit-card {
                grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.35fr);
                align-items: center;
            }
        }

        .visit-card-header {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            gap: 8px;
            margin-bottom: 16px;
        }

        .visit-card-header h3 {
            font-family: var(--font-display);
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.4px;
            line-height: 1.25;
            color: var(--ink);
            margin: 0;
        }

        .visit-card-header p {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.7;
            margin: 0;
            max-width: 330px;
        }

        @media (min-width: 1024px) {
            .visit-card-header {
                margin-bottom: 0;
                padding-right: 8px;
            }

            .visit-card-header h3 {
                font-size: 24px;
            }

            .visit-card-header p {
                font-size: 15px;
            }
        }

        /* TABEL: maksimal 5 baris, sisanya bisa di-scroll */
        .visit-table-col {
            min-width: 0;
        }

        .table-wrap {
            overflow: auto;
            max-height: 430px; /* cadangan sebelum dihitung JS */
            border: 1px solid var(--line);
            border-radius: 14px;
            background: transparent;
            scrollbar-width: thin;
            scrollbar-color: rgba(100, 116, 139, 0.45) transparent;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
        }

        .table-wrap::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        .table-wrap::-webkit-scrollbar-track {
            background: transparent;
        }

        .table-wrap::-webkit-scrollbar-thumb {
            background: rgba(100, 116, 139, 0.45);
            border-radius: 999px;
        }

        .table-wrap::-webkit-scrollbar-thumb:hover {
            background: rgba(100, 116, 139, 0.7);
        }

        html.dark .table-wrap::-webkit-scrollbar-thumb,
        html.dark-mode .table-wrap::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.4);
        }

        html.dark .table-wrap::-webkit-scrollbar-thumb:hover,
        html.dark-mode .table-wrap::-webkit-scrollbar-thumb:hover {
            background: rgba(148, 163, 184, 0.65);
        }

        .table-wrap.is-scrollable {
            box-shadow: inset 0 -18px 18px -18px rgba(15, 23, 42, 0.28);
        }

        .table-wrap:focus-visible {
            outline: 2px solid var(--primary);
            outline-offset: 2px;
        }

        .table-hint {
            display: flex;
            align-items: center;
            gap: 6px;
            margin: 10px 2px 0;
            font-size: 11px;
            line-height: 1.5;
            color: var(--muted);
        }

        .table-hint svg {
            flex-shrink: 0;
            opacity: 0.8;
        }

        table.data {
            width: 100%;
            min-width: 0; /* biar tidak ada scroll ke samping */
            table-layout: auto;
            border-collapse: collapse;
            font-size: 13px;
            background: transparent !important;
        }

        table.data th,
        table.data td {
            overflow-wrap: anywhere;
            white-space: normal;
        }

        table.data th:first-child,
        table.data td:first-child {
            width: 52px;
        }

        table.data th:last-child,
        table.data td:last-child {
            width: 132px;
        }

        table.data th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: #F7F9FC;
            color: var(--muted);
            border-bottom: 1px solid var(--line);
            box-shadow: inset 0 -1px 0 var(--line);
            text-transform: uppercase;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
            padding: 14px 18px;
            text-align: left;
        }

        table.data td {
            border-bottom: 1px solid var(--line);
            color: var(--ink) !important;
            font-size: 13px;
            padding: 14px 18px;
            background: transparent !important;
        }

        html.dark .table-wrap,
        html.dark-mode .table-wrap {
            background: #101B30 !important;
            border-color: #1E3A5F !important;
        }

        html.dark table.data th,
        html.dark-mode table.data th {
            background: #0B132B !important;
            border-bottom-color: #1E3A5F !important;
            box-shadow: inset 0 -1px 0 #1E3A5F;
        }

        html.dark table.data td,
        html.dark-mode table.data td {
            background: #14233C !important;
            border-bottom-color: rgba(30, 58, 95, 0.6) !important;
            color: #E2E8F0 !important;
        }

        table.data tr:last-child td {
            border-bottom: none;
        }

        table.data tr:hover td {
            background: rgba(37, 99, 235, 0.04) !important;
        }

        html.dark table.data tr:hover td,
        html.dark-mode table.data tr:hover td {
            background: #1B2E4F !important;
        }

        /* STATUS BADGE */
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

        .status.menunggu {
            background: rgba(245, 158, 11, 0.12);
            color: #B45309;
        }

        .status.disetujui {
            background: rgba(22, 163, 74, 0.12);
            color: #15803D;
        }

        .status.ditolak {
            background: rgba(220, 38, 38, 0.12);
            color: #DC2626;
        }

        .status.default {
            background: rgba(100, 116, 139, 0.12);
            color: var(--muted);
        }

        html.dark .status.menunggu,
        html.dark-mode .status.menunggu {
            background: rgba(251, 191, 36, 0.2);
            color: #FDE68A;
        }

        html.dark .status.disetujui,
        html.dark-mode .status.disetujui {
            background: rgba(34, 197, 94, 0.2);
            color: #86EFAC;
        }

        html.dark .status.ditolak,
        html.dark-mode .status.ditolak {
            background: rgba(239, 68, 68, 0.2);
            color: #FCA5A5;
        }

        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 48px 20px !important;
            background: transparent !important;
        }

        .empty-icon {
            width: 58px;
            height: 58px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: rgba(37, 99, 235, 0.09);
            color: #2563EB;
        }

        html.dark .empty-icon,
        html.dark-mode .empty-icon {
            background: #101B30;
            color: #38BDF8;
        }

        .empty-title {
            color: var(--ink);
            font-family: var(--font-display);
            font-weight: 700;
            font-size: 16px;
            margin-bottom: 6px;
        }

        .empty-description {
            color: var(--muted);
            font-size: 13px;
        }
    </style>
</head>

<body>

    <?php
    $siswaNama = $username;
    $activePage = 'kunjungan';
    require __DIR__ . '/navbar-siswa.php';
    ?>

    <main id="atas" class="container" style="flex:1; padding:32px 16px;">

        <!-- Header -->
        <div class="page-header">
            <div>
                <h1>Kunjungan Perpustakaan</h1>
                <p>Lihat pengajuan dan status kunjunganmu ke Perpustakaan Skaju.</p>
            </div>

            <div class="date-badge">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <span><?= date('d M Y'); ?></span>
            </div>
        </div>

        <!-- Banner Selamat Datang -->
        <section class="visit-welcome">
            <h2>Halo, <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>!</h2>
            <p>
                Di halaman ini kamu bisa melihat status pengajuan kunjungan perpustakaan yang telah kamu ajukan.
            </p>
        </section>

        <!-- Kartu Statistik -->
        <div class="visit-stats stat-grid-mobile">
            <div class="visit-stat">
                <div class="visit-stat-label">Total Kunjungan</div>
                <div class="visit-stat-number"><?= $totalKunjungan; ?></div>
                <div class="visit-stat-desc">Total pengajuan kunjungan</div>
            </div>

            <div class="visit-stat">
                <div class="visit-stat-label">Menunggu</div>
                <div class="visit-stat-number"><?= $menunggu; ?></div>
                <div class="visit-stat-desc">Belum diproses petugas</div>
            </div>

            <div class="visit-stat">
                <div class="visit-stat-label">Disetujui</div>
                <div class="visit-stat-number"><?= $disetujui; ?></div>
                <div class="visit-stat-desc">Kunjungan yang disetujui</div>
            </div>

            <div class="visit-stat">
                <div class="visit-stat-label">Ditolak</div>
                <div class="visit-stat-number"><?= $ditolak; ?></div>
                <div class="visit-stat-desc">Pengajuan yang ditolak</div>
            </div>
        </div>

        <!-- Riwayat Kunjungan -->
        <section class="visit-card">
            <div class="visit-card-header">
                <div>
                    <h3>Riwayat Kunjungan</h3>
                    <p>Daftar pengajuan kunjungan yang terdaftar atas akunmu.</p>
                </div>
            </div>

            <div class="visit-table-col">
                <div class="table-wrap" tabindex="0" role="region" aria-label="Riwayat kunjungan (maksimal 5 baris, bisa di-scroll)">
                        <table class="data">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Keperluan / Tanggal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dataKunjungan)): ?>
                                <tr>
                                    <td colspan="3" class="empty-state">
                                        <div class="empty-icon">
                                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 21h18"></path>
                                                <path d="M5 21V7l8-4v18"></path>
                                                <path d="M19 21V11l-6-4"></path>
                                                <path d="M9 9h1"></path>
                                                <path d="M9 13h1"></path>
                                                <path d="M9 17h1"></path>
                                            </svg>
                                        </div>
                                        <div class="empty-title">Belum ada pengajuan kunjungan</div>
                                        <div class="empty-description">Data kunjunganmu akan muncul di halaman ini setelah diajukan.</div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dataKunjungan as $index => $kunjungan): ?>
                                    <?php
                                    $statusAsli = trim($kunjungan['status'] ?? '');
                                    $statusClass = strtolower($statusAsli);
                                    if (!in_array($statusClass, ['menunggu', 'disetujui', 'ditolak'])) {
                                        $statusClass = 'default';
                                    }
                                    $keperluan = $kunjungan['keperluan'] ?? 'Kunjungan Perpustakaan';
                                    $tglRencana = !empty($kunjungan['tgl_rencana']) ? date('d M Y', strtotime($kunjungan['tgl_rencana'])) : (!empty($kunjungan['tgl_kunjungan']) ? date('d M Y', strtotime($kunjungan['tgl_kunjungan'])) : '-');
                                    ?>
                                    <tr>
                                        <td><strong><?= $index + 1; ?></strong></td>
                                        <td>
                                            <strong><?= htmlspecialchars($keperluan, ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <div style="font-size:11px; color:var(--muted); margin-top:2px;">
                                                Tanggal: <?= htmlspecialchars($tglRencana, ENT_QUOTES, 'UTF-8'); ?>
                                            </div>
                                            <?php $catatanKunjungan = trim((string)($kunjungan['catatan'] ?? '')); ?>
                                            <?php if ($catatanKunjungan !== ''): ?>
                                                <div style="font-size:11px; color:var(--muted); margin-top:2px;">
                                                    Catatan admin: <?= htmlspecialchars($catatanKunjungan, ENT_QUOTES, 'UTF-8'); ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status <?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8'); ?>">
                                                <?= htmlspecialchars(ucfirst($statusAsli ?: 'Menunggu'), ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalKunjungan > 5): ?>
                    <p class="table-hint">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14"></path>
                            <path d="m19 12-7 7-7-7"></path>
                        </svg>
                        Menampilkan 5 data terbaru dari <?= $totalKunjungan; ?> pengajuan &middot; geser tabel untuk melihat sisanya.
                    </p>
                <?php endif; ?>
            </div>
        </section>

    </main>

    <!-- Footer Navy Lengkap -->
    <footer class="site-footer site-footer-navy">
        <div class="container footer-navy-grid">
            <div>
                <a href="#atas" class="footer-navy-brand" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                    <img 
                        src="pic/logo-skaju.png" 
                        alt="Logo Skaju Pustaka" 
                        style="width: 46px; height: 46px; object-fit: contain; display: block; border: 0; outline: none;" 
                        onerror="this.src='logo-skaju.png'"
                    >
                    <span>
                        <span class="footer-navy-name">Skaju Pustaka</span>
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

        <div class="container footer-navy-bottom">
            <div>
                <p class="footer-navy-title">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
                <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
            </div>
            <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
        </div>
    </footer>

    <!-- BATASI TINGGI TABEL: 5 BARIS PERTAMA, SISANYA DI-SCROLL -->
    <script>
        (function () {
            var MAX_ROWS = 5;
            var wrap = document.querySelector('.table-wrap');
            if (!wrap) return;

            var table = wrap.querySelector('table.data');
            var thead = table ? table.querySelector('thead') : null;
            var rows = table ? Array.prototype.slice.call(table.querySelectorAll('tbody > tr')) : [];

            function applyRowLimit() {
                wrap.style.maxHeight = '';
                wrap.classList.remove('is-scrollable');

                if (!table || rows.length <= MAX_ROWS) return;

                var headHeight = thead ? thead.getBoundingClientRect().height : 0;
                var rowsHeight = 0;

                for (var i = 0; i < MAX_ROWS; i++) {
                    rowsHeight += rows[i].getBoundingClientRect().height;
                }

                /* +2 = border atas & bawah container */
                wrap.style.maxHeight = Math.ceil(headHeight + rowsHeight + 2) + 'px';
                wrap.classList.add('is-scrollable');
            }

            applyRowLimit();

            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(applyRowLimit);
            }

            window.addEventListener('load', applyRowLimit);

            var resizeTimer;
            window.addEventListener('resize', function () {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(applyRowLimit, 150);
            });
        })();
    </script>

    <!-- SCRIPT TEMA: SINKRON DENGAN NAVBAR -->
    <script>
        function updateThemeIcons(isDark) {
            const sunIcon = document.getElementById('sunIcon');
            const moonIcon = document.getElementById('moonIcon');
            if (sunIcon) sunIcon.style.display = isDark ? 'block' : 'none';
            if (moonIcon) moonIcon.style.display = isDark ? 'none' : 'block';
        }

        function toggleTheme() {
            const html = document.documentElement;
            const isDark = html.classList.contains('dark') || html.classList.contains('dark-mode');
            if (isDark) {
                html.classList.remove('dark', 'dark-mode');
                localStorage.setItem('theme', 'light');
                updateThemeIcons(false);
            } else {
                html.classList.add('dark', 'dark-mode');
                localStorage.setItem('theme', 'dark');
                updateThemeIcons(true);
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const isDark = document.documentElement.classList.contains('dark') || document.documentElement.classList.contains('dark-mode');
            updateThemeIcons(isDark);
        });
    </script>
</body>
</html>
