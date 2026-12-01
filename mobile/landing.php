<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/helper.php';

if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    header("Location: index.php");
    exit;
}

// Ambil 3 buku populer untuk pratinjau di landing mobile
$koleksiSample = [];
$r = @mysqli_query($conn,
    "SELECT BukuID, judul, penulis, kategori, stok, cover_path, cover_mime, cover_updated
     FROM buku ORDER BY BukuID DESC LIMIT 6"
);
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $koleksiSample[] = $row;
    }
    mysqli_free_result($r);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#2563EB">
    <title>Skaju Pustaka - SMK Negeri 7 Batam</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style-mobile.css?v=20261129">
    <script>
        (function(){
            var t = localStorage.getItem('theme');
            if (t === 'dark' || (!t && matchMedia('(prefers-color-scheme:dark)').matches)) {
                document.documentElement.classList.add('dark');
                document.documentElement.classList.add('dark-mode');
            }
        })();
    </script>
</head>
<body style="padding-bottom: 24px;">

<header class="m-header">
    <a href="landing.php" class="m-header-brand">
        <img src="../pic/logo-skaju.png" alt="Logo Skaju Pustaka" class="m-header-logo" onerror="this.style.display='none'">
        <div>
            <div class="m-header-title">Skaju Pustaka</div>
            <div class="m-header-sub">Perpustakaan Digital</div>
        </div>
    </a>

    <div class="m-header-actions">
        <a href="daftar.php" class="m-btn m-btn-primary m-btn-sm">Daftar</a>
        <a href="login.php" class="m-btn m-btn-outline m-btn-sm">Masuk</a>
        <button type="button" class="m-icon-btn m-theme-btn" onclick="toggleDark()" aria-label="Ganti mode tampilan">
            <i class="bi bi-sun sun-icon" style="display:none"></i>
            <i class="bi bi-moon moon-icon"></i>
        </button>
    </div>
</header>

<section class="m-landing-hero">
    <div class="m-page" style="padding: 0;">
        <span class="m-pill m-pill-blue" style="margin-bottom: 10px;">SMK Negeri 7 Batam</span>
        <h1 style="font-family: var(--font-display); font-weight: 800; font-size: 26px; line-height: 1.2; margin: 0 0 10px; color: var(--navy);" class="m-landing-h1">
            Pusat Literatur, Ilmu, dan Diskusi Siswa.
        </h1>
        <p style="font-size: 13.5px; color: var(--muted); line-height: 1.55; margin: 0 0 16px;">
            Akses koleksi buku pelajaran, fiksi, dan referensi ilmiah untuk mendukung kegiatan belajar secara terstruktur.
        </p>

        <div style="display: flex; gap: 10px;">
            <a href="login.php" class="m-btn m-btn-primary" style="flex: 1;">Masuk Anggota</a>
            <a href="daftar.php" class="m-btn m-btn-outline" style="flex: 1;">Daftar Baru</a>
        </div>

        <?php if (!empty($koleksiSample)): ?>
        <div class="m-landing-covers">
            <?php foreach (array_slice($koleksiSample, 0, 3) as $bk): ?>
                <img src="<?= mAman(mCoverUrl($bk)) ?>" alt="Cover <?= mAman($bk['judul']) ?>" onerror="this.onerror=null;this.src='<?= mAman(mCoverFallback()) ?>'">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<div class="m-page">
    <div class="m-section-title">Layanan Perpustakaan</div>
    <div class="m-stats m-stats-2" style="margin-bottom: 12px;">
        <div class="m-card" style="margin: 0; padding: 14px;">
            <div style="font-weight: 700; font-size: 13.5px; margin-bottom: 4px;">Peminjaman Mudah</div>
            <div style="font-size: 12px; color: var(--muted);">Ajukan pinjam buku langsung lewat akun siswa.</div>
        </div>
        <div class="m-card" style="margin: 0; padding: 14px;">
            <div style="font-weight: 700; font-size: 13.5px; margin-bottom: 4px;">Katalog Digital</div>
            <div style="font-size: 12px; color: var(--muted);">Cek ketersediaan stok buku secara langsung.</div>
        </div>
        <div class="m-card" style="margin: 0; padding: 14px;">
            <div style="font-weight: 700; font-size: 13.5px; margin-bottom: 4px;">Kunjungan Kelas</div>
            <div style="font-size: 12px; color: var(--muted);">Jadwalkan kunjungan belajar bersama kelas.</div>
        </div>
        <div class="m-card" style="margin: 0; padding: 14px;">
            <div style="font-weight: 700; font-size: 13.5px; margin-bottom: 4px;">Poin Literasi</div>
            <div style="font-size: 12px; color: var(--muted);">Kumpulkan poin dari baca buku dan ulasan.</div>
        </div>
    </div>

    <?php if (!empty($koleksiSample)): ?>
    <div class="m-section-title">Koleksi Terbaru</div>
    <div class="m-book-grid">
        <?php foreach ($koleksiSample as $bk): ?>
        <a href="login.php" class="m-book-card">
            <div class="m-book-cover-wrap">
                <img src="<?= mAman(mCoverUrl($bk)) ?>" alt="Cover <?= mAman($bk['judul']) ?>" class="m-book-cover" loading="lazy" onerror="this.onerror=null;this.src='<?= mAman(mCoverFallback()) ?>'">
            </div>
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

    <div class="m-section-title">Informasi Layanan</div>
    <div class="m-card">
        <div class="m-table-row">
            <span class="m-table-label">Lokasi</span>
            <span class="m-table-value">Samping Lab TKJ, SMKN 7 Batam</span>
        </div>
        <div class="m-table-row">
            <span class="m-table-label">Jam Buka</span>
            <span class="m-table-value">Senin – Jumat, 07.00 – 15.30 WIB</span>
        </div>
        <div class="m-table-row">
            <span class="m-table-label">Batas Pinjam</span>
            <span class="m-table-value">Maks. 3 buku selama 7 hari</span>
        </div>
    </div>

    <div style="text-align: center; margin-top: 16px;">
        <a href="tentang.php" class="m-btn m-btn-outline m-btn-sm m-btn-block" style="margin-bottom: 12px;">
            <i class="bi bi-people"></i>
            <span>Tentang Kami</span>
        </a>
        <a href="../Landing.php?desktop=1" style="color: var(--muted); font-size: 12.5px; display: inline-flex; align-items: center; gap: 6px;">
            <i class="bi bi-display"></i>
            <span>Buka Versi Desktop</span>
        </a>
    </div>
</div>

<script>
function toggleDark() {
    var d = document.documentElement.classList.toggle('dark');
    document.documentElement.classList.toggle('dark-mode', d);
    localStorage.setItem('theme', d ? 'dark' : 'light');
    updateIcons();
}
function updateIcons() {
    var isDark = document.documentElement.classList.contains('dark');
    document.querySelectorAll('.sun-icon').forEach(function(e){ e.style.display = isDark ? 'inline-block' : 'none'; });
    document.querySelectorAll('.moon-icon').forEach(function(e){ e.style.display = isDark ? 'none' : 'inline-block'; });
}
updateIcons();
</script>
<style>
html.dark .m-landing-h1, html.dark-mode .m-landing-h1 { color: #F1F5F9 !important; }
</style>
</body>
</html>
