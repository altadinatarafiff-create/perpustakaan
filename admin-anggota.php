<?php
session_start();
require_once __DIR__ . '/koneksi.php';

// Proses aksi admin (misal: ubah status aktif/nonaktif atau hapus anggota)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'status') {
        $userID = (int)($_POST['user_id'] ?? 0);
        $statusBaru = $_POST['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        
        if ($userID > 0) {
            $stmt = $conn->prepare("UPDATE user SET status = ? WHERE UserID = ?");
            $stmt->bind_param("si", $statusBaru, $userID);
            $stmt->execute();
            $stmt->close();
            header("Location: admin-anggota.php");
            exit;
        }
    } elseif ($action === 'hapus') {
        $userID = (int)($_POST['user_id'] ?? 0);
        if ($userID > 0) {
            $stmt = $conn->prepare("DELETE FROM user WHERE UserID = ? AND role = 'siswa'");
            $stmt->bind_param("i", $userID);
            $stmt->execute();
            $stmt->close();
            header("Location: admin-anggota.php");
            exit;
        }
    }
}

$username = $_SESSION['username'] ?? 'Admin Skaju';

// Ambil data anggota (siswa) dari database
$anggotaList = [];
$query = mysqli_query($conn, "SELECT * FROM user WHERE role = 'siswa' ORDER BY UserID DESC");
if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        $anggotaList[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Anggota | Admin Perpustakaan Skaju</title>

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

        /* KHUSUS MODE GELAP: Judul Utama dan Header Tabel Jadi Kuning */
        .dark h1,
        .dark h3,
        .dark .card-table-title,
        .dark table.data th {
            color: var(--yellow-accent) !important;
        }

        .card-table {
            background: var(--card-bg) !important;
            border-color: var(--line) !important;
            color: var(--ink) !important;
        }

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

        .search-input-box {
            width: 100%;
            max-width: 340px;
            padding: 10px 14px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: var(--card-bg);
            color: var(--ink);
            outline: none;
            font-size: 13px;
        }

        .badge-status {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            display: inline-block;
        }
        .badge-aktif {
            background: #dcfce7;
            color: #166534;
        }
        .dark .badge-aktif {
            background: rgba(22, 101, 52, 0.3);
            color: #4ade80;
        }
        .badge-nonaktif {
            background: #fee2e2;
            color: #991b1b;
        }
        .dark .badge-nonaktif {
            background: rgba(153, 27, 27, 0.3);
            color: #f87171;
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
    $activePage = 'anggota';
    require __DIR__ . '/Navbar-admin.php'; 
    ?>

    <!-- CONTENT -->
    <main id="atas" class="container" style="flex:1; padding: 36px 0;">
        
        <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap:wrap; gap:16px;">
            <div>
                <h1 style="font-family: var(--font-display); font-size: 26px; font-weight: 800; letter-spacing: -0.5px;">Kelola Data Anggota</h1>
                <p style="color: var(--muted); font-size: 13px; margin-top: 4px;">Daftar siswa terdaftar yang menggunakan perpustakaan digital.</p>
            </div>
            <div style="background: var(--card-bg); border: 1px solid var(--line); padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 600;">
                👥 Total: <?= count($anggotaList); ?> Siswa
            </div>
        </div>

        <!-- PENCARIAN & TABEL ANGGOTA -->
        <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
            
            <div style="margin-bottom: 20px;">
                <input type="text" id="searchAnggota" placeholder="Cari nama, NIS, atau kelas..." class="search-input-box" onkeyup="filterTabelAnggota()">
            </div>

            <div class="table-wrap" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 12px;">
                <table class="data" id="tabelAnggota">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Lengkap</th>
                            <th>NIS</th>
                            <th>Kelas</th>
                            <th>Status</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($anggotaList)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 24px; color: var(--muted);">Belum ada anggota siswa terdaftar di database.</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($anggotaList as $agt): ?>
                            <tr>
                                <td><strong>USR-0<?= $agt['UserID']; ?></strong></td>
                                <td><?= htmlspecialchars($agt['nama']); ?></td>
                                <td><?= htmlspecialchars($agt['nis']); ?></td>
                                <td><?= htmlspecialchars($agt['kelas'] ?? '-'); ?></td>
                                <td>
                                    <?php $status = strtolower($agt['status'] ?? 'aktif'); ?>
                                    <span class="badge-status badge-<?= $status; ?>">
                                        <?= ucfirst($status); ?>
                                    </span>
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <form action="" method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="status">
                                        <input type="hidden" name="user_id" value="<?= $agt['UserID']; ?>">
                                        <input type="hidden" name="status" value="<?= $status; ?>">
                                        <button type="submit" style="padding: 6px 12px; background: #e0f2fe; color: #0369a1; border: none; border-radius: 6px; font-weight: 600; font-size: 11px; cursor: pointer; margin-right: 4px;">Ubah Status</button>
                                    </form>

                                    <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus anggota <?= htmlspecialchars($agt['nama']); ?>?')">
                                        <input type="hidden" name="action" value="hapus">
                                        <input type="hidden" name="user_id" value="<?= $agt['UserID']; ?>">
                                        <button type="submit" style="padding: 6px 12px; background: #fee2e2; color: #991b1b; border: none; border-radius: 6px; font-weight: 600; font-size: 11px; cursor: pointer;">Hapus</button>
                                    </form>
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
                        <a href="admin-transaksi.php" class="footer-navy-link">Kelola transaksi</a>
                    </li>

                    <li>
                        <a href="admin-anggota.php" class="footer-navy-link">Data anggota</a>
                    </li>

                </ul>

            </nav>


            <nav aria-label="Tautan cepat">

                <h2 class="footer-navy-heading">Tautan</h2>

                <ul class="footer-navy-list">

                    <li>
                        <a href="dashboard_admin.php" class="footer-navy-link">Dashboard</a>
                    </li>

                    <li>
                        <a href="admin-buku.php" class="footer-navy-link">Kelola buku</a>
                    </li>

                    <li>
                        <a href="katalog.php" class="footer-navy-link">Katalog buku</a>
                    </li>

                    <li>
                        <a href="index.php" class="footer-navy-link">Beranda</a>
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
        function toggleTheme() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.theme = 'light';
            } else {
                document.documentElement.classList.add('dark');
                localStorage.theme = 'dark';
            }
        }

        function filterTabelAnggota() {
            let input = document.getElementById('searchAnggota').value.toLowerCase();
            let rows = document.getElementById('tabelAnggota').getElementsByTagName('tbody')[0].getElementsByTagName('tr');
            
            for (let i = 0; i < rows.length; i++) {
                let text = rows[i].textContent.toLowerCase();
                rows[i].style.display = text.includes(input) ? '' : 'none';
            }
        }
    </script>
</body>
</html>