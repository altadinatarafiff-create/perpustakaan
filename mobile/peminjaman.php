<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'siswa') {
    header("Location: login.php"); exit;
}

$UserID = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'Siswa';

// Ambil data peminjaman
$daftarPeminjaman = [];
$stmt = mysqli_prepare($conn,
    "SELECT p.PeminjamanID, p.BukuID, b.judul, p.tgl_pinjam, p.tgl_jatuh_tempo, p.status_peminjaman,
        (SELECT COUNT(*) FROM permintaan_pengembalian rp WHERE rp.PeminjamanID = p.PeminjamanID AND rp.status = 'pending') AS ajuan_kembali
     FROM peminjaman p JOIN buku b ON p.BukuID = b.BukuID WHERE p.UserID = ? ORDER BY p.PeminjamanID DESC"
);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $UserID);
    mysqli_stmt_execute($stmt);
    $r = mysqli_stmt_get_result($stmt);
    if ($r) while ($row = mysqli_fetch_assoc($r)) $daftarPeminjaman[] = $row;
    mysqli_stmt_close($stmt);
}

// Hitung ringkasan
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
    <div class="m-section-title m-animate">📋 Peminjaman Saya</div>

    <!-- RINGKASAN -->
    <div class="m-stats m-animate m-animate-delay-1">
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
    <div class="m-chips m-animate m-animate-delay-1">
        <button class="m-chip active" data-filter="semua">Semua</button>
        <button class="m-chip" data-filter="dipinjam">Aktif</button>
        <button class="m-chip" data-filter="pending">Pending</button>
        <button class="m-chip" data-filter="kembali">Selesai</button>
    </div>

    <!-- DAFTAR PEMINJAMAN -->
    <?php if (empty($daftarPeminjaman)): ?>
        <div class="m-empty m-animate m-animate-delay-2">
            <div class="m-empty-icon">📚</div>
            <div class="m-empty-text">Belum ada peminjaman</div>
            <a href="katalog.php" class="m-btn m-btn-primary m-btn-sm" style="margin-top: 12px;">Jelajahi Katalog</a>
        </div>
    <?php else: ?>
        <div id="peminjamanList">
        <?php foreach ($daftarPeminjaman as $i => $p):
            $status = strtolower($p['status_peminjaman']);
            $pillClass = match($status) {
                'dipinjam' => 'm-pill-blue',
                'kembali' => 'm-pill-green',
                'pending' => 'm-pill-orange',
                'ditolak' => 'm-pill-red',
                'hilang' => 'm-pill-red',
                default => 'm-pill-gray'
            };
            $isOverdue = $status === 'dipinjam' && strtotime($p['tgl_jatuh_tempo']) < time();
        ?>
        <div class="m-table-card m-animate" data-status="<?= $status ?>" style="animation-delay: <?= $i * 0.03 ?>s;">
            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 8px;">
                <div style="font-weight: 700; font-size: 14px; flex: 1; min-width: 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                    <?= mAman($p['judul']) ?>
                </div>
                <span class="m-pill <?= $pillClass ?>" style="flex-shrink: 0; margin-left: 8px;">
                    <?= ucfirst($status) ?>
                </span>
            </div>
            <div class="m-table-row">
                <span class="m-table-label">Pinjam</span>
                <span class="m-table-value"><?= date('d M Y', strtotime($p['tgl_pinjam'])) ?></span>
            </div>
            <div class="m-table-row">
                <span class="m-table-label">Jatuh Tempo</span>
                <span class="m-table-value" <?php if ($isOverdue): ?>style="color: var(--danger);"<?php endif; ?>>
                    <?= date('d M Y', strtotime($p['tgl_jatuh_tempo'])) ?>
                    <?php if ($isOverdue): ?> ⚠️<?php endif; ?>
                </span>
            </div>
            <?php if ($status === 'dipinjam'): ?>
            <div style="display: flex; gap: 8px; margin-top: 10px;">
                <form method="POST" action="../minta-pengembalian.php" style="flex: 1;">
                    <input type="hidden" name="PeminjamanID" value="<?= (int)$p['PeminjamanID'] ?>">
                    <input type="hidden" name="redirect" value="mobile">
                    <?php if ((int)($p['ajuan_kembali'] ?? 0) > 0): ?>
                        <button class="m-btn m-btn-outline m-btn-block m-btn-sm" disabled>Ajuan Terkirim</button>
                    <?php else: ?>
                        <button type="submit" name="ajukan_kembali" class="m-btn m-btn-outline m-btn-block m-btn-sm">Kembalikan</button>
                    <?php endif; ?>
                </form>
                <form method="POST" action="../minta-perpanjangan.php" style="flex: 1;">
                    <input type="hidden" name="PeminjamanID" value="<?= (int)$p['PeminjamanID'] ?>">
                    <input type="hidden" name="redirect" value="mobile">
                    <button type="submit" name="ajukan_perpanjangan" class="m-btn m-btn-primary m-btn-block m-btn-sm">Perpanjang</button>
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
        document.querySelectorAll('.m-chips .m-chip').forEach(c => c.classList.remove('active'));
        chip.classList.add('active');
        var filter = chip.dataset.filter;
        document.querySelectorAll('#peminjamanList .m-table-card').forEach(function(card) {
            card.style.display = (filter === 'semua' || card.dataset.status === filter) ? '' : 'none';
        });
    });
});
</script>

<?php include 'footer.php'; ?>
