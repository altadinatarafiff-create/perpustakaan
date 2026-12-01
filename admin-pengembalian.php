<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/admin-pengembalian.php');

// ========================================
// CEK LOGIN ADMIN
// ========================================
$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');

if (($_SESSION['login'] ?? false) !== true || $role !== 'admin') {
    header('Location: login.php');
    exit;
}

$activePage = 'pengembalian';

// ========================================
// FUNGSI PENGAMAN HTML
// ========================================
function e_admin($nilai)
{
    return htmlspecialchars((string)($nilai ?? ''), ENT_QUOTES, 'UTF-8');
}

// ========================================
// VARIABEL PESAN
// ========================================
$pesan = '';
$jenisPesan = 'info';

// ========================================
// PROSES KONFIRMASI ATAU TOLAK
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPengembalian = (int)($_POST['pengembalian_id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if ($idPengembalian <= 0 || !in_array($aksi, ['terima', 'tolak'], true)) {
        $pesan = 'Permintaan tidak valid.';
        $jenisPesan = 'error';
    } else {
        $transaksiAktif = false;

        try {
            $conn->begin_transaction();
            $transaksiAktif = true;

            // Ambil dan kunci data pengajuan.
            $stmt = $conn->prepare("
                SELECT PeminjamanID, UserID, status
                FROM permintaan_pengembalian
                WHERE PengembalianID = ?
                FOR UPDATE
            ");

            if (!$stmt) {
                throw new Exception('Gagal menyiapkan query pengajuan: ' . $conn->error);
            }

            $stmt->bind_param('i', $idPengembalian);

            if (!$stmt->execute()) {
                $error = $stmt->error;
                $stmt->close();
                throw new Exception('Gagal mengambil pengajuan: ' . $error);
            }

            $stmt->bind_result($idPeminjaman, $idSiswaPemohon, $statusPermintaan);
            $permintaanDitemukan = $stmt->fetch();
            $stmt->close();

            if (!$permintaanDitemukan || strtolower((string)$statusPermintaan) !== 'pending') {
                $conn->rollback();
                $transaksiAktif = false;

                $pesan = 'Permintaan tidak ditemukan atau sudah diproses.';
                $jenisPesan = 'error';
            } elseif ($aksi === 'terima') {
                // Ambil data peminjaman dan pastikan buku masih tercatat dipinjam.
                $stmt = $conn->prepare("
                    SELECT p.BukuID, p.UserID, p.tgl_jatuh_tempo, p.status_peminjaman, b.judul
                    FROM peminjaman p
                    INNER JOIN buku b ON b.BukuID = p.BukuID
                    WHERE p.PeminjamanID = ?
                    FOR UPDATE
                ");

                if (!$stmt) {
                    throw new Exception('Gagal menyiapkan query peminjaman: ' . $conn->error);
                }

                $stmt->bind_param('i', $idPeminjaman);

                if (!$stmt->execute()) {
                    $error = $stmt->error;
                    $stmt->close();
                    throw new Exception('Gagal memeriksa peminjaman: ' . $error);
                }

                $stmt->bind_result($bukuID, $idPeminjam, $tglJatuhTempo, $statusPinjam, $judulBuku);
                $peminjamanDitemukan = $stmt->fetch();
                $stmt->close();

                if (!$peminjamanDitemukan || strtolower((string)$statusPinjam) !== 'dipinjam') {
                    // Peminjaman sudah tidak aktif; tutup pengajuan agar tidak menggantung.
                    $stmt = $conn->prepare("
                        UPDATE permintaan_pengembalian
                        SET status = 'ditolak',
                            catatan_admin = 'Ditutup otomatis: peminjaman sudah tidak aktif.',
                            tanggal_keputusan = NOW()
                        WHERE PengembalianID = ?
                    ");

                    if (!$stmt) {
                        throw new Exception('Gagal menyiapkan penutupan pengajuan: ' . $conn->error);
                    }

                    $stmt->bind_param('i', $idPengembalian);
                    $stmt->execute();
                    $stmt->close();

                    $conn->commit();
                    $transaksiAktif = false;

                    $pesan = 'Peminjaman sudah tidak aktif, pengajuan ditutup otomatis.';
                    $jenisPesan = 'info';
                } else {
                    // Tandai buku kembali.
                    $stmt = $conn->prepare("
                        UPDATE peminjaman
                        SET status_peminjaman = 'kembali', tgl_kembali = CURDATE()
                        WHERE PeminjamanID = ?
                    ");

                    if (!$stmt) {
                        throw new Exception('Gagal menyiapkan konfirmasi kembali: ' . $conn->error);
                    }

                    $stmt->bind_param('i', $idPeminjaman);
                    $stmt->execute();
                    $stmt->close();

                    $conn->query("UPDATE buku SET stok = stok + 1 WHERE BukuID = " . (int)$bukuID);

                    // Poin otomatis: +2 tepat waktu, -3 terlambat.
                    $tglHariIni = date('Y-m-d');
                    if (!empty($tglJatuhTempo) && $tglHariIni <= $tglJatuhTempo) {
                        kelolaPoinSiswa($conn, (int)$idPeminjam, 2, "Pengembalian buku tepat waktu");
                    } else {
                        kelolaPoinSiswa($conn, (int)$idPeminjam, -3, "Terlambat mengembalikan buku");
                    }

                    $stmt = $conn->prepare("
                        UPDATE permintaan_pengembalian
                        SET status = 'diterima', tanggal_keputusan = NOW()
                        WHERE PengembalianID = ?
                    ");

                    if (!$stmt) {
                        throw new Exception('Gagal menyiapkan status pengajuan: ' . $conn->error);
                    }

                    $stmt->bind_param('i', $idPengembalian);
                    $stmt->execute();
                    $stmt->close();

                    $conn->commit();
                    $transaksiAktif = false;

                    $pesan = 'Pengembalian buku "' . $judulBuku . '" berhasil dikonfirmasi. Poin siswa sudah dihitung otomatis.';
                    $jenisPesan = 'success';
                }
            } else {
                // Proses penolakan.
                $statusBaru = 'ditolak';

                $stmt = $conn->prepare("
                    UPDATE permintaan_pengembalian
                    SET status = ?, tanggal_keputusan = NOW()
                    WHERE PengembalianID = ?
                ");

                if (!$stmt) {
                    throw new Exception('Gagal menyiapkan penolakan: ' . $conn->error);
                }

                $stmt->bind_param('si', $statusBaru, $idPengembalian);

                if (!$stmt->execute()) {
                    $error = $stmt->error;
                    $stmt->close();
                    throw new Exception('Gagal menolak pengajuan: ' . $error);
                }

                $stmt->close();

                kirimNotifSiswa(
                    $conn,
                    (int)$idSiswaPemohon,
                    'Pengajuan Pengembalian Ditolak',
                    'Pengajuan pengembalian buku kamu ditolak admin. Buku masih tercatat dipinjam, silakan konfirmasi ke ruang perpustakaan.',
                    'bahaya',
                    '/perpustakaan/peminjaman-siswa.php'
                );

                $conn->commit();
                $transaksiAktif = false;

                $pesan = 'Pengajuan pengembalian berhasil ditolak.';
                $jenisPesan = 'success';
            }
        } catch (Throwable $exception) {
            if ($transaksiAktif) {
                try {
                    $conn->rollback();
                } catch (Throwable $rollbackError) {
                    // Transaksi mungkin sudah dibatalkan.
                }
            }

            error_log('admin-pengembalian.php: ' . $exception->getMessage());

            $pesan = 'Terjadi kesalahan saat memproses pengajuan. Periksa struktur tabel dan kolom database.';
            $jenisPesan = 'error';
        }
    }
}

// ========================================
// AMBIL DATA PENGEMBALIAN
// ========================================
$dataPengembalian = [];

$sql = "
    SELECT
        pg.PengembalianID,
        pg.PeminjamanID,
        pg.UserID,
        pg.tanggal_pengajuan,
        pg.status,
        p.tgl_pinjam,
        p.tgl_jatuh_tempo,
        p.status_peminjaman,
        b.judul,
        u.nama AS nama_siswa
    FROM permintaan_pengembalian AS pg
    INNER JOIN peminjaman AS p
        ON p.PeminjamanID = pg.PeminjamanID
    INNER JOIN buku AS b
        ON b.BukuID = p.BukuID
    LEFT JOIN user AS u
        ON u.UserID = pg.UserID
    ORDER BY
        CASE WHEN pg.status = 'pending' THEN 0 ELSE 1 END,
        pg.tanggal_pengajuan DESC
";

try {
    $hasilQuery = $conn->query($sql);

    while ($baris = $hasilQuery->fetch_assoc()) {
        $dataPengembalian[] = $baris;
    }

    $hasilQuery->free();
} catch (Throwable $exception) {
    error_log('Query pengembalian: ' . $exception->getMessage());

    $pesan = 'Data tidak dapat ditampilkan. Periksa nama tabel dan kolom database.';
    $jenisPesan = 'error';
}

// ========================================
// HITUNG STATUS PENGAJUAN
// ========================================
$totalPengajuan = count($dataPengembalian);
$jumlahPending = 0;
$jumlahDiterima = 0;
$jumlahDitolak = 0;

foreach ($dataPengembalian as $item) {
    $statusHitung = strtolower($item['status'] ?? '');

    if ($statusHitung === 'pending') {
        $jumlahPending++;
    } elseif ($statusHitung === 'diterima') {
        $jumlahDiterima++;
    } elseif ($statusHitung === 'ditolak') {
        $jumlahDitolak++;
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permintaan Pengembalian | Skaju Pustaka</title>

    <link rel="stylesheet" href="style-skaju-murni.css?v=20261109-table3">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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
        html.dark h2,
        html.dark-mode h2 {
            color: var(--yellow-accent) !important;
        }

        .card-table,
        .stat-card {
            background: var(--card-bg) !important;
            border-color: var(--line) !important;
            color: var(--ink) !important;
        }

        table.data th {
            background: rgba(0, 0, 0, 0.02);
            color: var(--muted);
            border-bottom: 1px solid var(--line);
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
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
            white-space: nowrap;
        }

        .badge-pending {
            background: #fef3c7;
            color: #b45309;
        }

        html.dark .badge-pending,
        html.dark-mode .badge-pending {
            background: rgba(180, 83, 9, 0.3);
            color: #fcd34d;
        }

        .badge-diterima {
            background: #dcfce7;
            color: #166534;
        }

        html.dark .badge-diterima,
        html.dark-mode .badge-diterima {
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

        .btn-aksi {
            min-height: 44px;
            padding: 0 16px;
            border: none;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 12px;
            font-family: var(--font-body);
            cursor: pointer;
            transition: opacity 0.2s ease;
        }

        .btn-aksi:hover {
            opacity: 0.85;
        }

        .btn-aksi:focus-visible {
            outline: 2px solid rgba(37, 99, 235, 0.55);
            outline-offset: 2px;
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

        .alert-box {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .alert-box.sukses {
            background: rgba(34, 197, 94, 0.15);
            color: #16a34a;
        }

        .alert-box.error {
            background: rgba(239, 68, 68, 0.15);
            color: #dc2626;
        }

        .alert-box.peringatan {
            background: rgba(245, 158, 11, 0.15);
            color: #b45309;
        }

        .count-pill {
            color: #2563eb;
        }

        html.dark .count-pill,
        html.dark-mode .count-pill {
            color: var(--yellow-accent) !important;
        }

        .page-subtitle {
            color: #566379;
        }

        html.dark .page-subtitle,
        html.dark-mode .page-subtitle {
            color: #cbd5e1;
        }
    </style>
</head>

<body>

<?php
if (is_file(__DIR__ . '/navbar-admin.php')) {
    require __DIR__ . '/navbar-admin.php';
}
?>

    <main id="atas" class="container" style="flex:1; width:100%; max-width:1200px; margin:0 auto; padding: 36px 24px; box-sizing:border-box;">

        <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 16px;">
            <div>
                <h1 style="font-family: var(--font-display); font-size: 26px; font-weight: 800; letter-spacing: -0.5px;">Permintaan Pengembalian Buku</h1>
                <p class="page-subtitle" style="font-size: 13px; margin-top: 4px;">Konfirmasi buku yang sudah diserahkan siswa. Poin otomatis: +2 tepat waktu, -3 lewat jatuh tempo.</p>
            </div>
            <div class="count-pill" style="background: var(--card-bg); border: 1px solid var(--line); padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 600;">
                <?= $totalPengajuan ?> Total Pengajuan
            </div>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="alert-box <?= $jenisPesan === 'success' ? 'sukses' : ($jenisPesan === 'error' ? 'error' : 'peringatan') ?>" role="<?= $jenisPesan === 'error' ? 'alert' : 'status' ?>">
                <?= e_admin($pesan) ?>
            </div>
        <?php endif; ?>

        <section id="statistik-pengembalian" class="stat-grid-mobile stat-grid-mobile--3" aria-label="Statistik pengajuan pengembalian" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 24px; scroll-margin-top: 120px;">
            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #d97706;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Menunggu Konfirmasi</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #d97706;"><?= $jumlahPending ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Belum diproses admin</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #16a34a;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Sudah Dikonfirmasi</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #16a34a;"><?= $jumlahDiterima ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Buku sudah diterima</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #dc2626;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Ditolak</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #dc2626;"><?= $jumlahDitolak ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Pengajuan tidak diterima</div>
            </div>
        </section>

        <section class="card-table" aria-labelledby="judul-daftar-pengembalian" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
                <div>
                    <h2 id="judul-daftar-pengembalian" style="font-family: var(--font-display); font-size: 16px; font-weight: 800; margin: 0;">Daftar Pengajuan</h2>
                    <p style="font-size: 12px; color: var(--muted); margin: 4px 0 0;">Pengajuan yang menunggu konfirmasi ditampilkan terlebih dahulu.</p>
                </div>
                <span style="background: var(--card-bg); border: 1px solid var(--line); padding: 7px 11px; border-radius: 9px; font-size: 12px; font-weight: 700; color: var(--muted);"><?= $totalPengajuan ?> Data</span>
            </div>

            <?php if (empty($dataPengembalian)): ?>
                <div style="border: 1px solid var(--line); border-radius: 12px; padding: 28px; text-align: center; color: var(--muted);">Belum ada pengajuan pengembalian dari siswa.</div>
            <?php else: ?>
                <div class="table-wrap cards-mobile" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 12px;">
                    <table class="data">
                    <thead>
                        <tr>
                            <th scope="col">Siswa</th>
                            <th scope="col">Judul Buku</th>
                            <th scope="col">Tanggal Pinjam</th>
                            <th scope="col">Batas Pengembalian</th>
                            <th scope="col">Diajukan</th>
                            <th scope="col">Status</th>
                            <th scope="col" style="text-align: center;">Aksi Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dataPengembalian as $baris): ?>
                                <?php
                                $namaSiswa = $baris['nama_siswa'] ?: 'Siswa';
                                $status = strtolower($baris['status'] ?? '');
                                $kelasStatus = $status === 'diterima' ? 'diterima' : ($status === 'ditolak' ? 'ditolak' : 'pending');
                                $labelStatus = $status === 'diterima' ? 'Dikonfirmasi' : ($status === 'ditolak' ? 'Ditolak' : 'Menunggu');
                                $waktuPengajuan = !empty($baris['tanggal_pengajuan']) ? strtotime($baris['tanggal_pengajuan']) : false;
                                $tanggalPengajuan = $waktuPengajuan ? date('d M Y H:i', $waktuPengajuan) : '-';
                                ?>
                                <tr>
                                    <td><strong><?= e_admin($namaSiswa) ?></strong></td>
                                    <td><strong><?= e_admin($baris['judul']) ?></strong></td>
                                    <td><?= e_admin($baris['tgl_pinjam'] ? date('d M Y', strtotime($baris['tgl_pinjam'])) : '-') ?></td>
                                    <td><?= e_admin($baris['tgl_jatuh_tempo'] ? date('d M Y', strtotime($baris['tgl_jatuh_tempo'])) : '-') ?></td>
                                    <td><?= e_admin($tanggalPengajuan) ?></td>
                                    <td><span class="badge-status badge-<?= e_admin($kelasStatus) ?>"><?= e_admin($labelStatus) ?></span></td>
                                    <td style="text-align: center;">
                                        <?php if ($status === 'pending'): ?>
                                            <form method="post" style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; flex-wrap: wrap;">
                                                <input type="hidden" name="pengembalian_id" value="<?= (int)$baris['PengembalianID'] ?>">
                                                <button type="submit" name="aksi" value="terima" class="btn-aksi btn-setuju" onclick="return confirm('Konfirmasi bahwa buku ini sudah diterima kembali?')">Konfirmasi</button>
                                                <button type="submit" name="aksi" value="tolak" class="btn-aksi btn-tolak" onclick="return confirm('Yakin menolak pengajuan pengembalian ini?')">Tolak</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="font-size: 12px; color: var(--muted);">Selesai</span>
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