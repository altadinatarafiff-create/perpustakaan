<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';
require_once __DIR__ . '/helper_telepon.php';

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/admin-pengguna.php');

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

// Halaman ini memuat nomor telepon siswa: jangan simpan di cache browser.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

/* ==================================================
   PROSES AKSI: ACC / STATUS / HAPUS AKUN SISWA
================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'siswa') {
    $userIDSiswa = (int)($_POST['user_id'] ?? 0);
    $aksiSiswa = $_POST['aksi'] ?? '';

    $filterStatus = $_POST['filter_status'] ?? 'semua';
    $filterQ = trim($_POST['filter_q'] ?? '');
    $filterTelp = ($_POST['filter_telp'] ?? '') === 'belum' ? 'belum' : '';

    $hasil = 'gagal';

    if ($userIDSiswa > 0 && in_array($aksiSiswa, ['setujui', 'tolak', 'nonaktifkan', 'aktifkan', 'hapus'], true)) {
        $stmtLama = $conn->prepare("SELECT UserID, nama, status, foto FROM user WHERE UserID = ? AND LOWER(role) = 'siswa' LIMIT 1");
        if ($stmtLama) {
            $stmtLama->bind_param("i", $userIDSiswa);
            $stmtLama->execute();
            $siswaData = $stmtLama->get_result()->fetch_assoc();
            $stmtLama->close();

            if ($siswaData) {
                $statusLama = strtolower((string)($siswaData['status'] ?? ''));

                if ($aksiSiswa === 'setujui' && $statusLama === 'pending') {
                    $stmtU = $conn->prepare("UPDATE user SET status = 'aktif' WHERE UserID = ?");
                    if ($stmtU) {
                        $stmtU->bind_param("i", $userIDSiswa);
                        if ($stmtU->execute()) {
                            kirimNotifSiswa($conn, $userIDSiswa, 'Akun Disetujui', 'Akun perpustakaan kamu sudah diverifikasi oleh admin. Sekarang kamu bisa masuk dan meminjam buku.', 'sukses', '/perpustakaan/login.php');
                            $hasil = 'disetujui';
                        }
                        $stmtU->close();
                    }
                } elseif ($aksiSiswa === 'tolak' && $statusLama === 'pending') {
                    $stmtU = $conn->prepare("UPDATE user SET status = 'nonaktif' WHERE UserID = ?");
                    if ($stmtU) {
                        $stmtU->bind_param("i", $userIDSiswa);
                        if ($stmtU->execute()) {
                            kirimNotifSiswa($conn, $userIDSiswa, 'Pendaftaran Ditolak', 'Mohon maaf, pendaftaran akun perpustakaan kamu belum dapat disetujui oleh admin.', 'peringatan', '/perpustakaan/login.php');
                            $hasil = 'ditolak';
                        }
                        $stmtU->close();
                    }
                } elseif ($aksiSiswa === 'nonaktifkan' && $statusLama === 'aktif') {
                    $stmtU = $conn->prepare("UPDATE user SET status = 'nonaktif' WHERE UserID = ?");
                    if ($stmtU) {
                        $stmtU->bind_param("i", $userIDSiswa);
                        if ($stmtU->execute()) {
                            $hasil = 'dinonaktifkan';
                        }
                        $stmtU->close();
                    }
                } elseif ($aksiSiswa === 'aktifkan' && $statusLama === 'nonaktif') {
                    $stmtU = $conn->prepare("UPDATE user SET status = 'aktif' WHERE UserID = ?");
                    if ($stmtU) {
                        $stmtU->bind_param("i", $userIDSiswa);
                        if ($stmtU->execute()) {
                            $hasil = 'diaktifkan';
                        }
                        $stmtU->close();
                    }
                } elseif ($aksiSiswa === 'hapus') {
                    $punyaPinjam = 0;
                    $punyaKunjungan = 0;

                    $rP = $conn->query("SELECT COUNT(*) AS c FROM peminjaman WHERE UserID = " . $userIDSiswa);
                    if ($rP) {
                        $punyaPinjam = (int)$rP->fetch_assoc()['c'];
                    }
                    $rK = $conn->query("SELECT COUNT(*) AS c FROM kunjungan WHERE UserID = " . $userIDSiswa);
                    if ($rK) {
                        $punyaKunjungan = (int)$rK->fetch_assoc()['c'];
                    }

                    if ($punyaPinjam > 0 || $punyaKunjungan > 0) {
                        $hasil = 'hapus_riwayat';
                    } else {
                        $stmtN = $conn->prepare("DELETE FROM notifikasi WHERE UserID = ?");
                        if ($stmtN) {
                            $stmtN->bind_param("i", $userIDSiswa);
                            $stmtN->execute();
                            $stmtN->close();
                        }

                        $stmtD = $conn->prepare("DELETE FROM user WHERE UserID = ? AND LOWER(role) = 'siswa'");
                        if ($stmtD) {
                            $stmtD->bind_param("i", $userIDSiswa);
                            $stmtD->execute();
                            $terhapus = $stmtD->affected_rows;
                            $stmtD->close();

                            if ($terhapus > 0) {
                                $hasil = 'dihapus';

                                $fotoHapus = trim((string)($siswaData['foto'] ?? ''));
                                if ($fotoHapus !== '' && strpos($fotoHapus, 'uploads/avatar/') === 0) {
                                    $pathHapus = __DIR__ . '/' . $fotoHapus;
                                    if (file_exists($pathHapus)) {
                                        @unlink($pathHapus);
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    $paramsRedir = [];
    if ($filterStatus !== 'semua' && $filterStatus !== '') $paramsRedir['status'] = $filterStatus;
    if ($filterQ !== '') $paramsRedir['q'] = $filterQ;
    if ($filterTelp === 'belum') $paramsRedir['telp'] = 'belum';
    $paramsRedir['hasil'] = $hasil;

    header("Location: admin-pengguna.php?" . http_build_query($paramsRedir));
    exit;
}

/* ==================================================
   PROSES AKSI: NOMOR TELEPON SISWA
   Verifikasi manual oleh admin. Mengubah nomor otomatis
   mencabut status verifikasi agar tidak dipakai nomor lain.
================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'telepon') {
    $userIDTelp = (int)($_POST['user_id'] ?? 0);
    $subAksiTelp = $_POST['subaksi'] ?? '';
    $teleponBaru = trim((string)($_POST['telepon_baru'] ?? ''));

    $filterStatus = $_POST['filter_status'] ?? 'semua';
    $filterQ = trim($_POST['filter_q'] ?? '');
    $filterTelp = ($_POST['filter_telp'] ?? '') === 'belum' ? 'belum' : '';

    $hasil = 'telepon_gagal';

    if ($userIDTelp > 0 && in_array($subAksiTelp, ['verifikasi', 'batal', 'simpan'], true)) {
        $stmtCek = $conn->prepare("SELECT UserID, telepon FROM user WHERE UserID = ? AND LOWER(role) = 'siswa' LIMIT 1");
        if ($stmtCek) {
            $stmtCek->bind_param("i", $userIDTelp);
            $stmtCek->execute();
            $dataTelp = $stmtCek->get_result()->fetch_assoc();
            $stmtCek->close();

            if ($dataTelp) {
                if ($subAksiTelp === 'simpan') {
                    $teleponSimpan = normalisasiTelepon($teleponBaru);

                    if (!teleponValid($teleponBaru)) {
                        $hasil = 'telepon_invalid';
                    } else {
                        $stmtU = $conn->prepare("UPDATE user SET telepon = ?, telepon_terverifikasi = 0, telepon_diverifikasi_at = NULL, telepon_diverifikasi_oleh = NULL WHERE UserID = ?");
                        if ($stmtU) {
                            $stmtU->bind_param("si", $teleponSimpan, $userIDTelp);
                            if ($stmtU->execute()) {
                                $hasil = 'telepon_tersimpan';
                            }
                            $stmtU->close();
                        }
                    }
                } elseif ($subAksiTelp === 'verifikasi') {
                    $teleponAda = trim((string)($dataTelp['telepon'] ?? ''));

                    if ($teleponAda === '' || !teleponValid($teleponAda)) {
                        $hasil = 'telepon_kosong';
                    } else {
                        $adminID = (int)($_SESSION['UserID'] ?? 0);
                        $stmtU = $conn->prepare("UPDATE user SET telepon_terverifikasi = 1, telepon_diverifikasi_at = NOW(), telepon_diverifikasi_oleh = ? WHERE UserID = ?");
                        if ($stmtU) {
                            $stmtU->bind_param("ii", $adminID, $userIDTelp);
                            if ($stmtU->execute()) {
                                $hasil = 'telepon_terverifikasi';
                                kirimNotifSiswa($conn, $userIDTelp, 'Nomor Telepon Terverifikasi', 'Nomor telepon kamu sudah dikonfirmasi pustakawan. Sekarang kamu bisa mengajukan peminjaman buku.', 'sukses', '/perpustakaan/katalog.php');
                            }
                            $stmtU->close();
                        }
                    }
                } else {
                    $stmtU = $conn->prepare("UPDATE user SET telepon_terverifikasi = 0, telepon_diverifikasi_at = NULL, telepon_diverifikasi_oleh = NULL WHERE UserID = ?");
                    if ($stmtU) {
                        $stmtU->bind_param("i", $userIDTelp);
                        if ($stmtU->execute()) {
                            $hasil = 'telepon_batal';
                        }
                        $stmtU->close();
                    }
                }
            }
        }
    }

    $paramsRedir = [];
    if ($filterStatus !== 'semua' && $filterStatus !== '') $paramsRedir['status'] = $filterStatus;
    if ($filterQ !== '') $paramsRedir['q'] = $filterQ;
    if ($filterTelp === 'belum') $paramsRedir['telp'] = 'belum';
    $paramsRedir['hasil'] = $hasil;

    header("Location: admin-pengguna.php?" . http_build_query($paramsRedir));
    exit;
}

/* ==================================================
   PROSES AKSI: ATUR POIN SISWA
   Memakai helper agar user.poin dan log_poin selalu sinkron.
================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'atur_poin') {
    $userIDPoin = (int)($_POST['user_id'] ?? 0);
    $perubahanPoin = (int)($_POST['perubahan_poin'] ?? 0);
    $keteranganPoin = trim((string)($_POST['keterangan_poin'] ?? ''));
    $filterStatus = $_POST['filter_status'] ?? 'semua';
    $filterQ = trim($_POST['filter_q'] ?? '');
    $filterTelp = ($_POST['filter_telp'] ?? '') === 'belum' ? 'belum' : '';

    if (!in_array($filterStatus, ['semua', 'pending', 'aktif', 'nonaktif'], true)) {
        $filterStatus = 'semua';
    }

    $hasil = 'gagal_poin';

    if ($userIDPoin > 0 && $perubahanPoin !== 0 && $keteranganPoin !== '') {
        $stmtCek = $conn->prepare("SELECT UserID FROM user WHERE UserID = ? AND LOWER(role) = 'siswa' LIMIT 1");
        if ($stmtCek) {
            $stmtCek->bind_param("i", $userIDPoin);
            $stmtCek->execute();
            $stmtCek->store_result();
            $adaSiswa = $stmtCek->num_rows > 0;
            $stmtCek->close();

            if ($adaSiswa && kelolaPoinSiswa($conn, $userIDPoin, $perubahanPoin, $keteranganPoin)) {
                $hasil = 'poin_berhasil';
            }
        }
    }

    $paramsRedir = [];
    if ($filterStatus !== 'semua' && $filterStatus !== '') $paramsRedir['status'] = $filterStatus;
    if ($filterQ !== '') $paramsRedir['q'] = $filterQ;
    if ($filterTelp === 'belum') $paramsRedir['telp'] = 'belum';
    $paramsRedir['hasil'] = $hasil;

    header("Location: admin-pengguna.php?" . http_build_query($paramsRedir));
    exit;
}

$username = $_SESSION['username'] ?? 'Admin Skaju';

/* ==================================================
   FILTER DAFTAR SISWA
================================================== */
$statusFilter = $_GET['status'] ?? 'semua';
if (!in_array($statusFilter, ['semua', 'pending', 'aktif', 'nonaktif'], true)) {
    $statusFilter = 'semua';
}

