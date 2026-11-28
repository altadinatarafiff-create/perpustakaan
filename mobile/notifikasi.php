<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_notif.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php"); exit;
}

$UserID = (int)($_SESSION['UserID'] ?? 0);
$role   = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');

// Tandai semua dibaca jika diminta
if (isset($_GET['baca_semua'])) {
    mysqli_query($conn, "UPDATE notifikasi SET dibaca = 1 WHERE UserID = $UserID AND dibaca = 0");
    header("Location: notifikasi.php");
    exit;
}

// Ambil notifikasi
$notifs = [];
$r = mysqli_query($conn, "SELECT * FROM notifikasi WHERE UserID = $UserID ORDER BY NotifikasiID DESC LIMIT 50");
if ($r) while ($row = mysqli_fetch_assoc($r)) $notifs[] = $row;

$pageTitle = 'Notifikasi';
$activePage = '';
include 'header.php';
?>

<div class="m-page">
    <div class="m-section-title m-animate">
        🔔 Notifikasi
        <?php if (!empty($notifs)): ?>
            <a href="?baca_semua=1" class="m-section-link">Tandai Semua Dibaca</a>
        <?php endif; ?>
    </div>

    <?php if (empty($notifs)): ?>
        <div class="m-empty m-animate m-animate-delay-1">
            <div class="m-empty-icon">🔕</div>
            <div class="m-empty-text">Belum ada notifikasi</div>
        </div>
    <?php else: ?>
        <?php foreach ($notifs as $i => $n):
            $tipe = $n['tipe'] ?? 'info';
            $iconColor = match($tipe) {
                'success','sukses' => 'var(--success)',
                'warning','peringatan' => 'var(--accent-orange)',
                'error','gagal' => 'var(--danger)',
                default => 'var(--primary)'
            };
        ?>
        <div class="m-card m-animate" style="animation-delay: <?= $i * 0.03 ?>s; <?= !(int)$n['dibaca'] ? 'border-left: 3px solid var(--primary);' : '' ?>">
            <div style="display: flex; gap: 10px; align-items: start;">
                <div style="width: 32px; height: 32px; border-radius: 8px; background: <?= $iconColor ?>20; color: <?= $iconColor ?>; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/></svg>
                </div>
                <div style="flex: 1; min-width: 0;">
                    <div style="font-weight: 700; font-size: 13px; margin-bottom: 2px;"><?= mAman($n['judul']) ?></div>
                    <div style="font-size: 12px; color: var(--muted); line-height: 1.4;"><?= mAman($n['pesan']) ?></div>
                    <div style="font-size: 10px; color: var(--muted); margin-top: 4px;">
                        <?= date('d M Y, H:i', strtotime($n['created_at'])) ?>
                    </div>
                </div>
            </div>
            <?php if (!empty($n['link'])): ?>
                <a href="<?= mAman($n['link']) ?>" class="m-btn m-btn-outline m-btn-sm m-btn-block" style="margin-top: 10px;">Lihat Detail →</a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
