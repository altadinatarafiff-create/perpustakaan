<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/leaderboard.php');

// Cek status login
$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'Pengguna';
$siswaNama = $username;

if (!function_exists('skaju_leaderboard_aman')) {
    function skaju_leaderboard_aman($data) {
        return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

// 1. Ambil data peringkat seluruh siswa (Menggunakan kolom role)
$sqlLeaderboard = "
    SELECT 
        u.UserID,
        u.nama,
        u.kelas,
        COALESCE(u.poin, 0) AS total_poin,
        COUNT(CASE WHEN p.status_peminjaman = 'kembali' THEN 1 END) AS total_baca
    FROM user u
    LEFT JOIN peminjaman p ON u.UserID = p.UserID
    WHERE LOWER(u.role) = 'siswa'
    GROUP BY u.UserID, u.nama, u.kelas, u.poin
    ORDER BY total_poin DESC, total_baca DESC, u.nama ASC
";

$resLeaderboard = mysqli_query($conn, $sqlLeaderboard);
$semuaSiswa = [];
if ($resLeaderboard) {
    while ($row = mysqli_fetch_assoc($resLeaderboard)) {
        $semuaSiswa[] = $row;
    }
}

// 2. Tentukan posisi rank siswa yang login (jika siswa)
$posisiSaya = '-';
$poinSaya = 0;
$bacaSaya = 0;

if ($role === 'siswa') {
    foreach ($semuaSiswa as $index => $s) {
        if ((int)$s['UserID'] === $userID) {
            $posisiSaya = $index + 1;
            $poinSaya = (int)$s['total_poin'];
            $bacaSaya = (int)$s['total_baca'];
            break;
        }
    }
}

// Top 3 untuk tampilan podium
$top1 = $semuaSiswa[0] ?? null;
$top2 = $semuaSiswa[1] ?? null;
$top3 = $semuaSiswa[2] ?? null;
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard Literasi | Skaju Pustaka</title>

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
            --gold: #D97706;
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
            --gold: #FBBF24;
        }

        body {
            margin: 0;
            background: var(--bg-body) !important;
            color: var(--ink) !important;
            font-family: var(--font-body);
            transition: background-color 0.3s ease, color 0.3s ease;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .leaderboard-hero {
            text-align: center;
            padding: 34px 16px 20px;
        }

        .leaderboard-hero h1 {
            font-family: var(--font-display);
            font-size: 30px;
            font-weight: 800;
            margin: 0 0 8px;
            color: var(--ink);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        html.dark .leaderboard-hero h1,
        html.dark-mode .leaderboard-hero h1,
        html.dark .footer-navy-heading,
        html.dark-mode .footer-navy-heading {
            color: var(--gold) !important;
        }

        /* BANNER RINGKASAN */
        .my-rank-banner {
            background: linear-gradient(135deg, #0284c7 0%, #2563eb 100%);
            border-radius: 16px;
            padding: 18px 24px;
            color: #FFFFFF;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 10px auto 36px;
            max-width: 860px;
            box-shadow: 0 10px 25px -5px rgba(37, 99, 235, 0.35);
        }

        .admin-monitor-banner {
            background: linear-gradient(135deg, #1e3a5f 0%, #0f172a 100%);
            border: 1px solid #334155;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.35);
        }

        /* PODIUM 3 BESAR */
        .podium-wrap {
            display: flex;
            justify-content: center;
            align-items: flex-end;
            gap: 16px;
            margin: 0 auto 40px;
            max-width: 860px;
            padding: 0 12px;
        }

        .podium-box {
            background: var(--card-bg);
            border: 1px solid var(--line);
            border-radius: 18px 18px 14px 14px;
            padding: 24px 14px 20px;
            text-align: center;
            flex: 1;
            box-shadow: 0 8px 24px -6px rgba(15, 23, 42, 0.08);
            position: relative;
        }

        .podium-badge {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            margin: -48px auto 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 15px;
            border: 3px solid var(--card-bg);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .podium-1 {
            order: 2;
            padding-bottom: 34px;
            border-top: 4px solid #F59E0B;
        }

        .podium-1 .podium-badge {
            background: #F59E0B;
            color: #FFFFFF;
            width: 58px;
            height: 58px;
            font-size: 18px;
            margin-top: -55px;
        }

        .podium-2 {
            order: 1;
            border-top: 4px solid #94A3B8;
        }

        .podium-2 .podium-badge {
            background: #94A3B8;
            color: #FFFFFF;
        }

        .podium-3 {
            order: 3;
            border-top: 4px solid #D97706;
        }

        .podium-3 .podium-badge {
            background: #D97706;
            color: #FFFFFF;
        }

        .podium-name {
            display: block;
            font-size: 14px;
            margin-bottom: 2px;
        }

        .podium-class {
            font-size: 11px;
            color: var(--muted);
        }

        .podium-points {
            margin-top: 12px;
            font-weight: 800;
            font-size: 18px;
        }

        .podium-points span {
            font-size: 12px;
            font-weight: 600;
        }

        .podium-books {
            font-size: 11px;
            color: var(--muted);
            margin-top: 2px;
        }

        .podium-1 .podium-name { font-size: 15px; }
        .podium-1 .podium-points { font-size: 22px; }
        .podium-1 .podium-points span { font-size: 13px; }

        /* TABEL PERINGKAT */
        .rank-card {
            background: var(--card-bg);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 24px;
            margin: 0 auto 50px;
            max-width: 860px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.04);
        }

        table.rank-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        table.rank-table th {
            padding: 14px 16px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 800;
            letter-spacing: 0.5px;
            color: var(--muted);
            border-bottom: 1px solid var(--line);
        }

        html.dark table.rank-table th,
        html.dark-mode table.rank-table th {
            color: var(--gold) !important;
        }

        table.rank-table td {
            padding: 15px 16px;
            border-bottom: 1px solid var(--line);
            color: var(--ink);
        }

        table.rank-table tr:last-child td {
            border-bottom: 0;
        }

        .rank-scroll {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .podium-box > div {
            overflow-wrap: anywhere;
        }

        .rank-pill {
            padding: 4px 10px;
            border-radius: 8px;
            font-weight: 800;
            font-size: 12px;
            display: inline-block;
            background: rgba(15, 23, 42, 0.05);
            color: var(--ink);
        }

        html.dark .rank-pill,
        html.dark-mode .rank-pill {
            background: #1E3A5F;
            color: #E2E8F0;
        }

        @media (max-width: 650px) {
            .leaderboard-hero {
                padding: 18px 4px 12px;
            }

            .leaderboard-hero h1 {
                font-size: 23px;
                gap: 8px;
            }

            .leaderboard-hero h1 svg {
                width: 22px;
                height: 22px;
            }

            .leaderboard-hero p {
                font-size: 12px !important;
            }

            .my-rank-banner {
                padding: 12px 14px;
                margin: 6px auto 18px;
                border-radius: 14px;
            }

            .my-rank-banner strong {
                font-size: 13px !important;
            }

            .my-rank-banner small {
                font-size: 11px !important;
            }

            /* Podium tetap berbentuk podium: 2 - 1 - 3, juara 1 paling tinggi. */
            .podium-wrap {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                align-items: end;
                gap: 8px;
                padding: 20px 0 0;
                margin: 0 auto 22px;
            }

            .podium-box {
                padding: 18px 8px 12px;
                border-radius: 14px 14px 10px 10px;
            }

            .podium-1 {
                grid-column: 2;
                grid-row: 1;
                padding-bottom: 20px;
            }

            .podium-2 {
                grid-column: 1;
                grid-row: 1;
            }

            .podium-3 {
                grid-column: 3;
                grid-row: 1;
            }

            .podium-badge {
                width: 30px;
                height: 30px;
                font-size: 11px;
                margin: -30px auto 6px;
                border-width: 2px;
            }

            .podium-1 .podium-badge {
                width: 38px;
                height: 38px;
                font-size: 12px;
                margin-top: -37px;
            }

            .podium-name {
                font-size: 12px;
                line-height: 1.25;
                overflow-wrap: anywhere;
            }

            .podium-1 .podium-name {
                font-size: 13px;
            }

            .podium-class {
                font-size: 9.5px;
            }

            .podium-points {
                margin-top: 6px;
                font-size: 15px;
                line-height: 1.15;
                overflow-wrap: anywhere;
            }

            .podium-1 .podium-points {
                font-size: 17px;
            }

            .podium-points span {
                font-size: 9.5px;
            }

            .podium-books {
                font-size: 9px;
                line-height: 1.25;
                margin-top: 1px;
            }

            .rank-card {
                padding: 14px;
                border-radius: 14px;
                margin-bottom: 32px;
            }

            .rank-card h3 {
                font-size: 14px !important;
                margin-bottom: 10px !important;
            }

            /* Tabel klasemen menjadi kartu: poin tetap terlihat tanpa scroll. */
            .rank-scroll { overflow: visible; }

            table.rank-table {
                display: block;
                width: 100%;
            }

            table.rank-table thead { display: none; }
            table.rank-table tbody { display: block; }

            table.rank-table tr {
                display: grid;
                grid-template-columns: auto minmax(0, 1fr) auto;
                grid-template-areas:
                    "rank name points"
                    "rank class points"
                    "rank books points";
                align-items: center;
                column-gap: 12px;
                padding: 9px 0;
                border-bottom: 1px solid var(--line);
            }

            table.rank-table tr:last-child { border-bottom: 0; }

            table.rank-table td {
                display: block;
                padding: 0 !important;
                border: 0 !important;
                text-align: left !important;
                background: transparent !important;
            }

            table.rank-table td:nth-child(1) { grid-area: rank; }
            table.rank-table td:nth-child(2) {
                grid-area: name;
                font-weight: 700;
                overflow-wrap: anywhere;
            }
            table.rank-table td:nth-child(3) {
                grid-area: class;
                font-size: 12px;
                color: var(--muted);
            }
            table.rank-table td:nth-child(4) {
                grid-area: books;
                font-size: 12px;
                color: var(--muted);
            }
            table.rank-table td:nth-child(4)::before {
                content: "Buku selesai: ";
            }
            table.rank-table td:nth-child(5) {
                grid-area: points;
                text-align: right !important;
                white-space: nowrap;
                font-size: 13px;
            }
            table.rank-table td[colspan] {
                grid-column: 1 / -1;
                grid-row: 1;
                text-align: center !important;
            }
        }
    </style>
</head>
<body>

    <?php 
    $activePage = 'leaderboard';
    if ($role === 'admin') {
        require __DIR__ . '/navbar-admin.php';
    } else {
        require __DIR__ . '/navbar-siswa.php';
    }
    ?>

    <main class="container" id="atas" style="flex:1; padding-top:10px; padding-bottom:50px;">

        <div class="leaderboard-hero">
            <h1>
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                    <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                    <path d="M4 22h16"></path>
                    <path d="M10 14.66V17c0 .55-.45 1-1 1H7"></path>
                    <path d="M14 14.66V17c0 .55.45 1 1 1h2"></path>
                    <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                </svg>
                <span>Leaderboard Literasi</span>
            </h1>
            <p style="color:var(--muted); font-size:13px; max-width:560px; margin:0 auto; line-height:1.6;">
                Daftar perolehan poin membaca dan kedisiplinan pengembalian buku siswa SMK Negeri 7 Batam.
            </p>
        </div>

        <!-- STATUS PERINGKAT (SISWA) / MONITORING (ADMIN) -->
        <?php if ($role === 'siswa'): ?>
            <div class="my-rank-banner">
                <div>
                    <strong style="display:block; font-size:15px; margin-bottom:2px;">Status Peringkat Kamu</strong>
                    <small style="opacity:0.9; font-size:12px;">Total <?= $bacaSaya; ?> buku telah diselesaikan</small>
                </div>
                <div style="text-align:right;">
                    <span style="display:inline-block; background:rgba(255,255,255,0.22); padding:5px 14px; border-radius:99px; font-weight:800; font-size:13px;">
                        Rank #<?= $posisiSaya; ?>
                    </span>
                    <div style="font-weight:700; font-size:13px; margin-top:4px;">
                        <?= $poinSaya; ?> Poin
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="my-rank-banner admin-monitor-banner">
                <div>
                    <strong style="display:block; font-size:15px; margin-bottom:2px;">Panel Pemantau Literasi</strong>
                    <small style="opacity:0.9; font-size:12px;">Mode Administrator: Memantau keaktifan dan capaian seluruh siswa SMK Negeri 7 Batam.</small>
                </div>
                <div style="text-align:right;">
                    <span style="display:inline-block; background:rgba(56, 189, 248, 0.2); color:#38bdf8; padding:5px 14px; border-radius:99px; font-weight:800; font-size:12px;">
                        <?= count($semuaSiswa); ?> Siswa Terdaftar
                    </span>
                </div>
            </div>
        <?php endif; ?>

        <!-- PODIUM 3 BESAR -->
        <?php if (!empty($semuaSiswa)): ?>
        <div class="podium-wrap">
            
            <!-- JUARA 2 -->
            <?php if ($top2): ?>
            <div class="podium-box podium-2">
                <div class="podium-badge">2nd</div>
                <strong class="podium-name"><?= skaju_leaderboard_aman($top2['nama']); ?></strong>
                <span class="podium-class"><?= skaju_leaderboard_aman($top2['kelas']); ?></span>
                <div class="podium-points" style="color:#94A3B8;">
                    <?= (int)$top2['total_poin']; ?> <span>pts</span>
                </div>
                <div class="podium-books">
                    <?= (int)$top2['total_baca']; ?> buku selesai
                </div>
            </div>
            <?php endif; ?>

            <!-- JUARA 1 -->
            <?php if ($top1): ?>
            <div class="podium-box podium-1">
                <div class="podium-badge">1st</div>
                <strong class="podium-name" style="color:var(--gold);"><?= skaju_leaderboard_aman($top1['nama']); ?></strong>
                <span class="podium-class"><?= skaju_leaderboard_aman($top1['kelas']); ?></span>
                <div class="podium-points" style="color:#F59E0B;">
                    <?= (int)$top1['total_poin']; ?> <span>pts</span>
                </div>
                <div class="podium-books">
                    <?= (int)$top1['total_baca']; ?> buku selesai
                </div>
            </div>
            <?php endif; ?>

            <!-- JUARA 3 -->
            <?php if ($top3): ?>
            <div class="podium-box podium-3">
                <div class="podium-badge">3rd</div>
                <strong class="podium-name"><?= skaju_leaderboard_aman($top3['nama']); ?></strong>
                <span class="podium-class"><?= skaju_leaderboard_aman($top3['kelas']); ?></span>
                <div class="podium-points" style="color:#D97706;">
                    <?= (int)$top3['total_poin']; ?> <span>pts</span>
                </div>
                <div class="podium-books">
                    <?= (int)$top3['total_baca']; ?> buku selesai
                </div>
            </div>
            <?php endif; ?>

        </div>
        <?php endif; ?>

        <!-- TABEL KLASEMEN -->
        <div class="rank-card">
            <h3 style="margin:0 0 16px; font-size:16px; font-weight:800;">Klasemen Seluruh Siswa</h3>
            <div class="rank-scroll">
                <table class="rank-table">
                    <thead>
                        <tr>
                            <th style="width:75px;">Rank</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th style="text-align:center;">Buku Selesai</th>
                            <th style="text-align:right;">Total Poin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($semuaSiswa)): ?>
                            <tr>
                                <td colspan="5" style="text-align:center; padding:30px; color:var(--muted);">
                                    Belum ada data aktivitas siswa.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($semuaSiswa as $idx => $s): ?>
                                <?php $isMe = ($role === 'siswa' && (int)$s['UserID'] === $userID); ?>
                                <tr style="<?= $isMe ? 'background:rgba(37,99,235,0.08); font-weight:700;' : ''; ?>">
                                    <td>
                                        <span class="rank-pill">#<?= $idx + 1; ?></span>
                                    </td>
                                    <td>
                                        <?= skaju_leaderboard_aman($s['nama']); ?>
                                        <?= $isMe ? '<span style="color:#2563EB; font-size:11px; margin-left:6px;">(Kamu)</span>' : ''; ?>
                                    </td>
                                    <td style="color:var(--muted);">
                                        <?= skaju_leaderboard_aman($s['kelas'] ?? '-'); ?>
                                    </td>
                                    <td style="text-align:center; color:var(--muted);">
                                        <?= (int)$s['total_baca']; ?>
                                    </td>
                                    <td style="text-align:right; font-weight:800; color:var(--gold);">
                                        <?= (int)$s['total_poin']; ?> pts
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <!-- FOOTER NAVY LENGKAP 3 KOLOM SESUAI DESAIN -->
    <footer class="site-footer site-footer-navy">
        <div class="container footer-navy-grid">
            <!-- Kolom 1: Profil Sekolah & Jam Operasional -->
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
                        <a href="kunjungan-siswa.php" class="footer-navy-link">Jadwal kunjungan kelas</a>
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

        <!-- Baris Bawah Copyright & Tombol Kembali ke Atas -->
        <div class="container footer-navy-bottom" style="margin-top:35px; padding:20px 0;">
            <div>
                <p class="footer-navy-title">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
                <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
            </div>
            <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
        </div>
    </footer>

    <!-- SCRIPT MODE GELAP -->
    <script>
        function updateThemeIcons(isDark) {
            const sunIcon = document.getElementById('sunIcon');
            const moonIcon = document.getElementById('moonIcon');
            if (!sunIcon || !moonIcon) return;
            sunIcon.style.display = isDark ? 'block' : 'none';
            moonIcon.style.display = isDark ? 'none' : 'block';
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