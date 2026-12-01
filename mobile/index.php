<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_notif.php';
require_once __DIR__ . '/helper.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

$UserID   = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'Siswa Skaju';
$role     = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');
$kelas    = $_SESSION['kelas'] ?? '';

if ($role === 'siswa') {
    $dataRank = ambilPeringkatDanPoinSiswa($conn, $UserID);
    $poin = $dataRank['poin'];
    $rank = $dataRank['rank'];

    $bukuDipinjam = 0;
    $st = mysqli_prepare($conn, "SELECT COUNT(*) AS t FROM peminjaman WHERE UserID = ? AND status_peminjaman = 'dipinjam'");
    if ($st) { mysqli_stmt_bind_param($st,"i",$UserID); mysqli_stmt_execute($st); $r=mysqli_stmt_get_result($st); if($r) $bukuDipinjam=(int)mysqli_fetch_assoc($r)['t']; mysqli_stmt_close($st); }

    $totalRiwayat = 0;
    $st = mysqli_prepare($conn, "SELECT COUNT(*) AS t FROM peminjaman WHERE UserID = ?");
    if ($st) { mysqli_stmt_bind_param($st,"i",$UserID); mysqli_stmt_execute($st); $r=mysqli_stmt_get_result($st); if($r) $totalRiwayat=(int)mysqli_fetch_assoc($r)['t']; mysqli_stmt_close($st); }

    $kunjunganPending = 0;
    $st = mysqli_prepare($conn, "SELECT COUNT(*) AS t FROM kunjungan WHERE UserID = ? AND status = 'Menunggu'");
    if ($st) { mysqli_stmt_bind_param($st,"i",$UserID); mysqli_stmt_execute($st); $r=mysqli_stmt_get_result($st); if($r) $kunjunganPending=(int)mysqli_fetch_assoc($r)['t']; mysqli_stmt_close($st); }
} else {
    $totalBuku = 0;
    $r = mysqli_query($conn, "SELECT COUNT(*) as t FROM buku"); if($r) $totalBuku=(int)mysqli_fetch_assoc($r)['t'];

    $totalAnggota = 0;
    $r = mysqli_query($conn, "SELECT COUNT(*) as t FROM user WHERE LOWER(role) = 'siswa'"); if($r) $totalAnggota=(int)mysqli_fetch_assoc($r)['t'];

    $peminjamanAktif = 0;
    $r = mysqli_query($conn, "SELECT COUNT(*) as t FROM peminjaman WHERE status_peminjaman = 'dipinjam'"); if($r) $peminjamanAktif=(int)mysqli_fetch_assoc($r)['t'];

    $pendingAcc = 0;
    $r = @mysqli_query($conn, "SELECT COUNT(*) as t FROM user WHERE LOWER(role) = 'siswa' AND status = 'pending'"); if($r) $pendingAcc=(int)mysqli_fetch_assoc($r)['t'];
}

// Transaksi terakhir (disertai cover buku sesuai judulnya)
$transaksiTerakhir = [];
if ($role === 'siswa') {
    $st = mysqli_prepare($conn,
        "SELECT p.PeminjamanID, b.BukuID, b.judul, b.cover_path, b.cover_mime, b.cover_updated, p.tgl_pinjam, p.status_peminjaman
         FROM peminjaman p
         JOIN buku b ON p.BukuID = b.BukuID
         WHERE p.UserID = ?
         ORDER BY p.PeminjamanID DESC
         LIMIT 5"
    );
    if ($st) { mysqli_stmt_bind_param($st,"i",$UserID); mysqli_stmt_execute($st); $r=mysqli_stmt_get_result($st); if($r) while($row=mysqli_fetch_assoc($r)) $transaksiTerakhir[]=$row; mysqli_stmt_close($st); }
} else {
    $r = mysqli_query($conn,
        "SELECT p.PeminjamanID, u.nama as nama_user, b.BukuID, b.judul, b.cover_path, b.cover_mime, b.cover_updated, p.tgl_pinjam, p.status_peminjaman
         FROM peminjaman p
         JOIN user u ON p.UserID = u.UserID
         JOIN buku b ON p.BukuID = b.BukuID
         ORDER BY p.PeminjamanID DESC
         LIMIT 5"
    );
    if($r) while($row=mysqli_fetch_assoc($r)) $transaksiTerakhir[]=$row;
}

