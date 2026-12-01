<?php
$pageTitle = 'Tentang Kami';
$activePage = 'beranda';
include 'header.php';

$anggotaTim = [
    ['nama' => 'Altadinata Rafif', 'foto' => '../pic/anggota/rafif.jpg'],
    ['nama' => 'Azizah Nurul Priyaningtyas', 'foto' => '../pic/anggota/nurul.jpg'],
    ['nama' => 'Gladys Gracesia Comely', 'foto' => ''],
    ['nama' => 'Sakha Bima', 'foto' => '../pic/anggota/sakha.jpg'],
    ['nama' => 'Reza Adhi Candra', 'foto' => '../pic/anggota/reza.jpg'],
];

function mInisial($nama) {
    $kata = preg_split('/\s+/', trim((string)$nama));
    $huruf = '';
    foreach (array_slice($kata, 0, 2) as $k) {
        if ($k !== '') $huruf .= strtoupper(substr($k, 0, 1));
    }
    return $huruf !== '' ? $huruf : '?';
}
?>

<div class="m-page">
    <div class="m-back-row">
        <a href="index.php" class="m-btn m-btn-ghost m-btn-sm" style="padding-left: 0;">
            <i class="bi bi-arrow-left"></i>
            <span>Beranda</span>
        </a>
        <a href="pilihan.php" class="m-section-link">Pilihan Pustakawan &rarr;</a>
    </div>

    <div class="m-welcome">
        <div class="m-welcome-eyebrow">Tentang Kami</div>
        <div class="m-welcome-name">Tim di balik Skaju Pustaka</div>
        <div class="m-welcome-desc">
            Perpustakaan digital SMK Negeri 7 Batam yang dikembangkan oleh KK Kelompok 3
            untuk memudahkan siswa menemukan koleksi, meminjam buku, dan mengikuti kegiatan perpustakaan.
        </div>
    </div>

    <div class="m-stats">
        <div class="m-stat">
            <div class="m-stat-number">5</div>
            <div class="m-stat-label">Anggota tim</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number">2026</div>
            <div class="m-stat-label">Tahun pengembangan</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number">3</div>
            <div class="m-stat-label">Buku maksimal</div>
        </div>
    </div>

    <div class="m-section-title">Pembimbing</div>
    <div class="m-card">
        <div class="m-list-item" style="padding-top: 0;">
            <div class="m-list-icon"><i class="bi bi-mortarboard"></i></div>
            <div class="m-list-content">
                <div class="m-list-title">Debby Fransurya, S.Kom., Gr.</div>
                <div class="m-list-sub">SMK Negeri 7 Batam</div>
            </div>
        </div>
    </div>

    <div class="m-section-title">Anggota Tim Pengembang</div>
    <?php foreach ($anggotaTim as $orang): ?>
        <div class="m-card" style="display: flex; gap: 12px; align-items: center;">
            <div style="width: 56px; height: 56px; flex: 0 0 56px; border-radius: 14px; overflow: hidden; background: var(--primary-light, #EAF0F7); display: flex; align-items: center; justify-content: center; font-weight: 800; color: var(--primary); font-size: 18px;">
                <?php if ($orang['foto'] !== '' && file_exists(__DIR__ . '/' . $orang['foto'])): ?>
                    <img src="<?= mAman($orang['foto']) ?>" alt="Foto <?= mAman($orang['nama']) ?>" style="width: 100%; height: 100%; object-fit: cover; object-position: top;" loading="lazy">
                <?php else: ?>
                    <?= mAman(mInisial($orang['nama'])) ?>
                <?php endif; ?>
            </div>
            <div style="min-width: 0;">
                <div style="font-weight: 800; font-size: 14px; line-height: 1.3; overflow-wrap: anywhere;"><?= mAman($orang['nama']) ?></div>
                <div style="font-size: 12px; color: var(--muted); margin-top: 2px;">Anggota Tim Pengembang</div>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="m-section-title">Informasi perpustakaan</div>
    <div class="m-card">
        <div class="m-table-row">
            <span class="m-table-label">Lokasi</span>
            <span class="m-table-value">Samping Lab TKJ, SMK Negeri 7 Batam</span>
        </div>
        <div class="m-table-row">
            <span class="m-table-label">Jam buka</span>
            <span class="m-table-value">Senin sampai Jumat, 07.00 sampai 15.30 WIB</span>
        </div>
        <div class="m-table-row">
            <span class="m-table-label">Batas pinjam</span>
            <span class="m-table-value">Maksimal 3 buku selama 7 hari</span>
        </div>
    </div>

    <a href="katalog.php" class="m-btn m-btn-primary m-btn-block" style="margin-top: 16px;">
        <i class="bi bi-book"></i>
        <span>Jelajahi katalog buku</span>
    </a>
</div>

<?php include 'footer.php'; ?>
