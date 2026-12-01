<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/cover_helper.php';
require_once __DIR__ . '/skaju-base.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: Landing.php");
    exit;
}

if (isset($_GET['mobile'])) {
    unset($_SESSION['prefer_desktop']);
}
if (isset($_GET['desktop'])) {
    $_SESSION['prefer_desktop'] = true;
}

// Auto-redirect ke versi mobile jika dari HP (kecuali user pilih desktop)
if (!isset($_GET['desktop']) && !isset($_SESSION['prefer_desktop'])) {
    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    $isMobile = preg_match('/mobile|android|iphone|ipod|blackberry|opera mini|iemobile|wpdesktop/i', $ua);
    if ($isMobile) {
        header("Location: mobile/index.php");
        exit;
    }
}

global $conn;

$userID = (int)($_SESSION['UserID'] ?? 0);
$username =$_SESSION['username'] ?? 'Pengunjung';
$role =$_SESSION['level'] ?? 'siswa';
$kelasUser =$_SESSION['kelas'] ?? '';
$hurufProfil = strtoupper(substr($username, 0, 1));

$linkProfile = ($role === 'admin')
    ? 'dashboard_admin.php'
    : 'dashboard_siswa.php';

function aman($data)
{
    return htmlspecialchars(
        (string)($data ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// -------------------------------------------------------------
// PELACAKAN PROGRES TANTANGAN MEMBACA SECARA LIVE
// -------------------------------------------------------------
$totalBukuSelesai = 0;
$totalUlasanValid = 0;
$sudahKlaimTantangan = false;

if ($userID > 0 &&$role === 'siswa') {
    // 1. Hitung buku selesai dibaca
    $stmtBuku = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE UserID = ? AND status_peminjaman = 'kembali'");
    if ($stmtBuku) {
        mysqli_stmt_bind_param($stmtBuku, "i", $userID);
        mysqli_stmt_execute($stmtBuku);
        $resB = mysqli_stmt_get_result($stmtBuku);
        if ($rowB = mysqli_fetch_assoc($resB)) {
            $totalBukuSelesai = (int)$rowB['total'];
        }
        mysqli_stmt_close($stmtBuku);
    }

    // 2. Hitung ulasan minimal 150 kata (Pakai tabel 'ulasan')
    // Cek kolom yang tersedia pada tabel ulasan secara fleksibel
    $resU = @mysqli_query($conn, "SELECT * FROM ulasan WHERE UserID = $userID");
    if ($resU) {
        while ($rowU = mysqli_fetch_assoc($resU)) {$teksUlasan = $rowU['ulasan'] ?? $rowU['Ulasan'] ?? $rowU['komentar'] ?? $rowU['isi'] ?? '';
            if (str_word_count($teksUlasan) >= 150) {$totalUlasanValid++;
            }
        }
    }

    // 3. Cek apakah sudah dapat bonus +10 poin di log_poin
    $stmtCekLog = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM log_poin WHERE UserID = ? AND keterangan LIKE '%Tantangan Membaca 30 Hari%'");
    if ($stmtCekLog) {
        mysqli_stmt_bind_param($stmtCekLog, "i", $userID);
        mysqli_stmt_execute($stmtCekLog);
        $resL = mysqli_stmt_get_result($stmtCekLog);
        if ($rowL = mysqli_fetch_assoc($resL)) {
            $sudahKlaimTantangan = ((int)$rowL['total'] > 0);
        }
        mysqli_stmt_close($stmtCekLog);
    }
}

// Hitung persentase progres tantangan (2 buku + 1 ulasan = 3 target)
$langkahSelesai = min(2, $totalBukuSelesai) + ($totalUlasanValid > 0 ? 1 : 0);
$persenTantangan = (int)round(($langkahSelesai / 3) * 100);

$queryBuku = mysqli_query($conn, "SELECT b.BukuID, b.judul, b.penulis, b.kategori, b.stok, b.cover_path, b.cover_mime, b.cover_updated, b.is_pilihan,
    (SELECT AVG(u.rating) FROM ulasan u WHERE u.BukuID = b.BukuID) AS rata_rating,
    (SELECT COUNT(*) FROM ulasan u WHERE u.BukuID = b.BukuID) AS total_ulasan
FROM buku b ORDER BY b.BukuID DESC");
$books = [];

if ($queryBuku) {
    while ($row = mysqli_fetch_assoc($queryBuku)) {
        $kategoriAsli = strtolower(trim((string)($row['kategori'] ?? '')));
        if (strpos($kategoriAsli, 'fiksi') !== false) {$kategori = 'fiksi';
        } elseif (strpos($kategoriAsli, 'klasik') !== false || strpos($kategoriAsli, 'tugas') !== false) {$kategori = 'klasik';
        } elseif (strpos($kategoriAsli, 'anak') !== false) {$kategori = 'anak';
        } else {
            $kategori =$kategoriAsli;
        }

        $books[] = [
            'id' => (int)$row['BukuID'],
            'title' => $row['judul'],
            'author' => $row['penulis'],
            'cat' => $kategori,
            'stok' => (int)$row['stok'],
            'pilihan' => (int)($row['is_pilihan'] ?? 0),
            'rating' => $row['rata_rating'] !== null ? round((float)$row['rata_rating'], 1) : 0,
            'totalUlasan' => (int)($row['total_ulasan'] ?? 0), 'status' => (int)$row['stok'] > 0 ? 'Tersedia' : 'Stok habis',
            'img' => skaju_cover_url($row)
        ];
    }
}

$pilihanConfig = [
    'eyebrow' => 'Pilihan pustakawan',
    'title' => 'Bukan sekadar membaca, tetapi menemukan wawasan baru.',
    'description' => 'Temukan rekomendasi buku pilihan yang dapat membantu kegiatan belajar dan menambah pengetahuan.'
];
$rCfgPil = @mysqli_query($conn, "SELECT eyebrow, title, description FROM pilihan_config WHERE id = 1 LIMIT 1");
if ($rCfgPil && ($cPil = mysqli_fetch_assoc($rCfgPil))) {
    if (!empty($cPil['eyebrow'])) $pilihanConfig['eyebrow'] =$cPil['eyebrow'];
    if (!empty($cPil['title'])) $pilihanConfig['title'] =$cPil['title'];
    if (!empty($cPil['description'])) $pilihanConfig['description'] =$cPil['description'];
}
if ($rCfgPil) mysqli_free_result($rCfgPil);

$pesanKunjungan = '';$jenisPesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_kunjungan'])) {$nama = trim($_POST['nama'] ?? '');$kelas = trim($_POST['kelas'] ?? '');$tanggal = $_POST['tanggal'] ?? '';$keperluan = trim($_POST['keperluan'] ?? '');$catatan = null;

    if ($nama === '' || $kelas === '' || $tanggal === '' || $keperluan === '') {
        $pesanKunjungan = 'Semua data kunjungan harus diisi.';$jenisPesan = 'error';
    } elseif (strtotime($tanggal) < strtotime(date('Y-m-d'))) {
        $pesanKunjungan = 'Tanggal kunjungan tidak boleh sebelum hari ini.';$jenisPesan = 'error';
    } else {
        $statusKunjungan = 'Menunggu';
        $stmt = mysqli_prepare($conn, "INSERT INTO kunjungan (UserID, nama, kelas, tgl_rencana, keperluan, status, catatan) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "issssss", $userID, $nama,$kelas, $tanggal,$keperluan, $statusKunjungan,$catatan);
            if (mysqli_stmt_execute($stmt)) {$pesanKunjungan = 'Pendaftaran kunjungan berhasil dikirim. Silakan menunggu persetujuan admin.';
                $jenisPesan = 'ok';
            } else {
                $pesanKunjungan = 'Pendaftaran gagal disimpan.';$jenisPesan = 'error';
            }
            mysqli_stmt_close($stmt);
        } else {
            $pesanKunjungan = 'Gagal menyiapkan proses kunjungan.';$jenisPesan = 'error';
        }
    }
}

$loanStatusByBook = [];
if ($userID > 0) {
    $stmtStatus = mysqli_prepare($conn, "SELECT BukuID, status_peminjaman FROM peminjaman WHERE UserID = ? ORDER BY PeminjamanID DESC");
    if ($stmtStatus) {
        mysqli_stmt_bind_param($stmtStatus, "i", $userID);
        if (mysqli_stmt_execute($stmtStatus)) {
            mysqli_stmt_bind_result($stmtStatus, $statusBukuID,$statusPeminjaman);
            while (mysqli_stmt_fetch($stmtStatus)) {
                $statusBukuID = (int)$statusBukuID;
                if (!array_key_exists($statusBukuID, $loanStatusByBook)) {$loanStatusByBook[$statusBukuID] =$statusPeminjaman;
                }
            }
        }
        mysqli_stmt_close($stmtStatus);
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="manifest" href="<?= skaju_url('manifest.json') ?>">
<script src="<?= skaju_url('push-client.js') ?>"></script>
<title>Perpustakaan SKaju</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="style-skaju-murni.css?v=20261109-table3">

<script>
(function () {
    const savedTheme = localStorage.getItem('theme');
    const darkMode = savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches);
    if (darkMode) {
        document.documentElement.classList.add('dark-mode');
    }
})();
</script>

<style>
/* =========================================================
   DARK MODE
   ========================================================= */

html.dark-mode {
    background: #0F172A;
}

html.dark-mode body {
    background: #0F172A !important;
    color: #F1F5F9 !important;
}

html.dark-mode .site-header {
    background: rgba(15, 23, 42, .96) !important;
    border-bottom-color: #334155 !important;
}

html.dark-mode .brand-title,
html.dark-mode .brand-sub,
html.dark-mode .main-nav a,
html.dark-mode .profile-name {
    color: #F1F5F9 !important;
}

html.dark-mode .main-nav a:hover {
    color: #7DD3FC !important;
}

html.dark-mode .hero-card,
html.dark-mode .visit-card,
html.dark-mode .visit-form,
html.dark-mode .collab-card,
html.dark-mode .rail-item,
html.dark-mode .card,
html.dark-mode .book-card {
    background: #1E293B !important;
    border-color: #334155 !important;
}

html.dark-mode section,
html.dark-mode main {
    background-color: #0F172A;
}

html.dark-mode h1,
html.dark-mode h2,
html.dark-mode h3,
html.dark-mode h4,
html.dark-mode p,
html.dark-mode .section-title,
html.dark-mode .hero-title,
html.dark-mode .rail-title,
html.dark-mode .collab-title,
html.dark-mode .book-title,
html.dark-mode .book-name {
    color: #F1F5F9 !important;
}

html.dark-mode #kunjungan label {
    color: #FBBF24 !important;
}

html.dark-mode #kunjungan .visit-eyebrow {
    color: #38BDF8 !important;
}

html.dark-mode #kunjungan .visit-title {
    color: #FBBF24 !important;
}

html.dark-mode .hero-desc,
html.dark-mode .visit-sub,
html.dark-mode .visit-list,
html.dark-mode .collab-desc,
html.dark-mode .rail-item-status,
html.dark-mode .book-author,
html.dark-mode .muted {
    color: #94A3B8 !important;
}

html.dark-mode a {
    color: #CBD5E1;
}

html.dark-mode a:hover {
    color: #7DD3FC;
}

html.dark-mode input,
html.dark-mode select,
html.dark-mode textarea {
    background: #0F172A !important;
    color: #F8FAFC !important;
    border-color: #334155 !important;
}

html.dark-mode input[type="date"]::-webkit-calendar-picker-indicator {
    filter: invert(1) brightness(1.2);
    cursor: pointer;
}

html.dark-mode input::placeholder,
html.dark-mode textarea::placeholder {
    color: #94A3B8 !important;
}

html.dark-mode select option {
    background: #1E293B;
    color: #F1F5F9;
}

html.dark-mode .visit-note {
    background: linear-gradient(135deg, #1E3A5F, #0369A1) !important;
}

html.dark-mode .visit-note-desc {
    color: #BAE6FD !important;
}

html.dark-mode .rail-item {
    box-shadow: none;
}

html.dark-mode .rail-item:hover,
html.dark-mode .collab-card:hover {
    border-color: #38BDF8 !important;
}

html.dark-mode .site-footer {
    background: #142844 !important;
    border-top-color: #334155 !important;
}

html.dark-mode .footer-title {
    color: #FFFFFF !important;
}

html.dark-mode .footer-desc,
html.dark-mode .footer-nav a {
    color: #94A3B8 !important;
}

html.dark-mode .hero-card .eyebrow {
    color: #38BDF8 !important;
}

html.dark-mode .hero-card .hero-title {
    color: #FBBF24 !important;
}

html.dark-mode #pilihan .picks {
    background: #1E293B !important;
    border-color: #334155 !important;
}

html.dark-mode #pilihan .picks-side {
    background: #1E3A5F !important;
    color: #ffffff !important;
}

