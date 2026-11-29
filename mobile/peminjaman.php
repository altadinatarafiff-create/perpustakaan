<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/helper.php';

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'siswa') {
    header("Location: login.php"); exit;
}

$UserID = (int)($_SESSION['UserID'] ?? 0);

$flashPerpanjangan = $_SESSION['flash_perpanjangan'] ?? null;
unset($_SESSION['flash_perpanjangan']);
$flashPengembalian = $_SESSION['flash_pengembalian'] ?? null;
unset($_SESSION['flash_pengembalian']);

// Ambil data peminjaman + cover buku + status ajuan kembali & perpanjang
$daftarPeminjaman = [];
$stmt = mysqli_prepare($conn,
    "SELECT p.PeminjamanID, p.BukuID, b.judul, b.penulis, b.cover_path, b.cover_mime, b.cover_updated,
        p.tgl_pinjam, p.tgl_jatuh_tempo, p.status_peminjaman,
        (SELECT COUNT(*) FROM permintaan_pengembalian rp WHERE rp.PeminjamanID = p.PeminjamanID AND rp.status = 'pending') AS ajuan_kembali,
        (SELECT COUNT(*) FROM permintaan_perpanjangan pp WHERE pp.PeminjamanID = p.PeminjamanID AND pp.status = 'pending') AS ajuan_perpanjang
     FROM peminjaman p
     JOIN buku b ON p.BukuID = b.BukuID
     WHERE p.UserID = ?
     ORDER BY p.PeminjamanID DESC"
);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $UserID);
    mysqli_stmt_execute($stmt);
    $r = mysqli_stmt_get_result($stmt);
    if ($r) while ($row = mysqli_fetch_assoc($r)) $daftarPeminjaman[] = $row;
    mysqli_stmt_close($stmt);
}

$totalAktif = 0; $totalSelesai = 0; $totalPending = 0;
foreach ($daftarPeminjaman as $p) {
    $s = strtolower($p['status_peminjaman']);
    if ($s === 'dipinjam') $totalAktif++;
    elseif ($s === 'kembali') $totalSelesai++;
    elseif ($s === 'pending') $totalPending++;
}

$pageTitle = 'Peminjaman';
$activePage = 'peminjaman';
include 'header.php';
?>

