<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

// Proses aksi persetujuan admin (Kunjungan / Peminjaman)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'kunjungan') {
        $kunjunganID = (int)($_POST['kunjungan_id'] ?? 0);
        $statusBuku = $_POST['status_kunjungan'] ?? 'Disetujui';

        if ($kunjunganID > 0) {
            $stmt = $conn->prepare("UPDATE kunjungan SET status = ? WHERE KunjunganID = ?");
            $stmt->bind_param("si", $statusBuku, $kunjunganID);
            $stmt->execute();
            $stmt->close();
            header("Location: admin-transaksi.php");
            exit;
        }
    }

    // Persetujuan peminjaman buku oleh admin.
    if ($action === 'peminjaman') {
        $peminjamanID = (int)($_POST['peminjaman_id'] ?? 0);
        $aksiPinjam = $_POST['aksi_pinjam'] ?? '';

        if ($peminjamanID > 0 && in_array($aksiPinjam, ['setuju', 'tolak', 'kembali'], true)) {
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("SELECT BukuID, UserID, tgl_jatuh_tempo, status_peminjaman FROM peminjaman WHERE PeminjamanID = ?");
                $stmt->bind_param("i", $peminjamanID);
                $stmt->execute();
                $pinjam = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$pinjam) {
                    throw new Exception('Transaksi tidak ditemukan.');
                }

                $bukuID = (int)$pinjam['BukuID'];
                $userIDPeminjam = (int)$pinjam['UserID'];
                $statusLama = $pinjam['status_peminjaman'];

                if ($aksiPinjam === 'setuju' && $statusLama === 'pending') {
                    $stmt = $conn->prepare("SELECT stok FROM buku WHERE BukuID = ? FOR UPDATE");
                    $stmt->bind_param("i", $bukuID);
                    $stmt->execute();
                    $buku = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if (!$buku || (int)$buku['stok'] <= 0) {
                        throw new Exception('Stok buku habis.');
                    }

                    $conn->query("UPDATE buku SET stok = stok - 1 WHERE BukuID = " . $bukuID);
                    $stmt = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'dipinjam', tgl_jatuh_tempo = DATE_ADD(CURDATE(), INTERVAL 7 DAY) WHERE PeminjamanID = ?");
                    $stmt->bind_param("i", $peminjamanID);
                    $stmt->execute();
                    $stmt->close();

                    // Kirim notifikasi peminjaman disetujui
                    kirimNotifikasi($conn, $userIDPeminjam, 'Peminjaman Buku Disetujui', 'Pengajuan peminjaman buku kamu telah disetujui admin. Batas pengembalian adalah 7 hari.', 'success');

                } elseif ($aksiPinjam === 'tolak' && $statusLama === 'pending') {
                    $stmt = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'ditolak' WHERE PeminjamanID = ?");
                    $stmt->bind_param("i", $peminjamanID);
                    $stmt->execute();
                    $stmt->close();

                    // Kirim notifikasi peminjaman ditolak
                    kirimNotifikasi($conn, $userIDPeminjam, 'Peminjaman Buku Ditolak', 'Mohon maaf, pengajuan peminjaman buku kamu belum dapat disetujui oleh admin.', 'danger');

                } elseif ($aksiPinjam === 'kembali' && $statusLama === 'dipinjam') {
                    $tglJatuhTempo = $pinjam['tgl_jatuh_tempo'] ?? date('Y-m-d');
                    $tglHariIni = date('Y-m-d');

                    $stmt = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'kembali', tgl_kembali = CURDATE() WHERE PeminjamanID = ?");
                    $stmt->bind_param("i", $peminjamanID);
                    $stmt->execute();
                    $stmt->close();

                    $conn->query("UPDATE buku SET stok = stok + 1 WHERE BukuID = " . $bukuID);

                    // Sistem Poin & Notifikasi Pengembalian
                    if ($tglHariIni <= $tglJatuhTempo) {
                        $conn->query("UPDATE user SET poin = poin + 2 WHERE UserID = $userIDPeminjam");
                        kirimNotifikasi($conn, $userIDPeminjam, 'Poin Literasi Bertambah (+2)', 'Terima kasih telah mengembalikan buku tepat waktu. Poin literasi kamu bertambah 2 poin.', 'success');
                    } else {
                        $conn->query("UPDATE user SET poin = GREATEST(0, poin - 3) WHERE UserID = $userIDPeminjam");
                        kirimNotifikasi($conn, $userIDPeminjam, 'Poin Literasi Berkurang (-3)', 'Kamu terlambat mengembalikan buku dari batas waktu yang ditentukan. Poin literasi kamu dikurangi 3 poin.', 'danger');
                    }
                } else {
                    throw new Exception('Aksi tidak valid untuk status ini.');
                }

                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
                error_log('Gagal proses peminjaman admin: ' . $e->getMessage());
            }

            header("Location: admin-transaksi.php");
            exit;
        }
    }
}

