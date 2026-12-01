<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/admin-kunjungan.php');

/* ==================================================
   CEK LOGIN ADMIN
================================================== */
$roleAdmin = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');

if (
    !isset($_SESSION['login']) ||
    $_SESSION['login'] !== true ||
    $roleAdmin !== 'admin'
) {
    header("Location: login.php");
    exit;
}

/* ==================================================
   PROSES AKSI: SETUJUI / TOLAK KUNJUNGAN
================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'kunjungan') {
    $kunjunganID = (int)($_POST['kunjungan_id'] ?? 0);
    $keputusan = $_POST['keputusan'] ?? '';
    $catatanBaru = trim($_POST['catatan'] ?? '');

    $filterStatus = $_POST['filter_status'] ?? 'semua';
    $filterQ = trim($_POST['filter_q'] ?? '');
    $filterTanggal = trim($_POST['filter_tanggal'] ?? '');

    $statusBaru = '';
    if ($keputusan === 'Setujui') {
        $statusBaru = 'Disetujui';
    } elseif ($keputusan === 'Tolak') {
        $statusBaru = 'Ditolak';
    }

    $hasil = 'gagal';

    if ($kunjunganID > 0 && $statusBaru !== '') {
        $stmtLama = $conn->prepare("SELECT UserID, nama, kelas, tgl_rencana, status, catatan FROM kunjungan WHERE KunjunganID = ? LIMIT 1");
        if ($stmtLama) {
            $stmtLama->bind_param("i", $kunjunganID);
            $stmtLama->execute();
            $kunjunganData = $stmtLama->get_result()->fetch_assoc();
            $stmtLama->close();

            if ($kunjunganData && $kunjunganData['status'] !== $statusBaru) {
                $catatanSimpan = $catatanBaru !== '' ? $catatanBaru : (string)($kunjunganData['catatan'] ?? '');

                $stmtU = $conn->prepare("UPDATE kunjungan SET status = ?, catatan = ? WHERE KunjunganID = ?");
                if ($stmtU) {
                    $stmtU->bind_param("ssi", $statusBaru, $catatanSimpan, $kunjunganID);
                    if ($stmtU->execute()) {
                        $tglTampil = date('d M Y', strtotime($kunjunganData['tgl_rencana']));
                        $userPemohon = (int)$kunjunganData['UserID'];

                        if ($statusBaru === 'Disetujui') {
                            $pesanNotif = 'Pengajuan kunjungan kelas kamu untuk tanggal ' . $tglTampil . ' telah disetujui. Silakan datang sesuai jadwal.';
                            if ($catatanSimpan !== '') {
                                $pesanNotif .= ' Catatan dari admin: ' . $catatanSimpan;
                            }
                            kirimNotifSiswa($conn, $userPemohon, 'Kunjungan Disetujui', $pesanNotif, 'sukses', '/perpustakaan/kunjungan-siswa.php');
                            $hasil = 'disetujui';
                        } else {
                            $pesanNotif = 'Mohon maaf, pengajuan kunjungan kelas kamu untuk tanggal ' . $tglTampil . ' belum dapat disetujui.';
                            if ($catatanSimpan !== '') {
                                $pesanNotif .= ' Catatan dari admin: ' . $catatanSimpan;
                            }
                            kirimNotifSiswa($conn, $userPemohon, 'Kunjungan Ditolak', $pesanNotif, 'bahaya', '/perpustakaan/kunjungan-siswa.php');
                            $hasil = 'ditolak';
                        }
                    }
                    $stmtU->close();
                }
            }
        }
    }

    $params = [];
    if ($filterStatus !== 'semua' && $filterStatus !== '') $params['status'] = $filterStatus;
    if ($filterQ !== '') $params['q'] = $filterQ;
    if ($filterTanggal !== '') $params['tanggal'] = $filterTanggal;
    $params['hasil'] = $hasil;

    header("Location: admin-kunjungan.php?" . http_build_query($params));
    exit;
}

$username = $_SESSION['username'] ?? 'Admin Skaju';

/* ==================================================
   FILTER DAFTAR KUNJUNGAN
================================================== */
$statusFilter = $_GET['status'] ?? 'semua';
if (!in_array($statusFilter, ['semua', 'menunggu', 'disetujui', 'ditolak'], true)) {
    $statusFilter = 'semua';
}

