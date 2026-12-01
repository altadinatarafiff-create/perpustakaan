<?php
session_start();
require_once __DIR__ . '/koneksi.php';

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/pilihan.php');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}
$username = $_SESSION['username'] ?? 'Pengunjung';
$role = $_SESSION['level'] ?? 'siswa';
$hurufProfil = strtoupper(substr($username, 0, 1));
$linkProfile = ($role === 'admin') ? 'dashboard_admin.php' : 'dashboard_siswa.php';

function aman($d) { return htmlspecialchars((string)($d ?? ''), ENT_QUOTES, 'UTF-8'); }
require_once __DIR__ . '/pilihan_helper.php';

$cfg = ['eyebrow' => 'Pilihan pustakawan', 'title' => 'Bukan sekadar membaca, tetapi menemukan wawasan baru.', 'description' => 'Temukan rekomendasi buku pilihan yang dapat membantu kegiatan belajar dan menambah pengetahuan.'];
$rC = @mysqli_query($conn, "SELECT eyebrow, title, description FROM pilihan_config WHERE id = 1 LIMIT 1");
if ($rC && ($c = mysqli_fetch_assoc($rC))) {
    if (!empty($c['eyebrow'])) $cfg['eyebrow'] = $c['eyebrow'];
    if (!empty($c['title'])) $cfg['title'] = $c['title'];
    if (!empty($c['description'])) $cfg['description'] = $c['description'];
}
if ($rC) mysqli_free_result($rC);

$picks = pilihan_pustakawan($conn, 3);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pilihan Pustakawan - Skaju Pustaka</title>
<link rel="stylesheet" href="style-skaju-murni.css?v=20261109-table3">

<script>
(function () {
    const savedTheme = localStorage.getItem('theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
        document.documentElement.classList.add('dark');
        document.documentElement.classList.add('dark-mode');
    } else {
        document.documentElement.classList.remove('dark');
        document.documentElement.classList.remove('dark-mode');
    }
})();
</script>

<style>
#pilihan {
    padding-top: 40px;
    padding-bottom: 90px !important;
    min-height: calc(100vh - 350px);
}

.pick-rating {
    font-size: 12px;
    font-weight: 700;
    color: #8a5a00;
    margin: 6px 0 0;
}

.pick-rating .stars {
    color: #e8a100;
    letter-spacing: 1px;
}

/* =========================================================
   DARK MODE PILIHAN PUSTAKAWAN
========================================================= */
html.dark-mode,
html.dark {
    background: #0F172A;
}

html.dark-mode body,
html.dark body {
    background: #0F172A !important;
    color: #F1F5F9 !important;
}

/* WADAH UTAMA & SISI KANAN KARTU BUKU */
html.dark-mode .picks,
html.dark .picks {
    background: #14233C !important;
    border: 1px solid #1E3A5F !important;
}

html.dark-mode .picks-grid-wrap,
html.dark .picks-grid-wrap {
    background: #14233C !important;
    border-color: #1E3A5F !important;
}

/* KARTU BUKU */
html.dark-mode .pick-card,
html.dark .pick-card {
    background: #1B2B48 !important;
    border: 1px solid #283D63 !important;
    color: #F1F5F9 !important;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25) !important;
}

html.dark-mode .pick-card:hover,
html.dark .pick-card:hover {
    border-color: #38BDF8 !important;
    background: #203356 !important;
}

html.dark-mode .pick-card .pick-title,
html.dark .pick-card .pick-title {
    color: #F8FAFC !important;
}

html.dark-mode .pick-card .pick-desc,
html.dark-mode .pick-card .pick-label,
html.dark .pick-card .pick-desc,
html.dark .pick-card .pick-label {
    color: #94A3B8 !important;
}

html.dark-mode .pick-card .pick-link,
html.dark .pick-card .pick-link {
    color: #38BDF8 !important;
}

html.dark-mode .pick-rating,
html.dark .pick-rating {
    color: #fbbf24 !important;
}

html.dark-mode .site-footer-navy,
html.dark .site-footer-navy {
    background: #14233C !important;
    border-top: 1px solid #1E3A5F !important;
}
</style>
</head>
<body id="atas">
<?php 
// Set penanda halaman aktif untuk navbar
$halamanAktifKatalog = 'pilihan';
require __DIR__ . '/navbarkatalog.php'; 
?>

