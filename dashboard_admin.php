<?php
session_start();
require_once __DIR__ . '/koneksi.php';

// Cek autentikasi admin (buka komentar di bawah jika ingin wajib login)
/*
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['level'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit;
}
*/

$username = $_SESSION['username'] ?? 'Admin Skaju';
$hurufProfil = strtoupper(substr($username, 0, 1));

// Ambil data statistik riil dari database
$totalBuku = 0;
$resBuku = mysqli_query($conn, "SELECT COUNT(*) as total FROM buku");
if ($resBuku) {
    $totalBuku = (int)mysqli_fetch_assoc($resBuku)['total'];
}

$totalAnggota = 0;
$resAnggota = mysqli_query($conn, "SELECT COUNT(*) as total FROM user WHERE role = 'siswa'");
if ($resAnggota) {
    $totalAnggota = (int)mysqli_fetch_assoc($resAnggota)['total'];
}

$peminjamanAktif = 0;
$resPinjam = mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status_peminjaman = 'dipinjam'");
if ($resPinjam) {
    $peminjamanAktif = (int)mysqli_fetch_assoc($resPinjam)['total'];
}

$kunjunganMenunggu = 0;
$resKunjung = mysqli_query($conn, "SELECT COUNT(*) as total FROM kunjungan WHERE status = 'Menunggu'");
if ($resKunjung) {
    $kunjunganMenunggu = (int)mysqli_fetch_assoc($resKunjung)['total'];
}