$cariQ = trim($_GET['q'] ?? '');
$telpFilter = ($_GET['telp'] ?? '') === 'belum' ? 'belum' : '';

$where = ["LOWER(u.role) = 'siswa'"];
$params = [];
$types = '';

if ($statusFilter !== 'semua') {
    $where[] = "u.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}
if ($telpFilter === 'belum') {
    $where[] = "(u.telepon = '' OR u.telepon_terverifikasi = 0)";
}
if ($cariQ !== '') {
    $where[] = "(u.nama LIKE ? OR u.nis LIKE ? OR u.email LIKE ? OR u.kelas LIKE ?)";
    $like = '%' . $cariQ . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'ssss';
}

$sqlSiswa = "SELECT u.UserID, u.nama, u.nis, u.email, u.telepon, u.telepon_terverifikasi, u.kelas, u.status, u.poin, u.foto,
    (SELECT COUNT(*) FROM peminjaman p WHERE p.UserID = u.UserID AND p.status_peminjaman = 'dipinjam') AS dipinjam,
    (SELECT COUNT(*) FROM peminjaman p WHERE p.UserID = u.UserID) AS total_pinjam,
    (SELECT COUNT(*) FROM kunjungan k WHERE k.UserID = u.UserID) AS total_kunjungan
    FROM user u WHERE " . implode(" AND ", $where) . "
    ORDER BY (u.status = 'pending') DESC, u.nama ASC";

$daftarSiswa = [];
$stmtS = $conn->prepare($sqlSiswa);
if ($stmtS) {
    if ($params) {
        $stmtS->bind_param($types, ...$params);
    }
    $stmtS->execute();
    $resS = $stmtS->get_result();
    while ($row = $resS->fetch_assoc()) {
        $daftarSiswa[] = $row;
    }
    $stmtS->close();
}

/* ==================================================
   STATISTIK SISWA
================================================== */
$statSiswa = ['pending' => 0, 'aktif' => 0, 'nonaktif' => 0];
$resStat = $conn->query("SELECT status, COUNT(*) AS c FROM user WHERE LOWER(role) = 'siswa' GROUP BY status");
if ($resStat) {
    while ($row = $resStat->fetch_assoc()) {
        $kunci = strtolower((string)$row['status']);
        if (isset($statSiswa[$kunci])) {
            $statSiswa[$kunci] = (int)$row['c'];
        }
    }
}
$totalSiswa = array_sum($statSiswa);

$sedangPinjam = 0;
$resPinjam = $conn->query("SELECT COUNT(*) AS c FROM peminjaman p JOIN user u ON p.UserID = u.UserID WHERE LOWER(u.role) = 'siswa' AND p.status_peminjaman = 'dipinjam'");
if ($resPinjam) {
    $sedangPinjam = (int)$resPinjam->fetch_assoc()['c'];
}

$belumVerifikasiTelp = 0;
$resVerif = $conn->query("SELECT COUNT(*) AS c FROM user WHERE LOWER(role) = 'siswa' AND (telepon = '' OR telepon_terverifikasi = 0)");
if ($resVerif) {
    $belumVerifikasiTelp = (int)$resVerif->fetch_assoc()['c'];
}

$jumlahMasalah = ($statSiswa['pending'] > 0 ? 1 : 0) + ($belumVerifikasiTelp > 0 ? 1 : 0);

$labelStatus = [
    'pending' => 'Menunggu ACC',
    'aktif' => 'Aktif',
    'nonaktif' => 'Nonaktif',
];

/* Pesan hasil aksi setelah redirect */
$hasilAksi = $_GET['hasil'] ?? '';
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa | Skaju Pustaka</title>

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

        .badge-aktif {
            background: #dcfce7;
            color: #166534;
        }

        html.dark .badge-aktif,
        html.dark-mode .badge-aktif {
            background: rgba(22, 101, 52, 0.3);
            color: #4ade80;
        }

        .badge-nonaktif {
            background: #fee2e2;
            color: #b91c1c;
        }

        html.dark .badge-nonaktif,
        html.dark-mode .badge-nonaktif {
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

        .btn-netral {
            background: #e0f2fe;
            color: #0369a1;
        }

        html.dark .btn-netral,
        html.dark-mode .btn-netral {
            background: rgba(3, 105, 161, 0.3);
            color: #7dd3fc;
        }

        .btn-hapus {
            background: transparent;
            color: #b91c1c;
            border: 1px solid #fca5a5;
        }

        html.dark .btn-hapus,
        html.dark-mode .btn-hapus {
            color: #fca5a5;
            border-color: rgba(252, 165, 165, 0.4);
        }

        .avatar-siswa {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
            display: block;
        }

        .avatar-huruf {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #2563eb;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            flex-shrink: 0;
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
        .alert-box.info { background: rgba(37, 99, 235, 0.12); color: #2563eb; }

        /* ---------- Ikon tugas admin ---------- */

        .ds-head-side {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .ds-borrow {
            background: var(--card-bg);
            border: 1px solid var(--line);
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            color: #2563eb;
        }

        html.dark .ds-borrow,
        html.dark-mode .ds-borrow {
            color: #7dd3fc;
        }

        .ds-warn {
            position: relative;
        }

        .ds-warn-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            padding: 0;
            border-radius: 10px;
            border: 1px solid #fcd34d;
            background: #fef3c7;
            color: #b45309;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease;
        }

        .ds-warn-btn:hover {
            background: #fde68a;
        }

        .ds-warn-btn:focus-visible {
            outline: 2px solid #2563eb;
            outline-offset: 2px;
        }

        .ds-warn-count {
            position: absolute;
            top: -7px;
            right: -7px;
            min-width: 19px;
            height: 19px;
            padding: 0 5px;
            border-radius: 999px;
            border: 2px solid var(--bg-body);
            background: #dc2626;
            color: #ffffff;
            font-size: 10px;
            font-weight: 800;
            line-height: 15px;
            text-align: center;
            box-sizing: border-box;
        }

        html.dark .ds-warn-btn,
        html.dark-mode .ds-warn-btn {
            background: rgba(180, 83, 9, 0.28);
            border-color: rgba(252, 211, 77, 0.4);
            color: #fcd34d;
        }

        html.dark .ds-warn-btn:hover,
        html.dark-mode .ds-warn-btn:hover {
            background: rgba(180, 83, 9, 0.42);
        }

        html.dark .ds-warn-btn:focus-visible,
        html.dark-mode .ds-warn-btn:focus-visible {
            outline-color: #facc15;
        }

        .ds-warn-panel {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            z-index: 40;
            width: min(370px, calc(100vw - 32px));
            padding: 16px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--card-bg);
            box-shadow: 0 24px 48px -24px rgba(15, 23, 42, 0.55);
            text-align: left;
        }

        .ds-warn-panel[hidden] {
            display: none;
        }

        .ds-warn-title {
            margin: 0 0 12px;
            font-family: var(--font-display);
            font-size: 13px;
            font-weight: 800;
            color: var(--ink);
        }

        .ds-warn-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 14px;
        }

        .ds-warn-item {
            display: flex;
            gap: 10px;
        }

        .ds-warn-item > svg {
            flex: 0 0 auto;
            margin-top: 2px;
            color: #b45309;
        }

        html.dark .ds-warn-item > svg,
        html.dark-mode .ds-warn-item > svg {
            color: #fcd34d;
        }

        .ds-warn-item strong {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--ink);
        }

        .ds-warn-item p {
            margin: 2px 0 6px;
            font-size: 12px;
            line-height: 1.5;
            color: var(--muted);
        }

        .ds-warn-link {
            font-size: 12px;
            font-weight: 700;
            color: #2563eb;
            text-decoration: none;
        }

        .ds-warn-link:hover {
            text-decoration: underline;
        }

        .ds-warn-link:focus-visible {
            outline: 2px solid #2563eb;
            outline-offset: 2px;
            border-radius: 4px;
        }

        html.dark .ds-warn-link,
        html.dark-mode .ds-warn-link {
            color: #7dd3fc;
        }

        /* ---------- Tabel data siswa ---------- */

        .ds-table {
            width: 100%;
        }

        .ds-table th {
            white-space: nowrap;
        }

        .ds-table td {
            vertical-align: middle;
        }

        .ds-table .ds-center {
            text-align: center;
        }

        .ds-person {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .ds-person-body {
            min-width: 0;
        }

        .ds-name {
            display: block;
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 13px;
        }

        .ds-uid {
            display: block;
            margin-top: 1px;
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: 0.02em;
            color: var(--muted);
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .ds-stack {
            display: grid;
            gap: 2px;
            min-width: 0;
        }

        .ds-nis {
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .ds-muted {
            font-size: 11.5px;
            color: var(--muted);
            white-space: nowrap;
        }

        .ds-email {
            display: block;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 12.5px;
            color: var(--ink);
            text-decoration: none;
        }

        .ds-email:hover {
            color: #2563eb;
            text-decoration: underline;
        }

        .ds-phone-row {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            margin-top: 2px;
        }

        .ds-phone {
            font-size: 12px;
            font-weight: 600;
            color: var(--ink);
            text-decoration: none;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .ds-phone:hover {
            color: #2563eb;
            text-decoration: underline;
        }

        .ds-phone--empty {
            color: var(--muted);
            font-weight: 500;
            font-style: italic;
        }

        .ds-wa {
            display: inline-flex;
            color: #16a34a;
            flex: 0 0 auto;
        }

        .ds-chip {
            display: inline-flex;
            align-items: center;
            padding: 2px 8px;
            border-radius: 999px;
            border: 1px solid transparent;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .ds-chip--ok {
            background: #dcfce7;
            color: #166534;
            border-color: #86efac;
        }

        .ds-chip--warn {
            background: #fef3c7;
            color: #b45309;
            border-color: #fcd34d;
        }

        .ds-chip--off {
            background: #f1f5f9;
            color: #475569;
            border-color: #cbd5e1;
        }

        html.dark .ds-chip--ok,
        html.dark-mode .ds-chip--ok {
            background: rgba(22, 101, 52, 0.32);
            color: #86efac;
            border-color: rgba(134, 239, 172, 0.35);
        }

        html.dark .ds-chip--warn,
        html.dark-mode .ds-chip--warn {
            background: rgba(180, 83, 9, 0.28);
            color: #fcd34d;
            border-color: rgba(252, 211, 77, 0.35);
        }

        html.dark .ds-chip--off,
        html.dark-mode .ds-chip--off {
            background: rgba(71, 85, 105, 0.32);
            color: #cbd5e1;
            border-color: rgba(203, 213, 225, 0.3);
        }

        .ds-actions {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            flex-wrap: nowrap;
        }

        .ds-ico {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            padding: 0;
            border: 1px solid transparent;
            border-radius: 8px;
            background: transparent;
            color: var(--muted);
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }

        .ds-ico svg {
            width: 16px;
            height: 16px;
        }

        .ds-ico:hover {
            background: rgba(15, 23, 42, 0.06);
            color: var(--ink);
        }

        .ds-ico:focus-visible {
            outline: 2px solid #2563eb;
            outline-offset: 2px;
        }

        .ds-ico--ok {
            background: #dcfce7;
            color: #166534;
        }

        .ds-ico--ok:hover {
            background: #bbf7d0;
            color: #14532d;
        }

        .ds-ico--no {
            background: #fee2e2;
            color: #b91c1c;
        }

        .ds-ico--no:hover {
            background: #fecaca;
            color: #991b1b;
        }

        .ds-ico--neutral {
            background: #e0f2fe;
            color: #0369a1;
        }

        .ds-ico--neutral:hover {
            background: #bae6fd;
            color: #075985;
        }

        .ds-ico--outline {
            border-color: #fca5a5;
            color: #b91c1c;
        }

        .ds-ico--outline:hover {
            background: #fef2f2;
        }

        html.dark .ds-ico:hover,
        html.dark-mode .ds-ico:hover {
            background: rgba(255, 255, 255, 0.08);
            color: #f1f5f9;
        }

        html.dark .ds-ico--ok,
        html.dark-mode .ds-ico--ok {
            background: rgba(22, 101, 52, 0.35);
            color: #4ade80;
        }

        html.dark .ds-ico--no,
        html.dark-mode .ds-ico--no {
            background: rgba(153, 27, 27, 0.35);
            color: #fca5a5;
        }

        html.dark .ds-ico--neutral,
        html.dark-mode .ds-ico--neutral {
            background: rgba(3, 105, 161, 0.3);
            color: #7dd3fc;
        }

        html.dark .ds-ico--outline,
        html.dark-mode .ds-ico--outline {
            border-color: rgba(252, 165, 165, 0.4);
            color: #fca5a5;
        }

        html.dark .ds-ico:focus-visible,
        html.dark-mode .ds-ico:focus-visible {
            outline-color: #facc15;
        }

        .ds-num {
            font-size: 13px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .ds-poin {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .ds-hint {
            margin: 0 0 10px;
            font-size: 11px;
            color: var(--muted);
        }

        .empty-note::before {
            content: none;
        }

        .ds-filter-note {
            display: flex;
            align-items: center;
            gap: 6px 10px;
            flex-wrap: wrap;
            margin: 0 0 12px;
            padding: 8px 12px;
            border: 1px solid #fcd34d;
            border-radius: 10px;
            background: #fef3c7;
            font-size: 12px;
            font-weight: 600;
            color: #b45309;
        }

        .ds-filter-note a {
            color: #92400e;
            font-weight: 700;
        }

        html.dark .ds-filter-note,
        html.dark-mode .ds-filter-note {
            background: rgba(180, 83, 9, 0.28);
            border-color: rgba(252, 211, 77, 0.35);
            color: #fcd34d;
        }

        html.dark .ds-filter-note a,
        html.dark-mode .ds-filter-note a {
            color: #fde68a;
        }

        @media (max-width: 900px) {
            .ds-warn-btn {
                width: 44px;
                height: 44px;
            }

            .ds-table-wrap--cards {
                overflow: visible;
                border: 0;
            }

            .ds-table-wrap--cards table.data {
                display: block;
                width: 100% !important;
                min-width: 0 !important;
            }

            .ds-table-wrap--cards thead {
                display: none;
            }

            .ds-table-wrap--cards tbody,
            .ds-table-wrap--cards tr {
                display: block;
            }

            .ds-table-wrap--cards tr {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                grid-auto-flow: dense;
                gap: 7px 14px;
                padding: 12px 14px;
                border: 1px solid var(--line);
                border-radius: 12px;
                background: var(--card-bg);
            }

            .ds-table-wrap--cards tr + tr {
                margin-top: 10px;
            }

            .ds-table-wrap--cards td {
                display: block;
                padding: 0 !important;
                border: 0 !important;
                text-align: left !important;
                white-space: normal !important;
            }

            .ds-table-wrap--cards td::before {
                content: attr(data-label);
                display: block;
                margin-bottom: 1px;
                font-size: 9.5px;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                color: var(--muted);
                padding-top: 0;
            }

            .ds-table-wrap--cards td[data-label="Siswa"],
            .ds-table-wrap--cards td[data-label="Kontak"],
            .ds-table-wrap--cards td[data-label="Aksi"] {
                grid-column: 1 / -1;
            }

            .ds-table-wrap--cards td[data-label="Siswa"] {
                padding-bottom: 8px !important;
                margin-bottom: 1px;
                border-bottom: 1px solid var(--line) !important;
            }

            .ds-table-wrap--cards td[data-label="Siswa"]::before,
            .ds-table-wrap--cards td[data-label="Aksi"]::before {
                content: none;
            }

            .ds-table-wrap--cards td[data-label="Aksi"] {
                padding-top: 8px !important;
                margin-top: 1px;
                border-top: 1px solid var(--line) !important;
            }

            .ds-table-wrap--cards .ds-actions {
                justify-content: flex-start;
            }

            .ds-table-wrap--cards .ds-chip,
            .ds-table-wrap--cards .badge-status {
                justify-self: start;
            }

            .ds-table-wrap--cards .ds-poin {
                justify-content: flex-start;
            }

            .ds-table-wrap--cards .ds-ico {
                width: 44px;
                height: 44px;
            }

            .ds-table-wrap--cards .ds-ico svg {
                width: 18px;
                height: 18px;
            }

            .ds-table-wrap--cards .ds-name,
            .ds-table-wrap--cards .ds-email {
                max-width: 100%;
                white-space: normal;
                overflow-wrap: anywhere;
            }

            .ds-table-wrap--cards table.data td:first-child {
                position: static !important;
                box-shadow: none !important;
            }

            .ds-table-wrap--cards td.empty-note {
                display: block;
                text-align: center !important;
            }
        }

        @media (max-width: 520px) {
            .ds-table-wrap--cards td {
                grid-template-columns: 1fr;
                gap: 2px;
            }

            .ds-warn-panel {
                position: fixed;
                left: 16px;
                right: 16px;
                top: auto;
                bottom: 16px;
                width: auto;
                max-height: 70vh;
                overflow-y: auto;
            }
        }
    </style>
</head>
<body>

    <?php
    $adminNama = $username;
    $activePage = 'pengguna';
    require __DIR__ . '/navbar-admin.php';
    ?>

    <main id="atas" class="container" style="flex:1; padding: 36px 24px;">

        <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 16px;">
            <div>
                <h1 style="font-family: var(--font-display); font-size: 26px; font-weight: 800; letter-spacing: -0.5px;">Data Siswa</h1>
                <p style="color: var(--muted); font-size: 13px; margin-top: 4px;">Setujui pendaftar baru, atur status akun, dan pantau poin serta peminjaman siswa.</p>
            </div>
            <div class="ds-head-side">
                <?php if ($jumlahMasalah > 0): ?>
                <div class="ds-warn" id="dsWarn">
                    <button type="button" class="ds-warn-btn" id="dsWarnBtn" aria-expanded="false" aria-controls="dsWarnPanel" aria-label="Buka <?= $jumlahMasalah; ?> hal yang perlu ditindaklanjuti" title="Perlu ditindaklanjuti">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                        <span class="ds-warn-count" aria-hidden="true"><?= $jumlahMasalah; ?></span>
                    </button>
                    <div class="ds-warn-panel" id="dsWarnPanel" role="region" aria-labelledby="dsWarnTitle" hidden>
                        <p class="ds-warn-title" id="dsWarnTitle">Perlu ditindaklanjuti</p>
                        <ul class="ds-warn-list">
                            <?php if ($statSiswa['pending'] > 0): ?>
                            <li class="ds-warn-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/></svg>
                                <div>
                                    <strong><?= $statSiswa['pending']; ?> pendaftar menunggu ACC</strong>
                                    <p>Pendaftar belum bisa masuk sampai disetujui atau ditolak.</p>
                                    <a class="ds-warn-link" href="admin-pengguna.php?status=pending">Buka tab Menunggu ACC</a>
                                </div>
                            </li>
                            <?php endif; ?>
                            <?php if ($belumVerifikasiTelp > 0): ?>
                            <li class="ds-warn-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.68 13.31a16 16 0 0 0 3.41 2.6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7 2 2 0 0 1 1.72 2v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.42 19.42 0 0 1-3.33-2.67m-2.67-3.34a19.79 19.79 0 0 1-3.07-8.63A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91"/><path d="M22 2 2 22"/></svg>
                                <div>
                                    <strong><?= $belumVerifikasiTelp; ?> siswa belum punya nomor terverifikasi</strong>
                                    <p>Mereka belum bisa mengajukan peminjaman sampai nomornya dikonfirmasi.</p>
                                    <a class="ds-warn-link" href="admin-pengguna.php?telp=belum">Lihat siswa tanpa nomor</a>
                                </div>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
                <div class="ds-borrow">Sedang meminjam: <?= $sedangPinjam; ?> buku</div>
            </div>
        </div>

        <?php if ($hasilAksi === 'disetujui'): ?>
            <div class="alert-box sukses">Pendaftar disetujui. Akun siswa aktif dan notifikasi sudah dikirim.</div>
        <?php elseif ($hasilAksi === 'ditolak'): ?>
            <div class="alert-box peringatan">Pendaftar ditolak. Akun dinonaktifkan dan siswa sudah diberi notifikasi.</div>
        <?php elseif ($hasilAksi === 'dinonaktifkan'): ?>
            <div class="alert-box info">Akun siswa dinonaktifkan. Siswa tidak bisa login sampai diaktifkan lagi.</div>
        <?php elseif ($hasilAksi === 'diaktifkan'): ?>
            <div class="alert-box info">Akun siswa diaktifkan kembali. Siswa sudah bisa login.</div>
        <?php elseif ($hasilAksi === 'dihapus'): ?>
            <div class="alert-box sukses">Akun siswa dihapus permanen dari database.</div>
        <?php elseif ($hasilAksi === 'poin_berhasil'): ?>
            <div class="alert-box sukses">Poin siswa berhasil diperbarui. Total poin dan riwayat log sudah tersinkron.</div>
        <?php elseif ($hasilAksi === 'gagal_poin'): ?>
            <div class="alert-box error">Poin gagal diperbarui. Pastikan siswa valid, perubahan bukan 0, dan keterangan diisi.</div>
        <?php elseif ($hasilAksi === 'hapus_riwayat'): ?>
            <div class="alert-box error">Akun tidak dihapus karena siswa ini masih punya riwayat peminjaman atau kunjungan.</div>
        <?php elseif ($hasilAksi === 'telepon_terverifikasi'): ?>
            <div class="alert-box sukses">Nomor telepon siswa ditandai terverifikasi. Siswa sekarang boleh mengajukan peminjaman.</div>
        <?php elseif ($hasilAksi === 'telepon_tersimpan'): ?>
            <div class="alert-box info">Nomor telepon disimpan. Status verifikasi direset, jadi hubungi siswa lalu verifikasi ulang.</div>
        <?php elseif ($hasilAksi === 'telepon_batal'): ?>
            <div class="alert-box peringatan">Verifikasi nomor telepon dicabut. Siswa belum bisa mengajukan peminjaman sampai diverifikasi lagi.</div>
        <?php elseif ($hasilAksi === 'telepon_invalid'): ?>
            <div class="alert-box error">Nomor telepon tidak valid. Gunakan format 08..., 62..., atau +62....</div>
        <?php elseif ($hasilAksi === 'telepon_kosong'): ?>
            <div class="alert-box error">Nomor telepon masih kosong atau tidak valid. Isi nomornya dulu sebelum verifikasi.</div>
        <?php elseif ($hasilAksi === 'telepon_gagal'): ?>
            <div class="alert-box error">Aksi nomor telepon gagal. Data siswa tidak ditemukan atau aksi tidak dikenal.</div>
        <?php elseif ($hasilAksi === 'gagal'): ?>
            <div class="alert-box error">Aksi gagal diproses. Data siswa tidak ditemukan atau statusnya sudah sesuai.</div>
        <?php endif; ?>

        <?php if ($telpFilter === 'belum'): ?>
            <div class="ds-filter-note">
                Menampilkan siswa yang nomor teleponnya belum terverifikasi.
                <a href="admin-pengguna.php<?= $statusFilter !== 'semua' ? '?status=' . htmlspecialchars($statusFilter) : ''; ?>">Tampilkan semua siswa</a>
            </div>
        <?php endif; ?>

        <div class="stat-grid-mobile" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 24px;">
            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #2563eb;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Total Siswa</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #2563eb;"><?= $totalSiswa; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Semua akun siswa terdaftar</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #d97706;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Menunggu ACC</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #d97706;"><?= $statSiswa['pending']; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Pendaftar belum diverifikasi</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #16a34a;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Aktif</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #16a34a;"><?= $statSiswa['aktif']; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Bisa masuk dan meminjam</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position: relative; overflow: hidden;">
                <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #dc2626;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Nonaktif</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px; color: #dc2626;"><?= $statSiswa['nonaktif']; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Akun dikunci sementara</div>
            </div>
        </div>

        <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
            <div class="filter-bar">
                <div class="filter-tabs">
                    <?php
                    $tabDaftar = [
                        'semua' => 'Semua (' . $totalSiswa . ')',
                        'pending' => 'Menunggu ACC (' . $statSiswa['pending'] . ')',
                        'aktif' => 'Aktif (' . $statSiswa['aktif'] . ')',
                        'nonaktif' => 'Nonaktif (' . $statSiswa['nonaktif'] . ')',
                    ];
                    foreach ($tabDaftar as $nilai => $label):
                        $p = [];
                        if ($nilai !== 'semua') $p['status'] = $nilai;
                        if ($cariQ !== '') $p['q'] = $cariQ;
                        if ($telpFilter === 'belum') $p['telp'] = 'belum';
                        $tautan = 'admin-pengguna.php' . (!empty($p) ? '?' . http_build_query($p) : '');
                    ?>
                        <a href="<?= htmlspecialchars($tautan); ?>" class="filter-tab <?= $statusFilter === $nilai ? 'active' : ''; ?>"><?= $label; ?></a>
                    <?php endforeach; ?>
                </div>

                <form action="admin-pengguna.php" method="GET" class="search-form">
                    <?php if ($statusFilter !== 'semua'): ?>
                        <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter); ?>">
                    <?php endif; ?>
                    <?php if ($telpFilter === 'belum'): ?>
                        <input type="hidden" name="telp" value="belum">
                    <?php endif; ?>
                    <input type="text" name="q" class="input-ctrl" placeholder="Cari nama, NIS, email, atau kelas..." value="<?= htmlspecialchars($cariQ); ?>" aria-label="Cari siswa" style="min-width: 260px;">
                    <button type="submit" class="btn-aksi" style="background: #2563eb; color: #ffffff; padding: 9px 16px;">Terapkan</button>
                    <?php if ($cariQ !== ''): ?>
                        <?php
                        $resetParams = [];
                        if ($statusFilter !== 'semua') $resetParams['status'] = $statusFilter;
                        if ($telpFilter === 'belum') $resetParams['telp'] = 'belum';
                        $resetUrl = 'admin-pengguna.php' . (!empty($resetParams) ? '?' . http_build_query($resetParams) : '');
                        ?>
                        <a href="<?= htmlspecialchars($resetUrl); ?>" class="btn-aksi" style="background: var(--line); color: var(--muted); text-decoration: none; display: inline-flex; align-items: center; padding: 9px 16px; box-sizing: border-box;">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <p class="ds-hint">
                Nomor telepon hanya terlihat oleh admin. Arahkan kursor ke ikon untuk melihat fungsinya.
            </p>

            <div class="table-wrap ds-table-wrap ds-table-wrap--cards" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 12px;">
                <table class="data ds-table">
                    <thead>
                        <tr>
                            <th>Siswa</th>
                            <th>NIS / Kelas</th>
                            <th>Kontak</th>
                            <th>Status</th>
                            <th class="ds-center">Poin</th>
                            <th class="ds-center">Dipinjam</th>
                            <th class="ds-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftarSiswa)): ?>
                            <tr>
                                <td colspan="7" class="empty-note" data-label="" style="text-align: center; padding: 28px; color: var(--muted);">
                                    <?php if ($cariQ !== '' || $statusFilter !== 'semua' || $telpFilter === 'belum'): ?>
                                        Tidak ada siswa yang cocok dengan filter ini.
                                    <?php else: ?>
                                        Belum ada akun siswa yang terdaftar.
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftarSiswa as $siswa): ?>
                                <?php
                                $statusS = strtolower(trim((string)($siswa['status'] ?? '')));
                                $fotoS = trim((string)($siswa['foto'] ?? ''));
                                $punyaFotoS = $fotoS !== '' && file_exists(__DIR__ . '/' . $fotoS);
                                $namaS = (string)$siswa['nama'];
                                $namaAttrS = htmlspecialchars($namaS, ENT_QUOTES);
                                $teleponS = trim((string)($siswa['telepon'] ?? ''));
                                $terverifikasiS = (int)($siswa['telepon_terverifikasi'] ?? 0) === 1;
                                $waS = $teleponS !== '' ? preg_replace('/^0/', '62', $teleponS) : '';
                                $waPesanS = rawurlencode('Halo ' . $namaS . ', ini Pustakawan Skaju. Kami ingin konfirmasi nomor telepon untuk akun perpustakaan. Apakah nomor ini benar milik kamu?');
                                $uidS = 'USR-' . str_pad((string)$siswa['UserID'], 5, '0', STR_PAD_LEFT);
                                ?>
                                <tr>
                                    <td data-label="Siswa">
                                        <div class="ds-person">
                                            <?php if ($punyaFotoS): ?>
                                                <img class="avatar-siswa" src="<?= htmlspecialchars($fotoS, ENT_QUOTES); ?>" alt="">
                                            <?php else: ?>
                                                <span class="avatar-huruf" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr($namaS, 0, 1))); ?></span>
                                            <?php endif; ?>
                                            <div class="ds-person-body">
                                                <strong class="ds-name" title="<?= $namaAttrS; ?>"><?= htmlspecialchars($namaS); ?></strong>
                                                <span class="ds-uid"><?= $uidS; ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="NIS / Kelas">
                                        <div class="ds-stack">
                                            <span class="ds-nis"><?= htmlspecialchars((string)$siswa['nis']); ?></span>
                                            <span class="ds-muted"><?= htmlspecialchars((string)$siswa['kelas']); ?></span>
                                        </div>
                                    </td>
                                    <td data-label="Kontak">
                                        <div class="ds-stack">
                                            <a class="ds-email" href="mailto:<?= htmlspecialchars((string)$siswa['email'], ENT_QUOTES); ?>" title="<?= htmlspecialchars((string)$siswa['email'], ENT_QUOTES); ?>"><?= htmlspecialchars((string)$siswa['email']); ?></a>
                                            <div class="ds-phone-row">
                                                <?php if ($teleponS !== ''): ?>
                                                    <a class="ds-phone" href="tel:<?= htmlspecialchars($teleponS, ENT_QUOTES); ?>"><?= htmlspecialchars($teleponS); ?></a>
                                                    <a class="ds-wa" href="https://wa.me/<?= htmlspecialchars($waS, ENT_QUOTES); ?>?text=<?= htmlspecialchars($waPesanS, ENT_QUOTES); ?>" target="_blank" rel="noopener" title="Chat WhatsApp" aria-label="Chat WhatsApp dengan <?= $namaAttrS; ?>">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="ds-phone ds-phone--empty">Belum ada nomor</span>
                                                <?php endif; ?>

                                                <?php if ($teleponS === ''): ?>
                                                    <span class="ds-chip ds-chip--off">Tanpa nomor</span>
                                                <?php elseif ($terverifikasiS): ?>
                                                    <span class="ds-chip ds-chip--ok">Terverifikasi</span>
                                                <?php else: ?>
                                                    <span class="ds-chip ds-chip--warn">Belum verifikasi</span>
                                                <?php endif; ?>

                                                <form action="admin-pengguna.php" method="POST" style="display: inline-flex; align-items: center; gap: 4px; margin: 0;">
                                                    <input type="hidden" name="action" value="telepon">
                                                    <input type="hidden" name="user_id" value="<?= (int)$siswa['UserID']; ?>">
                                                    <input type="hidden" name="filter_status" value="<?= htmlspecialchars($statusFilter); ?>">
                                                    <input type="hidden" name="filter_q" value="<?= htmlspecialchars($cariQ); ?>">
                                                    <input type="hidden" name="filter_telp" value="<?= htmlspecialchars($telpFilter); ?>">

                                                    <button type="button" class="ds-ico ds-ico--neutral" title="<?= $teleponS === '' ? 'Isi nomor telepon' : 'Ubah nomor telepon'; ?>" aria-label="<?= $teleponS === '' ? 'Isi nomor telepon' : 'Ubah nomor telepon'; ?> <?= $namaAttrS; ?>" onclick="ubahTeleponSiswa(<?= (int)$siswa['UserID']; ?>, <?= htmlspecialchars(json_encode($teleponS, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), ENT_QUOTES); ?>)">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                                    </button>

                                                    <?php if ($teleponS !== '' && !$terverifikasiS): ?>
                                                        <button type="submit" name="subaksi" value="verifikasi" class="ds-ico ds-ico--ok" title="Tandai nomor terverifikasi" aria-label="Tandai nomor <?= $namaAttrS; ?> terverifikasi">
                                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                                        </button>
                                                    <?php elseif ($terverifikasiS): ?>
                                                        <button type="submit" name="subaksi" value="batal" class="ds-ico" title="Cabut verifikasi nomor" aria-label="Cabut verifikasi nomor <?= $namaAttrS; ?>" onclick="return confirm('Cabut verifikasi nomor telepon siswa ini?');">
                                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                                                        </button>
                                                    <?php endif; ?>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge-status badge-<?= htmlspecialchars($statusS); ?>">
                                            <?= htmlspecialchars($labelStatus[$statusS] ?? ucfirst($statusS)); ?>
                                        </span>
                                    </td>
                                    <td data-label="Poin" class="ds-center">
                                        <span class="ds-poin">
                                            <span class="ds-num"><?= (int)$siswa['poin']; ?></span>
                                            <button type="button" class="ds-ico ds-ico--neutral" title="Atur poin siswa" aria-label="Atur poin <?= $namaAttrS; ?>" onclick="aturPoinSiswa(<?= (int)$siswa['UserID']; ?>)">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                            </button>
                                        </span>
                                    </td>
                                    <td data-label="Dipinjam" class="ds-center" title="Total peminjaman: <?= (int)$siswa['total_pinjam']; ?>">
                                        <span class="ds-num"><?= (int)$siswa['dipinjam']; ?></span>
                                    </td>
                                    <td data-label="Aksi" class="ds-center">
                                        <form action="admin-pengguna.php" method="POST" class="ds-actions">
                                            <input type="hidden" name="action" value="siswa">
                                            <input type="hidden" name="user_id" value="<?= (int)$siswa['UserID']; ?>">
                                            <input type="hidden" name="filter_status" value="<?= htmlspecialchars($statusFilter); ?>">
                                            <input type="hidden" name="filter_q" value="<?= htmlspecialchars($cariQ); ?>">
                                            <input type="hidden" name="filter_telp" value="<?= htmlspecialchars($telpFilter); ?>">

                                            <?php if ($statusS === 'pending'): ?>
                                                <button type="submit" name="aksi" value="setujui" class="ds-ico ds-ico--ok" title="Setujui pendaftaran" aria-label="Setujui pendaftaran <?= $namaAttrS; ?>">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                                </button>
                                                <button type="submit" name="aksi" value="tolak" class="ds-ico ds-ico--no" title="Tolak pendaftaran" aria-label="Tolak pendaftaran <?= $namaAttrS; ?>" onclick="return confirm('Tolak pendaftaran ini? Akun dinonaktifkan dan siswa diberi notifikasi.');">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                                </button>
                                            <?php elseif ($statusS === 'aktif'): ?>
                                                <button type="submit" name="aksi" value="nonaktifkan" class="ds-ico ds-ico--neutral" title="Nonaktifkan akun" aria-label="Nonaktifkan akun <?= $namaAttrS; ?>" onclick="return confirm('Nonaktifkan akun siswa ini? Siswa tidak bisa login sampai diaktifkan lagi.');">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" name="aksi" value="aktifkan" class="ds-ico ds-ico--ok" title="Aktifkan akun" aria-label="Aktifkan akun <?= $namaAttrS; ?>">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                                                </button>
                                            <?php endif; ?>

                                            <button type="submit" name="aksi" value="hapus" class="ds-ico ds-ico--outline" title="Hapus akun" aria-label="Hapus akun <?= $namaAttrS; ?>" onclick="return confirm('Hapus akun siswa ini permanen? Tindakan ini tidak bisa dibatalkan.');">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                                            </button>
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

        function aturPoinSiswa(userId) {
            const deltaRaw = prompt('Tambah/kurangi poin siswa ini.\nContoh: 10 untuk menambah, -5 untuk mengurangi:', '');
            if (deltaRaw === null) return;

            const delta = parseInt(deltaRaw, 10);
            if (!Number.isInteger(delta) || delta === 0) {
                alert('Masukkan angka bulat selain 0.');
                return;
            }

            const ket = prompt('Keterangan perubahan poin:', delta > 0 ? 'Penambahan poin manual oleh admin' : 'Pengurangan poin manual oleh admin');
            if (ket === null) return;
            if (!ket.trim()) {
                alert('Keterangan wajib diisi.');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'admin-pengguna.php';
            form.style.display = 'none';

            const fields = {
                action: 'atur_poin',
                user_id: userId,
                perubahan_poin: delta,
                keterangan_poin: ket.trim(),
                filter_status: <?= json_encode($statusFilter, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?>,
                filter_q: <?= json_encode($cariQ, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?>,
                filter_telp: <?= json_encode($telpFilter, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?>
            };

            Object.keys(fields).forEach(function (name) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = fields[name];
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
        }

        function ubahTeleponSiswa(userId, teleponSekarang) {
            const nomorRaw = prompt('Nomor telepon siswa (format 08..., 62..., atau +62...).\nMengubah nomor akan mereset status verifikasi.', teleponSekarang || '');
            if (nomorRaw === null) return;

            const nomor = nomorRaw.trim();
            if (!nomor) {
                alert('Nomor telepon wajib diisi.');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'admin-pengguna.php';
            form.style.display = 'none';

            const fields = {
                action: 'telepon',
                subaksi: 'simpan',
                user_id: userId,
                telepon_baru: nomor,
                filter_status: <?= json_encode($statusFilter, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?>,
                filter_q: <?= json_encode($cariQ, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?>,
                filter_telp: <?= json_encode($telpFilter, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?>
            };

            Object.keys(fields).forEach(function (name) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = fields[name];
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
        }

        /* ==================================================
           Warning popover (DS issues): open/close/Escape
           ================================================== */
        (function () {
            var btn = document.getElementById('dsWarnBtn');
            var panel = document.getElementById('dsWarnPanel');
            if (!btn || !panel) return;

            function buka() {
                panel.hidden = false;
                btn.setAttribute('aria-expanded', 'true');
                btn.focus();
            }

            function tutup() {
                panel.hidden = true;
                btn.setAttribute('aria-expanded', 'false');
            }

            btn.addEventListener('click', function (event) {
                event.stopPropagation();
                if (panel.hidden) buka(); else tutup();
            });

            document.addEventListener('click', function (event) {
                if (!panel.contains(event.target) && !btn.contains(event.target)) tutup();
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !panel.hidden) tutup();
            });
        })();
    </script>
</body>
</html>