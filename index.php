<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: landing.php");
    exit;
}

global $conn;

$userID = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'Pengunjung';
$role = $_SESSION['level'] ?? 'siswa';
$kelasUser = $_SESSION['kelas'] ?? '';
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

/* ==================== DATA BUKU ==================== */

$queryBuku = mysqli_query(
    $conn,
    "SELECT * FROM buku ORDER BY BukuID DESC"
);

$books = [];

if ($queryBuku) {
    while ($row = mysqli_fetch_assoc($queryBuku)) {

        /*
         * NORMALISASI KATEGORI
         *
         * Database bisa berisi:
         * Fiksi Populer
         * Klasik dan Tugas
         * Bacaan Anak
         *
         * Tetapi sistem filter menggunakan:
         * fiksi
         * klasik
         * anak
         *
         * Jadi kategori disamakan terlebih dahulu.
         */

        $kategoriAsli =
            strtolower(
                trim(
                    (string)($row['kategori'] ?? '')
                )
            );

        if (strpos($kategoriAsli, 'fiksi') !== false) {

            $kategori =
                'fiksi';

        } elseif (
            strpos($kategoriAsli, 'klasik') !== false ||
            strpos($kategoriAsli, 'tugas') !== false
        ) {

            $kategori =
                'klasik';

        } elseif (
            strpos($kategoriAsli, 'anak') !== false
        ) {

            $kategori =
                'anak';

        } else {

            $kategori =
                $kategoriAsli;
        }

        $books[] = [
            'id' => (int)$row['BukuID'],

            'title' =>
                $row['judul'],

            'author' =>
                $row['penulis'],

            'cat' =>
                $kategori,

            'stok' =>
                (int)$row['stok'],

            'pilihan' =>
                (int)($row['is_pilihan'] ?? 0),

            'status' =>
                (int)$row['stok'] > 0
                    ? 'Tersedia'
                    : 'Stok habis',

            'img' =>
                !empty($row['cover_path'])
                    ? $row['cover_path']
                    : 'perpus-images/no-cover.jpg'
        ];
    }
}

/* ==================== PILIHAN PUSTAKAWAN (dikelola admin) ==================== */

$pilihanConfig = [
    'eyebrow' => 'Pilihan pustakawan',
    'title' => 'Bukan sekadar membaca, tetapi menemukan wawasan baru.',
    'description' => 'Temukan rekomendasi buku pilihan yang dapat membantu kegiatan belajar dan menambah pengetahuan.'
];
$rCfgPil = @mysqli_query($conn, "SELECT eyebrow, title, description FROM pilihan_config WHERE id = 1 LIMIT 1");
if ($rCfgPil && ($cPil = mysqli_fetch_assoc($rCfgPil))) {
    if (!empty($cPil['eyebrow'])) $pilihanConfig['eyebrow'] = $cPil['eyebrow'];
    if (!empty($cPil['title'])) $pilihanConfig['title'] = $cPil['title'];
    if (!empty($cPil['description'])) $pilihanConfig['description'] = $cPil['description'];
}
if ($rCfgPil) mysqli_free_result($rCfgPil);

/* ==================== KUNJUNGAN ==================== */

$pesanKunjungan = '';
$jenisPesan = '';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['kirim_kunjungan'])
) {

    $nama =
        trim(
            $_POST['nama'] ?? ''
        );

    $kelas =
        trim(
            $_POST['kelas'] ?? ''
        );

    $tanggal =
        $_POST['tanggal'] ?? '';

    $keperluan =
        trim(
            $_POST['keperluan'] ?? ''
        );

        $catatan = null;

    if (
        $nama === '' ||
        $kelas === '' ||
        $tanggal === '' ||
        $keperluan === ''
    ) {

        $pesanKunjungan =
            'Semua data kunjungan harus diisi.';

        $jenisPesan =
            'error';

    } elseif (
        strtotime($tanggal) <
        strtotime(date('Y-m-d'))
    ) {

        $pesanKunjungan =
            'Tanggal kunjungan tidak boleh sebelum hari ini.';

        $jenisPesan =
            'error';

    } else {

        $statusKunjungan =
            'Menunggu';

        $stmt =
            $stmt =
    mysqli_prepare(
        $conn,
        "INSERT INTO kunjungan
        (
            UserID,
            nama,
            kelas,
            tgl_rencana,
            keperluan,
            status,
            catatan
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)"
    );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "issssss",
                $userID,
                $nama,
                $kelas,
                $tanggal,
                $keperluan,
                $statusKunjungan,
                $catatan
            );

            if (
                mysqli_stmt_execute($stmt)
            ) {

                $pesanKunjungan =
                    'Pendaftaran kunjungan berhasil dikirim. Silakan menunggu persetujuan admin.';

                $jenisPesan =
                    'ok';

            } else {

                $pesanKunjungan =
                    'Pendaftaran gagal disimpan.';

                $jenisPesan =
                    'error';
            }

            mysqli_stmt_close($stmt);

        } else {

            $pesanKunjungan =
                'Gagal menyiapkan proses kunjungan.';

            $jenisPesan =
                'error';
        }
    }
}

/* ==================== PENGAJUAN PEMINJAMAN PENDING ==================== */

$loanStatusByBook = [];

