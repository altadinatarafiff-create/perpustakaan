<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_notif.php';
require_once __DIR__ . '/../cover_helper.php';

// Redirect ke login jika belum masuk
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

$UserID   = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'Siswa Skaju';
$role     = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');
$kelas    = $_SESSION['kelas'] ?? '';

// --- STATISTIK ---
if ($role === 'siswa') {
    // Poin & Ranking
    $dataRank = ambilPeringkatDanPoinSiswa($conn, $UserID);
    $poin = $dataRank['poin'];
    $rank = $dataRank['rank'];

    // Buku dipinjam
    $bukuDipinjam = 0;
    $st = mysqli_prepare($conn, "SELECT COUNT(*) AS t FROM peminjaman WHERE UserID = ? AND status_peminjaman = 'dipinjam'");
    if ($st) { mysqli_stmt_bind_param($st,"i",$UserID); mysqli_stmt_execute($st); $r=mysqli_stmt_get_result($st); if($r) $bukuDipinjam=(int)mysqli_fetch_assoc($r)['t']; mysqli_stmt_close($st); }

    // Total riwayat
    $totalRiwayat = 0;
    $st = mysqli_prepare($conn, "SELECT COUNT(*) AS t FROM peminjaman WHERE UserID = ?");
    if ($st) { mysqli_stmt_bind_param($st,"i",$UserID); mysqli_stmt_execute($st); $r=mysqli_stmt_get_result($st); if($r) $totalRiwayat=(int)mysqli_fetch_assoc($r)['t']; mysqli_stmt_close($st); }

    // Kunjungan menunggu
    $kunjunganPending = 0;
    $st = mysqli_prepare($conn, "SELECT COUNT(*) AS t FROM kunjungan WHERE UserID = ? AND status = 'Menunggu'");
    if ($st) { mysqli_stmt_bind_param($st,"i",$UserID); mysqli_stmt_execute($st); $r=mysqli_stmt_get_result($st); if($r) $kunjunganPending=(int)mysqli_fetch_assoc($r)['t']; mysqli_stmt_close($st); }

} else {
    // Admin stats
    $totalBuku = 0;
    $r = mysqli_query($conn, "SELECT COUNT(*) as t FROM buku"); if($r) $totalBuku=(int)mysqli_fetch_assoc($r)['t'];

    $totalAnggota = 0;
    $r = mysqli_query($conn, "SELECT COUNT(*) as t FROM user WHERE LOWER(role) = 'siswa'"); if($r) $totalAnggota=(int)mysqli_fetch_assoc($r)['t'];

    $peminjamanAktif = 0;
    $r = mysqli_query($conn, "SELECT COUNT(*) as t FROM peminjaman WHERE status_peminjaman = 'dipinjam'"); if($r) $peminjamanAktif=(int)mysqli_fetch_assoc($r)['t'];

    $pendingAcc = 0;
    $r = @mysqli_query($conn, "SELECT COUNT(*) as t FROM user WHERE LOWER(role) = 'siswa' AND status = 'pending'"); if($r) $pendingAcc=(int)mysqli_fetch_assoc($r)['t'];
}

// Transaksi terakhir (untuk kedua role)
$transaksiTerakhir = [];
if ($role === 'siswa') {
    $st = mysqli_prepare($conn, "SELECT p.PeminjamanID, b.judul, p.tgl_pinjam, p.status_peminjaman FROM peminjaman p JOIN buku b ON p.BukuID=b.BukuID WHERE p.UserID=? ORDER BY p.PeminjamanID DESC LIMIT 5");
    if ($st) { mysqli_stmt_bind_param($st,"i",$UserID); mysqli_stmt_execute($st); $r=mysqli_stmt_get_result($st); if($r) while($row=mysqli_fetch_assoc($r)) $transaksiTerakhir[]=$row; mysqli_stmt_close($st); }
} else {
    $r = mysqli_query($conn, "SELECT p.PeminjamanID, u.nama as nama_user, b.judul, p.tgl_pinjam, p.status_peminjaman FROM peminjaman p JOIN user u ON p.UserID=u.UserID JOIN buku b ON p.BukuID=b.BukuID ORDER BY p.PeminjamanID DESC LIMIT 5");
    if($r) while($row=mysqli_fetch_assoc($r)) $transaksiTerakhir[]=$row;
}

// Buku terbaru untuk carousel
$bukuBaru = [];
$r = mysqli_query($conn, "SELECT BukuID, judul, penulis, stok, cover_path, cover_mime, cover_updated FROM buku ORDER BY BukuID DESC LIMIT 6");
if($r) while($row=mysqli_fetch_assoc($r)) $bukuBaru[]=$row;

$pageTitle = 'Beranda';
$activePage = 'beranda';
include 'header.php';
?>

