<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_telepon.php';
require_once __DIR__ . '/helper.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php"); exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);
$role   = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');
$isAdmin = ($role === 'admin');

$bukuID = (int)($_GET['id'] ?? 0);
if ($bukuID <= 0) { header("Location: katalog.php"); exit; }

$buku = null;
$stmt = mysqli_prepare($conn, "SELECT BukuID, judul, penulis, kategori, stok, cover_path, cover_mime, cover_updated, deskripsi, penerbit, tahun_terbit, isbn, halaman, bahasa FROM buku WHERE BukuID = ? LIMIT 1");
if ($stmt) { mysqli_stmt_bind_param($stmt,"i",$bukuID); mysqli_stmt_execute($stmt); $r=mysqli_stmt_get_result($stmt); if($r) $buku=mysqli_fetch_assoc($r); mysqli_stmt_close($stmt); }
if (!$buku) { header("Location: katalog.php"); exit; }

$statusTelp = (!$isAdmin) ? ambilStatusTelepon($conn, $userID) : ['terverifikasi' => true, 'telepon' => ''];

$avgRating = 0; $totalUlasan = 0;
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total, AVG(rating) AS rata FROM ulasan WHERE BukuID = ?");
if ($stmt) { mysqli_stmt_bind_param($stmt,"i",$bukuID); mysqli_stmt_execute($stmt); $r=mysqli_stmt_get_result($stmt); if($r && ($row=mysqli_fetch_assoc($r))) { $totalUlasan=(int)$row['total']; $avgRating=$row['rata']!==null?(float)$row['rata']:0; } mysqli_stmt_close($stmt); }

$statusPinjam = null;
$stmt = mysqli_prepare($conn, "SELECT status_peminjaman FROM peminjaman WHERE UserID = ? AND BukuID = ? AND status_peminjaman IN ('pending','dipinjam') ORDER BY PeminjamanID DESC LIMIT 1");
if ($stmt) { mysqli_stmt_bind_param($stmt,"ii",$userID,$bukuID); mysqli_stmt_execute($stmt); mysqli_stmt_bind_result($stmt,$tmp); if(mysqli_stmt_fetch($stmt)) $statusPinjam=$tmp; mysqli_stmt_close($stmt); }

$pernahPinjam = false;
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE UserID = ? AND BukuID = ? AND status_peminjaman IN ('dipinjam','kembali','hilang')");
if ($stmt) { mysqli_stmt_bind_param($stmt,"ii",$userID,$bukuID); mysqli_stmt_execute($stmt); $r=mysqli_stmt_get_result($stmt); if($r && ($row=mysqli_fetch_assoc($r))) $pernahPinjam=((int)$row['total'])>0; mysqli_stmt_close($stmt); }

$ulasanSaya = null;
$stmt = mysqli_prepare($conn, "SELECT UlasanID, rating, komentar FROM ulasan WHERE BukuID = ? AND UserID = ? LIMIT 1");
if ($stmt) { mysqli_stmt_bind_param($stmt,"ii",$bukuID,$userID); mysqli_stmt_execute($stmt); $r=mysqli_stmt_get_result($stmt); if($r) $ulasanSaya=mysqli_fetch_assoc($r); mysqli_stmt_close($stmt); }

$daftarUlasan = [];
$stmt = mysqli_prepare($conn, "SELECT u.UlasanID, u.rating, u.komentar, u.is_pinned, u.created_at, us.nama, us.kelas FROM ulasan u JOIN user us ON us.UserID = u.UserID WHERE u.BukuID = ? ORDER BY u.is_pinned DESC, u.created_at DESC LIMIT 30");
if ($stmt) { mysqli_stmt_bind_param($stmt,"i",$bukuID); mysqli_stmt_execute($stmt); $r=mysqli_stmt_get_result($stmt); if($r) while($row=mysqli_fetch_assoc($r)) $daftarUlasan[]=$row; mysqli_stmt_close($stmt); }

$cover = mCoverUrl($buku);
$pesan = $_GET['pesan'] ?? '';
$tipePesan = $_GET['tipe'] ?? 'ok';

$pageTitle = $buku['judul'];
$activePage = 'katalog';
include 'header.php';
?>

