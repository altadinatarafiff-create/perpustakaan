<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/helper.php';

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'admin') {
    header("Location: login.php"); exit;
}

$username = $_SESSION['username'] ?? 'Admin';

// Statistik
$totalBuku = 0; $r = mysqli_query($conn, "SELECT COUNT(*) as t FROM buku"); if($r) $totalBuku=(int)mysqli_fetch_assoc($r)['t'];
$totalSiswa = 0; $r = mysqli_query($conn, "SELECT COUNT(*) as t FROM user WHERE LOWER(role)='siswa' AND status='aktif'"); if($r) $totalSiswa=(int)mysqli_fetch_assoc($r)['t'];
$peminjamanAktif = 0; $r = mysqli_query($conn, "SELECT COUNT(*) as t FROM peminjaman WHERE status_peminjaman='dipinjam'"); if($r) $peminjamanAktif=(int)mysqli_fetch_assoc($r)['t'];
$pendingAcc = 0; $r = @mysqli_query($conn, "SELECT COUNT(*) as t FROM user WHERE LOWER(role)='siswa' AND status='pending'"); if($r) $pendingAcc=(int)mysqli_fetch_assoc($r)['t'];
$pendingPinjam = 0; $r = mysqli_query($conn, "SELECT COUNT(*) as t FROM peminjaman WHERE status_peminjaman='pending'"); if($r) $pendingPinjam=(int)mysqli_fetch_assoc($r)['t'];
$pendingKembali = 0; $r = @mysqli_query($conn, "SELECT COUNT(*) as t FROM permintaan_pengembalian WHERE status='pending'"); if($r) $pendingKembali=(int)mysqli_fetch_assoc($r)['t'];
$pendingPerpanjangan = 0; $r = @mysqli_query($conn, "SELECT COUNT(*) as t FROM permintaan_perpanjangan WHERE status='pending'"); if($r) $pendingPerpanjangan=(int)mysqli_fetch_assoc($r)['t'];

// Transaksi terbaru (disertai cover buku sesuai judulnya)
$trxTerbaru = [];
$r = mysqli_query($conn,
    "SELECT p.PeminjamanID, u.nama as nama_user, b.BukuID, b.judul, b.cover_path, b.cover_mime, b.cover_updated, p.tgl_pinjam, p.status_peminjaman
     FROM peminjaman p
     JOIN user u ON p.UserID = u.UserID
     JOIN buku b ON p.BukuID = b.BukuID
     ORDER BY p.PeminjamanID DESC
     LIMIT 8"
);
if($r) while($row=mysqli_fetch_assoc($r)) $trxTerbaru[]=$row;

$pageTitle = 'Admin Panel';
$activePage = 'admin';
include 'header.php';
?>

