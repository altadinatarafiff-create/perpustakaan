<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';
require_once __DIR__ . '/helper_telepon.php';
require_once __DIR__ . '/excel_helper.php';

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/admin-transaksi.php');

// Cek Login Admin
$roleAdmin = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $roleAdmin !== 'admin') {
    header("Location: login.php");
    exit;
}

// Halaman ini bisa memuat nomor telepon siswa: jangan simpan di cache browser.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Proses aksi persetujuan admin (Peminjaman)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Persetujuan peminjaman buku oleh admin
    if ($action === 'peminjaman') {
        $peminjamanID = (int)($_POST['peminjaman_id'] ?? 0);
        $aksiPinjam = $_POST['aksi_pinjam'] ?? '';

        if ($peminjamanID > 0 && in_array($aksiPinjam, ['setuju', 'tolak', 'kembali', 'rusak_hilang'], true)) {
            $gagalVerifikasi = false;
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("SELECT p.BukuID, p.UserID, p.tgl_jatuh_tempo, p.status_peminjaman, u.telepon, u.telepon_terverifikasi FROM peminjaman p JOIN user u ON p.UserID = u.UserID WHERE p.PeminjamanID = ?");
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
                    // Hanya nomor yang sudah dikonfirmasi admin yang boleh meminjam.
                    $alasanTelepon = alasanTidakBolehPinjam([
                        'telepon' => trim((string)($pinjam['telepon'] ?? '')),
                        'terverifikasi' => (int)($pinjam['telepon_terverifikasi'] ?? 0) === 1,
                    ]);
                    if ($alasanTelepon !== null) {
                        $gagalVerifikasi = true;
                        throw new Exception($alasanTelepon);
                    }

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

                    kirimNotifSiswa($conn, $userIDPeminjam, 'Peminjaman Buku Disetujui', 'Pengajuan peminjaman buku kamu telah disetujui admin. Batas pengembalian adalah 7 hari.', 'sukses', '/perpustakaan/peminjaman-siswa.php');

                } elseif ($aksiPinjam === 'tolak' && $statusLama === 'pending') {
                    $stmt = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'ditolak' WHERE PeminjamanID = ?");
                    $stmt->bind_param("i", $peminjamanID);
                    $stmt->execute();
                    $stmt->close();

                    kirimNotifSiswa($conn, $userIDPeminjam, 'Peminjaman Buku Ditolak', 'Mohon maaf, pengajuan peminjaman buku kamu belum dapat disetujui oleh admin.', 'bahaya', '/perpustakaan/peminjaman-siswa.php');

                } elseif ($aksiPinjam === 'kembali' && $statusLama === 'dipinjam') {
                    $tglJatuhTempo = $pinjam['tgl_jatuh_tempo'] ?? date('Y-m-d');
                    $tglHariIni = date('Y-m-d');

                    $stmt = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'kembali', tgl_kembali = CURDATE() WHERE PeminjamanID = ?");
                    $stmt->bind_param("i", $peminjamanID);
                    $stmt->execute();
                    $stmt->close();

                    $conn->query("UPDATE buku SET stok = stok + 1 WHERE BukuID = " . $bukuID);

                    // Tutup pengajuan pengembalian siswa yang masih menggantung.
                    $conn->query("UPDATE permintaan_pengembalian SET status = 'diterima', tanggal_keputusan = NOW() WHERE PeminjamanID = " . $peminjamanID . " AND status = 'pending'");

                    // Sistem Otomatis Poin & Log: Tepat Waktu (+2) / Telat (-3)
                    if ($tglHariIni <= $tglJatuhTempo) {
                        kelolaPoinSiswa($conn, $userIDPeminjam, 2, "Pengembalian buku tepat waktu");
                    } else {
                        kelolaPoinSiswa($conn, $userIDPeminjam, -3, "Terlambat mengembalikan buku");
                    }

                } elseif ($aksiPinjam === 'rusak_hilang' && $statusLama === 'dipinjam') {
                    // Update status peminjaman menjadi rusak / hilang
                    $stmt = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'hilang', tgl_kembali = CURDATE() WHERE PeminjamanID = ?");
                    $stmt->bind_param("i", $peminjamanID);
                    $stmt->execute();
                    $stmt->close();

                    // Penalti poin siswa (-5 poin) & notifikasi penggantian
                    kelolaPoinSiswa($conn, $userIDPeminjam, -5, "Laporan buku hilang atau rusak (Silakan konfirmasi ke ruang perpustakaan untuk penggantian)");

                    // Tutup pengajuan pengembalian siswa yang masih menggantung.
                    $conn->query("UPDATE permintaan_pengembalian SET status = 'ditolak', catatan_admin = 'Ditutup otomatis: buku dilaporkan hilang atau rusak.', tanggal_keputusan = NOW() WHERE PeminjamanID = " . $peminjamanID . " AND status = 'pending'");

                } else {
                    throw new Exception('Aksi tidak valid untuk status ini.');
                }

                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
                $kodeHasil = $gagalVerifikasi ? 'verifikasi' : 'gagal';
                error_log('Gagal proses peminjaman admin: ' . $e->getMessage());
            }

            header("Location: admin-transaksi.php?hasil=" . ($kodeHasil ?? 'ok'));
            exit;
        }
    }
}