// Ambil data transaksi terakhir dari database
$transaksiTerakhir = [];
$resTrx = mysqli_query($conn, "SELECT p.PeminjamanID, u.nama as nama_user, b.judul, p.tgl_pinjam, p.status_peminjaman FROM peminjaman p JOIN user u ON p.UserID = u.UserID JOIN buku b ON p.BukuID = b.BukuID ORDER BY p.PeminjamanID DESC LIMIT 5");
if ($resTrx) {
    while ($row = mysqli_fetch_assoc($resTrx)) {
        $transaksiTerakhir[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | Perpustakaan Skaju</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS Kustom Skaju Murni -->
    <link rel="stylesheet" href="style-skaju-murni.css">
    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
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
            --yellow-accent: #facc15;
        }

        .dark {
            --bg-body: #0f172a;
            --card-bg: #1e293b;
            --ink: #f1f5f9;
            --muted: #94a3b8;
            --line: #334155;
            --yellow-accent: #facc15;
        }

        body {
            background: var(--bg-body) !important;
            color: var(--ink) !important;
            font-family: var(--font-body);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .site-header {
            background: rgba(255, 255, 255, 0.9) !important;
            border-bottom: 1px solid var(--line) !important;
        }
        .dark .site-header {
            background: rgba(30, 41, 59, 0.9) !important;
        }

        /* Navigasi & Menu Aktif */
        .main-nav a {
            padding: 6px 12px;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        .main-nav a:hover {
            color: #2563eb;
            background: rgba(37, 99, 235, 0.08);
        }
        .dark .main-nav a:hover {
            color: var(--yellow-accent) !important;
            background: rgba(250, 204, 21, 0.1) !important;
        }
        .main-nav a.active, .main-nav a[aria-current="page"] {
            color: #2563eb;
            background: rgba(37, 99, 235, 0.1);
            font-weight: 700;
        }
        .dark .main-nav a.active, .dark .main-nav a[aria-current="page"] {
            color: var(--yellow-accent) !important;
            background: rgba(250, 204, 21, 0.15) !important;
        }

        /* KHUSUS MODE GELAP: Tulisan Utama, Kartu Statistik, dan Header Tabel Jadi Kuning */
        .dark h1,
        .dark .card-table-title,
        .dark .stat-card .stat-title,
        .dark .stat-card div[style*="font-size: 11px"],
        .dark table.data th {
            color: var(--yellow-accent) !important;
        }

        .stat-card, .card-table {
            background: var(--card-bg) !important;
            border-color: var(--line) !important;
            color: var(--ink) !important;
        }

        /* Styling Tabel di Mode Terang & Gelap */
        table.data th {
            background: rgba(0,0,0,0.02);
            color: var(--muted);
            border-bottom: 1px solid var(--line);
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: .5px;
        }
        .dark table.data th {
            background: #111827 !important;
            border-bottom: 1px solid #334155 !important;
        }
        table.data td {
            border-bottom: 1px solid var(--line);
            color: var(--ink) !important;
        }
        .dark table.data td {
            background: #1e293b !important;
            color: #f1f5f9 !important;
            border-bottom: 1px solid #334155 !important;
        }
        .dark table.data tr:hover td {
            background: #273548 !important;
        }
    </style>
</head>
<body>

    <!-- Tombol Toggle Mode Terang/Gelap -->
    <div style="position:fixed; top:20px; right:20px; z-index:99;">
        <button id="themeToggle" onclick="toggleTheme()" class="p-3 bg-white dark:bg-slate-800 text-blue-600 dark:text-yellow-400 border border-blue-200 dark:border-slate-700 rounded-full shadow-lg hover:scale-105 transition-all flex items-center justify-center focus:outline-none" aria-label="Toggle Mode" style="width:45px; height:45px; cursor:pointer; border-radius:50%; border:1px solid var(--line); background:var(--card-bg);">
            <svg id="sunIcon" class="hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
            <svg id="moonIcon" class="block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
            </svg>
        </button>
    </div>

    <!-- NAVBAR ADMIN KONSISTEN -->
    <?php 
    $adminNama = $username;
    $activePage = 'dashboard';
    require __DIR__ . '/Navbar-admin.php'; 
    ?>

    <!-- CONTENT -->
    <main class="container" style="flex:1; padding: 36px 0;">
        
        <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap:wrap; gap:12px;">
            <div>
                <h1 style="font-family: var(--font-display); font-size: 26px; font-weight: 800; letter-spacing: -0.5px;">Dashboard Admin</h1>
                <p style="color: var(--muted); font-size: 13px; margin-top: 4px;">Ringkasan data perpustakaan digital SMK Negeri 7 Batam.</p>
            </div>
            <div style="background: var(--card-bg); border: 1px solid var(--line); padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 600;">
                📅 <?= date('d M Y'); ?>
            </div>
        </div>

        <!-- STATS CARDS -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 28px;">
            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 16px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Total Buku</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px;"><?= $totalBuku; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Koleksi terdaftar di sistem</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 16px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Anggota Aktif</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px;"><?= $totalAnggota; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Siswa terdaftar</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 16px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Peminjaman Aktif</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px;"><?= $peminjamanAktif; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Buku sedang dipinjam</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 16px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position:relative; overflow:hidden;">
                <div style="position:absolute; top:0; left:0; width:4px; height:100%; background:#d97706;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Perlu Kunjungan</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #d97706;"><?= $kunjunganMenunggu; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;"><a href="admin-transaksi.php" style="color:#2563eb; text-decoration:underline;">Cek di Menu Transaksi</a></div>
            </div>
        </div>

        <!-- TABEL TRANSAKSI TERAKHIR -->
        <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; margin-bottom: 28px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                <h3 style="font-family: var(--font-display); font-size: 17px; font-weight: 700;">Transaksi Terakhir</h3>
                <a href="admin-transaksi.php" style="font-size: 13px; font-weight: 600; color: #2563eb;">Kelola Transaksi &gt;&gt;</a>
            </div>

            <div class="table-wrap" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 12px;">
                <table class="data">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Anggota</th>
                            <th>Buku</th>
                            <th>Tanggal Pinjam</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transaksiTerakhir)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 20px; color: var(--muted);">Belum ada catatan transaksi peminjaman.</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($transaksiTerakhir as $trx): ?>
                            <tr>
                                <td><strong>TRX-0<?= $trx['PeminjamanID']; ?></strong></td>
                                <td><?= htmlspecialchars($trx['nama_user']); ?></td>
                                <td><?= htmlspecialchars($trx['judul']); ?></td>
                                <td><?= htmlspecialchars($trx['tgl_pinjam']); ?></td>
                                <td>
                                    <span class="status <?= strtolower($trx['status_peminjaman']); ?>">
                                        <?= ucfirst($trx['status_peminjaman']); ?>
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

    <!-- FOOTER -->
    <footer class="site-footer" style="border-top: 1px solid var(--line); background: var(--card-bg); padding: 24px 0; text-align: center;">
        <div class="container">
            <p style="font-size: 12px; color: var(--muted);">© 2026 Perpustakaan Skaju · Sistem Perpustakaan Digital</p>
        </div>
    </footer>

    <script>
        function toggleTheme() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.theme = 'light';
            } else {
                document.documentElement.classList.add('dark');
                localStorage.theme = 'dark';
            }
        }
    </script>
</body>
</html>