html.dark-mode #pilihan .picks-eyebrow {
    color: #FBBF24 !important;
}

html.dark-mode #pilihan .picks-title {
    color: #ffffff !important;
}

html.dark-mode #pilihan .picks-desc {
    color: #BAE6FD !important;
}

html.dark-mode #pilihan .picks-grid-wrap {
    background: #1E293B !important;
    border-color: #334155 !important;
}

html.dark-mode #pilihan .pick-card {
    background: #1E293B !important;
    border: 1px solid #334155 !important;
    color: #F1F5F9 !important;
}

html.dark-mode #pilihan .pick-card .pick-title {
    color: #F8FAFC !important;
}

#pilihan .pick-link {
    color: #2563eb !important;
    font-weight: 600;
}

html.dark-mode #pilihan .pick-link {
    color: #38bdf8 !important;
}

#pilihan .pick-rating {
    font-size: 12px;
    font-weight: 700;
    color: #8a5a00;
    margin: 6px 0 0;
}

#pilihan .pick-rating .stars {
    color: #e8a100;
    letter-spacing: 1px;
}

html.dark-mode #pilihan .pick-rating {
    color: #FBBF24 !important;
}

html.dark-mode #katalog {
    background: #0F172A !important;
}

html.dark-mode #katalog .book-card {
    background: #1E293B !important;
    border-color: #334155 !important;
    color: #F1F5F9 !important;
}

