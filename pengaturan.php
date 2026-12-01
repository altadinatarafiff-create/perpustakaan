<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_telepon.php';

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/pengaturan.php');

// Cek Login
$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'User';
$siswaNama = $username;
$adminNama = $username;
$activePage = 'pengaturan';

$pesanInfo = '';
$jenisPesan = '';

// PROSES SUBMIT: INFORMASI AKUN (DIBEDAKAN ADMIN VS SISWA)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_info'])) {
    $namaLengkap = trim($_POST['nama_lengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');

    // Nomor WhatsApp (disimpan ke kolom telepon)
    $teleponInput = trim($_POST['telepon'] ?? '');
    $teleponBaru = normalisasiTelepon($teleponInput);
    $teleponIsiValid = ($teleponInput === '') ? true : teleponValid($teleponInput);

    // Nomor WA tidak perlu verifikasi admin: nomor yang diisi langsung dianggap terverifikasi.
    $kolomTelepon = ($teleponBaru !== '')
        ? "telepon = ?, telepon_terverifikasi = 1, telepon_diverifikasi_at = NOW(), telepon_diverifikasi_oleh = NULL, "
        : "telepon = ?, telepon_terverifikasi = 0, telepon_diverifikasi_at = NULL, telepon_diverifikasi_oleh = NULL, ";

    if (!$teleponIsiValid) {
        $pesanInfo = 'Nomor WhatsApp tidak valid. Gunakan format 08xxxxxxxxxx (contoh: 081234567890).';
        $jenisPesan = 'error';
    } elseif ($role === 'admin') {
        $nip = trim($_POST['nis'] ?? ''); // Untuk admin dipakai sebagai NIP / ID Petugas
        $stmtUp = mysqli_prepare($conn, "UPDATE user SET nama = ?, email = ?, " . $kolomTelepon . "nis = ? WHERE UserID = ?");
        if ($stmtUp) {
            mysqli_stmt_bind_param($stmtUp, "ssssi", $namaLengkap, $email, $teleponBaru, $nip, $userID);
            if (mysqli_stmt_execute($stmtUp)) {
                $pesanInfo = 'Informasi akun admin berhasil diperbarui!';
                $jenisPesan = 'sukses';
            } else {
                $pesanInfo = 'Gagal menyimpan perubahan informasi admin.';
                $jenisPesan = 'error';
            }
            mysqli_stmt_close($stmtUp);
        }
    } else {
        $nis = trim($_POST['nis'] ?? '');
        $kelas = trim($_POST['kelas'] ?? '');
        $stmtUp = mysqli_prepare($conn, "UPDATE user SET nama = ?, email = ?, " . $kolomTelepon . "nis = ?, kelas = ? WHERE UserID = ?");
        if ($stmtUp) {
            mysqli_stmt_bind_param($stmtUp, "sssssi", $namaLengkap, $email, $teleponBaru, $nis, $kelas, $userID);
            if (mysqli_stmt_execute($stmtUp)) {
                $_SESSION['kelas'] = $kelas;
                $pesanInfo = 'Informasi akun berhasil diperbarui!';
                $jenisPesan = 'sukses';
            } else {
                $pesanInfo = 'Gagal menyimpan perubahan informasi akun.';
                $jenisPesan = 'error';
            }
            mysqli_stmt_close($stmtUp);
        }
    }
}

// PROSES SUBMIT: UBAH PASSWORD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_password'])) {
    $passBaru = trim($_POST['password_baru'] ?? '');

    if (strlen($passBaru) < 6) {
        $pesanInfo = 'Password baru harus minimal 6 karakter.';
        $jenisPesan = 'error';
    } else {
        $hashPass = password_hash($passBaru, PASSWORD_DEFAULT);
        $stmtPass = mysqli_prepare($conn, "UPDATE user SET password = ? WHERE UserID = ?");
        if ($stmtPass) {
            mysqli_stmt_bind_param($stmtPass, "si", $hashPass, $userID);
            if (mysqli_stmt_execute($stmtPass)) {
                $pesanInfo = 'Password berhasil diubah!';
                $jenisPesan = 'sukses';
            } else {
                $pesanInfo = 'Gagal mengubah password.';
                $jenisPesan = 'error';
            }
            mysqli_stmt_close($stmtPass);
        }
    }
}

