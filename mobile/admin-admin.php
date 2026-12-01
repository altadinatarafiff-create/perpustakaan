<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/helper.php';

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'admin') {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'] ?? 'Admin Skaju';

// Kelola admin (tambah / hapus / ban)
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
        $nis_admin_baru = trim($_POST["nis"] ?? "");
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

// Daftar admin
$adminList = [];
$resAdmin = mysqli_query($conn, "SELECT UserID, nama, nis, email, status FROM user WHERE LOWER(role) = 'admin' ORDER BY UserID DESC");
if ($resAdmin) {
    while ($row = mysqli_fetch_assoc($resAdmin)) {
        $adminList[] = $row;
    }
}
$totalAdmin = count($adminList);
$totalAdminAktif = 0;
foreach ($adminList as $a) {
    if (strtolower((string)$a['status']) === 'aktif') $totalAdminAktif++;
}

$pageTitle = 'Data Admin';
$activePage = 'admin';
include 'header.php';
?>

<div class="m-page">
    <div class="m-back-row">
        <a href="admin.php" class="m-btn m-btn-ghost m-btn-sm" style="padding-left: 0;">
            <i class="bi bi-arrow-left"></i>
            <span>Panel Admin</span>
        </a>
    </div>

    <div class="m-section-title" style="margin-top: 0;">
        <span>Data Admin</span>
        <span style="font-size: 12px; font-weight: 600; color: var(--muted);"><?= $totalAdmin ?> akun</span>
    </div>

    <?php if ($pesan_admin !== ""): ?>
        <div class="m-alert m-alert-<?= $tipe_pesan_admin === 'success' ? 'success' : 'error' ?>">
            <i class="bi <?= $tipe_pesan_admin === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i>
            <span><?= mAman($pesan_admin) ?></span>
        </div>
    <?php endif; ?>

    <div class="m-stats m-stats-2">
        <div class="m-stat">
            <div class="m-stat-number"><?= $totalAdmin ?></div>
            <div class="m-stat-label">Total admin</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--success);"><?= $totalAdminAktif ?></div>
            <div class="m-stat-label">Aktif</div>
        </div>
    </div>

    <details class="m-details" <?= $buka_modal_admin ? 'open' : '' ?>>
        <summary>
            <span><i class="bi bi-person-plus"></i> Tambah admin baru</span>
            <i class="bi bi-chevron-down"></i>
        </summary>
        <div class="m-details-body">
            <form method="post" action="admin-admin.php">
                <input type="hidden" name="aksi_admin" value="tambah">
                <div class="m-form-group">
                    <label class="m-form-label" for="nama_admin">Nama lengkap</label>
                    <input id="nama_admin" type="text" name="nama_admin" class="m-form-input" value="<?= mAman($old_admin['nama']) ?>" required>
                </div>
                <div class="m-form-group">
                    <label class="m-form-label" for="email_admin">Email</label>
                    <input id="email_admin" type="email" name="email_admin" class="m-form-input" value="<?= mAman($old_admin['email']) ?>" required>
                </div>
                <div class="m-form-group">
                    <label class="m-form-label" for="nis_admin">NIS / NIP</label>
                    <input id="nis_admin" type="text" name="nis" class="m-form-input" value="<?= mAman($old_admin['nis']) ?>" required>
                </div>
                <div class="m-form-group">
                    <label class="m-form-label" for="password_admin">Password</label>
                    <input id="password_admin" type="password" name="password_admin" class="m-form-input" minlength="6" placeholder="Minimal 6 karakter" required>
                </div>
                <button type="submit" class="m-btn m-btn-primary m-btn-sm m-btn-block">Simpan admin baru</button>
            </form>
        </div>
    </details>

    <?php if (!$isAdminPertama): ?>
        <div class="m-alert m-alert-info" style="margin-top: 12px;">
            <i class="bi bi-info-circle"></i>
            <span>Hanya admin pertama yang bisa menonaktifkan atau menghapus admin lain.</span>
        </div>
    <?php endif; ?>

    <div class="m-section-title">Daftar admin</div>
    <?php if (empty($adminList)): ?>
        <div class="m-empty">
            <div class="m-empty-icon"><i class="bi bi-person-badge"></i></div>
            <div class="m-empty-text">Belum ada akun admin.</div>
        </div>
    <?php else: ?>
        <?php foreach ($adminList as $a):
            $st = strtolower((string)$a['status']);
            $idA = (int)$a['UserID'];
            $bisaDikelola = $isAdminPertama && $idA !== $sesiAdminID && $idA !== $adminPertamaID;
        ?>
        <div class="m-card" style="margin-bottom: 10px;">
            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 10px;">
                <div style="min-width: 0;">
                    <div style="font-weight: 800; font-size: 14.5px; line-height: 1.3; overflow-wrap: anywhere;">
                        <?= mAman($a['nama']) ?>
                        <?php if ($idA === $sesiAdminID): ?>
                            <span class="m-pill m-pill-blue" style="margin-left: 4px;">Anda</span>
                        <?php elseif ($idA === $adminPertamaID): ?>
                            <span class="m-pill m-pill-gold" style="margin-left: 4px;">Admin pertama</span>
                        <?php endif; ?>
                    </div>
                    <div style="font-size: 12px; color: var(--muted); margin-top: 2px; overflow-wrap: anywhere;">
                        <?= mAman($a['nis']) ?><br><?= mAman($a['email']) ?>
                    </div>
                </div>
                <span class="m-pill <?= $st === 'aktif' ? 'm-pill-green' : 'm-pill-red' ?>"><?= $st === 'aktif' ? 'Aktif' : 'Nonaktif' ?></span>
            </div>

            <?php if ($bisaDikelola): ?>
                <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-top: 10px;">
                    <form method="post" action="admin-admin.php" style="display: inline;">
                        <input type="hidden" name="aksi_admin" value="ban">
                        <input type="hidden" name="admin_id" value="<?= $idA ?>">
                        <?php if ($st === 'aktif'): ?>
                            <button type="submit" name="mode" value="ban" class="m-btn m-btn-warning m-btn-sm" onclick="return confirm('Nonaktifkan admin ini?');">Ban</button>
                        <?php else: ?>
                            <button type="submit" name="mode" value="buka" class="m-btn m-btn-success m-btn-sm">Buka ban</button>
                        <?php endif; ?>
                    </form>
                    <form method="post" action="admin-admin.php" style="display: inline;">
                        <input type="hidden" name="aksi_admin" value="hapus">
                        <input type="hidden" name="admin_id" value="<?= $idA ?>">
                        <button type="submit" class="m-btn m-btn-danger-outline m-btn-sm" onclick="return confirm('Hapus akun admin ini permanen?');">Hapus</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