html.dark-mode #baru {
    background: #0F172A !important;
}

html.dark-mode #baru .pill {
    color: #FBBF24 !important;
    background: rgba(251, 191, 36, 0.12) !important;
    border: 1px solid rgba(251, 191, 36, 0.3) !important;
    padding: 4px 12px !important;
    border-radius: 9999px !important;
    display: inline-block !important;
}

html.dark-mode #kunjungan {
    background: #0F172A !important;
}

html.dark-mode #kunjungan .visit-card,
html.dark-mode #kunjungan .visit-form {
    background: #1E293B !important;
    border-color: #334155 !important;
    color: #F1F5F9 !important;
}

html.dark-mode .section-title {
    color: #FBBF24 !important;
}

html.dark-mode .section-sub {
    color: #94a3b8 !important;
}

html.dark-mode .slider-bar {
    background: #1E293B !important;
    border-color: #334155 !important;
}

html.dark-mode .arrow-btn {
    background: #1E293B !important;
    color: #F8FAFC !important;
    border-color: #334155 !important;
}

html.dark-mode .slide-text {
    background: #1E293B !important;
}

html.dark-mode .slide-visual-light,
html.dark-mode .slide-visual-white {
    background: #1E293B !important;
    color: #F1F5F9 !important;
    border-color: #334155 !important;
}

