<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../cover_helper.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php"); exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);
$role   = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');

$bukuID = (int)($_GET['id'] ?? 0);
if ($bukuID <= 0) { header("Location: katalog.php"); exit; }

// Ambil data buku
$buku = null;
$stmt = mysqli_prepare($conn, "SELECT * FROM buku WHERE BukuID = ? LIMIT 1");
if ($stmt) { mysqli_stmt_bind_param($stmt,"i",$bukuID); mysqli_stmt_execute($stmt); $r=mysqli_stmt_get_result($stmt); if($r) $buku=mysqli_fetch_assoc($r); mysqli_stmt_close($stmt); }
if (!$buku) { header("Location: katalog.php"); exit; }

// Rating
$avgRating = 0; $totalUlasan = 0;
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total, AVG(rating) AS rata FROM ulasan WHERE BukuID = ?");
if ($stmt) { mysqli_stmt_bind_param($stmt,"i",$bukuID); mysqli_stmt_execute($stmt); $r=mysqli_stmt_get_result($stmt); if($r && ($row=mysqli_fetch_assoc($r))) { $totalUlasan=(int)$row['total']; $avgRating=$row['rata']!==null?(float)$row['rata']:0; } mysqli_stmt_close($stmt); }

// Status pinjam saya
$statusPinjam = null;
$stmt = mysqli_prepare($conn, "SELECT status_peminjaman FROM peminjaman WHERE UserID = ? AND BukuID = ? AND status_peminjaman IN ('pending','dipinjam') ORDER BY PeminjamanID DESC LIMIT 1");
if ($stmt) { mysqli_stmt_bind_param($stmt,"ii",$userID,$bukuID); mysqli_stmt_execute($stmt); mysqli_stmt_bind_result($stmt,$tmp); if(mysqli_stmt_fetch($stmt)) $statusPinjam=$tmp; mysqli_stmt_close($stmt); }

// Ulasan terbaru
$daftarUlasan = [];
$stmt = mysqli_prepare($conn, "SELECT u.rating, u.komentar, u.created_at, us.nama, us.kelas FROM ulasan u JOIN user us ON us.UserID = u.UserID WHERE u.BukuID = ? ORDER BY u.is_pinned DESC, u.created_at DESC LIMIT 10");
if ($stmt) { mysqli_stmt_bind_param($stmt,"i",$bukuID); mysqli_stmt_execute($stmt); $r=mysqli_stmt_get_result($stmt); if($r) while($row=mysqli_fetch_assoc($r)) $daftarUlasan[]=$row; mysqli_stmt_close($stmt); }

$cover = skaju_cover_url($buku);

$pageTitle = $buku['judul'];
$activePage = 'katalog';
include 'header.php';
?>

