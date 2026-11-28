<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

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

// Transaksi terbaru
$trxTerbaru = [];
$r = mysqli_query($conn, "SELECT p.PeminjamanID, u.nama as nama_user, b.judul, p.tgl_pinjam, p.status_peminjaman FROM peminjaman p JOIN user u ON p.UserID=u.UserID JOIN buku b ON p.BukuID=b.BukuID ORDER BY p.PeminjamanID DESC LIMIT 8");
if($r) while($row=mysqli_fetch_assoc($r)) $trxTerbaru[]=$row;

$pageTitle = 'Admin Panel';
$activePage = 'admin';
include 'header.php';
?>

<div class="m-page">
    <div class="m-welcome m-animate" style="background: var(--grad-dark);">
        <div class="m-welcome-eyebrow">👑 Admin Panel</div>
        <div class="m-welcome-name">Halo, <?= mAman($username) ?>!</div>
        <div class="m-welcome-desc">Pantau perpustakaan dari mana saja.</div>
    </div>

    <!-- STAT CARDS -->
    <div class="m-stats m-animate m-animate-delay-1" style="grid-template-columns: repeat(2, 1fr);">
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

    <!-- PERINGATAN PENDING -->
    <?php if ($pendingAcc > 0 || $pendingKembali > 0 || $pendingPerpanjangan > 0): ?>
    <div class="m-section-title m-animate m-animate-delay-2">⚡ Perlu Tindakan</div>
    <?php if ($pendingAcc > 0): ?>
        <a href="../admin-pengguna.php" class="m-card m-animate m-animate-delay-2" style="display: flex; align-items: center; gap: 12px; border-left: 3px solid var(--accent-orange);">
            <div class="m-list-icon" style="background: rgba(234,88,12,0.1); color: var(--accent-orange);">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
            </div>
            <div style="flex: 1;">
                <div style="font-weight: 700; font-size: 14px;"><?= $pendingAcc ?> pendaftar baru</div>
                <div style="font-size: 12px; color: var(--muted);">Menunggu verifikasi akun</div>
            </div>
            <span class="m-pill m-pill-orange"><?= $pendingAcc ?></span>
        </a>
    <?php endif; ?>
    <?php if ($pendingKembali > 0): ?>
        <a href="../admin-pengembalian.php" class="m-card m-animate m-animate-delay-2" style="display: flex; align-items: center; gap: 12px; border-left: 3px solid var(--primary);">
            <div class="m-list-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
            </div>
            <div style="flex: 1;">
                <div style="font-weight: 700; font-size: 14px;"><?= $pendingKembali ?> permintaan kembali</div>
                <div style="font-size: 12px; color: var(--muted);">Ajuan pengembalian buku</div>
            </div>
            <span class="m-pill m-pill-blue"><?= $pendingKembali ?></span>
        </a>
    <?php endif; ?>
    <?php if ($pendingPerpanjangan > 0): ?>
        <a href="../admin-perpanjangan.php" class="m-card m-animate m-animate-delay-2" style="display: flex; align-items: center; gap: 12px; border-left: 3px solid var(--gold);">
            <div class="m-list-icon" style="background: rgba(217,119,6,0.1); color: var(--gold);">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
            </div>
            <div style="flex: 1;">
                <div style="font-weight: 700; font-size: 14px;"><?= $pendingPerpanjangan ?> perpanjangan</div>
                <div style="font-size: 12px; color: var(--muted);">Menunggu persetujuan</div>
            </div>
            <span class="m-pill m-pill-gold"><?= $pendingPerpanjangan ?></span>
        </a>
    <?php endif; ?>
    <?php endif; ?>

    <!-- MENU ADMIN -->
    <div class="m-section-title m-animate m-animate-delay-3">Menu Kelola</div>
    <div class="m-shortcuts m-animate m-animate-delay-3" style="grid-template-columns: repeat(3, 1fr);">
        <a href="../admin-buku.php" class="m-shortcut">
            <div class="m-shortcut-icon"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253"/></svg></div>
            <span class="m-shortcut-label">Data Buku</span>
        </a>
        <a href="../admin-pengguna.php" class="m-shortcut">
            <div class="m-shortcut-icon"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
            <span class="m-shortcut-label">Pengguna</span>
        </a>
        <a href="../admin-transaksi.php" class="m-shortcut">
            <div class="m-shortcut-icon"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg></div>
            <span class="m-shortcut-label">Transaksi</span>
        </a>
        <a href="../admin-pengembalian.php" class="m-shortcut">
            <div class="m-shortcut-icon"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg></div>
            <span class="m-shortcut-label">Kembali</span>
        </a>
        <a href="../admin-perpanjangan.php" class="m-shortcut">
            <div class="m-shortcut-icon"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></div>
            <span class="m-shortcut-label">Perpanjang</span>
        </a>
        <a href="../admin-kunjungan.php" class="m-shortcut">
            <div class="m-shortcut-icon"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></div>
            <span class="m-shortcut-label">Kunjungan</span>
        </a>
    </div>

    <!-- TRANSAKSI TERBARU -->
    <?php if (!empty($trxTerbaru)): ?>
    <div class="m-section-title m-animate m-animate-delay-4">Transaksi Terbaru</div>
    <div class="m-card m-animate m-animate-delay-4">
        <?php foreach ($trxTerbaru as $trx):
            $st = strtolower($trx['status_peminjaman']);
            $pc = match($st) { 'dipinjam'=>'m-pill-blue', 'kembali'=>'m-pill-green', 'pending'=>'m-pill-orange', 'ditolak'=>'m-pill-red', default=>'m-pill-gray' };
        ?>
        <div class="m-list-item">
            <div class="m-list-content">
                <div class="m-list-title"><?= mAman($trx['judul']) ?></div>
                <div class="m-list-sub"><?= mAman($trx['nama_user']) ?> • <?= date('d M', strtotime($trx['tgl_pinjam'])) ?></div>
            </div>
            <span class="m-pill <?= $pc ?>"><?= ucfirst($st) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