// Buku terbaru
$bukuBaru = [];
$r = mysqli_query($conn,
    "SELECT b.BukuID, b.judul, b.penulis, b.stok, b.cover_path, b.cover_mime, b.cover_updated,
        (SELECT AVG(u.rating) FROM ulasan u WHERE u.BukuID = b.BukuID) AS rata_rating
     FROM buku b
     ORDER BY b.BukuID DESC
     LIMIT 6"
);
if($r) while($row=mysqli_fetch_assoc($r)) $bukuBaru[]=$row;

$pageTitle = 'Beranda';
$activePage = 'beranda';
include 'header.php';
?>

<div class="m-page">
    <!-- WELCOME CARD -->
    <div class="m-welcome <?= $role === 'admin' ? 'm-welcome-admin' : '' ?>">
        <div class="m-welcome-eyebrow">
            <?= $role === 'admin' ? 'Panel Administrator' : 'Perpustakaan Skaju' ?>
        </div>
        <div class="m-welcome-name">Halo, <?= mAman($username) ?>!</div>
        <div class="m-welcome-desc">
            <?php if ($role === 'siswa'): ?>
                Kelas <?= mAman($kelas) ?> &middot; Rank #<?= $rank ?> &middot; <?= $poin ?> Poin
            <?php else: ?>
                Pantau sirkulasi buku, pengajuan, dan anggota perpustakaan.
            <?php endif; ?>
        </div>
    </div>

    <!-- STAT CARDS -->
    <?php if ($role === 'siswa'): ?>
    <div class="m-stats">
        <div class="m-stat">
            <div class="m-stat-number"><?= $bukuDipinjam ?></div>
            <div class="m-stat-label">Dipinjam</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number"><?= $totalRiwayat ?></div>
            <div class="m-stat-label">Riwayat</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number"><?= $kunjunganPending ?></div>
            <div class="m-stat-label">Kunjungan</div>
        </div>
    </div>
    <?php else: ?>
    <div class="m-stats <?= $pendingAcc > 0 ? 'm-stats-2' : '' ?>">
        <div class="m-stat">
            <div class="m-stat-number"><?= $totalBuku ?></div>
            <div class="m-stat-label">Buku</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number"><?= $totalAnggota ?></div>
            <div class="m-stat-label">Anggota</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number"><?= $peminjamanAktif ?></div>
            <div class="m-stat-label">Sirkulasi</div>
        </div>
        <?php if ($pendingAcc > 0): ?>
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--accent-orange)"><?= $pendingAcc ?></div>
            <div class="m-stat-label">Pending</div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- MENU CEPAT -->
    <div class="m-section-title">Menu Cepat</div>
    <div class="m-shortcuts">
        <a href="katalog.php" class="m-shortcut">
            <i class="bi bi-book m-shortcut-icon"></i>
            <span class="m-shortcut-label">Pinjam Buku</span>
        </a>
        <?php if ($role === 'siswa'): ?>
        <a href="peminjaman.php" class="m-shortcut">
            <i class="bi bi-journal-bookmark m-shortcut-icon"></i>
            <span class="m-shortcut-label">Pinjaman</span>
        </a>
        <a href="kunjungan.php" class="m-shortcut">
            <i class="bi bi-calendar-event m-shortcut-icon"></i>
            <span class="m-shortcut-label">Kunjungan</span>
        </a>
        <a href="leaderboard.php" class="m-shortcut">
            <i class="bi bi-trophy m-shortcut-icon"></i>
            <span class="m-shortcut-label">Peringkat</span>
        </a>
        <?php else: ?>
        <a href="admin-buku.php" class="m-shortcut">
            <i class="bi bi-plus-square m-shortcut-icon"></i>
            <span class="m-shortcut-label">Data Buku</span>
        </a>
        <a href="admin-pengguna.php" class="m-shortcut">
            <i class="bi bi-people m-shortcut-icon"></i>
            <span class="m-shortcut-label">Pengguna</span>
        </a>
        <a href="admin-transaksi.php" class="m-shortcut">
            <i class="bi bi-arrow-left-right m-shortcut-icon"></i>
            <span class="m-shortcut-label">Transaksi</span>
        </a>
        <?php endif; ?>
    </div>

    <div style="display: flex; gap: 8px; margin-bottom: 18px;">
        <a href="pilihan.php" class="m-btn m-btn-outline m-btn-sm" style="flex: 1;">Pilihan Pustakawan</a>
        <?php if ($role === 'siswa'): ?>
            <a href="riwayat.php" class="m-btn m-btn-outline m-btn-sm" style="flex: 1;">Riwayat Pinjam</a>
        <?php else: ?>
            <a href="laporan-admin.php" class="m-btn m-btn-outline m-btn-sm" style="flex: 1;">Laporan Perpus</a>
        <?php endif; ?>
    </div>

    <!-- BUKU TERBARU -->
    <?php if (!empty($bukuBaru)): ?>
    <div class="m-section-title">
        <span>Buku Terbaru</span>
        <a href="katalog.php" class="m-section-link">Lihat Semua &rarr;</a>
    </div>
    <div class="m-book-grid">
        <?php foreach ($bukuBaru as $bk):
            $rating = $bk['rata_rating'] !== null ? round((float)$bk['rata_rating'], 1) : 0;
        ?>
        <a href="detail-buku.php?id=<?= (int)$bk['BukuID'] ?>" class="m-book-card">
            <div class="m-book-cover-wrap">
                <img src="<?= mAman(mCoverUrl($bk)) ?>" alt="Cover <?= mAman($bk['judul']) ?>" class="m-book-cover" loading="lazy" onerror="this.onerror=null;this.src='<?= mAman(mCoverFallback()) ?>'">
            </div>
            <div class="m-book-info">
                <div class="m-book-title"><?= mAman($bk['judul']) ?></div>
                <div class="m-book-author"><?= mAman($bk['penulis']) ?></div>
                <div class="m-book-meta">
                    <?php if ($rating > 0): ?>
                        <span class="m-pill m-pill-gold"><i class="bi bi-star-fill" style="font-size:9px;"></i> <?= $rating ?></span>
                    <?php endif; ?>
                    <span class="m-pill <?= (int)$bk['stok'] > 0 ? 'm-pill-green' : 'm-pill-red' ?>">
                        <?= (int)$bk['stok'] > 0 ? 'Tersedia' : 'Habis' ?>
                    </span>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- TRANSAKSI TERAKHIR (dengan cover buku sesuai judul) -->
    <?php if (!empty($transaksiTerakhir)): ?>
    <div class="m-section-title">Aktivitas Terbaru</div>
    <div class="m-card">
        <?php foreach ($transaksiTerakhir as $trx):
            $st = strtolower($trx['status_peminjaman']);
            $pillClass = match($st) {
                'dipinjam' => 'm-pill-blue',
                'kembali' => 'm-pill-green',
                'pending' => 'm-pill-orange',
                'ditolak' => 'm-pill-red',
                'hilang' => 'm-pill-red',
                default => 'm-pill-gray'
            };
        ?>
        <a href="detail-buku.php?id=<?= (int)$trx['BukuID'] ?>" class="m-list-item">
            <img src="<?= mAman(mCoverUrl($trx)) ?>" alt="Cover <?= mAman($trx['judul']) ?>" class="m-thumb" loading="lazy" onerror="this.onerror=null;this.src='<?= mAman(mCoverFallback()) ?>'">
            <div class="m-list-content">
                <div class="m-list-title"><?= mAman($trx['judul']) ?></div>
                <div class="m-list-sub">
                    <?php if (isset($trx['nama_user'])): ?>
                        <?= mAman($trx['nama_user']) ?> &middot;
                    <?php endif; ?>
                    <?= date('d M Y', strtotime($trx['tgl_pinjam'])) ?>
                </div>
            </div>
            <span class="m-pill <?= $pillClass ?>"><?= ucfirst($st) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
