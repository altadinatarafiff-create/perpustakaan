<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/helper.php';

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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#2563EB">
    <title>Masuk | Skaju Pustaka Mobile</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style-mobile.css?v=20261129">
    <script>
        (function(){
            var t = localStorage.getItem('theme');
            if (t === 'dark' || (!t && matchMedia('(prefers-color-scheme:dark)').matches)) {
                document.documentElement.classList.add('dark');
                document.documentElement.classList.add('dark-mode');
            }
        })();
    </script>
</head>
<body style="padding-bottom: 0;">

<div class="m-login-page">
    <div class="m-login-card">
        <div class="m-login-logo">
            <img src="../pic/logo-skaju.png" alt="Logo Skaju Pustaka" onerror="this.style.display='none'">
            <div class="m-login-logo-title">Skaju Pustaka</div>
            <div class="m-login-logo-sub">Perpustakaan Digital</div>
        </div>

        <?php if ($pesan): ?>
            <div class="m-alert m-alert-error">
                <i class="bi bi-exclamation-circle"></i>
                <span><?= mAman($pesan) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="m-form-group">
                <label class="m-form-label" for="nama">Nama Pengguna</label>
                <input id="nama" type="text" name="nama" class="m-form-input" placeholder="Masukkan nama" required autocomplete="username" value="<?= mAman($_POST['nama'] ?? '') ?>">
            </div>

            <div class="m-form-group">
                <label class="m-form-label" for="password">Password</label>
                <input id="password" type="password" name="password" class="m-form-input" placeholder="Masukkan password" required autocomplete="current-password">
            </div>

            <button type="submit" name="login" class="m-btn m-btn-primary m-btn-block" style="margin-top: 8px;">
                <i class="bi bi-box-arrow-in-right"></i>
                <span>Masuk</span>
            </button>
        </form>

        <div style="text-align: center; margin-top: 16px;">
            <a href="daftar.php" style="color: var(--primary); font-size: 13px; font-weight: 600;">Belum punya akun? Daftar</a>
        </div>
    </div>

    <div style="margin-top: 18px; text-align: center; padding-bottom: 20px; display: flex; justify-content: center; gap: 16px; flex-wrap: wrap;">
        <a href="landing.php" style="color: var(--muted); font-size: 12.5px; display: inline-flex; align-items: center; gap: 5px;">
            <i class="bi bi-arrow-left"></i>
            <span>Beranda Publik</span>
        </a>
        <a href="../login.php?desktop=1" style="color: var(--muted); font-size: 12.5px; display: inline-flex; align-items: center; gap: 5px;">
            <i class="bi bi-display"></i>
            <span>Versi Desktop</span>
        </a>
    </div>
</div>

</body>
</html>