if ($userID > 0) {

    $stmtStatus =
        mysqli_prepare(
            $conn,
            "SELECT BukuID, status_peminjaman
             FROM peminjaman
             WHERE UserID = ?
             ORDER BY PeminjamanID DESC"
        );

    if ($stmtStatus) {

        mysqli_stmt_bind_param(
            $stmtStatus,
            "i",
            $userID
        );

        if (
            mysqli_stmt_execute($stmtStatus)
        ) {

            mysqli_stmt_bind_result(
                $stmtStatus,
                $statusBukuID,
                $statusPeminjaman
            );

            while (
                mysqli_stmt_fetch($stmtStatus)
            ) {

                $statusBukuID =
                    (int)$statusBukuID;

                if (
                    !array_key_exists(
                        $statusBukuID,
                        $loanStatusByBook
                    )
                ) {

                    $loanStatusByBook[
                        $statusBukuID
                    ] =
                        $statusPeminjaman;
                }
            }
        }

        mysqli_stmt_close(
            $stmtStatus
        );
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Perpustakaan SKaju</title>

<link
    rel="preconnect"
    href="https://fonts.googleapis.com"
>

<link
    rel="preconnect"
    href="https://fonts.gstatic.com"
    crossorigin
>

<link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600&display=swap"
    rel="stylesheet"
>

<link
    rel="stylesheet"
    href="style-skaju-murni.css?v=20261002-status"
>
<!-- DARK MODE -->
<script>
(function () {
    const savedTheme = localStorage.getItem('theme');

    const darkMode =
        savedTheme === 'dark' ||
        (
            !savedTheme &&
            window.matchMedia('(prefers-color-scheme: dark)').matches
        );

    if (darkMode) {
        document.documentElement.classList.add('dark-mode');
    }
})();
</script>

<style>
/* =========================================================
   DARK MODE - INDEX.PHP
   ========================================================= */

html.dark-mode {
    background: #0F172A;
}

html.dark-mode body {
    background: #0F172A !important;
    color: #F1F5F9 !important;
}

/* HEADER */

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

/* SECTION / CARD */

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

/* Background putih umum */

html.dark-mode section,
html.dark-mode main {
    background-color: #0F172A;
}

/* TEKS */

html.dark-mode h1,
html.dark-mode h2,
html.dark-mode h3,
html.dark-mode h4,
html.dark-mode p,
html.dark-mode label,
html.dark-mode .section-title,
html.dark-mode .hero-title,
html.dark-mode .visit-title,
html.dark-mode .rail-title,
html.dark-mode .collab-title,
html.dark-mode .book-title,
html.dark-mode .book-name {
    color: #F1F5F9 !important;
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

/* LINK */

html.dark-mode a {
    color: #CBD5E1;
}

html.dark-mode a:hover {
    color: #7DD3FC;
}

/* INPUT / SELECT / TEXTAREA */

html.dark-mode input,
html.dark-mode select,
html.dark-mode textarea {
    background: #1E293B !important;
    color: #F1F5F9 !important;
    border-color: #475569 !important;
}

html.dark-mode input::placeholder,
html.dark-mode textarea::placeholder {
    color: #94A3B8 !important;
}

html.dark-mode select option {
    background: #1E293B;
    color: #F1F5F9;
}

/* KARTU KUNJUNGAN */

html.dark-mode .visit-note {
    background: linear-gradient(
        135deg,
        #1E3A5F,
        #0369A1
    ) !important;
}

html.dark-mode .visit-note-desc {
    color: #BAE6FD !important;
}

/* KARTU BUKU */

html.dark-mode .rail-item {
    box-shadow: none;
}

html.dark-mode .rail-item:hover,
html.dark-mode .collab-card:hover {
    border-color: #38BDF8 !important;
}

/* FOOTER */

html.dark-mode .site-footer {
    background: #0F172A !important;
    border-top-color: #334155 !important;
}

html.dark-mode .footer-title {
    color: #F1F5F9 !important;
}

html.dark-mode .footer-desc,
html.dark-mode .footer-nav a {
    color: #94A3B8 !important;
}

/* ================================
   DARK MODE BUTTON
   ================================ */

.theme-toggle-wrap {
    position: fixed;
    top: 66px;
    right: 14px;

    width: 54px;
    height: 54px;

    z-index: 99999;

    margin: 0;
    padding: 0;

    display: block;

    pointer-events: none;
}

.theme-toggle {
    pointer-events: auto !important;
}
.theme-toggle {
    position: absolute;
    right: 85px;
    top: 50%;
    transform: translateY(-50%);

    width: 64px;
    height: 64px;

    border-radius: 50%;
    border: 1px solid #d7e2ef;

    background: #ffffff;

    display: flex;
    align-items: center;
    justify-content: center;

    cursor: pointer;
    z-index: 9999;

    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);

    transition: 0.25s ease;
}
.theme-toggle:hover {
    transform: scale(1.05);
}


/* ICON */

.theme-icon {
    width: 26px;
    height: 26px;

    min-width: 26px;
    max-width: 26px;

    min-height: 26px;
    max-height: 26px;

    display: block;
}


/* DARK MODE = MATAHARI */

html.dark-mode .sun-icon {
    display: block;
    color: #FDBA3B;
}

html.dark-mode .moon-icon {
    display: none;
}


/* LIGHT MODE = BULAN */

html:not(.dark-mode) .sun-icon {
    display: none;
}

html:not(.dark-mode) .moon-icon {
    display: block;
    color: #111827;
}


/* LIGHT MODE BUTTON */

html:not(.dark-mode) .theme-toggle {
    background: #ffffff;
    border-color: #d9e2ec;

    box-shadow:
        0 5px 18px rgba(15, 23, 42, 0.15);
}


/* MOBILE */

@media (max-width: 768px) {

    .theme-toggle-wrap {
        top: 68px;
        right: 10px;

        width: 52px;
        height: 52px;
    }

    .theme-toggle {
        width: 52px;
        height: 52px;

        min-width: 52px;
        max-width: 52px;

        min-height: 52px;
        max-height: 52px;
    }

    .theme-icon {
        width: 25px;
        height: 25px;

        min-width: 25px;
        max-width: 25px;

        min-height: 25px;
        max-height: 25px;
    }
}

/* =========================================================
   DARK MODE INDEX - MENGIKUTI DASHBOARD ADMIN
   ========================================================= */

html.dark-mode body {
    background: #0f172a !important;
    color: #f1f5f9 !important;
}

/* Semua section utama */
html.dark-mode .section,
html.dark-mode main {
    background: #0f172a !important;
}

/* =========================================================
   PILIHAN PUSTAKAWAN
   ========================================================= */

/* Pembungkus seluruh bagian pilihan pustakawan */
html.dark-mode #pilihan .picks {
    background: #1e2a3d !important;
    border-color: #34445c !important;
}

/* Bagian kiri */
html.dark-mode #pilihan .picks-side {
    background: #155e8a !important;
    color: #ffffff !important;
}

/* Judul kecil */
html.dark-mode #pilihan .picks-eyebrow {
    color: #facc15 !important;
}

/* Judul utama */
html.dark-mode #pilihan .picks-title {
    color: #ffffff !important;
}

/* Deskripsi */
html.dark-mode #pilihan .picks-desc {
    color: #dbeafe !important;
}

/* Area kanan */
html.dark-mode #pilihan .picks-grid-wrap {
    background: #1e2a3d !important;
    border-color: #34445c !important;
}

/* Card buku pilihan */
html.dark-mode #pilihan .pick-card {
    background: #1e2a3d !important;
    border: 1px solid #34445c !important;
    color: #f1f5f9 !important;
    box-shadow: none !important;
}

/* Judul buku */
html.dark-mode #pilihan .pick-card .pick-title {
    color: #f8fafc !important;
}

/* Label */
html.dark-mode #pilihan .pick-card .pick-label {
    color: #94a3b8 !important;
}

/* Deskripsi buku */
html.dark-mode #pilihan .pick-card .pick-desc {
    color: #94a3b8 !important;
}

/* Link cek katalog */
html.dark-mode #pilihan .pick-card .pick-link {
    color: #93c5fd !important;
}