$cariQ = trim($_GET['q'] ?? '');
$filterTanggal = trim($_GET['tanggal'] ?? '');
if ($filterTanggal !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterTanggal)) {
    $filterTanggal = '';
}

$where = [];
$params = [];
$types = '';

if ($statusFilter !== 'semua') {
    $where[] = "k.status = ?";
    $params[] = ucfirst($statusFilter);
    $types .= 's';
}
if ($cariQ !== '') {
    $where[] = "(k.nama LIKE ? OR k.kelas LIKE ? OR k.keperluan LIKE ?)";
    $like = '%' . $cariQ . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}
if ($filterTanggal !== '') {
    $where[] = "k.tgl_rencana = ?";
    $params[] = $filterTanggal;
    $types .= 's';
}

$sqlKunjungan = "SELECT k.*, u.nama AS nama_akun FROM kunjungan k JOIN user u ON k.UserID = u.UserID";
if (!empty($where)) {
    $sqlKunjungan .= " WHERE " . implode(" AND ", $where);
}
$sqlKunjungan .= " ORDER BY (k.status = 'Menunggu') DESC, k.tgl_rencana ASC, k.KunjunganID DESC";

$daftarKunjungan = [];
$stmtK = $conn->prepare($sqlKunjungan);
if ($stmtK) {
    if ($params) {
        $stmtK->bind_param($types, ...$params);
    }
    $stmtK->execute();
    $resK = $stmtK->get_result();
    while ($row = $resK->fetch_assoc()) {
        $daftarKunjungan[] = $row;
    }
    $stmtK->close();
}

/* ==================================================
   STATISTIK KUNJUNGAN
================================================== */
$statKunjungan = ['Menunggu' => 0, 'Disetujui' => 0, 'Ditolak' => 0];
$resStat = $conn->query("SELECT status, COUNT(*) AS c FROM kunjungan GROUP BY status");
if ($resStat) {
    while ($row = $resStat->fetch_assoc()) {
        if (isset($statKunjungan[$row['status']])) {
            $statKunjungan[$row['status']] = (int)$row['c'];
        }
    }
}
$totalKunjungan = array_sum($statKunjungan);
$kunjunganHariIni = 0;
$resHari = $conn->query("SELECT COUNT(*) AS c FROM kunjungan WHERE tgl_rencana = CURDATE()");
if ($resHari) {
    $kunjunganHariIni = (int)$resHari->fetch_assoc()['c'];
}

$tanggalHariIni = date('Y-m-d');

