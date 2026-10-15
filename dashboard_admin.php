<?php
session_start();
require_once __DIR__ . '/koneksi.php';

// Cek autentikasi admin (buka komentar di bawah jika ingin wajib login)
/*
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || ($_SESSION['level'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit;
}
*/

$username = $_SESSION['username'] ?? 'Admin Skaju';
$hurufProfil = strtoupper(substr($username, 0, 1));

// Ambil data statistik riil dari database
$totalBuku = 0;
$resBuku = mysqli_query($conn, "SELECT COUNT(*) as total FROM buku");
if ($resBuku) {
    $totalBuku = (int)mysqli_fetch_assoc($resBuku)['total'];
}

$totalAnggota = 0;
$resAnggota = mysqli_query($conn, "SELECT COUNT(*) as total FROM user WHERE role = 'siswa'");
if ($resAnggota) {
    $totalAnggota = (int)mysqli_fetch_assoc($resAnggota)['total'];
}

// Pendaftar yang menunggu ACC admin (status pending). Bungkus try agar instalasi lama tanpa kolom pending tidak error.
$pendingAcc = 0;
$resPending = @mysqli_query($conn, "SELECT COUNT(*) as total FROM user WHERE role = 'siswa' AND status = 'pending'");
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

// --- Kelola Admin (tambah / hapus), desain mengacu ke perpustakaan-kinokuniya/dashboard_admin_clone.php ---
$pesan_admin = "";
$tipe_pesan_admin = "";
$old_admin = ["nama" => "", "email" => "", "nis" => ""];
$buka_modal_admin = false;

