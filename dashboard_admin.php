<?php
session_start();
require_once __DIR__ . '/koneksi.php';

// Cek autentikasi admin
$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'admin') {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'] ?? 'Admin Skaju';
$hurufProfil = strtoupper(substr($username, 0, 1));

// Ambil data statistik riil dari database
$totalBuku = 0;
$resBuku = mysqli_query($conn, "SELECT COUNT(*) as total FROM buku");
if ($resBuku) {
    $totalBuku = (int)mysqli_fetch_assoc($resBuku)['total'];
}

$totalAnggota = 0;
$resAnggota = mysqli_query($conn, "SELECT COUNT(*) as total FROM user WHERE LOWER(role) = 'siswa'");
if ($resAnggota) {
    $totalAnggota = (int)mysqli_fetch_assoc($resAnggota)['total'];
}

// Pendaftar yang menunggu ACC admin (status pending)
$pendingAcc = 0;
$resPending = @mysqli_query($conn, "SELECT COUNT(*) as total FROM user WHERE LOWER(role) = 'siswa' AND status = 'pending'");
if ($resPending) {
    $pendingAcc = (int)mysqli_fetch_assoc($resPending)['total'];
    mysqli_free_result($resPending);
}

$peminjamanAktif = 0;
$resPinjam = mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status_peminjaman = 'dipinjam'");
if ($resPinjam) {
    $peminjamanAktif = (int)mysqli_fetch_assoc($resPinjam)['total'];
}

// Ambil data transaksi terakhir dari database
$transaksiTerakhir = [];
$resTrx = mysqli_query($conn, "SELECT p.PeminjamanID, u.nama as nama_user, b.judul, p.tgl_pinjam, p.status_peminjaman FROM peminjaman p JOIN user u ON p.UserID = u.UserID JOIN buku b ON p.BukuID = b.BukuID ORDER BY p.PeminjamanID DESC LIMIT 5");
if ($resTrx) {
    while ($row = mysqli_fetch_assoc($resTrx)) {
        $transaksiTerakhir[] = $row;
    }
}

// --- Kelola Admin (tambah / hapus) ---
$pesan_admin = "";
$tipe_pesan_admin = "";
$old_admin = ["nama" => "", "email" => "", "nis" => ""];
$buka_modal_admin = false;

$adminPertamaID = 0;
$resFirst = @mysqli_query($conn, "SELECT MIN(UserID) AS id FROM user WHERE LOWER(role) = 'admin'");
if ($resFirst && ($fr = mysqli_fetch_assoc($resFirst))) $adminPertamaID = (int)($fr['id'] ?? 0);
if ($resFirst) mysqli_free_result($resFirst);
$sesiAdminID = (int)($_SESSION["UserID"] ?? 0);
$isAdminPertama = ($sesiAdminID > 0 && $adminPertamaID > 0 && $sesiAdminID === $adminPertamaID);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi_admin = $_POST["aksi_admin"] ?? "";

    if ($aksi_admin === "tambah") {
        $nama_admin_baru = trim($_POST["nama_admin"] ?? "");
        $email_admin_baru = trim($_POST["email_admin"] ?? "");
        $nis_admin_baru = trim($_POST["nis_admin"] ?? "");
        $pass_admin_baru = $_POST["password_admin"] ?? "";

        $old_admin = ["nama" => $nama_admin_baru, "email" => $email_admin_baru, "nis" => $nis_admin_baru];

        if ($nama_admin_baru === "" || $email_admin_baru === "" || $nis_admin_baru === "" || $pass_admin_baru === "") {
            $pesan_admin = "Semua kolom tambah admin wajib diisi.";
            $tipe_pesan_admin = "error";
            $buka_modal_admin = true;
        } elseif (!filter_var($email_admin_baru, FILTER_VALIDATE_EMAIL)) {
            $pesan_admin = "Format email admin tidak valid.";
            $tipe_pesan_admin = "error";
            $buka_modal_admin = true;
        } elseif (strlen($nis_admin_baru) < 3) {
            $pesan_admin = "NIS / NIP minimal 3 karakter.";
            $tipe_pesan_admin = "error";
            $buka_modal_admin = true;
        } elseif (strlen($pass_admin_baru) < 6) {
            $pesan_admin = "Password admin minimal 6 karakter.";
            $tipe_pesan_admin = "error";
            $buka_modal_admin = true;
        } else {
            $cek = $conn->prepare("SELECT UserID FROM user WHERE nis = ? OR email = ? LIMIT 1");
            if ($cek) {
                $cek->bind_param("ss", $nis_admin_baru, $email_admin_baru);
                $cek->execute();
                $hasil_cek = $cek->get_result();
                if ($hasil_cek && $hasil_cek->num_rows > 0) {
                    $pesan_admin = "NIS / NIP atau email tersebut sudah terdaftar.";
                    $tipe_pesan_admin = "error";
                    $buka_modal_admin = true;
                } else {
                    $hash_admin = password_hash($pass_admin_baru, PASSWORD_DEFAULT);
                    $role_admin = "admin";
                    $kelas_admin = "Admin";
                    $status_admin = "aktif";
                    $poin_admin = 0;
                    $stmt = $conn->prepare("INSERT INTO user (nama, nis, email, password, role, kelas, status, poin) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt) {
                        $stmt->bind_param("sssssssi", $nama_admin_baru, $nis_admin_baru, $email_admin_baru, $hash_admin, $role_admin, $kelas_admin, $status_admin, $poin_admin);
                        if ($stmt->execute()) {
                            header("Location: dashboard_admin.php?admin_ok=1");
                            exit;
                        } else {
                            $pesan_admin = "Gagal menambah admin: " . $stmt->error;
                            $tipe_pesan_admin = "error";
                            $buka_modal_admin = true;
                        }
                        $stmt->close();
                    } else {
                        $pesan_admin = "Gagal menyiapkan data admin: " . $conn->error;
                        $tipe_pesan_admin = "error";
                        $buka_modal_admin = true;
                    }
                }
                $cek->close();
            } else {
                $pesan_admin = "Gagal memeriksa data admin: " . $conn->error;
                $tipe_pesan_admin = "error";
                $buka_modal_admin = true;
            }
        }
    } elseif ($aksi_admin === "hapus") {
        $hapus_id = (int)($_POST["admin_id"] ?? 0);
        if (!$isAdminPertama) {
            header("Location: dashboard_admin.php?admin_err=Hanya+admin+pertama+yang+bisa+kick+admin");
            exit;
        } elseif ($hapus_id <= 0) {
            header("Location: dashboard_admin.php?admin_err=ID+tidak+valid");
            exit;
        } elseif ($hapus_id === $sesiAdminID || $hapus_id === $adminPertamaID) {
            header("Location: dashboard_admin.php?admin_err=Tidak+bisa+kick+akun+sendiri+atau+admin+pertama");
            exit;
        } else {
            $stmt = $conn->prepare("DELETE FROM user WHERE UserID = ? AND LOWER(role) = 'admin'");
            if ($stmt) {
                $stmt->bind_param("i", $hapus_id);
                $stmt->execute();
                $stmt->close();
            }
            header("Location: dashboard_admin.php?admin_hapus=1");
            exit;
        }
    } elseif ($aksi_admin === "ban") {
        $target_id = (int)($_POST["admin_id"] ?? 0);
        $mode = $_POST["mode"] ?? "";
        if (!$isAdminPertama) {
            header("Location: dashboard_admin.php?admin_err=Hanya+admin+pertama+yang+bisa+ban+admin");
            exit;
        } elseif ($target_id <= 0 || !in_array($mode, ["ban", "buka"], true)) {
            header("Location: dashboard_admin.php?admin_err=Aksi+ban+tidak+valid");
            exit;
        } elseif ($target_id === $sesiAdminID || $target_id === $adminPertamaID) {
            header("Location: dashboard_admin.php?admin_err=Tidak+bisa+ban+akun+sendiri+atau+admin+pertama");
            exit;
        } else {
            $statusBaru = $mode === "ban" ? "nonaktif" : "aktif";
            $stmt = $conn->prepare("UPDATE user SET status = ? WHERE UserID = ? AND LOWER(role) = 'admin'");
            if ($stmt) {
                $stmt->bind_param("si", $statusBaru, $target_id);
                $stmt->execute();
                $stmt->close();
            }
            header("Location: dashboard_admin.php?" . ($mode === "ban" ? "admin_ban=1" : "admin_buka=1"));
            exit;
        }
    }
}

