<?php

session_start();

require_once __DIR__ . '/koneksi.php';

/* =========================================
   CEK LOGIN SISWA
========================================= */

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');

if (
    !isset($_SESSION['login']) ||
    $_SESSION['login'] !== true ||
    $role !== 'siswa'
) {
    header("Location: login.php");
    exit;
}

$UserID = (int) ($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'Siswa Skaju';

$activePage = 'peminjaman';

$daftarPeminjaman = [];

$pesanError = '';
$pesanSukses = '';

/* =========================================
   PROSES KEMBALIKAN BUKU
========================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['kembalikan_buku'])
) {

    $PeminjamanID = (int) ($_POST['PeminjamanID'] ?? 0);

    if ($PeminjamanID <= 0) {

        $pesanError = 'Data peminjaman tidak valid.';

    } else {

        $stmtKembali = mysqli_prepare(
            $conn,
            "UPDATE peminjaman
             SET
                status_peminjaman = 'kembali',
                tgl_kembali = NOW()
             WHERE PeminjamanID = ?
             AND UserID = ?
             AND status_peminjaman = 'dipinjam'"
        );

        if ($stmtKembali) {

            mysqli_stmt_bind_param(
                $stmtKembali,
                "ii",
                $PeminjamanID,
                $UserID
            );

            mysqli_stmt_execute($stmtKembali);

            if (mysqli_stmt_affected_rows($stmtKembali) > 0) {

                mysqli_stmt_close($stmtKembali);

                header(
                    "Location: peminjaman-siswa.php?kembali=berhasil"
                );

                exit;
            }

            mysqli_stmt_close($stmtKembali);

            $pesanError =
                'Buku tidak dapat dikembalikan atau sudah dikembalikan.';

        } else {

            $pesanError =
                'Terjadi kesalahan saat memproses pengembalian buku.';
        }
    }
}

/* =========================================
   PESAN SETELAH BERHASIL
========================================= */

if (
    isset($_GET['kembali']) &&
    $_GET['kembali'] === 'berhasil'
) {

    $pesanSukses = 'Buku berhasil dikembalikan.';
}

/* =========================================
   AMBIL DATA PEMINJAMAN SISWA
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        p.PeminjamanID,
        p.BukuID,
        b.judul,
        p.tgl_pinjam,
        p.tgl_jatuh_tempo,
<<<<<<< HEAD
=======
        p.tgl_kembali,
>>>>>>> 7d8a9c23af78757c14ee1d2586d633e921032e27
        p.status_peminjaman
     FROM peminjaman p
     INNER JOIN buku b
        ON p.BukuID = b.BukuID
     WHERE p.UserID = ?
     ORDER BY p.PeminjamanID DESC"
);

if ($stmt) {

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $UserID
    );

    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($hasil)) {

        $daftarPeminjaman[] = $row;
    }

    mysqli_stmt_close($stmt);

} else {

    $pesanError = 'Data peminjaman belum dapat dimuat.';
}

/* =========================================
   HITUNG RINGKASAN
========================================= */

$totalPeminjaman = count($daftarPeminjaman);

$totalAktif = 0;
$totalSelesai = 0;
$totalMenunggu = 0;

foreach ($daftarPeminjaman as $pinjam) {

    $status = strtolower(
        trim($pinjam['status_peminjaman'])
    );

    if ($status === 'dipinjam') {

        $totalAktif++;

    } elseif ($status === 'kembali') {

        $totalSelesai++;

    } elseif ($status === 'pending') {

        $totalMenunggu++;
    }
}

/* =========================================
   ESCAPE HTML
========================================= */

function e($nilai)
{
    return htmlspecialchars(
        (string) $nilai,
        ENT_QUOTES,
        'UTF-8'
    );
}
<<<<<<< HEAD
$flashPerpanjangan = $_SESSION['flash_perpanjangan'] ?? null;
unset($_SESSION['flash_perpanjangan']);
=======

>>>>>>> 7d8a9c23af78757c14ee1d2586d633e921032e27
?>

<!DOCTYPE html>

<html lang="id" class="scroll-smooth">

<head>

     
<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Peminjaman Saya | Perpustakaan Skaju</title>

<!-- FONT -->

<link rel="preconnect" href="https://fonts.googleapis.com">

<link
    rel="preconnect"
    href="https://fonts.gstatic.com"
    crossorigin
>

<link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>

<!-- CSS UTAMA -->

<link
    rel="stylesheet"
    href="style-skaju-murni.css"
>

<!-- DARK MODE -->

<script>

    if (
        localStorage.theme === 'dark' ||
        (
            !('theme' in localStorage) &&
            window.matchMedia(
                '(prefers-color-scheme: dark)'
            ).matches
        )
    ) {

        document.documentElement.classList.add('dark');
    }

</script>

<style>

    :root {

        --bg-body: #f0f6ff;
        --card-bg: #ffffff;
        --ink: #0f172a;
        --muted: #64748b;
        --line: #dbeafe;
        --primary: #2563eb;

    }

    .dark {

        --bg-body: #0f172a;
        --card-bg: #1e293b;
        --ink: #f1f5f9;
        --muted: #94a3b8;
        --line: #334155;
        --primary: #38bdf8;

    }

    body {

        background: var(--bg-body) !important;
        color: var(--ink) !important;
        font-family: var(--font-body);
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        transition:
            background .3s,
            color .3s;

    }

    .dark .site-header {

        background:
            rgba(30, 41, 59, .95) !important;

    }

    /* =========================================
       PAGE HEADING
    ========================================= */

    .page-heading {

        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 28px;

    }

    .page-heading h1 {

        font-family: var(--font-display);
        font-size: clamp(24px, 4vw, 32px);
        font-weight: 800;
        letter-spacing: -.7px;
        color: var(--ink);
        margin-bottom: 8px;

    }

    .page-heading p {

        color: var(--muted);
        font-size: 13px;
        line-height: 1.7;

    }

    .date-badge {

        padding: 10px 15px;
        background: var(--card-bg);
        border: 1px solid var(--line);
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;

    }

    /* =========================================
       INTRO CARD
    ========================================= */

    .intro-card {

        position: relative;
        overflow: hidden;
        padding: 27px;
        border-radius: 20px;
        margin-bottom: 26px;
        color: #fff;

        background:
            linear-gradient(
                120deg,
                #1d4ed8,
                #38bdf8
            );

        box-shadow:
            0 14px 32px -12px
            rgba(37, 99, 235, .4);

    }

    .intro-card h2 {

        color: #fff !important;
        font-family: var(--font-display);
        font-size: 21px;
        font-weight: 800;
        margin-bottom: 8px;

    }

    .intro-card p {

        color: rgba(255, 255, 255, .88);
        font-size: 13px;
        line-height: 1.8;
        max-width: 620px;

    }

    /* =========================================
       STATS
    ========================================= */

    .stats-grid {

        display: grid;

        grid-template-columns:
            repeat(3, minmax(0, 1fr));

        gap: 16px;
        margin-bottom: 28px;

    }

    .stat-box {

        padding: 21px;
        border-radius: 16px;
        border: 1px solid var(--line);
        background: var(--card-bg);

        transition:
            transform .2s,
            box-shadow .2s;

    }

    .stat-box:hover {

        transform: translateY(-3px);

        box-shadow:
            0 12px 25px
            rgba(15, 23, 42, .06);

    }

    .stat-box small {

        display: block;
        color: var(--muted);
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .4px;

    }

    .stat-box strong {

        display: block;
        font-family: var(--font-display);
        font-size: 30px;
        margin-top: 10px;
        color: var(--ink);

    }

    /* =========================================
       PANEL
    ========================================= */

    .panel {

        background: var(--card-bg);
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 24px;
        margin-bottom: 28px;

    }

    .panel-heading {

        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 20px;

    }

    .panel-heading h2 {

        font-family: var(--font-display);
        font-size: 17px;
        font-weight: 800;
        color: var(--ink);

    }

    .panel-heading p {

        color: var(--muted);
        font-size: 12px;
        margin-top: 5px;

    }

    /* =========================================
       PESAN
    ========================================= */

    .alert {

        padding: 13px 16px;
        border-radius: 12px;
        margin-bottom: 18px;
        font-size: 12px;
        font-weight: 600;

    }

    .alert-success {

        background: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;

    }

    .alert-error {

        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;

    }

    .dark .alert-success {

        background: #14532d;
        color: #bbf7d0;
        border-color: #166534;

    }

    .dark .alert-error {

        background: #7f1d1d;
        color: #fecaca;
        border-color: #991b1b;

    }

    /* =========================================
       TABLE
    ========================================= */

    .table-wrap {

        overflow-x: auto;
        border: 1px solid var(--line);
        border-radius: 12px;

    }

    table {

        width: 100%;
        border-collapse: collapse;
        min-width: 850px;

    }

    th {

        padding: 15px;
        text-align: left;
        font-size: 10px;
        letter-spacing: .5px;
        text-transform: uppercase;
        color: var(--muted);

        background:
            rgba(37, 99, 235, .04);

        border-bottom:
            1px solid var(--line);

    }

    td {

        padding: 16px 15px;
        font-size: 12px;
        color: var(--ink);

        border-bottom:
            1px solid var(--line);

    }

    tbody tr:last-child td {

        border-bottom: none;

    }

    tbody tr:hover td {

        background:
            rgba(37, 99, 235, .035);

    }

    .book-title {

        font-weight: 700;
        font-size: 13px;

    }

    .transaction-id {

        font-weight: 700;
        color: var(--primary);

    }

    .date-cell {

        white-space: nowrap;

    }

    .date-empty {

        color: var(--muted);

    }

    /* =========================================
       STATUS
    ========================================= */

    .status {

        display: inline-flex;
        align-items: center;
        padding: 6px 10px;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;

    }

    /* DIPINJAM */

    .status.dipinjam {

        background: #dbeafe;
        color: #1d4ed8;

    }

    /* KEMBALI */

    .status.kembali {

        background: #dcfce7;
        color: #15803d;

    }

    /* PENDING */

    .status.pending {

        background: #fef3c7;
        color: #92400e;

    }

    /* DITOLAK */

    .status.ditolak {

        background: #fee2e2;
        color: #b91c1c;

    }

    /* DARK MODE STATUS */

    .dark .status.dipinjam {

        background: #1e3a5f;
        color: #93c5fd;

    }

    .dark .status.kembali {

        background: #14532d;
        color: #86efac;

    }

    .dark .status.pending {

        background: #78350f;
        color: #fde68a;

    }

    .dark .status.ditolak {

        background: #7f1d1d;
        color: #fecaca;

    }

    /* =========================================
       TOMBOL KEMBALIKAN
    ========================================= */

    .btn-kembalikan {

        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;

        border: none;

        padding: 8px 12px;

        border-radius: 9px;

        background: #2563eb;
        color: #fff;

        font-family: var(--font-body);

        font-size: 11px;
        font-weight: 700;

        cursor: pointer;
        white-space: nowrap;

        transition:
            background .2s ease,
            transform .2s ease,
            box-shadow .2s ease;

    }

    .btn-kembalikan:hover {

        background: #1d4ed8;

        transform: translateY(-1px);

        box-shadow:
            0 6px 14px
            rgba(37, 99, 235, .22);

    }

    .btn-kembalikan:active {

        transform: translateY(0);
        box-shadow: none;

    }

    .dark .btn-kembalikan {

        background: #0ea5e9;
        color: #082f49;

    }

    .dark .btn-kembalikan:hover {

        background: #38bdf8;

    }

    .no-action {

        color: var(--muted);
        font-size: 12px;

    }

    /* =========================================
       EMPTY STATE
    ========================================= */

    .empty-state {

        text-align: center;
        padding: 48px 20px !important;

    }

    .empty-icon {

        width: 62px;
        height: 62px;

        margin:
            0 auto 16px;

        border-radius: 18px;

        display: grid;
        place-items: center;

        background:
            rgba(37, 99, 235, .09);

        font-size: 27px;

    }

    .empty-state h3 {

        font-family: var(--font-display);
        font-size: 16px;
        margin-bottom: 8px;
        color: var(--ink);

    }

    .empty-state p {

        font-size: 12px;
        line-height: 1.7;
        color: var(--muted);

    }

    /* =========================================
       FOOTER
    ========================================= */

    .footer-note {

        margin-top: auto;
        padding: 24px 0;

        text-align: center;

        background: var(--card-bg);

        border-top:
            1px solid var(--line);

        color: var(--muted);

        font-size: 12px;

    }

    /* =========================================
       RESPONSIVE
    ========================================= */

    @media (max-width: 700px) {

        .stats-grid {

            grid-template-columns: 1fr;

        }

        .stat-box {

            padding: 18px;

        }

        .panel {

            padding: 16px;

        }

        .intro-card {

            padding: 22px;

        }

    }

</style>
     

<<<<<<< HEAD
        .table-wrap {
            overflow-x: auto;
            border: 1px solid var(--line);
            border-radius: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 620px;
        }

        th {
            padding: 15px;
            text-align: left;
            font-size: 10px;
            letter-spacing: .5px;
            text-transform: uppercase;
            color: var(--muted);
            background: rgba(37, 99, 235, .04);
            border-bottom: 1px solid var(--line);
        }

        td {
            padding: 16px 15px;
            font-size: 12px;
            color: var(--ink);
            border-bottom: 1px solid var(--line);
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover td {
            background: rgba(37, 99, 235, .035);
        }

        .book-title {
            font-weight: 700;
            font-size: 13px;
        }

        .transaction-id {
            font-weight: 700;
            color: var(--primary);
        }

        .status {
            display: inline-flex;
            align-items: center;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status.dipinjam {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .status.dikembalikan {
            background: #dcfce7;
            color: #15803d;
        }

        .status.menunggu {
            background: #fef3c7;
            color: #92400e;
        }

        .status.ditolak {
            background: #fee2e2;
            color: #b91c1c;
        }

        .dark .status.dipinjam {
            background: #1e3a5f;
            color: #93c5fd;
        }

        .dark .status.dikembalikan {
            background: #14532d;
            color: #86efac;
        }

        .dark .status.menunggu {
            background: #78350f;
            color: #fde68a;
        }

        .dark .status.ditolak {
            background: #7f1d1d;
            color: #fecaca;
        }

        .extension-btn { border:0; border-radius:9px; padding:9px 12px; background:#2563eb; color:#fff; font:600 11px Inter,sans-serif; cursor:pointer; white-space:nowrap; }
        .extension-btn:hover { background:#1d4ed8; }
        .empty-state {
            text-align: center;
            padding: 48px 20px !important;
        }

        .empty-icon {
            width: 62px;
            height: 62px;
            margin: 0 auto 16px;
            border-radius: 18px;
            display: grid;
            place-items: center;
            background: rgba(37, 99, 235, .09);
            font-size: 27px;
        }

        .empty-state h3 {
            font-family: var(--font-display);
            font-size: 16px;
            margin-bottom: 8px;
            color: var(--ink);
        }

        .empty-state p {
            font-size: 12px;
            line-height: 1.7;
            color: var(--muted);
        }

        .footer-note {
            margin-top: auto;
            padding: 24px 0;
            text-align: center;
            background: var(--card-bg);
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: 12px;
        }

        @media (max-width: 700px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .stat-box {
                padding: 18px;
            }

            .panel {
                padding: 16px;
            }

            .intro-card {
                padding: 22px;
            }
        }
    </style>
=======
>>>>>>> 7d8a9c23af78757c14ee1d2586d633e921032e27
</head>

<body>

     
<?php require __DIR__ . '/Navbar-siswa.php'; ?>

<<<<<<< HEAD
<main
    class="container"
    style="flex:1; padding:36px 0;"
>
=======
    <main id="atas" class="container" style="flex:1; padding:36px 0;">
>>>>>>> ba8704154ff25dab7b7dd45a8da02726ffcc7ad0

    <!-- =====================================
         HEADING
    ====================================== -->

    <div class="page-heading">

        <div>

            <h1>Peminjaman Saya</h1>

            <p>
                Pantau buku yang sedang kamu pinjam dan status
                transaksi peminjamanmu.
            </p>

        </div>

<<<<<<< HEAD
        <?php if ($flashPerpanjangan): ?>
            <div style="margin-bottom:18px;padding:13px 16px;border-radius:10px;background:<?= !empty($flashPerpanjangan['berhasil']) ? '#dcfce7' : '#fee2e2' ?>;color:<?= !empty($flashPerpanjangan['berhasil']) ? '#166534' : '#991b1b' ?>;">
                <?= e($flashPerpanjangan['pesan'] ?? ''); ?>
            </div>
        <?php endif; ?>

        <section class="intro-card">
            <h2>Halo, <?= e($username); ?>! 📚</h2>
            <p>
                Semua informasi peminjamanmu ada di sini.
                Periksa status transaksi secara berkala dan
                pastikan buku dikembalikan sesuai ketentuan perpustakaan.
            </p>
        </section>
=======
        <div class="date-badge">

            📅 <?= date('d M Y'); ?>

        </div>

    </div>


    <!-- =====================================
         INTRO
    ====================================== -->

    <section class="intro-card">

        <h2>
            Halo, <?= e($username); ?>! 📚
        </h2>

        <p>
            Semua informasi peminjamanmu ada di sini.
            Periksa status transaksi secara berkala dan
            pastikan buku dikembalikan sesuai ketentuan perpustakaan.
        </p>

    </section>


    <!-- =====================================
         STATISTIK
    ====================================== -->

    <section class="stats-grid">

        <div class="stat-box">

            <small>
                Total Transaksi
            </small>

            <strong>
                <?= $totalPeminjaman; ?>
            </strong>

        </div>


        <div class="stat-box">

            <small>
                Sedang Dipinjam
            </small>

            <strong>
                <?= $totalAktif; ?>
            </strong>

        </div>


        <div class="stat-box">

            <small>
                Menunggu Proses
            </small>

            <strong>
                <?= $totalMenunggu; ?>
            </strong>

        </div>

    </section>


    <!-- =====================================
         PANEL PEMINJAMAN
    ====================================== -->

    <section class="panel">

        <div class="panel-heading">

            <div>

                <h2>
                    Daftar Peminjaman
                </h2>

                <p>
                    Daftar transaksi yang tercatat atas akunmu.
                </p>
>>>>>>> 7d8a9c23af78757c14ee1d2586d633e921032e27

            </div>

        </div>


        <!-- PESAN SUKSES -->

        <?php if ($pesanSukses !== ''): ?>

            <div class="alert alert-success">

                ✓ <?= e($pesanSukses); ?>

            </div>

        <?php endif; ?>


        <!-- PESAN ERROR -->

        <?php if ($pesanError !== ''): ?>

            <div class="alert alert-error">

                ⚠ <?= e($pesanError); ?>

            </div>

        <?php endif; ?>


        <!-- BELUM ADA DATA -->

        <?php if (empty($daftarPeminjaman)): ?>

            <div class="empty-state">

                <div class="empty-icon">
                    📚
                </div>

                <h3>
                    Belum Ada Peminjaman
                </h3>

                <p>
                    Kamu belum memiliki transaksi peminjaman.
                    Jika sudah meminjam buku, data akan muncul
                    di halaman ini setelah tercatat di sistem.
                </p>

            </div>


        <?php else: ?>


            <!-- =================================
                 TABEL
            ================================== -->

            <div class="table-wrap">

                <table>

                    <thead>

                        <tr>

                            <th>
                                ID Transaksi
                            </th>

                            <th>
                                Judul Buku
                            </th>

                            <th>
                                Tanggal Pinjam
                            </th>

                            <th>
                                Jatuh Tempo
                            </th>

                            <th>
                                Tanggal Kembali
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Aksi
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($daftarPeminjaman as $pinjam): ?>

                            <?php

                            $statusAsli = strtolower(
                                trim(
                                    $pinjam['status_peminjaman']
                                )
                            );

                            $kelasStatus = preg_replace(
                                '/[^a-z0-9_-]/',
                                '',
                                $statusAsli
                            );

                            ?>


                            <tr>
<<<<<<< HEAD
                                <th>ID Transaksi</th>
                                <th>Judul Buku</th>
                                <th>Tanggal Pinjam</th>
                                <th>Batas Pengembalian</th>
                                <th>Status</th>
                                <th>Perpanjangan</th>
=======

                                <!-- ID TRANSAKSI -->

                                <td>

                                    <span class="transaction-id">

                                        TRX-<?= str_pad(
                                            (string) $pinjam['PeminjamanID'],
                                            4,
                                            '0',
                                            STR_PAD_LEFT
                                        ); ?>

                                    </span>

                                </td>


                                <!-- JUDUL BUKU -->

                                <td>

                                    <span class="book-title">

                                        <?= e(
                                            $pinjam['judul']
                                        ); ?>

                                    </span>

                                </td>


                                <!-- TANGGAL PINJAM -->

                                <td class="date-cell">

                                    <?= e(
                                        $pinjam['tgl_pinjam']
                                    ); ?>

                                </td>


                                <!-- JATUH TEMPO -->

                                <td class="date-cell">

                                    <?= e(
                                        $pinjam['tgl_jatuh_tempo']
                                    ); ?>

                                </td>


                                <!-- TANGGAL KEMBALI -->

                                <td class="date-cell">

                                    <?php if (
                                        !empty($pinjam['tgl_kembali'])
                                    ): ?>

                                        <?= e(
                                            $pinjam['tgl_kembali']
                                        ); ?>

                                    <?php else: ?>

                                        <span class="date-empty">
                                            —
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- STATUS -->

                                <td>

                                    <span
                                        class="status <?= e($kelasStatus); ?>"
                                    >

                                        <?php

                                        $labelStatus = [
                                            'pending' => 'Pending',
                                            'dipinjam' => 'Dipinjam',
                                            'kembali' => 'Kembali',
                                            'ditolak' => 'Ditolak'
                                        ];

                                        echo e(
                                            $labelStatus[$statusAsli]
                                            ?? ucfirst($statusAsli)
                                        );

                                        ?>

                                    </span>

                                </td>


                                <!-- AKSI -->

                                <td>

                                    <?php if (
                                        $statusAsli === 'dipinjam'
                                    ): ?>

                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin mengembalikan buku ini?');"
                                            style="margin:0;"
                                        >

                                            <input
                                                type="hidden"
                                                name="PeminjamanID"
                                                value="<?= (int) $pinjam['PeminjamanID']; ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="kembalikan_buku"
                                                class="btn-kembalikan"
                                            >

                                                ↩ Kembalikan

                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="no-action">
                                            —
                                        </span>

                                    <?php endif; ?>

                                </td>

>>>>>>> 7d8a9c23af78757c14ee1d2586d633e921032e27
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

<<<<<<< HEAD
                                    <td>
                                        <?= !empty($pinjam['tgl_jatuh_tempo']) ? e(date('d-m-Y', strtotime($pinjam['tgl_jatuh_tempo']))) : '-'; ?>
                                    </td>

                                    <td>
                                        <span class="status <?= e($kelasStatus); ?>">
                                            <?= e(ucfirst($statusAsli)); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($statusAsli === 'dipinjam'): ?>
                                            <form action="minta-perpanjangan.php" method="post" onsubmit="return confirm('Ajukan perpanjangan waktu pengembalian buku ini?');">
                                                <input type="hidden" name="peminjaman_id" value="<?= (int)$pinjam['PeminjamanID']; ?>">
                                                <button type="submit" class="extension-btn">Ajukan perpanjangan</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color:var(--muted);">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
=======
    </section>
>>>>>>> 7d8a9c23af78757c14ee1d2586d633e921032e27

</main>


<!-- =====================================
     FOOTER
====================================== -->

<<<<<<< HEAD
<footer class="footer-note">

    &copy; <?= date('Y'); ?>

    Perpustakaan Skaju ·
    Sistem Perpustakaan Digital

</footer>
     
=======
    <!-- ==================== FOOTER ==================== -->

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
                        <a href="pilihan.php" class="footer-navy-link">Pilihan pustakawan</a>
                    </li>

                    <li>
                        <a href="index.php#baru" class="footer-navy-link">Buku baru per rak</a>
                    </li>

                </ul>

            </nav>


            <nav aria-label="Tautan cepat">

                <h2 class="footer-navy-heading">Tautan</h2>

                <ul class="footer-navy-list">

                    <li>
                        <a href="index.php" class="footer-navy-link">Beranda</a>
                    </li>

                    <li>
                        <a href="katalog.php" class="footer-navy-link">Katalog buku</a>
                    </li>

                    <li>
                        <a href="riwayat-peminjaman.php" class="footer-navy-link">Riwayat peminjaman</a>
                    </li>

                    <li>
                        <a href="kunjungan-siswa.php" class="footer-navy-link">Kunjungan saya</a>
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
>>>>>>> ba8704154ff25dab7b7dd45a8da02726ffcc7ad0

</body>

</html>
