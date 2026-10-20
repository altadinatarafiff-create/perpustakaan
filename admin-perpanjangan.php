
<?php
session_start();
require_once __DIR__ . '/koneksi.php';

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
                SELECT PeminjamanID, status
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
$statusPermintaan = '';

$stmt->bind_result($idPeminjaman, $statusPermintaan);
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

                        $pesan = 'Pengajuan berhasil disetujui. Batas pengembalian bertambah 3 hari.';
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
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permintaan Perpanjangan | Admin SKaju</title>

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

        /* Dark mode variables - Even darker Navy background with Gold/White text */
        html.dark-mode {
            --pp-bg: #080d1a;       /* Even darker navy - almost black */
            --pp-card: #0c1526;     /* Very dark navy card */
            --pp-text: #f1f5f9;     /* White text */
            --pp-muted: #fbbf24;    /* Gold for muted text */
            --pp-border: #152540;   /* Dark navy border */
            --pp-primary: #fbbf24;  /* Gold primary */
            --pp-primary-light: #152540;  /* Dark navy for primary light */
            --pp-green: #4ade80;
            --pp-green-light: #052e1f;
            --pp-red: #f87171;
            --pp-red-light: #450a0a;
            --pp-orange: #fbbf24;   /* Gold for orange */
            --pp-orange-light: #152540;   /* Dark navy for orange light */
            --pp-shadow: 0 8px 30px rgba(0, 0, 0, .7);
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

        /* Dark mode overrides - Even Darker Navy/Gold/White theme */
        html.dark-mode .notice.info {
            background: #0f1a35;
            border-color: #fbbf24;
            color: #f1f5f9;
        }

        html.dark-mode .notice.success {
            background: #052e1f;
            border-color: #fbbf24;
            color: #4ade80;
        }

        html.dark-mode .notice.error {
            background: #450a0a;
            border-color: #fbbf24;
            color: #f87171;
        }

        html.dark-mode .panel-total {
            background: #0f1a35;
            color: #fbbf24;
        }

        html.dark-mode th {
            background: #0c1526;
            color: #fbbf24;
            border-bottom-color: #152540;
        }

        html.dark-mode td {
            background: #0c1526;
            color: #f1f5f9;
            border-bottom-color: #152540;
        }

        html.dark-mode tbody tr:hover td {
            background: #101d33;
        }

        html.dark-mode tbody tr {
            background: transparent;
        }

        html.dark-mode .finished {
            color: #f1f5f9;
        }

        html.dark-mode .empty-icon {
            background: #0f1a35;
            color: #fbbf24;
        }

        html.dark-mode .heading-count {
            border-color: var(--pp-border);
            background: var(--pp-card);
            color: #fbbf24;
        }

        html.dark-mode .heading-count i {
            color: #fbbf24;
        }

        html.dark-mode .summary-card {
            border-color: var(--pp-border);
            background: var(--pp-card);
        }

        html.dark-mode .summary-label {
            color: #fbbf24;
        }

        html.dark-mode .summary-value {
            color: #f1f5f9;
        }

        html.dark-mode .student-name {
            color: #f1f5f9;
        }

        html.dark-mode .book-name {
            color: #f1f5f9;
        }

        html.dark-mode .date-text {
            color: #f1f5f9;
        }

        html.dark-mode .date-due {
            color: #f1f5f9;
        }

        html.dark-mode .finished {
            color: #f1f5f9;
        }

        html.dark-mode .table-wrap {
            background: var(--pp-card);
            border-radius: 0 0 17px 17px;
        }

        html.dark-mode .panel {
            background: var(--pp-card);
            border-color: var(--pp-border);
        }

        html.dark-mode .panel-header {
            border-bottom-color: var(--pp-border);
            background: var(--pp-card);
        }

        html.dark-mode .status.pending {
            background: var(--pp-orange-light);
            color: var(--pp-orange);
        }

        html.dark-mode .status.diterima {
            background: var(--pp-green-light);
            color: var(--pp-green);
        }

        html.dark-mode .status.ditolak {
            background: var(--pp-red-light);
            color: var(--pp-red);
        }

        html.dark-mode .heading-icon {
            background: var(--pp-primary-light);
            color: var(--pp-primary);
        }

        html.dark-mode .student-avatar {
            background: var(--pp-primary-light);
            color: var(--pp-primary);
        }

        html.dark-mode .panel {
            border-color: var(--pp-border);
            background: var(--pp-card);
        }

        html.dark-mode .panel-header {
            border-bottom-color: var(--pp-border);
        }

        html.dark-mode .panel-title {
            color: #f1f5f9;
        }

        html.dark-mode .panel-description {
            color: #fbbf24;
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
                <i class="bi bi-calendar2-check"></i>
            </div>

            <div>
                <h1>Permintaan Perpanjangan Buku</h1>
                <p class="sub">
                    Kelola pengajuan siswa dan perpanjang
                    batas pengembalian buku selama 3 hari.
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
                <span class="summary-label">Menunggu Persetujuan</span>
                <span class="summary-value"><?= $jumlahPending ?></span>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon green">
                <i class="bi bi-check-circle"></i>
            </div>
            <div>
                <span class="summary-label">Pengajuan Diterima</span>
                <span class="summary-value"><?= $jumlahDiterima ?></span>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon red">
                <i class="bi bi-x-circle"></i>
            </div>
            <div>
                <span class="summary-label">Pengajuan Ditolak</span>
                <span class="summary-value"><?= $jumlahDitolak ?></span>
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Daftar Pengajuan</h2>
                <p class="panel-description">
                    Pengajuan yang menunggu persetujuan ditampilkan terlebih dahulu.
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
                <?php if (empty($dataPerpanjangan)): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty">
                                <div class="empty-icon">
                                    <i class="bi bi-inbox"></i>
                                </div>
                                <div class="empty-title">Belum Ada Pengajuan</div>
                                <div class="empty-description">
                                    Pengajuan perpanjangan dari siswa akan muncul di sini.
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($dataPerpanjangan as $baris): ?>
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
                                        <i class="bi bi-check-circle-fill"></i> Diterima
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
                                            onsubmit="return confirm('Setujui perpanjangan buku ini selama 3 hari?')"
                                        >
                                            <input
                                                type="hidden"
                                                name="perpanjangan_id"
                                                value="<?= (int)$baris['PerpanjanganID'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn yes"
                                                name="aksi"
                                                value="terima"
                                            >
                                                <i class="bi bi-check-lg"></i>
                                                Terima
                                            </button>
                                        </form>

                                        <form
                                            method="post"
                                            class="action-form"
                                            onsubmit="return confirm('Yakin ingin menolak pengajuan ini?')"
                                        >
                                            <input
                                                type="hidden"
                                                name="perpanjangan_id"
                                                value="<?= (int)$baris['PerpanjanganID'] ?>"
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

<script>
function updateThemeIcon() {
    const sunIcon = document.getElementById('sunIcon');
    const moonIcon = document.getElementById('moonIcon');
    if (!sunIcon || !moonIcon) return;

    if (document.documentElement.classList.contains('dark-mode')) {
        sunIcon.style.display = 'block';
        moonIcon.style.display = 'none';
    } else {
        sunIcon.style.display = 'none';
        moonIcon.style.display = 'block';
    }
}

function toggleTheme() {
    const html = document.documentElement;
    const isDark = html.classList.contains('dark-mode');

    if (isDark) {
        html.classList.remove('dark-mode');
        localStorage.setItem('theme', 'light');
    } else {
        html.classList.add('dark-mode');
        localStorage.setItem('theme', 'dark');
    }
    updateThemeIcon();
}

// Initialize theme on page load
(function() {
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        document.documentElement.classList.add('dark-mode');
    }
    updateThemeIcon();
})();
</script>
</body>
</html>