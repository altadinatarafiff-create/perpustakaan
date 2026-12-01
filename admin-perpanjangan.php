<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/admin-perpanjangan.php');

// ========================================
// CEK LOGIN ADMIN
// ========================================
$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');

if (($_SESSION['login'] ?? false) !== true || $role !== 'admin') {
    header('Location: login.php');
    exit;
}

$activePage = 'perpanjangan';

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
// PROSES TERIMA ATAU TOLAK
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPerpanjangan = (int)($_POST['perpanjangan_id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if ($idPerpanjangan <= 0 || !in_array($aksi, ['terima', 'tolak'], true)) {
        $pesan = 'Permintaan tidak valid.';
        $jenisPesan = 'error';
    } else {
        $transaksiAktif = false;

        try {
            $conn->begin_transaction();
            $transaksiAktif = true;

            // Ambil dan kunci data pengajuan.
            $sqlPermintaan = "
                SELECT PeminjamanID, UserID, status
                FROM permintaan_perpanjangan
                WHERE PerpanjanganID = ?
                FOR UPDATE
            ";

            $stmt = $conn->prepare($sqlPermintaan);

            if (!$stmt) {
                throw new Exception('Gagal menyiapkan query pengajuan: ' . $conn->error);
            }

            $stmt->bind_param('i', $idPerpanjangan);

            if (!$stmt->execute()) {
                $error = $stmt->error;
                $stmt->close();
                throw new Exception('Gagal mengambil pengajuan: ' . $error);
            }

            $idPeminjaman = 0;
            $userID = 0;
            $statusPermintaan = '';

            $stmt->bind_result($idPeminjaman, $userID, $statusPermintaan);
            $permintaanDitemukan = $stmt->fetch();
            $stmt->close();

            if (!$permintaanDitemukan || strtolower((string)$statusPermintaan) !== 'pending') {
                $conn->rollback();
                $transaksiAktif = false;

                $pesan = 'Permintaan tidak ditemukan atau sudah diproses.';
                $jenisPesan = 'error';
            } elseif ($aksi === 'terima') {
                // Pastikan peminjaman masih berstatus dipinjam.
                $stmt = $conn->prepare("
                    SELECT status_peminjaman
                    FROM peminjaman
                    WHERE PeminjamanID = ?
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

                $stmt->bind_result($statusPeminjaman);
                $peminjamanDitemukan = $stmt->fetch();
                $stmt->close();

                if (
                    !$peminjamanDitemukan ||
                    strtolower((string)$statusPeminjaman) !== 'dipinjam'
                ) {
                    $conn->rollback();
                    $transaksiAktif = false;

                    $pesan = 'Peminjaman tidak ditemukan atau statusnya bukan dipinjam.';
                    $jenisPesan = 'error';
                } else {
                    // Ambil durasi_hari dari permintaan_perpanjangan
                    $durasiHari = 0; // inisialisasi awal
                    $stmt = $conn->prepare("
                        SELECT durasi_hari FROM permintaan_perpanjangan
                        WHERE PerpanjanganID = ?
                    ");
                    if (!$stmt) {
                        throw new Exception('Gagal menyiapkan query durasi: ' . $conn->error);
                    }
                    $stmt->bind_param('i', $idPerpanjangan);
                    $stmt->execute();
                    $stmt->bind_result($durasiHari);
                    $stmt->fetch();
                    $stmt->close();
                    
                    if ($durasiHari < 1) $durasiHari = 3; // fallback

                    // Tambah masa peminjaman sesuai durasi yang diminta.
                    $stmt = $conn->prepare("
                        UPDATE peminjaman
                        SET tgl_jatuh_tempo = DATE_ADD(tgl_jatuh_tempo, INTERVAL ? DAY)
                        WHERE PeminjamanID = ?
                          AND LOWER(status_peminjaman) = 'dipinjam'
                          AND tgl_jatuh_tempo IS NOT NULL
                    ");

                    if (!$stmt) {
                        throw new Exception('Gagal menyiapkan perpanjangan: ' . $conn->error);
                    }

                    $stmt->bind_param('ii', $durasiHari, $idPeminjaman);

                    if (!$stmt->execute()) {
                        $error = $stmt->error;
                        $stmt->close();
                        throw new Exception('Gagal memperbarui tanggal pengembalian: ' . $error);
                    }

                    $jumlahDiubah = $stmt->affected_rows;
                    $stmt->close();

                    if ($jumlahDiubah < 1) {
                        $conn->rollback();
                        $transaksiAktif = false;

                        $pesan = 'Batas pengembalian gagal diperbarui. Periksa tanggal dan status peminjaman.';
                        $jenisPesan = 'error';
                    } else {
                        // Tandai pengajuan sebagai diterima.
                        $statusBaru = 'diterima';

                        $stmt = $conn->prepare("
                            UPDATE permintaan_perpanjangan
                            SET status = ?, tanggal_keputusan = NOW()
                            WHERE PerpanjanganID = ?
                        ");

                        if (!$stmt) {
                            throw new Exception('Gagal menyiapkan status pengajuan: ' . $conn->error);
                        }

                        $stmt->bind_param('si', $statusBaru, $idPerpanjangan);

                        if (!$stmt->execute()) {
                            $error = $stmt->error;
                            $stmt->close();
                            throw new Exception('Gagal menyimpan status pengajuan: ' . $error);
                        }

                        $stmt->close();

                        $conn->commit();
                        $transaksiAktif = false;

                        // Notifikasi ke siswa bahwa perpanjangan disetujui
                        kirimNotifSiswa(
                            $conn,
                            $userID,
                            'Perpanjangan Buku Disetujui',
                            'Permintaan perpanjangan buku kamu telah disetujui admin. Batas pengembalian bertambah ' . $durasiHari . ' hari.',
                            'sukses',
                            '/perpustakaan/peminjaman-siswa.php'
                        );

                        $pesan = 'Pengajuan berhasil disetujui. Batas pengembalian bertambah ' . $durasiHari . ' hari.';
                        $jenisPesan = 'success';
                    }
                }
            } else {
                // Proses penolakan tanpa catatan admin.
                $statusBaru = 'ditolak';

                $stmt = $conn->prepare("
                    UPDATE permintaan_perpanjangan
                    SET status = ?, tanggal_keputusan = NOW()
                    WHERE PerpanjanganID = ?
                ");

                if (!$stmt) {
                    throw new Exception('Gagal menyiapkan penolakan: ' . $conn->error);
                }

                $stmt->bind_param('si', $statusBaru, $idPerpanjangan);

                if (!$stmt->execute()) {
                    $error = $stmt->error;
                    $stmt->close();
                    throw new Exception('Gagal menolak pengajuan: ' . $error);
                }

                $stmt->close();

                $conn->commit();
                $transaksiAktif = false;

                // Notifikasi ke siswa bahwa perpanjangan ditolak
                kirimNotifSiswa(
                    $conn,
                    $userID,
                    'Perpanjangan Buku Ditolak',
                    'Mohon maaf, permintaan perpanjangan buku kamu tidak disetujui oleh admin.',
                    'bahaya',
                    '/perpustakaan/peminjaman-siswa.php'
                );

                $pesan = 'Pengajuan perpanjangan berhasil ditolak.';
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

            error_log('admin-perpanjangan.php: ' . $exception->getMessage());

            $pesan = 'Terjadi kesalahan saat memproses pengajuan. Periksa struktur tabel dan kolom database.';
            $jenisPesan = 'error';
        }
    }
}

// ========================================
// AMBIL DATA PERPANJANGAN
// ========================================
$dataPerpanjangan = [];

$sql = "
    SELECT
        pp.PerpanjanganID,
        pp.PeminjamanID,
        pp.UserID,
        pp.tanggal_pengajuan,
        pp.status,
        p.tgl_pinjam,
        p.tgl_jatuh_tempo,
        p.status_peminjaman,
        b.judul,
        u.nama AS nama_siswa
    FROM permintaan_perpanjangan AS pp
    INNER JOIN peminjaman AS p
        ON p.PeminjamanID = pp.PeminjamanID
    INNER JOIN buku AS b
        ON b.BukuID = p.BukuID
    LEFT JOIN user AS u
        ON u.UserID = pp.UserID
    ORDER BY
        CASE WHEN pp.status = 'pending' THEN 0 ELSE 1 END,
        pp.tanggal_pengajuan DESC
";

try {
    $hasilQuery = $conn->query($sql);

    while ($baris = $hasilQuery->fetch_assoc()) {
        $dataPerpanjangan[] = $baris;
    }

    $hasilQuery->free();
} catch (Throwable $exception) {
    error_log('Query perpanjangan: ' . $exception->getMessage());

    $pesan = 'Data tidak dapat ditampilkan. Periksa nama tabel dan kolom database.';
    $jenisPesan = 'error';
}

// ========================================
// HITUNG STATUS PENGAJUAN
// ========================================
$totalPengajuan = count($dataPerpanjangan);
$jumlahPending = 0;
$jumlahDiterima = 0;
$jumlahDitolak = 0;

foreach ($dataPerpanjangan as $item) {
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
    <title>Permintaan Perpanjangan | Skaju Pustaka</title>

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
            --bg-body: #080d1a;
            --card-bg: #0c1526;
            --ink: #f1f5f9;
            --muted: #94a3b8;
            --line: #152540;
            --yellow-accent: #fbbf24;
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
            background: rgba(12, 21, 38, 0.95) !important;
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
        html.dark-mode h2,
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
            background: rgba(0, 0, 0, 0.02);
            color: var(--muted);
            border-bottom: 1px solid var(--line);
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
        }

        html.dark .table-wrap,
        html.dark-mode .table-wrap {
            background: #0c1526 !important;
            border-color: #152540 !important;
        }

        html.dark table.data th,
        html.dark-mode table.data th {
            background: #0b132b !important;
            border-bottom: 1px solid #152540 !important;
            color: #fbbf24 !important;
        }

        table.data td {
            border-bottom: 1px solid var(--line);
            color: var(--ink) !important;
        }

        html.dark table.data td,
        html.dark-mode table.data td {
            background: #0c1526 !important;
            color: #f8fafc !important;
            border-bottom: 1px solid #152540 !important;
        }

        html.dark table.data tr:hover td,
        html.dark-mode table.data tr:hover td {
            background: #101d33 !important;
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

        /* ---------- Ikon aksi admin (mirip Data Siswa) ---------- */
        .perpanjang-ico {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            min-width: 34px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.2s;
            padding: 0;
        }
        .perpanjang-ico svg {
            width: 16px;
            height: 16px;
            display: block;
        }
        .perpanjang-ico--terima {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        html.dark .perpanjang-ico--terima,
        html.dark-mode .perpanjang-ico--terima {
            background: rgba(22, 101, 52, 0.3);
            border-color: rgba(34, 197, 94, 0.35);
            color: #4ade80;
        }
        .perpanjang-ico--terima:hover {
            background: #bbf7d0;
            transform: translateY(-1px);
        }
        html.dark .perpanjang-ico--terima:hover,
        html.dark-mode .perpanjang-ico--terima:hover {
            background: rgba(22, 101, 52, 0.45);
        }

        .perpanjang-ico--tolak {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        html.dark .perpanjang-ico--tolak,
        html.dark-mode .perpanjang-ico--tolak {
            background: rgba(153, 27, 27, 0.3);
            border-color: rgba(153, 27, 27, 0.35);
            color: #fca5a5;
        }
        .perpanjang-ico--tolak:hover {
            background: #fecaca;
            transform: translateY(-1px);
        }
        html.dark .perpanjang-ico--tolak:hover,
        html.dark-mode .perpanjang-ico--tolak:hover {
            background: rgba(153, 27, 27, 0.45);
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
                <h1 style="font-family: var(--font-display); font-size: 26px; font-weight: 800; letter-spacing: -0.5px;">Permintaan Perpanjangan Buku</h1>
                <p class="page-subtitle" style="font-size: 13px; margin-top: 4px;">Kelola pengajuan siswa dan perpanjang batas pengembalian buku sesuai durasi yang diminta.</p>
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

        <section id="statistik-perpanjangan" class="stat-grid-mobile stat-grid-mobile--3" aria-label="Statistik pengajuan perpanjangan" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 24px; scroll-margin-top: 120px;">
            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #d97706;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Menunggu Persetujuan</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #d97706;"><?= $jumlahPending ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Belum diproses admin</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #16a34a;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Pengajuan Diterima</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #16a34a;"><?= $jumlahDiterima ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Sudah diperpanjang</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #dc2626;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Pengajuan Ditolak</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #dc2626;"><?= $jumlahDitolak ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Tidak diperpanjang</div>
            </div>
        </section>

        <section class="card-table" aria-labelledby="judul-daftar-perpanjangan" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
                <div>
                    <h2 id="judul-daftar-perpanjangan" style="font-family: var(--font-display); font-size: 16px; font-weight: 800; margin: 0;">Daftar Pengajuan</h2>
                    <p style="font-size: 12px; color: var(--muted); margin: 4px 0 0;">Pengajuan yang menunggu persetujuan ditampilkan terlebih dahulu.</p>
                </div>
                <span style="background: var(--card-bg); border: 1px solid var(--line); padding: 7px 11px; border-radius: 9px; font-size: 12px; font-weight: 700; color: var(--muted);"><?= $totalPengajuan ?> Data</span>
            </div>

            <?php if (empty($dataPerpanjangan)): ?>
                <div style="border: 1px solid var(--line); border-radius: 12px; padding: 28px; text-align: center; color: var(--muted);">Belum ada pengajuan perpanjangan dari siswa.</div>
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
                        <?php foreach ($dataPerpanjangan as $baris): ?>
                                <?php
                                $namaSiswa = $baris['nama_siswa'] ?: 'Siswa';
                                $status = strtolower($baris['status'] ?? '');
                                $kelasStatus = $status === 'diterima' ? 'diterima' : ($status === 'ditolak' ? 'ditolak' : 'pending');
                                $labelStatus = $status === 'diterima' ? 'Diterima' : ($status === 'ditolak' ? 'Ditolak' : 'Menunggu');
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
                                                <input type="hidden" name="perpanjangan_id" value="<?= (int)$baris['PerpanjanganID'] ?>">
                                                <button type="submit" name="aksi" value="terima" class="perpanjang-ico perpanjang-ico--terima" title="Setujui perpanjangan" aria-label="Setujui perpanjangan buku" onclick="return confirm('Setujui perpanjangan buku ini?')">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                                </button>
                                                <button type="submit" name="aksi" value="tolak" class="perpanjang-ico perpanjang-ico--tolak" title="Tolak perpanjangan" aria-label="Tolak perpanjangan buku" onclick="return confirm('Yakin ingin menolak pengajuan ini?')">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                                </button>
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