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

$cfg = ['eyebrow' => 'Pilihan pustakawan', 'title' => 'Bukan sekadar membaca, tetapi menemukan wawasan baru.', 'description' => 'Temukan rekomendasi buku pilihan yang dapat membantu kegiatan belajar dan menambah pengetahuan.'];
$rC = @mysqli_query($conn, "SELECT eyebrow, title, description FROM pilihan_config WHERE id = 1 LIMIT 1");
if ($rC && ($c = mysqli_fetch_assoc($rC))) {
    if (!empty($c['eyebrow'])) $cfg['eyebrow'] = $c['eyebrow'];
    if (!empty($c['title'])) $cfg['title'] = $c['title'];
    if (!empty($c['description'])) $cfg['description'] = $c['description'];
}
if ($rC) mysqli_free_result($rC);

$picks = [];
$rP = @mysqli_query($conn, "SELECT BukuID, judul, penulis, cover_path FROM buku WHERE is_pilihan = 1 ORDER BY BukuID DESC LIMIT 3");
if ($rP) { while ($r = mysqli_fetch_assoc($rP)) $picks[] = $r; mysqli_free_result($rP); }
if (empty($picks)) {
    $rF = @mysqli_query($conn, "SELECT BukuID, judul, penulis, cover_path FROM buku WHERE stok > 0 ORDER BY BukuID DESC LIMIT 3");
    if ($rF) { while ($r = mysqli_fetch_assoc($rF)) $picks[] = $r; mysqli_free_result($rF); }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pilihan Pustakawan - Perpus Skaju</title>
<link rel="stylesheet" href="style-skaju-murni.css?v=20261002-status">
</head>
<body>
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
                        <p class="pick-label">Pilihan pustakawan</p>
                        <p class="pick-title"><?= aman($b['judul']); ?></p>
                        <p class="pick-desc">Buku karya <?= aman($b['penulis']); ?>.</p>
                        <a href="katalog.php" class="pick-link">Cek di katalog</a>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
</body>
</html>
