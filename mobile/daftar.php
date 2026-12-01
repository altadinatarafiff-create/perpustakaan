<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_notif.php';
require_once __DIR__ . '/helper.php';

if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    header("Location: index.php");
    exit;
}

$pesan = "";
$tipe_pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama     = trim($_POST["nama_lengkap"] ?? "");
    $nis      = trim($_POST["nis"] ?? "");
    $email    = trim($_POST["email"] ?? "");
    $telepon  = trim($_POST["telepon"] ?? "");
    $kelas    = trim($_POST["kelas"] ?? "");
    $jurusan  = trim($_POST["pilih_kelas"] ?? "");
    $password = $_POST["password"] ?? "";

    $teleponBersih = preg_replace('/[^0-9+]/', '', $telepon);
    if (strpos($teleponBersih, '+62') === 0) {
        $teleponSimpan = '0' . substr($teleponBersih, 3);
    } elseif (strpos($teleponBersih, '62') === 0) {
        $teleponSimpan = '0' . substr($teleponBersih, 2);
    } else {
        $teleponSimpan = $teleponBersih;
    }

    if ($nama === '' || $nis === '' || $email === '' || $telepon === '' || $kelas === '' || $jurusan === '' || $password === '') {
        $pesan = "Semua kolom wajib diisi.";
        $tipe_pesan = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
        $tipe_pesan = "error";
    } elseif (!preg_match('/^(?:\+62|62|0)8[0-9]{7,12}$/', $teleponBersih)) {
        $pesan = "Nomor telepon tidak valid. Contoh: 0812 3456 7890.";
        $tipe_pesan = "error";
    } elseif (strlen($password) < 6) {
        $pesan = "Password minimal 6 karakter.";
        $tipe_pesan = "error";
    } else {
        $cek = $conn->prepare("SELECT UserID FROM user WHERE nis = ? OR email = ? LIMIT 1");
        $cek->bind_param("ss", $nis, $email);
        $cek->execute();
        $hasil = $cek->get_result();

        if ($hasil->num_rows > 0) {
            $pesan = "NIS atau email tersebut sudah terdaftar.";
            $tipe_pesan = "error";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role = "siswa";
            $status = "pending";
            $kelas_lengkap = $kelas . " - " . $jurusan;

            $stmt = $conn->prepare(
                "INSERT INTO user (nama, nis, email, telepon, telepon_terverifikasi, password, role, kelas, status)
                 VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?)"
            );
            $stmt->bind_param("ssssssss", $nama, $nis, $email, $teleponSimpan, $password_hash, $role, $kelas_lengkap, $status);

            if ($stmt->execute()) {
                kirimNotifAdmin(
                    $conn,
                    "Pendaftaran Anggota Baru",
                    "Siswa baru bernama " . $nama . " (" . $kelas_lengkap . ") mendaftar dan menunggu verifikasi.",
                    "peringatan",
                    "/perpustakaan/admin-pengguna.php"
                );
                $pesan = "Pendaftaran berhasil dikirim. Akun Anda menunggu persetujuan admin sebelum bisa masuk.";
                $tipe_pesan = "success";
                $_POST = [];
            } else {
                $pesan = "Pendaftaran gagal: " . $stmt->error;
                $tipe_pesan = "error";
            }
            $stmt->close();
        }
        $cek->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#2563EB">
    <title>Daftar Anggota | Skaju Pustaka Mobile</title>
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
<body style="padding-bottom: 24px;">