// Admin pertama = akun admin dengan UserID terkecil. Hanya dia yang boleh kick dan ban admin lain.
// Ban memakai status 'nonaktif' sehingga login.php menolak masuk (berlaku untuk admin dan siswa).
$adminPertamaID = 0;
$resFirst = @mysqli_query($conn, "SELECT MIN(UserID) AS id FROM user WHERE role = 'admin'");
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
                    $stmt = $conn->prepare("INSERT INTO user (nama, nis, email, password, role, kelas, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt) {
                        $stmt->bind_param("sssssss", $nama_admin_baru, $nis_admin_baru, $email_admin_baru, $hash_admin, $role_admin, $kelas_admin, $status_admin);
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
            $stmt = $conn->prepare("DELETE FROM user WHERE UserID = ? AND role = 'admin'");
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
            $stmt = $conn->prepare("UPDATE user SET status = ? WHERE UserID = ? AND role = 'admin'");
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
$resAdmin = mysqli_query($conn, "SELECT UserID, nama, nis, email, status FROM user WHERE role = 'admin' ORDER BY UserID DESC");
if ($resAdmin) {
    while ($row = mysqli_fetch_assoc($resAdmin)) {
        $adminList[] = $row;
    }
}
$totalAdmin = count($adminList);

// === PILIHAN PUSTAKAWAN: auto-migrasi + CRUD (maks 3 tampil di beranda) ===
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
    <title>Dashboard Admin | Perpustakaan Skaju</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS Kustom Skaju Murni -->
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

        /* Navigasi & Menu Aktif */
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
        .main-nav a.active, .main-nav a[aria-current="page"] {
            color: #2563eb;
            background: rgba(37, 99, 235, 0.1);
            font-weight: 700;
        }
        .dark .main-nav a.active, .dark .main-nav a[aria-current="page"] {
            color: var(--yellow-accent) !important;
            background: rgba(250, 204, 21, 0.15) !important;
        }

        /* KHUSUS MODE GELAP: Judul Utama, H3, Label Statistik, dan Header Tabel Jadi Kuning */
        .dark h1,
        .dark h3,
        .dark .card-table-title,
        .dark .stat-card .stat-title,
        .dark .stat-card div[style*="font-size: 11px"],
        .dark table.data th {
            color: var(--yellow-accent) !important;
        }

        .stat-card, .card-table {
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

        /* Kelola Admin: tombol, alert, modal (mengacu ke dashboard_admin_clone.php) */
        .btn-primary {
            min-height: 44px;
            padding: 10px 18px;
            border-radius: 10px;
            border: none;
            background: #2563eb;
            color: #fff;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-primary:active { transform: scale(0.98); }
        .btn-ghost {
            min-height: 44px;
            padding: 10px 18px;
            border-radius: 10px;
            border: 1px solid var(--line);
            background: transparent;
            color: var(--ink);
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-ghost:active { transform: scale(0.98); }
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
        .dark .btn-danger {
            background: rgba(153, 27, 27, 0.3);
            border-color: #7f1d1d;
            color: #fca5a5;
        }
        .alert-admin {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 18px;
        }
        .alert-admin.success {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }
        .alert-admin.error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .dark .alert-admin.success {
            background: rgba(6, 95, 70, 0.25);
            border-color: #065f46;
            color: #6ee7b7;
        }
        .dark .alert-admin.error {
            background: rgba(153, 27, 27, 0.25);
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
        .dark .badge-aktif {
            background: rgba(22, 101, 52, 0.3);
            color: #4ade80;
        }
        .badge-nonaktif {
            background: #fee2e2;
            color: #991b1b;
        }
        .dark .badge-nonaktif {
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
        .dark .field-error { color: #fca5a5; }
        .form-note { font-size: 12px; color: var(--muted); margin-top: 10px; }
        .stat-card { transition: transform 0.2s ease, box-shadow 0.2s ease; }
        .stat-card:hover { transform: translateY(-2px); }
        a:focus-visible, button:focus-visible, input:focus-visible {
            outline: 2px solid #2563eb;
            outline-offset: 2px;
        }
        .dark a:focus-visible, .dark button:focus-visible, .dark input:focus-visible {
            outline-color: var(--yellow-accent);
        }
        @media (max-width: 640px) {
            .modal-box { padding: 18px; }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after { transition: none !important; }
            .stat-card:hover { transform: none; }
        }
    </style>
</head>
<body>

    <!-- Tombol Toggle Mode Terang/Gelap -->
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

    <!-- NAVBAR ADMIN KONSISTEN -->
    <?php 
    $adminNama = $username;
    $activePage = 'dashboard';
    require __DIR__ . '/Navbar-admin.php'; 
    ?>

    <!-- CONTENT -->
    <main id="atas" class="container" style="flex:1; padding: 36px 0;">
        
        <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap:wrap; gap:12px;">
            <div>
                <h1 style="font-family: var(--font-display); font-size: 26px; font-weight: 800; letter-spacing: -0.5px;">Dashboard Admin</h1>
                <p style="color: var(--muted); font-size: 13px; margin-top: 4px;">Ringkasan data perpustakaan digital SMK Negeri 7 Batam.</p>
            </div>
            <div style="background: var(--card-bg); border: 1px solid var(--line); padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 600;">
                <?= date('d M Y'); ?>
            </div>
        </div>

        <!-- STATS CARDS -->
        <?php if ($pendingAcc > 0): ?>
        <div style="margin-bottom:20px; padding:14px 18px; border-radius:14px; background:#fffbeb; border:1px solid #fde047; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
            <div style="font-size:13px; font-weight:700; color:#854d0e;">Ada <?= $pendingAcc; ?> pendaftar menunggu persetujuan (ACC) admin.</div>
            <a href="admin-anggota.php?filter=pending" style="min-height:44px; display:inline-flex; align-items:center; font-size:13px; font-weight:800; color:#854d0e; background:#fde047; padding:10px 16px; border-radius:8px; text-decoration:none;">Buka Persetujuan</a>
        </div>
        <?php endif; ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 28px;">
            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 16px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Total Buku</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px;"><?= $totalBuku; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Koleksi terdaftar di sistem</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 16px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Anggota Aktif</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px;"><?= $totalAnggota; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Siswa terdaftar<?php if ($pendingAcc > 0): ?> · <a href="admin-anggota.php?filter=pending" style="font-weight:800; color:#b45309;"><?= $pendingAcc; ?> menunggu ACC</a><?php endif; ?></div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 16px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Peminjaman Aktif</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px;"><?= $peminjamanAktif; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Buku sedang dipinjam</div>
            </div>

            <div class="stat-card" style="border: 1px solid var(--line); border-radius: 16px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03); position:relative; overflow:hidden;">
                <div style="position:absolute; top:0; left:0; width:4px; height:100%; background:#2563eb;"></div>
                <div style="font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase;">Jumlah Admin</div>
                <div style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-top: 10px;"><?= $totalAdmin; ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px;">Akun pengelola aktif</div>
            </div>
        </div>

        <?php if (!empty($pesan_admin)): ?>
        <div class="alert-admin <?= $tipe_pesan_admin === 'success' ? 'success' : 'error'; ?>" role="status"><?= htmlspecialchars($pesan_admin); ?></div>
        <?php endif; ?>

        <!-- TABEL TRANSAKSI TERAKHIR -->
        <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; margin-bottom: 28px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                <h3 style="font-family: var(--font-display); font-size: 17px; font-weight: 700;">Transaksi Terakhir</h3>
                <a href="admin-transaksi.php" style="font-size: 13px; font-weight: 600; color: #2563eb;">Kelola Transaksi &gt;&gt;</a>
            </div>

            <div class="table-wrap" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 12px;">
                <table class="data">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Anggota</th>
                            <th>Buku</th>
                            <th>Tanggal Pinjam</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transaksiTerakhir)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 20px; color: var(--muted);">Belum ada catatan transaksi peminjaman.</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($transaksiTerakhir as $trx): ?>
                            <tr>
                                <td><strong>TRX-0<?= $trx['PeminjamanID']; ?></strong></td>
                                <td><?= htmlspecialchars($trx['nama_user']); ?></td>
                                <td><?= htmlspecialchars($trx['judul']); ?></td>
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
        <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; margin-bottom: 28px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; gap:12px; flex-wrap:wrap;">
                <div>
                    <h3 style="font-family: var(--font-display); font-size: 17px; font-weight: 700;">Daftar Admin</h3>
                    <p style="font-size: 13px; color: var(--muted); margin-top: 4px;"><?= $totalAdmin; ?> akun pengelola terdaftar di database.</p>
                </div>
                <button type="button" class="btn-primary" onclick="bukaModalAdmin()">Tambah Admin</button>
            </div>

            <div class="table-wrap" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 12px;">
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
                            <td colspan="5" style="text-align: center; padding: 20px; color: var(--muted);">Belum ada admin. Klik Tambah Admin untuk membuat yang pertama.</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($adminList as $adm): ?>
                            <?php $st = strtolower($adm['status'] ?? 'aktif'); ?>
                            <?php $isBarisPertama = ((int)$adm['UserID'] === $adminPertamaID); ?>
                            <?php $bolehKelola = ($isAdminPertama && (int)$adm['UserID'] !== $sesiAdminID && !$isBarisPertama); ?>
                            <tr>
                                <td><?= htmlspecialchars($adm['nama']); ?><?php if ($isBarisPertama): ?> <span class="badge-status badge-aktif">Pertama</span><?php endif; ?></td>
                                <td><?= htmlspecialchars($adm['email']); ?></td>
                                <td><?= htmlspecialchars($adm['nis']); ?></td>
                                <td><span class="badge-status badge-<?= $st === 'aktif' ? 'aktif' : 'nonaktif'; ?>"><?= $st === 'aktif' ? 'Aktif' : 'Dibanned'; ?></span></td>
                                <td>
                                    <?php if ($bolehKelola): ?>
                                        <?php if ($st === 'aktif'): ?>
                                        <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin ban admin <?= htmlspecialchars($adm['nama']); ?>? Akun dikunci dan tidak bisa masuk.')">
                                            <input type="hidden" name="aksi_admin" value="ban">
                                            <input type="hidden" name="admin_id" value="<?= (int)$adm['UserID']; ?>">
                                            <input type="hidden" name="mode" value="ban">
                                            <button type="submit" class="btn-danger" aria-label="Ban <?= htmlspecialchars($adm['nama']); ?>">Ban</button>
                                        </form>
                                        <?php else: ?>
                                        <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Buka ban admin <?= htmlspecialchars($adm['nama']); ?>?')">
                                            <input type="hidden" name="aksi_admin" value="ban">
                                            <input type="hidden" name="admin_id" value="<?= (int)$adm['UserID']; ?>">
                                            <input type="hidden" name="mode" value="buka">
                                            <button type="submit" class="btn-ghost" aria-label="Buka ban <?= htmlspecialchars($adm['nama']); ?>">Buka</button>
                                        </form>
                                        <?php endif; ?>
                                        <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin kick admin <?= htmlspecialchars($adm['nama']); ?>? Akun dihapus permanen.')">
                                            <input type="hidden" name="aksi_admin" value="hapus">
                                            <input type="hidden" name="admin_id" value="<?= (int)$adm['UserID']; ?>">
                                            <button type="submit" class="btn-danger" aria-label="Kick <?= htmlspecialchars($adm['nama']); ?>">Kick</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color: var(--muted); font-size: 12px;">Khusus admin pertama</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="form-note">Admin baru bisa langsung masuk lewat halaman login dengan nama dan password yang didaftarkan. Kick menghapus permanen, ban mengunci login. Kick dan ban admin hanya untuk admin pertama.</p>
        </div>

        <!-- PILIHAN PUSTAKAWAN -->
        <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; margin-bottom: 28px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; gap:12px; flex-wrap:wrap;">
                <div>
                    <h3 style="font-family: var(--font-display); font-size: 17px; font-weight: 700;">Pilihan Pustakawan</h3>
                    <p style="font-size: 13px; color: var(--muted); margin-top: 4px;"><?= count($pilihanList); ?>/3 buku tampil di beranda (index.php #pilihan).</p>
                    <p style="font-size: 12px; color: var(--muted); margin-top: 4px;">Slot yang tidak disematkan manual diisi otomatis dari rating tertinggi.</p>
                </div>
            </div>
            <?php if (!empty($pesan_pilihan)): ?>
            <div class="alert-admin <?= $tipe_pilihan === 'success' ? 'success' : 'error'; ?>" role="status"><?= htmlspecialchars($pesan_pilihan); ?></div>
            <?php endif; ?>
            <form action="" method="POST" style="display:grid; gap:10px; margin:14px 0 20px;">
                <input type="hidden" name="aksi_pilihan" value="simpan_teks">
                <div class="field">
                    <label for="pilihanEyebrow" style="display:block; font-size:13px; font-weight:700; margin-bottom:6px;">Label kecil</label>
                    <input type="text" id="pilihanEyebrow" name="eyebrow" value="<?= htmlspecialchars($pilihanConfig['eyebrow']); ?>" style="width:100%; min-height:44px; border:1px solid var(--line); border-radius:10px; padding:10px 12px; background:transparent; color:var(--ink); box-sizing:border-box;" required>
                </div>
                <div class="field">
                    <label for="pilihanTitle" style="display:block; font-size:13px; font-weight:700; margin-bottom:6px;">Judul</label>
                    <input type="text" id="pilihanTitle" name="title" value="<?= htmlspecialchars($pilihanConfig['title']); ?>" style="width:100%; min-height:44px; border:1px solid var(--line); border-radius:10px; padding:10px 12px; background:transparent; color:var(--ink); box-sizing:border-box;" required>
                </div>
                <div class="field">
                    <label for="pilihanDesc" style="display:block; font-size:13px; font-weight:700; margin-bottom:6px;">Deskripsi</label>
                    <input type="text" id="pilihanDesc" name="description" value="<?= htmlspecialchars($pilihanConfig['description']); ?>" style="width:100%; min-height:44px; border:1px solid var(--line); border-radius:10px; padding:10px 12px; background:transparent; color:var(--ink); box-sizing:border-box;" required>
                </div>
                <div><button type="submit" class="btn-primary">Simpan Teks</button></div>
            </form>
            <div class="table-wrap" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 12px; margin-bottom:16px;">
                <table class="data">
                    <thead><tr><th>Buku</th><th>Penulis</th><th>Rating</th><th>Stok</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php if (empty($pilihanList)): ?>
                        <tr><td colspan="5" style="text-align:center; padding:20px; color:var(--muted);">Belum ada buku pilihan. Tambahkan di bawah, atau biarkan kosong agar beranda otomatis pakai rating tertinggi.</td></tr>
                        <?php else: ?>
                            <?php foreach ($pilihanList as $pb): ?>
                            <?php $pbRata = $pb['rata'] !== null ? (float)$pb['rata'] : null; $pbTotal = (int)($pb['total_ulasan'] ?? 0); ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($pb['judul']); ?></strong><br><span style="font-size:12px; color:var(--muted);"><?= htmlspecialchars($pb['kategori'] ?? ''); ?></span></td>
                                <td><?= htmlspecialchars($pb['penulis']); ?></td>
                                <td style="white-space:nowrap;"><?= $pbTotal > 0 ? '<span style="color:#e8a100;">★</span> <strong>' . number_format($pbRata, 1, ',', '.') . '</strong> <span style="font-size:12px; color:var(--muted);">(' . $pbTotal . ')</span>' : '<span style="font-size:12px; color:var(--muted);">Belum ada rating</span>'; ?></td>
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
                    <label for="pilihanBuku" style="display:block; font-size:13px; font-weight:700; margin-bottom:6px;">Tambah buku (maks 3)</label>
                    <select id="pilihanBuku" name="buku_id" style="width:100%; min-height:44px; border:1px solid var(--line); border-radius:10px; padding:10px 12px; background:var(--card-bg); color:var(--ink);" required>
                        <option value="">-- pilih buku --</option>
                        <?php foreach ($bukuOptions as $bo): ?>
                        <?php $boRata = $bo['rata'] !== null ? (float)$bo['rata'] : null; $boTotal = (int)($bo['total_ulasan'] ?? 0); ?>
                        <option value="<?= (int)$bo['BukuID']; ?>"><?= htmlspecialchars($bo['judul']); ?> - <?= htmlspecialchars($bo['penulis']); ?> (stok <?= (int)$bo['stok']; ?>, <?= $boTotal > 0 ? '★ ' . number_format($boRata, 1, ',', '.') . ' x' . $boTotal : 'belum ada rating'; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn-primary" <?= count($pilihanList) >= 3 ? 'disabled style="opacity:.5;cursor:not-allowed;min-height:44px;padding:10px 18px;border-radius:10px;border:none;background:#2563eb;color:#fff;font-weight:700;"' : ''; ?>>Tambah</button>
            </form>
        </div>
    </main>

    <div id="modalAdmin" class="modal-backdrop<?= $buka_modal_admin ? ' open' : ''; ?>">
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="judulModalAdmin">
            <h3 id="judulModalAdmin" style="font-size: 17px; font-weight: 800; margin-bottom: 4px;">Tambah Admin</h3>
            <p style="font-size: 13px; color: var(--muted); margin-bottom: 16px;">Akun tersimpan ke database dengan peran admin.</p>
            <form id="formAdmin" action="" method="POST" novalidate>
                <input type="hidden" name="aksi_admin" value="tambah">
                <div class="field">
                    <label for="namaAdmin">Nama lengkap</label>
                    <input type="text" id="namaAdmin" name="nama_admin" autocomplete="name" placeholder="Contoh: Admin Baru" value="<?= htmlspecialchars($old_admin['nama']); ?>">
                    <div id="errNamaAdmin" class="field-error">Nama wajib diisi.</div>
                </div>
                <div class="field">
                    <label for="emailAdmin">Email</label>
                    <input type="email" id="emailAdmin" name="email_admin" autocomplete="email" placeholder="Contoh: admin@skaju.sch.id" value="<?= htmlspecialchars($old_admin['email']); ?>">
                    <div id="errEmailAdmin" class="field-error">Email tidak valid atau sudah dipakai.</div>
                </div>
                <div class="field">
                    <label for="nisAdmin">NIS / NIP</label>
                    <input type="text" id="nisAdmin" name="nis_admin" autocomplete="off" placeholder="Contoh: ADM001" value="<?= htmlspecialchars($old_admin['nis']); ?>">
                    <div id="errNisAdmin" class="field-error">NIS / NIP minimal 3 karakter dan belum dipakai.</div>
                </div>
                <div class="field">
                    <label for="passAdmin">Password</label>
                    <input type="password" id="passAdmin" name="password_admin" autocomplete="new-password" placeholder="Minimal 6 karakter">
                    <div id="errPassAdmin" class="field-error">Password minimal 6 karakter.</div>
                </div>
                <div style="display:flex; gap:10px; margin-top: 18px;">
                    <button type="submit" class="btn-primary" style="flex:1;">Simpan</button>
                    <button type="button" class="btn-ghost" onclick="tutupModalAdmin()">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- FOOTER -->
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

            <a href="#atas" class="footer-navy-top">Kembali ke atas</a>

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