/* Hover card */
html.dark-mode #pilihan .pick-card:hover {
    background: #26364d !important;
    border-color: #3b82f6 !important;
}


/* =========================================================
   KATALOG CEPAT
   ========================================================= */

html.dark-mode #katalog {
    background: #0f172a !important;
}

html.dark-mode #katalog .book-card {
    background: #1e2a3d !important;
    border-color: #34445c !important;
    color: #f1f5f9 !important;
    box-shadow: none !important;
}

html.dark-mode #katalog .book-title {
    color: #f8fafc !important;
}

html.dark-mode #katalog .book-author {
    color: #94a3b8 !important;
}


/* =========================================================
   KOLABORASI
   ========================================================= */

html.dark-mode #kolaborasi .collab-card {
    background: #1e2a3d !important;
    border-color: #34445c !important;
    color: #f1f5f9 !important;
}

html.dark-mode #kolaborasi .collab-card h3,
html.dark-mode #kolaborasi .collab-title {
    color: #f8fafc !important;
}

html.dark-mode #kolaborasi .collab-card p,
html.dark-mode #kolaborasi .collab-desc {
    color: #94a3b8 !important;
}


/* =========================================================
   BUKU BARU
   ========================================================= */

html.dark-mode #baru {
    background: #0f172a !important;
}

html.dark-mode #baru .book-card {
    background: #1e2a3d !important;
    border-color: #34445c !important;
    color: #f1f5f9 !important;
}


/* =========================================================
   KUNJUNGAN
   ========================================================= */

html.dark-mode #kunjungan {
    background: #0f172a !important;
}

html.dark-mode #kunjungan .visit-card,
html.dark-mode #kunjungan .visit-form {
    background: #1e2a3d !important;
    border-color: #34445c !important;
    color: #f1f5f9 !important;
}

html.dark-mode #kunjungan h2,
html.dark-mode #kunjungan h3,
html.dark-mode #kunjungan .visit-title {
    color: #f8fafc !important;
}

html.dark-mode #kunjungan p,
html.dark-mode #kunjungan label {
    color: #cbd5e1 !important;
}

html.dark-mode #kunjungan input,
html.dark-mode #kunjungan textarea,
html.dark-mode #kunjungan select {
    background: #111827 !important;
    color: #f8fafc !important;
    border-color: #475569 !important;
}


/* =========================================================
   HERO
   ========================================================= */

html.dark-mode .hero-card {
    background: #1e2a3d !important;
    border-color: #34445c !important;
}

html.dark-mode .hero-title {
    color: #f8fafc !important;
}

html.dark-mode .hero-desc {
    color: #cbd5e1 !important;
}


/* =========================================================
   TEKS SECTION
   ========================================================= */

html.dark-mode .section-title {
    color: #facc15 !important;
}

html.dark-mode .section-sub {
    color: #94a3b8 !important;
}


/* =========================================================
   FOOTER
   ========================================================= */

html.dark-mode .site-footer {
    background: #0b1120 !important;
    border-top-color: #334155 !important;
}

html.dark-mode .footer-title {
    color: #f8fafc !important;
}

html.dark-mode .footer-desc,
html.dark-mode .footer-nav a {
    color: #94a3b8 !important;
}

/* =========================================================
   POSISI TOMBOL DARK MODE - POJOK KANAN
   ========================================================= */

#theme-toggle,
#dark-mode-toggle,
.dark-mode-toggle,
.theme-toggle {
    position: fixed !important;
    top: 75px !important;
    right: 10px !important;

    width: 52px !important;
    height: 52px !important;
    min-width: 52px !important;
    min-height: 52px !important;

    border-radius: 50% !important;

    z-index: 99999 !important;

    display: flex !important;
    align-items: center !important;
    justify-content: center !important;

    cursor: pointer !important;

    background: #ffffff !important;
    color: #0f172a !important;

    border: 1px solid #dbe5f0 !important;

    box-shadow:
        0 4px 15px rgba(15, 23, 42, 0.18) !important;
}
/* ICON */

.theme-icon {
    width: 26px !important;
    height: 26px !important;

    min-width: 26px !important;
    max-width: 26px !important;

    min-height: 26px !important;
    max-height: 26px !important;
}


/* LIGHT MODE */

html:not(.dark-mode) .theme-toggle {
    background: #ffffff !important;
    color: #111827 !important;
    border-color: #d9e2ec !important;
}


/* DARK MODE */

html.dark-mode .theme-toggle {
    background: #172033 !important;
    color: #facc15 !important;
    border-color: #355071 !important;

    box-shadow:
        0 4px 18px rgba(0, 0, 0, 0.35) !important;
}


/* =========================================================
   MOBILE - TETAP POJOK KANAN
   ========================================================= */

@media (max-width: 768px) {

    #theme-toggle,
    #dark-mode-toggle,
    .dark-mode-toggle,
    .theme-toggle {
        top: 78px !important;

        right: 10px !important;

        width: 58px !important;
        height: 58px !important;

        min-width: 58px !important;
        min-height: 58px !important;

        font-size: 24px !important;
    }

    .theme-icon {
        width: 25px !important;
        height: 25px !important;

        min-width: 25px !important;
        max-width: 25px !important;

        min-height: 25px !important;
        max-height: 25px !important;
    }
}

/* =========================================================
   DARK MODE - SLIDER BAR HERO
   ========================================================= */

html.dark-mode .slider-bar {
    background: #1e293b !important;
    border-color: #334155 !important;
}

html.dark-mode .arrow-btn {
    background: #1e293b !important;
    color: #f8fafc !important;
    border-color: #475569 !important;
}

html.dark-mode .arrow-btn:hover {
    background: #334155 !important;
    color: #ffffff !important;
}

html.dark-mode .dot-btn {
    background: transparent !important;
}

html.dark-mode .dot-indicator {
    background: #475569 !important;
}

html.dark-mode .dot-btn.active .dot-indicator {
    background: #2563eb !important;
}

.dark-mode .pill.pill-accent {
    background: #000000 !important;
}

/* =========================================================
   DARK MODE - HERO CARD
   ========================================================= */

html.dark-mode .hero-card {
    background: #1E293B !important;
    border-color: #334155 !important;
}

/* Bagian kiri hero */
html.dark-mode .slide-text {
    background: #1E293B !important;
}

/* Hero slide 2 - bagian kanan */
html.dark-mode .slide-visual-light {
    background: #1E293B !important;
    color: #F1F5F9 !important;
    border-color: #334155 !important;
}

/* Hero slide 3 - bagian kanan */
html.dark-mode .slide-visual-white {
    background: #1E293B !important;
    color: #F1F5F9 !important;
    border-color: #334155 !important;
}

