<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_notif.php';
require_once __DIR__ . '/helper.php';

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'siswa') {
    header("Location: login.php");
    exit;
}

$UserID   = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'Siswa Skaju';
$kelasUser = $_SESSION['kelas'] ?? '';

$pesanKunjungan = '';
$jenisPesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_kunjungan'])) {
    $nama = trim($_POST['nama'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $tanggal = trim($_POST['tanggal'] ?? '');
    $keperluan = trim($_POST['keperluan'] ?? '');
    $catatan = null;

    if ($nama === '' || $kelas === '' || $tanggal === '' || $keperluan === '') {
        $pesanKunjungan = 'Semua data kunjungan harus diisi.';
        $jenisPesan = 'error';
    } elseif (strlen($nama) < 3) {
        $pesanKunjungan = 'Nama minimal 3 huruf.';
        $jenisPesan = 'error';
    } elseif ($tanggal < date('Y-m-d')) {
        $pesanKunjungan = 'Tanggal kunjungan tidak boleh sebelum hari ini.';
        $jenisPesan = 'error';
    } else {
        $statusKunjungan = 'Menunggu';
        $stmt = mysqli_prepare($conn, "INSERT INTO kunjungan (UserID, nama, kelas, tgl_rencana, keperluan, status, catatan) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "issssss", $UserID, $nama, $kelas, $tanggal, $keperluan, $statusKunjungan, $catatan);
            if (mysqli_stmt_execute($stmt)) {
                kirimNotifAdmin(
                    $conn,
                    'Pengajuan Kunjungan Baru',
                    $nama . ' (' . $kelas . ') mengajukan kunjungan pada ' . date('d M Y', strtotime($tanggal)) . '.',
                    'info',
                    '/perpustakaan/admin-kunjungan.php'
                );
                $pesanKunjungan = 'Pendaftaran kunjungan berhasil dikirim. Silakan menunggu persetujuan admin.';
                $jenisPesan = 'success';
            } else {
                $pesanKunjungan = 'Pendaftaran gagal disimpan.';
                $jenisPesan = 'error';
            }
            mysqli_stmt_close($stmt);
        } else {
            $pesanKunjungan = 'Gagal menyiapkan proses kunjungan.';
            $jenisPesan = 'error';
        }
    }
}

$dataKunjungan = [];
$stmt = mysqli_prepare($conn, "SELECT * FROM kunjungan WHERE UserID = ? ORDER BY KunjunganID DESC");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $UserID);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) while ($row = mysqli_fetch_assoc($res)) $dataKunjungan[] = $row;
    mysqli_stmt_close($stmt);
}

$menunggu = 0; $disetujui = 0; $ditolak = 0;
foreach ($dataKunjungan as $k) {
    $s = strtolower(trim($k['status'] ?? ''));
    if ($s === 'menunggu') $menunggu++;
    elseif ($s === 'disetujui') $disetujui++;
    elseif ($s === 'ditolak') $ditolak++;
}

$pageTitle = 'Kunjungan';
$activePage = 'beranda';
include 'header.php';
?>

<div class="m-page">
    <div class="m-back-row">
        <a href="index.php" class="m-btn m-btn-ghost m-btn-sm" style="padding-left: 0;">
            <i class="bi bi-arrow-left"></i>
            <span>Beranda</span>
        </a>
    </div>

    <div class="m-section-title" style="margin-top: 0;">Kunjungan Perpustakaan</div>

    <?php if ($pesanKunjungan !== ''): ?>
        <div class="m-alert <?= $jenisPesan === 'success' ? 'm-alert-success' : 'm-alert-error' ?>">
            <i class="bi <?= $jenisPesan === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i>
            <span><?= mAman($pesanKunjungan) ?></span>
        </div>
    <?php endif; ?>

    <div class="m-stats">
        <div class="m-stat">
            <div class="m-stat-number"><?= $menunggu ?></div>
            <div class="m-stat-label">Menunggu</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--success);"><?= $disetujui ?></div>
            <div class="m-stat-label">Disetujui</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--danger);"><?= $ditolak ?></div>
            <div class="m-stat-label">Ditolak</div>
        </div>
    </div>

    <details class="m-details" <?= $jenisPesan === 'error' ? 'open' : '' ?>>
        <summary>
            <span>Ajukan Kunjungan Baru</span>
            <i class="bi bi-plus-lg"></i>
        </summary>
        <div class="m-details-body">
            <form method="POST" action="">
                <div class="m-form-row-2">
                    <div class="m-form-group">
                        <label class="m-form-label" for="nama">Nama</label>
                        <input id="nama" type="text" name="nama" class="m-form-input" value="<?= mAman($username) ?>" required>
                    </div>
                    <div class="m-form-group">
                        <label class="m-form-label" for="kelas">Kelas</label>
                        <input id="kelas" type="text" name="kelas" class="m-form-input" value="<?= mAman($kelasUser) ?>" placeholder="XI - RPL 1" required>
                    </div>
                </div>
                <div class="m-form-group">
                    <label class="m-form-label" for="tanggal">Tanggal Rencana</label>
                    <input id="tanggal" type="date" name="tanggal" class="m-form-input" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="m-form-group">
                    <label class="m-form-label" for="keperluan">Keperluan</label>
                    <input id="keperluan" type="text" name="keperluan" class="m-form-input" placeholder="Contoh: Pinjam untuk tugas" required>
                </div>
                <button type="submit" name="kirim_kunjungan" value="1" class="m-btn m-btn-primary m-btn-block">
                    Kirim Pendaftaran
                </button>
            </form>
        </div>
    </details>

    <div class="m-section-title">Riwayat Kunjungan</div>
    <?php if (empty($dataKunjungan)): ?>
        <div class="m-empty">
            <div class="m-empty-icon"><i class="bi bi-calendar-event"></i></div>
            <div class="m-empty-text">Belum ada pengajuan kunjungan</div>
        </div>
    <?php else: ?>
        <?php foreach ($dataKunjungan as $k):
            $st = strtolower(trim($k['status'] ?? ''));
            $pc = match($st) {
                'disetujui' => 'm-pill-green',
                'ditolak' => 'm-pill-red',
                default => 'm-pill-orange'
            };
        ?>
        <div class="m-table-card">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 6px;">
                <div style="font-weight: 700; font-size: 14px;"><?= mAman($k['keperluan']) ?></div>
                <span class="m-pill <?= $pc ?>"><?= mAman($k['status']) ?></span>
            </div>
            <div class="m-table-row">
                <span class="m-table-label">Tanggal</span>
                <span class="m-table-value"><?= date('d M Y', strtotime($k['tgl_rencana'])) ?></span>
            </div>
            <div class="m-table-row">
                <span class="m-table-label">Nama / Kelas</span>
                <span class="m-table-value"><?= mAman($k['nama']) ?> (<?= mAman($k['kelas']) ?>)</span>
            </div>
            <?php if (!empty($k['catatan'])): ?>
            <div style="margin-top: 6px; padding-top: 6px; border-top: 1px solid var(--line); font-size: 12px; color: var(--muted);">
                <strong>Catatan Admin:</strong> <?= mAman($k['catatan']) ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