<div class="m-page">
    <div class="m-section-title" style="margin-top: 2px;">Peminjaman Saya</div>

    <?php if ($flashPerpanjangan): ?>
        <div class="m-alert <?= !empty($flashPerpanjangan['berhasil']) ? 'm-alert-success' : 'm-alert-error' ?>">
            <i class="bi <?= !empty($flashPerpanjangan['berhasil']) ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i>
            <span><?= mAman($flashPerpanjangan['pesan'] ?? '') ?></span>
        </div>
    <?php endif; ?>

    <?php if ($flashPengembalian): ?>
        <div class="m-alert <?= !empty($flashPengembalian['berhasil']) ? 'm-alert-success' : 'm-alert-error' ?>">
            <i class="bi <?= !empty($flashPengembalian['berhasil']) ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i>
            <span><?= mAman($flashPengembalian['pesan'] ?? '') ?></span>
        </div>
    <?php endif; ?>

    <!-- RINGKASAN -->
    <div class="m-stats">
        <div class="m-stat">
            <div class="m-stat-number"><?= $totalAktif ?></div>
            <div class="m-stat-label">Aktif</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number"><?= $totalPending ?></div>
            <div class="m-stat-label">Pending</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number"><?= $totalSelesai ?></div>
            <div class="m-stat-label">Selesai</div>
        </div>
    </div>

    <!-- FILTER -->
    <div class="m-chips">
        <button type="button" class="m-chip active" data-filter="semua">Semua</button>
        <button type="button" class="m-chip" data-filter="dipinjam">Aktif</button>
        <button type="button" class="m-chip" data-filter="pending">Pending</button>
        <button type="button" class="m-chip" data-filter="kembali">Selesai</button>
    </div>

    <!-- DAFTAR PEMINJAMAN -->
    <?php if (empty($daftarPeminjaman)): ?>
        <div class="m-empty">
            <div class="m-empty-icon"><i class="bi bi-journal-text"></i></div>
            <div class="m-empty-text">Belum ada peminjaman</div>
            <a href="katalog.php" class="m-btn m-btn-primary m-btn-sm" style="margin-top: 12px;">Jelajahi Katalog</a>
        </div>
    <?php else: ?>
        <div id="peminjamanList">
        <?php foreach ($daftarPeminjaman as $p):
            $status = strtolower($p['status_peminjaman']);
            $pillClass = match($status) {
                'dipinjam' => 'm-pill-blue',
                'kembali' => 'm-pill-green',
                'pending' => 'm-pill-orange',
                'ditolak' => 'm-pill-red',
                'hilang' => 'm-pill-red',
                default => 'm-pill-gray'
            };
            $isOverdue = $status === 'dipinjam' && strtotime($p['tgl_jatuh_tempo']) < strtotime(date('Y-m-d'));
            $ajuanKembali = (int)($p['ajuan_kembali'] ?? 0) > 0;
            $ajuanPerpanjang = (int)($p['ajuan_perpanjang'] ?? 0) > 0;
        ?>
        <div class="m-table-card" data-status="<?= mAman($status) ?>">
            <div style="display: flex; gap: 12px; align-items: flex-start; margin-bottom: 10px;">
                <a href="detail-buku.php?id=<?= (int)$p['BukuID'] ?>">
                    <img src="<?= mAman(mCoverUrl($p)) ?>" alt="Cover <?= mAman($p['judul']) ?>" class="m-thumb" loading="lazy" onerror="this.onerror=null;this.src='<?= mAman(mCoverFallback()) ?>'">
                </a>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 6px; margin-bottom: 4px;">
                        <a href="detail-buku.php?id=<?= (int)$p['BukuID'] ?>" style="font-weight: 700; font-size: 14px; line-height: 1.3; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                            <?= mAman($p['judul']) ?>
                        </a>
                        <span class="m-pill <?= $pillClass ?>" style="flex-shrink: 0;">
                            <?= ucfirst($status) ?>
                        </span>
                    </div>
                    <div style="font-size: 11.5px; color: var(--muted); margin-bottom: 6px;"><?= mAman($p['penulis']) ?></div>
                    <div style="font-size: 12px; color: var(--muted); display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
                        <span>Pinjam: <?= date('d M Y', strtotime($p['tgl_pinjam'])) ?></span>
                        <span>&middot;</span>
                        <span <?= $isOverdue ? 'style="color: var(--danger); font-weight: 700;"' : '' ?>>
                            Tempo: <?= date('d M Y', strtotime($p['tgl_jatuh_tempo'])) ?>
                        </span>
                        <?php if ($isOverdue): ?>
                            <span class="m-pill m-pill-red">Terlambat</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if ($status === 'dipinjam'): ?>
            <div style="display: flex; gap: 8px; padding-top: 10px; border-top: 1px solid var(--line);">
                <form method="POST" action="../minta-pengembalian.php" style="flex: 1;">
                    <input type="hidden" name="peminjaman_id" value="<?= (int)$p['PeminjamanID'] ?>">
                    <input type="hidden" name="redirect" value="mobile">
                    <?php if ($ajuanKembali): ?>
                        <button type="button" class="m-btn m-btn-outline m-btn-block m-btn-sm" disabled>Ajuan Kembali</button>
                    <?php else: ?>
                        <button type="submit" class="m-btn m-btn-outline m-btn-block m-btn-sm">Kembalikan</button>
                    <?php endif; ?>
                </form>

                <form method="POST" action="../minta-perpanjangan.php" style="flex: 1; display: flex; gap: 4px;">
                    <input type="hidden" name="peminjaman_id" value="<?= (int)$p['PeminjamanID'] ?>">
                    <input type="hidden" name="redirect" value="mobile">
                    <?php if ($ajuanPerpanjang): ?>
                        <button type="button" class="m-btn m-btn-primary m-btn-block m-btn-sm" disabled>Ajuan Perpanjang</button>
                    <?php else: ?>
                        <select name="durasi_hari" class="m-select-sm" aria-label="Durasi perpanjangan">
                            <option value="3" selected>+3 hr</option>
                            <option value="1">+1 hr</option>
                            <option value="2">+2 hr</option>
                            <option value="5">+5 hr</option>
                        </select>
                        <button type="submit" class="m-btn m-btn-primary m-btn-sm" style="flex: 1;">Perpanjang</button>
                    <?php endif; ?>
                </form>
            </div>
            <?php endif; ?>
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
        var filter = chip.dataset.filter;
        document.querySelectorAll('#peminjamanList .m-table-card').forEach(function(card) {
            card.style.display = (filter === 'semua' || card.dataset.status === filter) ? '' : 'none';
        });
    });
});
</script>

<?php include 'footer.php'; ?>
