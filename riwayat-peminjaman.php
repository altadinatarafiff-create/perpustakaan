<?php

session_start();

require_once __DIR__ . '/koneksi.php';

/*
==================================================
CEK LOGIN SISWA
==================================================
*/

$role = strtolower(
    $_SESSION['level'] ?? $_SESSION['role'] ?? ''
);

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


/*
==================================================
AMBIL RIWAYAT PEMINJAMAN SISWA
==================================================
*/

$dataRiwayat = [];

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        p.PeminjamanID,
        p.BukuID,
        b.judul,
        p.tgl_pinjam,
        p.tgl_jatuh_tempo,
        p.tgl_kembali,
        p.status_peminjaman
     FROM peminjaman p
     JOIN buku b
        ON p.BukuID = b.BukuID
     WHERE p.UserID = ?
     ORDER BY p.PeminjamanID DESC"
);

if ($stmt) {

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $UserID
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($result) {

        while ($row = mysqli_fetch_assoc($result)) {

            $dataRiwayat[] = $row;
        }
    }

    mysqli_stmt_close($stmt);
}


/*
==================================================
JUMLAH RIWAYAT
==================================================
*/

$totalRiwayat = count($dataRiwayat);


/*
==================================================
HITUNG STATUS
==================================================
*/

$totalDikembalikan = 0;
$totalSedangDipinjam = 0;

foreach ($dataRiwayat as $item) {

    $status = strtolower(
        trim($item['status_peminjaman'] ?? '')
    );

    if ($status === 'kembali') {

        $totalDikembalikan++;

    } elseif ($status === 'dipinjam') {

        $totalSedangDipinjam++;
    }
}


/*
==================================================
FUNGSI ESCAPE HTML
==================================================
*/