/* Pesan hasil aksi setelah redirect */
$hasilAksi = $_GET['hasil'] ?? '';
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penerimaan Kunjungan | Skaju Pustaka</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
            --bg-body: #f0f6ff;
            --card-bg: #ffffff;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #dbeafe;
            --yellow-accent: #facc15;
            --font-body: 'Inter', sans-serif;
            --font-display: 'Plus Jakarta Sans', sans-serif;
        }

        html.dark, html.dark-mode {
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

        html.dark .site-header,
        html.dark-mode .site-header {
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

        html.dark .main-nav a:hover,
        html.dark-mode .main-nav a:hover {
            color: var(--yellow-accent) !important;
            background: rgba(250, 204, 21, 0.1) !important;
        }

        .main-nav a.active,
        .main-nav a[aria-current="page"] {
            color: #2563eb;
            background: rgba(37, 99, 235, 0.1);
            font-weight: 700;
        }

        html.dark .main-nav a.active,
        html.dark-mode .main-nav a.active,
        html.dark .main-nav a[aria-current="page"],
        html.dark-mode .main-nav a[aria-current="page"] {
            color: var(--yellow-accent) !important;
            background: rgba(250, 204, 21, 0.15) !important;
        }

        html.dark h1,
        html.dark-mode h1,
        html.dark h3,
        html.dark-mode h3,
        html.dark .card-table-title,
        html.dark-mode .card-table-title,
        html.dark table.data th,
        html.dark-mode table.data th,
        html.dark .footer-navy-heading,
        html.dark-mode .footer-navy-heading {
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

        html.dark table.data th,
        html.dark-mode table.data th {
            background: #111827 !important;
            border-bottom: 1px solid #334155 !important;
        }

        table.data td {
            border-bottom: 1px solid var(--line);
            color: var(--ink) !important;
        }

        html.dark table.data td,
        html.dark-mode table.data td {
            background: #1e293b !important;
            color: #f1f5f9 !important;
            border-bottom: 1px solid #334155 !important;
        }

        html.dark table.data tr:hover td,
        html.dark-mode table.data tr:hover td {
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

        html.dark .badge-menunggu,
        html.dark-mode .badge-menunggu {
            background: rgba(180, 83, 9, 0.3);
            color: #fcd34d;
        }

        .badge-disetujui {
            background: #dcfce7;
            color: #166534;
        }

        html.dark .badge-disetujui,
        html.dark-mode .badge-disetujui {
            background: rgba(22, 101, 52, 0.3);
            color: #4ade80;
        }

        .badge-ditolak {
            background: #fee2e2;
            color: #b91c1c;
        }

        html.dark .badge-ditolak,
        html.dark-mode .badge-ditolak {
            background: rgba(153, 27, 27, 0.3);
            color: #fca5a5;
        }

        .filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 18px;
        }

        .filter-tabs {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 8px 16px;
            border-radius: 999px;
            border: 1px solid var(--line);
            background: var(--card-bg);
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .filter-tab:hover {
            border-color: #93c5fd;
            color: #2563eb;
        }

        .filter-tab.active {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        html.dark .filter-tab.active,
        html.dark-mode .filter-tab.active {
            background: var(--yellow-accent);
            border-color: var(--yellow-accent);
            color: #0f172a;
        }

        .search-form {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .input-ctrl {
            padding: 9px 12px;
            border-radius: 10px;
            border: 1px solid var(--line);
            background: var(--card-bg);
            color: var(--ink);
            font-size: 13px;
            font-family: var(--font-body);
        }

        .input-ctrl:focus {
            outline: 2px solid rgba(37, 99, 235, 0.35);
            outline-offset: 1px;
        }

        .btn-aksi {
            padding: 7px 14px;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 12px;
            font-family: var(--font-body);
            cursor: pointer;
            transition: opacity 0.2s ease;
        }

        .btn-aksi:hover {
            opacity: 0.85;
        }

        .btn-aksi:focus {
            outline: 2px solid rgba(37, 99, 235, 0.45);
            outline-offset: 1px;
        }

        .btn-setuju {
            background: #dcfce7;
            color: #166534;
        }

        html.dark .btn-setuju,
        html.dark-mode .btn-setuju {
            background: rgba(22, 101, 52, 0.35);
            color: #4ade80;
        }

        .btn-tolak {
            background: #fee2e2;
            color: #b91c1c;
        }

        html.dark .btn-tolak,
        html.dark-mode .btn-tolak {
            background: rgba(153, 27, 27, 0.35);
            color: #fca5a5;
        }

        .catatan-input {
            padding: 7px 10px;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: var(--card-bg);
            color: var(--ink);
            font-size: 12px;
            font-family: var(--font-body);
            width: 170px;
        }

        .catatan-input:focus {
            outline: 2px solid rgba(37, 99, 235, 0.35);
            outline-offset: 1px;
        }

        .chip-hariini {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            background: rgba(37, 99, 235, 0.12);
            color: #2563eb;
            font-size: 10px;
            font-weight: 700;
        }

        html.dark .chip-hariini,
        html.dark-mode .chip-hariini {
            background: rgba(250, 204, 21, 0.15);
            color: var(--yellow-accent);
        }

        .teks-lewat {
            display: block;
            font-size: 10px;
            font-weight: 700;
            color: #b45309;
            margin-top: 3px;
        }

        html.dark .teks-lewat,
        html.dark-mode .teks-lewat {
            color: #fcd34d;
        }

        .alert-box {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .alert-box.sukses { background: rgba(34, 197, 94, 0.15); color: #16A34A; }
        .alert-box.error { background: rgba(239, 68, 68, 0.15); color: #DC2626; }
        .alert-box.peringatan { background: rgba(245, 158, 11, 0.15); color: #B45309; }
    </style>
</head>
<body>

    <?php
    $adminNama = $username;
    $activePage = 'kunjungan';
    require __DIR__ . '/navbar-admin.php';
    ?>

    <main id="atas" class="container" style="flex:1; padding: 36px 24px;">

        <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 16px;">
            <div>
                <h1 style="font-family: var(--font-display); font-size: 26px; font-weight: 800; letter-spacing: -0.5px;">Penerimaan Kunjungan</h1>
                <p style="color: var(--muted); font-size: 13px; margin-top: 4px;">Terima atau tolak pengajuan kunjungan kelas ke perpustakaan.</p>
            </div>
            <div style="background: var(--card-bg); border: 1px solid var(--line); padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; color: #2563eb;">
                Kunjungan hari ini: <?= $kunjunganHariIni; ?>
            </div>
        </div>

        <?php if ($hasilAksi === 'disetujui'): ?>
            <div class="alert-box sukses">Kunjungan berhasil disetujui. Notifikasi sudah dikirim ke siswa.</div>
        <?php elseif ($hasilAksi === 'ditolak'): ?>
            <div class="alert-box peringatan">Kunjungan ditolak. Notifikasi sudah dikirim ke siswa.</div>
        <?php elseif ($hasilAksi === 'gagal'): ?>
            <div class="alert-box error">Aksi gagal diproses. Data kunjungan tidak ditemukan atau sudah berstatus sama.</div>
        <?php endif; ?>

        <div class="stat-grid-mobile" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 24px;">
            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #2563eb;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Total Pengajuan</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #2563eb;"><?= $totalKunjungan; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Seluruh pengajuan kunjungan</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #d97706;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Menunggu</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #d97706;"><?= $statKunjungan['Menunggu']; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Belum diproses admin</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #16a34a;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Disetujui</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #16a34a;"><?= $statKunjungan['Disetujui']; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Kunjungan yang diterima</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #dc2626;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Ditolak</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #dc2626;"><?= $statKunjungan['Ditolak']; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Pengajuan yang ditolak</div>
            </div>
        </div>

        <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
            <div class="filter-bar">
                <div class="filter-tabs">
                    <?php
                    $tabDaftar = ['semua' => 'Semua', 'menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'];
                    foreach ($tabDaftar as $nilai => $label):
                        $p = [];
                        if ($nilai !== 'semua') $p['status'] = $nilai;
                        if ($cariQ !== '') $p['q'] = $cariQ;
                        if ($filterTanggal !== '') $p['tanggal'] = $filterTanggal;
                        $tautan = 'admin-kunjungan.php' . (!empty($p) ? '?' . http_build_query($p) : '');
                    ?>
                        <a href="<?= htmlspecialchars($tautan); ?>" class="filter-tab <?= $statusFilter === $nilai ? 'active' : ''; ?>"><?= $label; ?></a>
                    <?php endforeach; ?>
                </div>

                <form action="admin-kunjungan.php" method="GET" class="search-form">
                    <?php if ($statusFilter !== 'semua'): ?>
                        <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter); ?>">
                    <?php endif; ?>
                    <input type="text" name="q" class="input-ctrl" placeholder="Cari nama, kelas, keperluan..." value="<?= htmlspecialchars($cariQ); ?>" aria-label="Cari kunjungan">
                    <input type="date" name="tanggal" class="input-ctrl" value="<?= htmlspecialchars($filterTanggal); ?>" aria-label="Filter tanggal rencana">
                    <button type="submit" class="btn-aksi" style="background: #2563eb; color: #ffffff; padding: 9px 16px;">Terapkan</button>
                    <?php if ($cariQ !== '' || $filterTanggal !== ''): ?>
                        <a href="admin-kunjungan.php<?= $statusFilter !== 'semua' ? '?status=' . htmlspecialchars($statusFilter) : ''; ?>" class="btn-aksi" style="background: var(--line); color: var(--muted); text-decoration: none; display: inline-flex; align-items: center; padding: 9px 16px; box-sizing: border-box;">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-wrap cards-mobile" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 12px;">
                <table class="data">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pemohon</th>
                            <th>Keperluan</th>
                            <th>Tanggal Rencana</th>
                            <th>Status</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftarKunjungan)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 28px; color: var(--muted);">
                                    <?php if ($cariQ !== '' || $filterTanggal !== '' || $statusFilter !== 'semua'): ?>
                                        Tidak ada kunjungan yang cocok dengan filter ini.
                                    <?php else: ?>
                                        Belum ada pengajuan kunjungan dari siswa.
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftarKunjungan as $knj): ?>
                                <?php
                                $statusK = $knj['status'] ?? 'Menunggu';
                                $badgeK = $statusK === 'Disetujui' ? 'disetujui' : ($statusK === 'Ditolak' ? 'ditolak' : 'menunggu');
                                $tglRencana = $knj['tgl_rencana'] ?? '';
                                $catatanK = trim((string)($knj['catatan'] ?? ''));
                                ?>
                                <tr>
                                    <td><strong>KNJ-<?= str_pad((string)$knj['KunjunganID'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td>
                                        <strong><?= htmlspecialchars($knj['nama']); ?></strong>
                                        <div style="font-size: 11px; color: var(--muted); margin-top: 2px;">
                                            Kelas <?= htmlspecialchars($knj['kelas']); ?>
                                        </div>
                                        <?php if (!empty($knj['nama_akun']) && $knj['nama_akun'] !== $knj['nama']): ?>
                                            <div style="font-size: 11px; color: var(--muted);">Akun: <?= htmlspecialchars($knj['nama_akun']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($knj['keperluan'] ?? 'Kunjungan Perpustakaan'); ?>
                                        <?php if ($catatanK !== ''): ?>
                                            <div style="font-size: 11px; color: var(--muted); margin-top: 2px;">
                                                Catatan admin: <?= htmlspecialchars($catatanK); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= $tglRencana !== '' ? date('d M Y', strtotime($tglRencana)) : '-'; ?>
                                        <?php if ($tglRencana === $tanggalHariIni): ?>
                                            <span class="chip-hariini">Hari ini</span>
                                        <?php elseif ($tglRencana !== '' && $tglRencana < $tanggalHariIni && $statusK === 'Menunggu'): ?>
                                            <span class="teks-lewat">Tanggal sudah lewat</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge-status badge-<?= $badgeK; ?>"><?= htmlspecialchars($statusK); ?></span>
                                    </td>
                                    <td style="text-align: center;">
                                        <form action="admin-kunjungan.php" method="POST" style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; flex-wrap: wrap;">
                                            <input type="hidden" name="action" value="kunjungan">
                                            <input type="hidden" name="kunjungan_id" value="<?= (int)$knj['KunjunganID']; ?>">
                                            <input type="hidden" name="filter_status" value="<?= htmlspecialchars($statusFilter); ?>">
                                            <input type="hidden" name="filter_q" value="<?= htmlspecialchars($cariQ); ?>">
                                            <input type="hidden" name="filter_tanggal" value="<?= htmlspecialchars($filterTanggal); ?>">

                                            <?php if ($statusK === 'Menunggu'): ?>
                                                <input type="text" name="catatan" class="catatan-input" placeholder="Catatan (opsional)" maxlength="200" aria-label="Catatan untuk siswa">
                                                <button type="submit" name="keputusan" value="Setujui" class="btn-aksi btn-setuju">Setujui</button>
                                                <button type="submit" name="keputusan" value="Tolak" class="btn-aksi btn-tolak" onclick="return confirm('Tolak pengajuan kunjungan ini?');">Tolak</button>
                                            <?php elseif ($statusK === 'Disetujui'): ?>
                                                <button type="submit" name="keputusan" value="Tolak" class="btn-aksi btn-tolak" onclick="return confirm('Ubah status menjadi Ditolak?');">Ubah jadi Ditolak</button>
                                            <?php else: ?>
                                                <button type="submit" name="keputusan" value="Setujui" class="btn-aksi btn-setuju" onclick="return confirm('Ubah status menjadi Disetujui?');">Ubah jadi Disetujui</button>
                                            <?php endif; ?>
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

    <!-- FOOTER NAVY LENGKAP 3 KOLOM ADMIN -->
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
                        <a href="admin-transaksi.php" class="footer-navy-link">Kelola transaksi</a>
                    </li>
                    <li>
                        <a href="admin-pengguna.php" class="footer-navy-link">Data Siswa</a>
                    </li>
                </ul>
            </nav>

            <!-- Kolom 3: Tautan -->
            <nav aria-label="Tautan cepat">
                <h2 class="footer-navy-heading">TAUTAN</h2>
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

        <!-- Baris Bawah Copyright & Tombol Kembali ke Atas -->
        <div class="container footer-navy-bottom" style="margin-top:35px; padding:20px 0;">
            <div>
                <p class="footer-navy-title">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
                <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
            </div>
            <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
        </div>
    </footer>

    <!-- SCRIPT TEMA: FUNGSI TOGGLE DAN SINKRONISASI -->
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