<div class="m-page">
    <div class="m-back-row">
        <a href="katalog.php" class="m-btn m-btn-ghost m-btn-sm" style="padding-left: 0;">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Katalog</span>
        </a>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="m-alert <?= $tipePesan === 'gagal' ? 'm-alert-error' : 'm-alert-success' ?>">
            <i class="bi <?= $tipePesan === 'gagal' ? 'bi-exclamation-circle' : 'bi-check-circle' ?>"></i>
            <span><?= mAman($pesan) ?></span>
        </div>
    <?php endif; ?>

    <div id="actionFeedback" style="display:none;"></div>

    <?php if (!$isAdmin && defined('VERIFIKASI_TELEPON_WAJIB') && VERIFIKASI_TELEPON_WAJIB && !$statusTelp['terverifikasi']): ?>
        <div class="m-alert m-alert-warning" role="alert">
            <i class="bi bi-exclamation-circle"></i>
            <div>
                <strong>Peminjaman belum aktif.</strong>
                <?= $statusTelp['telepon'] === ''
                    ? 'Nomor telepon akunmu belum diisi.'
                    : 'Nomor telepon akunmu belum diverifikasi admin.'; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="m-card">
        <div class="m-detail-hero" style="margin-bottom: 14px;">
            <img src="<?= mAman($cover) ?>" alt="Cover <?= mAman($buku['judul']) ?>" class="m-detail-cover" onerror="this.onerror=null;this.src='<?= mAman(mCoverFallback()) ?>'">
            <div class="m-detail-head-info">
                <?php if (!empty($buku['kategori'])): ?>
                    <span class="m-detail-cat"><?= mAman($buku['kategori']) ?></span>
                <?php endif; ?>
                <h1 class="m-detail-title"><?= mAman($buku['judul']) ?></h1>
                <div class="m-detail-author"><?= mAman($buku['penulis']) ?></div>
                <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                    <span class="m-pill m-pill-gold">
                        <i class="bi bi-star-fill" style="font-size:10px;"></i>
                        <?= $totalUlasan > 0 ? number_format($avgRating, 1, ',', '.') : '0,0' ?> (<?= $totalUlasan ?>)
                    </span>
                    <span class="m-pill <?= (int)$buku['stok'] > 0 ? 'm-pill-green' : 'm-pill-red' ?>">
                        <?= (int)$buku['stok'] > 0 ? 'Stok ' . (int)$buku['stok'] : 'Stok habis' ?>
                    </span>
                </div>
            </div>
        </div>

        <?php if (!$isAdmin): ?>
            <div id="loanActionWrap">
                <?php if ($statusPinjam === 'pending'): ?>
                    <button type="button" id="batalBtn" data-id="<?= $bukuID ?>" class="m-btn m-btn-warning m-btn-block">
                        <i class="bi bi-clock"></i>
                        <span>Batalkan Pengajuan</span>
                    </button>
                <?php elseif ($statusPinjam === 'dipinjam'): ?>
                    <button type="button" class="m-btn m-btn-success m-btn-block" disabled>
                        <i class="bi bi-check-circle"></i>
                        <span>Sedang Dipinjam</span>
                    </button>
                <?php elseif ((int)$buku['stok'] > 0): ?>
                    <button type="button" id="pinjamBtn" data-id="<?= $bukuID ?>" class="m-btn m-btn-primary m-btn-block">
                        <i class="bi bi-bookmark-plus"></i>
                        <span>Ajukan Peminjaman</span>
                    </button>
                <?php else: ?>
                    <button type="button" class="m-btn m-btn-outline m-btn-block" disabled>Stok Habis</button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="m-detail-meta">
        <div class="m-detail-meta-item">
            <div class="m-detail-meta-label">Stok</div>
            <div class="m-detail-meta-value" style="color: <?= (int)$buku['stok'] > 0 ? 'var(--success)' : 'var(--danger)' ?>;"><?= (int)$buku['stok'] ?></div>
        </div>
        <div class="m-detail-meta-item">
            <div class="m-detail-meta-label">Tahun</div>
            <div class="m-detail-meta-value"><?= !empty($buku['tahun_terbit']) ? (int)$buku['tahun_terbit'] : '-' ?></div>
        </div>
        <div class="m-detail-meta-item">
            <div class="m-detail-meta-label">Halaman</div>
            <div class="m-detail-meta-value"><?= !empty($buku['halaman']) ? (int)$buku['halaman'] : '-' ?></div>
        </div>
        <div class="m-detail-meta-item">
            <div class="m-detail-meta-label">Bahasa</div>
            <div class="m-detail-meta-value"><?= mAman($buku['bahasa'] ?? 'ID') ?></div>
        </div>
    </div>

    <div class="m-card">
        <?php if (!empty($buku['penerbit'])): ?>
        <div class="m-table-row">
            <span class="m-table-label">Penerbit</span>
            <span class="m-table-value"><?= mAman($buku['penerbit']) ?></span>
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
            <span class="m-table-value"><?= mAman($buku['kategori'] ?: '-') ?></span>
        </div>
        <div class="m-table-row">
            <span class="m-table-label">Batas Pinjam</span>
            <span class="m-table-value">Maks. 7 hari</span>
        </div>
    </div>

    <div class="m-section-title">Deskripsi</div>
    <div class="m-card">
        <p style="font-size: 13px; line-height: 1.65; color: var(--muted); margin: 0;">
            <?= !empty($buku['deskripsi']) ? nl2br(mAman($buku['deskripsi'])) : 'Deskripsi belum tersedia untuk buku ini.' ?>
        </p>
    </div>

    <!-- ULASAN & RATING -->
    <div class="m-section-title" id="ulasan">Ulasan (<?= $totalUlasan ?>)</div>

    <?php if (!$isAdmin): ?>
        <?php if ($pernahPinjam): ?>
        <div class="m-card">
            <div style="font-weight: 700; font-size: 14px; margin-bottom: 10px;">
                <?= $ulasanSaya ? 'Ulasan Kamu (Bisa Diubah)' : 'Beri Rating & Ulasan' ?>
            </div>
            <form method="POST" action="../aksi_ulasan.php" id="formUlasanMobile">
                <input type="hidden" name="action" value="simpan">
                <input type="hidden" name="buku_id" value="<?= $bukuID ?>">
                <input type="hidden" name="redirect" value="mobile">
                <?php $nilaiAwal = (int)($ulasanSaya['rating'] ?? 0); ?>
                <div class="m-star-input" role="radiogroup" aria-label="Pilih bintang 1 sampai 5">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <button type="button" class="m-star-btn<?= $nilaiAwal >= $i ? ' on' : '' ?>" data-nilai="<?= $i ?>" aria-label="<?= $i ?> bintang">
                            <i class="bi <?= $nilaiAwal >= $i ? 'bi-star-fill' : 'bi-star' ?>"></i>
                        </button>
                    <?php endfor; ?>
                </div>
                <input type="hidden" name="rating" id="inputRating" value="<?= $nilaiAwal ?>">
                <div class="m-form-group">
                    <textarea name="komentar" maxlength="1000" class="m-form-textarea" placeholder="Ceritakan pendapatmu tentang buku ini..."><?= mAman($ulasanSaya['komentar'] ?? '') ?></textarea>
                </div>
                <div style="display: flex; gap: 8px;">
                    <button type="submit" class="m-btn m-btn-primary m-btn-sm" style="flex: 1;">Simpan Ulasan</button>
                    <?php if ($ulasanSaya): ?>
                        <button type="submit" form="formHapusUlasan" class="m-btn m-btn-danger-outline m-btn-sm" onclick="return confirm('Hapus ulasan kamu?')">Hapus</button>
                    <?php endif; ?>
                </div>
            </form>
            <?php if ($ulasanSaya): ?>
                <form method="POST" action="../aksi_ulasan.php" id="formHapusUlasan" style="display: none;">
                    <input type="hidden" name="action" value="hapus">
                    <input type="hidden" name="buku_id" value="<?= $bukuID ?>">
                    <input type="hidden" name="redirect" value="mobile">
                </form>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="m-card" style="font-size: 12.5px; color: var(--muted);">
            Rating dan ulasan dapat diberikan setelah kamu meminjam buku ini.
        </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (empty($daftarUlasan)): ?>
        <div class="m-empty" style="padding: 24px 16px;">
            <div class="m-empty-text" style="font-size: 13px; color: var(--muted); font-weight: 500;">Belum ada ulasan untuk buku ini.</div>
        </div>
    <?php else: ?>
        <?php foreach ($daftarUlasan as $ul): $isPinned = ((int)($ul['is_pinned'] ?? 0) === 1); ?>
        <div class="m-card">
            <div class="m-card-header">
                <div class="m-avatar" style="width: 32px; height: 32px; font-size: 12px;">
                    <?= mAman(strtoupper(substr($ul['nama'] ?? '?', 0, 1))) ?>
                </div>
                <div style="flex: 1; min-width: 0;">
                    <div style="font-weight: 700; font-size: 13px;">
                        <?= mAman($ul['nama']) ?>
                        <?php if ($isPinned): ?>
                            <span class="m-pill m-pill-gold" style="margin-left: 4px; font-size: 9.5px;">Disematkan</span>
                        <?php endif; ?>
                    </div>
                    <div style="font-size: 11px; color: var(--muted);"><?= mAman($ul['kelas'] ?: 'Anggota') ?> &middot; <?= date('d M Y', strtotime($ul['created_at'])) ?></div>
                </div>
                <span class="m-pill m-pill-gold"><i class="bi bi-star-fill" style="font-size:9px;"></i> <?= (int)$ul['rating'] ?></span>
            </div>
            <?php if (!empty($ul['komentar'])): ?>
                <p style="font-size: 13px; color: var(--muted); margin: 0; line-height: 1.5;"><?= nl2br(mAman($ul['komentar'])) ?></p>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
                <div style="display: flex; gap: 8px; margin-top: 10px;">
                    <form method="POST" action="../aksi_ulasan.php" style="flex: 1;">
                        <input type="hidden" name="buku_id" value="<?= $bukuID ?>">
                        <input type="hidden" name="ulasan_id" value="<?= (int)$ul['UlasanID'] ?>">
                        <input type="hidden" name="redirect" value="mobile">
                        <input type="hidden" name="action" value="<?= $isPinned ? 'unpin' : 'pin' ?>">
                        <button type="submit" class="m-btn m-btn-outline m-btn-sm m-btn-block"><?= $isPinned ? 'Lepas Sematan' : 'Sematkan' ?></button>
                    </form>
                    <form method="POST" action="../aksi_ulasan.php" onsubmit="return confirm('Hapus ulasan ini?')">
                        <input type="hidden" name="action" value="hapus_ulasan">
                        <input type="hidden" name="buku_id" value="<?= $bukuID ?>">
                        <input type="hidden" name="ulasan_id" value="<?= (int)$ul['UlasanID'] ?>">
                        <input type="hidden" name="redirect" value="mobile">
                        <button type="submit" class="m-btn m-btn-danger-outline m-btn-sm">Hapus</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