function e($nilai)
{
    return htmlspecialchars(
        (string) $nilai,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>

<html lang="id" class="scroll-smooth">

<head>

     
<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
    Riwayat Peminjaman | Perpustakaan Skaju
</title>


<!-- ==================================================
     FONT
================================================== -->

<link
    rel="preconnect"
    href="https://fonts.googleapis.com"
>

<link
    rel="preconnect"
    href="https://fonts.gstatic.com"
    crossorigin
>

<link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>


<!-- ==================================================
     CSS UTAMA
================================================== -->

<link
    rel="stylesheet"
    href="style-skaju-murni.css"
>


<!-- ==================================================
     TEMA
================================================== -->

<script>

    if (
        localStorage.theme === 'dark' ||
        (
            !('theme' in localStorage) &&
            window.matchMedia(
                '(prefers-color-scheme: dark)'
            ).matches
        )
    ) {

        document.documentElement.classList.add('dark');

    } else {

        document.documentElement.classList.remove('dark');

    }

</script>


<style>

    /* ==================================================
       ROOT
    ================================================== */

    :root {

        --bg-body: #f0f6ff;
        --card-bg: #ffffff;
        --ink: #0f172a;
        --muted: #64748b;
        --line: #dbeafe;
        --primary: #2563eb;
        --primary-soft: rgba(37, 99, 235, 0.08);

    }


    .dark {

        --bg-body: #0f172a;
        --card-bg: #1e293b;
        --ink: #f1f5f9;
        --muted: #94a3b8;
        --line: #334155;
        --primary: #38bdf8;
        --primary-soft: rgba(56, 189, 248, 0.10);

    }


    /* ==================================================
       BODY
    ================================================== */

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


    /* ==================================================
       NAVBAR
    ================================================== */

    .site-header {

        background:
            rgba(255, 255, 255, 0.9) !important;

        border-bottom:
            1px solid var(--line) !important;

    }


    .dark .site-header {

        background:
            rgba(30, 41, 59, 0.9) !important;

    }


    .main-nav a {

        padding: 6px 12px;
        border-radius: 8px;

        transition:
            all 0.2s ease;

    }


    .main-nav a:hover {

        color: #2563eb !important;

        background:
            rgba(37, 99, 235, 0.08);

    }


    .main-nav a.active,
    .main-nav a[aria-current="page"] {

        color: #2563eb !important;

        background:
            rgba(37, 99, 235, 0.10);

        font-weight: 700;

    }


    .dark .main-nav a {

        color: #94a3b8 !important;

    }


    .dark .main-nav a:hover,
    .dark .main-nav a.active,
    .dark .main-nav a[aria-current="page"] {

        color: #38bdf8 !important;

        background:
            rgba(56, 189, 248, 0.10) !important;

    }


    /* ==================================================
       THEME TOGGLE
    ================================================== */

    .theme-toggle {

        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 100;

        width: 45px;
        height: 45px;
        min-height: 45px;
        padding: 0;

        display: flex;
        align-items: center;
        justify-content: center;

        border:
            1px solid var(--line);

        border-radius: 50%;

        background:
            var(--card-bg);

        color: #2563eb;

        box-shadow:
            0 8px 20px
            rgba(15, 23, 42, 0.12);

        cursor: pointer;

        transition:
            transform 0.25s ease,
            background-color 0.25s ease,
            color 0.25s ease,
            border-color 0.25s ease,
            box-shadow 0.25s ease;

    }


    .theme-toggle:hover {

        transform: scale(1.05);

        box-shadow:
            0 10px 24px
            rgba(37, 99, 235, 0.18);

        border-color: #93c5fd;

    }


    .theme-toggle:focus-visible {

        outline:
            2px solid #2563eb;

        outline-offset: 2px;

    }


    .theme-icon {

        width: 20px;
        height: 20px;
        flex: 0 0 20px;

    }


    #sunIcon {

        display: none;

    }


    #moonIcon {

        display: block;

    }


    .dark #moonIcon {

        display: none;

    }


    .dark #sunIcon {

        display: block;

    }


    .dark .theme-toggle {

        background: #1e293b;
        color: #38bdf8;
        border-color: #334155;

        box-shadow:
            0 8px 22px
            rgba(0, 0, 0, 0.25);

    }


    .dark .theme-toggle:hover {

        color: #7dd3fc;
        border-color: #475569;

        box-shadow:
            0 10px 26px
            rgba(56, 189, 248, 0.16);

    }


    /* ==================================================
       MAIN
    ================================================== */

    .page-header {

        margin-bottom: 24px;

        display: flex;
        justify-content: space-between;
        align-items: flex-end;

        gap: 16px;
        flex-wrap: wrap;

    }


    .page-title {

        font-family: var(--font-display);
        font-size: 27px;
        font-weight: 800;
        letter-spacing: -0.6px;

        color: var(--ink);

        margin: 0;

    }


    .page-description {

        color: var(--muted);

        font-size: 13px;

        margin-top: 6px;

        line-height: 1.7;

    }


    .date-box {

        background:
            var(--card-bg);

        border:
            1px solid var(--line);

        padding: 9px 15px;

        border-radius: 10px;

        font-size: 13px;

        font-weight: 600;

        color: var(--ink);

    }


    /* ==================================================
       SUMMARY
    ================================================== */

    .summary-grid {

        display: grid;

        grid-template-columns:
            repeat(3, 1fr);

        gap: 14px;

        margin-bottom: 24px;

    }


    .summary-box {

        background:
            var(--card-bg);

        border:
            1px solid var(--line);

        border-radius: 15px;

        padding: 18px 20px;

        transition:
            transform 0.2s ease,
            border-color 0.2s ease,
            box-shadow 0.2s ease;

    }


    .summary-box:hover {

        transform:
            translateY(-2px);

        border-color:
            #93c5fd;

        box-shadow:
            0 10px 22px -12px
            rgba(37, 99, 235, 0.25);

    }


    .summary-box-label {

        color: var(--muted);

        font-size: 11px;

        font-weight: 700;

        text-transform: uppercase;

        letter-spacing: 0.5px;

        margin-bottom: 8px;

    }


    .summary-box-number {

        color: var(--primary);

        font-family:
            var(--font-display);

        font-size: 25px;

        font-weight: 800;

    }


    /* ==================================================
       CONTENT CARD
    ================================================== */

    .history-card {

        background:
            var(--card-bg);

        border:
            1px solid var(--line);

        border-radius: 18px;

        padding: 24px;

        margin-bottom: 28px;

        box-shadow:
            0 10px 25px -5px
            rgba(15, 23, 42, 0.03);

        transition:
            background-color 0.3s ease,
            border-color 0.3s ease;

    }


    .card-heading {

        display: flex;

        align-items: center;

        justify-content: space-between;

        gap: 15px;

        flex-wrap: wrap;

        margin-bottom: 20px;

    }


    .card-heading h2 {

        margin: 0;

        font-family:
            var(--font-display);

        font-size: 18px;

        font-weight: 800;

        color: var(--ink);

    }


    .card-heading p {

        margin-top: 4px;

        font-size: 12px;

        color: var(--muted);

    }


    /* ==================================================
       HISTORY LIST
    ================================================== */

    .history-list {

        display: flex;

        flex-direction: column;

        gap: 12px;

    }


    .history-item {

        display: flex;

        align-items: center;

        gap: 17px;

        padding: 17px;

        background:
            var(--bg-body);

        border:
            1px solid var(--line);

        border-radius: 14px;

        transition:
            transform 0.2s ease,
            border-color 0.2s ease,
            box-shadow 0.2s ease;

    }


    .history-item:hover {

        transform:
            translateY(-2px);

        border-color:
            #93c5fd;

        box-shadow:
            0 9px 20px -10px
            rgba(37, 99, 235, 0.25);

    }


    /* ==================================================
       BOOK ICON
    ================================================== */

    .book-icon {

        width: 50px;
        height: 50px;

        flex-shrink: 0;

        display: flex;

        align-items: center;
        justify-content: center;

        background: #dbeafe;

        color: #2563eb;

        border-radius: 13px;

        font-size: 23px;

    }


    .dark .book-icon {

        background: #263d59;

        color: #7dd3fc;

    }


    /* ==================================================
       HISTORY INFO
    ================================================== */

    .history-info {

        flex: 1;

        min-width: 0;

    }


    .history-title {

        font-size: 14px;

        font-weight: 700;

        color: var(--ink);

        margin-bottom: 5px;

        overflow: hidden;

        text-overflow: ellipsis;

        white-space: nowrap;

    }


    .history-id {

        font-size: 11px;

        color: var(--muted);

        margin-bottom: 8px;

    }


    .history-meta {

        display: flex;

        gap: 14px;

        flex-wrap: wrap;

        font-size: 11px;

        color: var(--muted);

    }


    /* ==================================================
       RIGHT SIDE
    ================================================== */

    .history-action {

        flex-shrink: 0;

        display: flex;

        align-items: center;

        gap: 10px;

        flex-wrap: wrap;

        justify-content: flex-end;

    }


    /* ==================================================
       STATUS
    ================================================== */

    .history-status {

        display: inline-flex;

        align-items: center;

        justify-content: center;

        padding: 6px 10px;

        border-radius: 999px;

        font-size: 11px;

        font-weight: 700;

    }


    /* KEMBALI */

    .status-kembali {

        background:
            rgba(34, 197, 94, 0.10);

        color: #16a34a;

    }


    /* DIPINJAM */

    .status-dipinjam {

        background:
            rgba(37, 99, 235, 0.10);

        color: #1d4ed8;

    }


    /* PENDING */

    .status-pending {

        background:
            rgba(245, 158, 11, 0.12);

        color: #b45309;

    }


    /* DITOLAK */

    .status-ditolak {

        background:
            rgba(239, 68, 68, 0.10);

        color: #dc2626;

    }


    /* STATUS LAIN */

    .status-lain {

        background:
            rgba(100, 116, 139, 0.10);

        color: var(--muted);

    }


    /* DARK MODE STATUS */

    .dark .status-kembali {

        background:
            rgba(34, 197, 94, 0.12);

        color: #86efac;

    }


    .dark .status-dipinjam {

        background:
            rgba(56, 189, 248, 0.12);

        color: #7dd3fc;

    }


    .dark .status-pending {

        background:
            rgba(245, 158, 11, 0.14);

        color: #fcd34d;

    }


    .dark .status-ditolak {

        background:
            rgba(239, 68, 68, 0.14);

        color: #fca5a5;

    }


    /* ==================================================
       PINJAM LAGI
    ================================================== */

    .borrow-again {

        display: inline-flex;

        align-items: center;

        justify-content: center;

        gap: 6px;

        padding: 7px 12px;

        border:
            1px solid #2563eb;

        border-radius: 9px;

        background: #2563eb;

        color: white;

        text-decoration: none;

        font-size: 11px;

        font-weight: 700;

        white-space: nowrap;

        transition:
            transform 0.2s ease,
            background-color 0.2s ease,
            box-shadow 0.2s ease;

    }


    .borrow-again:hover {

        background: #1d4ed8;

        transform:
            translateY(-1px);

        box-shadow:
            0 7px 16px
            rgba(37, 99, 235, 0.20);

    }


    .dark .borrow-again {

        background: #0284c7;

        border-color: #0284c7;

    }


    .dark .borrow-again:hover {

        background: #0369a1;

    }


    /* ==================================================
       EMPTY STATE
    ================================================== */

    .empty-state {

        text-align: center;

        padding: 55px 20px;

    }


    .empty-icon {

        width: 66px;
        height: 66px;

        margin:
            0 auto 16px;

        display: flex;

        align-items: center;
        justify-content: center;

        border-radius: 18px;

        background: #eff6ff;

        color: #2563eb;

        font-size: 29px;

    }


    .dark .empty-icon {

        background: #263d59;

        color: #7dd3fc;

    }


    .empty-state h3 {

        margin:
            0 0 7px;

        font-family:
            var(--font-display);

        font-size: 17px;

        font-weight: 800;

        color: var(--ink);

    }


    .empty-state p {

        max-width: 440px;

        margin: 0 auto;

        color: var(--muted);

        font-size: 12px;

        line-height: 1.7;

    }


    /* ==================================================
       BACK BUTTON
    ================================================== */

    .back-button {

        display: inline-flex;

        align-items: center;

        gap: 7px;

        padding: 9px 14px;

        border:
            1px solid var(--line);

        border-radius: 9px;

        background:
            var(--card-bg);

        color: var(--ink);

        text-decoration: none;

        font-size: 12px;

        font-weight: 600;

        transition:
            all 0.2s ease;

    }


    .back-button:hover {

        color: #2563eb;

        border-color: #93c5fd;

        transform:
            translateY(-1px);

    }


    .dark .back-button:hover {

        color: #38bdf8;

    }


    /* ==================================================
       FOOTER
    ================================================== */

    .site-footer {

        background:
            var(--card-bg) !important;

        border-top:
            1px solid var(--line) !important;

        padding: 24px 0;

        text-align: center;

    }


    /* ==================================================
       RESPONSIVE
    ================================================== */

    @media (max-width: 768px) {

        .theme-toggle {

            top: 14px;
            right: 14px;

            width: 45px;
            height: 45px;
            min-height: 45px;

            padding: 0;

        }


        main.container {

            padding-top:
                25px !important;

        }


        .page-title {

            font-size: 23px;

        }


        .summary-grid {

            grid-template-columns:
                1fr;

        }


        .history-card {

            padding: 18px;

        }

    }


    @media (max-width: 600px) {

        .history-item {

            align-items: flex-start;

            flex-wrap: wrap;

        }


        .history-info {

            width:
                calc(100% - 67px);

        }


        .history-action {

            width: 100%;

            margin-top: 3px;

            padding-left: 67px;

            justify-content:
                flex-start;

        }


        .history-title {

            white-space: normal;

        }

    }