html.dark-mode .challenge-list li {
    background: #152238 !important;
    color: #F1F5F9 !important;
    border-color: #334155 !important;
}

html.dark-mode .slot-title {
    color: #FBBF24 !important;
}

.slot-desc {
    color: #2563eb !important;
}

html.dark-mode .slot-desc {
    color: #38bdf8 !important;
}

html.dark-mode .badge.ok {
    color: #FBBF24 !important;
}

/* STYLING PROGRESS TANTANGAN */
.challenge-progress-bar {
    width: 100%;
    height: 8px;
    background: #e2e8f0;
    border-radius: 99px;
    overflow: hidden;
    margin: 12px 0 6px;
}
html.dark-mode .challenge-progress-bar {
    background: #334155;
}
.challenge-progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #38bdf8, #2563eb);
    border-radius: 99px;
    transition: width 0.4s ease;
}
</style>
</head>

<body>

<?php require __DIR__ . '/navbaruser.php'; ?>

<main id="atas">

<section class="hero" aria-label="Sorotan perpustakaan">
    <div class="container">
        <div class="hero-card">
            <div id="slides" class="slides">
                <!-- SLIDE 0: BUKU BARU -->
                <div class="slide" data-slide="0">
                    <div class="slide-text">
                        <p class="eyebrow" style="color: #2563eb;">Koleksi semester ini</p>
                        <h1 class="hero-title">Buku baru sudah masuk rak, siap dipinjam.</h1>
                        <p class="hero-desc">Temukan berbagai koleksi buku pelajaran, pengetahuan, dan bacaan menarik di perpustakaan sekolah.</p>
                        <div class="hero-cta">
                            <a href="#baru" class="btn btn-primary on-dark">Lihat buku baru</a>
                            <a href="katalog.php" class="btn btn-outline">Pinjam buku</a>
                        </div>
                    </div>
                    <div class="slide-visual-dark">
                        <div class="covers">
                            <div class="cover-wrap">
                                <img src="buku/bumi.jpg" alt="Cover buku" class="c1">
                                <span class="badge-baru">BARU</span>
                            </div>
                            <img src="buku/buku-02.jpg" alt="Cover buku" class="c2">
                            <img src="buku/buku-05.jpg" alt="Cover buku" class="c3">
                            <img src="buku/buku-08.jpg" alt="Cover buku" class="c4">
                        </div>
                    </div>
                </div>

                <!-- SLIDE 1: TANTANGAN MEMBACA (LIVE PROGRESS) -->
                <div class="slide" data-slide="1" hidden>
                    <div class="slide-text">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                            <p class="eyebrow" style="color: #2563eb; margin: 0;">Tantangan membaca</p>
                            <?php if ($sudahKlaimTantangan): ?>
                                <span style="background: rgba(34, 197, 94, 0.15); color: #16a34a; border: 1px solid rgba(34, 197, 94, 0.3); font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 99px;">
                                    Tantangan Selesai (+10 Pts)
                                </span>
                            <?php elseif ($role === 'siswa'): ?>
                                <span style="background: rgba(37, 99, 235, 0.1); color: #2563eb; border: 1px solid rgba(37, 99, 235, 0.25); font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 99px;">
                                    Progres: <?= $langkahSelesai; ?>/3 Langkah
                                </span>
                            <?php endif; ?>
                        </div>

                        <h2 class="hero-title" style="margin-top: 8px;">30 hari, 2 buku, 1 ulasan.</h2>
                        
                        <?php if ($role === 'siswa'): ?>
                            <p class="hero-desc" style="margin-bottom: 8px;">
                                <?php if ($sudahKlaimTantangan): ?>
                                    Selamat! Kamu telah menyelesaikan misi ini dan mendapatkan bonus <strong>+10 poin literasi</strong>.
                                <?php else: ?>
                                    Selesaikan 2 peminjaman buku dan tulis 1 ulasan (min. 150 kata) untuk meraih bonus <strong>+10 poin literasi</strong>!
                                <?php endif; ?>
                            </p>

                            <!-- PROGRESS BAR SISWA -->
                            <div class="challenge-progress-bar">
                                <div class="challenge-progress-fill" style="width: <?= $persenTantangan; ?>%;"></div>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 11px; color: var(--muted, #64748b); margin-bottom: 16px;">
                                <span>Tercapai <?= $persenTantangan; ?>%</span>
                                <span><?= $totalBukuSelesai >= 2 ? '2/2 Buku' : $totalBukuSelesai . '/2 Buku'; ?> · <?=$totalUlasanValid > 0 ? '1 Ulasan' : '0 Ulasan'; ?></span>
                            </div>
                        <?php else: ?>
                            <p class="hero-desc">Ikuti kegiatan membaca untuk menambah wawasan dan membangun kebiasaan literasi.</p>
                        <?php endif; ?>

                        <div class="hero-cta">
                            <a href="#pilihan" class="btn btn-primary on-dark">Lihat pilihan bulan ini</a>
                            <a href="katalog.php" class="btn btn-outline">Pinjam buku</a>
                        </div>
                    </div>
                    
                    <div class="slide-visual-light">
                        <ul class="challenge-list">
                            <li>
                                <span>Buku Pertama Selesai</span>
                                <span class="val" style="<?= $totalBukuSelesai >= 1 ? 'color: #16a34a; font-weight: 800;' : ''; ?>">
                                    <?= $totalBukuSelesai >= 1 ? 'Selesai' : '0/1 Buku'; ?>
                                </span>
                            </li>
                            <li>
                                <span>Buku Kedua Selesai</span>
                                <span class="val" style="<?= $totalBukuSelesai >= 2 ? 'color: #16a34a; font-weight: 800;' : ''; ?>">
                                    <?= $totalBukuSelesai >= 2 ? 'Selesai' : max(0,$totalBukuSelesai) . '/2 Buku'; ?>
                                </span>
                            </li>
                            <li class="accent">
                                <span>Tulis ulasan 150 kata</span>
                                <span class="val" style="<?= $totalUlasanValid > 0 ? 'color: #16a34a; font-weight: 800;' : ''; ?>">
                                    <?= $totalUlasanValid > 0 ? 'Selesai' : 'Kirim'; ?>
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- SLIDE 2: KUNJUNGAN KELAS -->
                <div class="slide" data-slide="2" hidden>
                    <div class="slide-text">
                        <p class="eyebrow" style="color: #2563eb;">Kunjungan kelas</p>
                        <h2 class="hero-title">Guru bisa booking 1 jam penuh.</h2>
                        <p class="hero-desc">Jadwalkan kunjungan kelas agar kegiatan literasi berjalan teratur.</p>
                        <div class="hero-cta">
                            <a href="#kunjungan" class="btn btn-primary on-dark">Isi form kunjungan</a>
                        </div>
                    </div>
                    <div class="slide-visual-white">
                        <div>
                            <p class="slot-title">Slot minggu ini</p>
                            <p class="slot-desc">
                                Selasa 09.00, XI DKV. 
                                Rabu 10.00, kosong. 
                                Kamis 08.00, XI RPL 2.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="slider-bar">
                <div class="dots" role="tablist">
                    <button type="button" data-dot="0" class="dot-btn active"><span class="dot-indicator"></span></button>
                    <button type="button" data-dot="1" class="dot-btn"><span class="dot-indicator"></span></button>
                    <button type="button" data-dot="2" class="dot-btn"><span class="dot-indicator"></span></button>
                </div>
                <div class="arrows">
                    <button id="prev" type="button" class="arrow-btn">‹</button>
                    <button id="next" type="button" class="arrow-btn">›</button>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="pilihan" class="section large">
    <div class="container">
        <div class="picks">
            <div class="picks-side">
                <p class="picks-eyebrow"><?= aman($pilihanConfig['eyebrow']); ?></p>
                <h2 class="picks-title"><?= aman($pilihanConfig['title']); ?></h2>
                <p class="picks-desc"><?= aman($pilihanConfig['description']); ?></p>
                <a href="#kunjungan" class="btn btn-gold on-dark">Minta sesi bedah buku</a>
            </div>
            <div class="picks-grid-wrap" id="staff-picks"></div>
        </div>
    </div>
</section>

<section id="baru" class="section large">
    <div class="container">
        <p class="pill pill-accent" style="font-weight: 600;">Katalog</p>
        <h2 class="section-title">Buku baru per rak</h2>
        <p class="section-sub">Jelajahi berbagai kategori koleksi perpustakaan.</p>
        <div class="rails" id="rails"></div>
    </div>
</section>

<section id="kunjungan" class="section large" style="margin-bottom: 60px;">
    <div class="container">
        <div class="visit-card">
            <div>
                <p class="visit-eyebrow">Kunjungi perpus</p>
                <h2 class="visit-title">Daftar kunjungan kelas</h2>
                <p class="visit-sub">Isi formulir kunjungan perpustakaan sekolah.</p>
                <ul class="visit-list">
                    <li>Maksimal 32 siswa per sesi</li>
                    <li>Bawa kartu anggota atau surat guru</li>
                    <li>Pinjam maksimal 2 buku per siswa</li>
                </ul>
                <div class="visit-note">
                    <p class="visit-note-title">Kartu anggota perpustakaan</p>
                    <p class="visit-note-desc">Siswa dapat menggunakan layanan perpustakaan sesuai ketentuan sekolah.</p>
                </div>
            </div>

            <form id="visit-form" class="visit-form" method="POST">
                <div class="field">
                    <label for="nama">Nama wali kelas atau siswa</label>
                    <input id="nama" name="nama" type="text" value="<?= aman($username); ?>" placeholder="Masukkan nama" required>
                    <p id="e-nama" class="field-error">Isi minimal 3 huruf.</p>
                </div>

                <div class="field">
                    <label for="kelas">Kelas</label>
                    <input id="kelas" name="kelas" type="text" value="<?= aman($kelasUser); ?>" placeholder="Contoh: XI RPL 1" required>
                    <p id="e-kelas" class="field-error">Isi kelas terlebih dahulu.</p>
                </div>

                <div class="field">
                    <label for="tanggal">Tanggal rencana</label>
                    <input id="tanggal" name="tanggal" type="date" min="<?= date('Y-m-d'); ?>" required>
                    <p id="e-tanggal" class="field-error">Pilih tanggal kunjungan.</p>
                </div>

                <div class="field">
                    <label for="keperluan">Keperluan</label>
                    <input id="keperluan" name="keperluan" type="text" placeholder="Contoh: Pinjam untuk tugas" required>
                    <p id="e-keperluan" class="field-error">Pilih keperluan dulu.</p>
                </div>

                <button id="visit-btn" name="kirim_kunjungan" value="1" type="submit" class="btn btn-accent btn-block on-dark">
                    Kirim pendaftaran
                </button>

                <p id="visit-msg" class="form-msg <?= aman($jenisPesan); ?>">
                    <?= aman($pesanKunjungan); ?>
                </p>
            </form>
        </div>
    </div>
</section>

</main>

<footer class="site-footer site-footer-navy" style="margin-top: 50px; padding-top: 50px;">
    <div class="container footer-navy-grid">
        <div>
            <a href="#atas" class="footer-navy-brand">
                <img src="pic/logo-skaju.png" alt="Logo Skaju Pustaka" style="width: 46px; height: 46px; object-fit: contain; display: block; border: 0; outline: none;" onerror="this.src='logo-skaju.png'">
                <span>
                    <span class="footer-navy-name">Skaju Pustaka</span>
                    <span class="footer-navy-sub">SMK Negeri 7 Batam</span>
                </span>
            </a>
            <p class="footer-navy-desc">Perpustakaan digital sekolah untuk menemukan koleksi buku, informasi, dan kegiatan literasi.</p>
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
                <li><a href="#kunjungan" class="footer-navy-link">Jadwal kunjungan kelas</a></li>
                <li><a href="#pilihan" class="footer-navy-link">Pilihan pustakawan</a></li>
            </ul>
        </nav>

        <nav aria-label="Tautan cepat">
            <h2 class="footer-navy-heading">Tautan</h2>
            <ul class="footer-navy-list">
                <li><a href="#baru" class="footer-navy-link">Buku baru per rak</a></li>
                <li><a href="katalog.php" class="footer-navy-link">Katalog buku</a></li>
                <li><a href="daftar.php" class="footer-navy-link">Daftar akun</a></li>
                <li><a href="login.php" class="footer-navy-link">Login siswa dan admin</a></li>
            </ul>
        </nav>
    </div>

    <div class="container footer-navy-bottom" style="margin-top: 40px; padding-top: 20px;">
        <div>
            <p class="footer-navy-title">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
            <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
        </div>
        <a href="#atas" class="footer-navy-top" style="background: #ffffff; color: #1E3A5F; border: 1px solid #dbeafe; padding: 10px 16px; border-radius: 8px; font-weight: 600;">Kembali ke atas &uarr;</a>
    </div>
</footer>

<div id="toast" class="toast hidden" role="status" aria-live="polite"></div>

<script>
const books = <?= json_encode($books, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
let cat = 'semua';
let q = '';

const grid = document.getElementById('grid');
const count = document.getElementById('count');
const emptyBox = document.getElementById('empty');
const resetBtn = document.getElementById('reset-btn');
const toast = document.getElementById('toast');
let toastT;

function showToast(message) {
    toast.textContent = message;
    toast.classList.remove('hidden');
    clearTimeout(toastT);
    toastT = setTimeout(() => { toast.classList.add('hidden'); }, 3000);
}

function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[c]));
}

