<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';
require_once __DIR__ . '/helper_telepon.php';

// Cek Login Siswa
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
skaju_jaga_mobile('mobile/index.php');

$UserID = (int) ($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'Siswa Skaju';
$hurufProfil = strtoupper(substr($username, 0, 1));

// Status nomor telepon untuk peringatan peminjaman.
$statusTelp = ambilStatusTelepon($conn, $UserID);

// Ambil Poin dan Peringkat Akurat lewat Helper
$dataRank = ambilPeringkatDanPoinSiswa($conn, $UserID);
$poinSiswa = $dataRank['poin'];
$peringkatSiswa = $dataRank['rank'];

// Statistik: Buku Sedang Dipinjam
$bukuDipinjam = 0;
$stmtPinjam = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total FROM peminjaman WHERE UserID = ? AND status_peminjaman = 'dipinjam'"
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

// Statistik: Total Riwayat Pinjam
$totalRiwayat = 0;
$stmtRiwayat = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total FROM peminjaman WHERE UserID = ?"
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

// Statistik: Kunjungan Menunggu
$kunjunganMenunggu = 0;
$stmtKunjungan = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total FROM kunjungan WHERE UserID = ? AND status = 'Menunggu'"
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

// Riwayat Peminjaman Terakhir
$transaksiTerakhir = [];
$stmtTransaksi = mysqli_prepare(
    $conn,
    "SELECT p.PeminjamanID, b.judul, p.tgl_pinjam, p.status_peminjaman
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

// Riwayat Log Poin Siswa Terakhir
$logPoinTerakhir = [];
$stmtLog = mysqli_prepare(
    $conn,
    "SELECT perubahan, keterangan, tgl_transaksi
     FROM log_poin
     WHERE UserID = ?
     ORDER BY LogID DESC
     LIMIT 5"
);
if ($stmtLog) {
    mysqli_stmt_bind_param($stmtLog, "i", $UserID);
    mysqli_stmt_execute($stmtLog);
    $resLog = mysqli_stmt_get_result($stmtLog);
    if ($resLog) {
        while ($rLog = mysqli_fetch_assoc($resLog)) {
            $logPoinTerakhir[] = $rLog;
        }
    }
    mysqli_stmt_close($stmtLog);
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa | Skaju Pustaka</title>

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
        --accent-orange: #EA580C;
        --accent-yellow: #F59E0B;
        --font-body: 'Inter', sans-serif;
        --font-display: 'Plus Jakarta Sans', sans-serif;
    }

    /* PALET MODE GELAP */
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

    .stat-card, .card-table, .shortcut-link, .date-badge {
        background: var(--card-bg) !important;
        border: 1px solid var(--line) !important;
        color: var(--ink) !important;
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }

    .stat-card:hover, .shortcut-link:hover {
        transform: translateY(-3px);
        border-color: #93C5FD !important;
        box-shadow: 0 12px 28px -8px rgba(23, 35, 60, 0.12) !important;
    }

    /* WARNA LABEL & JUDUL PADA SAAT DARK MODE (KUNING) */
    html.dark .dash-title,
    html.dark-mode .dash-title,
    html.dark .section-heading,
    html.dark-mode .section-heading,
    html.dark .stat-card-label,
    html.dark-mode .stat-card-label,
    html.dark table.data th,
    html.dark-mode table.data th,
    html.dark .footer-navy-heading,
    html.dark-mode .footer-navy-heading {
        color: #FBBF24 !important;
    }

    /* WARNA ANGKA DI DALAM KOTAK (BIRU) */
    .stat-number {
        color: #2563EB;
    }

    html.dark .stat-number,
    html.dark-mode .stat-number {
        color: #38BDF8 !important;
    }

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

    /* TABEL SAAT DARK MODE - MENGHILANGKAN BLOK PUTIH */
    .table-wrap {
        overflow-x: auto;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: transparent;
    }

    table.data {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
        background: transparent !important;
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
        color: #FBBF24 !important;
    }

    html.dark table.data td,
    html.dark-mode table.data td {
        background: #14233C !important;
        border-bottom-color: rgba(30, 58, 95, 0.6) !important;
        color: #E2E8F0 !important;
    }

    .empty-box-siswa {
        background: transparent !important;
        color: var(--muted) !important;
    }

    html.dark .empty-box-siswa,
    html.dark-mode .empty-box-siswa {
        background: #101B30 !important;
        color: #94A3B8 !important;
    }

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

    .status.kembali {
        background: rgba(22, 163, 74, 0.12);
        color: #15803D;
    }

    html.dark .status.dipinjam,
    html.dark-mode .status.dipinjam {
        background: rgba(56, 189, 248, 0.18);
        color: #7DD3FC;
    }

    html.dark .status.kembali,
    html.dark-mode .status.kembali {
        background: rgba(34, 197, 94, 0.18);
        color: #86EFAC;
    }

    .poin-badge-plus {
        background: rgba(22, 163, 74, 0.12);
        color: #15803D;
        font-weight: 800;
        padding: 3px 8px;
        border-radius: 6px;
    }

    .poin-badge-minus {
        background: rgba(220, 38, 38, 0.12);
        color: #DC2626;
        font-weight: 800;
        padding: 3px 8px;
        border-radius: 6px;
    }

    html.dark .poin-badge-plus,
    html.dark-mode .poin-badge-plus {
        background: rgba(34, 197, 94, 0.2);
        color: #86EFAC;
    }

    html.dark .poin-badge-minus,
    html.dark-mode .poin-badge-minus {
        background: rgba(239, 68, 68, 0.2);
        color: #FCA5A5;
    }
    </style>
</head>

<body>

    <?php
    $siswaNama = $username;
    $activePage = 'dashboard';
    require __DIR__ . '/navbar-siswa.php';
    ?>

    <main id="atas" class="container" style="flex:1; padding:32px 16px;">

        <div style="margin-bottom:24px; display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:14px;">
            <div>
                <h1 class="dash-title" style="font-family:var(--font-display); font-size:26px; font-weight:800; letter-spacing:-0.5px; margin:0 0 6px;">
                    Dashboard Siswa
                </h1>
                <p style="color:var(--muted); font-size:13px; margin:0;">
                    Ruang belajar dan informasi sirkulasi Perpustakaan Skaju.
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

        <?php if (VERIFIKASI_TELEPON_WAJIB && !$statusTelp['terverifikasi']): ?>
            <div role="alert" style="margin-bottom:20px; padding:14px 16px; border-radius:12px; background:#fef3c7; border:1px solid #fcd34d; color:#92400e; font-size:13px; line-height:1.6;">
                <strong>Peminjaman belum aktif.</strong>
                <?= $statusTelp['telepon'] === ''
                    ? 'Nomor telepon akunmu belum diisi. Hubungi pustakawan untuk melengkapinya.'
                    : 'Nomor telepon akunmu belum diverifikasi. Hubungi pustakawan untuk konfirmasi.'; ?>
                Setelah nomor terverifikasi, kamu bisa mengajukan peminjaman buku.
            </div>
        <?php endif; ?>

        <!-- Banner Sapaan -->
        <section class="student-welcome">
            <h2 style="font-family:var(--font-display); font-size:24px; font-weight:800; margin:0 0 8px; color:#FFFFFF;">
                Halo, <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>!
            </h2>
            <p style="font-size:13px; color:#E0F2FE; line-height:1.7; margin:0; max-width:650px;">
                Selamat datang di Perpustakaan Digital SMK Negeri 7 Batam. Pantau poin literasi dan transaksi bukumu di sini.
            </p>
        </section>

        <!-- KARTU STATISTIK -->
        <div class="stat-grid-mobile" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:18px; margin-bottom:28px;">

            <!-- 1. Buku Dipinjam -->
            <div class="stat-card" style="border-radius:18px; padding:22px; border-top:3px solid #2563EB;">
                <div class="stat-card-label" style="font-size:11px; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:0.5px;">
                    Buku Dipinjam
                </div>
                <div class="stat-number" style="font-family:var(--font-display); font-size:32px; font-weight:800; margin-top:8px;">
                    <?= $bukuDipinjam; ?>
                </div>
                <div style="font-size:12px; color:var(--muted); margin-top:4px;">Peminjaman aktif</div>
            </div>

            <!-- 2. Riwayat Peminjaman -->
            <div class="stat-card" style="border-radius:18px; padding:22px; border-top:3px solid #EA580C;">
                <div class="stat-card-label" style="font-size:11px; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:0.5px;">
                    Riwayat Peminjaman
                </div>
                <div class="stat-number" style="font-family:var(--font-display); font-size:32px; font-weight:800; margin-top:8px;">
                    <?= $totalRiwayat; ?>
                </div>
                <div style="font-size:12px; color:var(--muted); margin-top:4px;">Total peminjaman selesai</div>
            </div>

            <!-- 3. Kunjungan Menunggu -->
            <div class="stat-card" style="border-radius:18px; padding:22px; border-top:3px solid #0284C7;">
                <div class="stat-card-label" style="font-size:11px; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:0.5px;">
                    Kunjungan Menunggu
                </div>
                <div class="stat-number" style="font-family:var(--font-display); font-size:32px; font-weight:800; margin-top:8px;">
                    <?= $kunjunganMenunggu; ?>
                </div>
                <div style="font-size:12px; color:var(--muted); margin-top:4px;">Menunggu konfirmasi admin</div>
            </div>

            <!-- 4. Poin Literasi -->
            <div class="stat-card" style="border-radius:18px; padding:22px; border-top:3px solid #F59E0B;">
                <div class="stat-card-label" style="font-size:11px; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:0.5px;">
                    Poin Literasi
                </div>
                <div class="stat-number" style="font-family:var(--font-display); font-size:32px; font-weight:800; margin-top:8px;">
                    <?= $poinSiswa; ?> <span style="font-size:14px; font-weight:600; color:var(--muted);">pts</span>
                </div>
                <div style="font-size:12px; color:var(--muted); margin-top:4px;">
                    Peringkat #<?= $peringkatSiswa; ?> di Leaderboard
                </div>
            </div>

        </div>

        <!-- Tabel Riwayat Log Poin Terakhir -->
        <div class="card-table" style="border-radius:18px; padding:22px; margin-bottom:28px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                <h3 class="section-heading" style="font-family:var(--font-display); font-size:16px; font-weight:800; margin:0;">
                    Riwayat Perolehan Poin Terakhir
                </h3>
                <a href="leaderboard.php" class="card-link-action" style="font-size:12px; font-weight:700; color:var(--primary); text-decoration:none;">
                    Buka Leaderboard &rarr;
                </a>
            </div>

            <div class="table-wrap cards-mobile">
                <table class="data">
                    <thead>
                        <tr>
                            <th>Perubahan</th>
                            <th>Keterangan</th>
                            <th>Tanggal Transaksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logPoinTerakhir)): ?>
                            <tr>
                                <td colspan="3" class="empty-box-siswa" style="text-align:center; padding:28px 16px; font-size:13px;">
                                    Belum ada catatan perubahan poin. Poin awalmu adalah 3 poin.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logPoinTerakhir as $log): ?>
                                <tr>
                                    <td>
                                        <?php if ((int)$log['perubahan'] > 0): ?>
                                            <span class="poin-badge-plus">+<?= (int)$log['perubahan']; ?> Pts</span>
                                        <?php else: ?>
                                            <span class="poin-badge-minus"><?= (int)$log['perubahan']; ?> Pts</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($log['keterangan'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td style="color:var(--muted); font-size:12px;">
                                        <?= date('d M Y, H:i', strtotime($log['tgl_transaksi'])); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabel Peminjaman Terakhir -->
        <div class="card-table" style="border-radius:18px; padding:22px; margin-bottom:28px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                <h3 class="section-heading" style="font-family:var(--font-display); font-size:16px; font-weight:800; margin:0;">
                    Peminjaman Terakhir
                </h3>
                <a href="riwayat-peminjaman.php" class="card-link-action" style="font-size:12px; font-weight:700; color:var(--primary); text-decoration:none;">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="table-wrap cards-mobile">
                <table class="data">
                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
                            <th>Judul Buku</th>
                            <th>Tanggal Pinjam</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transaksiTerakhir)): ?>
                            <tr>
                                <td colspan="4" class="empty-box-siswa" style="text-align:center; padding:28px 16px; font-size:13px;">
                                    Belum ada transaksi peminjaman buku.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transaksiTerakhir as $trx): ?>
                                <tr>
                                    <td><strong>TRX-<?= str_pad((int)$trx['PeminjamanID'], 4, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td><?= htmlspecialchars($trx['judul'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?= date('d M Y', strtotime($trx['tgl_pinjam'])); ?></td>
                                    <td>
                                        <?php
                                        $statusTrxKey = strtolower((string)$trx['status_peminjaman']);
                                        $labelStatusTrx = [
                                            'pending'      => 'Menunggu',
                                            'menunggu'     => 'Menunggu',
                                            'dipinjam'     => 'Dipinjam',
                                            'kembali'      => 'Dikembalikan',
                                            'dikembalikan' => 'Dikembalikan',
                                            'ditolak'      => 'Ditolak',
                                            'hilang'       => 'Hilang / Rusak',
                                        ][$statusTrxKey] ?? ucfirst($statusTrxKey);
                                        ?>
                                        <span class="status <?= htmlspecialchars($statusTrxKey, ENT_QUOTES, 'UTF-8'); ?>">
                                            <?= htmlspecialchars($labelStatusTrx, ENT_QUOTES, 'UTF-8'); ?>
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

    <!-- FOOTER NAVY LENGKAP 3 KOLOM -->
    <footer class="site-footer site-footer-navy">
        <div class="container footer-navy-grid">
            <!-- Kolom 1: Profil Sekolah & Info Operasional -->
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

        <!-- Bagian Bottom Copyright & Tombol Kembali ke Atas -->
        <div class="container footer-navy-bottom">
            <div>
                <p class="footer-navy-title">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
                <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
            </div>
            <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
        </div>
    </footer>

    <!-- SCRIPT TEMA -->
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