</style>
     

</head>

<body>

     
<!-- ==================================================
     TOMBOL TEMA
================================================== -->

<button
    type="button"
    id="themeToggle"
    class="theme-toggle"
    onclick="toggleTheme()"
    aria-label="Aktifkan tema gelap"
    title="Ganti tema"
>

    <!-- MOON -->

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


    <!-- SUN -->

<<<<<<< HEAD
    <svg
        id="sunIcon"
        class="theme-icon"
        viewBox="0 0 24 24"
        fill="none"
        aria-hidden="true"
=======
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


    <!-- ==================================================
         NAVBAR
    ================================================== -->

    <?php

    $siswaNama = $username;

    $activePage = 'riwayat';

    require __DIR__ . '/Navbar-siswa.php';

    ?>


    <!-- ==================================================
         MAIN
    ================================================== -->

    <main
        id="atas"
        class="container"
        style="flex:1; padding:36px 0;"
>>>>>>> ba8704154ff25dab7b7dd45a8da02726ffcc7ad0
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


<!-- ==================================================
     NAVBAR
================================================== -->

<?php

$siswaNama = $username;

$activePage = 'riwayat';

require __DIR__ . '/Navbar-siswa.php';

?>


<!-- ==================================================
     MAIN
================================================== -->

<main
    class="container"
    style="flex:1; padding:36px 0;"