<div class="m-page">
    <!-- BACK BUTTON -->
    <div style="margin-bottom: 12px;">
        <a href="katalog.php" class="m-btn m-btn-ghost m-btn-sm" style="padding-left: 0;">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Kembali
        </a>
    </div>

    <!-- COVER -->
    <div class="m-animate" style="text-align: center;">
        <img src="<?= mAman($cover) ?>" alt="Cover" class="m-detail-cover" onerror="this.src='../perpus-images/no-cover.svg'">
    </div>

    <!-- TITLE & AUTHOR -->
    <div class="m-animate m-animate-delay-1">
        <div class="m-detail-title"><?= mAman($buku['judul']) ?></div>
        <div class="m-detail-author"><?= mAman($buku['penulis']) ?></div>
    </div>

    <!-- META CARDS -->
    <div class="m-detail-meta m-animate m-animate-delay-2">
        <div class="m-detail-meta-item">
            <div class="m-detail-meta-label">Rating</div>
            <div class="m-detail-meta-value" style="color: var(--gold);">★ <?= round($avgRating, 1) ?></div>
        </div>
        <div class="m-detail-meta-item">
            <div class="m-detail-meta-label">Ulasan</div>
            <div class="m-detail-meta-value"><?= $totalUlasan ?></div>
        </div>
        <div class="m-detail-meta-item">
            <div class="m-detail-meta-label">Stok</div>
            <div class="m-detail-meta-value" style="color: <?= (int)$buku['stok'] > 0 ? 'var(--success)' : 'var(--danger)' ?>;"><?= (int)$buku['stok'] ?></div>
        </div>
        <div class="m-detail-meta-item">
            <div class="m-detail-meta-label">Halaman</div>
            <div class="m-detail-meta-value"><?= (int)($buku['halaman'] ?? 0) ?: '-' ?></div>
        </div>
    </div>

    <!-- DETAIL INFO -->
    <div class="m-card m-animate m-animate-delay-2">
        <?php if (!empty($buku['penerbit'])): ?>
        <div class="m-table-row">
            <span class="m-table-label">Penerbit</span>
            <span class="m-table-value"><?= mAman($buku['penerbit']) ?></span>
        </div>
        <?php endif; ?>
        <?php if (!empty($buku['tahun_terbit'])): ?>
        <div class="m-table-row">
            <span class="m-table-label">Tahun</span>
            <span class="m-table-value"><?= (int)$buku['tahun_terbit'] ?></span>
        </div>
        <?php endif; ?>
        <?php if (!empty($buku['isbn'])): ?>
        <div class="m-table-row">
            <span class="m-table-label">ISBN</span>
            <span class="m-table-value"><?= mAman($buku['isbn']) ?></span>
        </div>
        <?php endif; ?>
        <div class="m-table-row">
            <span class="m-table-label">Kategori</span>
            <span class="m-table-value"><?= mAman($buku['kategori']) ?></span>
        </div>
        <div class="m-table-row">
            <span class="m-table-label">Bahasa</span>
            <span class="m-table-value"><?= mAman($buku['bahasa'] ?? 'Indonesia') ?></span>
        </div>
    </div>

    <!-- DESKRIPSI -->
    <?php if (!empty($buku['deskripsi'])): ?>
    <div class="m-section-title m-animate m-animate-delay-3">Deskripsi</div>
    <div class="m-card m-animate m-animate-delay-3">
        <p style="font-size: 13px; line-height: 1.6; color: var(--muted); margin: 0;"><?= nl2br(mAman($buku['deskripsi'])) ?></p>
    </div>
    <?php endif; ?>

    <!-- ACTION BUTTON -->
    <?php if ($role === 'siswa'): ?>
    <div class="m-animate m-animate-delay-3" style="margin: 16px 0;">
        <?php if ($statusPinjam === 'pending'): ?>
            <button class="m-btn m-btn-outline m-btn-block" disabled>⏳ Menunggu Persetujuan</button>
        <?php elseif ($statusPinjam === 'dipinjam'): ?>
            <button class="m-btn m-btn-outline m-btn-block" disabled>📖 Sedang Dipinjam</button>
        <?php elseif ((int)$buku['stok'] > 0): ?>
            <form method="POST" action="../aksi_pinjam_buku.php">
                <input type="hidden" name="BukuID" value="<?= $bukuID ?>">
                <input type="hidden" name="redirect" value="mobile">
                <button type="submit" name="pinjam_buku" class="m-btn m-btn-primary m-btn-block">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253"/></svg>
                    Pinjam Buku Ini
                </button>
            </form>
        <?php else: ?>
            <button class="m-btn m-btn-outline m-btn-block" disabled>❌ Stok Habis</button>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ULASAN -->
    <?php if (!empty($daftarUlasan)): ?>
    <div class="m-section-title m-animate m-animate-delay-4">Ulasan (<?= $totalUlasan ?>)</div>
    <?php foreach ($daftarUlasan as $ul): ?>
    <div class="m-card m-animate m-animate-delay-4">
        <div class="m-card-header">
            <div class="m-avatar" style="width: 32px; height: 32px; font-size: 12px;">
                <?= strtoupper(substr($ul['nama'], 0, 1)) ?>
            </div>
            <div style="flex: 1; min-width: 0;">
                <div style="font-weight: 600; font-size: 13px;"><?= mAman($ul['nama']) ?></div>
                <div style="font-size: 11px; color: var(--muted);"><?= mAman($ul['kelas']) ?> • <?= date('d M Y', strtotime($ul['created_at'])) ?></div>
            </div>
            <span class="m-pill m-pill-gold">★ <?= (int)$ul['rating'] ?></span>
        </div>
        <?php if (!empty($ul['komentar'])): ?>
            <p style="font-size: 13px; color: var(--muted); margin: 0; line-height: 1.5;"><?= nl2br(mAman($ul['komentar'])) ?></p>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