<div class="m-page">
    <div class="m-welcome m-welcome-admin">
        <div class="m-welcome-eyebrow">Panel Administrator</div>
        <div class="m-welcome-name">Halo, <?= mAman($username) ?>!</div>
        <div class="m-welcome-desc">Ringkasan sirkulasi, pengajuan, dan manajemen koleksi.</div>
    </div>

    <!-- STAT CARDS -->
    <div class="m-stats m-stats-2">
        <div class="m-stat">
            <div class="m-stat-number"><?= $totalBuku ?></div>
            <div class="m-stat-label">Total Buku</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number"><?= $totalSiswa ?></div>
            <div class="m-stat-label">Siswa Aktif</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number"><?= $peminjamanAktif ?></div>
            <div class="m-stat-label">Sirkulasi</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--accent-orange);"><?= $pendingPinjam ?></div>
            <div class="m-stat-label">Pending Pinjam</div>
        </div>
    </div>

    <!-- PERLU TINDAKAN -->
    <?php if ($pendingAcc > 0 || $pendingKembali > 0 || $pendingPerpanjangan > 0): ?>
    <div class="m-section-title">Perlu Tindakan</div>
    <?php if ($pendingAcc > 0): ?>
        <a href="admin-pengguna.php" class="m-card" style="display: flex; align-items: center; gap: 12px; border-left: 3px solid var(--accent-orange);">
            <div class="m-list-icon" style="background: rgba(234,88,12,0.1); color: var(--accent-orange);">
                <i class="bi bi-person-plus"></i>
            </div>
            <div style="flex: 1;">
                <div style="font-weight: 700; font-size: 13.5px;"><?= $pendingAcc ?> pendaftar baru</div>
                <div style="font-size: 12px; color: var(--muted);">Menunggu verifikasi akun</div>
            </div>
            <span class="m-pill m-pill-orange"><?= $pendingAcc ?></span>
        </a>
    <?php endif; ?>
    <?php if ($pendingKembali > 0): ?>
        <a href="admin-pengembalian.php" class="m-card" style="display: flex; align-items: center; gap: 12px; border-left: 3px solid var(--primary);">
            <div class="m-list-icon">
                <i class="bi bi-arrow-return-left"></i>
            </div>
            <div style="flex: 1;">
                <div style="font-weight: 700; font-size: 13.5px;"><?= $pendingKembali ?> permintaan kembali</div>
                <div style="font-size: 12px; color: var(--muted);">Ajuan pengembalian buku</div>
            </div>
            <span class="m-pill m-pill-blue"><?= $pendingKembali ?></span>
        </a>
    <?php endif; ?>
    <?php if ($pendingPerpanjangan > 0): ?>
        <a href="admin-perpanjangan.php" class="m-card" style="display: flex; align-items: center; gap: 12px; border-left: 3px solid var(--gold);">
            <div class="m-list-icon" style="background: rgba(217,119,6,0.1); color: var(--gold);">
                <i class="bi bi-clock"></i>
            </div>
            <div style="flex: 1;">
                <div style="font-weight: 700; font-size: 13.5px;"><?= $pendingPerpanjangan ?> perpanjangan</div>
                <div style="font-size: 12px; color: var(--muted);">Menunggu persetujuan</div>
            </div>
            <span class="m-pill m-pill-gold"><?= $pendingPerpanjangan ?></span>
        </a>
    <?php endif; ?>
    <?php endif; ?>

    <!-- MENU KELOLA -->
    <div class="m-section-title">Menu Kelola</div>
    <div class="m-shortcuts m-shortcuts-3">
        <a href="admin-buku.php" class="m-shortcut">
            <i class="bi bi-book m-shortcut-icon"></i>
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
        <a href="admin-pengembalian.php" class="m-shortcut">
            <i class="bi bi-arrow-return-left m-shortcut-icon"></i>
            <span class="m-shortcut-label">Kembali</span>
        </a>
        <a href="admin-perpanjangan.php" class="m-shortcut">
            <i class="bi bi-clock-history m-shortcut-icon"></i>
            <span class="m-shortcut-label">Perpanjang</span>
        </a>
        <a href="admin-kunjungan.php" class="m-shortcut">
            <i class="bi bi-calendar-event m-shortcut-icon"></i>
            <span class="m-shortcut-label">Kunjungan</span>
        </a>
        <a href="admin-admin.php" class="m-shortcut">
            <i class="bi bi-person-badge m-shortcut-icon"></i>
            <span class="m-shortcut-label">Data Admin</span>
        </a>
        <a href="laporan-admin.php" class="m-shortcut">
            <i class="bi bi-bar-chart m-shortcut-icon"></i>
            <span class="m-shortcut-label">Laporan</span>
        </a>
        <a href="notifikasi.php" class="m-shortcut">
            <i class="bi bi-bell m-shortcut-icon"></i>
            <span class="m-shortcut-label">Notifikasi</span>
        </a>
        <a href="pilihan.php" class="m-shortcut">
            <i class="bi bi-stars m-shortcut-icon"></i>
            <span class="m-shortcut-label">Pilihan</span>
        </a>
    </div>

    <!-- TRANSAKSI TERBARU -->
    <?php if (!empty($trxTerbaru)): ?>
    <div class="m-section-title">Transaksi Terbaru</div>
    <div class="m-card">
        <?php foreach ($trxTerbaru as $trx):
            $st = strtolower($trx['status_peminjaman']);
            $pc = match($st) { 'dipinjam'=>'m-pill-blue', 'kembali'=>'m-pill-green', 'pending'=>'m-pill-orange', 'ditolak'=>'m-pill-red', 'hilang'=>'m-pill-red', default=>'m-pill-gray' };
        ?>
        <a href="detail-buku.php?id=<?= (int)$trx['BukuID'] ?>" class="m-list-item">
            <img src="<?= mAman(mCoverUrl($trx)) ?>" alt="Cover <?= mAman($trx['judul']) ?>" class="m-thumb" loading="lazy" onerror="this.onerror=null;this.src='<?= mAman(mCoverFallback()) ?>'">
            <div class="m-list-content">
                <div class="m-list-title"><?= mAman($trx['judul']) ?></div>
                <div class="m-list-sub"><?= mAman($trx['nama_user']) ?> &middot; <?= date('d M Y', strtotime($trx['tgl_pinjam'])) ?></div>
            </div>
            <span class="m-pill <?= $pc ?>"><?= ucfirst($st) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
