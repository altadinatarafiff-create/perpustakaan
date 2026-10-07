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
AMBIL DATA PEMINJAMAN SISWA
==================================================
*/

$dataPeminjaman = [];

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        p.PeminjamanID,
        p.BukuID,
        b.judul,
        p.tgl_pinjam,
        p.status_peminjaman
     FROM peminjaman p
     JOIN buku b ON p.BukuID = b.BukuID
     WHERE p.UserID = ?
       AND p.status_peminjaman = 'dipinjam'
     ORDER BY p.PeminjamanID DESC"
);

if ($stmt) {

    mysqli_stmt_bind_param($stmt, "i", $UserID);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($result) {

        while ($row = mysqli_fetch_assoc($result)) {
            $dataPeminjaman[] = $row;
        }

    }

    mysqli_stmt_close($stmt);
}

/*
==================================================
JUMLAH BUKU YANG SEDANG DIPINJAM
==================================================
*/

$totalDipinjam = count($dataPeminjaman);

?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Peminjaman Saya | Perpustakaan Skaju</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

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

        /* =====================================================
           BODY
        ===================================================== */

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

        /* =====================================================
           NAVBAR
        ===================================================== */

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

        /* =====================================================
           THEME TOGGLE
        ===================================================== */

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

        /* =====================================================
           MAIN
        ===================================================== */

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
            background: var(--card-bg);
            border: 1px solid var(--line);
            padding: 9px 15px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            color: var(--ink);
        }

        /* =====================================================
           SUMMARY CARD
        ===================================================== */

        .summary-card {
            position: relative;
            overflow: hidden;

            background: linear-gradient(
                120deg,
                #2563eb,
                #38bdf8
            );

            color: white;

            border-radius: 18px;

            padding: 23px 26px;

            margin-bottom: 25px;

            box-shadow:
                0 12px 30px -12px rgba(37, 99, 235, 0.35);
        }

        .summary-card::after {
            content: "";

            position: absolute;

            width: 170px;
            height: 170px;

            right: -60px;
            top: -80px;

            border-radius: 50%;

            background: rgba(255, 255, 255, 0.09);
        }

        .summary-label {
            font-size: 11px;
            font-weight: 700;

            text-transform: uppercase;
            letter-spacing: 0.6px;

            color: rgba(255, 255, 255, 0.8);

            margin-bottom: 7px;
        }

        .summary-number {
            font-family: var(--font-display);

            font-size: 35px;
            font-weight: 800;

            line-height: 1;
        }

        .summary-text {
            margin-top: 9px;

            font-size: 12px;
            line-height: 1.6;

            color: rgba(255, 255, 255, 0.88);
        }

        /* =====================================================
           CONTENT CARD
        ===================================================== */

        .loan-card {
            background: var(--card-bg);

            border: 1px solid var(--line);

            border-radius: 18px;

            padding: 24px;

            margin-bottom: 28px;

            box-shadow:
                0 10px 25px -5px rgba(15, 23, 42, 0.03);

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

            margin-bottom: 18px;
        }

        .card-heading h2 {
            margin: 0;

            font-family: var(--font-display);

            font-size: 18px;
            font-weight: 800;

            color: var(--ink);
        }

        .card-heading p {
            margin-top: 4px;

            font-size: 12px;
            color: var(--muted);
        }

        /* =====================================================
           LOAN ITEM
        ===================================================== */

        .loan-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .loan-item {
            display: flex;

            align-items: center;

            gap: 17px;

            padding: 17px;

            background: var(--bg-body);

            border: 1px solid var(--line);

            border-radius: 14px;

            transition:
                transform 0.2s ease,
                border-color 0.2s ease,
                box-shadow 0.2s ease;
        }

        .loan-item:hover {
            transform: translateY(-2px);

            border-color: #93c5fd;

            box-shadow:
                0 9px 20px -10px rgba(37, 99, 235, 0.25);
        }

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

        .loan-info {
            flex: 1;
            min-width: 0;
        }

        .loan-title {
            font-size: 14px;
            font-weight: 700;

            color: var(--ink);

            margin-bottom: 5px;
        }

        .loan-id {
            font-size: 11px;
            color: var(--muted);

            margin-bottom: 8px;
        }

        .loan-meta {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;

            font-size: 11px;
            color: var(--muted);
        }

        .loan-status {
            flex-shrink: 0;

            display: inline-flex;
            align-items: center;

            padding: 6px 10px;

            border-radius: 999px;

            background: #dbeafe;
            color: #1d4ed8;

            font-size: 11px;
            font-weight: 700;
        }

        .dark .loan-status {
            background: rgba(59, 130, 246, 0.15);
            color: #60a5fa;
        }

        /* =====================================================
           EMPTY STATE
        ===================================================== */

        .empty-state {
            text-align: center;

            padding: 55px 20px;
        }

        .empty-icon {
            width: 66px;
            height: 66px;

            margin: 0 auto 16px;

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
            margin: 0 0 7px;

            font-family: var(--font-display);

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

        /* =====================================================
           BACK BUTTON
        ===================================================== */

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 7px;

            padding: 9px 14px;

            border: 1px solid var(--line);
            border-radius: 9px;

            background: var(--card-bg);

            color: var(--ink);

            text-decoration: none;

            font-size: 12px;
            font-weight: 600;

            transition: all 0.2s ease;
        }

        .back-button:hover {
            color: #2563eb;
            border-color: #93c5fd;
            transform: translateY(-1px);
        }

        .dark .back-button:hover {
            color: #38bdf8;
        }

        /* =====================================================
           FOOTER
        ===================================================== */

        .site-footer {
            background: var(--card-bg) !important;

            border-top: 1px solid var(--line) !important;

            padding: 24px 0;

            text-align: center;
        }

        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 768px) {

            .theme-toggle {
                top: 82px;
                right: 14px;

                min-height: 40px;

                padding: 0 12px;

                gap: 7px;
            }

            main.container {
                padding-top: 25px !important;
            }

            .page-title {
                font-size: 23px;
            }

            .loan-card {
                padding: 18px;
            }

        }

        @media (max-width: 600px) {

            .loan-item {
                align-items: flex-start;
            }

            .loan-status {
                margin-left: auto;
            }

            .loan-meta {
                flex-direction: column;
                gap: 5px;
            }

            .summary-card {
                padding: 21px;
            }

            .summary-number {
                font-size: 31px;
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
    $activePage = 'peminjaman';

    require __DIR__ . '/Navbar-siswa.php';

    ?>


    <main
        class="container"
        style="flex:1; padding:36px 0;"
    >

        <!-- Header -->

        <div class="page-header">

            <div>

                <h1 class="page-title">
                    Peminjaman Saya
                </h1>

                <p class="page-description">
                    Lihat buku yang sedang kamu pinjam di Perpustakaan Skaju.
                </p>

            </div>

            <div class="date-box">
                📅 <?= date('d M Y'); ?>
            </div>

        </div>


        <!-- Ringkasan -->

        <section class="summary-card">

            <div class="summary-label">
                Buku Sedang Dipinjam
            </div>

            <div class="summary-number">
                <?= $totalDipinjam; ?>
            </div>

            <div class="summary-text">
                Berikut adalah daftar buku yang saat ini masih tercatat
                sebagai pinjaman aktif atas akunmu.
            </div>

        </section>


        <!-- Daftar Peminjaman -->

        <section class="loan-card">

            <div class="card-heading">

                <div>

                    <h2>
                        Daftar Buku
                    </h2>

                    <p>
                        Buku yang status peminjamannya masih aktif.
                    </p>

                </div>

                <a
                    href="dashboard_siswa.php"
                    class="back-button"
                >
                    ← Kembali ke Dashboard
                </a>

            </div>


            <?php if (empty($dataPeminjaman)): ?>

                <!-- Empty -->

                <div class="empty-state">

                    <div class="empty-icon">
                        📚
                    </div>

                    <h3>
                        Belum Ada Buku yang Dipinjam
                    </h3>

                    <p>
                        Saat ini belum ada buku yang sedang kamu pinjam.
                        Jika kamu sudah melakukan peminjaman tetapi belum
                        muncul di halaman ini, silakan tunggu proses
                        peminjaman diperbarui oleh petugas perpustakaan.
                    </p>

                </div>

            <?php else: ?>

                <!-- List -->

                <div class="loan-list">

                    <?php foreach ($dataPeminjaman as $pinjam): ?>

                        <div class="loan-item">

                            <div class="book-icon">
                                📖
                            </div>

                            <div class="loan-info">

                                <div class="loan-title">

                                    <?= htmlspecialchars(
                                        $pinjam['judul'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>

                                </div>

                                <div class="loan-id">

                                    ID Peminjaman:
                                    TRX-0<?= (int) $pinjam['PeminjamanID']; ?>

                                </div>

                                <div class="loan-meta">

                                    <span>
                                        📅
                                        <?= htmlspecialchars(
                                            $pinjam['tgl_pinjam'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    </span>

                                    <span>
                                        📚 Buku #<?= (int) $pinjam['BukuID']; ?>
                                    </span>

                                </div>

                            </div>

                            <span class="loan-status">
                                <?= htmlspecialchars(
                                    ucfirst($pinjam['status_peminjaman']),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </main>


    <!-- Footer -->

    <footer class="site-footer">

        <div class="container">

            <p style="font-size:12px; color:var(--muted);">

                &copy; <?= date('Y'); ?>
                Perpustakaan Skaju · Sistem Perpustakaan Digital

            </p>

        </div>

    </footer>


    <!-- Theme Script -->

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