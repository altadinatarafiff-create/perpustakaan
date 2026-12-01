<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_notif.php';
require_once __DIR__ . '/helper.php';

$roleAdmin = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $roleAdmin !== 'admin') {
    header("Location: login.php");
    exit;
}

/* Setujui / tolak kunjungan */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'kunjungan') {
    $kunjunganID = (int)($_POST['kunjungan_id'] ?? 0);
    $keputusan = $_POST['keputusan'] ?? '';
    $catatanBaru = trim($_POST['catatan'] ?? '');

    $filterStatus = $_POST['filter_status'] ?? 'semua';
    $filterQ = trim($_POST['filter_q'] ?? '');
    $filterTanggal = trim($_POST['filter_tanggal'] ?? '');

    $statusBaru = '';
    if ($keputusan === 'Setujui') {
        $statusBaru = 'Disetujui';
    } elseif ($keputusan === 'Tolak') {
        $statusBaru = 'Ditolak';
    }

    $hasil = 'gagal';

    if ($kunjunganID > 0 && $statusBaru !== '') {
        $stmtLama = $conn->prepare("SELECT UserID, nama, kelas, tgl_rencana, status, catatan FROM kunjungan WHERE KunjunganID = ? LIMIT 1");
        if ($stmtLama) {
            $stmtLama->bind_param("i", $kunjunganID);
            $stmtLama->execute();
            $kunjunganData = $stmtLama->get_result()->fetch_assoc();
            $stmtLama->close();

            if ($kunjunganData && $kunjunganData['status'] !== $statusBaru) {
                $catatanSimpan = $catatanBaru !== '' ? $catatanBaru : (string)($kunjunganData['catatan'] ?? '');

                $stmtU = $conn->prepare("UPDATE kunjungan SET status = ?, catatan = ? WHERE KunjunganID = ?");
                if ($stmtU) {
                    $stmtU->bind_param("ssi", $statusBaru, $catatanSimpan, $kunjunganID);
                    if ($stmtU->execute()) {
                        $tglTampil = date('d M Y', strtotime($kunjunganData['tgl_rencana']));
                        $userPemohon = (int)$kunjunganData['UserID'];

                        if ($statusBaru === 'Disetujui') {
                            $pesanNotif = 'Pengajuan kunjungan kelas kamu untuk tanggal ' . $tglTampil . ' telah disetujui. Silakan datang sesuai jadwal.';
                            if ($catatanSimpan !== '') {
                                $pesanNotif .= ' Catatan dari admin: ' . $catatanSimpan;
                            }
                            kirimNotifSiswa($conn, $userPemohon, 'Kunjungan Disetujui', $pesanNotif, 'sukses', '/perpustakaan/kunjungan-siswa.php');
                            $hasil = 'disetujui';
                        } else {
                            $pesanNotif = 'Mohon maaf, pengajuan kunjungan kelas kamu untuk tanggal ' . $tglTampil . ' belum dapat disetujui.';
                            if ($catatanSimpan !== '') {
                                $pesanNotif .= ' Catatan dari admin: ' . $catatanSimpan;
                            }
                            kirimNotifSiswa($conn, $userPemohon, 'Kunjungan Ditolak', $pesanNotif, 'bahaya', '/perpustakaan/kunjungan-siswa.php');
                            $hasil = 'ditolak';
                        }
                    }
                    $stmtU->close();
                }
            }
        }
    }

    $params = [];
    if ($filterStatus !== 'semua' && $filterStatus !== '') $params['status'] = $filterStatus;
    if ($filterQ !== '') $params['q'] = $filterQ;
    if ($filterTanggal !== '') $params['tanggal'] = $filterTanggal;
    $params['hasil'] = $hasil;

    header("Location: admin-kunjungan.php?" . http_build_query($params));
    exit;
}

/* Filter daftar kunjungan */
$statusFilter = $_GET['status'] ?? 'semua';
if (!in_array($statusFilter, ['semua', 'menunggu', 'disetujui', 'ditolak'], true)) {
    $statusFilter = 'semua';
}

$cariQ = trim($_GET['q'] ?? '');
$filterTanggal = trim($_GET['tanggal'] ?? '');
if ($filterTanggal !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterTanggal)) {
    $filterTanggal = '';
}