// PROSES SUBMIT: GANTI FOTO PROFIL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_foto'])) {
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['foto_profil']['tmp_name'];
        $fileName = $_FILES['foto_profil']['name'];
        $fileSize = $_FILES['foto_profil']['size'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $allowedExt) || @getimagesize($fileTmp) === false) {
            $pesanInfo = 'Format file harus JPG, PNG, atau WebP.';
            $jenisPesan = 'error';
        } elseif ($fileSize > 2 * 1024 * 1024) {
            $pesanInfo = 'Ukuran foto maksimal 2 MB.';
            $jenisPesan = 'error';
        } else {
            $uploadDir = __DIR__ . '/uploads/avatar/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }
            $newFileName = 'avatar_' . $userID . '_' . time() . '.' . $ext;
            $destPath = $uploadDir . $newFileName;
            $dbPath = 'uploads/avatar/' . $newFileName;

            $fotoLama = '';
            $stmtLama = mysqli_prepare($conn, "SELECT foto FROM user WHERE UserID = ? LIMIT 1");
            if ($stmtLama) {
                mysqli_stmt_bind_param($stmtLama, "i", $userID);
                mysqli_stmt_execute($stmtLama);
                $resLama = mysqli_stmt_get_result($stmtLama);
                if ($rowLama = mysqli_fetch_assoc($resLama)) {
                    $fotoLama = (string)($rowLama['foto'] ?? '');
                }
                mysqli_stmt_close($stmtLama);
            }

            if (move_uploaded_file($fileTmp, $destPath)) {
                $simpanOk = false;
                $stmtFoto = mysqli_prepare($conn, "UPDATE user SET foto = ? WHERE UserID = ?");
                if ($stmtFoto) {
                    mysqli_stmt_bind_param($stmtFoto, "si", $dbPath, $userID);
                    $simpanOk = mysqli_stmt_execute($stmtFoto);
                    mysqli_stmt_close($stmtFoto);
                }

                if ($simpanOk) {
                    if ($fotoLama !== '' && $fotoLama !== $dbPath && strpos($fotoLama, 'uploads/avatar/') === 0) {
                        $fileLama = __DIR__ . '/' . $fotoLama;
                        if (is_file($fileLama)) {
                            @unlink($fileLama);
                        }
                    }
                    $pesanInfo = 'Foto profil berhasil diperbarui!';
                    $jenisPesan = 'sukses';
                } else {
                    @unlink($destPath);
                    $pesanInfo = 'Foto gagal disimpan. Coba lagi.';
                    $jenisPesan = 'error';
                }
            } else {
                $pesanInfo = 'Gagal mengunggah file foto.';
                $jenisPesan = 'error';
            }
        }
    } else {
        $pesanInfo = 'Silakan pilih file foto terlebih dahulu.';
        $jenisPesan = 'error';
    }
}

// Ambil data user terkini
$stmtUser = mysqli_prepare($conn, "SELECT * FROM user WHERE UserID = ? LIMIT 1");
mysqli_stmt_bind_param($stmtUser, "i", $userID);
mysqli_stmt_execute($stmtUser);
$resUser = mysqli_stmt_get_result($stmtUser);
$userData = mysqli_fetch_assoc($resUser) ?: [];
mysqli_stmt_close($stmtUser);