<section id="pilihan" class="section large">
    <div class="container">
        <div class="picks">
            <div class="picks-side">
                <p class="picks-eyebrow"><?= aman($cfg['eyebrow']); ?></p>
                <h2 class="picks-title"><?= aman($cfg['title']); ?></h2>
                <p class="picks-desc"><?= aman($cfg['description']); ?></p>
                <a href="katalog.php" class="btn btn-gold on-dark">Lihat katalog</a>
            </div>
            <div class="picks-grid-wrap">
                <?php if (empty($picks)): ?>
                    <p style="color:#60748c;">Belum ada buku pilihan.</p>
                <?php else: ?>
                    <?php foreach ($picks as $b): ?>
                    <div class="pick-card">
                        <img src="<?= aman(skaju_cover_url($b)); ?>" alt="Cover <?= aman($b['judul']); ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= skaju_cover_fallback(); ?>'">
                        <p class="pick-label"><?= aman(pilihan_label_sumber($b['sumber'] ?? 'manual')); ?></p>
                        <p class="pick-title"><?= aman($b['judul']); ?></p>
                        <p class="pick-rating"><span class="stars"><?= pilihan_bintang($b['rata'] ?? null); ?></span> <?= aman(pilihan_teks_rating($b['rata'] ?? null, (int)($b['total_ulasan'] ?? 0))); ?></p>
                        <p class="pick-desc">Buku karya <?= aman($b['penulis']); ?>.</p>
                        <a href="detail-buku.php?id=<?= (int)$b['BukuID']; ?>" class="pick-link">Lihat detail dan rating</a>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- ==================== FOOTER ==================== -->
<footer class="site-footer site-footer-navy">
    <div class="container footer-navy-grid">
        <div>
            <a href="#atas" class="footer-navy-brand" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                <img 
                    src="pic/logo-skaju.png" 
                    alt="Logo Skaju Pustaka" 
                    style="width: 46px; height: 46px; object-fit: contain; display: block; border: 0; outline: none;" 
                    onerror="this.src='logo-skaju.png'"
                >
                <span>
                    <span class="footer-navy-name">Skaju Pustaka</span>
                    <span class="footer-navy-sub">SMK Negeri 7 Batam</span>
                </span>
            </a>
            <p class="footer-navy-desc">
                Perpustakaan digital sekolah untuk menemukan koleksi buku, informasi, dan kegiatan literasi.
            </p>
            <ul class="footer-navy-list">
                <li class="footer-navy-row">
                    <span class="footer-dot" aria-hidden="true" style="width:8px; height:8px; border-radius:50%; background:#F97316; display:inline-block; margin-top:6px;"></span>
                    <span><strong>Lokasi:</strong> Samping Lab TKJ, SMK Negeri 7 Batam</span>
                </li>
                <li class="footer-navy-row">
                    <span class="footer-dot" aria-hidden="true" style="width:8px; height:8px; border-radius:50%; background:#F97316; display:inline-block; margin-top:6px;"></span>
                    <span><strong>Jam buka:</strong> Senin sampai Jumat, 07.00 sampai 15.30 WIB</span>
                </li>
            </ul>
        </div>

        <nav aria-label="Layanan perpustakaan">
            <h2 class="footer-navy-heading" style="color:#F59E0B; font-weight:700; text-transform:uppercase; font-size:13px; margin-bottom:16px;">Layanan</h2>
            <ul class="footer-navy-list">
                <li class="footer-navy-row">
                    <span>Maksimal 3 buku selama 7 hari</span>
                </li>
                <li class="footer-navy-row">
                    <span>Verifikasi dengan kartu pelajar</span>
                </li>
                <li>
                    <a href="#pilihan" class="footer-navy-link">Pilihan pustakawan</a>
                </li>
                <li>
                    <a href="index.php#baru" class="footer-navy-link">Buku baru per rak</a>
                </li>
            </ul>
        </nav>

        <nav aria-label="Tautan cepat">
            <h2 class="footer-navy-heading" style="color:#F59E0B; font-weight:700; text-transform:uppercase; font-size:13px; margin-bottom:16px;">Tautan</h2>
            <ul class="footer-navy-list">
                <li>
                    <a href="index.php" class="footer-navy-link">Beranda</a>
                </li>
                <li>
                    <a href="katalog.php" class="footer-navy-link">Katalog buku</a>
                </li>
                <li>
                    <a href="riwayat-peminjaman.php" class="footer-navy-link">Riwayat peminjaman</a>
                </li>
                <li>
                    <a href="kunjungan-siswa.php" class="footer-navy-link">Kunjungan saya</a>
                </li>
            </ul>
        </nav>
    </div>

    <div class="container footer-navy-bottom" style="margin-top:35px; padding:20px 0;">
        <div>
            <p class="footer-navy-title">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
            <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
        </div>
        <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
    </div>
</footer>

<script>
function updateThemeIcons(isDark) {
    const sunIcon = document.getElementById('sunIcon');
    const moonIcon = document.getElementById('moonIcon');
    if (!sunIcon || !moonIcon) return;

    if (isDark) {
        sunIcon.style.display = 'block';
        moonIcon.style.display = 'none';
    } else {
        sunIcon.style.display = 'none';
        moonIcon.style.display = 'block';
    }
}

function toggleTheme() {
    const html = document.documentElement;
    const isDark = html.classList.contains('dark') || html.classList.contains('dark-mode');

    if (isDark) {
        html.classList.remove('dark');
        html.classList.remove('dark-mode');
        localStorage.setItem('theme', 'light');
        updateThemeIcons(false);
    } else {
        html.classList.add('dark');
        html.classList.add('dark-mode');
        localStorage.setItem('theme', 'dark');
        updateThemeIcons(true);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const html = document.documentElement;
    const isDark = html.classList.contains('dark') || html.classList.contains('dark-mode');
    updateThemeIcons(isDark);
});
</script>
</body>
</html>