$username = $_SESSION['username'] ?? 'Admin Skaju';

// Hitung data kunjungan menunggu
$kunjunganMenunggu = 0;
$resKunjung = mysqli_query($conn, "SELECT COUNT(*) as total FROM kunjungan WHERE status = 'Menunggu'");
if ($resKunjung) {
    $kunjunganMenunggu = (int)mysqli_fetch_assoc($resKunjung)['total'];
}

// Ambil daftar kunjungan
$kunjunganList = [];
$resKList = mysqli_query($conn, "SELECT k.*, u.nama as nama_user FROM kunjungan k JOIN user u ON k.UserID = u.UserID ORDER BY k.KunjunganID DESC");
if ($resKList) {
    while ($row = mysqli_fetch_assoc($resKList)) {
        $kunjunganList[] = $row;
    }
}

// Ambil daftar transaksi peminjaman
$peminjamanList = [];
$resPList = mysqli_query($conn, "SELECT p.*, u.nama as nama_user, b.judul FROM peminjaman p JOIN user u ON p.UserID = u.UserID JOIN buku b ON p.BukuID = b.BukuID ORDER BY p.PeminjamanID DESC");
if ($resPList) {
    while ($row = mysqli_fetch_assoc($resPList)) {
        $peminjamanList[] = $row;
    }
}

// Data grafik 6 bulan terakhir dari database live
$namaBulanPendek = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
$chartBulan = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime("-$i months");
    $chartBulan[] = ['ym' => date('Y-m', $ts), 'label' => $namaBulanPendek[(int)date('n', $ts)], 'c' => 0];
}
$resChart = mysqli_query($conn, "SELECT DATE_FORMAT(tgl_pinjam, '%Y-%m') ym, COUNT(*) c FROM peminjaman WHERE tgl_pinjam >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY ym");
if ($resChart) {
    $mapChart = [];
    while ($row = mysqli_fetch_assoc($resChart)) $mapChart[$row['ym']] = (int)$row['c'];
    foreach ($chartBulan as $k => $b) {
        if (isset($mapChart[$b['ym']])) $chartBulan[$k]['c'] = $mapChart[$b['ym']];
    }
}
$chartMaks = 1;
foreach ($chartBulan as $b) $chartMaks = max($chartMaks, $b['c']);

