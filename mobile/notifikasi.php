<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_notif.php';
require_once __DIR__ . '/helper.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php"); exit;
}

$UserID = (int)($_SESSION['UserID'] ?? 0);
$role   = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');
$targetID = ($role === 'admin') ? 0 : $UserID;

if (isset($_GET['baca_semua'])) {
    mysqli_query($conn, "UPDATE notifikasi SET dibaca = 1 WHERE UserID = $targetID AND dibaca = 0");
    header("Location: notifikasi.php");
    exit;
}

if (isset($_GET['baca_id'])) {
    $bacaID = (int)$_GET['baca_id'];
    if ($bacaID > 0) {
        mysqli_query($conn, "UPDATE notifikasi SET dibaca = 1 WHERE NotifikasiID = $bacaID AND UserID = $targetID");
    }
    header("Location: notifikasi.php");
    exit;
}

$notifs = [];
$stmt = mysqli_prepare($conn, "SELECT * FROM notifikasi WHERE UserID = ? ORDER BY NotifikasiID DESC LIMIT 50");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $targetID);
    mysqli_stmt_execute($stmt);
    $r = mysqli_stmt_get_result($stmt);
    if ($r) while ($row = mysqli_fetch_assoc($r)) $notifs[] = $row;
    mysqli_stmt_close($stmt);
}

$pageTitle = 'Notifikasi';
$activePage = '';
include 'header.php';
?>

<div class="m-page">
    <div class="m-section-title" style="margin-top: 2px;">
        <span>Notifikasi</span>
        <?php if (!empty($notifs)): ?>
            <a href="?baca_semua=1" class="m-section-link">Tandai Semua Dibaca</a>
        <?php endif; ?>
    </div>

    <?php include __DIR__ . '/../push-aktifkan.php'; ?>

    <?php if (empty($notifs)): ?>
        <div class="m-empty">
            <div class="m-empty-icon"><i class="bi bi-inbox"></i></div>
            <div class="m-empty-text">Belum ada notifikasi</div>
        </div>
    <?php else: ?>
        <?php foreach ($notifs as $n):
            $tipe = strtolower($n['tipe'] ?? 'info');
            $isUnread = !(int)$n['dibaca'];
            if ($tipe === 'success' || $tipe === 'sukses') {
                $iconColor = 'var(--success)';
                $iconClass = 'bi-check-circle';
            } elseif ($tipe === 'warning' || $tipe === 'peringatan' || $tipe === 'error' || $tipe === 'gagal' || $tipe === 'bahaya') {
                $iconColor = ($tipe === 'error' || $tipe === 'gagal' || $tipe === 'bahaya') ? 'var(--danger)' : 'var(--accent-orange)';
                $iconClass = 'bi-exclamation-circle';
            } else {
                $iconColor = 'var(--primary)';
                $iconClass = 'bi-info-circle';
            }
        ?>
        <div class="m-card" style="<?= $isUnread ? 'border-left: 3px solid var(--primary);' : '' ?>">
            <div style="display: flex; gap: 10px; align-items: flex-start;">
                <div style="width: 34px; height: 34px; border-radius: 8px; background: rgba(37,99,235,0.08); color: <?= $iconColor ?>; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 16px;">
                    <i class="bi <?= $iconClass ?>"></i>
                </div>
                <div style="flex: 1; min-width: 0;">
                    <div style="font-weight: 700; font-size: 13px; margin-bottom: 2px;"><?= mAman($n['judul']) ?></div>
                    <div style="font-size: 12.5px; color: var(--muted); line-height: 1.45;"><?= mAman($n['pesan']) ?></div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 6px;">
                        <span style="font-size: 11px; color: var(--muted);">
                            <?= !empty($n['created_at']) ? date('d M Y, H:i', strtotime($n['created_at'])) : '' ?>
                        </span>
                        <?php if ($isUnread): ?>
                            <a href="?baca_id=<?= (int)$n['NotifikasiID'] ?>" style="font-size: 11.5px; font-weight: 700; color: var(--primary);">Tandai dibaca</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php if (!empty($n['link'])): ?>
                <a href="<?= mAman(skaju_link_lokal($n['link'], 'notifikasi.php')) ?>" class="m-btn m-btn-outline m-btn-sm m-btn-block" style="margin-top: 10px;">Lihat Detail &rarr;</a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