/* Judul dan deskripsi hero */
html.dark-mode .hero-title {
    color: #F8FAFC !important;
}

html.dark-mode .hero-desc {
    color: #CBD5E1 !important;
}

html.dark-mode .eyebrow {
    color: #7DD3FC !important;
}

/* Kotak-kotak pada slide Tantangan Membaca */
html.dark-mode .challenge-list li {
    background: #273449 !important;
    color: #F1F5F9 !important;
    border-color: #475569 !important;
}

html.dark-mode .challenge-list li .val {
    color: #7DD3FC !important;
}

/* Kotak aksen tetap memakai gradient */
html.dark-mode .challenge-list li.accent {
    background: var(--grad) !important;
    color: #FFFFFF !important;
    border-color: transparent !important;
}

html.dark-mode .challenge-list li.accent .val {
    color: #FFFFFF !important;
}

/* Isi slide Kunjungan */
html.dark-mode .slot-title {
    color: #F8FAFC !important;
}

html.dark-mode .slot-desc {
    color: #CBD5E1 !important;
}

/* Garis pemisah hero */
html.dark-mode .slide-visual-white,
html.dark-mode .slide-visual-light,
html.dark-mode .slider-bar {
    border-color: #334155 !important;
}

</style>

</head>

<body>
<!-- DARK MODE BUTTON -->
<!-- ==================== DARK MODE TOGGLE ==================== -->
<div class="theme-toggle-wrap">
    <button
        id="themeToggle"
        type="button"
        onclick="toggleTheme()"
        class="theme-toggle"
        aria-label="Ganti mode tampilan"
    >

        <!-- ICON MATAHARI -->
        <svg
            id="sunIcon"
            class="theme-icon sun-icon"
            viewBox="0 0 24 24"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
        >
            <circle
                cx="12"
                cy="12"
                r="4"
                fill="currentColor"
            />

            <path
                d="M12 2V4"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
            />

            <path
                d="M12 20V22"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
            />

            <path
                d="M4.93 4.93L6.34 6.34"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
            />

            <path
                d="M17.66 17.66L19.07 19.07"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
            />

            <path
                d="M2 12H4"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
            />

            <path
                d="M20 12H22"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
            />

            <path
                d="M4.93 19.07L6.34 17.66"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
            />

            <path
                d="M17.66 6.34L19.07 4.93"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
            />
        </svg>


        <!-- ICON BULAN -->
        <svg
            id="moonIcon"
            class="theme-icon moon-icon"
            viewBox="0 0 24 24"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
        >
            <path
                d="M21 12.79C20.37 17.4 16.4 21 11.61 21C6.39 21 2.16 16.77 2.16 11.55C2.16 6.76 5.76 2.79 10.37 2.16C9.37 3.5 8.78 5.16 8.78 6.96C8.78 11.38 12.36 14.96 16.78 14.96C18.58 14.96 20.24 14.37 21.58 13.37C21.4 13.17 21.21 12.98 21 12.79Z"
                fill="currentColor"
            />
        </svg>

    </button>
</div>

<?php require __DIR__ . '/navbaruser.php'; ?>


<main id="atas">

<!-- ==================== HERO ==================== -->

<section
    class="hero"
    aria-label="Sorotan perpustakaan"
>

    <div class="container">

        <div class="hero-card">

            <div id="slides" class="slides">

                <div
                    class="slide"
                    data-slide="0"
                >

                    <div class="slide-text">

                        <p class="eyebrow">
                            Koleksi semester ini
                        </p>

                        <h1 class="hero-title">
                            Buku baru sudah masuk rak,
                            siap dipinjam.
                        </h1>

                        <p class="hero-desc">
                            Temukan berbagai koleksi buku
                            pelajaran, pengetahuan, dan
                            bacaan menarik di perpustakaan sekolah.
                        </p>

                        <div class="hero-cta">

                            <a
                                href="#baru"
                                class="btn btn-primary on-dark"
                            >
                                Lihat buku baru
                            </a>

                            <a
                                href="katalog.php"
                                class="btn btn-outline"
                            >
                                Cari di katalog
                            </a>

                        </div>

                    </div>

                    <div class="slide-visual-dark">

                        <div class="covers">

                            <div class="cover-wrap">

                                <img
                                    src="buku/bumi.jpg"
                                    alt="Cover buku"
                                    class="c1"
                                >

                                <span class="badge-baru">
                                    BARU
                                </span>

                            </div>

                            <img
                                src="buku/buku-02.jpg"
                                alt="Cover buku"
                                class="c2"
                            >

                            <img
                                src="buku/buku-05.jpg"
                                alt="Cover buku"
                                class="c3"
                            >

                            <img
                                src="buku/buku-08.jpg"
                                alt="Cover buku"
                                class="c4"
                            >

                        </div>

                    </div>

                </div>


                <div
                    class="slide"
                    data-slide="1"
                    hidden
                >

                    <div class="slide-text">

                        <p class="eyebrow">
                            Tantangan membaca
                        </p>

                        <h2 class="hero-title">
                            30 hari, 2 buku, 1 ulasan.
                        </h2>

                        <p class="hero-desc">
                            Ikuti kegiatan membaca untuk
                            menambah wawasan dan membangun
                            kebiasaan literasi.
                        </p>

                        <div class="hero-cta">

                            <a
                                href="#pilihan"
                                class="btn btn-primary on-dark"
                            >
                                Lihat pilihan bulan ini
                            </a>

                        </div>

                    </div>

                    <div class="slide-visual-light">

                        <ul class="challenge-list">

                            <li>

                                <span>
                                    Minggu 1 sampai 2,
                                    baca fiksi
                                </span>

                                <span class="val">
                                    1 buku
                                </span>

                            </li>

                            <li>

                                <span>
                                    Minggu 3 sampai 4,
                                    baca nonfiksi
                                </span>

                                <span class="val">
                                    1 buku
                                </span>

                            </li>

                            <li class="accent">

                                <span>
                                    Tulis ulasan 150 kata
                                </span>

                                <span class="val">
                                    Pajang
                                </span>

                            </li>

                        </ul>

                    </div>

                </div>


                <div
                    class="slide"
                    data-slide="2"
                    hidden
                >

                    <div class="slide-text">

                        <p class="eyebrow">
                            Kunjungan kelas
                        </p>

                        <h2 class="hero-title">
                            Guru bisa booking 1 jam penuh.
                        </h2>

                        <p class="hero-desc">
                            Jadwalkan kunjungan kelas agar
                            kegiatan literasi berjalan teratur.
                        </p>

                        <div class="hero-cta">

                            <a
                                href="#kunjungan"
                                class="btn btn-primary on-dark"
                            >
                                Isi form kunjungan
                            </a>

                        </div>

                    </div>

                    <div class="slide-visual-white">

                        <div>

                            <p class="slot-title">
                                Slot minggu ini
                            </p>

                            <p class="slot-desc">
                                Selasa 09.00, X IPA 1.
                                Rabu 10.00, kosong.
                                Kamis 08.00, XI IPS 2.
                            </p>

                        </div>

                    </div>

                </div>

            </div>


            <div class="slider-bar">

                <div
                    class="dots"
                    role="tablist"
                >

                    <button
                        type="button"
                        data-dot="0"
                        class="dot-btn active"
                    >
                        <span class="dot-indicator"></span>
                    </button>

                    <button
                        type="button"
                        data-dot="1"
                        class="dot-btn"
                    >
                        <span class="dot-indicator"></span>
                    </button>

                    <button
                        type="button"
                        data-dot="2"
                        class="dot-btn"
                    >
                        <span class="dot-indicator"></span>
                    </button>

                </div>


                <div class="arrows">

                    <button
                        id="prev"
                        type="button"
                        class="arrow-btn"
                    >
                        ‹
                    </button>

                    <button
                        id="next"
                        type="button"
                        class="arrow-btn"
                    >
                        ›
                    </button>

                </div>

            </div>

        </div>

    </div>

