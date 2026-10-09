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

/*
==================================================
AMBIL DATA KUNJUNGAN SISWA
==================================================
*/

$dataKunjungan = [];

$stmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM kunjungan
     WHERE UserID = ?
     ORDER BY UserID DESC"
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

/*
==================================================
HITUNG STATUS
==================================================
*/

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

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Kunjungan Perpustakaan | Perpustakaan Skaju</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link
    rel="preconnect"
    href="https://fonts.gstatic.com"
    crossorigin
>

<link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>

<link
    rel="stylesheet"
    href="style-skaju-murni.css"
>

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

    /* =========================================
       NAVBAR
    ========================================= */

    .site-header {
        background: rgba(255, 255, 255, 0.9) !important;
        border-bottom: 1px solid var(--line) !important;
    }

    .dark .site-header {
        background: rgba(30, 41, 59, 0.9) !important;
    }

    .main-nav a {
        padding: 6px 12px;
        border-radius: 8px;
        transition: all 0.2s ease;
    }

    .main-nav a:hover {
        color: #2563eb !important;
        background: rgba(37, 99, 235, 0.08);
    }

    .main-nav a.active,
    .main-nav a[aria-current="page"] {
        color: #2563eb !important;
        background: rgba(37, 99, 235, 0.10);
        font-weight: 700;
    }

    .dark .main-nav a {
        color: #94a3b8 !important;
    }

    .dark .main-nav a:hover,
    .dark .main-nav a.active,
    .dark .main-nav a[aria-current="page"] {
        color: #38bdf8 !important;
        background: rgba(56, 189, 248, 0.10) !important;
    }

    /* =========================================
       THEME TOGGLE
    ========================================= */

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
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.12);
        font: 600 12px/1 var(--font-body);
        cursor: pointer;
        transition: all 0.25s ease;
    }

    .theme-toggle:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(37, 99, 235, 0.18);
        border-color: #93c5fd;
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

    /* =========================================
       PAGE HEADER
    ========================================= */

    .page-header {
        margin-bottom: 28px;
    }

    .page-header h1 {
        font-family: var(--font-display);
        font-size: 27px;
        font-weight: 800;
        letter-spacing: -0.5px;
        margin-bottom: 6px;
    }

    .page-header p {
        color: var(--muted);
        font-size: 13px;
        line-height: 1.7;
    }

    /* =========================================
       WELCOME CARD
    ========================================= */

    .visit-welcome {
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

    .visit-welcome::after {
        content: "";
        position: absolute;
        width: 180px;
        height: 180px;
        right: -60px;
        top: -80px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.08);
    }

    .visit-welcome h2 {
        font-family: var(--font-display);
        font-size: 21px;
        font-weight: 800;
        color: white !important;
        margin-bottom: 6px;
    }

    .visit-welcome p {
        color: rgba(255, 255, 255, 0.88);
        font-size: 13px;
        line-height: 1.7;
        margin: 0;
    }

    /* =========================================
       STAT CARDS
    ========================================= */

    .visit-stats {
        display: grid;
        grid-template-columns: repeat(
            auto-fit,
            minmax(180px, 1fr)
        );
        gap: 16px;
        margin-bottom: 28px;
    }

    .visit-stat {
        background: var(--card-bg);
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 20px;
        transition: all 0.2s ease;
    }

    .visit-stat:hover {
        transform: translateY(-2px);
        box-shadow:
            0 12px 28px -10px rgba(15, 23, 42, 0.10);
    }

    .visit-stat-label {
        color: var(--muted);
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .visit-stat-number {
        font-family: var(--font-display);
        color: var(--ink);
        font-size: 30px;
        font-weight: 800;
        margin-top: 8px;
    }

    .visit-stat-desc {
        color: var(--muted);
        font-size: 11px;
        margin-top: 4px;
    }

    /* =========================================
       CONTENT CARD
    ========================================= */

    .visit-card {
        background: var(--card-bg);
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 24px;
        margin-bottom: 28px;

        box-shadow:
            0 10px 25px -5px rgba(15, 23, 42, 0.03);
    }

    .visit-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 18px;
    }

    .visit-card-header h3 {
        font-family: var(--font-display);
        font-size: 17px;
        font-weight: 700;
        color: var(--ink);
    }

    .visit-card-header p {
        width: 100%;
        color: var(--muted);
        font-size: 12px;
        margin-top: -5px;
    }

    /* =========================================
       TABLE
    ========================================= */

    .table-wrap {
        overflow-x: auto;
        border: 1px solid var(--line);
        border-radius: 12px;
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
        padding: 14px;
        text-align: left;
    }

    table.data td {
        border-bottom: 1px solid var(--line);
        color: var(--ink) !important;
        font-size: 13px;
        padding: 14px;
    }

    table.data tr:last-child td {
        border-bottom: none;
    }

    table.data tr:hover td {
        background: rgba(37, 99, 235, 0.025);
    }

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

    /* =========================================
       STATUS
    ========================================= */

    .status {
        display: inline-flex;
        align-items: center;
        padding: 5px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
    }

    .status.menunggu {
        background: #fef3c7;
        color: #b45309;
    }

    .status.disetujui {
        background: #dcfce7;
        color: #15803d;
    }

    .status.ditolak {
        background: #fee2e2;
        color: #b91c1c;
    }

    .status.default {
        background: #e2e8f0;
        color: #475569;
    }

    .dark .status.menunggu {
        background: rgba(245, 158, 11, 0.15);
        color: #fbbf24;
    }

    .dark .status.disetujui {
        background: rgba(34, 197, 94, 0.15);
        color: #4ade80;
    }

    .dark .status.ditolak {
        background: rgba(239, 68, 68, 0.15);
        color: #f87171;
    }

    .dark .status.default {
        background: rgba(148, 163, 184, 0.15);
        color: #cbd5e1;
    }

    /* =========================================
       EMPTY STATE
    ========================================= */

    .empty-state {
        text-align: center;
        padding: 45px 20px !important;
        color: var(--muted) !important;
    }

    .empty-icon {
        font-size: 36px;
        margin-bottom: 12px;
    }

    .empty-title {
        color: var(--ink);
        font-family: var(--font-display);
        font-weight: 700;
        font-size: 15px;
        margin-bottom: 5px;
    }

    .empty-description {
        color: var(--muted);
        font-size: 12px;
    }

    /* =========================================
       FOOTER
    ========================================= */

    .site-footer {
        background: var(--card-bg) !important;
        border-top: 1px solid var(--line) !important;
    }

    /* =========================================
       RESPONSIVE
    ========================================= */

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

        .visit-welcome {
            padding: 21px;
        }

        .visit-card {
            padding: 16px;
        }

    }

    @media (max-width: 600px) {

        .visit-stats {
            grid-template-columns: 1fr;
        }

        table.data {
            min-width: 500px;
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
            d="M20.35 15.35A9 9 0 0 1 8.65 3.65 9 9 0 1 0 20.35 15.35Z"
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
            d="M12 2.5v2M12 19.5v2M4.93 4.93l1.42 1.42M17.65 17.65l1.42 1.42M2.5 12h2M19.5 12h2M4.93 19.07l1.42-1.42M17.65 6.35l1.42-1.42"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="round"
        />
    </svg>

    <span id="themeLabel" class="theme-label">
        Mode Gelap
    </span>

</button>

<?php

$siswaNama = $username;
$activePage = 'kunjungan';

require __DIR__ . '/Navbar-siswa.php';

?>

<main
    id="atas"
    class="container"
    style="flex:1; padding:36px 0;"
>

    <!-- Header -->

    <div class="page-header">

        <h1>
            Kunjungan Perpustakaan
        </h1>

        <p>
            Lihat pengajuan dan status kunjunganmu ke Perpustakaan Skaju.
        </p>

    </div>


    <!-- Welcome -->

    <section class="visit-welcome">

        <h2>
            Halo, <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>! 👋
        </h2>

        <p>
            Di halaman ini kamu bisa melihat status pengajuan kunjungan
            perpustakaan yang telah kamu ajukan.
        </p>

    </section>


    <!-- Statistik -->

    <div class="visit-stats">

        <div class="visit-stat">

            <div class="visit-stat-label">
                Total Kunjungan
            </div>

            <div class="visit-stat-number">
                <?= $totalKunjungan; ?>
            </div>

            <div class="visit-stat-desc">
                Total pengajuan kunjungan
            </div>

        </div>


        <div class="visit-stat">

            <div class="visit-stat-label">
                Menunggu
            </div>

            <div
                class="visit-stat-number"
                style="color:#d97706;"
            >
                <?= $menunggu; ?>
            </div>

            <div class="visit-stat-desc">
                Belum diproses petugas
            </div>

        </div>


        <div class="visit-stat">

            <div class="visit-stat-label">
                Disetujui
            </div>

            <div
                class="visit-stat-number"
                style="color:#16a34a;"
            >
                <?= $disetujui; ?>
            </div>

            <div class="visit-stat-desc">
                Kunjungan yang disetujui
            </div>

        </div>


        <div class="visit-stat">

            <div class="visit-stat-label">
                Ditolak
            </div>

            <div
                class="visit-stat-number"
                style="color:#dc2626;"
            >
                <?= $ditolak; ?>
            </div>

            <div class="visit-stat-desc">
                Pengajuan yang ditolak
            </div>

        </div>

    </div>


    <!-- Riwayat Kunjungan -->

    <section class="visit-card">

        <div class="visit-card-header">

            <div>

                <h3>
                    Riwayat Kunjungan
                </h3>

                <p>
                    Daftar pengajuan kunjungan milikmu.
                </p>

            </div>

        </div>


        <div class="table-wrap">

            <table class="data">

                <thead>

                    <tr>

                        <th>
                            No
                        </th>

                        <th>
                            User ID
                        </th>

                        <th>
                            Status
                        </th>

                    </tr>

                </thead>

                <tbody>

                    <?php if (empty($dataKunjungan)): ?>

                        <tr>

                            <td
                                colspan="3"
                                class="empty-state"
                            >

                                <div class="empty-icon">
                                    🏫
                                </div>

                                <div class="empty-title">
                                    Belum ada pengajuan kunjungan
                                </div>

                                <div class="empty-description">
                                    Data kunjunganmu akan muncul di halaman ini.
                                </div>

                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($dataKunjungan as $index => $kunjungan): ?>

                            <?php

                            $statusAsli = trim(
                                $kunjungan['status'] ?? ''
                            );

                            $statusClass = strtolower(
                                $statusAsli
                            );

                            if (
                                !in_array(
                                    $statusClass,
                                    ['menunggu', 'disetujui', 'ditolak']
                                )
                            ) {
                                $statusClass = 'default';
                            }

                            ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= $index + 1; ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= (int) ($kunjungan['UserID'] ?? 0); ?>
                                </td>

                                <td>

                                    <span
                                        class="status <?= htmlspecialchars(
                                            $statusClass,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>"
                                    >
                                        <?= htmlspecialchars(
                                            $statusAsli ?: 'Belum ada status',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>


<!-- Footer -->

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

        const isDark =
            document.documentElement.classList.contains('dark');

        const button =
            document.getElementById('themeToggle');

        const label =
            document.getElementById('themeLabel');

        if (!button || !label) return;

        label.textContent =
            isDark ? 'Mode Terang' : 'Mode Gelap';

        button.setAttribute(
            'aria-label',
            isDark
                ? 'Aktifkan tema terang'
                : 'Aktifkan tema gelap'
        );

        button.setAttribute(
            'title',
            isDark
                ? 'Beralih ke tema terang'
                : 'Beralih ke tema gelap'
        );

    }


    function toggleTheme() {

        const root =
            document.documentElement;

        const isDark =
            root.classList.toggle('dark');

        localStorage.setItem(
            'theme',
            isDark ? 'dark' : 'light'
        );

        syncThemeButton();

    }


    document.addEventListener(
        'DOMContentLoaded',
        syncThemeButton
    );

</script>
        

</body>

</html>
