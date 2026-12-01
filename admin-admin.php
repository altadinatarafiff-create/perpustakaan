<?php
session_start();
require_once __DIR__ . '/koneksi.php';

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/admin-admin.php');

// Cek autentikasi admin
$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'admin') {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'] ?? 'Admin Skaju';

// ==================================================
// KELOLA ADMIN (tambah / hapus / ban)
// ==================================================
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
                            header("Location: admin-admin.php?admin_ok=1");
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

                    if ($pesan_admin === "") {
                        $pesan_admin = "Admin baru berhasil ditambahkan.";
                        $tipe_pesan_admin = "success";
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
            header("Location: admin-admin.php?admin_err=Hanya+admin+pertama+yang+bisa+kick+admin");
            exit;
        } elseif ($hapus_id <= 0) {
            header("Location: admin-admin.php?admin_err=ID+tidak+valid");
            exit;
        } elseif ($hapus_id === $sesiAdminID || $hapus_id === $adminPertamaID) {
            header("Location: admin-admin.php?admin_err=Tidak+bisa+kick+akun+sendiri+atau+admin+pertama");
            exit;
        } else {
            $stmt = $conn->prepare("DELETE FROM user WHERE UserID = ? AND LOWER(role) = 'admin'");
            if ($stmt) {
                $stmt->bind_param("i", $hapus_id);
                $stmt->execute();
                $stmt->close();
            }
            header("Location: admin-admin.php?admin_hapus=1");
            exit;
        }
    } elseif ($aksi_admin === "ban") {
        $target_id = (int)($_POST["admin_id"] ?? 0);
        $mode = $_POST["mode"] ?? "";
        if (!$isAdminPertama) {
            header("Location: admin-admin.php?admin_err=Hanya+admin+pertama+yang+bisa+ban+admin");
            exit;
        } elseif ($target_id <= 0 || !in_array($mode, ["ban", "buka"], true)) {
            header("Location: admin-admin.php?admin_err=Aksi+ban+tidak+valid");
            exit;
        } elseif ($target_id === $sesiAdminID || $target_id === $adminPertamaID) {
            header("Location: admin-admin.php?admin_err=Tidak+bisa+ban+akun+sendiri+atau+admin+pertama");
            exit;
        } else {
            $statusBaru = $mode === "ban" ? "nonaktif" : "aktif";
            $stmt = $conn->prepare("UPDATE user SET status = ? WHERE UserID = ? AND LOWER(role) = 'admin'");
            if ($stmt) {
                $stmt->bind_param("si", $statusBaru, $target_id);
                $stmt->execute();
                $stmt->close();
            }
            header("Location: admin-admin.php?" . ($mode === "ban" ? "admin_ban=1" : "admin_buka=1"));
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

?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Admin | Skaju Pustaka</title>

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
            --primary-dark: #1D4ED8;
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
            --primary-dark: #2563EB;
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

        /* ---------- Breadcrumbs ---------- */
        .breadcrumbs {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0 0 12px;
            font-size: 12px;
            color: var(--muted);
        }
        .breadcrumbs a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }
        .breadcrumbs a:hover { text-decoration: underline; }
        .breadcrumbs .sep { color: var(--muted); }

        /* ---------- Header halaman ---------- */
        .page-head {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 24px;
        }
        .page-head .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .page-head h1 {
            font-family: var(--font-display);
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin: 0;
        }
        .page-head .sub {
            color: var(--muted);
            font-size: 13px;
            margin: 0;
        }
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-height: 40px;
            padding: 0 16px;
            border-radius: 10px;
            border: 1px solid var(--line);
            background: var(--card-bg);
            color: var(--ink);
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-back:hover { border-color: var(--primary); color: var(--primary); }
        html.dark .btn-back, html.dark-mode .btn-back { background: transparent; }

        /* ---------- Tabel admin ---------- */
        .admin-card-wrap {
            border: 1px solid var(--line);
            border-radius: 16px;
            background: var(--card-bg);
            overflow: hidden;
        }
        .admin-card-head {
            padding: 16px 20px;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }
        .admin-card-head h3 {
            font-family: var(--font-display);
            font-size: 16px;
            font-weight: 800;
            margin: 0;
        }
        .admin-card-head p {
            font-size: 12px;
            color: var(--muted);
            margin: 4px 0 0;
        }
        .table-wrap-admin {
            overflow-x: auto;
            border: 1px solid var(--line);
            border-radius: 14px;
            width: 100%;
        }
        table.data-admin {
            width: 100%;
            border-collapse: collapse;
        }
        table.data-admin th {
            background: rgba(15, 23, 42, 0.03);
            color: var(--muted);
            border-bottom: 1px solid var(--line);
            text-transform: uppercase;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .5px;
            padding: 14px 18px;
            text-align: left;
        }
        table.data-admin td {
            border-bottom: 1px solid var(--line);
            color: var(--ink);
            padding: 14px 18px;
            font-size: 13px;
            vertical-align: middle;
        }
        table.data-admin tbody tr:last-child td { border-bottom: none; }
        table.data-admin tbody tr:hover td {            background: rgba(37, 99, 235, 0.04);
        }
        html.dark table.data-admin tbody tr:hover td,
        html.dark-mode table.data-admin tbody tr:hover td {
            background: rgba(56, 189, 248, 0.08);
        }

        /* ---------- Badge ---------- */
        .badge-admin {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }
        .badge-admin.aktif {
            background: #dcfce7;
            color: #166534;
        }
        html.dark .badge-admin.aktif,
        html.dark-mode .badge-admin.aktif {
            background: rgba(22, 101, 52, 0.25);
            color: #4ade80;
        }
        .badge-admin.nonaktif {
            background: #fee2e2;
            color: #991b1b;
        }
        html.dark .badge-admin.nonaktif,
        html.dark-mode .badge-admin.nonaktif {
            background: rgba(153, 27, 27, 0.25);
            color: #f87171;
        }
        .badge-admin.pertama {
            background: #fef3c7;
            color: #92400e;
            font-size: 10px;
            padding: 3px 8px;
            margin-left: 6px;
        }
        html.dark .badge-admin.pertama,
        html.dark-mode .badge-admin.pertama {
            background: rgba(180, 83, 9, 0.25);
            color: #fcd34d;
        }
        .admin-name {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .admin-name .badge-admin.pertama { margin-left: 0; }

        /* ---------- Tombol aksi tabel ---------- */
        .aksi-group {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        .btn-aksi-tabel {
            min-height: 32px;
            padding: 0 10px;
            border-radius: 8px;
            border: none;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }
        .btn-aksi-tabel.ban {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        html.dark .btn-aksi-tabel.ban,
        html.dark-mode .btn-aksi-tabel.ban {
            background: rgba(153, 27, 27, 0.2);
            border-color: rgba(153, 27, 27, 0.35);
            color: #fca5a5;
        }
        .btn-aksi-tabel.ban:hover { background: #fee2e2; }
        html.dark .btn-aksi-tabel.ban:hover,
        html.dark-mode .btn-aksi-tabel.ban:hover { background: rgba(153, 27, 27, 0.35); }

        .btn-aksi-tabel.buka {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        html.dark .btn-aksi-tabel.buka,
        html.dark-mode .btn-aksi-tabel.buka {
            background: rgba(22, 101, 52, 0.2);
            border-color: rgba(34, 197, 94, 0.35);
            color: #4ade80;
        }
        .btn-aksi-tabel.buka:hover { background: #dcfce7; }
        html.dark .btn-aksi-tabel.buka:hover,
        html.dark-mode .btn-aksi-tabel.buka:hover { background: rgba(22, 101, 52, 0.35); }

        .btn-aksi-tabel.kick {
            background: #fff1f2;
            color: #9d174d;
            border: 1px solid #fecaca;
        }
        html.dark .btn-aksi-tabel.kick,
        html.dark-mode .btn-aksi-tabel.kick {
            background: rgba(157, 23, 77, 0.2);
            border-color: rgba(244, 63, 94, 0.35);
            color: #fda4af;
        }
        .btn-aksi-tabel.kick:hover { background: #ffe4e6; }
        html.dark .btn-aksi-tabel.kick:hover,
        html.dark-mode .btn-aksi-tabel.kick:hover { background: rgba(157, 23, 77, 0.35); }

        .btn-aksi-tabel.ghost {
            background: transparent;
            color: var(--muted);
            border: 1px solid var(--line);
        }
        html.dark .btn-aksi-tabel.ghost,
        html.dark-mode .btn-aksi-tabel.ghost {
            border-color: rgba(255,255,255,0.1);
            color: var(--muted);
        }
        .btn-aksi-tabel.ghost:hover { background: var(--line); }

        /* ---------- Tombol ikon aksi tabel (mirip Data Siswa) ---------- */
        .admin-ico {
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
        .admin-ico svg {
            width: 16px;
            height: 16px;
            display: block;
        }
        .admin-ico--ban {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        html.dark .admin-ico--ban,
        html.dark-mode .admin-ico--ban {
            background: rgba(153, 27, 27, 0.2);
            border-color: rgba(153, 27, 27, 0.35);
            color: #fca5a5;
        }
        .admin-ico--ban:hover {
            background: #fee2e2;
            transform: translateY(-1px);
        }
        html.dark .admin-ico--ban:hover,
        html.dark-mode .admin-ico--ban:hover {
            background: rgba(153, 27, 27, 0.35);
        }

        .admin-ico--buka {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        html.dark .admin-ico--buka,
        html.dark-mode .admin-ico--buka {
            background: rgba(22, 101, 52, 0.2);
            border-color: rgba(34, 197, 94, 0.35);
            color: #4ade80;
        }
        .admin-ico--buka:hover {
            background: #dcfce7;
            transform: translateY(-1px);
        }
        html.dark .admin-ico--buka:hover,
        html.dark-mode .admin-ico--buka:hover {
            background: rgba(22, 101, 52, 0.35);
        }

        .admin-ico--kick {
            background: #fff1f2;
            color: #9d174d;
            border: 1px solid #fecaca;
        }
        html.dark .admin-ico--kick,
        html.dark-mode .admin-ico--kick {
            background: rgba(157, 23, 77, 0.2);
            border-color: rgba(244, 63, 94, 0.35);
            color: #fda4af;
        }
        .admin-ico--kick:hover {
            background: #ffe4e6;
            transform: translateY(-1px);
        }
        html.dark .admin-ico--kick:hover,
        html.dark-mode .admin-ico--kick:hover {
            background: rgba(157, 23, 77, 0.35);
        }

        .admin-ico--locked {
            background: transparent;
            color: var(--muted);
            border: 1px solid var(--line);
            cursor: default;
        }
        html.dark .admin-ico--locked,
        html.dark-mode .admin-ico--locked {
            border-color: rgba(255,255,255,0.1);
            color: var(--muted);
        }

        /* ---------- Tombol utama ---------- */
        .btn-primary-admin {
            min-height: 44px;
            padding: 0 20px;
            border-radius: 10px;
            border: none;
            background: var(--primary);
            color: #fff;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background 0.2s, transform 0.1s;
            text-decoration: none;
        }
        .btn-primary-admin:hover { background: var(--primary-dark); }
        .btn-primary-admin:active { transform: scale(0.98); }

        .btn-ghost-admin {
            min-height: 44px;
            padding: 0 20px;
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
            gap: 6px;
            transition: all 0.2s;
            text-decoration: none;
        }
        .btn-ghost-admin:hover { background: var(--line); }

        /* ---------- Form note ---------- */
        .form-note-admin {
            font-size: 12px;
            color: var(--muted);
            margin-top: 10px;
        }

        /* ---------- Alert ---------- */
        .alert-admin {
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 16px;
        }
        .alert-admin.success {
            background: rgba(34, 197, 94, 0.12);
            color: #166534;
        }
        html.dark .alert-admin.success,
        html.dark-mode .alert-admin.success {
            background: rgba(34, 197, 94, 0.2);
            color: #4ade80;
        }
        .alert-admin.error {
            background: rgba(239, 68, 68, 0.12);
            color: #991b1b;
        }
        html.dark .alert-admin.error,
        html.dark-mode .alert-admin.error {
            background: rgba(239, 68, 68, 0.2);
            color: #fca5a5;
        }

        /* ---------- Modal ---------- */
        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 100;
            backdrop-filter: blur(4px);
        }
        .modal-backdrop.open { display: flex; }
        .modal-box {
            width: 100%;
            max-width: 460px;
            background: var(--card-bg);
            border: 1px solid var(--line);
            border-radius: 20px;
            color: var(--ink);
            box-shadow: 0 20px 40px -12px rgba(0,0,0,0.35);
        }
        .modal-header {
            padding: 24px 24px 12px;
        }
        .modal-header h3 {
            font-family: var(--font-display);
            font-size: 18px;
            font-weight: 800;
            margin: 0 0 4px;
            letter-spacing: -0.3px;
        }
        .modal-header p {
            font-size: 12px;
            color: var(--muted);
            margin: 0;
        }
        .modal-body {
            padding: 0 24px 20px;
        }
        .modal-field {
            margin-bottom: 16px;
        }
        .modal-field label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 6px;
            color: var(--ink);
        }
        .modal-field input {
            width: 100%;
            min-height: 46px;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 14px;
            background: var(--card-bg);
            color: var(--ink);
            box-sizing: border-box;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .modal-field input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        html.dark .modal-field input,
        html.dark-mode .modal-field input { background: var(--card-bg); }
        .field-error {
            font-size: 11px;
            color: #dc2626;
            margin-top: 5px;
            display: none;
        }
        .modal-actions {
            padding: 16px 24px 24px;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        /* ---------- Responsive: tabel jadi kartu ≤900px ---------- */
        @media (max-width: 900px) {
            .table-wrap-admin { border: 0; overflow: visible; }
            table.data-admin thead { display: none; }
            table.data-admin tbody, table.data-admin tr { display: block; }
            table.data-admin tr {
                padding: 16px 20px;
                border: 1px solid var(--line);
                border-radius: 14px;
                background: var(--card-bg);
                margin-bottom: 12px;
                display: flex;
                flex-direction: column;
                gap: 10px;
            }
            table.data-admin td {
                display: grid;
                grid-template-columns: 110px 1fr;
                gap: 8px;
                padding: 4px 0 !important;
                border: 0 !important;
                text-align: left !important;
                white-space: normal !important;
            }
            table.data-admin td::before {
                content: attr(data-label);
                font-size: 10px;
                font-weight: 800;
                letter-spacing: .06em;
                text-transform: uppercase;
                color: var(--muted);
            }
            .aksi-group { flex-direction: row; flex-wrap: wrap; gap: 8px; width: 100%; }
            .admin-ico { width: 44px; height: 44px; min-width: 44px; }
            .admin-ico svg { width: 18px; height: 18px; }
            table.data-admin td .badge-admin { justify-self: start; }
            .aksi-group .btn-aksi-tabel { width: 100%; justify-content: center; }
        }

        @media (max-width: 600px) {
            .page-head .top-bar { flex-direction: column; align-items: stretch; }
            .btn-back { align-self: flex-start; }
            .btn-back, .btn-primary-admin { min-height: 44px; }
            .admin-card-head { flex-direction: column; align-items: flex-start; gap: 8px; }
        }

        /* Ponsel: isian kartu dua kolom supaya tidak memanjang ke bawah. */
        @media (max-width: 639px) {
            table.data-admin tr {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                grid-auto-flow: dense;
                gap: 8px 14px;
                padding: 12px 14px;
            }

            table.data-admin td {
                display: block;
                padding: 0 !important;
            }

            table.data-admin td::before {
                display: block;
                margin-bottom: 2px;
                font-size: 9.5px;
                line-height: 1.2;
            }

            table.data-admin td[data-label="Nama"],
            table.data-admin td[data-label="Email"],
            table.data-admin td[data-label="Aksi"] {
                grid-column: 1 / -1;
            }

            table.data-admin td[data-label="Nama"] {
                padding-bottom: 7px !important;
                border-bottom: 1px solid var(--line) !important;
            }

            table.data-admin td[data-label="Aksi"] {
                padding-top: 8px !important;
                border-top: 1px solid var(--line) !important;
            }
        }

    </style>
</head>
<body>

    <!-- NAVBAR ADMIN -->
    <?php
    $adminNama = $username;
    $activePage = 'data-admin';
    require __DIR__ . '/navbar-admin.php';
    ?>

    <!-- CONTENT -->
    <main id="atas" class="container" style="flex:1; width:100%; max-width:1200px; margin:0 auto; padding: 32px 16px; box-sizing:border-box;">

        <!-- Breadcrumb -->
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="dashboard_admin.php">Dashboard</a>
            <span class="sep">›</span>
            <span>Data Admin</span>
        </nav>

        <!-- Header halaman -->
        <div class="page-head">
            <div class="top-bar">
                <div>
                    <h1>Data Admin</h1>
                    <p class="sub">Kelola akun pengelola perpustakaan digital SMK Negeri 7 Batam.</p>
                </div>
                <a href="dashboard_admin.php" class="btn-back">← Kembali ke Dashboard</a>
                <button type="button" class="btn-primary-admin" onclick="bukaModalAdmin()" aria-label="Tambah admin baru">+ Tambah Admin</button>
            </div>
        </div>

        <!-- Pesan status -->
        <?php if (!empty($pesan_admin)): ?>
        <div class="alert-admin <?= $tipe_pesan_admin === 'success' ? 'success' : 'error'; ?>">
            <?= htmlspecialchars($pesan_admin); ?>
        </div>
        <?php endif; ?>

        <!-- DAFTAR ADMIN -->
        <div class="admin-card-wrap">
            <div class="admin-card-head">
                <div>
                    <h3>Daftar Admin</h3>
                    <p><?= $totalAdmin; ?> akun pengelola terdaftar di database.</p>
                </div>
            </div>

            <div class="table-wrap-admin">
                <table class="data-admin">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>NIS / NIP</th>
                            <th>Status</th>
                            <th style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($adminList)): ?>
                        <tr>
                            <td colspan="5" style="text-align:center; padding:32px; color:var(--muted);">
                                Belum ada admin terdaftar.
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($adminList as $adm): ?>
                            <?php
                                $st = strtolower($adm['status'] ?? 'aktif');
                                $isBarisPertama = ((int)$adm['UserID'] === $adminPertamaID);
                                $bolehKelola = ($isAdminPertama && (int)$adm['UserID'] !== $sesiAdminID && !$isBarisPertama);
                            ?>
                            <tr>
                                <td data-label="Nama">
                                    <div class="admin-name">
                                        <strong><?= htmlspecialchars($adm['nama']); ?></strong>
                                        <?php if ($isBarisPertama): ?>
                                        <span class="badge-admin pertama">Pertama</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td data-label="Email"><?= htmlspecialchars($adm['email']); ?></td>
                                <td data-label="NIS / NIP"><?= htmlspecialchars($adm['nis']); ?></td>
                                <td data-label="Status">
                                    <span class="badge-admin <?= $st === 'aktif' ? 'aktif' : 'nonaktif'; ?>">
                                        <?= $st === 'aktif' ? 'Aktif' : 'Dibanned'; ?>
                                    </span>
                                </td>
                                <td data-label="Aksi" style="text-align:right;">
                                    <div class="aksi-group">
                                        <?php if ($bolehKelola): ?>
                                            <?php if ($st === 'aktif'): ?>
                                            <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin ban admin <?= htmlspecialchars($adm['nama']); ?>? Akun akan dikunci dan tidak bisa login.')">
                                                <input type="hidden" name="aksi_admin" value="ban">
                                                <input type="hidden" name="admin_id" value="<?= (int)$adm['UserID']; ?>">
                                                <input type="hidden" name="mode" value="ban">
                                                <button type="submit" class="admin-ico admin-ico--ban" title="Ban admin" aria-label="Ban admin">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                </button>
                                            </form>
                                            <?php else: ?>
                                            <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Buka ban admin <?= htmlspecialchars($adm['nama']); ?>?')">
                                                <input type="hidden" name="aksi_admin" value="ban">
                                                <input type="hidden" name="admin_id" value="<?= (int)$adm['UserID']; ?>">
                                                <input type="hidden" name="mode" value="buka">
                                                <button type="submit" class="admin-ico admin-ico--buka" title="Buka ban admin" aria-label="Buka ban admin">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11v4a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2v-4"/></svg>
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                            <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin kick admin <?= htmlspecialchars($adm['nama']); ?>? Akun akan dihapus permanen.')">
                                                <input type="hidden" name="aksi_admin" value="hapus">
                                                <input type="hidden" name="admin_id" value="<?= (int)$adm['UserID']; ?>">
                                                <button type="submit" class="admin-ico admin-ico--kick" title="Kick admin" aria-label="Kick admin">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button type="button" class="admin-ico admin-ico--locked" title="Tidak dapat dikelola" aria-label="Tidak dapat dikelola" disabled>
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="form-note-admin">Admin baru bisa langsung masuk lewat halaman login. Kick menghapus permanen, ban mengunci login.</p>
        </div>

    </main>

    <!-- MODAL TAMBAH ADMIN -->
    <div id="modalAdmin" class="modal-backdrop<?= $buka_modal_admin ? ' open' : ''; ?>">
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="judulModalAdmin">
            <div class="modal-header">
                <h3 id="judulModalAdmin">Tambah Admin Baru</h3>
                <p>Akun akan otomatis memiliki hak akses administrator.</p>
            </div>
            <div class="modal-body">
                <form id="formAdmin" action="" method="POST" novalidate>
                    <input type="hidden" name="aksi_admin" value="tambah">
                    <div class="modal-field">
                        <label for="namaAdmin">Nama Lengkap</label>
                        <input type="text" id="namaAdmin" name="nama_admin" placeholder="Contoh: Petugas Baru" value="<?= htmlspecialchars($old_admin['nama']); ?>" required>
                        <div id="errNamaAdmin" class="field-error">Nama wajib diisi.</div>
                    </div>
                    <div class="modal-field">
                        <label for="emailAdmin">Email</label>
                        <input type="email" id="emailAdmin" name="email_admin" placeholder="Contoh: admin@skaju.sch.id" value="<?= htmlspecialchars($old_admin['email']); ?>" required>
                        <div id="errEmailAdmin" class="field-error">Email tidak valid atau sudah dipakai.</div>
                    </div>
                    <div class="modal-field">
                        <label for="nisAdmin">NIS / NIP</label>
                        <input type="text" id="nisAdmin" name="nis_admin" placeholder="Contoh: ADM002" value="<?= htmlspecialchars($old_admin['nis']); ?>" required>
                        <div id="errNisAdmin" class="field-error">NIS / NIP minimal 3 karakter.</div>
                    </div>
                    <div class="modal-field">
                        <label for="passAdmin">Password</label>
                        <input type="password" id="passAdmin" name="password_admin" placeholder="Minimal 6 karakter" required>
                        <div id="errPassAdmin" class="field-error">Password minimal 6 karakter.</div>
                    </div>
                </form>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-ghost-admin" onclick="tutupModalAdmin()">Batal</button>
                <button type="submit" form="formAdmin" class="btn-primary-admin">Simpan Admin</button>
            </div>
        </div>
    </div>

    <script>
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