</section>

<!-- ==================== PILIHAN PUSTAKAWAN ==================== -->

<section
    id="pilihan"
    class="section large"
>

    <div class="container">

        <div class="picks">

            <div class="picks-side">

                <p class="picks-eyebrow">
                    <?= aman($pilihanConfig['eyebrow']); ?>
                </p>

                <h2 class="picks-title">
                    <?= aman($pilihanConfig['title']); ?>
                </h2>

                <p class="picks-desc">
                    <?= aman($pilihanConfig['description']); ?>
                </p>

                <a
                    href="#kunjungan"
                    class="btn btn-gold on-dark"
                >
                    Minta sesi bedah buku
                </a>

            </div>


            <div
                class="picks-grid-wrap"
                id="staff-picks"
            ></div>

        </div>

    </div>

</section>


<!-- ==================== KOLABORASI ==================== -->

<!-- <section
    id="kolaborasi"
    class="section large"
>

    <div class="container">

        <div class="section-head">

            <div>

                <p class="pill pill-navy">
                    Komunitas
                </p>

                <h2 class="section-title">
                    Kolaborasi sekolah
                </h2>

            </div>

            <a
                href="#kunjungan"
                class="link-more"
            >
                Usulkan kolaborasi
            </a>

        </div>


        <div class="collab-grid">

            <a
                href="#kunjungan"
                class="collab-card collab-blue"
            >

                <p class="collab-title">
                    OSIS x Perpus
                </p>

                <p class="collab-desc">
                    Lomba ulasan 150 kata,
                    pemenang dipajang sebulan.
                </p>

            </a>


            <a
                href="#kunjungan"
                class="collab-card collab-orange"
            >

                <p class="collab-title">
                    Guru Tamu
                </p>

                <p class="collab-desc">
                    Guru mapel bedah 1 bab
                    dari buku pilihan.
                </p>

            </a>


            <a
                href="#kunjungan"
                class="collab-card accent on-dark"
            >

                <p class="collab-title">
                    Klub Baca Jumat
                </p>

                <p class="collab-desc">
                    15.00 sampai 16.00,
                    bawa 1 buku bebas.
                </p>

            </a>


            <a
                href="#kunjungan"
                class="collab-card collab-gold"
            >

                <p class="collab-title">
                    Ekskul Komik
                </p>

                <p class="collab-desc">
                    Gambar ulang 1 halaman
                    komik sains favorit.
                </p>

            </a>

        </div>

    </div>

</section> -->


<!-- ==================== BUKU BARU ==================== -->

<section
    id="baru"
    class="section large"
>

    <div class="container">

        <p class="pill pill-accent">
            Katalog
        </p>

        <h2 class="section-title">
            Buku baru per rak
        </h2>

        <p class="section-sub">
            Jelajahi berbagai kategori
            koleksi perpustakaan.
        </p>


        <div
            class="rails"
            id="rails"
        ></div>

    </div>

</section>


<!-- ==================== KUNJUNGAN ==================== -->

<section
    id="kunjungan"
    class="section large"
>

    <div class="container">

        <div class="visit-card">

            <div>

                <p class="visit-eyebrow">
                    Kunjungi perpus
                </p>

                <h2 class="visit-title">
                    Daftar kunjungan kelas
                </h2>

                <p class="visit-sub">
                    Isi formulir kunjungan
                    perpustakaan sekolah.
                </p>

                <ul class="visit-list">

                    <li>
                        Maksimal 32 siswa per sesi
                    </li>

                    <li>
                        Bawa kartu anggota
                        atau surat guru
                    </li>

                    <li>
                        Pinjam maksimal 2 buku
                        per siswa
                    </li>

                </ul>


                <div class="visit-note">

                    <p class="visit-note-title">
                        Kartu anggota perpustakaan
                    </p>

                    <p class="visit-note-desc">
                        Siswa dapat menggunakan layanan
                        perpustakaan sesuai ketentuan sekolah.
                    </p>

                </div>

            </div>


            <form
                id="visit-form"
                class="visit-form"
                method="POST"
            >

                <div class="field">

                    <label for="nama">
                        Nama wali kelas atau siswa
                    </label>

                    <input
                        id="nama"
                        name="nama"
                        type="text"
                        value="<?= aman($username); ?>"
                        placeholder="Masukkan nama"
                        required
                    >

                    <p
                        id="e-nama"
                        class="field-error"
                    >
                        Isi minimal 3 huruf.
                    </p>

                </div>


                <div class="field">

                    <label for="kelas">
                        Kelas
                    </label>

                    <input
                        id="kelas"
                        name="kelas"
                        type="text"
                        value="<?= aman($kelasUser); ?>"
                        placeholder="Contoh: XI RPL 1"
                        required
                    >

                    <p
                        id="e-kelas"
                        class="field-error"
                    >
                        Isi kelas terlebih dahulu.
                    </p>

                </div>


                <div class="field">

                    <label for="tanggal">
                        Tanggal rencana
                    </label>

                    <input
                        id="tanggal"
                        name="tanggal"
                        type="date"
                        min="<?= date('Y-m-d'); ?>"
                        required
                    >

                    <p
                        id="e-tanggal"
                        class="field-error"
                    >
                        Pilih tanggal kunjungan.
                    </p>

                </div>


                <div class="field">

                    <label for="keperluan">
                        Keperluan
                    </label>

                    <input
                        id="keperluan"
                        name="keperluan"
                        type="text"
                        placeholder="Contoh: Pinjam untuk tugas"
                        required
                    >
                    

                    <p
                        id="e-keperluan"
                        class="field-error"
                    >
                        Pilih keperluan dulu.
                    </p>

                </div>


                <button
                    id="visit-btn"
                    name="kirim_kunjungan"
                    value="1"
                    type="submit"
                    class="btn btn-accent btn-block on-dark"
                >
                    Kirim pendaftaran
                </button>


                <p
                    id="visit-msg"
                    class="form-msg <?= aman($jenisPesan); ?>"
                >
                    <?= aman($pesanKunjungan); ?>
                </p>

            </form>

        </div>

    </div>