>


    <!-- ==================================================
         HEADER
    ================================================== -->

<<<<<<< HEAD
    <div class="page-header">

        <div>

            <h1 class="page-title">
                Riwayat Peminjaman
            </h1>

            <p class="page-description">

                Lihat semua buku yang pernah kamu pinjam
                di Perpustakaan Skaju.
=======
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
>>>>>>> ba8704154ff25dab7b7dd45a8da02726ffcc7ad0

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


        <div class="date-box">

            📅 <?= date('d M Y'); ?>

        </div>

    </div>


    <!-- ==================================================
         RINGKASAN
    ================================================== -->

    <section class="summary-grid">


        <!-- TOTAL -->

        <div class="summary-box">

            <div class="summary-box-label">
                Total Peminjaman
            </div>

            <div class="summary-box-number">

                <?= $totalRiwayat; ?>

            </div>

        </div>


        <!-- DIKEMBALIKAN -->

        <div class="summary-box">

            <div class="summary-box-label">
                Sudah Dikembalikan
            </div>

            <div class="summary-box-number">

                <?= $totalDikembalikan; ?>

            </div>

        </div>


        <!-- SEDANG DIPINJAM -->

        <div class="summary-box">

            <div class="summary-box-label">
                Sedang Dipinjam
            </div>

            <div class="summary-box-number">

                <?= $totalSedangDipinjam; ?>

            </div>

        </div>

    </section>


    <!-- ==================================================
         DAFTAR RIWAYAT
    ================================================== -->

    <section class="history-card">


        <div class="card-heading">

            <div>

                <h2>
                    Buku yang Pernah Dipinjam
                </h2>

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


        <?php if (empty($dataRiwayat)): ?>


            <!-- ==================================================
                 EMPTY
            ================================================== -->

            <div class="empty-state">

                <div class="empty-icon">
                    📚
                </div>

                <h3>
                    Belum Ada Riwayat
                </h3>

                <p>

                    Kamu belum memiliki riwayat peminjaman buku.
                    Buku yang pernah kamu pinjam akan muncul
                    di halaman ini.

                </p>

            </div>


        <?php else: ?>


            <!-- ==================================================
                 LIST RIWAYAT
            ================================================== -->

            <div class="history-list">


                <?php foreach ($dataRiwayat as $riwayat): ?>

                    <?php

                    $status = strtolower(
                        trim(
                            $riwayat['status_peminjaman'] ?? ''
                        )
                    );


                    /*
                    ==============================================
                    TENTUKAN STATUS
                    ==============================================
                    */

                    if ($status === 'kembali') {

                        $statusClass =
                            'status-kembali';

                        $statusText =
                            'Dikembalikan';

                    } elseif ($status === 'dipinjam') {

                        $statusClass =
                            'status-dipinjam';

                        $statusText =
                            'Sedang Dipinjam';

                    } elseif ($status === 'pending') {

                        $statusClass =
                            'status-pending';

                        $statusText =
                            'Menunggu Persetujuan';

                    } elseif ($status === 'ditolak') {

                        $statusClass =
                            'status-ditolak';

                        $statusText =
                            'Ditolak';

                    } else {

                        $statusClass =
                            'status-lain';

                        $statusText =
                            ucfirst(
                                $riwayat['status_peminjaman']
                                ?? 'Tidak diketahui'
                            );

                    }

                    ?>


                    <div class="history-item">


                        <!-- BOOK ICON -->

                        <div class="book-icon">

                            📖

                        </div>


                        <!-- INFORMATION -->

                        <div class="history-info">


                            <div class="history-title">

                                <?= e(
                                    $riwayat['judul']
                                ); ?>

                            </div>


                            <div class="history-id">

                                ID Peminjaman:

                                TRX-<?= str_pad(
                                    (int) $riwayat['PeminjamanID'],
                                    3,
                                    '0',
                                    STR_PAD_LEFT
                                ); ?>

                            </div>


                            <div class="history-meta">


                                <!-- TANGGAL PINJAM -->

                                <span>

                                    📅

                                    <?= !empty(
                                        $riwayat['tgl_pinjam']
                                    )
                                        ? date(
                                            'd M Y',
                                            strtotime(
                                                $riwayat['tgl_pinjam']
                                            )
                                        )
                                        : '-';
                                    ?>

                                </span>


                                <!-- JATUH TEMPO -->

                                <?php if (
                                    !empty(
                                        $riwayat['tgl_jatuh_tempo']
                                    )
                                ): ?>

                                    <span>

                                        ⏰ Jatuh tempo:

                                        <?= date(
                                            'd M Y',
                                            strtotime(
                                                $riwayat[
                                                    'tgl_jatuh_tempo'
                                                ]
                                            )
                                        ); ?>

                                    </span>

                                <?php endif; ?>


                                <!-- TANGGAL KEMBALI -->

                                <?php if (
                                    !empty(
                                        $riwayat['tgl_kembali']
                                    )
                                ): ?>

                                    <span>

                                        ↩ Dikembalikan:

                                        <?= date(
                                            'd M Y',
                                            strtotime(
                                                $riwayat[
                                                    'tgl_kembali'
                                                ]
                                            )
                                        ); ?>

                                    </span>

                                <?php endif; ?>


                                <!-- ID BUKU -->

                                <span>

                                    📚 Buku #<?= (int)
                                        $riwayat['BukuID']; ?>

                                </span>

                            </div>

                        </div>


                        <!-- ACTION -->

                        <div class="history-action">


                            <span
                                class="history-status <?= e(
                                    $statusClass
                                ); ?>"
                            >

                                <?= e(
                                    $statusText
                                ); ?>

                            </span>


                            <?php if (
                                $status === 'kembali'
                            ): ?>

                                <a
                                    href="peminjaman-siswa.php?BukuID=<?= (int) $riwayat['BukuID']; ?>"
                                    class="borrow-again"
                                >

                                    ↻ Pinjam Lagi

                                </a>

                            <?php endif; ?>


                        </div>


                    </div>


                <?php endforeach; ?>


            </div>


        <?php endif; ?>


    </section>


</main>


<!-- ==================================================
     FOOTER
================================================== -->

<footer class="site-footer">

    <div class="container">

        <p
            style="
                font-size:12px;
                color:var(--muted);
            "
        >

            &copy; <?= date('Y'); ?>

            Perpustakaan Skaju ·
            Sistem Perpustakaan Digital

        </p>

    </div>

</footer>


<!-- ==================================================
     THEME SCRIPT
================================================== -->

<script>

    function toggleTheme() {

        const root =
            document.documentElement;


        if (
            root.classList.contains('dark')
        ) {

            root.classList.remove('dark');

            localStorage.theme =
                'light';

        } else {

            root.classList.add('dark');

            localStorage.theme =
                'dark';

        }

    }

</script>
     

</body>

</html>
