     php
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

    if ($status === 'kembali') {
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
            return [
                'class' => 'status-pending',
                'text' => 'Menunggu Persetujuan'
            ];

        case 'ditolak':
            return [
                'class' => 'status-ditolak',
                'text' => 'Ditolak'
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

    <title>Riwayat Peminjaman | Perpustakaan Skaju</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="style-skaju-murni.css">

    <script>
        (() => {
            const savedTheme = localStorage.getItem('theme');
            const prefersDark = window.matchMedia(
                '(prefers-color-scheme: dark)'
            ).matches;

            if (savedTheme === 'dark' ||
                (!savedTheme && prefersDark)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    <style>
        :root {
            --bg-body: #f0f6ff;
            --card-bg: #ffffff;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #dbeafe;
            --primary: #2563eb;
            --font-body: 'Inter', sans-serif;
            --font-display: 'Plus Jakarta Sans', sans-serif;
        }

        .dark {
            --bg-body: #0f172a;
            --card-bg: #1e293b;
            --ink: #f1f5f9;
            --muted: #94a3b8;
            --line: #334155;
            --primary: #38bdf8;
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
            transition: background-color .3s, color .3s;
        }

        a {
            -webkit-tap-highlight-color: transparent;
        }

        /* TEMA */

        .theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            width: 44px;
            height: 44px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--line);
            border-radius: 50%;
            background: var(--card-bg);
            color: var(--primary);
            box-shadow: 0 6px 20px rgba(15, 23, 42, .12);
            cursor: pointer;
            transition: transform .2s, box-shadow .2s;
        }

        .theme-toggle:hover {
            transform: translateY(-2px);
            box-shadow: 0 9px 24px rgba(37, 99, 235, .18);
        }

        .theme-toggle:focus-visible {
            outline: 2px solid var(--primary);
            outline-offset: 3px;
        }

        .theme-icon {
            width: 20px;
            height: 20px;
        }

        #sunIcon {
            display: none;
        }

        #moonIcon {
            display: block;
        }

        .dark #sunIcon {
            display: block;
        }

        .dark #moonIcon {
            display: none;
        }

        /* NAVBAR */

        .site-header {
            background: var(--card-bg) !important;
            border-bottom: 1px solid var(--line) !important;
        }

        .main-nav a {
            border-radius: 8px;
            transition: background .2s, color .2s;
        }

        .main-nav a:hover,
        .main-nav a.active,
        .main-nav a[aria-current="page"] {
            color: #2563eb !important;
            background: rgba(37, 99, 235, .09);
        }

        .dark .main-nav a:hover,
        .dark .main-nav a.active,
        .dark .main-nav a[aria-current="page"] {
            color: #38bdf8 !important;
            background: rgba(56, 189, 248, .10);
        }

        /* HALAMAN */

        .history-main {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 36px 24px 45px;
            flex: 1;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 18px;
            margin-bottom: 25px;
        }

        .page-title {
            margin: 0;
            color: var(--ink);
            font-family: var(--font-display);
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -.7px;
        }

        .page-description {
            margin: 8px 0 0;
            max-width: 560px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
        }

        .date-box {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 15px;
            background: var(--card-bg);
            border: 1px solid var(--line);
            border-radius: 11px;
            color: var(--ink);
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        /* RINGKASAN */

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 25px;
        }

        .summary-box {
            min-width: 0;
            padding: 21px;
            background: var(--card-bg);
            border: 1px solid var(--line);
            border-radius: 16px;
            transition: transform .2s, border-color .2s, box-shadow .2s;
        }

        .summary-box:hover {
            transform: translateY(-3px);
            border-color: #93c5fd;
            box-shadow: 0 12px 25px -15px rgba(37, 99, 235, .35);
        }

        .summary-box-label {
            margin-bottom: 10px;
            color: var(--muted);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .6px;
            text-transform: uppercase;
        }

        .summary-box-number {
            color: var(--primary);
            font-family: var(--font-display);
            font-size: 29px;
            font-weight: 800;
        }

        /* KARTU RIWAYAT */

        .history-card {
            padding: 25px;
            margin-bottom: 28px;
            background: var(--card-bg);
            border: 1px solid var(--line);
            border-radius: 19px;
            box-shadow: 0 8px 25px rgba(15, 23, 42, .025);
        }

        .card-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 23px;
        }

        .card-heading h2 {
            margin: 0;
            color: var(--ink);
            font-family: var(--font-display);
            font-size: 18px;
            font-weight: 800;
        }

        .card-heading p {
            margin: 7px 0 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 10px 14px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: var(--card-bg);
            color: var(--ink);
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
            transition: .2s;
        }

        .back-button:hover {
            color: var(--primary);
            border-color: #93c5fd;
            transform: translateY(-1px);
        }

        /* DAFTAR */

        .history-list {
            display: flex;
            flex-direction: column;
            gap: 13px;
        }

        .history-item {
            display: flex;
            align-items: center;
            gap: 16px;
            min-width: 0;
            padding: 17px;
            background: var(--bg-body);
            border: 1px solid var(--line);
            border-radius: 15px;
            transition: border-color .2s, box-shadow .2s, transform .2s;
        }

        .history-item:hover {
            transform: translateY(-2px);
            border-color: #93c5fd;
            box-shadow: 0 8px 20px rgba(37, 99, 235, .07);
        }

        .book-icon {
            width: 50px;
            height: 50px;
            flex: 0 0 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: #dbeafe;
            color: #2563eb;
            font-size: 23px;
        }

        .dark .book-icon {
            background: #263d59;
            color: #7dd3fc;
        }

        .history-info {
            flex: 1;
            min-width: 0;
        }

        .history-title {
            margin-bottom: 6px;
            color: var(--ink);
            font-size: 14px;
            font-weight: 800;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .history-id {
            margin-bottom: 10px;
            color: var(--muted);
            font-size: 11px;
        }

        .history-meta {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px 15px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.7;
        }

        .history-action {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 9px;
        }

        /* STATUS */

        .history-status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 7px 11px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 800;
            line-height: 1.5;
            text-align: center;
        }

        .status-kembali {
            background: rgba(34, 197, 94, .11);
            color: #16a34a;
        }

        .status-dipinjam {
            background: rgba(37, 99, 235, .10);
            color: #1d4ed8;
        }

        .status-pending {
            background: rgba(245, 158, 11, .13);
            color: #b45309;
        }

        .status-ditolak {
            background: rgba(239, 68, 68, .11);
            color: #dc2626;
        }

        .status-lain {
            background: rgba(100, 116, 139, .12);
            color: var(--muted);
        }

        .dark .status-kembali {
            color: #86efac;
        }

        .dark .status-dipinjam {
            color: #7dd3fc;
        }

        .dark .status-pending {
            color: #fcd34d;
        }

        .dark .status-ditolak {
            color: #fca5a5;
        }

        /* PINJAM LAGI */

        .borrow-again {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 12px;
            border: 1px solid #2563eb;
            border-radius: 9px;
            background: #2563eb;
            color: #fff;
            text-decoration: none;
            font-size: 11px;
            font-weight: 800;
            white-space: nowrap;
            transition: .2s;
        }

        .borrow-again:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
            box-shadow: 0 6px 15px rgba(37, 99, 235, .2);
        }

        .dark .borrow-again {
            background: #0284c7;
            border-color: #0284c7;
        }

        .dark .borrow-again:hover {
            background: #0369a1;
        }

        /* KOSONG / ERROR */

        .empty-state {
            padding: 52px 20px;
            text-align: center;
        }

        .empty-icon {
            width: 68px;
            height: 68px;
            margin: 0 auto 17px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 19px;
            background: #eff6ff;
            font-size: 30px;
        }

        .dark .empty-icon {
            background: #263d59;
        }

        .empty-state h3 {
            margin: 0 0 9px;
            color: var(--ink);
            font-family: var(--font-display);
            font-size: 17px;
            font-weight: 800;
        }

        .empty-state p {
            max-width: 440px;
            margin: 0 auto;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.8;
        }

        .error-message {
            padding: 15px 17px;
            margin-bottom: 20px;
            border: 1px solid #fecaca;
            border-radius: 12px;
            background: #fef2f2;
            color: #b91c1c;
            font-size: 13px;
            line-height: 1.7;
        }

        .dark .error-message {
            border-color: #7f1d1d;
            background: #451a1a;
            color: #fecaca;
        }

        /* FOOTER */

        .site-footer-navy {
            margin-top: auto;
            padding: 35px 24px 0;
            background: #101c35;
            color: #dbe5f5;
        }

        .footer-navy-grid {
            width: 100%;
            max-width: 1152px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.5fr 1fr 1fr;
            gap: 35px;
        }

        .footer-navy-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: #fff;
            text-decoration: none;
        }

        .footer-navy-logo {
            width: 43px;
            height: 43px;
            flex: 0 0 43px;
            object-fit: cover;
            border-radius: 10px;
        }

        .footer-navy-brand > span {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .footer-navy-name {
            font-family: var(--font-display);
            font-size: 14px;
            font-weight: 800;
        }

        .footer-navy-sub {
            color: #a9b9d1;
            font-size: 11px;
        }

        .footer-navy-desc {
            max-width: 350px;
            margin: 17px 0;
            color: #b7c5da;
            font-size: 12px;
            line-height: 1.9;
        }

        .footer-navy-heading {
            margin: 4px 0 17px;
            color: #fff;
            font-size: 13px;
            font-weight: 800;
        }

        .footer-navy-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .footer-navy-row {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            color: #b7c5da;
            font-size: 11px;
            line-height: 1.8;
        }

        .footer-dot {
            width: 6px;
            height: 6px;
            flex: 0 0 6px;
            margin-top: 6px;
            border-radius: 50%;
            background: #60a5fa;
        }

        .footer-navy-row strong {
            color: #fff;
        }

        .footer-navy-link {
            color: #b7c5da;
            font-size: 11px;
            text-decoration: none;
            transition: color .2s;
        }

        .footer-navy-link:hover {
            color: #93c5fd;
        }

        .footer-navy-bottom {
            max-width: 1152px;
            margin: 30px auto 0;
            padding: 20px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            border-top: 1px solid rgba(255, 255, 255, .12);
        }

        .footer-navy-title {
            margin: 0 0 7px;
            color: #e2e8f0;
            font-size: 11px;
            font-weight: 700;
        }

        .footer-navy-copy {
            margin: 0;
            color: #94a3b8;
            font-size: 10px;
            line-height: 1.8;
        }

        .footer-navy-top {
            color: #bfdbfe;
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
        }

        .footer-navy-top:hover {
            color: #fff;
        }

        /* RESPONSIVE */

        @media (max-width: 900px) {
            .history-item {
                align-items: flex-start;
                flex-wrap: wrap;
            }

            .history-info {
                width: calc(100% - 66px);
                flex: 1 1 calc(100% - 66px);
            }

            .history-action {
                width: 100%;
                padding-left: 66px;
                justify-content: flex-start;
            }

            .footer-navy-grid {
                grid-template-columns: 1fr 1fr;
            }

            .footer-navy-grid > :first-child {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 768px) {
            .theme-toggle {
                top: 13px;
                right: 13px;
                width: 40px;
                height: 40px;
            }

            .history-main {
                padding: 28px 17px 35px;
            }

            .page-title {
                font-size: 24px;
            }

            .summary-grid {
                grid-template-columns: 1fr;
                gap: 11px;
            }

            .summary-box {
                padding: 17px 19px;
            }

            .summary-box-number {
                font-size: 25px;
            }

            .history-card {
                padding: 18px;
            }

            .card-heading h2 {
                font-size: 16px;
            }

            .site-footer-navy {
                padding-right: 18px;
                padding-left: 18px;
            }
        }

        @media (max-width: 480px) {
            .page-header {
                align-items: flex-start;
            }

            .date-box {
                padding: 9px 12px;
            }

            .history-item {
                gap: 12px;
                padding: 13px;
            }

            .book-icon {
                width: 43px;
                height: 43px;
                flex-basis: 43px;
                font-size: 20px;
            }

            .history-info {
                width: calc(100% - 55px);
                flex-basis: calc(100% - 55px);
            }

            .history-action {
                padding-left: 55px;
            }

            .history-title {
                font-size: 13px;
            }

            .history-meta {
                gap: 7px 11px;
            }

            .footer-navy-grid {
                grid-template-columns: 1fr;
                gap: 25px;
            }

            .footer-navy-grid > :first-child {
                grid-column: auto;
            }

            .footer-navy-bottom {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

    <!-- TOMBOL TEMA -->

    <button
        type="button"
        id="themeToggle"
        class="theme-toggle"
        onclick="toggleTheme()"
        aria-label="Ganti tema"
        title="Ganti tema"
    >
        <svg
            id="moonIcon"
            class="theme-icon"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
        >
            <path
                d="M20.35 15.35A9 9 0 0 1 8.65 3.65
                   9 9 0 1 0 20.35 15.35Z"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
            />
        </svg>

        <svg
            id="sunIcon"
            class="theme-icon"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
        >
            <circle
                cx="12"
                cy="12"
                r="4"
                stroke="currentColor"
                stroke-width="1.8"
            />

            <path
                d="M12 2.5v2
                   M12 19.5v2
                   M4.93 4.93l1.42 1.42
                   M17.65 17.65l1.42 1.42
                   M2.5 12h2
                   M19.5 12h2
                   M4.93 19.07l1.42-1.42
                   M17.65 6.35l1.42-1.42"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
            />
        </svg>
    </button>

    <!-- NAVBAR SISWA -->

    <?php
    $siswaNama = $username;
    $activePage = 'riwayat';

    require __DIR__ . '/Navbar-siswa.php';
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

            <div class="date-box">
                <span aria-hidden="true">📅</span>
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

        <!-- RINGKASAN -->

        <section class="summary-grid" aria-label="Ringkasan peminjaman">

            <div class="summary-box">
                <div class="summary-box-label">
                    Total Peminjaman
                </div>

                <div class="summary-box-number">
                    <?= $totalRiwayat; ?>
                </div>
            </div>

            <div class="summary-box">
                <div class="summary-box-label">
                    Sudah Dikembalikan
                </div>

                <div class="summary-box-number">
                    <?= $totalDikembalikan; ?>
                </div>
            </div>

            <div class="summary-box">
                <div class="summary-box-label">
                    Sedang Dipinjam
                </div>

                <div class="summary-box-number">
                    <?= $totalSedangDipinjam; ?>
                </div>
            </div>

        </section>

        <!-- DAFTAR RIWAYAT -->

        <section class="history-card">

            <div class="card-heading">
                <div>
                    <h2>Buku yang Pernah Dipinjam</h2>

                    <p>
                        Semua transaksi peminjaman yang tercatat
                        pada akunmu.
                    </p>
                </div>

                <a
                    href="dashboard_siswa.php"
                    class="back-button"
                >
                    ← Dashboard
                </a>
            </div>

            <?php if ($errorDatabase): ?>

                <div class="empty-state">
                    <div class="empty-icon">⚠️</div>

                    <h3>Data Belum Tersedia</h3>

                    <p>
                        Terjadi kendala saat mengambil data.
                        Coba muat ulang halaman setelah koneksi
                        database diperiksa.
                    </p>
                </div>

            <?php elseif (empty($dataRiwayat)): ?>

                <div class="empty-state">
                    <div class="empty-icon">📚</div>

                    <h3>Belum Ada Riwayat</h3>

                    <p>
                        Kamu belum memiliki riwayat peminjaman buku.
                        Transaksi peminjamanmu akan muncul di halaman ini
                        setelah tercatat dalam sistem.
                    </p>
                </div>

            <?php else: ?>

                <div class="history-list">

                    <?php foreach ($dataRiwayat as $riwayat): ?>

                        <?php
                        $statusInfo = infoStatus(
                            $riwayat['status_peminjaman'] ?? ''
                        );

                        $status = strtolower(
                            trim(
                                (string) (
                                    $riwayat['status_peminjaman'] ?? ''
                                )
                            )
                        );

                        $judulBuku = !empty($riwayat['judul'])
                            ? $riwayat['judul']
                            : 'Buku tidak ditemukan';

                        $idPeminjaman = (int) $riwayat['PeminjamanID'];
                        $idBuku = (int) $riwayat['BukuID'];
                        ?>

                        <article class="history-item">

                            <!-- IKON BUKU -->

                            <div class="book-icon" aria-hidden="true">
                                📖
                            </div>

                            <!-- INFORMASI BUKU -->

                            <div class="history-info">

                                <div class="history-title">
                                    <?= e($judulBuku); ?>
                                </div>

                                <div class="history-id">
                                    ID Peminjaman:
                                    TRX-<?= str_pad(
                                        $idPeminjaman,
                                        3,
                                        '0',
                                        STR_PAD_LEFT
                                    ); ?>
                                </div>

                                <div class="history-meta">

                                    <span>
                                        📅 Dipinjam:
                                        <?= e(
                                            formatTanggal(
                                                $riwayat['tgl_pinjam'] ?? ''
                                            )
                                        ); ?>
                                    </span>

                                    <?php if (!empty($riwayat['tgl_jatuh_tempo'])): ?>
                                        <span>
                                            ⏰ Jatuh tempo:
                                            <?= e(
                                                formatTanggal(
                                                    $riwayat['tgl_jatuh_tempo']
                                                )
                                            ); ?>
                                        </span>
                                    <?php endif; ?>

                                    <?php if (!empty($riwayat['tgl_kembali'])): ?>
                                        <span>
                                            ↩ Dikembalikan:
                                            <?= e(
                                                formatTanggal(
                                                    $riwayat['tgl_kembali']
                                                )
                                            ); ?>
                                        </span>
                                    <?php endif; ?>

                                    <span>
                                        📚 Buku #<?= $idBuku; ?>
                                    </span>

                                </div>

                            </div>

                            <!-- STATUS DAN TOMBOL -->

                            <div class="history-action">

                                <span class="history-status <?= e($statusInfo['class']); ?>">
                                    <?= e($statusInfo['text']); ?>
                                </span>

                                <?php if ($status === 'kembali'): ?>

                                    <a
                                        href="peminjaman-siswa.php?BukuID=<?= $idBuku; ?>"
                                        class="borrow-again"
                                    >
                                        ↻ Pinjam Lagi
                                    </a>

                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </main>

    <!-- FOOTER -->

    <footer class="site-footer-navy">

        <div class="footer-navy-grid">

            <div>
                <a href="index.php" class="footer-navy-brand">
                    <img
                        src="pic/logobuk.jpg"
                        alt="Logo Perpustakaan Skaju"
                        class="footer-navy-logo"
                    >

                    <span>
                        <span class="footer-navy-name">
                            Perpustakaan Skaju
                        </span>

                        <span class="footer-navy-sub">
                            SMK Negeri 7 Batam
                        </span>
                    </span>
                </a>

                <p class="footer-navy-desc">
                    Perpustakaan digital sekolah untuk menemukan
                    koleksi buku, informasi, dan kegiatan literasi.
                </p>

                <ul class="footer-navy-list">

                    <li class="footer-navy-row">
                        <span class="footer-dot" aria-hidden="true"></span>
                        <span>
                            <strong>Lokasi:</strong>
                            Samping Lab TKJ, SMK Negeri 7 Batam
                        </span>
                    </li>

                    <li class="footer-navy-row">
                        <span class="footer-dot" aria-hidden="true"></span>
                        <span>
                            <strong>Jam buka:</strong>
                            Senin sampai Jumat, 07.00 sampai 15.30 WIB
                        </span>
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
                        <a href="pilihan.php" class="footer-navy-link">
                            Pilihan pustakawan
                        </a>
                    </li>

                    <li>
                        <a href="index.php#baru" class="footer-navy-link">
                            Buku baru per rak
                        </a>
                    </li>

                </ul>
            </nav>

            <nav aria-label="Tautan cepat">
                <h2 class="footer-navy-heading">Tautan</h2>

                <ul class="footer-navy-list">

                    <li>
                        <a href="index.php" class="footer-navy-link">
                            Beranda
                        </a>
                    </li>

                    <li>
                        <a href="katalog.php" class="footer-navy-link">
                            Katalog buku
                        </a>
                    </li>

                    <li>
                        <a href="riwayat-peminjaman.php" class="footer-navy-link">
                            Riwayat peminjaman
                        </a>
                    </li>

                    <li>
                        <a href="kunjungan-siswa.php" class="footer-navy-link">
                            Kunjungan saya
                        </a>
                    </li>

                </ul>
            </nav>

        </div>

        <div class="footer-navy-bottom">

            <div>
                <p class="footer-navy-title">
                    Perpustakaan Skaju, Platform Digital SMK Negeri 7 Batam
                </p>

                <p class="footer-navy-copy">
                    &copy; <?= date('Y'); ?>
                    <strong>KK KELOMPOK 3</strong>,
                    Pembimbing:
                    <strong>Debby Fransurya, S.Kom., Gr.</strong>
                </p>
            </div>

            <a href="#atas" class="footer-navy-top">
                Kembali ke atas ↑
            </a>

        </div>

    </footer>

    <!-- SCRIPT TEMA -->

    <script>
        function toggleTheme() {
            const root = document.documentElement;
            const isDark = root.classList.contains('dark');

            if (isDark) {
                root.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                root.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }
        }
    </script>

</body>
</html>
     