$litTotal = 0;
$litKembali = 0;
$resLit = mysqli_query($conn, "SELECT COUNT(*) c FROM peminjaman WHERE tgl_pinjam >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)");
if ($resLit) { $litTotal = (int)mysqli_fetch_assoc($resLit)['c']; }
$resLit2 = mysqli_query($conn, "SELECT COUNT(*) c FROM peminjaman WHERE tgl_pinjam >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) AND status_peminjaman = 'kembali'");
if ($resLit2) { $litKembali = (int)mysqli_fetch_assoc($resLit2)['c']; }
$literasiPct = $litTotal > 0 ? (int)round($litKembali / $litTotal * 100) : 0;
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Transaksi | Admin Perpustakaan Skaju</title>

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

        .card-table, 
        .stat-card {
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

        .badge-status {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            display: inline-block;
        }

        .badge-menunggu { 
            background: #fef3c7; 
            color: #b45309; 
        }

        .dark .badge-menunggu { 
            background: rgba(180, 83, 9, 0.3); 
            color: #fcd34d; 
        }

        .badge-disetujui { 
            background: #dcfce7; 
            color: #166534; 
        }

        .dark .badge-disetujui { 
            background: rgba(22, 101, 52, 0.3); 
            color: #4ade80; 
        }

        .badge-ditolak { 
            background: #fee2e2; 
            color: #b91c1c; 
        }

        .dark .badge-ditolak { 
            background: rgba(153, 27, 27, 0.3); 
            color: #fca5a5; 
        }

        .badge-kembali { 
            background: #e2e8f0; 
            color: #475569; 
        }

        .dark .badge-kembali { 
            background: rgba(71, 85, 105, 0.3); 
            color: #cbd5e1; 
        }

        .chart-container {
            display: flex;
            align-items: flex-end;
            justify-content: space-around;
            height: 140px;
            padding-top: 20px;
            border-bottom: 1px solid var(--line);
            gap: 12px;
        }

        .chart-bar-group {
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
            height: 100%;
            justify-content: flex-end;
        }

        .chart-bar {
            width: 24px;
            background: linear-gradient(180deg, #3b82f6, #1d4ed8);
            border-radius: 6px 6px 0 0;
            transition: height 0.4s ease;
        }

        .chart-label {
            font-size: 11px;
            color: var(--muted);
            margin-top: 6px;
            font-weight: 600;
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
    $activePage = 'transaksi';
    require __DIR__ . '/Navbar-admin.php'; 
    ?>

    <main id="atas" class="container" style="flex:1; padding: 36px 0;">
        
        <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap:wrap; gap:16px;">
            <div>
                <h1 style="font-family: var(--font-display); font-size: 26px; font-weight: 800; letter-spacing: -0.5px;">Kelola Transaksi & Persetujuan</h1>
                <p style="color: var(--muted); font-size: 13px; margin-top: 4px;">Persetujuan kunjungan perpustakaan dan peminjaman buku siswa.</p>
            </div>
            <div style="background: var(--card-bg); border: 1px solid var(--line); padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; color: #d97706;">
                Menunggu Konfirmasi: <?= $kunjunganMenunggu; ?>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 20px; margin-bottom: 24px;">
            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position:relative; overflow:hidden;">
                <div style="position:absolute; top:0; left:0; width:4px; height:100%; background:#d97706;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Persetujuan Kunjungan</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #d97706;"><?= $kunjunganMenunggu; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Menunggu konfirmasi admin</div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 28px; flex-wrap: wrap;">
            <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <h3 style="font-family: var(--font-display); font-size: 16px; font-weight: 700;">Statistik Peminjaman Buku</h3>
                    <span style="font-size: 12px; color: var(--muted);">6 Bulan Terakhir (data live)</span>
                </div>

                <div class="chart-container" role="img" aria-label="Grafik peminjaman 6 bulan terakhir">
                    <?php foreach ($chartBulan as $b): ?>
                    <?php $tinggi = $b['c'] > 0 ? max(8, (int)round($b['c'] / $chartMaks * 100)) : 4; ?>
                    <div class="chart-bar-group"><div class="chart-bar" style="height: <?= $tinggi; ?>%;" title="<?= $b['label']; ?>: <?= $b['c']; ?> pinjam"></div><span class="chart-label"><?= htmlspecialchars($b['label']); ?> (<?= $b['c']; ?>)</span></div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <h3 style="font-family: var(--font-display); font-size: 16px; font-weight: 700; margin-bottom: 4px;">Target Literasi Siswa</h3>
                    <p style="font-size: 11px; color: var(--muted);">Peminjaman kembali 6 bulan terakhir (data live).</p>
                </div>

                <div style="text-align: center; margin: 16px 0;">
                    <div style="display: inline-flex; align-items: center; justify-content: center; width: 90px; height: 90px; border-radius: 50%; background: conic-gradient(#38bdf8 0% <?= $literasiPct; ?>%, #334155 <?= $literasiPct; ?>% 100%); position: relative;" role="img" aria-label="Capaian <?= $literasiPct; ?> persen">
                        <div style="width: 70px; height: 70px; border-radius: 50%; background: var(--card-bg); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 16px; color: var(--ink);">
                            <?= $literasiPct; ?>%
                        </div>
                    </div>
                </div>

                <div style="text-align: center; font-size: 12px; font-weight: 600; color: var(--muted);"><?= $litKembali; ?> dari <?= $litTotal; ?> transaksi selesai</div>
            </div>
        </div>

        <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; margin-bottom: 28px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
            <h3 style="font-family: var(--font-display); font-size: 17px; font-weight: 700; margin-bottom: 16px;">Daftar Persetujuan Kunjungan Kelas</h3>

            <div class="table-wrap" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 12px;">
                <table class="data">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Anggota</th>
                            <th>Keperluan / Tanggal</th>
                            <th>Status</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($kunjunganList)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 20px; color: var(--muted);">Belum ada permohonan kunjungan.</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($kunjunganList as $knj): ?>
                            <tr>
                                <td><strong>KNJ-0<?= $knj['KunjunganID']; ?></strong></td>
                                <td><?= htmlspecialchars($knj['nama_user']); ?></td>
                                <td><?= htmlspecialchars($knj['keperluan'] ?? 'Kunjungan Perpustakaan'); ?> (<?= htmlspecialchars($knj['tgl_kunjungan'] ?? date('Y-m-d')); ?>)</td>
                                <td>
                                    <?php $statusK = strtolower($knj['status'] ?? 'Menunggu'); ?>
                                    <span class="badge-status badge-<?= $statusK === 'disetujui' ? 'disetujui' : 'menunggu'; ?>">
                                        <?= ucfirst($statusK); ?>
                                    </span>
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <form action="" method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="kunjungan">
                                        <input type="hidden" name="kunjungan_id" value="<?= $knj['KunjunganID']; ?>">
                                        <input type="hidden" name="status_kunjungan" value="Disetujui">
                                        <button type="submit" style="padding: 6px 12px; background: #dcfce7; color: #166534; border: none; border-radius: 6px; font-weight: 600; font-size: 11px; cursor: pointer;">Setujui</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
            <h3 style="font-family: var(--font-display); font-size: 17px; font-weight: 700; margin-bottom: 16px;">Semua Transaksi Peminjaman Buku</h3>

            <div class="table-wrap" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 12px;">
                <table class="data">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Anggota</th>
                            <th>Buku</th>
                            <th>Tanggal Pinjam</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($peminjamanList)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 20px; color: var(--muted);">Belum ada riwayat transaksi peminjaman.</td>
                        </tr>
                        <?php else: ?>
                            <?php
                            $badgePinjam = [
                                'pending' => 'menunggu',
                                'dipinjam' => 'disetujui',
                                'kembali' => 'kembali',
                                'ditolak' => 'ditolak',
                            ];
                            ?>
                            <?php foreach ($peminjamanList as $trx): ?>
                            <tr>
                                <td><strong>TRX-0<?= $trx['PeminjamanID']; ?></strong></td>
                                <td><?= htmlspecialchars($trx['nama_user']); ?></td>
                                <td><?= htmlspecialchars($trx['judul']); ?></td>
                                <td><?= htmlspecialchars($trx['tgl_pinjam']); ?></td>
                                <td>
                                    <span class="badge-status badge-<?= $badgePinjam[$trx['status_peminjaman']] ?? 'menunggu'; ?>">
                                        <?= ucfirst($trx['status_peminjaman']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($trx['status_peminjaman'] === 'pending'): ?>
                                        <form action="" method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="peminjaman">
                                            <input type="hidden" name="peminjaman_id" value="<?= (int)$trx['PeminjamanID']; ?>">
                                            <input type="hidden" name="aksi_pinjam" value="setuju">
                                            <button type="submit" style="padding: 6px 12px; background: #dcfce7; color: #166534; border: none; border-radius: 6px; font-weight: 600; font-size: 12px; cursor: pointer;">Setujui</button>
                                        </form>
                                        <form action="" method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="peminjaman">
                                            <input type="hidden" name="peminjaman_id" value="<?= (int)$trx['PeminjamanID']; ?>">
                                            <input type="hidden" name="aksi_pinjam" value="tolak">
                                            <button type="submit" style="padding: 6px 12px; background: #fee2e2; color: #b91c1c; border: none; border-radius: 6px; font-weight: 600; font-size: 12px; cursor: pointer;">Tolak</button>
                                        </form>
                                    <?php elseif ($trx['status_peminjaman'] === 'dipinjam'): ?>
                                        <form action="" method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="peminjaman">
                                            <input type="hidden" name="peminjaman_id" value="<?= (int)$trx['PeminjamanID']; ?>">
                                            <input type="hidden" name="aksi_pinjam" value="kembali">
                                            <button type="submit" style="padding: 6px 12px; background: #e2e8f0; color: #475569; border: none; border-radius: 6px; font-weight: 600; font-size: 12px; cursor: pointer;">Kembalikan</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color: var(--muted);">-</span>
                                    <?php endif; ?>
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
    </script>
</body>
</html>