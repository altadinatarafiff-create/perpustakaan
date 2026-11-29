<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../pilihan_helper.php';
require_once __DIR__ . '/helper.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

$cfg = [
    'eyebrow' => 'Pilihan pustakawan',
    'title' => 'Bukan sekadar membaca, tetapi menemukan wawasan baru.',
    'description' => 'Temukan rekomendasi buku pilihan yang dapat membantu kegiatan belajar dan menambah pengetahuan.'
];
$rC = @mysqli_query($conn, "SELECT eyebrow, title, description FROM pilihan_config WHERE id = 1 LIMIT 1");
if ($rC && ($c = mysqli_fetch_assoc($rC))) {
    if (!empty($c['eyebrow'])) $cfg['eyebrow'] = $c['eyebrow'];
    if (!empty($c['title'])) $cfg['title'] = $c['title'];
    if (!empty($c['description'])) $cfg['description'] = $c['description'];
}
if ($rC) mysqli_free_result($rC);

$picks = pilihan_pustakawan($conn, 3);

$pageTitle = 'Pilihan Pustakawan';
$activePage = 'katalog';
include 'header.php';
?>

<div class="m-page">
    <div class="m-back-row">
        <a href="index.php" class="m-btn m-btn-ghost m-btn-sm" style="padding-left: 0;">
            <i class="bi bi-arrow-left"></i>
            <span>Beranda</span>
        </a>
        <a href="katalog.php" class="m-section-link">Semua Katalog &rarr;</a>
    </div>

    <div class="m-welcome">
        <div class="m-welcome-eyebrow"><?= mAman($cfg['eyebrow']) ?></div>
        <div class="m-welcome-name"><?= mAman($cfg['title']) ?></div>
        <div class="m-welcome-desc"><?= mAman($cfg['description']) ?></div>
    </div>

    <?php if (empty($picks)): ?>
        <div class="m-empty">
            <div class="m-empty-icon"><i class="bi bi-bookmark-star"></i></div>
            <div class="m-empty-text">Belum ada buku pilihan saat ini.</div>
        </div>
    <?php else: ?>
        <?php foreach ($picks as $p):
            $ratingText = pilihan_teks_rating($p['rata'], $p['total_ulasan']);
            $labelSumber = pilihan_label_sumber($p['sumber'] ?? 'manual');
        ?>
        <a href="detail-buku.php?id=<?= (int)$p['BukuID'] ?>" class="m-card" style="display: flex; gap: 14px; align-items: flex-start;">
            <img src="<?= mAman(mCoverUrl($p)) ?>" alt="Cover <?= mAman($p['judul']) ?>" class="m-thumb" style="width: 72px; height: 106px;" onerror="this.onerror=null;this.src='<?= mAman(mCoverFallback()) ?>'">
            <div style="flex: 1; min-width: 0;">
                <span class="m-pill m-pill-blue" style="margin-bottom: 6px;"><?= mAman($labelSumber) ?></span>
                <div style="font-family: var(--font-display); font-weight: 800; font-size: 15px; line-height: 1.3; margin-bottom: 3px;">
                    <?= mAman($p['judul']) ?>
                </div>
                <div style="font-size: 12px; color: var(--muted); margin-bottom: 8px;"><?= mAman($p['penulis']) ?></div>
                <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                    <span class="m-pill m-pill-gold">
                        <i class="bi bi-star-fill" style="font-size: 10px;"></i>
                        <?= mAman($ratingText) ?>
                    </span>
                    <span class="m-pill <?= (int)$p['stok'] > 0 ? 'm-pill-green' : 'm-pill-red' ?>">
                        <?= (int)$p['stok'] > 0 ? 'Stok ' . (int)$p['stok'] : 'Habis' ?>
                    </span>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