if (isset($_GET["admin_ok"])) {
    $pesan_admin = "Admin baru berhasil ditambahkan.";
    $tipe_pesan_admin = "success";
} elseif (isset($_GET["admin_hapus"])) {
    $pesan_admin = "Admin di-kick. Akun dihapus permanen.";
    $tipe_pesan_admin = "success";
} elseif (isset($_GET["admin_ban"])) {
    $pesan_admin = "Admin di-ban. Akun dikunci dan tidak bisa masuk.";
    $tipe_pesan_admin = "success";
} elseif (isset($_GET["admin_buka"])) {
    $pesan_admin = "Ban dibuka. Akun admin aktif kembali.";
    $tipe_pesan_admin = "success";
} elseif (isset($_GET["admin_err"])) {
    $pesan_admin = htmlspecialchars($_GET["admin_err"]);
    $tipe_pesan_admin = "error";
}

// Ambil daftar admin riil untuk tabel
$adminList = [];
$resAdmin = mysqli_query($conn, "SELECT UserID, nama, nis, email, status FROM user WHERE LOWER(role) = 'admin' ORDER BY UserID DESC");
if ($resAdmin) {
    while ($row = mysqli_fetch_assoc($resAdmin)) {
        $adminList[] = $row;
    }
}
$totalAdmin = count($adminList);

