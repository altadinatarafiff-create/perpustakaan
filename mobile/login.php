<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

// Sudah login? redirect
if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    header("Location: index.php");
    exit;
}

$pesan = '';

if (isset($_POST['login'])) {
    $nama = trim($_POST['nama'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn, "SELECT * FROM user WHERE nama = ?");
    mysqli_stmt_bind_param($stmt, "s", $nama);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $loginBerhasil = false;
    $statusTerlarang = '';

    while ($data = mysqli_fetch_assoc($hasil)) {
        $passwordDB = $data['password'];
        $cocok = false;

        if (password_verify($password, $passwordDB)) {
            $cocok = true;
        } elseif (hash_equals($passwordDB, $password)) {
            $cocok = true;
            $passwordBaru = password_hash($password, PASSWORD_DEFAULT);
            $update = mysqli_prepare($conn, "UPDATE user SET password = ? WHERE UserID = ?");
            mysqli_stmt_bind_param($update, "si", $passwordBaru, $data['UserID']);
            mysqli_stmt_execute($update);
            mysqli_stmt_close($update);
        }

        if ($cocok) {
            $statusUser = strtolower(trim($data['status'] ?? ''));
            if ($statusUser === 'pending') { $statusTerlarang = 'pending'; break; }
            elseif ($statusUser === 'nonaktif') { $statusTerlarang = 'nonaktif'; break; }

            session_regenerate_id(true);
            $_SESSION['UserID'] = $data['UserID'];
            $_SESSION['username'] = $data['nama'];
            $_SESSION['level'] = $data['role'];
            $_SESSION['kelas'] = $data['kelas'];
            $_SESSION['login'] = true;
            $loginBerhasil = true;
            break;
        }
    }
    mysqli_stmt_close($stmt);

    if ($loginBerhasil) {
        header("Location: index.php");
        exit;
    } elseif ($statusTerlarang === 'pending') {
        $pesan = "Akun menunggu persetujuan admin.";
    } elseif ($statusTerlarang === 'nonaktif') {
        $pesan = "Akun dinonaktifkan.";
    } else {
        $pesan = "Nama atau password salah.";
    }
}

function mAman($s) { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#2563EB">
    <title>Masuk | Skaju Pustaka Mobile</title>
    <link rel="stylesheet" href="style-mobile.css">
    <script>
        (function(){
            var t = localStorage.getItem('theme');
            if (t === 'dark' || (!t && matchMedia('(prefers-color-scheme:dark)').matches))
                document.documentElement.classList.add('dark');
        })();
    </script>
</head>
<body style="padding-bottom: 0;">

<div class="m-login-page">
    <div class="m-login-card m-animate">
        <div class="m-login-logo">
            <img src="../pic/logo-skaju.png" alt="Logo" onerror="this.style.display='none'">
            <div class="m-login-logo-title">Skaju Pustaka</div>
            <div class="m-login-logo-sub">Perpustakaan Digital</div>
        </div>

        <?php if ($pesan): ?>
            <div class="m-alert m-alert-error">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6M9 9l6 6"/></svg>
                <?= mAman($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="m-form-group">
                <label class="m-form-label">Nama Pengguna</label>
                <input type="text" name="nama" class="m-form-input" placeholder="Masukkan nama" required autocomplete="username" value="<?= mAman($_POST['nama'] ?? '') ?>">
            </div>

            <div class="m-form-group">
                <label class="m-form-label">Password</label>
                <input type="password" name="password" class="m-form-input" placeholder="Masukkan password" required autocomplete="current-password">
            </div>

            <button type="submit" name="login" class="m-btn m-btn-primary m-btn-block" style="margin-top: 8px;">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                Masuk
            </button>
        </form>

        <div style="text-align: center; margin-top: 16px;">
            <a href="../daftar.php" style="color: var(--primary); font-size: 13px; font-weight: 600;">Belum punya akun? Daftar</a>
        </div>
    </div>

    <div style="margin-top: 20px; text-align: center; padding-bottom: 24px;">
        <a href="../Landing.php" style="color: var(--muted); font-size: 12px;">← Kembali ke Desktop</a>
    </div>
</div>

<script>
function toggleDark() {
    var d = document.documentElement.classList.toggle('dark');
    localStorage.setItem('theme', d ? 'dark' : 'light');
}
</script>
</body>
</html>