</section>

</main>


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
                    <a href="#kunjungan" class="footer-navy-link">Jadwal kunjungan kelas</a>
                </li>

                <li>
                    <a href="#pilihan" class="footer-navy-link">Pilihan pustakawan</a>
                </li>

            </ul>

        </nav>


        <nav aria-label="Tautan cepat">

            <h2 class="footer-navy-heading">Tautan</h2>

            <ul class="footer-navy-list">

                <li>
                    <a href="#baru" class="footer-navy-link">Buku baru per rak</a>
                </li>

                <li>
                    <a href="katalog.php" class="footer-navy-link">Katalog buku</a>
                </li>

                <li>
                    <a href="daftar.php" class="footer-navy-link">Daftar akun</a>
                </li>

                <li>
                    <a href="login.php" class="footer-navy-link">Login siswa dan admin</a>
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


<!-- TOAST -->

<div
    id="toast"
    class="toast hidden"
    role="status"
    aria-live="polite"
></div>


<script>

const books =
    <?= json_encode(
        $books,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    ); ?>;

let cat = 'semua';

let q = '';

const grid =
    document.getElementById('grid');

const count =
    document.getElementById('count');

const emptyBox =
    document.getElementById('empty');

const resetBtn =
    document.getElementById('reset-btn');

const toast =
    document.getElementById('toast');

let toastT;


/* ==================== TOAST ==================== */

function showToast(message)
{
    toast.textContent =
        message;

    toast.classList.remove(
        'hidden'
    );

    clearTimeout(toastT);

    toastT =
        setTimeout(
            () => {
                toast.classList.add(
                    'hidden'
                );
            },
            3000
        );
}


/* ==================== ESCAPE HTML ==================== */

function esc(s)
{
    return String(
        s ?? ''
    ).replace(
        /[&<>"']/g,
        c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[c])
    );
}


/* ==================== FILTER BUKU ==================== */

function list()
{
    const search =
        q.trim().toLowerCase();

    return books.filter(b => {

        const kategori =
            cat === 'semua' ||
            b.cat === cat;

        const pencarian =
            !search ||
            b.title
                .toLowerCase()
                .includes(search) ||
            b.author
                .toLowerCase()
                .includes(search);

        return kategori &&
            pencarian;
    });
}


/* ==================== STATUS PEMINJAMAN ==================== */

const loanStatusByBook =
    <?= json_encode(
        $loanStatusByBook,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    ); ?>;


function getLoanStatus(bookId)
{
    return loanStatusByBook[
        String(bookId)
    ] || null;
}


function statusBadge(status)
{
    if (
        status === 'pending'
    ) {

        return `
            <span
                class="loan-status pending"
                title="Pengajuan sedang menunggu persetujuan admin"
            >
                <span class="loan-status-dot"></span>
                Menunggu
            </span>
        `;
    }


    if (
        status === 'dipinjam'
    ) {

        return `
            <span
                class="loan-status diterima"
                title="Pengajuan telah disetujui admin"
            >
                <span class="loan-status-dot"></span>
                Diterima
            </span>
        `;
    }


    if (
        status === 'ditolak'
    ) {

        return `
            <span
                class="loan-status ditolak"
                title="Pengajuan ditolak admin"
            >
                <span class="loan-status-dot"></span>
                Ditolak
            </span>
        `;
    }


    return '';
}


/* ==================== CARD BUKU ==================== */

function card(b)
{
    const habis =
        b.stok <= 0;

    const status =
        getLoanStatus(b.id);

    const menunggu =
        status === 'pending';

    const diterima =
        status === 'dipinjam';

    const ditolak =
        status === 'ditolak';

    let tombol;


    if (
        habis &&
        !ditolak
    ) {

        tombol = `
            <button
                type="button"
                disabled
                class="btn-borrow"
            >
                Stok habis
            </button>
        `;

    } else if (
        menunggu
    ) {

        tombol = `
            <button
                type="button"
                data-batal="${b.id}"
                class="btn-borrow btn-cancel-bottom"
            >
                Batalkan pengajuan
            </button>
        `;

    } else if (
        diterima
    ) {

        tombol = `
            <button
                type="button"
                disabled
                class="btn-borrow btn-borrow-accepted"
            >
                Peminjaman diterima
            </button>
        `;

    } else {

        tombol = `
            <button
                type="button"
                data-pinjam="${b.id}"
                class="btn-borrow"
            >
                ${
                    ditolak
                        ? 'Ajukan peminjaman lagi'
                        : 'Ajukan peminjaman'
                }
            </button>
        `;
    }


    return `
        <article class="book-card">

            <div class="book-card-top">

                <img
                    src="${esc(b.img)}"
                    alt="Cover buku ${esc(b.title)}"
                    width="120"
                    height="180"
                    loading="lazy"
                    class="book-thumb"
                    onerror="this.style.display='none'"
                >

                <div class="book-meta">

                    <div class="book-title-row">

                        <h3 class="book-title">
                            ${esc(b.title)}
                        </h3>

                        ${statusBadge(status)}

                    </div>

                    <p class="book-author">
                        ${esc(b.author)}
                    </p>

                    <p class="badge ${
                        habis
                            ? 'off'
                            : 'ok'
                    }">

                        ${
                            habis
                                ? 'Stok habis'
                                : 'Tersedia'
                        }

                        · Stok ${b.stok}

                    </p>

                </div>

            </div>


            <div class="book-card-foot">
                ${tombol}
            </div>

        </article>
    `;
}


/* ==================== RENDER ==================== */

function render()
{
    // Section #katalog atas sudah dihapus dari HTML.
    // Semua akses elemen dibuat aman agar #baru/#rails tetap tampil.
    if (grid) {
        let data =
            list();


        const sedangMencari =
            q.trim() !== '';


        if (!sedangMencari) {

            data =
                data.slice(0, 5);
        }


        grid.innerHTML =
            data
                .map(card)
                .join('');


        grid.classList.toggle(
            'hidden',
            data.length === 0
        );
    }

    if (count) {
        const data = list();
        count.textContent =
            `Menampilkan ${data.length} dari ${books.length} judul buku.`;
    }


    const sedangFilter =
        cat !== 'semua' ||
        q.trim() !== '';


    if (emptyBox) {
        const data = list();
        emptyBox.classList.toggle(
            'hidden',
            data.length !== 0
        );
    }


    if (resetBtn) {
        resetBtn.classList.toggle(
            'hidden',
            !sedangFilter
        );
    }


    renderRails();
}