$where = [];
$params = [];
$types = '';

if ($statusFilter !== 'semua') {
    $where[] = "k.status = ?";
    $params[] = ucfirst($statusFilter);
    $types .= 's';
}
if ($cariQ !== '') {
    $where[] = "(k.nama LIKE ? OR k.kelas LIKE ? OR k.keperluan LIKE ?)";
    $like = '%' . $cariQ . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}
if ($filterTanggal !== '') {
    $where[] = "k.tgl_rencana = ?";
    $params[] = $filterTanggal;
    $types .= 's';
}

$sqlKunjungan = "SELECT k.*, u.nama AS nama_akun FROM kunjungan k JOIN user u ON k.UserID = u.UserID";
if (!empty($where)) {
    $sqlKunjungan .= " WHERE " . implode(" AND ", $where);
}
$sqlKunjungan .= " ORDER BY (k.status = 'Menunggu') DESC, k.tgl_rencana ASC, k.KunjunganID DESC";

$daftarKunjungan = [];
$stmtK = $conn->prepare($sqlKunjungan);
if ($stmtK) {
    if ($params) {
        $stmtK->bind_param($types, ...$params);
    }
    $stmtK->execute();
    $resK = $stmtK->get_result();
    while ($row = $resK->fetch_assoc()) {
        $daftarKunjungan[] = $row;
    }
    $stmtK->close();
}

/* Statistik kunjungan */
$statKunjungan = ['Menunggu' => 0, 'Disetujui' => 0, 'Ditolak' => 0];
$resStat = $conn->query("SELECT status, COUNT(*) AS c FROM kunjungan GROUP BY status");
if ($resStat) {
    while ($row = $resStat->fetch_assoc()) {
        if (isset($statKunjungan[$row['status']])) {
            $statKunjungan[$row['status']] = (int)$row['c'];
        }
    }
}
$totalKunjungan = array_sum($statKunjungan);
$kunjunganHariIni = 0;
$resHari = $conn->query("SELECT COUNT(*) AS c FROM kunjungan WHERE tgl_rencana = CURDATE()");
if ($resHari) {
    $kunjunganHariIni = (int)$resHari->fetch_assoc()['c'];
}

$hasilAksi = $_GET['hasil'] ?? '';
$pesanAksi = [
    'disetujui' => ['success', 'Kunjungan disetujui. Siswa sudah diberi notifikasi.'],
    'ditolak' => ['warning', 'Kunjungan ditolak. Siswa sudah diberi notifikasi.'],
    'gagal' => ['error', 'Kunjungan gagal diproses.'],
][$hasilAksi] ?? null;

function mKunjunganPill(string $status): string
{
    return match (strtolower($status)) {
        'menunggu' => 'm-pill-orange',
        'disetujui' => 'm-pill-green',
        'ditolak' => 'm-pill-red',
        default => 'm-pill-gray',
    };
}

$filterHidden = '<input type="hidden" name="filter_status" value="' . mAman($statusFilter) . '">'
    . '<input type="hidden" name="filter_q" value="' . mAman($cariQ) . '">'
    . '<input type="hidden" name="filter_tanggal" value="' . mAman($filterTanggal) . '">';