$username = $_SESSION['username'] ?? 'Admin Skaju';
$hasilTransaksi = $_GET['hasil'] ?? '';

// Hitung peminjaman yang menunggu konfirmasi
$peminjamanMenunggu = 0;
$resKonfirm = mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status_peminjaman = 'pending'");
if ($resKonfirm) {
    $peminjamanMenunggu = (int)mysqli_fetch_assoc($resKonfirm)['total'];
}

// Ambil daftar transaksi peminjaman
$peminjamanList = [];
$resPList = mysqli_query($conn, "SELECT p.*, u.nama as nama_user, u.telepon as telepon_user, u.telepon_terverifikasi as telepon_verifikasi_user, b.judul FROM peminjaman p JOIN user u ON p.UserID = u.UserID JOIN buku b ON p.BukuID = b.BukuID ORDER BY p.PeminjamanID DESC");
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

// Unduh statistik peminjaman sebagai berkas Excel (.xlsx)
if (($_GET['export'] ?? '') === 'statistik') {
    $totalBulan = 0;
    foreach ($chartBulan as $b) $totalBulan += (int)$b['c'];

    $baris = [];
    $baris[] = [['v' => 'Statistik Peminjaman Buku', 's' => 1]];
    $baris[] = ['Perpustakaan Skaju SMK Negeri 7 Batam'];
    $baris[] = ['Dicetak', date('d M Y H:i'), 'oleh', $username];
    $baris[] = [];
    $baris[] = [['v' => 'Bulan', 's' => 1], ['v' => 'Jumlah Peminjaman', 's' => 1]];
    foreach ($chartBulan as $b) {
        $baris[] = [$b['label'] . ' ' . substr($b['ym'], 0, 4), (int)$b['c']];
    }
    $baris[] = [['v' => 'Total 6 bulan', 's' => 1], ['v' => $totalBulan, 's' => 1]];
    $baris[] = [];
    $baris[] = [['v' => 'Target Literasi Siswa', 's' => 1]];
    $baris[] = ['Transaksi selesai (dikembalikan)', $litKembali];
    $baris[] = ['Total transaksi 6 bulan', $litTotal];
    $baris[] = ['Capaian', ['v' => $literasiPct / 100, 's' => 2]];

    skaju_kirim_xlsx('statistik-peminjaman-' . date('Y-m-d') . '.xlsx', $baris, [
        'sheet' => 'Statistik Peminjaman',
        'widths' => ['A' => 38, 'B' => 22],
    ]);
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Transaksi | Skaju Pustaka</title>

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
            --bg-body: #FFFDF7;
            --card-bg: #FFFFFF;
            --ink: #17233C;
            --muted: #64748B;
            --line: #E2E8F0;
            --primary: #2563EB;
            --yellow-accent: #FBBF24;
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
            --yellow-accent: #FBBF24;
        }

        body {
            background: var(--bg-body) !important;
            color: var(--ink) !important;
            font-family: var(--font-body);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* KHUSUS MODE GELAP: Aksen Warna Kuning Emas */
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
            box-sizing: border-box;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
        }

        table.data th {
            background: rgba(15, 23, 42, 0.04);
            color: var(--muted);
            border-bottom: 1px solid var(--line);
            text-transform: uppercase;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .5px;
            padding: 14px 18px;
        }

        table.data td {
            border-bottom: 1px solid var(--line);
            color: var(--ink) !important;
            padding: 14px 18px;
            font-size: 13px;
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
        }

        html.dark table.data td,
        html.dark-mode table.data td {
            background: #14233C !important;
            border-bottom-color: rgba(30, 58, 95, 0.6) !important;
            color: #E2E8F0 !important;
        }

        html.dark table.data tr:hover td,
        html.dark-mode table.data tr:hover td {
            background: #1B2E4F !important;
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

        .badge-kembali { 
            background: #e2e8f0; 
            color: #475569; 
        }

        html.dark .badge-kembali,
        html.dark-mode .badge-kembali { 
            background: rgba(71, 85, 105, 0.3); 
            color: #cbd5e1; 
        }

        .badge-hilang {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        html.dark .badge-hilang,
        html.dark-mode .badge-hilang { 
            background: rgba(153, 27, 27, 0.4); 
            color: #fca5a5; 
            border-color: rgba(239, 68, 68, 0.3); 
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

        .stat-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 14px;
        }

        .stat-export {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 14px;
            min-height: 38px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: var(--card-bg);
            color: var(--primary);
            font-family: var(--font-body);
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: background 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
        }

        .stat-export:hover {
            background: rgba(37, 99, 235, 0.08);
            border-color: var(--primary);
        }

        .stat-export:active {
            transform: translateY(1px);
        }

        .stat-export:focus-visible {
            outline: 2px solid var(--primary);
            outline-offset: 2px;
        }

        html.dark .stat-export,
        html.dark-mode .stat-export {
            background: rgba(56, 189, 248, 0.1);
        }

        /* Kolom ID dan aksi transaksi tidak pecah jadi dua baris. */
        .tbl-transaksi th:first-child,
        .tbl-transaksi td:first-child,
        .tbl-transaksi th:last-child,
        .tbl-transaksi td:last-child {
            white-space: nowrap;
        }

        @media (max-width: 900px) {
            #statistik-peminjaman {
                grid-template-columns: 1fr !important;
            }

            .stat-export {
                min-height: 44px;
            }

            #statistik-peminjaman .chart-label {
                font-size: 10px;
                white-space: nowrap;
            }
        }

        @media (max-width: 639px) {
            /* Di ponsel kolom ID tidak lengket supaya tombol aksi tidak tertutup. */
            table.data.tbl-transaksi th:first-child,
            table.data.tbl-transaksi td:first-child {
                position: static;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

    <!-- NAVBAR ADMIN -->
    <?php 
    $adminNama = $username;
    $activePage = 'transaksi';
    require __DIR__ . '/navbar-admin.php'; 
    ?>

    <!-- CONTENT -->
    <main id="atas" class="container" style="flex:1; width:100%; max-width:1200px; margin:0 auto; padding: 32px 16px; box-sizing:border-box;">
        
        <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap:wrap; gap:16px;">
            <div>
                <h1 style="font-family: var(--font-display); font-size: 26px; font-weight: 800; letter-spacing: -0.5px; margin: 0 0 4px;">Kelola Transaksi & Persetujuan</h1>
                <p style="color: var(--muted); font-size: 13px; margin: 0;">Persetujuan peminjaman dan pengembalian buku siswa perpustakaan.</p>
            </div>
            <div style="background: var(--card-bg); border: 1px solid var(--line); padding: 9px 16px; border-radius: 12px; font-size: 13px; font-weight: 700; color: #d97706;">
                Menunggu Konfirmasi: <?= $peminjamanMenunggu; ?>
            </div>
        </div>

        <?php if ($hasilTransaksi === 'verifikasi'): ?>
            <div style="margin-bottom: 18px; padding: 13px 16px; border-radius: 10px; background: #fef3c7; color: #92400e; font-size: 13px; font-weight: 600;">
                Peminjaman belum bisa disetujui: nomor telepon peminjam belum diverifikasi. Konfirmasi nomornya lewat WhatsApp atau telepon, lalu tandai terverifikasi di halaman Data Siswa.
            </div>
        <?php elseif ($hasilTransaksi === 'gagal'): ?>
            <div style="margin-bottom: 18px; padding: 13px 16px; border-radius: 10px; background: #fee2e2; color: #991b1b; font-size: 13px; font-weight: 600;">
                Aksi gagal diproses. Status transaksi mungkin sudah berubah atau stok buku habis.
            </div>
        <?php endif; ?>

        <div id="statistik-peminjaman" style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 24px; scroll-margin-top: 120px;">
            <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
                <div class="stat-head">
                    <h3 style="font-family: var(--font-display); font-size: 16px; font-weight: 800; margin: 0;">Statistik Peminjaman Buku</h3>
                    <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <span style="font-size: 12px; color: var(--muted);">6 Bulan Terakhir (data live)</span>
                        <a class="stat-export" href="admin-transaksi.php?export=statistik">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
                            Unduh Excel
                        </a>
                    </div>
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
                    <h3 style="font-family: var(--font-display); font-size: 16px; font-weight: 800; margin: 0 0 4px;">Target Literasi Siswa</h3>
                    <p style="font-size: 11px; color: var(--muted); margin: 0;">Peminjaman kembali 6 bulan terakhir (data live).</p>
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

        <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); margin-bottom: 24px;">
            <h3 style="font-family: var(--font-display); font-size: 16px; font-weight: 800; margin: 0 0 16px;">Semua Transaksi Peminjaman Buku</h3>

            <div class="table-wrap cards-mobile" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 14px; width: 100%;">
                <table class="data tbl-transaksi">
                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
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
                            <td colspan="6" style="text-align: center; padding: 24px; color: var(--muted);">Belum ada riwayat transaksi peminjaman.</td>
                        </tr>
                        <?php else: ?>
                            <?php
                            $badgePinjam = [
                                'pending' => 'menunggu',
                                'dipinjam' => 'disetujui',
                                'kembali' => 'kembali',
                                'ditolak' => 'ditolak',
                                'hilang' => 'hilang'
                            ];
                            $labelPinjam = [
                                'pending' => 'Menunggu',
                                'menunggu' => 'Menunggu',
                                'dipinjam' => 'Dipinjam',
                                'kembali' => 'Dikembalikan',
                                'dikembalikan' => 'Dikembalikan',
                                'ditolak' => 'Ditolak',
                                'hilang' => 'Hilang / Rusak'
                            ];
                            ?>
                            <?php foreach ($peminjamanList as $trx): ?>
                            <?php
                            $telTrx = trim((string)($trx['telepon_user'] ?? ''));
                            $waTrx = $telTrx !== '' ? preg_replace('/^0/', '62', $telTrx) : '';
                            $waPesanTrx = rawurlencode('Halo ' . $trx['nama_user'] . ', ini Pustakawan Skaju. Kami ingin konfirmasi pengajuan peminjaman buku.');
                            $verifTrx = $telTrx !== '' && (int)($trx['telepon_verifikasi_user'] ?? 0) === 1;
                            ?>
                            <tr>
                                <td><strong style="color:var(--primary);">TRX-0<?= $trx['PeminjamanID']; ?></strong></td>
                                <td>
                                    <?= htmlspecialchars($trx['nama_user']); ?>
                                    <?php if ($trx['status_peminjaman'] === 'pending' && $telTrx !== ''): ?>
                                        <div style="margin-top: 3px; font-size: 11px; color: var(--muted); display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                            <a href="tel:<?= htmlspecialchars($telTrx, ENT_QUOTES); ?>" style="color: inherit; text-decoration: none; white-space: nowrap;"><?= htmlspecialchars($telTrx); ?></a>
                                            <a href="https://wa.me/<?= htmlspecialchars($waTrx, ENT_QUOTES); ?>?text=<?= htmlspecialchars($waPesanTrx, ENT_QUOTES); ?>" target="_blank" rel="noopener" title="Chat WhatsApp" aria-label="Chat WhatsApp" style="color: #16a34a; font-weight: 700; text-decoration: none; display: inline-flex; flex: 0 0 auto;">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($trx['status_peminjaman'] === 'pending'): ?>
                                        <div style="margin-top: 3px; font-size: 10px; font-weight: 700; color: <?= $verifTrx ? '#16a34a' : '#b45309'; ?>;">
                                            <?= $verifTrx ? 'Terverifikasi' : ($telTrx === '' ? 'Nomor kosong' : 'Belum verifikasi'); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= htmlspecialchars($trx['judul']); ?></strong></td>
                                <td><?= htmlspecialchars($trx['tgl_pinjam']); ?></td>
                                <td>
                                    <span class="badge-status badge-<?= $badgePinjam[$trx['status_peminjaman']] ?? 'menunggu'; ?>">
                                        <?= htmlspecialchars($labelPinjam[$trx['status_peminjaman']] ?? ucfirst($trx['status_peminjaman'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($trx['status_peminjaman'] === 'pending'): ?>
                                        <?php if ($verifTrx): ?>
                                            <form action="" method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="peminjaman">
                                                <input type="hidden" name="peminjaman_id" value="<?= (int)$trx['PeminjamanID']; ?>">
                                                <input type="hidden" name="aksi_pinjam" value="setuju">
                                                <button type="submit" style="padding: 6px 12px; background: #dcfce7; color: #166534; border: none; border-radius: 6px; font-weight: 600; font-size: 12px; cursor: pointer;">Setujui</button>
                                            </form>
                                        <?php else: ?>
                                            <a href="admin-pengguna.php?q=<?= urlencode((string)$trx['nama_user']); ?>" class="verify-phone-link" style="display:inline-block; padding: 6px 10px; background: #fef3c7; color: #92400e; border-radius: 6px; font-size: 11px; font-weight: 600; text-decoration: none;" title="Buka Data Siswa untuk mengisi dan memverifikasi nomor">
                                                Verifikasi nomor dulu
                                            </a>
                                        <?php endif; ?>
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
                                        <!-- Tombol Laporan Buku Hilang / Rusak (-5 Poin) -->
                                        <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Konfirmasi bahwa buku ini dinyatakan rusak/hilang? Siswa akan dikenakan denda dan penalti -5 poin.');">
                                            <input type="hidden" name="action" value="peminjaman">
                                            <input type="hidden" name="peminjaman_id" value="<?= (int)$trx['PeminjamanID']; ?>">
                                            <input type="hidden" name="aksi_pinjam" value="rusak_hilang">
                                            <button type="submit" style="padding: 6px 12px; background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; border-radius: 6px; font-weight: 600; font-size: 12px; cursor: pointer; margin-left: 4px;">Rusak/Hilang</button>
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

    <!-- FOOTER NAVY LENGKAP 3 KOLOM -->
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
                        <a href="admin-kunjungan.php" class="footer-navy-link">Jadwal kunjungan kelas</a>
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
        <div class="container footer-navy-bottom" style="margin-top:35px; padding:20px 0;">
            <div>
                <p class="footer-navy-title">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
                <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
            </div>
            <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
        </div>
    </footer>

    <!-- SCRIPT TEMA: FUNGSI TOGGLE DAN SINKRONISASI LENGKAP -->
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