/* ==================== RAIL BUKU ==================== */

function renderRails()
{
    const groups = [
        [
            'fiksi',
            'Fiksi Populer',
            'blue',
            'rail-fiksi'
        ],

        [
            'klasik',
            'Klasik dan Tugas',
            'orange',
            'rail-klasik'
        ],

        [
            'anak',
            'Bacaan Anak',
            'gold',
            'rail-anak'
        ]
    ];


    const box =
        document.getElementById(
            'rails'
        );

    if (!box) {
        return;
    }


    box.innerHTML =
        groups.map(
            ([key, label, dot, railCls]) => {

                /*
                 * Karena kategori sudah dinormalisasi
                 * dari PHP menjadi fiksi / klasik / anak,
                 * sekarang buku akan masuk ke rak yang benar.
                 */

                const items =
                    books
                        .filter(
                            b => b.cat === key
                        )
                        .slice(0, 5);


                return `
                    <div class="rail ${railCls}">

                        <div class="rail-head">

                            <h3 class="rail-title">

                                <span
                                    class="dot-legend ${dot}"
                                    aria-hidden="true"
                                ></span>

                                ${label}

                            </h3>


                            <a
                                href="katalog.php"
                                class="rail-link"
                            >
                                Lihat semua &gt;&gt;
                            </a>

                        </div>


                        <div class="rail-track">

                            ${
                                items.length
                                    ? items.map(
                                        b => `

                                            <div class="rail-item">

                                                <img
                                                    src="${esc(b.img)}"
                                                    alt="Cover buku ${esc(b.title)}"
                                                    loading="lazy"
                                                    onerror="this.style.display='none'"
                                                >

                                                <p class="rail-item-title">
                                                    ${esc(b.title)}
                                                </p>

                                                <p class="rail-item-status">

                                                    ${
                                                        b.stok > 0
                                                            ? 'Tersedia'
                                                            : 'Stok habis'
                                                    }

                                                </p>

                                            </div>

                                        `
                                    ).join('')

                                    : ''
                            }

                        </div>

                    </div>
                `;

            }
        ).join('');


    // data-goto/setCat tidak dipakai lagi karena
    // section #katalog atas sudah dihapus.
}


/* ==================== KATEGORI ==================== */

function setCat(c)
{
    cat =
        c;


    document
        .querySelectorAll(
            '.cat-btn'
        )
        .forEach(
            btn => {

                btn.classList.toggle(
                    'active',
                    btn.dataset.cat === c
                );

            }
        );


    render();
}


/* ==================== EVENT KATEGORI ==================== */

document
    .querySelectorAll(
        '.cat-btn'
    )
    .forEach(
        btn => {

            btn.addEventListener(
                'click',
                () => {

                    setCat(
                        btn.dataset.cat
                    );

                }
            );

        }
    );


/* ==================== PEMINJAMAN ==================== */

if (grid) {
grid.addEventListener(
    'click',
    async e => {

        const tombolBatal =
            e.target.closest(
                '[data-batal]'
            );


        if (tombolBatal) {

            const bukuID =
                tombolBatal.dataset.batal;


            const kartu =
                tombolBatal.closest(
                    '.book-card'
                );


            const judul =
                kartu
                    ?.querySelector(
                        '.book-title'
                    )
                    ?.textContent
                    .trim()
                ||
                'buku ini';


            if (
                !confirm(
                    `Yakin ingin membatalkan pengajuan "${judul}"?`
                )
            ) {
                return;
            }


            tombolBatal.disabled =
                true;

            tombolBatal.textContent =
                '...';


            try {

                const response =
                    await fetch(
                        'batal_pinjam_buku.php',
                        {
                            method: 'POST',

                            headers: {
                                'Content-Type':
                                    'application/x-www-form-urlencoded'
                            },

                            body:
                                new URLSearchParams({
                                    buku_id:
                                        bukuID
                                })
                        }
                    );


                const hasil =
                    await response.json();


                if (
                    hasil.success
                ) {

                    delete loanStatusByBook[
                        String(bukuID)
                    ];


                    showToast(
                        hasil.message ||
                        'Pengajuan berhasil dibatalkan.'
                    );


                    render();

                } else {

                    tombolBatal.disabled =
                        false;

                    tombolBatal.textContent =
                        'Batalkan pengajuan';


                    showToast(
                        hasil.message ||
                        'Pengajuan gagal dibatalkan.'
                    );
                }

            } catch (error) {

                console.error(
                    'Error pembatalan:',
                    error
                );


                tombolBatal.disabled =
                    false;

                tombolBatal.textContent =
                    'Batalkan pengajuan';


                showToast(
                    'Terjadi kesalahan saat membatalkan pengajuan.'
                );
            }


            return;
        }


        const tombol =
            e.target.closest(
                '[data-pinjam]'
            );


        if (
            !tombol ||
            tombol.disabled
        ) {
            return;
        }


        const bukuID =
            tombol.dataset.pinjam;


        tombol.disabled =
            true;

        tombol.textContent =
            'Memproses...';


        try {

            const response =
                await fetch(
                    'aksi_pinjam_buku.php',
                    {
                        method: 'POST',

                        headers: {
                            'Content-Type':
                                'application/x-www-form-urlencoded'
                        },

                        body:
                            new URLSearchParams({
                                buku_id:
                                    bukuID
                            })
                    }
                );


            const hasil =
                await response.json();


            console.log(
                'Response peminjaman:',
                hasil
            );


            if (
                hasil.success
            ) {

                loanStatusByBook[
                    String(bukuID)
                ] =
                    'pending';


                showToast(
                    hasil.message ||
                    'Pengajuan berhasil dikirim. Menunggu admin.'
                );


                render();

            } else {

                tombol.disabled =
                    false;

                tombol.textContent =
                    'Ajukan peminjaman';


                showToast(
                    hasil.message
                );
            }

        } catch (error) {

            console.error(
                'Error peminjaman:',
                error
            );


            tombol.disabled =
                false;

            tombol.textContent =
                'Ajukan peminjaman';


            showToast(
                'Terjadi kesalahan saat mengirim pengajuan.'
            );
        }
    }
);
}


/* ==================== SEARCH ==================== */

// Elemen search hanya ada di section #katalog atas yang sudah dihapus.
// Dibuat aman agar tidak error dan mematikan renderRails().
const searchFormEl =
    document.getElementById(
        'search-form'
    );

