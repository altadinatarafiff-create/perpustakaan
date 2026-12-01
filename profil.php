<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/profil.php');

// Cek Login
$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'User';
$siswaNama = $username;
$adminNama = $username;
$activePage = 'profil';

// Ambil data detail user dari database
$stmtUser = mysqli_prepare($conn, "SELECT * FROM user WHERE UserID = ? LIMIT 1");
mysqli_stmt_bind_param($stmtUser, "i", $userID);
mysqli_stmt_execute($stmtUser);
$resUser = mysqli_stmt_get_result($stmtUser);
$userData = mysqli_fetch_assoc($resUser) ?: [];
mysqli_stmt_close($stmtUser);

$namaLengkap = $userData['nama'] ?? $userData['nama_lengkap'] ?? $username;
$emailUser = $userData['email'] ?? '-';
$nisUser = $userData['nis'] ?? '-';
$kelasUser = $userData['kelas'] ?? ($_SESSION['kelas'] ?? '-');
$fotoProfil = !empty($userData['foto']) ? $userData['foto'] : (!empty($userData['avatar']) ? $userData['avatar'] : '');
$hurufDepan = strtoupper(substr($namaLengkap, 0, 1));

if ($role === 'admin') {
    // Statistik Khusus Admin
    $totalBuku = 0;
    $resB = mysqli_query($conn, "SELECT COUNT(*) as c FROM buku");
    if ($resB) { $totalBuku = (int)mysqli_fetch_assoc($resB)['c']; }

    $totalSirkulasi = 0;
    $resS = mysqli_query($conn, "SELECT COUNT(*) as c FROM peminjaman WHERE status_peminjaman = 'dipinjam'");
    if ($resS) { $totalSirkulasi = (int)mysqli_fetch_assoc($resS)['c']; }

    $totalKunjungan = 0;
    $resK = mysqli_query($conn, "SELECT COUNT(*) as c FROM kunjungan");
    if ($resK) { $totalKunjungan = (int)mysqli_fetch_assoc($resK)['c']; }

    // Sirkulasi Terbaru untuk dipantau Admin
    $aktivitasTerbaru = [];
    $resTrx = mysqli_query($conn, "SELECT p.*, u.nama as nama_user, b.judul FROM peminjaman p JOIN user u ON p.UserID = u.UserID JOIN buku b ON p.BukuID = b.BukuID ORDER BY p.PeminjamanID DESC LIMIT 4");
    if ($resTrx) {
        while ($row = mysqli_fetch_assoc($resTrx)) { $aktivitasTerbaru[] = $row; }
    }
} else {
    // Data Khusus Siswa: Poin & Peringkat Leaderboard
    $dataRank = ambilPeringkatDanPoinSiswa($conn, $userID);
    $poinSiswa = $dataRank['poin'];
    $rankSiswa = $dataRank['rank'];

    // Total Buku Selesai Dibaca
    $totalDibaca = 0;
    $stmtBaca = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE UserID = ? AND status_peminjaman = 'kembali'");
    if ($stmtBaca) {
        mysqli_stmt_bind_param($stmtBaca, "i", $userID);
        mysqli_stmt_execute($stmtBaca);
        $resB = mysqli_stmt_get_result($stmtBaca);
        if ($rB = mysqli_fetch_assoc($resB)) {
            $totalDibaca = (int)$rB['total'];
        }
        mysqli_stmt_close($stmtBaca);
    }

    // Ambil Buku yang Sedang Dipinjam Siswa
    $bukuAktif = [];
    $stmtAktif = mysqli_prepare($conn, "SELECT p.*, b.judul, b.cover_path FROM peminjaman p JOIN buku b ON p.BukuID = b.BukuID WHERE p.UserID = ? AND p.status_peminjaman = 'dipinjam' ORDER BY p.PeminjamanID DESC");
    if ($stmtAktif) {
        mysqli_stmt_bind_param($stmtAktif, "i", $userID);
        mysqli_stmt_execute($stmtAktif);
        $resAktif = mysqli_stmt_get_result($stmtAktif);
        while ($row = mysqli_fetch_assoc($resAktif)) {
            $bukuAktif[] = $row;
        }
        mysqli_stmt_close($stmtAktif);
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | <?= $role === 'admin' ? 'Admin ' : ''; ?>Skaju Pustaka</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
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
            --pf-navy: #142844;
            --pf-navy-line: #24405F;
            --pf-cream: #F8FAFC;
            --pf-soft: #CBD5E1;
            --pf-gold: #C9A86A;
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
            --pf-navy: #0F2036;
            --pf-navy-line: #24405F;
        }

        body {
            background: var(--bg-body) !important;
            color: var(--ink) !important;
            font-family: var(--font-body);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
            transition: background 0.3s ease, color 0.3s ease;
        }

        .profile-container {
            max-width: 900px;
            margin: 0 auto;
            width: 100%;
            padding: 36px 16px 48px;
            flex: 1;
            box-sizing: border-box;
        }

        html.dark .footer-navy-heading,
        html.dark-mode .footer-navy-heading {
            color: #FBBF24 !important;
        }

        /* ---------- Kartu anggota ---------- */

        .pf-hero {
            position: relative;
            overflow: hidden;
            background: var(--pf-navy);
            border: 1px solid var(--pf-navy-line);
            border-radius: 22px;
            color: var(--pf-cream);
            box-shadow: 0 22px 45px -34px rgba(10, 22, 40, 0.8);
        }

        .pf-hero::before {
            content: "";
            position: absolute;
            inset: 0 0 auto 0;
            height: 3px;
            background: var(--pf-gold);
        }

        .pf-hero-main {
            display: flex;
            align-items: center;
            gap: 22px;
            flex-wrap: wrap;
            padding: 30px 32px 26px;
        }

        .pf-avatar {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--pf-gold);
            box-shadow: 0 0 0 5px rgba(201, 168, 106, 0.16);
            background: #2563EB;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: var(--font-display);
            font-size: 38px;
            font-weight: 800;
            flex: 0 0 auto;
        }

        .pf-identity {
            flex: 1 1 220px;
            min-width: 0;
        }

        .pf-handle {
            margin: 0;
            font-family: var(--font-display);
            font-size: clamp(24px, 3.4vw, 30px);
            font-weight: 800;
            letter-spacing: -0.6px;
            line-height: 1.15;
            color: var(--pf-cream) !important;
        }

        html.dark .pf-hero .pf-handle,
        html.dark-mode .pf-hero .pf-handle {
            color: var(--pf-cream) !important;
        }

        .pf-fullname {
            margin: 3px 0 10px;
            font-size: 15px;
            font-weight: 600;
            color: var(--pf-soft) !important;
        }

        .pf-role {
            display: inline-flex;
            align-items: center;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            white-space: nowrap;
            border: 1px solid rgba(125, 211, 252, 0.35);
            background: rgba(56, 189, 248, 0.14);
            color: #BAE6FD;
        }

        .pf-role--admin {
            border-color: rgba(251, 191, 36, 0.4);
            background: rgba(251, 191, 36, 0.14);
            color: #FCD34D;
        }

        .pf-edit {
            margin-left: auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            padding: 0 16px;
            border: 1px solid var(--pf-cream);
            border-radius: 10px;
            background: var(--pf-cream);
            color: var(--pf-navy);
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .pf-edit:hover {
            background: #FBBF24;
            border-color: #FBBF24;
            color: #142844;
        }

        .pf-edit:focus-visible {
            outline: 2px solid #FBBF24;
            outline-offset: 3px;
        }

        /* ---------- Metrik ---------- */

        .pf-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.04);
        }

        .pf-stat {
            display: grid;
            grid-template-columns: 36px minmax(0, 1fr);
            grid-template-areas:
                "icon value"
                "icon label";
            align-items: center;
            column-gap: 12px;
            row-gap: 1px;
            padding: 16px 24px;
        }

        .pf-stat + .pf-stat {
            border-left: 1px solid rgba(255, 255, 255, 0.1);
        }

        .pf-stat-icon {
            grid-area: icon;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.06);
            color: #9CC3E8;
        }

        .pf-stat-value {
            grid-area: value;
            font-family: var(--font-display);
            font-size: 25px;
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -0.4px;
            font-variant-numeric: tabular-nums;
            color: var(--pf-cream);
        }

        .pf-stat-label {
            grid-area: label;
            font-size: 11.5px;
            font-weight: 600;
            color: #A9BED6;
        }

        .pf-stat--blue .pf-stat-value { color: #7DD3FC; }
        .pf-stat--blue .pf-stat-icon { color: #7DD3FC; }
        .pf-stat--amber .pf-stat-value { color: #FBBF24; }
        .pf-stat--amber .pf-stat-icon { color: #FBBF24; }
        .pf-stat--green .pf-stat-value { color: #86EFAC; }
        .pf-stat--green .pf-stat-icon { color: #86EFAC; }

        /* ---------- Kartu isi ---------- */

        .pf-card {
            margin-top: 20px;
            padding: 26px 30px;
            background: var(--card-bg);
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: 0 14px 34px -30px rgba(15, 23, 42, 0.5);
        }

        .pf-info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px 32px;
        }

        .pf-info {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            min-width: 0;
        }

        .pf-info-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(37, 99, 235, 0.08);
            color: #2563EB;
        }

        html.dark .pf-info-icon,
        html.dark-mode .pf-info-icon {
            background: rgba(56, 189, 248, 0.12);
            color: #7DD3FC;
        }

        .pf-info-label {
            display: block;
            margin-bottom: 3px;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .pf-info-value {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: var(--ink);
            overflow-wrap: anywhere;
        }

        .pf-status-inline {
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .pf-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #16A34A;
            flex: 0 0 auto;
        }

        /* ---------- Aktivitas ---------- */

        .pf-section-title {
            margin: 0 0 18px;
            font-family: var(--font-display);
            font-size: 17px;
            font-weight: 800;
            line-height: 1.3;
            letter-spacing: -0.3px;
            color: var(--ink);
        }

        html.dark .pf-section-title,
        html.dark-mode .pf-section-title {
            color: #FBBF24;
        }

        .pf-books {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 14px;
        }

        .pf-book {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
            padding: 12px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: rgba(15, 23, 42, 0.02);
        }

        html.dark .pf-book,
        html.dark-mode .pf-book {
            background: rgba(255, 255, 255, 0.03);
        }

        .pf-cover {
            width: 54px;
            height: 76px;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: #E8EEF7;
            color: #64748B;
            object-fit: cover;
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 14px -10px rgba(15, 23, 42, 0.6);
        }

        html.dark .pf-cover,
        html.dark-mode .pf-cover {
            background: #0F2036;
            color: #94A3B8;
        }

        .pf-book-body {
            min-width: 0;
        }

        .pf-book-title {
            font-size: 13.5px;
            font-weight: 700;
            line-height: 1.35;
            color: var(--ink);
        }

        .pf-book-meta {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 7px;
            font-size: 11.5px;
            color: var(--muted);
        }

        .pf-book-meta svg {
            flex: 0 0 auto;
        }

        .pf-book-owner {
            margin-top: 4px;
            font-size: 12px;
            font-weight: 600;
            color: var(--primary);
        }

        .pf-status-row {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
            font-size: 11.5px;
            color: var(--muted);
        }

        .pf-status {
            display: inline-flex;
            padding: 3px 9px;
            border-radius: 999px;
            border: 1px solid transparent;
            font-size: 10.5px;
            font-weight: 700;
        }

        .pf-status--pending { background: #FEF3C7; color: #B45309; border-color: #FCD34D; }
        .pf-status--dipinjam { background: #DCFCE7; color: #166534; border-color: #86EFAC; }
        .pf-status--kembali { background: #E2E8F0; color: #475569; border-color: #CBD5E1; }
        .pf-status--ditolak { background: #FEE2E2; color: #B91C1C; border-color: #FCA5A5; }
        .pf-status--hilang { background: #FEF2F2; color: #991B1B; border-color: #FECACA; }

        html.dark .pf-status--pending,
        html.dark-mode .pf-status--pending { background: rgba(180, 83, 9, 0.28); color: #FCD34D; border-color: rgba(252, 211, 77, 0.35); }

        html.dark .pf-status--dipinjam,
        html.dark-mode .pf-status--dipinjam { background: rgba(22, 101, 52, 0.32); color: #86EFAC; border-color: rgba(134, 239, 172, 0.35); }

        html.dark .pf-status--kembali,
        html.dark-mode .pf-status--kembali { background: rgba(71, 85, 105, 0.32); color: #CBD5E1; border-color: rgba(203, 213, 225, 0.3); }

        html.dark .pf-status--ditolak,
        html.dark-mode .pf-status--ditolak { background: rgba(153, 27, 27, 0.32); color: #FCA5A5; border-color: rgba(252, 165, 165, 0.35); }

        html.dark .pf-status--hilang,
        html.dark-mode .pf-status--hilang { background: rgba(153, 27, 27, 0.4); color: #FCA5A5; border-color: rgba(239, 68, 68, 0.3); }

        .pf-empty {
            margin: 0;
            padding: 22px;
            border: 1px dashed var(--line);
            border-radius: 12px;
            text-align: center;
            font-size: 13px;
            color: var(--muted);
        }

        @media (max-width: 720px) {
            .profile-container {
                padding: 24px 16px 40px;
            }

            .pf-hero-main {
                gap: 18px;
                padding: 24px 22px 22px;
            }

            .pf-avatar {
                width: 78px;
                height: 78px;
                font-size: 31px;
            }

            .pf-edit {
                min-height: 44px;
            }

            .pf-card {
                padding: 22px;
            }

            .pf-info-grid {
                grid-template-columns: 1fr;
                gap: 18px;
            }
        }

        @media (max-width: 560px) {
            .pf-hero-main {
                padding: 22px 18px 20px;
            }

            .pf-identity {
                flex: 1 1 140px;
            }

            .pf-edit {
                margin-left: 0;
                width: 100%;
            }

            .pf-stats {
                grid-template-columns: 1fr;
            }

            .pf-stat {
                grid-template-columns: 34px minmax(0, 1fr) auto;
                grid-template-areas: "icon label value";
                column-gap: 12px;
                padding: 12px 18px;
            }

            .pf-stat + .pf-stat {
                border-left: 0;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
            }

            .pf-stat-value {
                font-size: 19px;
            }

            .pf-stat-label {
                font-size: 12px;
            }

            .pf-books {
                grid-template-columns: 1fr;
            }

            .pf-card {
                padding: 20px 18px;
                border-radius: 16px;
            }
        }

        @media (max-width: 360px) {
            .pf-role {
                padding: 3px 9px;
                font-size: 9.5px;
                letter-spacing: 0.06em;
            }
        }
    </style>
</head>
<body>

    <!-- PEMILIHAN NAVBAR SESUAI ROLE -->
    <?php 
    if ($role === 'admin') {
        require __DIR__ . '/navbar-admin.php';
    } else {
        require __DIR__ . '/navbar-siswa.php';
    }
    ?>

    <main id="atas" class="profile-container">

        <!-- KARTU ANGGOTA -->
        <section class="pf-hero" aria-label="Kartu anggota perpustakaan">
            <div class="pf-hero-main">
                <?php if (!empty($fotoProfil) && file_exists(__DIR__ . '/' . $fotoProfil)): ?>
                    <img src="<?= htmlspecialchars($fotoProfil); ?>" alt="Foto profil <?= htmlspecialchars($namaLengkap); ?>" class="pf-avatar" width="96" height="96">
                <?php else: ?>
                    <div class="pf-avatar" aria-hidden="true"><?= $hurufDepan; ?></div>
                <?php endif; ?>

                <div class="pf-identity">
                    <h1 class="pf-handle">@<?= htmlspecialchars($username); ?></h1>
                    <p class="pf-fullname"><?= htmlspecialchars($namaLengkap); ?></p>
                    <span class="pf-role <?= $role === 'admin' ? 'pf-role--admin' : ''; ?>">
                        <?= $role === 'admin' ? 'ADMINISTRATOR' : 'SISWA PERPUSTAKAAN'; ?>
                    </span>
                </div>

                <a href="pengaturan.php" class="pf-edit">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                    </svg>
                    Edit Profil
                </a>
            </div>

            <div class="pf-stats">
                <?php if ($role === 'admin'): ?>
                    <div class="pf-stat pf-stat--blue">
                        <span class="pf-stat-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/><path d="m3 17 9 5 9-5"/></svg>
                        </span>
                        <span class="pf-stat-value"><?= $totalBuku; ?></span>
                        <span class="pf-stat-label">Koleksi Buku</span>
                    </div>
                    <div class="pf-stat pf-stat--amber">
                        <span class="pf-stat-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                        </span>
                        <span class="pf-stat-value"><?= $totalSirkulasi; ?></span>
                        <span class="pf-stat-label">Buku Sedang Dipinjam</span>
                    </div>
                    <div class="pf-stat pf-stat--green">
                        <span class="pf-stat-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V5a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v16"/><path d="M2 21h20"/><path d="M13 12h.01"/></svg>
                        </span>
                        <span class="pf-stat-value"><?= $totalKunjungan; ?></span>
                        <span class="pf-stat-label">Total Kunjungan</span>
                    </div>
                <?php else: ?>
                    <div class="pf-stat pf-stat--blue">
                        <span class="pf-stat-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                        </span>
                        <span class="pf-stat-value"><?= $poinSiswa; ?></span>
                        <span class="pf-stat-label">Poin Literasi</span>
                    </div>
                    <div class="pf-stat pf-stat--amber">
                        <span class="pf-stat-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 21h8"/><path d="M12 17v4"/><path d="M7 4h10v5a5 5 0 0 1-10 0V4Z"/><path d="M7 5H4v2a3 3 0 0 0 3 3"/><path d="M17 5h3v2a3 3 0 0 1-3 3"/></svg>
                        </span>
                        <span class="pf-stat-value">#<?= $rankSiswa; ?></span>
                        <span class="pf-stat-label">Peringkat Leaderboard</span>
                    </div>
                    <div class="pf-stat pf-stat--green">
                        <span class="pf-stat-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2V4Z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7V4Z"/></svg>
                        </span>
                        <span class="pf-stat-value"><?= $totalDibaca; ?></span>
                        <span class="pf-stat-label">Buku Dibaca</span>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- IDENTITAS -->
        <section class="pf-card" aria-label="Informasi akun">
            <div class="pf-info-grid">
                <div class="pf-info">
                    <span class="pf-info-icon" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="11" r="2"/><path d="M5.5 16c.6-1.4 1.7-2 3-2s2.4.6 3 2"/><path d="M14 10h4"/><path d="M14 14h4"/></svg>
                    </span>
                    <div>
                        <span class="pf-info-label"><?= $role === 'admin' ? 'NIP / ID Petugas' : 'NIS / Nomor Induk'; ?></span>
                        <span class="pf-info-value"><?= htmlspecialchars($nisUser); ?></span>
                    </div>
                </div>
                <div class="pf-info">
                    <span class="pf-info-icon" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </span>
                    <div>
                        <span class="pf-info-label"><?= $role === 'admin' ? 'Jabatan' : 'Kelas'; ?></span>
                        <span class="pf-info-value"><?= htmlspecialchars($role === 'admin' ? 'Pengelola Perpustakaan' : $kelasUser); ?></span>
                    </div>
                </div>
                <div class="pf-info">
                    <span class="pf-info-icon" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                    </span>
                    <div>
                        <span class="pf-info-label">Email Terdaftar</span>
                        <span class="pf-info-value"><?= htmlspecialchars($emailUser); ?></span>
                    </div>
                </div>
                <div class="pf-info">
                    <span class="pf-info-icon" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 6v5c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6l-7-3Z"/><path d="m9 11 2 2 4-4"/></svg>
                    </span>
                    <div>
                        <span class="pf-info-label">Status Akun</span>
                        <span class="pf-info-value pf-status-inline"><span class="pf-dot" aria-hidden="true"></span>Aktif</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- AKTIVITAS -->
        <section class="pf-card" aria-label="<?= $role === 'admin' ? 'Sirkulasi terakhir' : 'Buku yang sedang dipinjam'; ?>">
            <?php if ($role === 'admin'): ?>
                <h2 class="pf-section-title">Sirkulasi Terakhir (Monitoring Admin)</h2>
                <?php if (empty($aktivitasTerbaru)): ?>
                    <p class="pf-empty">Belum ada riwayat transaksi peminjaman di sistem.</p>
                <?php else: ?>
                    <div class="pf-books">
                        <?php foreach ($aktivitasTerbaru as $trx): ?>
                            <?php
                            $statusKey = (string)$trx['status_peminjaman'];
                            $statusClass = in_array($statusKey, ['pending', 'dipinjam', 'kembali', 'ditolak', 'hilang'], true) ? $statusKey : 'pending';
                            $labelStatusKey = [
                                'pending'      => 'Menunggu',
                                'menunggu'     => 'Menunggu',
                                'dipinjam'     => 'Dipinjam',
                                'kembali'      => 'Dikembalikan',
                                'dikembalikan' => 'Dikembalikan',
                                'ditolak'      => 'Ditolak',
                                'hilang'       => 'Hilang / Rusak',
                            ][$statusKey] ?? ucfirst($statusKey);
                            ?>
                            <article class="pf-book">
                                <div class="pf-book-body">
                                    <div class="pf-book-title"><?= htmlspecialchars($trx['judul']); ?></div>
                                    <div class="pf-book-owner">Oleh: <?= htmlspecialchars($trx['nama_user']); ?></div>
                                    <div class="pf-status-row">
                                        Status:
                                        <span class="pf-status pf-status--<?= $statusClass; ?>"><?= htmlspecialchars($labelStatusKey); ?></span>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <h2 class="pf-section-title">Buku yang Sedang Dipinjam</h2>
                <?php if (empty($bukuAktif)): ?>
                    <p class="pf-empty">Saat ini tidak ada buku yang sedang kamu pinjam.</p>
                <?php else: ?>
                    <div class="pf-books">
                        <?php foreach ($bukuAktif as $b): ?>
                            <article class="pf-book">
                                <?php if (!empty($b['cover_path']) && file_exists(__DIR__ . '/' . $b['cover_path'])): ?>
                                    <img class="pf-cover" src="<?= htmlspecialchars($b['cover_path']); ?>" alt="" width="54" height="76" loading="lazy">
                                <?php else: ?>
                                    <span class="pf-cover" aria-hidden="true">
                                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                                    </span>
                                <?php endif; ?>
                                <div class="pf-book-body">
                                    <div class="pf-book-title"><?= htmlspecialchars($b['judul']); ?></div>
                                    <div class="pf-book-meta">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4"/><path d="M8 3v4"/><path d="M3 11h18"/></svg>
                                        <span>Jatuh tempo: <?= !empty($b['tgl_jatuh_tempo']) ? date('d M Y', strtotime($b['tgl_jatuh_tempo'])) : '-'; ?></span>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>

    </main>

    <!-- FOOTER NAVY LENGKAP 3 KOLOM SESUAI ROLE -->
    <footer class="site-footer site-footer-navy">
        <div class="container footer-navy-grid">
            <!-- Kolom 1: Profil Sekolah & Operasional -->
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
                        <span class="footer-dot" aria-hidden="true" style="width:8px; height:8px; border-radius:50%; background:#F97316; display:inline-block; margin-top:6px;"></span>
                        <span><strong>Lokasi:</strong> Samping Lab TKJ, SMK Negeri 7 Batam</span>
                    </li>
                    <li class="footer-navy-row">
                        <span class="footer-dot" aria-hidden="true" style="width:8px; height:8px; border-radius:50%; background:#F97316; display:inline-block; margin-top:6px;"></span>
                        <span><strong>Jam buka:</strong> Senin sampai Jumat, 07.00 sampai 15.30 WIB</span>
                    </li>
                </ul>
            </div>

            <!-- Kolom 2: Layanan -->
            <nav aria-label="Layanan perpustakaan">
                <h2 class="footer-navy-heading">LAYANAN</h2>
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
                        <a href="<?= $role === 'admin' ? 'admin-kunjungan.php' : 'kunjungan-siswa.php'; ?>" class="footer-navy-link">Jadwal kunjungan kelas</a>
                    </li>
                    <li>
                        <a href="pilihan.php" class="footer-navy-link">Pilihan pustakawan</a>
                    </li>
                </ul>
            </nav>

            <!-- Kolom 3: Tautan -->
            <nav aria-label="Tautan cepat">
                <h2 class="footer-navy-heading">TAUTAN</h2>
                <ul class="footer-navy-list">
                    <li>
                        <a href="katalog.php#baru" class="footer-navy-link">Buku baru per rak</a>
                    </li>
                    <li>
                        <a href="katalog.php" class="footer-navy-link">Katalog buku</a>
                    </li>
                    <li>
                        <a href="daftar.php" class="footer-navy-link">Daftar akun</a>
                    </li>
                    <li>
                        <a href="login.php" class="footer-navy-link">Login siswa dan admin</a>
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

    <!-- SCRIPT TEMA: TOGGLE DARK / LIGHT MODE -->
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