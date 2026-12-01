<?php
session_start();
require_once __DIR__ . '/koneksi.php';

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

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/peminjaman.php');

$UserID = (int) ($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'Siswa Skaju';

if ($UserID <= 0) {
    header("Location: login.php");
    exit;
}

/* ==================================================
   FUNGSI ESCAPE HTML
================================================== */
function e($nilai)
{
    return htmlspecialchars(
        (string) $nilai,
        ENT_QUOTES,
        'UTF-8'
    );
}

/* ==================================================
   AMBIL RIWAYAT PEMINJAMAN
================================================== */
$dataRiwayat = [];
$errorDatabase = false;

$sql = "SELECT
            p.PeminjamanID,
            p.BukuID,
            b.judul,
            p.tgl_pinjam,
            p.tgl_jatuh_tempo,
            p.tgl_kembali,
            p.status_peminjaman
        FROM peminjaman p
        LEFT JOIN buku b ON p.BukuID = b.BukuID
        WHERE p.UserID = ?
        ORDER BY p.PeminjamanID DESC";

$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $UserID);

    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);

        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $dataRiwayat[] = $row;
            }
        }
    } else {
        $errorDatabase = true;
    }

    mysqli_stmt_close($stmt);
} else {
    $errorDatabase = true;
}

/* ==================================================
   HITUNG RINGKASAN
================================================== */
$totalRiwayat = count($dataRiwayat);
$totalDikembalikan = 0;
$totalSedangDipinjam = 0;

foreach ($dataRiwayat as $item) {
    $status = strtolower(trim($item['status_peminjaman'] ?? ''));

    if ($status === 'kembali' || $status === 'dikembalikan') {
        $totalDikembalikan++;
    } elseif ($status === 'dipinjam') {
        $totalSedangDipinjam++;
    }
}

/* ==================================================
   FORMAT TANGGAL
================================================== */
function formatTanggal($tanggal)
{
    if (empty($tanggal)) {
        return '-';
    }

    $timestamp = strtotime($tanggal);

    return $timestamp !== false
        ? date('d M Y', $timestamp)
        : '-';
}