if (searchFormEl) {
    searchFormEl.addEventListener(
        'submit',
        e => {

            e.preventDefault();


            q =
                document
                    .getElementById(
                        'q'
                    )
                    .value;


            render();
        }
    );
}


const qEl =
    document.getElementById(
        'q'
    );

if (qEl) {
    qEl.addEventListener(
        'input',
        e => {

            q =
                e.target.value;


            render();
        }
    );
}


/* ==================== RESET ==================== */

function resetAll()
{
    q =
        '';


    const qInputReset =
        document.getElementById(
            'q'
        );

    if (qInputReset) {
        qInputReset.value =
            '';
    }


    setCat(
        'semua'
    );
}


if (resetBtn) {
    resetBtn.addEventListener(
        'click',
        resetAll
    );
}


const emptyResetEl =
    document.getElementById(
        'empty-reset'
    );

if (emptyResetEl) {
    emptyResetEl.addEventListener(
        'click',
        resetAll
    );
}


/* ==================== PILIHAN PUSTAKAWAN ==================== */

const picksDipilih =
    books.filter(
        b => Number(b.pilihan) === 1
    );

const picks =
    (picksDipilih.length > 0
        ? picksDipilih
        : books.filter(
            b => b.stok > 0
        )
    ).slice(
        0,
        3
    );


document.getElementById(
    'staff-picks'
).innerHTML =
    picks
        .map(
            b => `

                <div class="pick-card">

                    <img
                        src="${esc(b.img)}"
                        alt="Cover buku ${esc(b.title)}"
                        loading="lazy"
                        onerror="this.style.display='none'"
                    >

                    <p class="pick-label">
                        Pilihan pustakawan
                    </p>

                    <p class="pick-title">
                        ${esc(b.title)}
                    </p>

                    <p class="pick-desc">
                        Buku karya ${esc(b.author)}.
                    </p>

                    <a
                        href="katalog.php"
                        class="pick-link"
                    >
                        Cek di katalog
                    </a>

                </div>

            `
        )
        .join('');


/* ==================== SLIDER OTOMATIS ==================== */

let cur = 0;

const slides =
    Array.from(
        document.querySelectorAll('.slide')
    );

const dots =
    Array.from(
        document.querySelectorAll('.dot-btn')
    );


function show(i)
{
    if (!slides.length) {
        return;
    }

    cur =
        (i + slides.length) %
        slides.length;


    slides.forEach(
        (slide, index) => {

            slide.hidden =
                index !== cur;

        }
    );


    dots.forEach(
        (dot, index) => {

            dot.classList.toggle(
                'active',
                index === cur
            );

        }
    );
}


/* ====================
   TOMBOL NEXT
==================== */

const nextBtn =
    document.getElementById('next');

if (nextBtn) {

    nextBtn.addEventListener(
        'click',
        () => {

            show(cur + 1);

            mulaiAutoSlider();

        }
    );
}


/* ====================
   TOMBOL PREV
==================== */

const prevBtn =
    document.getElementById('prev');

if (prevBtn) {

    prevBtn.addEventListener(
        'click',
        () => {

            show(cur - 1);

            mulaiAutoSlider();

        }
    );
}


/* ====================
   DOT
==================== */

dots.forEach(
    (dot, index) => {

        dot.addEventListener(
            'click',
            () => {

                show(index);

                mulaiAutoSlider();

            }
        );

    }
);


/* ====================
   AUTO SLIDER
   5 DETIK
==================== */

let autoSlider;


function mulaiAutoSlider()
{
    clearInterval(autoSlider);

    autoSlider =
        setInterval(
            () => {

                show(cur + 1);

            },
            5000
        );
}


/* ====================
   MULAI
==================== */

show(0);

mulaiAutoSlider();


/* ====================
   PAUSE SAAT MOUSE DI HERO
==================== */

const heroCard =
    document.querySelector('.hero-card');

if (heroCard) {

    heroCard.addEventListener(
        'mouseenter',
        () => {

            clearInterval(autoSlider);

        }
    );


    heroCard.addEventListener(
        'mouseleave',
        () => {

            mulaiAutoSlider();

        }
    );
}
/* ==================== MOBILE MENU ==================== */

const menuBtn = 
    document.getElementById( 
        'menu-btn' 
    ); 


const mobileMenu = 
    document.getElementById( 
        'menu-mobile' 
    ); 


function setMenu(open) 
{ 
    mobileMenu.classList.toggle( 
        'open', 
        open 
    ); 


    menuBtn.setAttribute( 
        'aria-expanded', 
        String(open) 
    ); 
} 


menuBtn.addEventListener( 
    'click', 
    () => { 

        setMenu( 
            !mobileMenu.classList.contains( 
                'open' 
            ) 
        ); 

    } 
); 


mobileMenu 
    .querySelectorAll('a') 
    .forEach( 
        a => { 

            a.addEventListener( 
                'click', 
                () => setMenu(false) 
            ); 

        } 
    );
/* ==================== VALIDASI KUNJUNGAN ==================== */

const nama =
    document.getElementById(
        'nama'
    );


const kelas =
    document.getElementById(
        'kelas'
    );


const tanggal =
    document.getElementById(
        'tanggal'
    );


const perlu =
    document.getElementById(
        'keperluan'
    );


function validasiKunjungan()
{
    const a =
        nama.value
            .trim()
            .length >= 3;


    const b =
        kelas.value
            .trim() !== '';


    const c =
        tanggal.value !== '';


    const d =
        perlu.value !== '';


    return a &&
        b &&
        c &&
        d;
}


[
    nama,
    kelas,
    tanggal,
    perlu
].forEach(
    el => {

        el.addEventListener(
            'input',
            validasiKunjungan
        );


        el.addEventListener(
            'change',
            validasiKunjungan
        );

    }
);


/* ==================== MULAI ==================== */

render();

show(0);

</script>

</body>
</html>
<script>
function updateThemeIcon() {

    const icon =
        document.getElementById('themeIcon');

    if (!icon) return;

    if (
        document.documentElement
            .classList
            .contains('dark-mode')
    ) {
        icon.textContent = '☀️';
    } else {
        icon.textContent = '🌙';
    }
}


function toggleTheme() {

    const html =
        document.documentElement;

    const isDark =
        html.classList.contains('dark-mode');

    if (isDark) {

        html.classList.remove('dark-mode');

        localStorage.setItem(
            'theme',
            'light'
        );

    } else {

        html.classList.add('dark-mode');

        localStorage.setItem(
            'theme',
            'dark'
        );
    }

    updateThemeIcon();
}


updateThemeIcon();
</script>