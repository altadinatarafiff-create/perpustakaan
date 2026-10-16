<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

// Auto-migrasi: pastikan kolom user.status mendukung 'pending' (menunggu ACC admin).
$cekStatus = @mysqli_query($conn, "SHOW COLUMNS FROM user LIKE 'status'");
if ($cekStatus && ($colStatus = mysqli_fetch_assoc($cekStatus))) {
    $tipeStatus = strtolower($colStatus['Type'] ?? '');
    if (strpos($tipeStatus, 'pending') === false) {
        @mysqli_query($conn, "ALTER TABLE user MODIFY status ENUM('pending','aktif','nonaktif') NOT NULL DEFAULT 'pending'");
    }
    mysqli_free_result($cekStatus);
}

// Proses aksi admin: setujui / tolak pendaftar + ubah status aktif/nonaktif + hapus anggota
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'setujui') {
        $userID = (int)($_POST['user_id'] ?? 0);
        if ($userID > 0) {
            $stmt = $conn->prepare("UPDATE user SET status = 'aktif' WHERE UserID = ? AND role = 'siswa'");
            $stmt->bind_param("i", $userID);
            $stmt->execute();
            $stmt->close();

            // Kirim notifikasi akun disetujui
            kirimNotifikasi($conn, $userID, 'Akun Disetujui', 'Akun perpustakaan kamu sudah diverifikasi oleh admin. Sekarang kamu bisa masuk dan meminjam buku.', 'success');

            header("Location: admin-anggota.php?acc=disetujui");
            exit;
        }
    } elseif ($action === 'tolak') {
        $userID = (int)($_POST['user_id'] ?? 0);
        if ($userID > 0) {
            $stmt = $conn->prepare("UPDATE user SET status = 'nonaktif' WHERE UserID = ? AND role = 'siswa'");
            $stmt->bind_param("i", $userID);
            $stmt->execute();
            $stmt->close();

            // Kirim notifikasi akun ditolak
            kirimNotifikasi($conn, $userID, 'Pendaftaran Ditolak', 'Mohon maaf, pendaftaran akun perpustakaan kamu belum dapat disetujui oleh admin.', 'danger');

            header("Location: admin-anggota.php?acc=ditolak");
            exit;
        }
    } elseif ($action === 'status') {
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

$pesanAcc = '';
if (($_GET['acc'] ?? '') === 'disetujui') {
    $pesanAcc = 'Pendaftar disetujui. Akun siswa kini aktif dan bisa masuk.';
} elseif (($_GET['acc'] ?? '') === 'ditolak') {
    $pesanAcc = 'Pendaftar ditolak. Akun siswa dinonaktifkan dan tidak bisa masuk.';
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

$hitungPending = 0;
$hitungAktif = 0;
$hitungNonaktif = 0;
foreach ($anggotaList as $agtHitung) {
    $stHitung = strtolower($agtHitung['status'] ?? '');
    if ($stHitung === 'pending') $hitungPending++;
    elseif ($stHitung === 'aktif') $hitungAktif++;
    else $hitungNonaktif++;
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

        .main-nav a {
            padding: 6px 12px;
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .main-nav a:hover {
            color: #B45309;
            background: rgba(250, 204, 21, 0.15);
        }

        .dark .main-nav a:hover {
            color: var(--yellow-accent) !important;
            background: rgba(250, 204, 21, 0.1) !important;
        }

        .main-nav a.active, 
        .main-nav a[aria-current="page"] {
            color: #2563eb;
            background: rgba(37, 99, 235, 0.1);
            font-weight: 700;
        }

        .dark .main-nav a.active, 
        .dark .main-nav a[aria-current="page"] {
            color: var(--yellow-accent) !important;
            background: rgba(250, 204, 21, 0.15) !important;
        }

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

        .badge-pending {
            background: #fef9c3;
            color: #854d0e;
            border: 1px solid #fde047;
        }

        .dark .badge-pending {
            background: rgba(133, 77, 14, 0.35);
            color: #fde047;
            border-color: rgba(253, 224, 71, 0.4);
        }

        .badge-nonaktif {
            background: #fee2e2;
            color: #991b1b;
        }

        .dark .badge-nonaktif {
            background: rgba(153, 27, 27, 0.3);
            color: #f87171;
        }

        a:focus-visible, 
        button:focus-visible, 
        input:focus-visible {
            outline: 2px solid #2563eb;
            outline-offset: 2px;
        }

        .dark a:focus-visible, 
        .dark button:focus-visible, 
        .dark input:focus-visible {
            outline-color: #facc15;
        }
    </style>
</head>
<body>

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

    <?php 
    $adminNama = $username;
    $activePage = 'anggota';
    require __DIR__ . '/Navbar-admin.php'; 
    ?>

    <main id="atas" class="container" style="flex:1; padding: 36px 0;">
        
        <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap:wrap; gap:16px;">
            <div>
                <h1 style="font-family: var(--font-display); font-size: 26px; font-weight: 800; letter-spacing: -0.5px;">Kelola Data Anggota</h1>
                <p style="color: var(--muted); font-size: 13px; margin-top: 4px;">Setujui pendaftar baru, lalu kelola siswa yang memakai perpustakaan digital.</p>
            </div>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <div style="background: #fef9c3; border: 1px solid #fde047; padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 700; color:#854d0e;">
                    Menunggu ACC: <?= $hitungPending; ?>
                </div>
                <div style="background: var(--card-bg); border: 1px solid var(--line); padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 600;">
                    Aktif: <?= $hitungAktif; ?>
                </div>
                <div style="background: var(--card-bg); border: 1px solid var(--line); padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 600;">
                    Total: <?= count($anggotaList); ?> Siswa
                </div>
            </div>
        </div>

        <?php if (!empty($pesanAcc)): ?>
        <div style="margin-bottom:16px; padding:12px 16px; border-radius:10px; font-size:13px; font-weight:600; background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46;">
            <?= htmlspecialchars($pesanAcc); ?>
        </div>
        <?php endif; ?>

        <?php if ($hitungPending > 0): ?>
        <div style="margin-bottom:16px; padding:12px 16px; border-radius:10px; font-size:13px; font-weight:600; background:#fffbeb; border:1px solid #fde047; color:#854d0e;">
            Ada <?= $hitungPending; ?> pendaftar menunggu persetujuan (ACC). Klik tab Menunggu ACC lalu tekan Setujui atau Tolak.
        </div>
        <?php endif; ?>

        <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
            
            <div style="margin-bottom: 16px; display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                <input type="text" id="searchAnggota" placeholder="Cari nama, NIS, email, atau kelas..." class="search-input-box" onkeyup="filterTabelAnggota()" style="flex:1; min-width:220px;">
            </div>
            <div style="margin-bottom: 20px; display:flex; gap:8px; flex-wrap:wrap;" role="tablist" aria-label="Filter status anggota">
                <button type="button" data-filter="semua" onclick="setFilterAnggota('semua', this)" style="min-height:44px; padding:10px 16px; border-radius:20px; border:1px solid var(--line); background:var(--ink); color:#fff; font-size:12px; font-weight:700; cursor:pointer;">Semua (<?= count($anggotaList); ?>)</button>
                <button type="button" data-filter="pending" onclick="setFilterAnggota('pending', this)" style="min-height:44px; padding:10px 16px; border-radius:20px; border:1px solid #fde047; background:#fef9c3; color:#854d0e; font-size:12px; font-weight:700; cursor:pointer;">Menunggu ACC (<?= $hitungPending; ?>)</button>
                <button type="button" data-filter="aktif" onclick="setFilterAnggota('aktif', this)" style="min-height:44px; padding:10px 16px; border-radius:20px; border:1px solid var(--line); background:var(--card-bg); color:var(--ink); font-size:12px; font-weight:700; cursor:pointer;">Aktif (<?= $hitungAktif; ?>)</button>
                <button type="button" data-filter="nonaktif" onclick="setFilterAnggota('nonaktif', this)" style="min-height:44px; padding:10px 16px; border-radius:20px; border:1px solid var(--line); background:var(--card-bg); color:var(--ink); font-size:12px; font-weight:700; cursor:pointer;">Nonaktif (<?= $hitungNonaktif; ?>)</button>
            </div>

            <div class="table-wrap" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 12px;">
                <table class="data" id="tabelAnggota">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Lengkap</th>
                            <th>NIS</th>
                            <th>Email</th>
                            <th>Kelas</th>
                            <th>Status</th>
                            <th style="text-align: center;">Aksi ACC / Kelola</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($anggotaList)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 24px; color: var(--muted);">Belum ada anggota siswa terdaftar di database.</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($anggotaList as $agt): ?>
                            <?php $status = strtolower(trim($agt['status'] ?? 'aktif')); ?>
                            <tr data-status="<?= $status; ?>">
                                <td><strong>USR-0<?= $agt['UserID']; ?></strong></td>
                                <td><?= htmlspecialchars($agt['nama']); ?></td>
                                <td><?= htmlspecialchars($agt['nis']); ?></td>
                                <td><?= htmlspecialchars($agt['email'] ?? '-'); ?></td>
                                <td><?= htmlspecialchars($agt['kelas'] ?? '-'); ?></td>
                                <td>
                                    <span class="badge-status badge-<?= $status; ?>">
                                        <?= $status === 'pending' ? 'Menunggu ACC' : ucfirst($status); ?>
                                    </span>
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <?php if ($status === 'pending'): ?>
                                    <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Setujui <?= htmlspecialchars($agt['nama']); ?> sebagai anggota?')">
                                        <input type="hidden" name="action" value="setujui">
                                        <input type="hidden" name="user_id" value="<?= $agt['UserID']; ?>">
                                        <button type="submit" aria-label="Setujui <?= htmlspecialchars($agt['nama']); ?>" style="min-height:44px; padding: 10px 14px; background: #dcfce7; color: #166534; border: 1px solid #86efac; border-radius: 6px; font-weight: 700; font-size: 12px; cursor: pointer; margin-right: 4px;">Setujui</button>
                                    </form>
                                    <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Tolak pendaftaran <?= htmlspecialchars($agt['nama']); ?>?')">
                                        <input type="hidden" name="action" value="tolak">
                                        <input type="hidden" name="user_id" value="<?= $agt['UserID']; ?>">
                                        <button type="submit" aria-label="Tolak <?= htmlspecialchars($agt['nama']); ?>" style="min-height:44px; padding: 10px 14px; background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; border-radius: 6px; font-weight: 700; font-size: 12px; cursor: pointer; margin-right: 4px;">Tolak</button>
                                    </form>
                                    <?php else: ?>
                                    <form action="" method="POST" style="display:inline;" onsubmit="return confirm('<?= $status === 'aktif' ? 'Ban' : 'Buka ban'; ?> <?= htmlspecialchars($agt['nama']); ?>?<?= $status === 'aktif' ? ' Akun dikunci dan tidak bisa masuk.' : ''; ?>')">
                                        <input type="hidden" name="action" value="status">
                                        <input type="hidden" name="user_id" value="<?= $agt['UserID']; ?>">
                                        <input type="hidden" name="status" value="<?= $status; ?>">
                                        <button type="submit" title="<?= $status === 'aktif' ? 'Ban siswa (kunci login)' : 'Buka ban siswa'; ?>" aria-label="<?= $status === 'aktif' ? 'Ban' : 'Buka ban'; ?> <?= htmlspecialchars($agt['nama']); ?>" style="padding: 6px 12px; background: #e0f2fe; color: #0369a1; border: none; border-radius: 6px; font-weight: 600; font-size: 11px; cursor: pointer; margin-right: 4px;"><?= $status === 'aktif' ? 'Ban' : 'Buka'; ?></button>
                                    </form>
                                    <?php endif; ?>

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
            <a href="#atas" class="footer-navy-top">Kembali ke atas &uarr;</a>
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

        let filterStatusAnggota = 'semua';

        function setFilterAnggota(status, btn) {
            filterStatusAnggota = status;
            document.querySelectorAll('[data-filter]').forEach(function(b){
                b.style.opacity = (b.getAttribute('data-filter') === status) ? '1' : '0.75';
            });
            if (btn) btn.style.opacity = '1';
            filterTabelAnggota();
            try {
                const url = new URL(window.location.href);
                url.searchParams.set('filter', status);
                window.history.replaceState({}, '', url);
            } catch(e) {}
        }

        function filterTabelAnggota() {
            let input = document.getElementById('searchAnggota').value.toLowerCase();
            let rows = document.getElementById('tabelAnggota').getElementsByTagName('tbody')[0].getElementsByTagName('tr');
            
            for (let i = 0; i < rows.length; i++) {
                let text = rows[i].textContent.toLowerCase();
                let cocokCari = text.includes(input);
                let statusRow = (rows[i].getAttribute('data-status') || 'semua').toLowerCase();
                let cocokStatus = (filterStatusAnggota === 'semua') || (statusRow === filterStatusAnggota);
                rows[i].style.display = (cocokCari && cocokStatus) ? '' : 'none';
            }
        }

        (function initFilterDariURL(){
            try {
                const params = new URLSearchParams(window.location.search);
                const f = (params.get('filter') || 'semua').toLowerCase();
                if (['semua','pending','aktif','nonaktif'].includes(f)) {
                    filterStatusAnggota = f;
                    const btn = document.querySelector('[data-filter="'+f+'"]');
                    if (btn) setFilterAnggota(f, btn);
                }
                const acc = params.get('acc');
                if (acc) {
                    setTimeout(function(){
                        try {
                            const url = new URL(window.location.href);
                            url.searchParams.delete('acc');
                            window.history.replaceState({}, '', url);
                        } catch(e) {}
                    }, 1500);
                }
            } catch(e) {}
        })();
    </script>
</body>
</html>