<div class="m-login-page" style="justify-content: flex-start; padding-top: 24px;">
    <div class="m-login-card" style="max-width: 440px;">
        <div class="m-login-logo" style="margin-bottom: 18px;">
            <img src="../pic/logo-skaju.png" alt="Logo Skaju Pustaka" onerror="this.style.display='none'">
            <div class="m-login-logo-title">Daftar Anggota</div>
            <div class="m-login-logo-sub">Skaju Pustaka</div>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="m-alert <?= $tipe_pesan === 'success' ? 'm-alert-success' : 'm-alert-error' ?>">
                <i class="bi <?= $tipe_pesan === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i>
                <span><?= mAman($pesan) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="m-form-row-2">
                <div class="m-form-group">
                    <label class="m-form-label" for="nama_lengkap">Nama Lengkap</label>
                    <input id="nama_lengkap" type="text" name="nama_lengkap" class="m-form-input" placeholder="Nama lengkap" required value="<?= mAman($_POST['nama_lengkap'] ?? '') ?>">
                </div>
                <div class="m-form-group">
                    <label class="m-form-label" for="nis">NIS</label>
                    <input id="nis" type="number" name="nis" class="m-form-input" placeholder="Nomor induk" required value="<?= mAman($_POST['nis'] ?? '') ?>">
                </div>
            </div>

            <div class="m-form-group">
                <label class="m-form-label" for="email">Email</label>
                <input id="email" type="email" name="email" class="m-form-input" placeholder="nama@gmail.com" required value="<?= mAman($_POST['email'] ?? '') ?>">
            </div>

            <div class="m-form-group">
                <label class="m-form-label" for="telepon">No. Telepon</label>
                <input id="telepon" type="tel" name="telepon" class="m-form-input" placeholder="0812 3456 7890" inputmode="tel" maxlength="20" required value="<?= mAman($_POST['telepon'] ?? '') ?>">
                <div style="font-size: 11px; color: var(--muted); margin-top: 4px;">Dikonfirmasi admin sebelum kamu bisa meminjam buku.</div>
            </div>

            <div class="m-form-row-2">
                <div class="m-form-group">
                    <label class="m-form-label" for="kelas">Tingkat</label>
                    <select id="kelas" name="kelas" class="m-form-input" required>
                        <option value="">Pilih</option>
                        <option value="X" <?= (($_POST['kelas'] ?? '') === 'X') ? 'selected' : '' ?>>X</option>
                        <option value="XI" <?= (($_POST['kelas'] ?? '') === 'XI') ? 'selected' : '' ?>>XI</option>
                        <option value="XII" <?= (($_POST['kelas'] ?? '') === 'XII') ? 'selected' : '' ?>>XII</option>
                    </select>
                </div>
                <div class="m-form-group">
                    <label class="m-form-label" for="pilih_kelas">Jurusan</label>
                    <input id="pilih_kelas" type="text" name="pilih_kelas" class="m-form-input" placeholder="Contoh: RPL 1" required value="<?= mAman($_POST['pilih_kelas'] ?? '') ?>">
                </div>
            </div>

            <div class="m-form-group">
                <label class="m-form-label" for="password">Password</label>
                <input id="password" type="password" name="password" class="m-form-input" placeholder="Minimal 6 karakter" minlength="6" required>
            </div>

            <button type="submit" class="m-btn m-btn-primary m-btn-block" style="margin-top: 6px;">
                <i class="bi bi-person-plus"></i>
                <span>Daftar Sekarang</span>
            </button>
        </form>

        <div style="text-align: center; margin-top: 16px;">
            <a href="login.php" style="color: var(--primary); font-size: 13px; font-weight: 600;">Sudah punya akun? Masuk</a>
        </div>
    </div>

    <div style="margin-top: 18px; text-align: center; display: flex; justify-content: center; gap: 16px;">
        <a href="landing.php" style="color: var(--muted); font-size: 12.5px; display: inline-flex; align-items: center; gap: 5px;">
            <i class="bi bi-arrow-left"></i>
            <span>Beranda Publik</span>
        </a>
        <a href="../daftar.php?desktop=1" style="color: var(--muted); font-size: 12.5px; display: inline-flex; align-items: center; gap: 5px;">
            <i class="bi bi-display"></i>
            <span>Versi Desktop</span>
        </a>
    </div>
</div>

</body>
</html>
