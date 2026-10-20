
<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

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
                    'bahaya'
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
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permintaan Pengembalian | Admin SKaju</title>

    <link rel="stylesheet" href="style-skaju-murni.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --pp-bg: #f5f7fb;
            --pp-card: #ffffff;
            --pp-text: #172033;
            --pp-muted: #778196;
            --pp-border: #e7ebf2;
            --pp-primary: #5145cd;
            --pp-primary-light: #eeecff;
            --pp-green: #16845b;
            --pp-green-light: #e6f7ef;
            --pp-red: #d94645;
            --pp-red-light: #fff0ef;
            --pp-orange: #b7791f;
            --pp-orange-light: #fff5df;
            --pp-shadow: 0 8px 30px rgba(31, 41, 55, .045);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--pp-bg);
            color: var(--pp-text);
            font-family: Inter, Arial, sans-serif;
        }

        .admin-wrap {
            max-width: 1240px;
            margin: 35px auto;
            padding: 0 24px 40px;
        }

        .page-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 26px;
        }

        .heading-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .heading-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            width: 54px;
            height: 54px;
            border-radius: 16px;
            background: var(--pp-primary-light);
            color: var(--pp-primary);
            font-size: 25px;
        }

        .admin-wrap h1 {
            margin: 0 0 7px;
            font-size: 27px;
            font-weight: 800;
            letter-spacing: -.7px;
        }

        .sub {
            margin: 0;
            color: var(--pp-muted);
            font-size: 14px;
            line-height: 1.6;
        }

        .heading-count {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
            padding: 11px 15px;
            border: 1px solid var(--pp-border);
            border-radius: 12px;
            background: var(--pp-card);
            font-size: 13px;
            font-weight: 700;
        }

        .heading-count i {
            color: var(--pp-primary);
            font-size: 17px;
        }

        .notice {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 22px;
            padding: 14px 17px;
            border: 1px solid transparent;
            border-radius: 12px;
            font-size: 13px;
            line-height: 1.6;
        }

        .notice i {
            font-size: 17px;
        }

        .notice.info {
            background: #eef4ff;
            border-color: #dce7ff;
            color: #284a91;
        }

        .notice.success {
            background: var(--pp-green-light);
            border-color: #c7efdc;
            color: var(--pp-green);
        }

        .notice.error {
            background: var(--pp-red-light);
            border-color: #ffd9d6;
            color: var(--pp-red);
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .summary-card {
            display: flex;
            align-items: center;
            gap: 15px;
            min-width: 0;
            padding: 21px;
            border: 1px solid var(--pp-border);
            border-radius: 16px;
            background: var(--pp-card);
            box-shadow: var(--pp-shadow);
        }

        .summary-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 46px;
            height: 46px;
            flex-shrink: 0;
            border-radius: 13px;
            font-size: 21px;
        }

        .summary-icon.orange {
            background: var(--pp-orange-light);
            color: var(--pp-orange);
        }

        .summary-icon.green {
            background: var(--pp-green-light);
            color: var(--pp-green);
        }

        .summary-icon.red {
            background: var(--pp-red-light);
            color: var(--pp-red);
        }

        .summary-label {
            display: block;
            margin-bottom: 5px;
            color: var(--pp-muted);
            font-size: 12px;
            font-weight: 600;
        }

        .summary-value {
            display: block;
            font-size: 25px;
            font-weight: 800;
            line-height: 1.2;
        }

        .panel {
            overflow: hidden;
            border: 1px solid var(--pp-border);
            border-radius: 17px;
            background: var(--pp-card);
            box-shadow: var(--pp-shadow);
        }

        .panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 22px 24px;
            border-bottom: 1px solid var(--pp-border);
        }

        .panel-title {
            margin: 0 0 5px;
            font-size: 16px;
            font-weight: 800;
        }

        .panel-description {
            margin: 0;
            color: var(--pp-muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .panel-total {
            padding: 7px 11px;
            border-radius: 9px;
            background: #f1f3f9;
            color: #525d72;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 950px;
            border-collapse: collapse;
        }

        th, td {
            padding: 17px 18px;
            border-bottom: 1px solid #edf0f5;
            text-align: left;
            vertical-align: middle;
            font-size: 12px;
        }

        th {
            background: #fafbfe;
            color: #778196;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .45px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        tbody tr {
            transition: background .2s ease;
        }

        tbody tr:hover {
            background: #fafaff;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .student-info {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 125px;
        }

        .student-avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            flex-shrink: 0;
            border-radius: 11px;
            background: var(--pp-primary-light);
            color: var(--pp-primary);
            font-size: 14px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .student-name {
            color: var(--pp-text);
            font-size: 12px;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .book-name {
            max-width: 205px;
            color: var(--pp-text);
            font-size: 12px;
            font-weight: 700;
            line-height: 1.6;
        }

        .date-text {
            color: #515d72;
            font-size: 12px;
            white-space: nowrap;
        }

        .date-due {
            color: var(--pp-text);
            font-weight: 700;
        }

        .status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 10px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 800;
            white-space: nowrap;
        }

        .status.pending {
            background: var(--pp-orange-light);
            color: var(--pp-orange);
        }

        .status.diterima {
            background: var(--pp-green-light);
            color: var(--pp-green);
        }

        .status.ditolak {
            background: var(--pp-red-light);
            color: var(--pp-red);
        }

        .action-group {
            display: flex;
            align-items: center;
            gap: 7px;
            white-space: nowrap;
        }

        .action-form {
            display: inline-flex;
            margin: 0;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border: 0;
            border-radius: 9px;
            padding: 10px 12px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
            transition: transform .15s ease, filter .15s ease;
        }

        .btn:hover {
            filter: brightness(.96);
            transform: translateY(-1px);
        }

        .btn:active {
            transform: translateY(0);
        }

        .yes {
            background: var(--pp-green-light);
            color: var(--pp-green);
        }

        .no {
            background: var(--pp-red-light);
            color: var(--pp-red);
        }

        .finished {
            color: #8992a3;
            font-size: 12px;
            font-weight: 700;
        }

        .empty {
            padding: 55px 20px;
            text-align: center;
        }

        .empty-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 62px;
            height: 62px;
            margin: 0 auto 16px;
            border-radius: 19px;
            background: #f1f3f9;
            color: #8992a3;
            font-size: 27px;
        }

        .empty-title {
            margin-bottom: 7px;
            font-size: 15px;
            font-weight: 800;
        }

        .empty-description {
            color: var(--pp-muted);
            font-size: 12px;
            line-height: 1.7;
        }

        @media (max-width: 760px) {
            .admin-wrap {
                margin: 25px auto;
                padding: 0 15px 30px;
            }

            .page-heading {
                align-items: flex-start;
                flex-direction: column;
                gap: 15px;
            }

            .admin-wrap h1 {
                font-size: 23px;
            }

            .heading-icon {
                width: 46px;
                height: 46px;
                border-radius: 13px;
                font-size: 22px;
            }

            .summary-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .summary-card {
                padding: 17px;
            }

            .summary-value {
                font-size: 22px;
            }

            .panel-header {
                align-items: flex-start;
                padding: 18px;
            }

            th, td {
                padding: 14px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                transition: none !important;
            }
        }
    </style>
</head>

<body>

<?php
if (is_file(__DIR__ . '/Navbar-admin.php')) {
    require __DIR__ . '/Navbar-admin.php';
}
?>

<main class="admin-wrap">

    <div class="page-heading">
        <div class="heading-left">
            <div class="heading-icon">
                <i class="bi bi-box-arrow-in-left"></i>
            </div>

            <div>
                <h1>Permintaan Pengembalian Buku</h1>
                <p class="sub">
                    Konfirmasi buku yang sudah diserahkan siswa.
                    Poin otomatis: +2 tepat waktu, -3 lewat jatuh tempo.
                </p>
            </div>
        </div>

        <div class="heading-count">
            <i class="bi bi-journal-bookmark"></i>
            <?= $totalPengajuan ?> Total Pengajuan
        </div>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="notice <?= e_admin($jenisPesan) ?>">
            <i class="bi bi-info-circle-fill"></i>
            <div><?= e_admin($pesan) ?></div>
        </div>
    <?php endif; ?>

    <section class="summary-grid">
        <div class="summary-card">
            <div class="summary-icon orange">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <div>
                <span class="summary-label">Menunggu Konfirmasi</span>
                <span class="summary-value"><?= $jumlahPending ?></span>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon green">
                <i class="bi bi-check-circle"></i>
            </div>
            <div>
                <span class="summary-label">Sudah Dikonfirmasi</span>
                <span class="summary-value"><?= $jumlahDiterima ?></span>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon red">
                <i class="bi bi-x-circle"></i>
            </div>
            <div>
                <span class="summary-label">Ditolak</span>
                <span class="summary-value"><?= $jumlahDitolak ?></span>
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Daftar Pengajuan</h2>
                <p class="panel-description">
                    Pengajuan yang menunggu konfirmasi ditampilkan terlebih dahulu.
                </p>
            </div>

            <span class="panel-total"><?= $totalPengajuan ?> Data</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Siswa</th>
                        <th>Judul Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Batas Pengembalian</th>
                        <th>Diajukan</th>
                        <th>Status</th>
                        <th>Aksi Admin</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (empty($dataPengembalian)): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty">
                                <div class="empty-icon">
                                    <i class="bi bi-inbox"></i>
                                </div>
                                <div class="empty-title">Belum Ada Pengajuan</div>
                                <div class="empty-description">
                                    Pengajuan pengembalian dari siswa akan muncul di sini.
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($dataPengembalian as $baris): ?>
                        <?php
                        $namaSiswa = $baris['nama_siswa'] ?: 'Siswa';
                        $status = strtolower($baris['status'] ?? '');

                        $kelasStatus = in_array(
                            $status,
                            ['pending', 'diterima', 'ditolak'],
                            true
                        ) ? $status : '';

                        $waktuPengajuan = !empty($baris['tanggal_pengajuan'])
                            ? strtotime($baris['tanggal_pengajuan'])
                            : false;

                        $tanggalPengajuan = $waktuPengajuan
                            ? date('d/m/Y H:i', $waktuPengajuan)
                            : '-';
                        ?>

                        <tr>
                            <td>
                                <div class="student-info">
                                    <div class="student-avatar">
                                        <?= e_admin(strtoupper(substr($namaSiswa, 0, 1))) ?>
                                    </div>
                                    <span class="student-name">
                                        <?= e_admin($namaSiswa) ?>
                                    </span>
                                </div>
                            </td>

                            <td>
                                <div class="book-name">
                                    <?= e_admin($baris['judul']) ?>
                                </div>
                            </td>

                            <td>
                                <span class="date-text">
                                    <?= e_admin($baris['tgl_pinjam'] ?: '-') ?>
                                </span>
                            </td>

                            <td>
                                <span class="date-text date-due">
                                    <?= e_admin($baris['tgl_jatuh_tempo'] ?: '-') ?>
                                </span>
                            </td>

                            <td>
                                <span class="date-text">
                                    <?= e_admin($tanggalPengajuan) ?>
                                </span>
                            </td>

                            <td>
                                <span class="status <?= e_admin($kelasStatus) ?>">
                                    <?php if ($status === 'pending'): ?>
                                        <i class="bi bi-clock"></i> Menunggu
                                    <?php elseif ($status === 'diterima'): ?>
                                        <i class="bi bi-check-circle-fill"></i> Dikonfirmasi
                                    <?php elseif ($status === 'ditolak'): ?>
                                        <i class="bi bi-x-circle-fill"></i> Ditolak
                                    <?php else: ?>
                                        <?= e_admin(ucfirst($status)) ?>
                                    <?php endif; ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($status === 'pending'): ?>
                                    <div class="action-group">
                                        <form
                                            method="post"
                                            class="action-form"
                                            onsubmit="return confirm('Konfirmasi bahwa buku ini sudah diterima kembali?')"
                                        >
                                            <input
                                                type="hidden"
                                                name="pengembalian_id"
                                                value="<?= (int)$baris['PengembalianID'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn yes"
                                                name="aksi"
                                                value="terima"
                                            >
                                                <i class="bi bi-check-lg"></i>
                                                Konfirmasi
                                            </button>
                                        </form>

                                        <form
                                            method="post"
                                            class="action-form"
                                            onsubmit="return confirm('Yakin menolak pengajuan pengembalian ini?')"
                                        >
                                            <input
                                                type="hidden"
                                                name="pengembalian_id"
                                                value="<?= (int)$baris['PengembalianID'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn no"
                                                name="aksi"
                                                value="tolak"
                                            >
                                                <i class="bi bi-x-lg"></i>
                                                Tolak
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="finished">
                                        <i class="bi bi-check2-all"></i>
                                        Selesai
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

</body>
</html>