$namaLengkap = $userData['nama'] ?? $userData['nama_lengkap'] ?? $username;
$emailUser = $userData['email'] ?? '';
$nisUser = $userData['nis'] ?? '';
$kelasUser = $userData['kelas'] ?? ($_SESSION['kelas'] ?? '');
$teleponUser = (string)($userData['telepon'] ?? '');
$teleponTerverifikasi = (int)($userData['telepon_terverifikasi'] ?? 0) === 1;
$fotoProfil = !empty($userData['foto']) ? $userData['foto'] : (!empty($userData['avatar']) ? $userData['avatar'] : '');
$hurufDepan = strtoupper(substr($namaLengkap, 0, 1));
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Akun | <?= $role === 'admin' ? 'Admin ' : ''; ?>Skaju Pustaka</title>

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
        }

        body {
            background: var(--bg-body) !important;
            color: var(--ink) !important;
            font-family: var(--font-body);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
            transition: background 0.3s ease, color 0.3s ease;
        }

        .settings-container {
            max-width: 820px;
            margin: 0 auto;
            width: 100%;
            padding: 36px 16px;
            flex: 1;
            box-sizing: border-box;
        }

        .settings-card {
            background: var(--card-bg);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 24px 28px;
            margin-bottom: 24px;
        }

        html.dark .text-kuning,
        html.dark-mode .text-kuning,
        html.dark .footer-navy-heading,
        html.dark-mode .footer-navy-heading {
            color: #FBBF24 !important;
        }

        .avatar-circle-sm {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #38BDF8;
            background: #2563EB;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 800;
            flex-shrink: 0;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 6px;
        }
        html.dark .form-group label,
        html.dark-mode .form-group label {
            color: #F1F5F9;
        }

        .form-control {
            width: 100%;
            padding: 11px 14px;
            border-radius: 10px;
            border: 1px solid var(--line);
            background: var(--card-bg);
            color: var(--ink);
            font-size: 13px;
            font-family: var(--font-body);
            box-sizing: border-box;
        }
        .form-control:disabled, .form-control[readonly] {
            background: rgba(0,0,0,0.04);
            cursor: not-allowed;
            color: var(--muted);
        }
        html.dark .form-control:disabled,
        html.dark-mode .form-control:disabled {
            background: #0B132B !important;
            border-color: #1E3A5F !important;
        }

        .btn-submit-dark {
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            border: none;
            background: #17233C;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }
        html.dark .btn-submit-dark,
        html.dark-mode .btn-submit-dark {
            background: #2563EB;
        }
        .btn-submit-dark:hover {
            opacity: 0.9;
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
    </style>
</head>
<body>

    <!-- PEMILIHAN NAVBAR SESUAI STATUS ROLE LOGIN -->
    <?php 
    if ($role === 'admin') {
        require __DIR__ . '/navbar-admin.php';
    } else {
        require __DIR__ . '/navbar-siswa.php';
    }
    ?>

    <main id="atas" class="settings-container">

        <!-- HEADER PENGATURAN -->
        <div style="margin-bottom: 24px;">
            <h1 class="text-kuning" style="font-family: var(--font-display); font-size: 26px; font-weight: 800; margin: 0 0 6px;">
                Pengaturan Akun <?= $role === 'admin' ? 'Administrator' : ''; ?>
            </h1>
            <p style="color: var(--muted); font-size: 13px; margin: 0;">
                <?= $role === 'admin' ? 'Kelola identitas pengelola sistem, keamanan password, dan foto profil admin.' : 'Kelola informasi pribadi, password, dan foto profil akun siswa kamu.'; ?>
            </p>
        </div>

        <?php if (!empty($pesanInfo)): ?>
            <div class="alert-box <?= $jenisPesan; ?>">
                <?= htmlspecialchars($pesanInfo); ?>
            </div>
        <?php endif; ?>

        <!-- KARTU RINGKASAN MINI USER -->
        <div class="settings-card" style="display: flex; align-items: center; gap: 16px;">
            <?php if (!empty($fotoProfil) && file_exists(__DIR__ . '/' . $fotoProfil)): ?>
                <img src="<?= htmlspecialchars($fotoProfil); ?>" alt="Avatar" class="avatar-circle-sm">
            <?php else: ?>
                <div class="avatar-circle-sm"><?= $hurufDepan; ?></div>
            <?php endif; ?>

            <div>
                <h3 style="margin: 0 0 3px; font-size: 16px; font-weight: 800;"><?= htmlspecialchars($namaLengkap); ?></h3>
                <p style="margin: 0 0 6px; font-size: 12px; color: var(--muted);">@<?= htmlspecialchars($username); ?></p>
                <span style="display: inline-block; padding: 2px 10px; background: <?= $role === 'admin' ? 'rgba(245, 158, 11, 0.15)' : 'rgba(37, 99, 235, 0.12)'; ?>; color: <?= $role === 'admin' ? '#D97706' : '#2563EB'; ?>; font-size: 10px; font-weight: 700; border-radius: 999px; text-transform: uppercase;">
                    <?= $role === 'admin' ? 'ADMINISTRATOR' : 'SISWA PERPUSTAKAAN'; ?>
                </span>
            </div>
        </div>

        <!-- SEKSI 1: INFORMASI AKUN (FORM ADAPTIF ADMIN VS SISWA) -->
        <div class="settings-card">
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 18px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <h2 class="text-kuning" style="font-family: var(--font-display); font-size: 16px; font-weight: 800; margin: 0;">Informasi Akun</h2>
            </div>

            <form action="" method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($username); ?>" readonly disabled>
                    <small style="color: var(--muted); font-size: 11px; margin-top: 4px; display: block;">Username bersifat permanen.</small>
                </div>

                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($namaLengkap); ?>" required>
                </div>

                <?php if ($role === 'admin'): ?>
                    <div class="form-group">
                        <label>NIP / NIS Petugas</label>
                        <input type="text" name="nis" class="form-control" value="<?= htmlspecialchars($nisUser); ?>" placeholder="Contoh: ADM-01 atau NIP">
                    </div>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                        <div class="form-group">
                            <label>NIS</label>
                            <input type="text" name="nis" class="form-control" value="<?= htmlspecialchars($nisUser); ?>" placeholder="Contoh: 12345">
                        </div>
                        <div class="form-group">
                            <label>Kelas</label>
                            <input type="text" name="kelas" class="form-control" value="<?= htmlspecialchars($kelasUser); ?>" placeholder="Contoh: XI RPL 1">
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Email Akun</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($emailUser); ?>" required>
                </div>

                <div class="form-group">
                    <label>Nomor WhatsApp</label>
                    <input type="tel" name="telepon" class="form-control" value="<?= htmlspecialchars($teleponUser); ?>" placeholder="Contoh: 081234567890" inputmode="numeric" autocomplete="tel">
                    <small style="color: var(--muted); font-size: 11px; margin-top: 4px; display: block;">
                        Dipakai untuk konfirmasi dan pengingat peminjaman buku.
                    </small>
                </div>

                <button type="submit" name="simpan_info" class="btn-submit-dark" style="margin-top: 6px;">Simpan Perubahan</button>
            </form>
        </div>

        <!-- SEKSI 2: UBAH PASSWORD -->
        <div class="settings-card">
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <h2 class="text-kuning" style="font-family: var(--font-display); font-size: 16px; font-weight: 800; margin: 0;">Ubah Password</h2>
            </div>
            <p style="color: var(--muted); font-size: 12px; margin: 0 0 16px;">Gunakan password minimal 6 karakter agar akun tetap aman.</p>

            <form action="" method="POST">
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="password_baru" class="form-control" placeholder="Masukkan password baru" required>
                </div>

                <button type="submit" name="simpan_password" class="btn-submit-dark">Ubah Password</button>
            </form>
        </div>

        <!-- SEKSI 3: FOTO PROFIL -->
        <div class="settings-card">
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                    <polyline points="21 15 16 10 5 21"></polyline>
                </svg>
                <h2 class="text-kuning" style="font-family: var(--font-display); font-size: 16px; font-weight: 800; margin: 0;">Foto Profil</h2>
            </div>
            <p style="color: var(--muted); font-size: 12px; margin: 0 0 16px;">Ganti foto yang tampil pada profil dan menu akun.</p>

            <form action="" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Pilih File Foto</label>
                    <input type="file" name="foto_profil" class="form-control" accept=".jpg,.jpeg,.png,.webp" required>
                    <small style="color: var(--muted); font-size: 11px; margin-top: 4px; display: block;">JPG, PNG, atau WebP. Maksimal 2 MB.</small>
                </div>

                <button type="submit" name="simpan_foto" class="btn-submit-dark">Ganti Foto Profil</button>
            </form>
        </div>

        <!-- SEKSI 4: KELUAR -->
        <div class="settings-card">
            <h2 class="text-kuning" style="font-family: var(--font-display); font-size: 16px; font-weight: 800; margin: 0 0 6px;">Keluar</h2>
            <p style="color: var(--muted); font-size: 12px; margin: 0 0 16px;">Keluar dari sesi akun Perpustakaan Skaju di perangkat ini.</p>
            <a href="logout.php" class="logout-link" style="display: inline-flex; align-items: center; gap: 8px; color: #DC2626; font-size: 13px; font-weight: 700; text-decoration: none;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                Keluar dari Akun
            </a>
        </div>

    </main>

    <!-- FOOTER NAVY LENGKAP 3 KOLOM SESUAI ROLE -->
    <footer class="site-footer site-footer-navy">
        <div class="container footer-navy-grid">
            <!-- Kolom 1: Profil Sekolah -->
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
                        <span class="footer-dot" aria-hidden="true"></span>
                        <span><strong>Lokasi:</strong> Samping Lab TKJ, SMK Negeri 7 Batam</span>
                    </li>
                    <li class="footer-navy-row">
                        <span class="footer-dot" aria-hidden="true"></span>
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
                        <a href="<?= $role === 'admin' ? 'admin-kunjungan.php' : 'kunjungan-siswa.php'; ?>" class="footer-navy-link">Jadwal kunjungan kelas</a>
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

        <div class="container footer-navy-bottom">
            <div>
                <p class="footer-navy-title">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
                <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
            </div>
            <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
        </div>
    </footer>

    <!-- SCRIPT TEMA: TOGGLE DARK / LIGHT MODE -->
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
    </script>
</body>
</html>