(function() {
    var inputRating = document.getElementById('inputRating');
    var starBtns = document.querySelectorAll('.m-star-btn');
    if (inputRating && starBtns.length) {
        var nilai = parseInt(inputRating.value || '0', 10);
        function renderStars() {
            starBtns.forEach(function(b) {
                var v = parseInt(b.dataset.nilai, 10);
                var on = v <= nilai;
                b.classList.toggle('on', on);
                b.innerHTML = '<i class="bi ' + (on ? 'bi-star-fill' : 'bi-star') + '"></i>';
            });
        }
        starBtns.forEach(function(b) {
            b.addEventListener('click', function() {
                nilai = parseInt(b.dataset.nilai, 10);
                inputRating.value = String(nilai);
                renderStars();
            });
        });
        var formUlasan = document.getElementById('formUlasanMobile');
        if (formUlasan) {
            formUlasan.addEventListener('submit', function(e) {
                if (!nilai || nilai < 1 || nilai > 5) {
                    e.preventDefault();
                    alert('Pilih rating bintang 1 sampai 5 dulu.');
                }
            });
        }
    }

    var feedback = document.getElementById('actionFeedback');
    function showMsg(msg, ok) {
        feedback.className = 'm-alert ' + (ok ? 'm-alert-success' : 'm-alert-error');
        feedback.innerHTML = '<i class="bi ' + (ok ? 'bi-check-circle' : 'bi-exclamation-circle') + '"></i><span>' + msg + '</span>';
        feedback.style.display = 'flex';
    }

    var pinjamBtn = document.getElementById('pinjamBtn');
    if (pinjamBtn) {
        pinjamBtn.addEventListener('click', function() {
            var id = pinjamBtn.dataset.id;
            pinjamBtn.disabled = true;
            pinjamBtn.textContent = 'Memproses...';
            fetch('../aksi_pinjam_buku.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ buku_id: id })
            })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res.success) {
                    showMsg(res.message || 'Pengajuan berhasil dikirim.', true);
                    setTimeout(function() { location.reload(); }, 900);
                } else {
                    pinjamBtn.disabled = false;
                    pinjamBtn.innerHTML = '<i class="bi bi-bookmark-plus"></i><span>Ajukan Peminjaman</span>';
                    showMsg(res.message || 'Pengajuan gagal.', false);
                }
            })
            .catch(function() {
                pinjamBtn.disabled = false;
                pinjamBtn.innerHTML = '<i class="bi bi-bookmark-plus"></i><span>Ajukan Peminjaman</span>';
                showMsg('Terjadi kesalahan jaringan.', false);
            });
        });
    }

    var batalBtn = document.getElementById('batalBtn');
    if (batalBtn) {
        batalBtn.addEventListener('click', function() {
            if (!confirm('Yakin ingin membatalkan pengajuan peminjaman?')) return;
            var id = batalBtn.dataset.id;
            batalBtn.disabled = true;
            batalBtn.textContent = 'Membatalkan...';
            fetch('../batal_pinjam_buku.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ buku_id: id })
            })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res.success) {
                    showMsg(res.message || 'Pengajuan dibatalkan.', true);
                    setTimeout(function() { location.reload(); }, 800);
                } else {
                    batalBtn.disabled = false;
                    batalBtn.innerHTML = '<i class="bi bi-clock"></i><span>Batalkan Pengajuan</span>';
                    showMsg(res.message || 'Gagal membatalkan.', false);
                }
            })
            .catch(function() {
                batalBtn.disabled = false;
                batalBtn.innerHTML = '<i class="bi bi-clock"></i><span>Batalkan Pengajuan</span>';
                showMsg('Terjadi kesalahan jaringan.', false);
            });
        });
    }
})();
</script>

<?php include 'footer.php'; ?>