// === PILIHAN PUSTAKAWAN ===
$pesan_pilihan = "";
$tipe_pilihan = "";
$hasPilihanCol = false;
$cekCol = @mysqli_query($conn, "SHOW COLUMNS FROM buku LIKE 'is_pilihan'");
if ($cekCol) {
    $hasPilihanCol = mysqli_num_rows($cekCol) > 0;
    mysqli_free_result($cekCol);
}
if (!$hasPilihanCol) {
    @mysqli_query($conn, "ALTER TABLE buku ADD COLUMN is_pilihan TINYINT(1) NOT NULL DEFAULT 0");
    $hasPilihanCol = true;
}
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS pilihan_config (id INT PRIMARY KEY, eyebrow VARCHAR(120) NOT NULL DEFAULT 'Pilihan pustakawan', title TEXT NOT NULL, description TEXT NOT NULL)");
$cekCfg = @mysqli_query($conn, "SELECT id FROM pilihan_config WHERE id = 1 LIMIT 1");
$cfgAda = $cekCfg ? mysqli_num_rows($cekCfg) > 0 : false;
if ($cekCfg) mysqli_free_result($cekCfg);
if (!$cfgAda) {
    $defTitle = "Bukan sekadar membaca, tetapi menemukan wawasan baru.";
    $defDesc = "Temukan rekomendasi buku pilihan yang dapat membantu kegiatan belajar dan menambah pengetahuan.";
    $stmtDef = $conn->prepare("INSERT INTO pilihan_config (id, eyebrow, title, description) VALUES (1, 'Pilihan pustakawan', ?, ?)");
    if ($stmtDef) {
        $stmtDef->bind_param("ss", $defTitle, $defDesc);
        @$stmtDef->execute();
        $stmtDef->close();
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["aksi_pilihan"])) {
    $aksi_pil = $_POST["aksi_pilihan"] ?? "";
    if ($aksi_pil === "tambah") {
        $bukuID = (int)($_POST["buku_id"] ?? 0);
        if ($bukuID <= 0) {
            header("Location: dashboard_admin.php?pilihan_err=Buku+tidak+valid");
            exit;
        }
        $hitung = 0;
        $rHit = @mysqli_query($conn, "SELECT COUNT(*) AS c FROM buku WHERE is_pilihan = 1");
        if ($rHit && ($h = mysqli_fetch_assoc($rHit))) $hitung = (int)$h["c"];
        if ($rHit) mysqli_free_result($rHit);
        if ($hitung >= 3) {
            header("Location: dashboard_admin.php?pilihan_err=Maksimal+3+buku.+Hapus+salah+satu+dulu.");
            exit;
        }
        $st = $conn->prepare("UPDATE buku SET is_pilihan = 1 WHERE BukuID = ?");
        if ($st) { $st->bind_param("i", $bukuID); $st->execute(); $st->close(); }
        header("Location: dashboard_admin.php?pilihan_ok=1");
        exit;
    } elseif ($aksi_pil === "hapus") {
        $bukuID = (int)($_POST["buku_id"] ?? 0);
        $st = $conn->prepare("UPDATE buku SET is_pilihan = 0 WHERE BukuID = ?");
        if ($st) { $st->bind_param("i", $bukuID); $st->execute(); $st->close(); }
        header("Location: dashboard_admin.php?pilihan_hapus=1");
        exit;
    } elseif ($aksi_pil === "simpan_teks") {
        $eyebrow = trim($_POST["eyebrow"] ?? "");
        $title = trim($_POST["title"] ?? "");
        $desc = trim($_POST["description"] ?? "");
        if ($eyebrow === "" || $title === "" || $desc === "") {
            header("Location: dashboard_admin.php?pilihan_err=Teks+tidak+boleh+kosong");
            exit;
        }
        $st = $conn->prepare("UPDATE pilihan_config SET eyebrow = ?, title = ?, description = ? WHERE id = 1");
        if ($st) { $st->bind_param("sss", $eyebrow, $title, $desc); $st->execute(); $st->close(); }
        header("Location: dashboard_admin.php?pilihan_teks=1");
        exit;
    }
}
if (isset($_GET["pilihan_ok"])) { $pesan_pilihan = "Buku ditambahkan ke Pilihan Pustakawan."; $tipe_pilihan = "success"; }
elseif (isset($_GET["pilihan_hapus"])) { $pesan_pilihan = "Buku dihapus dari Pilihan Pustakawan."; $tipe_pilihan = "success"; }
elseif (isset($_GET["pilihan_teks"])) { $pesan_pilihan = "Teks Pilihan Pustakawan disimpan."; $tipe_pilihan = "success"; }
elseif (isset($_GET["pilihan_err"])) { $pesan_pilihan = htmlspecialchars($_GET["pilihan_err"]); $tipe_pilihan = "error"; }

