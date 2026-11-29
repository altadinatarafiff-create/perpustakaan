<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/helper.php';

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'siswa') {
    header("Location: login.php");
    exit;
}

$UserID = (int)($_SESSION['UserID'] ?? 0);

$dataRiwayat = [];
$stmt = mysqli_prepare($conn,
    "SELECT p.PeminjamanID, p.BukuID, b.judul, b.penulis, b.cover_path, b.cover_mime, b.cover_updated,
        p.tgl_pinjam, p.tgl_jatuh_tempo, p.tgl_kembali, p.status_peminjaman
     FROM peminjaman p
     LEFT JOIN buku b ON p.BukuID = b.BukuID
     WHERE p.UserID = ?
     ORDER BY p.PeminjamanID DESC"
);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $UserID);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $dataRiwayat[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
}

$totalRiwayat = count($dataRiwayat);
$totalKembali = 0;
$totalDipinjam = 0;
foreach ($dataRiwayat as $item) {
    $st = strtolower(trim($item['status_peminjaman'] ?? ''));
    if ($st === 'kembali' || $st === 'dikembalikan') $totalKembali++;
    elseif ($st === 'dipinjam') $totalDipinjam++;
}

$pageTitle = 'Riwayat Peminjaman';
$activePage = 'peminjaman';
include 'header.php';
?>

<div class="m-page">
    <div class="m-back-row">
        <a href="peminjaman.php" class="m-btn m-btn-ghost m-btn-sm" style="padding-left: 0;">
            <i class="bi bi-arrow-left"></i>
            <span>Peminjaman</span>
        </a>
        <a href="katalog.php" class="m-section-link">Cari Buku &rarr;</a>
    </div>

    <div class="m-section-title" style="margin-top: 0;">Riwayat Peminjaman</div>

    <div class="m-stats">
        <div class="m-stat">
            <div class="m-stat-number"><?= $totalRiwayat ?></div>
            <div class="m-stat-label">Total</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number"><?= $totalDipinjam ?></div>
            <div class="m-stat-label">Dipinjam</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number"><?= $totalKembali ?></div>
            <div class="m-stat-label">Selesai</div>
        </div>
    </div>

    <div class="m-chips">
        <button type="button" class="m-chip active" data-filter="semua">Semua</button>
        <button type="button" class="m-chip" data-filter="kembali">Kembali</button>
        <button type="button" class="m-chip" data-filter="dipinjam">Dipinjam</button>
        <button type="button" class="m-chip" data-filter="ditolak">Ditolak</button>
        <button type="button" class="m-chip" data-filter="hilang">Hilang</button>
    </div>

    <?php if (empty($dataRiwayat)): ?>
        <div class="m-empty">
            <div class="m-empty-icon"><i class="bi bi-clock-history"></i></div>
            <div class="m-empty-text">Belum ada riwayat peminjaman</div>
        </div>
    <?php else: ?>
        <div id="riwayatList">
        <?php foreach ($dataRiwayat as $r):
            $st = strtolower(trim($r['status_peminjaman'] ?? ''));
            $pillClass = match($st) {
                'dipinjam' => 'm-pill-blue',
                'kembali', 'dikembalikan' => 'm-pill-green',
                'pending', 'menunggu' => 'm-pill-orange',
                'ditolak', 'hilang' => 'm-pill-red',
                default => 'm-pill-gray'
            };
        ?>
        <div class="m-table-card" data-status="<?= mAman($st) ?>">
            <div style="display: flex; gap: 12px; align-items: flex-start;">
                <a href="detail-buku.php?id=<?= (int)$r['BukuID'] ?>">
                    <img src="<?= mAman(mCoverUrl($r)) ?>" alt="Cover <?= mAman($r['judul'] ?? 'Buku') ?>" class="m-thumb" loading="lazy" onerror="this.onerror=null;this.src='<?= mAman(mCoverFallback()) ?>'">
                </a>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 6px; margin-bottom: 4px;">
                        <a href="detail-buku.php?id=<?= (int)$r['BukuID'] ?>" style="font-weight: 700; font-size: 13.5px; line-height: 1.3;">
                            <?= mAman($r['judul'] ?? 'Buku dihapus') ?>
                        </a>
                        <span class="m-pill <?= $pillClass ?>" style="flex-shrink: 0;">
                            <?= ucfirst($st) ?>
                        </span>
                    </div>
                    <div style="font-size: 11.5px; color: var(--muted); margin-bottom: 6px;">
                        TRX-<?= str_pad((string)$r['PeminjamanID'], 4, '0', STR_PAD_LEFT) ?>
                        <?php if (!empty($r['penulis'])): ?>&middot; <?= mAman($r['penulis']) ?><?php endif; ?>
                    </div>
                    <div style="font-size: 12px; color: var(--muted); display: flex; flex-wrap: wrap; gap: 6px;">
                        <span>Pinjam: <?= date('d M Y', strtotime($r['tgl_pinjam'])) ?></span>
                        <?php if (!empty($r['tgl_kembali'])): ?>
                            <span>&middot; Kembali: <?= date('d M Y', strtotime($r['tgl_kembali'])) ?></span>
                        <?php else: ?>
                            <span>&middot; Tempo: <?= date('d M Y', strtotime($r['tgl_jatuh_tempo'])) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
document.querySelectorAll('.m-chips .m-chip').forEach(function(chip) {
    chip.addEventListener('click', function() {
        document.querySelectorAll('.m-chips .m-chip').forEach(function(c){ c.classList.remove('active'); });
        chip.classList.add('active');
        var f = chip.dataset.filter;
        document.querySelectorAll('#riwayatList .m-table-card').forEach(function(card) {
            card.style.display = (f === 'semua' || card.dataset.status === f) ? '' : 'none';
        });
    });
});
</script>

<?php include 'footer.php'; ?>
