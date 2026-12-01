<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/cover_helper.php';

require_once __DIR__ . '/mobile_guard.php';
$mIdBuku = (int)($_GET['id'] ?? 0);
skaju_jaga_mobile('mobile/detail-buku.php' . ($mIdBuku > 0 ? '?id=' . $mIdBuku : ''));

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'Pengunjung';
$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? 'siswa');
$isAdmin = ($role === 'admin');
$hurufProfil = strtoupper(substr($username, 0, 1));
$linkProfile = $isAdmin ? 'dashboard_admin.php' : 'dashboard_siswa.php';

function aman($data) {
    return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8');
}

$bukuID = (int)($_GET['id'] ?? 0);
if ($bukuID <= 0) {
    header("Location: katalog.php");
    exit;
}

// Ambil buku
$buku = null;
$stmt = mysqli_prepare($conn, "SELECT BukuID, judul, penulis, kategori, stok, cover_path, cover_mime, cover_updated, deskripsi, penerbit, tahun_terbit, isbn, halaman, bahasa FROM buku WHERE BukuID = ? LIMIT 1");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $bukuID);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) $buku = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}
if (!$buku) {
    header("Location: katalog.php");
    exit;
}

// Ringkasan rating
$avgRating = 0;
$totalUlasan = 0;
$distribusi = [5=>0,4=>0,3=>0,2=>0,1=>0];
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total, AVG(rating) AS rata FROM ulasan WHERE BukuID = ?");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $bukuID);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        $totalUlasan = (int)$row['total'];
        $avgRating = $row['rata'] !== null ? (float)$row['rata'] : 0;
    }
    mysqli_stmt_close($stmt);
}
$stmt = mysqli_prepare($conn, "SELECT rating, COUNT(*) AS jml FROM ulasan WHERE BukuID = ? GROUP BY rating");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $bukuID);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $r = (int)$row['rating'];
            if (isset($distribusi[$r])) $distribusi[$r] = (int)$row['jml'];
        }
    }
    mysqli_stmt_close($stmt);
}

// Ulasan milik saya
$ulasanSaya = null;
$stmt = mysqli_prepare($conn, "SELECT UlasanID, rating, komentar, created_at FROM ulasan WHERE BukuID = ? AND UserID = ? LIMIT 1");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "ii", $bukuID, $userID);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) $ulasanSaya = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}

// Status pinjam saya untuk buku ini
$statusPinjam = null;
$stmt = mysqli_prepare($conn, "SELECT status_peminjaman FROM peminjaman WHERE UserID = ? AND BukuID = ? AND status_peminjaman IN ('pending','dipinjam') ORDER BY PeminjamanID DESC LIMIT 1");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "ii", $userID, $bukuID);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $tmpStatus);
    if (mysqli_stmt_fetch($stmt)) $statusPinjam = $tmpStatus;
    mysqli_stmt_close($stmt);
}

// Riwayat pinjam valid untuk gerbang rating (disetujui, selesai, atau hilang)
$pernahPinjam = false;
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE UserID = ? AND BukuID = ? AND status_peminjaman IN ('dipinjam','kembali','hilang')");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "ii", $userID, $bukuID);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res && ($row = mysqli_fetch_assoc($res))) $pernahPinjam = ((int)$row['total']) > 0;
    mysqli_stmt_close($stmt);
}

// Daftar ulasan, yang disematkan paling atas
$daftarUlasan = [];
$stmt = mysqli_prepare($conn, "SELECT u.UlasanID, u.rating, u.komentar, u.is_pinned, u.created_at, us.nama, us.kelas FROM ulasan u JOIN user us ON us.UserID = u.UserID WHERE u.BukuID = ? ORDER BY u.is_pinned DESC, u.created_at DESC LIMIT 50");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $bukuID);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) $daftarUlasan[] = $row;
    }
    mysqli_stmt_close($stmt);
}

$cover = skaju_cover_url($buku);
$pesan = $_GET['pesan'] ?? '';
$tipePesan = $_GET['tipe'] ?? 'ok';

