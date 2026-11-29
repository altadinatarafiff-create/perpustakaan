<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/helper.php';

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);

$sqlLeaderboard = "
    SELECT
        u.UserID,
        u.nama,
        u.kelas,
        COALESCE(u.poin, 0) AS total_poin,
        COUNT(CASE WHEN p.status_peminjaman = 'kembali' THEN 1 END) AS total_baca
    FROM user u
    LEFT JOIN peminjaman p ON u.UserID = p.UserID
    WHERE LOWER(u.role) = 'siswa'
    GROUP BY u.UserID, u.nama, u.kelas, u.poin
    ORDER BY total_poin DESC, total_baca DESC, u.nama ASC
";

$resLeaderboard = mysqli_query($conn, $sqlLeaderboard);
$semuaSiswa = [];
if ($resLeaderboard) {
    while ($row = mysqli_fetch_assoc($resLeaderboard)) {
        $semuaSiswa[] = $row;
    }
}

$posisiSaya = '-';
$poinSaya = 0;
$bacaSaya = 0;
if ($role === 'siswa') {
    foreach ($semuaSiswa as $idx => $s) {
        if ((int)$s['UserID'] === $userID) {
            $posisiSaya = $idx + 1;
            $poinSaya = (int)$s['total_poin'];
            $bacaSaya = (int)$s['total_baca'];
            break;
        }
    }
}

$top1 = $semuaSiswa[0] ?? null;
$top2 = $semuaSiswa[1] ?? null;
$top3 = $semuaSiswa[2] ?? null;

$pageTitle = 'Leaderboard';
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

    <div class="m-section-title" style="margin-top: 0;">Leaderboard Literasi</div>

    <?php if ($role === 'siswa'): ?>
    <div class="m-welcome" style="padding: 14px 18px;">
        <div class="m-welcome-eyebrow">Peringkat Kamu</div>
        <div class="m-welcome-name">#<?= $posisiSaya ?> &middot; <?= $poinSaya ?> Poin</div>
        <div class="m-welcome-desc"><?= $bacaSaya ?> buku selesai dibaca</div>
    </div>
    <?php endif; ?>

    <!-- PODIUM TOP 3 -->
    <?php if ($top1): ?>
    <div class="m-podium">
        <div class="m-podium-item m-podium-2">
            <?php if ($top2): ?>
            <div class="m-podium-bar">
                <div class="m-podium-rank">#2</div>
                <div class="m-podium-name"><?= mAman($top2['nama']) ?></div>
                <div class="m-podium-score"><?= (int)$top2['total_poin'] ?> pts</div>
            </div>
            <?php endif; ?>
        </div>

        <div class="m-podium-item m-podium-1">
            <div class="m-podium-bar">
                <div class="m-podium-rank">#1</div>
                <div class="m-podium-name"><?= mAman($top1['nama']) ?></div>
                <div class="m-podium-score"><?= (int)$top1['total_poin'] ?> pts</div>
            </div>
        </div>

        <div class="m-podium-item m-podium-3">
            <?php if ($top3): ?>
            <div class="m-podium-bar">
                <div class="m-podium-rank">#3</div>
                <div class="m-podium-name"><?= mAman($top3['nama']) ?></div>
                <div class="m-podium-score"><?= (int)$top3['total_poin'] ?> pts</div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- SEARCH -->
    <div class="m-search">
        <i class="bi bi-search m-search-icon"></i>
        <input type="text" id="lbSearch" class="m-search-input" placeholder="Cari nama atau kelas...">
    </div>

    <!-- LIST -->
    <div class="m-card" id="lbList">
        <?php foreach ($semuaSiswa as $i => $s):
            $isMe = ($role === 'siswa' && (int)$s['UserID'] === $userID);
        ?>
        <div class="m-list-item lb-row" data-search="<?= mAman(strtolower($s['nama'] . ' ' . $s['kelas'])) ?>" <?= $isMe ? 'style="background: var(--primary-light); margin: 0 -14px; padding: 10px 14px;"' : '' ?>>
            <div style="width: 28px; font-weight: 800; font-size: 13px; color: <?= $i < 3 ? 'var(--gold)' : 'var(--muted)' ?>; text-align: center; flex-shrink: 0;">
                #<?= $i + 1 ?>
            </div>
            <div class="m-list-content">
                <div class="m-list-title"><?= mAman($s['nama']) ?><?= $isMe ? ' (Kamu)' : '' ?></div>
                <div class="m-list-sub"><?= mAman($s['kelas']) ?> &middot; <?= (int)$s['total_baca'] ?> buku</div>
            </div>
            <span class="m-pill <?= $i === 0 ? 'm-pill-gold' : 'm-pill-blue' ?>"><?= (int)$s['total_poin'] ?> pts</span>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
document.getElementById('lbSearch').addEventListener('input', function() {
    var q = this.value.toLowerCase().trim();
    document.querySelectorAll('.lb-row').forEach(function(row) {
        row.style.display = (!q || (row.dataset.search || '').includes(q)) ? '' : 'none';
    });
});
</script>

<?php include 'footer.php'; ?>