$pilihanConfig = ["eyebrow" => "Pilihan pustakawan", "title" => "Bukan sekadar membaca, tetapi menemukan wawasan baru.", "description" => "Temukan rekomendasi buku pilihan yang dapat membantu kegiatan belajar dan menambah pengetahuan."];
$rCfg = @mysqli_query($conn, "SELECT eyebrow, title, description FROM pilihan_config WHERE id = 1 LIMIT 1");
if ($rCfg && ($c = mysqli_fetch_assoc($rCfg))) $pilihanConfig = $c;
if ($rCfg) mysqli_free_result($rCfg);

$pilihanList = [];
$rPil = @mysqli_query($conn, "SELECT b.BukuID, b.judul, b.penulis, b.kategori, b.stok,
    (SELECT AVG(u.rating) FROM ulasan u WHERE u.BukuID = b.BukuID) AS rata,
    (SELECT COUNT(*) FROM ulasan u WHERE u.BukuID = b.BukuID) AS total_ulasan
FROM buku b WHERE b.is_pilihan = 1 ORDER BY b.BukuID DESC");
if ($rPil) { while ($row = mysqli_fetch_assoc($rPil)) $pilihanList[] = $row; mysqli_free_result($rPil); }

$bukuOptions = [];
$rOpt = @mysqli_query($conn, "SELECT b.BukuID, b.judul, b.penulis, b.stok,
    (SELECT AVG(u.rating) FROM ulasan u WHERE u.BukuID = b.BukuID) AS rata,
    (SELECT COUNT(*) FROM ulasan u WHERE u.BukuID = b.BukuID) AS total_ulasan
FROM buku b WHERE b.is_pilihan = 0 ORDER BY b.judul ASC LIMIT 200");
if ($rOpt) { while ($row = mysqli_fetch_assoc($rOpt)) $bukuOptions[] = $row; mysqli_free_result($rOpt); }
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | Skaju Pustaka</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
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
        html.dark .stat-card .stat-title,
        html.dark-mode .stat-card .stat-title,
        html.dark table.data th,
        html.dark-mode table.data th,
        html.dark .footer-navy-heading,
        html.dark-mode .footer-navy-heading {
            color: var(--yellow-accent) !important;
        }

        .date-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            background: var(--card-bg) !important;
            border: 1px solid var(--line) !important;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
            color: var(--ink) !important;
        }

        /* GRID STATISTIK: PASTI 4 KOLOM DALAM SATU BARIS */
        .stats-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            width: 100%;
            margin-bottom: 24px;
            box-sizing: border-box;
        }

        @media (max-width: 992px) {
            .stats-grid-4 {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .stats-grid-4 {
                grid-template-columns: 1fr;
            }
        }

        .stat-card, .card-table {
            background: var(--card-bg) !important;
            border-color: var(--line) !important;
            color: var(--ink) !important;
            width: 100%;
            box-sizing: border-box;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            border-color: #93C5FD !important;
            box-shadow: 0 12px 28px -8px rgba(23, 35, 60, 0.12) !important;
        }

        .stat-number {
            font-family: var(--font-display);
            font-size: 32px;
            font-weight: 800;
            margin-top: 8px;
        }

        .stat-number.stat-blue { color: #2563eb; }
        .stat-number.stat-green { color: #16a34a; }
        .stat-number.stat-orange { color: #ea580c; }
        .stat-number.stat-sky { color: #0284c7; }

        html.dark .stat-number.stat-blue,
        html.dark-mode .stat-number.stat-blue { color: #60a5fa !important; }

        html.dark .stat-number.stat-green,
        html.dark-mode .stat-number.stat-green { color: #4ade80 !important; }

        html.dark .stat-number.stat-orange,
        html.dark-mode .stat-number.stat-orange { color: #fb923c !important; }

        html.dark .stat-number.stat-sky,
        html.dark-mode .stat-number.stat-sky { color: #38bdf8 !important; }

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

        .btn-primary {
            min-height: 40px;
            padding: 8px 18px;
            border-radius: 10px;
            border: none;
            background: #2563eb;
            color: #fff;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }
        .btn-primary:hover { background: #1d4ed8; }

        .btn-ghost {
            min-height: 36px;
            padding: 6px 14px;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: transparent;
            color: var(--ink);
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
        }

        .btn-danger {
            min-height: 36px;
            padding: 6px 14px;
            border-radius: 8px;
            border: 1px solid #fecaca;
            background: #fef2f2;
            color: #991b1b;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
        }
        html.dark .btn-danger,
        html.dark-mode .btn-danger {
            background: rgba(153, 27, 27, 0.3);
            border-color: #7f1d1d;
            color: #fca5a5;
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
        html.dark .badge-aktif,
        html.dark-mode .badge-aktif {
            background: rgba(22, 101, 52, 0.3);
            color: #4ade80;
        }
        .badge-nonaktif {
            background: #fee2e2;
            color: #991b1b;
        }
        html.dark .badge-nonaktif,
        html.dark-mode .badge-nonaktif {
            background: rgba(153, 27, 27, 0.3);
            color: #f87171;
        }

        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 100;
        }
        .modal-backdrop.open { display: flex; }
        .modal-box {
            width: 100%;
            max-width: 440px;
            background: var(--card-bg);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 22px;
            color: var(--ink);
        }
        .modal-box .field { margin-bottom: 14px; }
        .modal-box .field label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px; }
        .modal-box .field input {
            width: 100%;
            min-height: 44px;
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 14px;
            background: transparent;
            color: var(--ink);
            box-sizing: border-box;
        }
        .field-error { font-size: 12px; color: #dc2626; margin-top: 4px; display: none; }
        .form-note { font-size: 12px; color: var(--muted); margin-top: 10px; }
    </style>
</head>
<body>

    <!-- NAVBAR ADMIN -->
    <?php 
    $adminNama = $username;
    $activePage = 'dashboard';
    require __DIR__ . '/Navbar-admin.php'; 
    ?>

    <!-- CONTENT -->
    <main id="atas" class="container" style="flex:1; width:100%; max-width:1200px; margin:0 auto; padding: 32px 16px; box-sizing:border-box;">
        
        <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap:wrap; gap:16px;">
            <div>
                <h1 style="font-family: var(--font-display); font-size: 26px; font-weight: 800; letter-spacing: -0.5px; margin: 0 0 4px;">Dashboard Admin</h1>
                <p style="color: var(--muted); font-size: 13px; margin: 0;">Ringkasan data perpustakaan digital SMK Negeri 7 Batam.</p>
            </div>
            
            <!-- BADGE TANGGAL DENGAN IKON SVG -->
            <div class="date-badge">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <span><?= date('d M Y'); ?></span>
            </div>
        </div>

        <!-- STATS CARDS: PERSIS 4 KOTAK SEJAJAR DALAM SATU BARIS -->
        <div class="stats-grid-4">
            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; border-top: 3px solid #2563eb !important;">
                <div style="font-size: 11px; font-weight: 800; color: var(--muted); text-transform: uppercase;">Total Buku</div>
                <div class="stat-number stat-blue"><?= $totalBuku; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 4px;">Koleksi terdaftar di sistem</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; border-top: 3px solid #16a34a !important;">
                <div style="font-size: 11px; font-weight: 800; color: var(--muted); text-transform: uppercase;">Anggota Aktif</div>
                <div class="stat-number stat-green"><?= $totalAnggota; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 4px;">Siswa terdaftar</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; border-top: 3px solid #ea580c !important;">
                <div style="font-size: 11px; font-weight: 800; color: var(--muted); text-transform: uppercase;">Peminjaman Aktif</div>
                <div class="stat-number stat-orange"><?= $peminjamanAktif; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 4px;">Buku sedang dipinjam</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 18px; padding: 22px; border-top: 3px solid #0284c7 !important;">
                <div style="font-size: 11px; font-weight: 800; color: var(--muted); text-transform: uppercase;">Jumlah Admin</div>
                <div class="stat-number stat-sky"><?= $totalAdmin; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 4px;">Akun pengelola aktif</div>
            </div>
        </div>

        <?php if (!empty($pesan_admin)): ?>
        <div style="padding:12px 16px; border-radius:10px; font-size:13px; font-weight:600; margin-bottom:18px; background:<?= $tipe_pesan_admin === 'success' ? 'rgba(34,197,94,0.15)' : 'rgba(239,68,68,0.15)'; ?>; color:<?= $tipe_pesan_admin === 'success' ? '#166534' : '#991b1b'; ?>;">
            <?= htmlspecialchars($pesan_admin); ?>
        </div>
        <?php endif; ?>

        <!-- TABEL TRANSAKSI TERAKHIR -->
        <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <h3 style="font-family: var(--font-display); font-size: 16px; font-weight: 800; margin: 0;">Transaksi Terakhir</h3>
                <a href="admin-transaksi.php" style="font-size: 12px; font-weight: 700; color: #2563eb; text-decoration: none;">Kelola Transaksi &rarr;</a>
            </div>

            <div class="table-wrap" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 14px; width:100%;">
                <table class="data">
                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
                            <th>Anggota</th>
                            <th>Buku</th>
                            <th>Tanggal Pinjam</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transaksiTerakhir)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 24px; color: var(--muted);">Belum ada catatan transaksi peminjaman.</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($transaksiTerakhir as $trx): ?>
                            <tr>
                                <td><strong style="color:var(--primary);">TRX-0<?= $trx['PeminjamanID']; ?></strong></td>
                                <td><?= htmlspecialchars($trx['nama_user']); ?></td>
                                <td><strong><?= htmlspecialchars($trx['judul']); ?></strong></td>
                                <td><?= htmlspecialchars($trx['tgl_pinjam']); ?></td>
                                <td>
                                    <span class="status <?= strtolower($trx['status_peminjaman']); ?>">
                                        <?= ucfirst($trx['status_peminjaman']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- DAFTAR ADMIN -->
        <div id="daftar-admin" class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; margin-bottom: 24px; scroll-margin-top: 120px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; gap:12px; flex-wrap:wrap;">
                <div>
                    <h3 style="font-family: var(--font-display); font-size: 16px; font-weight: 800; margin: 0;">Daftar Admin</h3>
                    <p style="font-size: 12px; color: var(--muted); margin: 4px 0 0;"><?= $totalAdmin; ?> akun pengelola terdaftar di database.</p>
                </div>
                <button type="button" class="btn-primary" onclick="bukaModalAdmin()">+ Tambah Admin</button>
            </div>

            <div class="table-wrap" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 14px; width:100%;">
                <table class="data">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>NIS / NIP</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($adminList)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 20px; color: var(--muted);">Belum ada admin.</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($adminList as $adm): ?>
                            <?php $st = strtolower($adm['status'] ?? 'aktif'); ?>
                            <?php $isBarisPertama = ((int)$adm['UserID'] === $adminPertamaID); ?>
                            <?php $bolehKelola = ($isAdminPertama && (int)$adm['UserID'] !== $sesiAdminID && !$isBarisPertama); ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($adm['nama']); ?></strong><?php if ($isBarisPertama): ?> <span class="badge-status badge-aktif" style="margin-left:6px;">Pertama</span><?php endif; ?></td>
                                <td><?= htmlspecialchars($adm['email']); ?></td>
                                <td><?= htmlspecialchars($adm['nis']); ?></td>
                                <td><span class="badge-status badge-<?= $st === 'aktif' ? 'aktif' : 'nonaktif'; ?>"><?= $st === 'aktif' ? 'Aktif' : 'Dibanned'; ?></span></td>
                                <td>
                                    <?php if ($bolehKelola): ?>
                                        <?php if ($st === 'aktif'): ?>
                                        <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin ban admin <?= htmlspecialchars($adm['nama']); ?>?')">
                                            <input type="hidden" name="aksi_admin" value="ban">
                                            <input type="hidden" name="admin_id" value="<?= (int)$adm['UserID']; ?>">
                                            <input type="hidden" name="mode" value="ban">
                                            <button type="submit" class="btn-danger">Ban</button>
                                        </form>
                                        <?php else: ?>
                                        <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Buka ban admin <?= htmlspecialchars($adm['nama']); ?>?')">
                                            <input type="hidden" name="aksi_admin" value="ban">
                                            <input type="hidden" name="admin_id" value="<?= (int)$adm['UserID']; ?>">
                                            <input type="hidden" name="mode" value="buka">
                                            <button type="submit" class="btn-ghost">Buka</button>
                                        </form>
                                        <?php endif; ?>
                                        <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin kick admin <?= htmlspecialchars($adm['nama']); ?>?')">
                                            <input type="hidden" name="aksi_admin" value="hapus">
                                            <input type="hidden" name="admin_id" value="<?= (int)$adm['UserID']; ?>">
                                            <button type="submit" class="btn-danger" style="margin-left:4px;">Kick</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color: var(--muted); font-size: 11px;">Utama / Akun sendiri</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="form-note">Admin baru bisa langsung masuk lewat halaman login. Kick menghapus permanen, ban mengunci login.</p>
        </div>

        <!-- PILIHAN PUSTAKAWAN -->
        <div id="pilihan-pustakawan" class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; margin-bottom: 24px; scroll-margin-top: 120px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; gap:12px; flex-wrap:wrap;">
                <div>
                    <h3 style="font-family: var(--font-display); font-size: 16px; font-weight: 800; margin: 0;">Pilihan Pustakawan</h3>
                    <p style="font-size: 12px; color: var(--muted); margin: 4px 0 0;"><?= count($pilihanList); ?>/3 slot sematan. Beranda utamakan buku berating tertinggi, sisanya diisi sematan ini.</p>
                </div>
            </div>

            <?php if (!empty($pesan_pilihan)): ?>
            <div style="padding:10px 14px; border-radius:8px; font-size:12px; font-weight:700; margin: 12px 0; background:<?= $tipe_pilihan === 'success' ? 'rgba(34,197,94,0.15)' : 'rgba(239,68,68,0.15)'; ?>; color:<?= $tipe_pilihan === 'success' ? '#166534' : '#991b1b'; ?>;">
                <?= htmlspecialchars($pesan_pilihan); ?>
            </div>
            <?php endif; ?>

            <form action="" method="POST" style="display:grid; gap:12px; margin:14px 0 20px;">
                <input type="hidden" name="aksi_pilihan" value="simpan_teks">
                <div class="field">
                    <label for="pilihanEyebrow" style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Label kecil</label>
                    <input type="text" id="pilihanEyebrow" name="eyebrow" value="<?= htmlspecialchars($pilihanConfig['eyebrow']); ?>" style="width:100%; min-height:40px; border:1px solid var(--line); border-radius:10px; padding:8px 12px; background:var(--card-bg); color:var(--ink); box-sizing:border-box;" required>
                </div>
                <div class="field">
                    <label for="pilihanTitle" style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Judul Rekomendasi</label>
                    <input type="text" id="pilihanTitle" name="title" value="<?= htmlspecialchars($pilihanConfig['title']); ?>" style="width:100%; min-height:40px; border:1px solid var(--line); border-radius:10px; padding:8px 12px; background:var(--card-bg); color:var(--ink); box-sizing:border-box;" required>
                </div>
                <div class="field">
                    <label for="pilihanDesc" style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Deskripsi</label>
                    <input type="text" id="pilihanDesc" name="description" value="<?= htmlspecialchars($pilihanConfig['description']); ?>" style="width:100%; min-height:40px; border:1px solid var(--line); border-radius:10px; padding:8px 12px; background:var(--card-bg); color:var(--ink); box-sizing:border-box;" required>
                </div>
                <div><button type="submit" class="btn-primary">Simpan Teks</button></div>
            </form>

            <div class="table-wrap" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 14px; margin-bottom:16px; width:100%;">
                <table class="data">
                    <thead><tr><th>Buku</th><th>Penulis</th><th>Rating</th><th>Stok</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php if (empty($pilihanList)): ?>
                        <tr><td colspan="5" style="text-align:center; padding:20px; color:var(--muted);">Belum ada buku sematan. Beranda otomatis diisi buku dengan rating tertinggi.</td></tr>
                        <?php else: ?>
                            <?php foreach ($pilihanList as $pb): ?>
                            <?php $pbRata = $pb['rata'] !== null ? (float)$pb['rata'] : null; $pbTotal = (int)($pb['total_ulasan'] ?? 0); ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($pb['judul']); ?></strong><br><span style="font-size:11px; color:var(--muted);"><?= htmlspecialchars($pb['kategori'] ?? ''); ?></span></td>
                                <td><?= htmlspecialchars($pb['penulis']); ?></td>
                                <td style="white-space:nowrap;"><?= $pbTotal > 0 ? '<span style="color:#e8a100;">★</span> <strong>' . number_format($pbRata, 1, ',', '.') . '</strong> <span style="font-size:11px; color:var(--muted);">(' . $pbTotal . ')</span>' : '<span style="font-size:11px; color:var(--muted);">-</span>'; ?></td>
                                <td><?= (int)$pb['stok']; ?></td>
                                <td>
                                    <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Hapus dari pilihan?')">
                                        <input type="hidden" name="aksi_pilihan" value="hapus">
                                        <input type="hidden" name="buku_id" value="<?= (int)$pb['BukuID']; ?>">
                                        <button type="submit" class="btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <form action="" method="POST" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
                <input type="hidden" name="aksi_pilihan" value="tambah">
                <div style="flex:1; min-width:220px;">
                    <label for="pilihanBuku" style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Tambah koleksi (maks 3)</label>
                    <select id="pilihanBuku" name="buku_id" style="width:100%; min-height:40px; border:1px solid var(--line); border-radius:10px; padding:8px 12px; background:var(--card-bg); color:var(--ink);" required>
                        <option value="">-- pilih buku --</option>
                        <?php foreach ($bukuOptions as $bo): ?>
                        <option value="<?= (int)$bo['BukuID']; ?>"><?= htmlspecialchars($bo['judul']); ?> - <?= htmlspecialchars($bo['penulis']); ?> (stok <?= (int)$bo['stok']; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn-primary" <?= count($pilihanList) >= 3 ? 'disabled style="opacity:.5;cursor:not-allowed;"' : ''; ?>>Tambah ke Pilihan</button>
            </form>
        </div>
    </main>

    <!-- MODAL TAMBAH ADMIN -->
    <div id="modalAdmin" class="modal-backdrop<?= $buka_modal_admin ? ' open' : ''; ?>">
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="judulModalAdmin">
            <h3 id="judulModalAdmin" style="font-size: 16px; font-weight: 800; margin-bottom: 4px;">Tambah Admin Baru</h3>
            <p style="font-size: 12px; color: var(--muted); margin-bottom: 16px;">Akun akan otomatis memiliki hak akses administrator.</p>
            <form id="formAdmin" action="" method="POST" novalidate>
                <input type="hidden" name="aksi_admin" value="tambah">
                <div class="field">
                    <label for="namaAdmin">Nama Lengkap</label>
                    <input type="text" id="namaAdmin" name="nama_admin" placeholder="Contoh: Petugas Baru" value="<?= htmlspecialchars($old_admin['nama']); ?>">
                    <div id="errNamaAdmin" class="field-error">Nama wajib diisi.</div>
                </div>
                <div class="field">
                    <label for="emailAdmin">Email</label>
                    <input type="email" id="emailAdmin" name="email_admin" placeholder="Contoh: admin@skaju.sch.id" value="<?= htmlspecialchars($old_admin['email']); ?>">
                    <div id="errEmailAdmin" class="field-error">Email tidak valid atau sudah dipakai.</div>
                </div>
                <div class="field">
                    <label for="nisAdmin">NIS / NIP</label>
                    <input type="text" id="nisAdmin" name="nis_admin" placeholder="Contoh: ADM002" value="<?= htmlspecialchars($old_admin['nis']); ?>">
                    <div id="errNisAdmin" class="field-error">NIS / NIP minimal 3 karakter.</div>
                </div>
                <div class="field">
                    <label for="passAdmin">Password</label>
                    <input type="password" id="passAdmin" name="password_admin" placeholder="Minimal 6 karakter">
                    <div id="errPassAdmin" class="field-error">Password minimal 6 karakter.</div>
                </div>
                <div style="display:flex; gap:10px; margin-top: 18px;">
                    <button type="submit" class="btn-primary" style="flex:1;">Simpan</button>
                    <button type="button" class="btn-ghost" onclick="tutupModalAdmin()">Batal</button>
                </div>
            </form>
        </div>
    </div>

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

    <!-- SCRIPT TEMA & MODAL -->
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

        function bukaModalAdmin() {
            document.getElementById('modalAdmin').classList.add('open');
            sembunyikanErrorAdmin();
            setTimeout(function () { document.getElementById('namaAdmin').focus(); }, 50);
        }

        function tutupModalAdmin() {
            document.getElementById('modalAdmin').classList.remove('open');
        }

        function sembunyikanErrorAdmin() {
            document.getElementById('errNamaAdmin').style.display = 'none';
            document.getElementById('errEmailAdmin').style.display = 'none';
            document.getElementById('errNisAdmin').style.display = 'none';
            document.getElementById('errPassAdmin').style.display = 'none';
        }

        document.getElementById('modalAdmin').addEventListener('click', function (e) {
            if (e.target === this) tutupModalAdmin();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') tutupModalAdmin();
        });

        document.getElementById('formAdmin').addEventListener('submit', function (e) {
            sembunyikanErrorAdmin();
            var nama = document.getElementById('namaAdmin').value.trim();
            var email = document.getElementById('emailAdmin').value.trim();
            var nis = document.getElementById('nisAdmin').value.trim();
            var pass = document.getElementById('passAdmin').value;
            var ok = true;

            if (!nama) { document.getElementById('errNamaAdmin').style.display = 'block'; ok = false; }
            if (!email || email.indexOf('@') < 0 || email.indexOf('.') < 0) { document.getElementById('errEmailAdmin').style.display = 'block'; ok = false; }
            if (nis.length < 3) { document.getElementById('errNisAdmin').style.display = 'block'; ok = false; }
            if (!pass || pass.length < 6) { document.getElementById('errPassAdmin').style.display = 'block'; ok = false; }
            if (!ok) e.preventDefault();
        });
    </script>
</body>
</html>