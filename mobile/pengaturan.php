<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_telepon.php';
require_once __DIR__ . '/helper.php';

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

$userID   = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'User';

$pesanInfo = '';
$jenisPesan = '';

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
        $nip = trim($_POST['nis'] ?? '');
        $stmtUp = mysqli_prepare($conn, "UPDATE user SET nama = ?, email = ?, " . $kolomTelepon . "nis = ? WHERE UserID = ?");
        if ($stmtUp) {
            mysqli_stmt_bind_param($stmtUp, "ssssi", $namaLengkap, $email, $teleponBaru, $nip, $userID);
            if (mysqli_stmt_execute($stmtUp)) {
                $_SESSION['username'] = $namaLengkap;
                $pesanInfo = 'Informasi akun admin berhasil diperbarui.';
                $jenisPesan = 'success';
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
                $_SESSION['username'] = $namaLengkap;
                $_SESSION['kelas'] = $kelas;
                $pesanInfo = 'Informasi akun berhasil diperbarui.';
                $jenisPesan = 'success';
            } else {
                $pesanInfo = 'Gagal menyimpan perubahan informasi akun.';
                $jenisPesan = 'error';
            }
            mysqli_stmt_close($stmtUp);
        }
    }
}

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
                $pesanInfo = 'Password berhasil diubah.';
                $jenisPesan = 'success';
            } else {
                $pesanInfo = 'Gagal mengubah password.';
                $jenisPesan = 'error';
            }
            mysqli_stmt_close($stmtPass);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_foto'])) {
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
        $fileTmp  = $_FILES['foto_profil']['tmp_name'];
        $fileName = $_FILES['foto_profil']['name'];
        $fileSize = $_FILES['foto_profil']['size'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ext, $allowedExt, true) || @getimagesize($fileTmp) === false) {
            $pesanInfo = 'Format file harus JPG, PNG, atau WebP.';
            $jenisPesan = 'error';
        } elseif ($fileSize > 2 * 1024 * 1024) {
            $pesanInfo = 'Ukuran foto maksimal 2 MB.';
            $jenisPesan = 'error';
        } else {
            $uploadDir = __DIR__ . '/../uploads/avatar/';
            if (!is_dir($uploadDir)) @mkdir($uploadDir, 0777, true);
            $newFileName = 'avatar_' . $userID . '_' . time() . '.' . $ext;
            $destPath = $uploadDir . $newFileName;
            $dbPath = 'uploads/avatar/' . $newFileName;

            $fotoLama = '';
            $stL = mysqli_prepare($conn, "SELECT foto FROM user WHERE UserID = ? LIMIT 1");
            if ($stL) { mysqli_stmt_bind_param($stL, "i", $userID); mysqli_stmt_execute($stL); $rL = mysqli_stmt_get_result($stL); if ($rowL = mysqli_fetch_assoc($rL)) $fotoLama = (string)($rowL['foto'] ?? ''); mysqli_stmt_close($stL); }

            if (move_uploaded_file($fileTmp, $destPath)) {
                $simpanOk = false;
                $stF = mysqli_prepare($conn, "UPDATE user SET foto = ? WHERE UserID = ?");
                if ($stF) { mysqli_stmt_bind_param($stF, "si", $dbPath, $userID); $simpanOk = mysqli_stmt_execute($stF); mysqli_stmt_close($stF); }
                if ($simpanOk) {
                    if ($fotoLama !== '' && $fotoLama !== $dbPath && strpos($fotoLama, 'uploads/avatar/') === 0) {
                        $old = __DIR__ . '/../' . $fotoLama;
                        if (is_file($old)) @unlink($old);
                    }
                    $pesanInfo = 'Foto profil berhasil diperbarui.';
                    $jenisPesan = 'success';
                } else {
                    @unlink($destPath);
                    $pesanInfo = 'Foto gagal disimpan.';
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

$userData = [];
$stmtUser = mysqli_prepare($conn, "SELECT * FROM user WHERE UserID = ? LIMIT 1");
if ($stmtUser) {
    mysqli_stmt_bind_param($stmtUser, "i", $userID);
    mysqli_stmt_execute($stmtUser);
    $resUser = mysqli_stmt_get_result($stmtUser);
    $userData = mysqli_fetch_assoc($resUser) ?: [];
    mysqli_stmt_close($stmtUser);
}

$namaLengkap = $userData['nama'] ?? $username;
$emailUser   = $userData['email'] ?? '';
$nisUser     = $userData['nis'] ?? '';
$kelasUser   = $userData['kelas'] ?? '';
$teleponUser = (string)($userData['telepon'] ?? '');
$teleponTerverifikasi = (int)($userData['telepon_terverifikasi'] ?? 0) === 1;
$fotoProfil  = $userData['foto'] ?? '';
$punyaFoto   = $fotoProfil !== '' && file_exists(__DIR__ . '/../' . $fotoProfil);
$hurufDepan  = strtoupper(substr($namaLengkap, 0, 1));

$pageTitle = 'Pengaturan Akun';
$activePage = 'profil';
include 'header.php';
?>

<div class="m-page">
    <div class="m-back-row">
        <a href="profil.php" class="m-btn m-btn-ghost m-btn-sm" style="padding-left: 0;">
            <i class="bi bi-arrow-left"></i>
            <span>Profil</span>
        </a>
    </div>

    <div class="m-section-title" style="margin-top: 0;">Pengaturan Akun</div>

    <?php if ($pesanInfo !== ''): ?>
        <div class="m-alert <?= $jenisPesan === 'success' ? 'm-alert-success' : 'm-alert-error' ?>">
            <i class="bi <?= $jenisPesan === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i>
            <span><?= mAman($pesanInfo) ?></span>
        </div>
    <?php endif; ?>

    <!-- FOTO PROFIL -->
    <div class="m-card">
        <div style="font-weight: 700; font-size: 14px; margin-bottom: 12px;">Foto Profil</div>
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 12px;">
            <div class="m-avatar m-avatar-lg">
                <?php if ($punyaFoto): ?>
                    <img src="../<?= mAman($fotoProfil) ?>" alt="Foto profil">
                <?php else: ?>
                    <?= mAman($hurufDepan) ?>
                <?php endif; ?>
            </div>
            <div style="font-size: 12px; color: var(--muted);">Format JPG, PNG, atau WebP. Maksimal 2 MB.</div>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <div class="m-form-group">
                <input type="file" name="foto_profil" accept=".jpg,.jpeg,.png,.webp" class="m-form-input" style="padding-top: 9px;" required>
            </div>
            <button type="submit" name="simpan_foto" class="m-btn m-btn-outline m-btn-block m-btn-sm">Perbarui Foto</button>
        </form>
    </div>

    <!-- INFORMASI AKUN -->
    <div class="m-card">
        <div style="font-weight: 700; font-size: 14px; margin-bottom: 12px;">Informasi Akun</div>
        <form method="POST">
            <div class="m-form-group">
                <label class="m-form-label" for="nama_lengkap">Nama Lengkap</label>
                <input id="nama_lengkap" type="text" name="nama_lengkap" class="m-form-input" value="<?= mAman($namaLengkap) ?>" required>
            </div>
            <div class="m-form-group">
                <label class="m-form-label" for="email">Email</label>
                <input id="email" type="email" name="email" class="m-form-input" value="<?= mAman($emailUser) ?>" required>
            </div>
            <div class="m-form-group">
                <label class="m-form-label" for="telepon">Nomor WhatsApp</label>
                <input id="telepon" type="tel" name="telepon" class="m-form-input" value="<?= mAman($teleponUser) ?>" placeholder="Contoh: 081234567890" inputmode="numeric" autocomplete="tel">
                <div style="font-size: 11px; color: var(--muted); margin-top: 4px;">
                    Dipakai untuk konfirmasi dan pengingat peminjaman buku.
                </div>
            </div>
            <div class="m-form-group">
                <label class="m-form-label" for="nis"><?= $role === 'admin' ? 'NIP / ID Petugas' : 'NIS' ?></label>
                <input id="nis" type="text" name="nis" class="m-form-input" value="<?= mAman($nisUser) ?>">
            </div>
            <?php if ($role !== 'admin'): ?>
            <div class="m-form-group">
                <label class="m-form-label" for="kelas">Kelas</label>
                <input id="kelas" type="text" name="kelas" class="m-form-input" value="<?= mAman($kelasUser) ?>">
            </div>
            <?php endif; ?>
            <button type="submit" name="simpan_info" class="m-btn m-btn-primary m-btn-block">Simpan Informasi</button>
        </form>
    </div>

    <!-- PASSWORD -->
    <div class="m-card">
        <div style="font-weight: 700; font-size: 14px; margin-bottom: 12px;">Ubah Password</div>
        <form method="POST">
            <div class="m-form-group">
                <label class="m-form-label" for="password_baru">Password Baru</label>
                <input id="password_baru" type="password" name="password_baru" class="m-form-input" placeholder="Minimal 6 karakter" minlength="6" required>
            </div>
            <button type="submit" name="simpan_password" class="m-btn m-btn-outline m-btn-block">Simpan Password Baru</button>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>