$pageTitle = 'Kunjungan Kelas';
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
        <span>Kunjungan Kelas</span>
        <span style="font-size: 12px; font-weight: 600; color: var(--muted);"><?= $totalKunjungan ?> pengajuan</span>
    </div>

    <?php if ($pesanAksi): ?>
        <div class="m-alert m-alert-<?= $pesanAksi[0] ?>">
            <i class="bi <?= $pesanAksi[0] === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i>
            <span><?= mAman($pesanAksi[1]) ?></span>
        </div>
    <?php endif; ?>

    <div class="m-stats">
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--accent-orange);"><?= $statKunjungan['Menunggu'] ?></div>
            <div class="m-stat-label">Menunggu</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--success);"><?= $statKunjungan['Disetujui'] ?></div>
            <div class="m-stat-label">Disetujui</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number"><?= $kunjunganHariIni ?></div>
            <div class="m-stat-label">Hari ini</div>
        </div>
    </div>

    <details class="m-details" <?= ($statusFilter !== 'semua' || $cariQ !== '' || $filterTanggal !== '') ? 'open' : '' ?>>
        <summary>
            <span><i class="bi bi-funnel"></i> Filter kunjungan</span>
            <i class="bi bi-chevron-down"></i>
        </summary>
        <div class="m-details-body">
            <form method="get" action="admin-kunjungan.php">
                <div class="m-form-group">
                    <label class="m-form-label" for="fstatus">Status</label>
                    <select id="fstatus" name="status" class="m-form-input">
                        <option value="semua" <?= $statusFilter === 'semua' ? 'selected' : '' ?>>Semua status</option>
                        <option value="menunggu" <?= $statusFilter === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                        <option value="disetujui" <?= $statusFilter === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                        <option value="ditolak" <?= $statusFilter === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                    </select>
                </div>
                <div class="m-form-group">
                    <label class="m-form-label" for="fq">Cari</label>
                    <input id="fq" type="search" name="q" class="m-form-input" value="<?= mAman($cariQ) ?>" placeholder="Nama, kelas, atau keperluan">
                </div>
                <div class="m-form-group">
                    <label class="m-form-label" for="ftgl">Tanggal rencana</label>
                    <input id="ftgl" type="date" name="tanggal" class="m-form-input" value="<?= mAman($filterTanggal) ?>">
                </div>
                <button type="submit" class="m-btn m-btn-primary m-btn-sm m-btn-block">Terapkan filter</button>
            </form>
        </div>
    </details>

    <?php if (empty($daftarKunjungan)): ?>
        <div class="m-empty">
            <div class="m-empty-icon"><i class="bi bi-calendar-event"></i></div>
            <div class="m-empty-text">Tidak ada kunjungan yang cocok dengan filter.</div>
        </div>
    <?php else: ?>
        <?php foreach ($daftarKunjungan as $k):
            $st = (string)($k['status'] ?? '');
            $tgl = !empty($k['tgl_rencana']) ? date('d M Y', strtotime($k['tgl_rencana'])) : '-';
        ?>
        <div class="m-card" style="margin-bottom: 10px;">
            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 10px;">
                <div style="min-width: 0;">
                    <div style="font-weight: 800; font-size: 14.5px; line-height: 1.3; overflow-wrap: anywhere;"><?= mAman($k['nama']) ?></div>
                    <div style="font-size: 12px; color: var(--muted); margin-top: 2px;"><?= mAman($k['kelas']) ?> &middot; <?= mAman($tgl) ?></div>
                </div>
                <span class="m-pill <?= mKunjunganPill($st) ?>"><?= mAman($st !== '' ? $st : '-') ?></span>
            </div>

            <div style="font-size: 12.5px; margin-top: 8px; overflow-wrap: anywhere;">
                <i class="bi bi-journal-text" style="color: var(--muted);"></i>
                <?= mAman($k['keperluan'] ?? '-') ?>
            </div>

            <?php if (!empty($k['catatan'])): ?>
                <div style="font-size: 12px; color: var(--muted); margin-top: 6px; overflow-wrap: anywhere;">
                    <i class="bi bi-chat-left-text"></i> <?= mAman($k['catatan']) ?>
                </div>
            <?php endif; ?>

            <?php if (strtolower($st) === 'menunggu'): ?>
                <form method="post" action="admin-kunjungan.php" style="margin-top: 10px;">
                    <?= $filterHidden ?>
                    <input type="hidden" name="action" value="kunjungan">
                    <input type="hidden" name="kunjungan_id" value="<?= (int)$k['KunjunganID'] ?>">
                    <div class="m-form-group" style="margin-bottom: 8px;">
                        <label class="m-form-label" for="catatan<?= (int)$k['KunjunganID'] ?>">Catatan (opsional)</label>
                        <input id="catatan<?= (int)$k['KunjunganID'] ?>" type="text" name="catatan" class="m-form-input" placeholder="Contoh: datang pukul 09.00">
                    </div>
                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <button type="submit" name="keputusan" value="Setujui" class="m-btn m-btn-success m-btn-sm">Setujui</button>
                        <button type="submit" name="keputusan" value="Tolak" class="m-btn m-btn-warning m-btn-sm" onclick="return confirm('Tolak pengajuan kunjungan ini?');">Tolak</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