<div class="m-page">
    <!-- WELCOME CARD -->
    <div class="m-welcome m-animate">
        <div class="m-welcome-eyebrow">
            <?= $role === 'admin' ? '👑 Admin Panel' : '📚 Selamat Datang' ?>
        </div>
        <div class="m-welcome-name">Halo, <?= mAman($username) ?>!</div>
        <div class="m-welcome-desc">
            <?php if ($role === 'siswa'): ?>
                Kelas <?= mAman($kelas) ?> • Rank #<?= $rank ?> • <?= $poin ?> Poin
            <?php else: ?>
                Kelola perpustakaan dari genggaman tangan Anda.
            <?php endif; ?>
        </div>
    </div>

    <!-- STAT CARDS -->
    <?php if ($role === 'siswa'): ?>
    <div class="m-stats m-animate m-animate-delay-1">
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
    <div class="m-stats m-animate m-animate-delay-1">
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

    <!-- SHORTCUTS -->
    <div class="m-section-title m-animate m-animate-delay-2">Menu Cepat</div>
    <div class="m-shortcuts m-animate m-animate-delay-2">
        <a href="katalog.php" class="m-shortcut">
            <div class="m-shortcut-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            </div>
            <span class="m-shortcut-label">Katalog</span>
        </a>
        <?php if ($role === 'siswa'): ?>
        <a href="peminjaman.php" class="m-shortcut">
            <div class="m-shortcut-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
            <span class="m-shortcut-label">Pinjaman</span>
        </a>
        <a href="../leaderboard.php" class="m-shortcut">
            <div class="m-shortcut-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 9H4.5a2.5 2.5 0 010-5H6M18 9h1.5a2.5 2.5 0 000-5H18M4 22h16M10 14.66V17c0 .55-.45 1-1 1H7M14 14.66V17c0 .55.45 1 1 1h2M18 2H6v7a6 6 0 0012 0V2z"/></svg>
            </div>
            <span class="m-shortcut-label">Leaderboard</span>
        </a>
        <a href="notifikasi.php" class="m-shortcut">
            <div class="m-shortcut-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
            </div>
            <span class="m-shortcut-label">Notifikasi</span>
        </a>
        <?php else: ?>
        <a href="../admin-buku.php" class="m-shortcut">
            <div class="m-shortcut-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
            </div>
            <span class="m-shortcut-label">Data Buku</span>
        </a>
        <a href="../admin-pengguna.php" class="m-shortcut">
            <div class="m-shortcut-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
            </div>
            <span class="m-shortcut-label">Pengguna</span>
        </a>
        <a href="../admin-transaksi.php" class="m-shortcut">
            <div class="m-shortcut-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
            </div>
            <span class="m-shortcut-label">Transaksi</span>
        </a>
        <?php endif; ?>
    </div>

    <!-- BUKU TERBARU -->
    <?php if (!empty($bukuBaru)): ?>
    <div class="m-section-title m-animate m-animate-delay-3">
        Buku Terbaru
        <a href="katalog.php" class="m-section-link">Lihat Semua →</a>
    </div>
    <div class="m-book-grid m-animate m-animate-delay-3">
        <?php foreach ($bukuBaru as $bk): ?>
        <a href="detail-buku.php?id=<?= (int)$bk['BukuID'] ?>" class="m-book-card">
            <img src="<?= mAman(skaju_cover_url($bk)) ?>" alt="Cover" class="m-book-cover" onerror="this.src='../perpus-images/no-cover.svg'">
            <div class="m-book-info">
                <div class="m-book-title"><?= mAman($bk['judul']) ?></div>
                <div class="m-book-author"><?= mAman($bk['penulis']) ?></div>
                <div class="m-book-meta">
                    <span class="m-pill <?= (int)$bk['stok'] > 0 ? 'm-pill-green' : 'm-pill-red' ?>">
                        <?= (int)$bk['stok'] > 0 ? 'Tersedia' : 'Habis' ?>
                    </span>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- TRANSAKSI TERAKHIR -->
    <?php if (!empty($transaksiTerakhir)): ?>
    <div class="m-section-title m-animate m-animate-delay-4">Aktivitas Terbaru</div>
    <div class="m-card m-animate m-animate-delay-4">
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
        <div class="m-list-item">
            <div class="m-list-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253"/></svg>
            </div>
            <div class="m-list-content">
                <div class="m-list-title"><?= mAman($trx['judul']) ?></div>
                <div class="m-list-sub">
                    <?php if (isset($trx['nama_user'])): ?>
                        <?= mAman($trx['nama_user']) ?> •
                    <?php endif; ?>
                    <?= date('d M Y', strtotime($trx['tgl_pinjam'])) ?>
                </div>
            </div>
            <span class="m-pill <?= $pillClass ?>"><?= ucfirst($st) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