function bintang($nilai, $maks = 5) {
    $nilai = (int)$nilai;
    $out = '';
    for ($i = 1; $i <= $maks; $i++) {
        $out .= $i <= $nilai ? '★' : '☆';
    }
    return $out;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= aman($buku['judul']); ?> - Detail Buku</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style-skaju-murni.css?v=20261109-table3">
<style>
.detail-page{padding:30px 0 70px;}
.detail-page>.container{width:calc(100% - 80px);max-width:1080px;margin-left:40px;margin-right:auto;}
.crumb{font-size:13px;color:#60748c;margin-bottom:16px;}
.crumb a{color:#2454dc;text-decoration:none;font-weight:600;}
.crumb a:hover{text-decoration:underline;}
.detail-card{background:#fff;border:1px solid #dce6f0;border-radius:18px;padding:26px;box-shadow:0 3px 10px rgba(20,40,80,.04);}
.detail-top{display:grid;grid-template-columns:220px minmax(0,1fr);gap:26px;align-items:start;}
.detail-cover{width:220px;height:320px;border-radius:12px;overflow:hidden;background:#edf2f7;border:1px solid #dce6f0;}
.detail-cover img{width:100%;height:100%;object-fit:cover;display:block;}
.detail-cat{display:inline-block;font-size:12px;font-weight:700;color:#2454dc;background:#edf5ff;border-radius:8px;padding:6px 10px;margin-bottom:10px;}
.detail-title{margin:0 0 6px;font-family:'Plus Jakarta Sans',sans-serif;font-size:32px;line-height:1.2;font-weight:800;color:#101828;}
.detail-author{margin:0 0 12px;color:#60748c;font-size:15px;}
.rating-line{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:0 0 14px;}
.rating-stars{color:#e8a100;font-size:20px;letter-spacing:2px;}
.rating-num{font-weight:800;color:#101828;font-size:18px;}
.rating-count{color:#60748c;font-size:13px;}
.meta-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:14px 0 16px;}
.meta-item{background:#f7fafd;border:1px solid #e3ecf4;border-radius:10px;padding:10px 12px;min-width:0;}
.meta-label{font-size:11px;font-weight:700;color:#60748c;text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px;}
.meta-value{font-size:14px;font-weight:600;color:#101828;word-break:break-word;}
.stock-pill{width:fit-content;padding:6px 10px;border-radius:8px;font-size:12px;font-weight:700;margin-bottom:12px;}
.stock-ok{background:#edf5ff;color:#1769e0;}
.stock-habis{background:#fff1f2;color:#dc2626;}
.action-row{display:flex;gap:10px;flex-wrap:wrap;margin-top:6px;}
.btn-pinjam{height:46px;padding:0 22px;border:0;border-radius:10px;background:linear-gradient(90deg,#2454dc,#149fe0);color:#fff;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;min-height:44px;}
.btn-pinjam:hover{filter:brightness(.96);}
.btn-pinjam:disabled{opacity:.7;cursor:not-allowed;}
.btn-batal{height:46px;padding:0 22px;border:1px solid #ffb020;border-radius:10px;background:#fffaf0;color:#d97706;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;min-height:44px;}
.btn-hijau{background:#16a34a;color:#fff;border:0;}
.loan-note{font-size:13px;color:#60748c;margin-top:10px;}
.tenor-note{display:inline-block;font-size:12px;font-weight:700;color:#8a5a00;background:#fff8e1;border-radius:8px;padding:6px 10px;margin-top:10px;}
.desc-block{margin-top:22px;border-top:1px solid #e3ecf4;padding-top:18px;}
.desc-block h2,.ulasan-block h2{font-family:'Plus Jakarta Sans',sans-serif;font-size:19px;font-weight:800;color:#101828;margin:0 0 10px;}
.desc-text{color:#33415c;font-size:15px;line-height:1.75;margin:0;white-space:pre-line;}
.alert{border-radius:10px;padding:12px 14px;font-size:13px;font-weight:600;margin-bottom:16px;border:1px solid;}
.alert-ok{background:#f0fdf4;color:#15803d;border-color:#86efac;}
.alert-gagal{background:#fff1f2;color:#b91c1c;border-color:#fca5a5;}
.ulasan-block{margin-top:22px;border-top:1px solid #e3ecf4;padding-top:18px;}
.ulasan-grid{display:grid;grid-template-columns:280px minmax(0,1fr);gap:18px;align-items:start;}
.ringkas-card{background:#f7fafd;border:1px solid #e3ecf4;border-radius:14px;padding:18px;}
.ringkas-angka{font-size:44px;font-weight:800;color:#101828;line-height:1;}
.dist-row{display:grid;grid-template-columns:34px minmax(0,1fr) 34px;gap:8px;align-items:center;font-size:12px;color:#60748c;margin-top:8px;}
.dist-bar{height:8px;background:#e8eef5;border-radius:6px;overflow:hidden;}
.dist-fill{height:100%;background:#e8a100;border-radius:6px;}
.form-card{background:#fff;border:1px solid #dce6f0;border-radius:14px;padding:18px;}
.form-card h3{margin:0 0 10px;font-size:15px;font-weight:800;color:#101828;}
.star-input{display:flex;gap:8px;margin-bottom:12px;}
.star-btn{width:46px;height:46px;border-radius:10px;border:1px solid #d8e3ef;background:#fff;font-size:22px;cursor:pointer;color:#9aa9bd;line-height:1;}
.star-btn.on{border-color:#e8a100;background:#fff8e1;color:#e8a100;}
.star-btn:focus-visible{outline:3px solid rgba(36,84,220,.35);outline-offset:2px;}
.form-card textarea{width:100%;min-height:96px;resize:vertical;border:1px solid #d8e3ef;border-radius:10px;padding:12px;font-family:inherit;font-size:14px;color:#172033;background:#fff;}
.form-card textarea:focus{border-color:#2454dc;box-shadow:0 0 0 3px rgba(36,84,220,.08);outline:none;}
.form-hint{font-size:12px;color:#60748c;margin:8px 0 12px;}
.form-row{display:flex;gap:10px;flex-wrap:wrap;align-items:center;}
.btn-simpan{height:44px;padding:0 20px;border:0;border-radius:10px;background:#2454dc;color:#fff;font-weight:700;font-size:14px;cursor:pointer;font-family:inherit;}
.btn-hapus{height:44px;padding:0 16px;border:1px solid #fca5a5;border-radius:10px;background:#fff;color:#b91c1c;font-weight:700;font-size:13px;cursor:pointer;font-family:inherit;}
.review-list{display:flex;flex-direction:column;gap:12px;margin-top:14px;}
.review-item{border:1px solid #e3ecf4;border-radius:14px;padding:14px 16px;background:#fff;}
.review-item.pinned{border-color:#e8a100;background:#fffdf0;}
.review-head{display:flex;align-items:center;gap:10px;margin-bottom:8px;}
.avatar{width:38px;height:38px;border-radius:50%;background:#2454dc;color:#fff;font-weight:800;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0;}
.review-name{font-weight:700;font-size:14px;color:#101828;}
.review-meta{font-size:12px;color:#60748c;}
.badge-pin{display:inline-block;font-size:11px;font-weight:800;color:#8a5a00;background:#fde68a;border-radius:20px;padding:4px 10px;margin-left:8px;}
.review-stars{color:#e8a100;font-size:15px;letter-spacing:1px;margin-bottom:6px;}
.review-text{font-size:14px;color:#33415c;line-height:1.65;margin:0;white-space:pre-line;}
.review-actions{display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;}
.mini-btn{height:36px;padding:0 12px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;font-family:inherit;border:1px solid #d8e3ef;background:#fff;color:#33415c;min-height:36px;}
.mini-btn.pin{border-color:#e8a100;color:#8a5a00;background:#fff8e1;}
.mini-btn.danger{border-color:#fca5a5;color:#b91c1c;}
.empty-ulasan{padding:26px 16px;text-align:center;color:#60748c;background:#f7fafd;border:1px dashed #cbd8e4;border-radius:14px;font-size:14px;margin-top:14px;}
.back-link{display:inline-block;margin-top:18px;color:#2454dc;font-weight:700;font-size:14px;text-decoration:none;}
.back-link:hover{text-decoration:underline;}
@media(max-width:900px){
.detail-page>.container{width:calc(100% - 40px);margin-left:20px;margin-right:20px;}
.detail-top{grid-template-columns:1fr;}
.detail-cover{width:170px;height:250px;}
.ulasan-grid{grid-template-columns:1fr;}
.meta-grid{grid-template-columns:repeat(2,minmax(0,1fr));}
.detail-title{font-size:26px;}
}
@media(max-width:560px){
.detail-page>.container{width:calc(100% - 30px);margin-left:15px;margin-right:15px;}
.detail-card{padding:18px;}
.meta-grid{grid-template-columns:1fr 1fr;}
.star-btn{width:44px;height:44px;}
}
/* dark mode mengikuti katalog */
html.dark-mode body{background:#0F172A !important;color:#F1F5F9 !important;}
html.dark-mode .detail-card,html.dark-mode .form-card,html.dark-mode .review-item{background:#1e293b !important;border-color:#334155 !important;}
html.dark-mode .detail-title,html.dark-mode .desc-block h2,html.dark-mode .ulasan-block h2,html.dark-mode .rating-num,html.dark-mode .review-name,html.dark-mode .ringkas-angka,html.dark-mode .meta-value,html.dark-mode .form-card h3{color:#f8fafc !important;}
html.dark-mode .detail-author,html.dark-mode .rating-count,html.dark-mode .review-meta,html.dark-mode .form-hint,html.dark-mode .loan-note,html.dark-mode .crumb{color:#94a3b8 !important;}
html.dark-mode .meta-item,html.dark-mode .ringkas-card,html.dark-mode .empty-ulasan{background:#0f172a !important;border-color:#334155 !important;}
html.dark-mode .review-text,html.dark-mode .desc-text{color:#cbd5e1 !important;}
html.dark-mode .review-item.pinned{background:#2a230f !important;border-color:#e8a100 !important;}
html.dark-mode .tenor-note{background:#3a2d16 !important;color:#fbbf24 !important;}
html.dark-mode .form-card textarea{background:#0f172a !important;color:#f8fafc !important;border-color:#475569 !important;}
html.dark-mode .mini-btn{background:#0f172a !important;color:#e2e8f0 !important;border-color:#475569 !important;}
</style>
</head>
<body>
<?php require __DIR__ . '/navbarkatalog.php'; ?>
<main class="detail-page">
<div class="container">
<p class="crumb"><a href="katalog.php">Katalog</a> / <?= aman($buku['judul']); ?></p>

<?php if ($pesan !== ''): ?>
<div class="alert <?= $tipePesan === 'gagal' ? 'alert-gagal' : 'alert-ok'; ?>" role="status"><?= aman($pesan); ?></div>
<?php endif; ?>

<section class="detail-card" aria-label="Detail buku">
<div class="detail-top">
<div class="detail-cover">
<img src="<?= aman($cover); ?>" alt="Sampul <?= aman($buku['judul']); ?>" onerror="this.onerror=null;this.src='<?= skaju_cover_fallback(); ?>'">
</div>
<div>
<span class="detail-cat"><?= aman($buku['kategori'] ?: 'Umum'); ?></span>
<h1 class="detail-title"><?= aman($buku['judul']); ?></h1>
<p class="detail-author">oleh <?= aman($buku['penulis']); ?></p>

<div class="rating-line" aria-label="Rating rata-rata">
<span class="rating-stars" aria-hidden="true"><?= $totalUlasan > 0 ? bintang(round($avgRating)) : '☆☆☆☆☆'; ?></span>
<span class="rating-num"><?= $totalUlasan > 0 ? number_format($avgRating, 1, ',', '.') : '0,0'; ?></span>
<span class="rating-count">(<?= $totalUlasan; ?> ulasan pengguna)</span>
<a href="#ulasan" style="font-size:13px;font-weight:700;color:#2454dc;">Lihat ulasan</a>
</div>

<div class="meta-grid">
<div class="meta-item"><div class="meta-label">Penerbit</div><div class="meta-value"><?= aman($buku['penerbit'] ?: '-'); ?></div></div>
<div class="meta-item"><div class="meta-label">Tahun terbit</div><div class="meta-value"><?= !empty($buku['tahun_terbit']) ? aman($buku['tahun_terbit']) : '-'; ?></div></div>
<div class="meta-item"><div class="meta-label">ISBN</div><div class="meta-value"><?= aman($buku['isbn'] ?: '-'); ?></div></div>
<div class="meta-item"><div class="meta-label">Jumlah halaman</div><div class="meta-value"><?= !empty($buku['halaman']) ? aman($buku['halaman']) . ' hlm' : '-'; ?></div></div>
<div class="meta-item"><div class="meta-label">Bahasa</div><div class="meta-value"><?= aman($buku['bahasa'] ?: 'Indonesia'); ?></div></div>
<div class="meta-item"><div class="meta-label">Kategori</div><div class="meta-value"><?= aman($buku['kategori'] ?: '-'); ?></div></div>
</div>

<div class="stock-pill <?= ((int)$buku['stok'] > 0) ? 'stock-ok' : 'stock-habis'; ?>">
<?= ((int)$buku['stok'] > 0) ? 'Tersedia, stok ' . (int)$buku['stok'] : 'Stok habis'; ?>
</div>

<div class="action-row">
<?php if ($statusPinjam === 'pending'): ?>
<button type="button" class="btn-batal" data-batal="<?= (int)$buku['BukuID']; ?>">Batalkan pengajuan</button>
<?php elseif ($statusPinjam === 'dipinjam'): ?>
<button type="button" class="btn-pinjam btn-hijau" disabled>Peminjaman diterima</button>
<?php elseif ((int)$buku['stok'] <= 0): ?>
<button type="button" class="btn-pinjam" disabled>Stok habis</button>
<?php else: ?>
<button type="button" class="btn-pinjam" data-pinjam="<?= (int)$buku['BukuID']; ?>">Ajukan peminjaman</button>
<?php endif; ?>
</div>
<?php if ($statusPinjam === 'pending'): ?>
<p class="loan-note">Pengajuan kamu sedang menunggu persetujuan admin. Batas peminjaman 7 hari dihitung sejak admin menyetujui.</p>
<?php elseif ($statusPinjam === 'dipinjam'): ?>
<p class="loan-note">Buku ini sedang kamu pinjam. Maksimal 7 hari, kembalikan tepat waktu.</p>
<?php else: ?>
<p class="tenor-note">Maks. pinjam 7 hari sejak disetujui admin</p>
<?php endif; ?>
</div>
</div>

<div class="desc-block">
<h2>Deskripsi buku</h2>
<p class="desc-text"><?= aman($buku['deskripsi'] ?: 'Deskripsi belum tersedia untuk buku ini.'); ?></p>
</div>

<div class="ulasan-block" id="ulasan">
<h2>Rating dan ulasan pengguna</h2>
<div class="ulasan-grid">
<div class="ringkas-card" aria-label="Ringkasan rating">
<div class="ringkas-angka"><?= $totalUlasan > 0 ? number_format($avgRating, 1, ',', '.') : '0,0'; ?></div>
<div class="rating-stars" aria-hidden="true" style="font-size:18px;"><?= $totalUlasan > 0 ? bintang(round($avgRating)) : '☆☆☆☆☆'; ?></div>
<p style="font-size:13px;color:#60748c;margin:6px 0 4px;">Berdasarkan <?= $totalUlasan; ?> penilaian</p>
<?php foreach ([5,4,3,2,1] as $b): $persen = $totalUlasan > 0 ? round($distribusi[$b] / $totalUlasan * 100) : 0; ?>
<div class="dist-row"><span><?= $b; ?> ★</span><div class="dist-bar"><div class="dist-fill" style="width:<?= $persen; ?>%"></div></div><span><?= $distribusi[$b]; ?></span></div>
<?php endforeach; ?>
</div>

<div>
<?php if (!$isAdmin): ?>
<?php if ($pernahPinjam): ?>
<div class="form-card" aria-label="Form ulasan">
<h3><?= $ulasanSaya ? 'Ulasan kamu (bisa diubah)' : 'Beri rating untuk buku ini'; ?></h3>
<form method="POST" action="aksi_ulasan.php" id="formUlasan">
<input type="hidden" name="action" value="simpan">
<input type="hidden" name="buku_id" value="<?= (int)$buku['BukuID']; ?>">
<div class="star-input" role="radiogroup" aria-label="Pilih bintang 1 sampai 5">
<?php $nilaiAwal = (int)($ulasanSaya['rating'] ?? 0); ?>
<?php for ($i = 1; $i <= 5; $i++): ?>
<button type="button" class="star-btn<?= $nilaiAwal >= $i ? ' on' : ''; ?>" data-nilai="<?= $i; ?>" role="radio" aria-checked="<?= $nilaiAwal === $i ? 'true' : 'false'; ?>" aria-label="<?= $i; ?> bintang"><?= $nilaiAwal >= $i ? '★' : '☆'; ?></button>
<?php endfor; ?>
</div>
<input type="hidden" name="rating" id="inputRating" value="<?= $nilaiAwal; ?>" required>
<label for="komentar" style="font-size:13px;font-weight:700;color:#33415c;">Komentar kamu</label>
<textarea id="komentar" name="komentar" maxlength="1000" placeholder="Ceritakan pendapat kamu tentang buku ini..."><?= aman($ulasanSaya['komentar'] ?? ''); ?></textarea>
<p class="form-hint">Satu akun hanya bisa memberi satu penilaian per buku. Kamu bisa mengubahnya kapan saja.</p>
<div class="form-row">
<button type="submit" class="btn-simpan">Kirim penilaian</button>
<?php if ($ulasanSaya): ?>
<button type="submit" class="btn-hapus" form="formHapus" onclick="return confirm('Hapus ulasan kamu?')">Hapus</button>
<?php endif; ?>
</div>
</form>
<?php if ($ulasanSaya): ?>
<form method="POST" action="aksi_ulasan.php" id="formHapus" style="display:none;">
<input type="hidden" name="action" value="hapus">
<input type="hidden" name="buku_id" value="<?= (int)$buku['BukuID']; ?>">
</form>
<?php endif; ?>
</div>
<?php else: ?>
<div class="form-card" aria-label="Info rating">
<h3><?= $ulasanSaya ? 'Ulasan kamu' : 'Beri rating untuk buku ini'; ?></h3>
<p class="form-hint" style="margin:0;"><?php if ($ulasanSaya): ?>Ulasanmu sudah tersimpan, tapi kamu belum pernah meminjam buku ini sehingga belum bisa mengubahnya. Setelah meminjam, ulasan ini bisa kamu ubah lagi.<?php else: ?>Rating hanya bisa diberikan setelah kamu meminjam buku ini. Ajukan peminjaman lewat tombol di atas, ya.<?php endif; ?></p>
</div>
<?php endif; ?>
<?php endif; ?>

<?php if (empty($daftarUlasan)): ?>
<div class="empty-ulasan">Belum ada ulasan untuk buku ini. Jadilah yang pertama memberi bintang dan komentar.</div>
<?php else: ?>
<div class="review-list">
<?php foreach ($daftarUlasan as $u): $isPinned = ((int)$u['is_pinned'] === 1); ?>
<article class="review-item <?= $isPinned ? 'pinned' : ''; ?>">
<div class="review-head">
<span class="avatar" aria-hidden="true"><?= aman(strtoupper(substr($u['nama'] ?? '?', 0, 1))); ?></span>
<div>
<div class="review-name"><?= aman($u['nama']); ?><?php if ($isPinned): ?><span class="badge-pin">Disematkan</span><?php endif; ?></div>
<div class="review-meta"><?= aman($u['kelas'] ?: 'Anggota'); ?>, <?= aman(date('d M Y', strtotime($u['created_at']))); ?></div>
</div>
</div>
<div class="review-stars" aria-label="Rating <?= (int)$u['rating']; ?> dari 5"><?= bintang((int)$u['rating']); ?></div>
<p class="review-text"><?= aman($u['komentar'] !== '' ? $u['komentar'] : '(Tanpa komentar, hanya memberi bintang.)'); ?></p>
<?php if ($isAdmin): ?>
<div class="review-actions">
<form method="POST" action="aksi_ulasan.php" style="display:inline;">
<input type="hidden" name="buku_id" value="<?= (int)$buku['BukuID']; ?>">
<input type="hidden" name="ulasan_id" value="<?= (int)$u['UlasanID']; ?>">
<?php if ($isPinned): ?>
<input type="hidden" name="action" value="unpin">
<button type="submit" class="mini-btn">Lepas sematan</button>
<?php else: ?>
<input type="hidden" name="action" value="pin">
<button type="submit" class="mini-btn pin">Sematkan ke atas</button>
<?php endif; ?>
</form>
<form method="POST" action="aksi_ulasan.php" style="display:inline;" onsubmit="return confirm('Hapus ulasan ini?')">
<input type="hidden" name="action" value="hapus_ulasan">
<input type="hidden" name="buku_id" value="<?= (int)$buku['BukuID']; ?>">
<input type="hidden" name="ulasan_id" value="<?= (int)$u['UlasanID']; ?>">
<button type="submit" class="mini-btn danger">Hapus</button>
</form>
</div>
<?php endif; ?>
</article>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
</div>
</div>
</section>

<a class="back-link" href="katalog.php">← Kembali ke katalog</a>
</div>
</main>

<footer class="site-footer site-footer-navy">
<div class="container footer-navy-grid">
<div>
<a href="#atas" class="footer-navy-brand"><img src="pic/logobuk.jpg" alt="Logo Perpustakaan Skaju" class="footer-navy-logo"><span><span class="footer-navy-name">Perpustakaan Skaju</span><span class="footer-navy-sub">SMK Negeri 7 Batam</span></span></a>
<p class="footer-navy-desc">Perpustakaan digital sekolah untuk menemukan koleksi buku, informasi, dan kegiatan literasi.</p>
</div>
<nav aria-label="Tautan cepat"><h2 class="footer-navy-heading">Tautan</h2><ul class="footer-navy-list"><li><a href="katalog.php" class="footer-navy-link">Katalog buku</a></li><li><a href="index.php" class="footer-navy-link">Beranda</a></li></ul></nav>
</div>
</footer>

<script>
(function(){
var inputRating = document.getElementById('inputRating');
var nilai = inputRating ? parseInt(inputRating.value || '0', 10) : 0;
var btns = Array.prototype.slice.call(document.querySelectorAll('.star-btn'));
function gambar(){
btns.forEach(function(b){
var v = parseInt(b.getAttribute('data-nilai'), 10);
var aktif = v <= nilai;
b.textContent = aktif ? '★' : '☆';
b.classList.toggle('on', aktif);
b.setAttribute('aria-checked', v === nilai ? 'true' : 'false');
});
}
btns.forEach(function(b){
b.addEventListener('click', function(){ nilai = parseInt(b.getAttribute('data-nilai'), 10); inputRating.value = String(nilai); gambar(); });
b.addEventListener('keydown', function(e){
if(e.key === 'ArrowRight' && nilai < 5){ nilai++; inputRating.value = String(nilai); gambar(); }
if(e.key === 'ArrowLeft' && nilai > 1){ nilai--; inputRating.value = String(nilai); gambar(); }
});
});
gambar();
var formUlasan = document.getElementById('formUlasan');
if(formUlasan){
formUlasan.addEventListener('submit', function(e){
if(!nilai || nilai < 1 || nilai > 5){ e.preventDefault(); alert('Pilih rating bintang 1 sampai 5 dulu.'); }
});
}
var pinjamBtn = document.querySelector('[data-pinjam]');
if(pinjamBtn){
pinjamBtn.addEventListener('click', function(){
var id = pinjamBtn.getAttribute('data-pinjam');
pinjamBtn.disabled = true; pinjamBtn.textContent = 'Memproses...';
fetch('aksi_pinjam_buku.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:new URLSearchParams({buku_id:id})})
.then(function(r){ return r.json(); }).then(function(h){
if(h.success){ location.reload(); } else { pinjamBtn.disabled = false; pinjamBtn.textContent = 'Ajukan peminjaman'; alert(h.message || 'Pengajuan gagal.'); }
}).catch(function(){ pinjamBtn.disabled = false; pinjamBtn.textContent = 'Ajukan peminjaman'; alert('Terjadi kesalahan.'); });
});
}
var batalBtn = document.querySelector('[data-batal]');
if(batalBtn){
batalBtn.addEventListener('click', function(){
if(!confirm('Yakin ingin membatalkan pengajuan?')) return;
var id = batalBtn.getAttribute('data-batal');
batalBtn.disabled = true; batalBtn.textContent = 'Membatalkan...';
fetch('batal_pinjam_buku.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:new URLSearchParams({buku_id:id})})
.then(function(r){ return r.json(); }).then(function(h){
if(h.success){ location.reload(); } else { batalBtn.disabled = false; batalBtn.textContent = 'Batalkan pengajuan'; alert(h.message || 'Gagal membatalkan.'); }
}).catch(function(){ batalBtn.disabled = false; batalBtn.textContent = 'Batalkan pengajuan'; alert('Terjadi kesalahan.'); });
});
}
})();
</script>
</body>
</html>
