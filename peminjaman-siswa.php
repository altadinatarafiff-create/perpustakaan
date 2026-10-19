<?php
session_start();
require_once __DIR__ . '/koneksi.php';

/* =========================================
   CEK LOGIN SISWA
========================================= */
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
$siswaNama = $username;
$activePage = 'peminjaman';

$daftarPeminjaman = [];
$pesanError = '';

/* =========================================
   AMBIL DATA PEMINJAMAN SISWA
========================================= */
$stmt = mysqli_prepare(
    $conn,
    "SELECT
        p.PeminjamanID,
        p.BukuID,
        b.judul,
        p.tgl_pinjam,
        p.tgl_jatuh_tempo,
        (SELECT COUNT(*) FROM permintaan_pengembalian rp WHERE rp.PeminjamanID = p.PeminjamanID AND rp.status = 'pending') AS ajuan_kembali,
        p.status_peminjaman
     FROM peminjaman p
     INNER JOIN buku b ON p.BukuID = b.BukuID
     WHERE p.UserID = ?
     ORDER BY p.PeminjamanID DESC"
);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $UserID);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($hasil)) {
        $daftarPeminjaman[] = $row;
    }

    mysqli_stmt_close($stmt);
} else {
    $pesanError = 'Data peminjaman belum dapat dimuat.';
}

/* =========================================
   HITUNG RINGKASAN
========================================= */
$totalPeminjaman = count($daftarPeminjaman);
$totalAktif = 0;
$totalSelesai = 0;
$totalMenunggu = 0;

foreach ($daftarPeminjaman as $pinjam) {
    $status = strtolower($pinjam['status_peminjaman']);

    if ($status === 'dipinjam') {
        $totalAktif++;
    } elseif ($status === 'kembali' || $status === 'dikembalikan') {
        $totalSelesai++;
    } elseif ($status === 'menunggu' || $status === 'pending') {
        $totalMenunggu++;
    }
}

