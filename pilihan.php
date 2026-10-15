<?php
session_start();
require_once __DIR__ . '/koneksi.php';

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
<title>Pilihan Pustakawan - Perpus Skaju</title>
<link rel="stylesheet" href="style-skaju-murni.css?v=20261002-status">
<style>
.pick-rating{font-size:12px;font-weight:700;color:#8a5a00;margin:6px 0 0;}
.pick-rating .stars{color:#e8a100;letter-spacing:1px;}
html.dark-mode .pick-rating{color:#fbbf24 !important;}
</style>
</head>
<body id="atas">
<?php require __DIR__ . '/navbarkatalog.php'; ?>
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
                        <?php if (!empty($b['cover_path'])): ?>
                        <img src="<?= aman($b['cover_path']); ?>" alt="Cover <?= aman($b['judul']); ?>" loading="lazy" onerror="this.style.display='none'">
                        <?php endif; ?>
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

            <a href="#atas" class="footer-navy-brand">
                <img src="pic/logobuk.jpg" alt="Logo Perpustakaan Skaju" class="footer-navy-logo">
                <span>
                    <span class="footer-navy-name">Perpustakaan Skaju</span>
                    <span class="footer-navy-sub">SMK Negeri 7 Batam</span>
                </span>
            </a>

            <p class="footer-navy-desc">
                Perpustakaan digital sekolah untuk
                menemukan koleksi buku, informasi,
                dan kegiatan literasi.
            </p>

            <ul class="footer-navy-list">

                <li class="footer-navy-row">
                    <span class="footer-dot" aria-hidden="true"></span>
                    <span><strong>Lokasi:</strong> Samping Lab TKJ, SMK Negeri 7 Batam</span>
                </li>

                <li class="footer-navy-row">
                    <span class="footer-dot" aria-hidden="true"></span>
                    <span><strong>Jam buka:</strong> Senin sampai Jumat, 07.00 sampai 15.30 WIB</span>
                </li>

            </ul>

        </div>


        <nav aria-label="Layanan perpustakaan">

            <h2 class="footer-navy-heading">Layanan</h2>

            <ul class="footer-navy-list">

                <li class="footer-navy-row">
                    <span class="footer-dot" aria-hidden="true"></span>
                    <span>Maksimal 3 buku selama 7 hari</span>
                </li>

                <li class="footer-navy-row">
                    <span class="footer-dot" aria-hidden="true"></span>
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

            <h2 class="footer-navy-heading">Tautan</h2>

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


    <div class="container footer-navy-bottom">

        <div>
            <p class="footer-navy-title">Perpustakaan Skaju, Platform Digital SMK Negeri 7 Batam</p>
            <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
        </div>

        <a href="#atas" class="footer-navy-top">Kembali ke atas ↑</a>

    </div>

</footer>

</body>
</html>