/* ==================================================
   LABEL STATUS
================================================== */
function infoStatus($status)
{
    $status = strtolower(trim((string) $status));

    switch ($status) {
        case 'kembali':
        case 'dikembalikan':
            return [
                'class' => 'status-kembali',
                'text' => 'Dikembalikan'
            ];

        case 'dipinjam':
            return [
                'class' => 'status-dipinjam',
                'text' => 'Sedang Dipinjam'
            ];

        case 'pending':
        case 'menunggu':
            return [
                'class' => 'status-pending',
                'text' => 'Menunggu Persetujuan'
            ];

        case 'ditolak':
            return [
                'class' => 'status-ditolak',
                'text' => 'Ditolak'
            ];

        case 'hilang':
            return [
                'class' => 'status-ditolak',
                'text' => 'Hilang / Rusak'
            ];

        default:
            return [
                'class' => 'status-lain',
                'text' => $status !== ''
                    ? ucfirst($status)
                    : 'Tidak diketahui'
            ];
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Peminjaman | Skaju Pustaka</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap"
        rel="stylesheet"
    >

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

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--bg-body) !important;
            color: var(--ink) !important;
            font-family: var(--font-body);
            transition: background-color .3s ease, color .3s ease;
        }

        a {
            -webkit-tap-highlight-color: transparent;
        }

        /* HALAMAN */
        .history-main {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 32px 16px 45px;
            flex: 1;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 24px;
        }

        .page-title {
            margin: 0;
            color: var(--ink);
            font-family: var(--font-display);
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -.6px;
        }

        /* WARNA KUNING EMAS PADA KALIMAT SAAT DARK MODE */
        html.dark .page-title,
        html.dark-mode .page-title,
        html.dark .card-heading h2,
        html.dark-mode .card-heading h2,
        html.dark .summary-box-label,
        html.dark-mode .summary-box-label,
        html.dark .footer-navy-heading,
        html.dark-mode .footer-navy-heading {
            color: #FBBF24 !important;
        }

        .page-description {
            margin: 6px 0 0;
            max-width: 580px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.7;
        }

        .date-box {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            background: var(--card-bg) !important;
            border: 1px solid var(--line) !important;
            border-radius: 12px;
            color: var(--ink) !important;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        /* RINGKASAN */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .summary-box {
            min-width: 0;
            padding: 22px;
            background: var(--card-bg) !important;
            border: 1px solid var(--line) !important;
            border-radius: 18px;
            transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
        }

        .summary-box:nth-child(1) { border-top: 3px solid #2563EB !important; }
        .summary-box:nth-child(2) { border-top: 3px solid #16A34A !important; }
        .summary-box:nth-child(3) { border-top: 3px solid #EA580C !important; }

        .summary-box:hover {
            transform: translateY(-3px);
            border-color: #93c5fd !important;
            box-shadow: 0 12px 28px -8px rgba(23, 35, 60, 0.12) !important;
        }

        .summary-box-label {
            margin-bottom: 8px;
            color: var(--muted);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .5px;
            text-transform: uppercase;
        }

        /* ANGKA METRIK BERWARNA BIRU */
        .summary-box-number {
            color: #2563EB;
            font-family: var(--font-display);
            font-size: 32px;
            font-weight: 800;
        }

        html.dark .summary-box-number,
        html.dark-mode .summary-box-number {
            color: #38BDF8 !important;
        }

        /* KARTU RIWAYAT */
        .history-card {
            padding: 24px;
            margin-bottom: 28px;
            background: var(--card-bg) !important;
            border: 1px solid var(--line) !important;
            border-radius: 18px;
        }

        .card-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 20px;
        }

        .card-heading h2 {
            margin: 0;
            color: var(--ink);
            font-family: var(--font-display);
            font-size: 16px;
            font-weight: 800;
        }

        .card-heading p {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 12px;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 14px;
            border: 1px solid var(--line) !important;
            border-radius: 10px;
            background: var(--card-bg) !important;
            color: var(--ink) !important;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
            transition: .2s ease;
        }

        .back-button:hover {
            color: var(--primary) !important;
            border-color: #93c5fd !important;
            transform: translateY(-1px);
        }

        /* DAFTAR RIWAYAT */
        .history-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .history-item {
            display: flex;
            align-items: center;
            gap: 16px;
            min-width: 0;
            padding: 16px 18px;
            background: var(--card-bg);
            border: 1px solid var(--line) !important;
            border-radius: 14px;
            transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
        }

        html.dark .history-item,
        html.dark-mode .history-item {
            background: #101B30 !important;
            border-color: #1E3A5F !important;
        }

        .history-item:hover {
            transform: translateY(-2px);
            border-color: #93c5fd !important;
            box-shadow: 0 8px 20px rgba(37, 99, 235, .08);
        }

        .book-icon {
            width: 46px;
            height: 46px;
            flex: 0 0 46px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: #EFF6FF;
            color: #2563EB;
        }

        html.dark .book-icon,
        html.dark-mode .book-icon {
            background: #14233C !important;
            color: #38BDF8 !important;
        }

        .history-info {
            flex: 1;
            min-width: 0;
        }

        .history-title {
            margin-bottom: 4px;
            color: var(--ink);
            font-size: 14px;
            font-weight: 700;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .history-id {
            margin-bottom: 8px;
            color: var(--muted);
            font-size: 11px;
            font-weight: 600;
        }

        .history-meta {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px 16px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.6;
        }

        .history-meta span {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .history-action {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 8px;
        }

        /* STATUS */
        .history-status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            line-height: 1;
            white-space: nowrap;
        }

        .status-kembali {
            background: rgba(22, 163, 74, .12);
            color: #15803D;
        }

        .status-dipinjam {
            background: rgba(37, 99, 235, .12);
            color: #1D4ED8;
        }

        .status-pending {
            background: rgba(245, 158, 11, .12);
            color: #B45309;
        }

        .status-ditolak {
            background: rgba(220, 38, 38, .12);
            color: #DC2626;
        }

        .status-lain {
            background: rgba(100, 116, 139, .12);
            color: var(--muted);
        }

        html.dark .status-kembali,
        html.dark-mode .status-kembali {
            background: rgba(34, 197, 94, .2);
            color: #86EFAC;
        }

        html.dark .status-dipinjam,
        html.dark-mode .status-dipinjam {
            background: rgba(56, 189, 248, .2);
            color: #7DD3FC;
        }

        html.dark .status-pending,
        html.dark-mode .status-pending {
            background: rgba(251, 191, 36, .2);
            color: #FDE68A;
        }

        html.dark .status-ditolak,
        html.dark-mode .status-ditolak {
            background: rgba(239, 68, 68, .2);
            color: #FCA5A5;
        }

        /* TOMBOL PINJAM LAGI */
        .borrow-again {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 7px 12px;
            border: 1px solid #2563EB;
            border-radius: 8px;
            background: #2563EB;
            color: #fff;
            text-decoration: none;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
            transition: .2s ease;
        }

        .borrow-again:hover {
            background: #1D4ED8;
            transform: translateY(-1px);
        }

        /* KOSONG / ERROR */
        .empty-state {
            padding: 48px 20px;
            text-align: center;
        }

        .empty-icon {
            width: 58px;
            height: 58px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: rgba(37, 99, 235, .09);
            color: #2563EB;
        }

        html.dark .empty-icon,
        html.dark-mode .empty-icon {
            background: #101B30;
            color: #38BDF8;
        }

        .empty-state h3 {
            margin: 0 0 8px;
            color: var(--ink);
            font-family: var(--font-display);
            font-size: 16px;
            font-weight: 700;
        }

        .empty-state p {
            max-width: 440px;
            margin: 0 auto;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;
        }

        .error-message {
            padding: 14px 16px;
            margin-bottom: 20px;
            border: 1px solid #fecaca;
            border-radius: 12px;
            background: #fef2f2;
            color: #b91c1c;
            font-size: 13px;
            line-height: 1.6;
        }

        html.dark .error-message,
        html.dark-mode .error-message {
            border-color: #7f1d1d;
            background: #331515;
            color: #fca5a5;
        }

        @media (max-width: 768px) {
            .summary-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .history-item {
                align-items: flex-start;
                flex-wrap: wrap;
            }

            .history-action {
                width: 100%;
                margin-top: 8px;
                justify-content: flex-start;
            }
        }

        @media (max-width: 639px) {
            .back-button,
            .borrow-again {
                min-height: 44px;
                padding-top: 9px;
                padding-bottom: 9px;
            }
        }
    </style>
</head>

<body>

    <!-- NAVBAR SISWA -->
    <?php
    $siswaNama = $username;
    $activePage = 'riwayat';
    require __DIR__ . '/navbar-siswa.php';
    ?>

    <!-- KONTEN UTAMA -->
    <main id="atas" class="history-main">

        <!-- HEADER -->
        <header class="page-header">
            <div>
                <h1 class="page-title">Riwayat Peminjaman</h1>
                <p class="page-description">
                    Halo, <?= e($username); ?>!
                    Lihat semua transaksi dan status buku yang
                    pernah kamu pinjam di Perpustakaan Skaju.
                </p>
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
        </header>

        <?php if ($errorDatabase): ?>
            <div class="error-message" role="alert">
                Riwayat peminjaman belum dapat dimuat.
                Silakan periksa koneksi database dan struktur tabel
                peminjaman serta buku.
            </div>
        <?php endif; ?>

        <!-- RINGKASAN STATISTIK -->
        <section class="summary-grid stat-grid-mobile stat-grid-mobile--3" aria-label="Ringkasan peminjaman">
            <div class="summary-box">
                <div class="summary-box-label">Total Peminjaman</div>
                <div class="summary-box-number"><?= $totalRiwayat; ?></div>
            </div>

            <div class="summary-box">
                <div class="summary-box-label">Sudah Dikembalikan</div>
                <div class="summary-box-number"><?= $totalDikembalikan; ?></div>
            </div>

            <div class="summary-box">
                <div class="summary-box-label">Sedang Dipinjam</div>
                <div class="summary-box-number"><?= $totalSedangDipinjam; ?></div>
            </div>
        </section>

        <!-- DAFTAR RIWAYAT -->
        <section class="history-card">
            <div class="card-heading">
                <div>
                    <h2>Buku yang Pernah Dipinjam</h2>
                    <p>Semua transaksi peminjaman yang tercatat pada akunmu.</p>
                </div>

                <a href="dashboard_siswa.php" class="back-button">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    <span>Dashboard</span>
                </a>
            </div>

            <?php if ($errorDatabase): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </div>
                    <h3>Data Belum Tersedia</h3>
                    <p>Terjadi kendala saat mengambil data. Coba muat ulang halaman setelah koneksi database diperiksa.</p>
                </div>
            <?php elseif (empty($dataRiwayat)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                    </div>
                    <h3>Belum Ada Riwayat</h3>
                    <p>Kamu belum memiliki riwayat peminjaman buku. Transaksi peminjamanmu akan muncul di halaman ini setelah tercatat dalam sistem.</p>
                </div>
            <?php else: ?>
                <div class="history-list">
                    <?php foreach ($dataRiwayat as $riwayat): ?>
                        <?php
                        $statusInfo = infoStatus($riwayat['status_peminjaman'] ?? '');
                        $status = strtolower(trim((string) ($riwayat['status_peminjaman'] ?? '')));
                        $judulBuku = !empty($riwayat['judul']) ? $riwayat['judul'] : 'Buku tidak ditemukan';
                        $idPeminjaman = (int) $riwayat['PeminjamanID'];
                        $idBuku = (int) $riwayat['BukuID'];
                        ?>
                        <article class="history-item">
                            <!-- IKON BUKU SVG -->
                            <div class="book-icon" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                                </svg>
                            </div>

                            <!-- INFORMASI BUKU -->
                            <div class="history-info">
                                <div class="history-title"><?= e($judulBuku); ?></div>
                                <div class="history-id">
                                    ID Peminjaman: TRX-<?= str_pad($idPeminjaman, 4, '0', STR_PAD_LEFT); ?>
                                </div>
                                <div class="history-meta">
                                    <span>
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                            <line x1="16" y1="2" x2="16" y2="6"></line>
                                            <line x1="8" y1="2" x2="8" y2="6"></line>
                                            <line x1="3" y1="10" x2="21" y2="10"></line>
                                        </svg>
                                        Dipinjam: <?= e(formatTanggal($riwayat['tgl_pinjam'] ?? '')); ?>
                                    </span>

                                    <?php if (!empty($riwayat['tgl_jatuh_tempo'])): ?>
                                        <span>
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="12" r="10"></circle>
                                                <polyline points="12 6 12 12 16 14"></polyline>
                                            </svg>
                                            Jatuh tempo: <?= e(formatTanggal($riwayat['tgl_jatuh_tempo'])); ?>
                                        </span>
                                    <?php endif; ?>

                                    <?php if (!empty($riwayat['tgl_kembali'])): ?>
                                        <span>
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="9 14 4 9 9 4"></polyline>
                                                <path d="M20 20v-7a4 4 0 0 0-4-4H4"></path>
                                            </svg>
                                            Dikembalikan: <?= e(formatTanggal($riwayat['tgl_kembali'])); ?>
                                        </span>
                                    <?php endif; ?>

                                    <span>
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <line x1="4" y1="9" x2="20" y2="9"></line>
                                            <line x1="4" y1="15" x2="20" y2="15"></line>
                                            <line x1="10" y1="3" x2="8" y2="21"></line>
                                            <line x1="16" y1="3" x2="14" y2="21"></line>
                                        </svg>
                                        Buku #<?= $idBuku; ?>
                                    </span>
                                </div>
                            </div>

                            <!-- STATUS DAN AKSI PINJAM LAGI -->
                            <div class="history-action">
                                <span class="history-status <?= e($statusInfo['class']); ?>">
                                    <?= e($statusInfo['text']); ?>
                                </span>

                                <?php if ($status === 'kembali' || $status === 'dikembalikan'): ?>
                                    <a href="peminjaman-siswa.php?BukuID=<?= $idBuku; ?>" class="borrow-again">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="23 4 23 10 17 10"></polyline>
                                            <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                                        </svg>
                                        <span>Pinjam Lagi</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </main>

    <!-- FOOTER NAVY LENGKAP -->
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
                        <span class="footer-navy-sub">SMK NEGERI 7 BATAM</span>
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
                <p class="footer-navy-title">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
                <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
            </div>
            <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
        </div>
    </footer>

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