function e($nilai) {
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}
$flashPerpanjangan = $_SESSION['flash_perpanjangan'] ?? null;
unset($_SESSION['flash_perpanjangan']);
$flashPengembalian = $_SESSION['flash_pengembalian'] ?? null;
unset($_SESSION['flash_pengembalian']);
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
        rel="stylesheet">

    <link rel="stylesheet" href="style-skaju-murni.css">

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
            transition: background-color .3s ease, color .3s ease;
            margin: 0;
        }

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 28px;
        }

        .page-heading h1 {
            font-family: var(--font-display);
            font-size: clamp(24px, 4vw, 30px);
            font-weight: 800;
            letter-spacing: -.7px;
            color: var(--ink);
            margin: 0 0 6px;
        }

        /* WARNA KUNING EMAS PADA KALIMAT SAAT DARK MODE */
        html.dark .page-heading h1,
        html.dark-mode .page-heading h1,
        html.dark .panel-heading h2,
        html.dark-mode .panel-heading h2,
        html.dark .stat-box small,
        html.dark-mode .stat-box small,
        html.dark th,
        html.dark-mode th {
            color: #FBBF24 !important;
        }

        .page-heading p {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.7;
            margin: 0;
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

        .intro-card {
            position: relative;
            overflow: hidden;
            padding: 28px 32px;
            border-radius: 20px;
            margin-bottom: 28px;
            color: #FFFFFF !important;
            background: linear-gradient(135deg, #0369a1 0%, #0284c7 50%, #2563eb 100%) !important;
            box-shadow: 0 14px 34px -10px rgba(2, 132, 199, 0.40);
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        .intro-card h2 {
            color: #FFFFFF !important;
            font-family: var(--font-display);
            font-size: 24px;
            font-weight: 800;
            margin: 0 0 8px;
        }

        .intro-card p {
            color: #E0F2FE !important;
            font-size: 13px;
            line-height: 1.7;
            max-width: 650px;
            margin: 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .stat-box {
            padding: 22px;
            border-radius: 18px;
            border: 1px solid var(--line) !important;
            background: var(--card-bg) !important;
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }

        .stat-box:nth-child(1) { border-top: 3px solid #2563EB !important; }
        .stat-box:nth-child(2) { border-top: 3px solid #EA580C !important; }
        .stat-box:nth-child(3) { border-top: 3px solid #0284C7 !important; }

        .stat-box:hover {
            transform: translateY(-3px);
            border-color: #93C5FD !important;
            box-shadow: 0 12px 28px -8px rgba(23, 35, 60, 0.12) !important;
        }

        .stat-box small {
            display: block;
            color: var(--muted);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        /* WARNA ANGKA DI DALAM KOTAK (BIRU) */
        .stat-box strong {
            display: block;
            font-family: var(--font-display);
            font-size: 32px;
            margin-top: 8px;
            font-weight: 800;
            color: #2563EB;
        }

        html.dark .stat-box strong,
        html.dark-mode .stat-box strong {
            color: #38BDF8 !important;
        }

        .panel {
            background: var(--card-bg) !important;
            border: 1px solid var(--line) !important;
            border-radius: 18px;
            padding: 24px;
            margin-bottom: 28px;
        }

        .panel-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
        }

        .panel-heading h2 {
            font-family: var(--font-display);
            font-size: 16px;
            font-weight: 800;
            color: var(--ink);
            margin: 0;
        }

        .panel-heading p {
            color: var(--muted);
            font-size: 12px;
            margin-top: 4px;
        }

        .table-wrap {
            overflow-x: auto;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: transparent;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            min-width: 620px;
            background: transparent !important;
        }

        th {
            padding: 14px 18px;
            text-align: left;
            font-size: 11px;
            letter-spacing: .5px;
            text-transform: uppercase;
            font-weight: 700;
            color: var(--muted);
            background: rgba(15, 23, 42, 0.04);
            border-bottom: 1px solid var(--line);
        }

        td {
            padding: 14px 18px;
            font-size: 13px;
            color: var(--ink);
            border-bottom: 1px solid var(--line);
            background: transparent !important;
        }

        html.dark .table-wrap,
        html.dark-mode .table-wrap {
            background: #101B30 !important;
            border-color: #1E3A5F !important;
        }

        html.dark th,
        html.dark-mode th {
            background: #0B132B !important;
            border-bottom-color: #1E3A5F !important;
        }

        html.dark td,
        html.dark-mode td {
            background: #14233C !important;
            border-bottom-color: rgba(30, 58, 95, 0.6) !important;
            color: #E2E8F0 !important;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover td {
            background: rgba(37, 99, 235, .04) !important;
        }

        html.dark tbody tr:hover td,
        html.dark-mode tbody tr:hover td {
            background: #1B2E4F !important;
        }

        .book-title {
            font-weight: 700;
            font-size: 13px;
        }

        .transaction-id {
            font-weight: 700;
            color: var(--primary);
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
            white-space: nowrap;
        }

        .status.dipinjam {
            background: rgba(37, 99, 235, 0.12);
            color: #1D4ED8;
        }

        .status.kembali,
        .status.dikembalikan {
            background: rgba(22, 163, 74, 0.12);
            color: #15803D;
        }

        .status.menunggu,
        .status.pending {
            background: rgba(245, 158, 11, 0.12);
            color: #B45309;
        }

        .status.ditolak {
            background: rgba(220, 38, 38, 0.12);
            color: #B91C1C;
        }

        html.dark .status.dipinjam,
        html.dark-mode .status.dipinjam {
            background: rgba(56, 189, 248, 0.18);
            color: #7DD3FC;
        }

        html.dark .status.kembali,
        html.dark.dark-mode .status.kembali,
        html.dark .status.dikembalikan,
        html.dark-mode .status.dikembalikan {
            background: rgba(34, 197, 94, 0.18);
            color: #86EFAC;
        }

        html.dark .status.menunggu,
        html.dark-mode .status.menunggu,
        html.dark .status.pending,
        html.dark-mode .status.pending {
            background: rgba(251, 191, 36, 0.18);
            color: #FDE68A;
        }

        html.dark .status.ditolak,
        html.dark-mode .status.ditolak {
            background: rgba(239, 68, 68, 0.18);
            color: #FCA5A5;
        }

        .extension-btn {
            border: 0;
            border-radius: 8px;
            padding: 7px 12px;
            background: #2563eb;
            color: #fff;
            font: 600 11px var(--font-body);
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.2s;
        }

        .extension-btn:hover {
            background: #1d4ed8;
        }

        .return-btn {
            border: 0;
            border-radius: 8px;
            padding: 7px 12px;
            background: #16845b;
            color: #fff;
            font: 600 11px var(--font-body);
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.2s;
        }

        .return-btn:hover {
            background: #116b49;
        }

        .loan-wait {
            display: inline-block;
            font-size: 11px;
            font-weight: 600;
            color: #b45309;
            white-space: nowrap;
        }

        .empty-state {
            text-align: center;
            padding: 48px 20px !important;
            background: transparent !important;
        }

        .empty-icon {
            width: 58px;
            height: 58px;
            margin: 0 auto 14px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(37, 99, 235, .09);
            color: #2563EB;
        }

        html.dark .empty-icon,
        html.dark-mode .empty-icon {
            background: #101B30;
            color: #38BDF8;
        }

        .empty-state h3 {
            font-family: var(--font-display);
            font-size: 16px;
            margin-bottom: 8px;
            color: var(--ink);
            font-weight: 700;
        }

        .empty-state p {
            font-size: 13px;
            line-height: 1.7;
            color: var(--muted);
            margin: 0;
        }

        @media (max-width: 700px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .stat-box {
                padding: 18px;
            }

            .panel {
                padding: 16px;
            }

            .intro-card {
                padding: 22px;
            }
        }
    </style>
</head>

<body>

    <?php require __DIR__ . '/Navbar-siswa.php'; ?>

    <main id="atas" class="container" style="flex:1; padding:32px 16px;">

        <div class="page-heading">
            <div>
                <h1>Peminjaman Saya</h1>
                <p>
                    Pantau buku yang sedang kamu pinjam dan status
                    transaksi peminjamanmu.
                </p>
            </div>

            <!-- BADGE TANGGAL DENGAN ICON SVG BERSIH -->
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

        <?php if ($flashPerpanjangan): ?>
            <div style="margin-bottom:18px;padding:13px 16px;border-radius:10px;background:<?= !empty($flashPerpanjangan['berhasil']) ? '#dcfce7' : '#fee2e2' ?>;color:<?= !empty($flashPerpanjangan['berhasil']) ? '#166534' : '#991b1b' ?>;">
                <?= e($flashPerpanjangan['pesan'] ?? ''); ?>
            </div>
        <?php endif; ?>

        <?php if ($flashPengembalian): ?>
            <div style="margin-bottom:18px;padding:13px 16px;border-radius:10px;background:<?= !empty($flashPengembalian['berhasil']) ? '#dcfce7' : '#fee2e2' ?>;color:<?= !empty($flashPengembalian['berhasil']) ? '#166534' : '#991b1b' ?>;">
                <?= e($flashPengembalian['pesan'] ?? ''); ?>
            </div>
        <?php endif; ?>

        <!-- INTRO CARD -->
        <section class="intro-card">
            <h2>Halo, <?= e($username); ?>!</h2>
            <p>
                Semua informasi peminjamanmu ada di sini.
                Periksa status transaksi secara berkala dan
                pastikan buku dikembalikan sesuai ketentuan perpustakaan.
            </p>
        </section>

        <!-- KARTU STATISTIK -->
        <section class="stats-grid">
            <div class="stat-box">
                <small>Total Transaksi</small>
                <strong><?= $totalPeminjaman; ?></strong>
            </div>

            <div class="stat-box">
                <small>Sedang Dipinjam</small>
                <strong><?= $totalAktif; ?></strong>
            </div>

            <div class="stat-box">
                <small>Menunggu Proses</small>
                <strong><?= $totalMenunggu; ?></strong>
            </div>
        </section>

        <!-- PANEL TABEL TRANSAKSI -->
        <section class="panel">

            <div class="panel-heading">
                <div>
                    <h2>Daftar Peminjaman</h2>
                    <p>Daftar transaksi yang tercatat atas akunmu.</p>
                </div>
            </div>

            <?php if ($pesanError !== ''): ?>

                <p style="color:var(--muted);"><?= e($pesanError); ?></p>

            <?php elseif (empty($daftarPeminjaman)): ?>

                <div class="empty-state">
                    <div class="empty-icon">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                    </div>
                    <h3>Belum Ada Peminjaman</h3>
                    <p>
                        Kamu belum memiliki transaksi peminjaman.
                        Jika sudah meminjam buku, data akan muncul
                        di halaman ini setelah tercatat di sistem.
                    </p>
                </div>

            <?php else: ?>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID Transaksi</th>
                                <th>Judul Buku</th>
                                <th>Tanggal Pinjam</th>
                                <th>Batas Pengembalian</th>
                                <th>Status</th>
                                <th>Perpanjangan</th>
                                <th>Pengembalian</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($daftarPeminjaman as $pinjam): ?>
                                <?php
                                $statusAsli = strtolower(
                                    trim($pinjam['status_peminjaman'])
                                );

                                $kelasStatus = preg_replace(
                                    '/[^a-z0-9_-]/',
                                    '',
                                    $statusAsli
                                );
                                ?>

                                <tr>
                                    <td>
                                        <span class="transaction-id">
                                            TRX-<?= str_pad(
                                                (string) $pinjam['PeminjamanID'],
                                                4,
                                                '0',
                                                STR_PAD_LEFT
                                            ); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="book-title">
                                            <?= e($pinjam['judul']); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= e(date('d-m-Y', strtotime($pinjam['tgl_pinjam']))); ?>
                                    </td>

                                    <td>
                                        <?= !empty($pinjam['tgl_jatuh_tempo']) ? e(date('d-m-Y', strtotime($pinjam['tgl_jatuh_tempo']))) : '-'; ?>
                                    </td>

                                    <td>
                                        <span class="status <?= e($kelasStatus); ?>">
                                            <?= e(ucfirst($statusAsli)); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($statusAsli === 'dipinjam'): ?>
                                            <form action="minta-perpanjangan.php" method="post" onsubmit="return confirm('Ajukan perpanjangan waktu pengembalian buku ini?');">
                                                <input type="hidden" name="peminjaman_id" value="<?= (int)$pinjam['PeminjamanID']; ?>">
                                                <button type="submit" class="extension-btn">Ajukan perpanjangan</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color:var(--muted); font-size:12px;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($statusAsli === 'dipinjam'): ?>
                                            <?php if ((int)($pinjam['ajuan_kembali'] ?? 0) > 0): ?>
                                                <span class="loan-wait">Menunggu konfirmasi admin</span>
                                            <?php else: ?>
                                                <form action="minta-pengembalian.php" method="post" onsubmit="return confirm('Ajukan pengembalian buku ini? Serahkan buku fisiknya ke perpustakaan supaya admin bisa konfirmasi.');">
                                                    <input type="hidden" name="peminjaman_id" value="<?= (int)$pinjam['PeminjamanID']; ?>">
                                                    <button type="submit" class="return-btn">Ajukan pengembalian</button>
                                                </form>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color:var(--muted); font-size:12px;">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>

        </section>

    </main>

    <!-- FOOTER NAVY LENGKAP -->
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
                <p class="footer-navy-title">Perpustakaan Skaju, Platform Digital SMK Negeri 7 Batam</p>
                <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
            </div>
            <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
        </div>
    </footer>

    <!-- SCRIPT TEMA: MEMPERBAIKI TOGGLE DARK / LIGHT MODE -->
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