function list() {
    const search = q.trim().toLowerCase();
    return books.filter(b => {
        const kategori = cat === 'semua' || b.cat === cat;
        const pencarian = !search || b.title.toLowerCase().includes(search) || b.author.toLowerCase().includes(search);
        return kategori && pencarian;
    });
}

const loanStatusByBook = <?= json_encode($loanStatusByBook, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

function getLoanStatus(bookId) {
    return loanStatusByBook[String(bookId)] || null;
}

function statusBadge(status) {
    if (status === 'pending') {
        return `<span class="loan-status pending" title="Pengajuan sedang menunggu persetujuan admin"><span class="loan-status-dot"></span>Menunggu</span>`;
    }
    if (status === 'dipinjam') {
        return `<span class="loan-status diterima" title="Pengajuan telah disetujui admin"><span class="loan-status-dot"></span>Diterima</span>`;
    }
    if (status === 'ditolak') {
        return `<span class="loan-status ditolak" title="Pengajuan ditolak admin"><span class="loan-status-dot"></span>Ditolak</span>`;
    }
    return '';
}

function card(b) {
    const habis = b.stok <= 0;
    const status = getLoanStatus(b.id);
    const menunggu = status === 'pending';
    const diterima = status === 'dipinjam';
    const ditolak = status === 'ditolak';
    let tombol;

    if (habis && !ditolak) {
        tombol = `<button type="button" disabled class="btn-borrow">Stok habis</button>`;
    } else if (menunggu) {
        tombol = `<button type="button" data-batal="${b.id}" class="btn-borrow btn-cancel-bottom">Batalkan pengajuan</button>`;
    } else if (diterima) {
        tombol = `<button type="button" disabled class="btn-borrow btn-borrow-accepted">Peminjaman diterima</button>`;
    } else {
        tombol = `<button type="button" data-pinjam="${b.id}" class="btn-borrow">${ditolak ? 'Ajukan peminjaman lagi' : 'Ajukan peminjaman'}</button>`;
    }

    return `
        <article class="book-card">
            <div class="book-card-top">
                <img src="${esc(b.img)}" alt="Cover buku ${esc(b.title)}" width="120" height="180" loading="lazy" class="book-thumb" onerror="this.onerror=null;this.src='perpus-images/no-cover.svg'">
                <div class="book-meta">
                    <div class="book-title-row">
                        <h3 class="book-title">${esc(b.title)}</h3>
                        ${statusBadge(status)}
                    </div>
                    <p class="book-author">${esc(b.author)}</p>
                    <p class="badge ${habis ? 'off' : 'ok'}">${habis ? 'Stok habis' : 'Tersedia'} · Stok ${b.stok}</p>
                </div>
            </div>
            <div class="book-card-foot">${tombol}</div>
        </article>
    `;
}

function render() {
    if (grid) {
        let data = list();
        const sedangMencari = q.trim() !== '';
        if (!sedangMencari) {
            data = data.slice(0, 5);
        }
        grid.innerHTML = data.map(card).join('');
        grid.classList.toggle('hidden', data.length === 0);
    }
    if (count) {
        const data = list();
        count.textContent = `Menampilkan ${data.length} dari ${books.length} judul buku.`;
    }
    renderRails();
}

function renderRails() {
    const groups = [
        ['fiksi', 'Fiksi Populer', 'blue', 'rail-fiksi'],
        ['klasik', 'Klasik dan Tugas', 'orange', 'rail-klasik'],
        ['anak', 'Bacaan Anak', 'gold', 'rail-anak']
    ];

    const box = document.getElementById('rails');
    if (!box) return;

    box.innerHTML = groups.map(([key, label, dot, railCls]) => {
        const items = books.filter(b => b.cat === key).slice(0, 5);
        return `
            <div class="rail ${railCls}">
                <div class="rail-head">
                    <h3 class="rail-title">
                        <span class="dot-legend ${dot}" aria-hidden="true"></span>
                        ${label}
                    </h3>
                    <a href="katalog.php" class="rail-link">Lihat semua &rarr;</a>
                </div>
                <div class="rail-track">
                    ${items.length ? items.map(b => `
                        <a class="rail-item" href="detail-buku.php?id=${encodeURIComponent(b.id)}" title="Lihat detail ${esc(b.title)}">
                            <img src="${esc(b.img)}" alt="Cover buku ${esc(b.title)}" loading="lazy" onerror="this.onerror=null;this.src='perpus-images/no-cover.svg'">
                            <p class="rail-item-title">${esc(b.title)}</p>
                            <p class="rail-item-status">${b.stok > 0 ? 'Tersedia' : 'Stok habis'}</p>
                        </a>
                    `).join('') : ''}
                </div>
            </div>
        `;
    }).join('');
}

function nilaiPilihan(b) {
    return (Number(b.totalUlasan || 0) > 0 ? Number(b.rating || 0) : -1);
}
function bandingPilihan(a, b) {
    const ra = nilaiPilihan(a);
    const rb = nilaiPilihan(b);
    if (rb !== ra) return rb - ra;
    if (Number(b.totalUlasan || 0) !== Number(a.totalUlasan || 0)) return Number(b.totalUlasan || 0) - Number(a.totalUlasan || 0);
    return b.id - a.id;
}
function labelSumber(s) {
    if (s === 'rating') return 'Rating tertinggi';
    if (s === 'terbaru') return 'Koleksi terbaru';
    return 'Pilihan pustakawan';
}
function bintangPilihan(nilai, total) {
    if (!total) return '☆☆☆☆☆';
    let out = '';
    const bulat = Math.round(Number(nilai || 0));
    for (let i = 1; i <= 5; i++) out += i <= bulat ? '★' : '☆';
    return out;
}
function teksRatingPilihan(b) {
    const total = Number(b.totalUlasan || 0);
    if (!total) return 'Belum ada rating';
    return Number(b.rating || 0).toFixed(1).replace('.', ',') + ' (' + total + ' ulasan)';
}
const picksHasil = [];
const picksTerpakai = new Set();
books.filter(b => Number(b.totalUlasan || 0) > 0).sort(bandingPilihan).forEach(b => {
    if (picksHasil.length < 3) { b.sumber = 'rating'; picksHasil.push(b); picksTerpakai.add(b.id); }
});
if (picksHasil.length < 3) {
    books.filter(b => !picksTerpakai.has(b.id) && Number(b.pilihan) === 1).sort(bandingPilihan).forEach(b => {
        if (picksHasil.length < 3) { b.sumber = 'manual'; picksHasil.push(b); picksTerpakai.add(b.id); }
    });
}
if (picksHasil.length < 3) {
    books.filter(b => !picksTerpakai.has(b.id) && b.stok > 0).sort((a, b) => b.id - a.id).forEach(b => {
        if (picksHasil.length < 3) { b.sumber = 'terbaru'; picksHasil.push(b); picksTerpakai.add(b.id); }
    });
}
const picks = picksHasil;

document.getElementById('staff-picks').innerHTML = picks.map(b => `
    <div class="pick-card">
        <img src="${esc(b.img)}" alt="Cover buku ${esc(b.title)}" loading="lazy" onerror="this.onerror=null;this.src='perpus-images/no-cover.svg'">
        <p class="pick-label">${esc(labelSumber(b.sumber || 'manual'))}</p>
        <p class="pick-title">${esc(b.title)}</p>
        <p class="pick-rating"><span class="stars">${bintangPilihan(b.rating, b.totalUlasan)}</span> ${esc(teksRatingPilihan(b))}</p>
        <p class="pick-desc">Buku karya ${esc(b.author)}.</p>
        <a href="detail-buku.php?id=${encodeURIComponent(b.id)}" class="pick-link">Lihat detail dan rating</a>
    </div>
`).join('');

let cur = 0;
const slides = Array.from(document.querySelectorAll('.slide'));
const dots = Array.from(document.querySelectorAll('.dot-btn'));

function show(i) {
    if (!slides.length) return;
    cur = (i + slides.length) % slides.length;
    slides.forEach((slide, index) => { slide.hidden = index !== cur; });
    dots.forEach((dot, index) => { dot.classList.toggle('active', index === cur); });
}

const nextBtn = document.getElementById('next');
if (nextBtn) {
    nextBtn.addEventListener('click', () => { show(cur + 1); mulaiAutoSlider(); });
}

const prevBtn = document.getElementById('prev');
if (prevBtn) {
    prevBtn.addEventListener('click', () => { show(cur - 1); mulaiAutoSlider(); });
}

dots.forEach((dot, index) => {
    dot.addEventListener('click', () => { show(index); mulaiAutoSlider(); });
});

let autoSlider;
function mulaiAutoSlider() {
    clearInterval(autoSlider);
    autoSlider = setInterval(() => { show(cur + 1); }, 5000);
}

show(0);
mulaiAutoSlider();

const heroCard = document.querySelector('.hero-card');
if (heroCard) {
    heroCard.addEventListener('mouseenter', () => { clearInterval(autoSlider); });
    heroCard.addEventListener('mouseleave', () => { mulaiAutoSlider(); });
}

const menuBtn = document.getElementById('menu-btn');
const mobileMenu = document.getElementById('menu-mobile');

function setMenu(open) {
    mobileMenu.classList.toggle('open', open);
    menuBtn.setAttribute('aria-expanded', String(open));
}

if (menuBtn && mobileMenu) {
    menuBtn.addEventListener('click', () => { setMenu(!mobileMenu.classList.contains('open')); });
    mobileMenu.querySelectorAll('a').forEach(a => { a.addEventListener('click', () => setMenu(false)); });
}

render();
show(0);
</script>

<script>
function updateThemeIcon() {
    const sunIcon = document.getElementById('sunIcon');
    const moonIcon = document.getElementById('moonIcon');
    if (!sunIcon || !moonIcon) return;

    if (document.documentElement.classList.contains('dark-mode')) {
        sunIcon.style.display = 'block';
        moonIcon.style.display = 'none';
    } else {
        sunIcon.style.display = 'none';
        moonIcon.style.display = 'block';
    }
}

function toggleTheme() {
    const html = document.documentElement;
    const isDark = html.classList.contains('dark-mode');

    if (isDark) {
        html.classList.remove('dark-mode');
        localStorage.setItem('theme', 'light');
    } else {
        html.classList.add('dark-mode');
        localStorage.setItem('theme', 'dark');
    }
    updateThemeIcon();
}

document.addEventListener('DOMContentLoaded', () => {
    updateThemeIcon();
});
updateThemeIcon();
</script>

</body>
</html>