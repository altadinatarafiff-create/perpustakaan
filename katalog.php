<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

$userID  = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'Pengunjung';
$role = $_SESSION['level'] ?? 'siswa';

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

$books = [];

$query = mysqli_query(
    $conn,
    "SELECT
        b.BukuID,
        b.judul,
        b.penulis,
        b.kategori,
        b.stok,
        b.cover_path,
        COUNT(p.PeminjamanID) AS jumlah_dipinjam,
        (SELECT AVG(u.rating) FROM ulasan u WHERE u.BukuID = b.BukuID) AS rata_rating,
        (SELECT COUNT(*) FROM ulasan u WHERE u.BukuID = b.BukuID) AS total_ulasan
     FROM buku b
     LEFT JOIN peminjaman p
        ON p.BukuID = b.BukuID
     GROUP BY
        b.BukuID,
        b.judul,
        b.penulis,
        b.kategori,
        b.stok,
        b.cover_path
     ORDER BY b.BukuID DESC"
);

if ($query) {

    while ($row = mysqli_fetch_assoc($query)) {

        $books[] = [
            'id' => (int)$row['BukuID'],
            'title' => $row['judul'],
            'author' => $row['penulis'],
            'cat' => strtolower(trim($row['kategori'])),
            'stok' => (int)$row['stok'],
            'popular' => (int)$row['jumlah_dipinjam'],
            'rating' => $row['rata_rating'] !== null ? round((float)$row['rata_rating'], 1) : 0,
            'totalUlasan' => (int)($row['total_ulasan'] ?? 0),
            'img' => !empty($row['cover_path'])
                ? $row['cover_path']
                : 'perpus-images/no-cover.jpg'
        ];
    }
}


/* =====================================================
   STATUS PEMINJAMAN USER
   ===================================================== */

$loanStatusByBook = [];

if ($userID > 0) {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT BukuID, status_peminjaman
         FROM peminjaman
         WHERE UserID = ?
         ORDER BY PeminjamanID DESC"
    );

    if ($stmt) {

        mysqli_stmt_bind_param(
            $stmt,
            "i",
            $userID
        );

        mysqli_stmt_execute($stmt);

        mysqli_stmt_bind_result(
            $stmt,
            $bukuID,
            $status
        );

        while (mysqli_stmt_fetch($stmt)) {

            $bukuID = (int)$bukuID;

            if (!array_key_exists($bukuID, $loanStatusByBook)) {
                $loanStatusByBook[$bukuID] = $status;
            }
        }

        mysqli_stmt_close($stmt);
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

<title>Katalog Buku - Perpus SKaju</title>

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

<style>
/* Navbar katalog ikut style-skaju-murni.css (sama dengan navbaruser.php).
   Tidak ada override topbar/site-header/brand/main-nav/profile di sini. */


/* =====================================================
   HALAMAN KATALOG
   ===================================================== */

.catalog-page{
    padding:38px 0 70px;
}

.catalog-page>.container{
    width:calc(100% - 80px);

    max-width:1100px;

    margin-left:40px;
    margin-right:auto;
}


/* HEADER KATALOG */

.catalog-header{
    margin-bottom:20px;
}

.catalog-header h1{
    margin:0 0 7px;

    font-family:'Plus Jakarta Sans',sans-serif;

    font-size:38px;
    line-height:1.15;

    font-weight:800;

    color:#101828;
}

.catalog-header p{
    margin:0;

    color:#60748c;

    font-size:16px;
}


/* =====================================================
   SEARCH
   ===================================================== */

.catalog-search{
    display:flex;

    gap:10px;

    width:100%;

    margin-bottom:14px;
}

.catalog-search input{
    flex:1;

    min-width:0;

    height:52px;

    padding:0 17px;

    border:1px solid #d8e3ef;
    border-radius:12px;

    outline:none;

    background:#fff;
    color:#172033;

    font-family:inherit;

    font-size:15px;
}

.catalog-search input:focus{
    border-color:#2454dc;

    box-shadow:
        0 0 0 3px
        rgba(36,84,220,.08);
}

.catalog-search button{
    height:42px;
    width: 125px;

    padding:0 27px;

    border:0;
    border-radius:12px;

    background:linear-gradient(
        90deg,
        #2454dc,
        #149fe0
    );

    color:#fff;

    font-family:inherit;

    font-size:15px;
    font-weight:700;

    cursor:pointer;
}

.catalog-search button:hover{
    filter:brightness(.96);
}


/* =====================================================
   FILTER GENRE
   ===================================================== */

.genre-list{
    display:flex;
    align-items:center;
    flex-wrap:wrap;

    gap:9px;

    margin-bottom:17px;
}

.genre-btn{
    height:42px;

    padding:0 19px;

    border:1px solid #d8e3ef;
    border-radius:22px;

    background:#fff;
    color:#172033;

    font-family:inherit;

    font-size:14px;
    font-weight:600;

    cursor:pointer;

    transition:.2s ease;
}

.genre-btn:hover{
    border-color:#2454dc;
    color:#2454dc;
}

.genre-btn.active{
    border-color:#2454dc;

    background:#2454dc;
    color:#fff;
}


/* =====================================================
   INFORMASI KATALOG
   ===================================================== */

.catalog-info{
    margin:0 0 15px;

    color:#60748c;

    font-size:14px;
}


/* =====================================================
   GRID BUKU
   ===================================================== */

.book-grid-new{
    display:grid;

    grid-template-columns:
        repeat(4,minmax(0,1fr));

    gap:12px;

    width:100%;
}


/* =====================================================
   KARTU BUKU
   ===================================================== */

.book-item{
    position:relative;

    display:grid;
    grid-template-columns:72px minmax(0,1fr);
    column-gap:12px;

    width:100%;
    min-height:284px;

    padding:14px;
    padding-bottom:76px;

    border:1px solid #dce6f0;
    border-radius:14px;

    background:#fff;

    box-shadow:
        0 3px 10px
        rgba(20,40,80,.04);

    transition:.2s ease;

    box-sizing:border-box;
}

.book-item:hover{
    transform:translateY(-2px);

    box-shadow:
        0 8px 20px
        rgba(20,40,80,.08);
}

.book-item[data-detail]{
    cursor:pointer;
}

.book-item[data-detail]:focus-visible{
    outline:3px solid rgba(36,84,220,.4);
    outline-offset:2px;
}

.book-rating{
    display:flex;
    align-items:center;
    gap:6px;

    margin:0 0 10px;

    font-size:12px;
    font-weight:600;
    color:#60748c;
}

.book-rating .stars{
    color:#e8a100;
    font-size:13px;
    letter-spacing:1px;
}

.book-detail-hint{
    font-size:11px;
    color:#2454dc;
    font-weight:700;
    margin-top:2px;
}

.book-tenor{
    width:fit-content;

    margin:0 0 8px;
    padding:5px 9px;

    border-radius:8px;

    background:#fff8e1;
    color:#8a5a00;

    font-size:11px;
    font-weight:700;
}


/* =====================================================
   COVER BUKU
   ===================================================== */

.book-cover{
    width:72px;
    height:108px;

    overflow:hidden;
    border-radius:8px;
    background:#edf2f7;
}

.book-cover img{
    display:block;

    width:100%;
    height:100%;

    object-fit:cover;
}


/* =====================================================
   KONTEN BUKU
   ===================================================== */

.book-content{
    min-width:0;

    display:flex;
    flex-direction:column;

    height:100%;
    min-height:0;

    padding:0;
}


/* JUDUL */

.book-name{
    margin:2px 0 6px;

    color:#101828;

    font-family:'Plus Jakarta Sans',sans-serif;

    font-size:17px;

    line-height:1.3;

    font-weight:800;
}


/* PENULIS */

.book-author{
    margin:0 0 12px;

    color:#60748c;

    font-size:13px;
}


/* =====================================================
   STOK
   ===================================================== */

.book-stock{
    width:fit-content;

    margin-bottom:10px;

    padding:6px 10px;

    border-radius:8px;

    background:#edf5ff;

    color:#1769e0;

    font-size:11px;

    font-weight:600;
}

.stock-available{
    color:#1769e0;

    background:#edf5ff;
}

.stock-empty{
    color:#dc2626;

    background:#fff1f2;
}


/* =====================================================
   STATUS PEMINJAMAN
   ===================================================== */

/*
 * STATUS TETAP DI POSISI NORMAL.
 * Tidak menggunakan position:absolute.
 */

.loan-status{
    width:fit-content;

    margin-bottom:10px;

    padding:6px 11px;

    border:1px solid;

    border-radius:20px;

    font-size:11px;

    font-weight:700;
}


/* MENUNGGU */

.loan-status.pending{
    color:#c27600;

    background:#fffaf0;

    border-color:#f6b83f;
}


/* DITERIMA */

.loan-status.accepted{
    color:#15803d;

    background:#f0fdf4;

    border-color:#86efac;
}


/* DITOLAK */

.loan-status.rejected{
    color:#dc2626;

    background:#fff1f2;

    border-color:#fca5a5;
}


/* =====================================================
   TOMBOL PEMINJAMAN
   ===================================================== */

.borrow-btn{
    position:absolute;

    left:8px;
    right:8px;
    bottom:10px;

    width:auto;
    height:46px;
    min-height:46px;

    margin:0;

    padding:9px 12px;

    border:none;
    border-radius:9px;

    background:linear-gradient(
        90deg,
        #2454dc,
        #149fe0
    );

    color:#fff;

    font-family:inherit;
    font-size:13px;
    font-weight:700;

    cursor:pointer;

    transition:.2s ease;
}

.borrow-btn:hover{
    filter:brightness(.96);
}

.borrow-btn:disabled{
    cursor:not-allowed;
}


/* =====================================================
   TOMBOL BATAL
   ===================================================== */

.borrow-btn.cancel{
    border:1px solid #ffb020;

    background:#fffaf0;

    color:#d97706;
}

.borrow-btn.cancel:hover{
    background:#fff4dc;
}


/* =====================================================
   TOMBOL PEMINJAMAN DITERIMA
   ===================================================== */

.borrow-btn.accepted{
    background:#16a34a;

    color:#fff;
}


/* =====================================================
   HASIL KOSONG
   ===================================================== */

.empty-result{
    padding:45px 20px;

    text-align:center;

    color:#60748c;
}

.empty-result h2{
    margin:0 0 8px;

    color:#172033;
}

.empty-result p{
    margin:0;
}


/* =====================================================
   RESPONSIVE TABLET
   ===================================================== */

@media(max-width:950px){

    /* .main-nav{
        display:none;
      
    } */

    .catalog-page>.container{
        width:calc(100% - 40px);

        margin-left:20px;
        margin-right:20px;
    }

    .book-grid-new{
        grid-template-columns:
            repeat(2,minmax(0,1fr));
    }

}


/* =====================================================
   RESPONSIVE MOBILE
   ===================================================== */

@media(max-width:760px){

    .book-grid-new{
        grid-template-columns:1fr;
    }

    .book-item{
        grid-template-columns:
            80px minmax(0,1fr);

        column-gap:14px;

        min-height:330px;

        padding:16px;
    }

    .book-cover{
        width:80px;
        height:130px;
    }

}


/* =====================================================
   RESPONSIVE HP KECIL
   ===================================================== */

@media(max-width:560px){

    /* KONTEN */

    .catalog-page>.container{
        width:calc(100% - 30px);

        margin-left:15px;
        margin-right:15px;
    }


    /* JUDUL */

    .catalog-header h1{
        font-size:30px;
    }


    /* SEARCH */

    .catalog-search{
        flex-direction:column;
    }

    .catalog-search button{
        width:100%;
    }


    /* KARTU */

    .book-item{
        grid-template-columns:
            78px minmax(0,1fr);

        column-gap:12px;

        min-height:320px;

        padding:14px;
    }


    /* COVER */

    .book-cover{
        width:78px;
        height:120px;
    }


    /* JUDUL BUKU */

    .book-name{
        font-size:16px;
    }


    /* PENULIS */

    .book-author{
        font-size:13px;
    }


    /* FILTER */

    .genre-btn{
        height:39px;

        padding:0 15px;

        font-size:13px;
    }


    /* STATUS */

    .loan-status{
        font-size:10px;

        padding:6px 9px;
    }

}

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
   DARK MODE - CARD KATALOG
   ========================================================= */

html.dark-mode .book-item {
    background: #1e293b !important;
    border-color: #334155 !important;

    box-shadow:
        0 4px 14px rgba(0, 0, 0, 0.25) !important;
}

/* Hover card */
html.dark-mode .book-item:hover {
    background: #263449 !important;
    border-color: #475569 !important;
}

/* Judul buku */
html.dark-mode .book-item .book-name {
    color: #f8fafc !important;
}

/* Nama penulis */
html.dark-mode .book-item .book-author {
    color: #94a3b8 !important;
}

/* Cover */
html.dark-mode .book-item .book-cover {
    background: #334155 !important;
}

/* Status stok */
html.dark-mode .book-item .book-stock.stock-available {
    background: #172f4f !important;
    color: #60a5fa !important;
}

html.dark-mode .book-item .book-stock.stock-empty {
    background: #3b1d24 !important;
    color: #f87171 !important;
}

/* Batas waktu pinjam */
html.dark-mode .book-item .book-tenor {
    background: #3a2d16 !important;
    color: #fbbf24 !important;
}

/* Status menunggu */
html.dark-mode .book-item .loan-status.pending {
    background: #3a2d16 !important;
    color: #fbbf24 !important;
    border-color: #b7791f !important;
}

/* Status diterima */
html.dark-mode .book-item .loan-status.accepted {
    background: #143522 !important;
    color: #4ade80 !important;
    border-color: #15803d !important;
}

/* Status ditolak */
html.dark-mode .book-item .loan-status.rejected {
    background: #3b1d24 !important;
    color: #f87171 !important;
    border-color: #b91c1c !important;
}

/* Tombol batal */
html.dark-mode .book-item .borrow-btn.cancel {
    background: #302617 !important;
    color: #fbbf24 !important;
    border-color: #d97706 !important;
}

html.dark-mode .book-item .borrow-btn.cancel:hover {
    background: #45351c !important;
}

/* Tombol peminjaman diterima */
html.dark-mode .book-item .borrow-btn.accepted {
    background: #15803d !important;
    color: #ffffff !important;
}

/* Tombol stok habis */
html.dark-mode .book-item .borrow-btn:disabled {
    opacity: .75;
}

/* =========================================================
   DARK MODE - GENRE / FILTER
   ========================================================= */

/* Semua tombol genre */
html.dark-mode .genre-btn {
    background: #1e293b !important;
    color: #f1f5f9 !important;
    border-color: #475569 !important;
}

/* Hover */
html.dark-mode .genre-btn:hover {
    background: #263449 !important;
    color: #7dd3fc !important;
    border-color: #38bdf8 !important;
}

/* Tombol genre yang aktif */
html.dark-mode .genre-btn.active {
    background: #2563eb !important;
    color: #ffffff !important;
    border-color: #2563eb !important;
}

/* Hover pada tombol aktif */
html.dark-mode .genre-btn.active:hover {
    background: #1d4ed8 !important;
    color: #ffffff !important;
}
</style>

</head>

<body>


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


<?php require __DIR__ . '/navbarkatalog.php'; ?>

<!-- KATALOG -->

<main id="atas" class="catalog-page">

<div class="container">


    <div class="catalog-header">

        <h1>
            Cari Buku
        </h1>

        <p>
            Temukan buku yang kamu butuhkan
            dari koleksi Perpustakaan SKaju.
        </p>

    </div>


    <!-- SEARCH -->

    <form
        id="searchForm"
        class="catalog-search"
    >

        <input
            type="search"
            id="searchInput"
            placeholder="Cari berdasarkan judul atau nama penulis..."
            autocomplete="off"
        >

        <button type="submit">
            Cari buku
        </button>

    </form>


    <!-- GENRE -->

    <div
        class="genre-list"
        id="genreList"
    >

        <button
            type="button"
            class="genre-btn active"
            data-filter="semua"
        >
            Semua
        </button>

        <button
            type="button"
            class="genre-btn"
            data-filter="populer"
        >
            Populer
        </button>

        <button
            type="button"
            class="genre-btn"
            data-filter="terbaru"
        >
            Terbaru
        </button>

        <button
            type="button"
            class="genre-btn"
            data-filter="klasik"
        >
          klasik
        </button>

        <button
            type="button"
            class="genre-btn"
            data-filter="novel"
        >
          novel
        </button>

        <button
            type="button"
            class="genre-btn"
            data-filter="fiksi populer"
        >
         fiksi populer
        </button>

        <button
            type="button"
            class="genre-btn"
            data-filter="anak"
        >
            Bacaan Anak
        </button>

    </div>


    <p
        id="catalogInfo"
        class="catalog-info"
    ></p>


    <div
        id="bookGrid"
        class="book-grid-new"
    ></div>


    <div
        id="emptyResult"
        class="empty-result"
        style="display:none;"
    >

        <h2>
            Buku tidak ditemukan
        </h2>

        <p>
            Coba gunakan judul, nama penulis,
            atau kategori yang berbeda.
        </p>

    </div>


</div>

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
                    <a href="index.php#kunjungan" class="footer-navy-link">Jadwal kunjungan kelas</a>
                </li>

                <li>
                    <a href="index.php#pilihan" class="footer-navy-link">Pilihan pustakawan</a>
                </li>

            </ul>

        </nav>


        <nav aria-label="Tautan cepat">

            <h2 class="footer-navy-heading">Tautan</h2>

            <ul class="footer-navy-list">

                <li>
                    <a href="#bookGrid" class="footer-navy-link">Jelajahi katalog</a>
                </li>

                <li>
                    <a href="index.php" class="footer-navy-link">Beranda</a>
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


<script>

const books =
    <?= json_encode(
        $books,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    ); ?>;


const loanStatusByBook =
    <?= json_encode(
        $loanStatusByBook,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES
    ); ?>;


let activeFilter = 'semua';
let searchText = '';


const grid =
    document.getElementById('bookGrid');

const info =
    document.getElementById('catalogInfo');

const empty =
    document.getElementById('emptyResult');


function esc(value)
{
    return String(value ?? '').replace(
        /[&<>"']/g,
        function(char) {

            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];

        }
    );
}


/* =====================================================
   FILTER
   ===================================================== */

function getBooks()
{

    let result = [...books];


    /* SEARCH */

    if (searchText.trim() !== '') {

        const q =
            searchText
                .trim()
                .toLowerCase();

        result = result.filter(book =>

            book.title
                .toLowerCase()
                .includes(q)

            ||

            book.author
                .toLowerCase()
                .includes(q)

        );

    }


    /* FILTER */

    if (activeFilter === 'populer') {

        result.sort(
            (a, b) =>
                b.popular - a.popular
        );

    }


    else if (activeFilter === 'terbaru') {

        result.sort(
            (a, b) =>
                b.id - a.id
        );

    }


    else if (
        activeFilter !== 'semua' &&
        activeFilter !== 'populer' &&
        activeFilter !== 'terbaru'
    ) {

        result =
            result.filter(book =>

                book.cat
                    .toLowerCase()
                    .includes(activeFilter)

            );

    }


    return result;
}


/* =====================================================
   STATUS
   ===================================================== */

function getStatus(id)
{
    return loanStatusByBook[String(id)] || null;
}


function statusHTML(status)
{

    if (status === 'pending') {

        return `
            <div class="loan-status pending">
                ● Menunggu 
            </div>
        `;

    }


    if (status === 'dipinjam') {

        return `
            <div class="loan-status accepted">
                ●diterima
            </div>
        `;

    }


    if (status === 'ditolak') {

        return `
            <div class="loan-status rejected">
                ● ditolak
            </div>
        `;

    }


    return '';

}


/* =====================================================
   CARD
   ===================================================== */

function bookCard(book)
{

    const status =
        getStatus(book.id);

    let button = '';


    if (status === 'pending') {

        button = `
            <button
                type="button"
                class="borrow-btn cancel"
                data-batal="${book.id}"
            >
                Batalkan pengajuan
            </button>
        `;

    }

    else if (status === 'dipinjam') {

        button = `
            <button
                type="button"
                class="borrow-btn accepted"
                disabled
            >
                Peminjaman diterima
            </button>
        `;

    }

    else if (book.stok <= 0) {

        button = `
            <button
                type="button"
                class="borrow-btn"
                disabled
            >
                Stok habis
            </button>
        `;

    }

    else {

        button = `
            <button
                type="button"
                class="borrow-btn"
                data-pinjam="${book.id}"
            >
                Ajukan peminjaman
            </button>
        `;

    }


    function ratingHTML(book)
    {
        const nilai = Number(book.rating || 0);
        const total = Number(book.totalUlasan || 0);

        if (total <= 0) {
            return `<div class="book-rating"><span class="stars">☆☆☆☆☆</span><span>Belum ada rating</span></div>`;
        }

        const bulat = Math.round(nilai);
        let stars = '';
        for (let i = 1; i <= 5; i++) {
            stars += i <= bulat ? '★' : '☆';
        }

        const teks = nilai.toFixed(1).replace('.', ',');
        return `<div class="book-rating"><span class="stars">${stars}</span><span>${esc(teks)} (${total})</span></div>`;
    }

    return `

        <article class="book-item" data-detail="${book.id}" tabindex="0" role="link" aria-label="Lihat detail ${esc(book.title)}">

            <div class="book-cover">

                <img
                    src="${esc(book.img)}"
                    alt="Cover ${esc(book.title)}"
                    loading="lazy"
                    onerror="this.src='perpus-images/no-cover.jpg'"
                >

            </div>


            <div class="book-content">
<h2 class="book-name">
                    ${esc(book.title)}
                </h2>


                <p class="book-author">
                    ${esc(book.author)}
                </p>

                ${ratingHTML(book)}

                <div class="book-stock ${
                    book.stok > 0
                        ? 'stock-available'
                        : 'stock-empty'
                }">

                    ${
                        book.stok > 0
                            ? `Tersedia · Stok ${book.stok}`
                            : 'Stok habis'
                    }

                </div>


                ${statusHTML(status)}

                <div class="book-tenor">Maks. pinjam 3 hari</div>

                <span class="book-detail-hint">Klik kartu untuk detail dan rating</span>

                ${button}

            </div>

        </article>

    `;

}


/* =====================================================
   RENDER
   ===================================================== */

function render()
{

    const result =
        getBooks();


    info.textContent =
        `Menampilkan ${result.length} dari ${books.length} buku`;


    if (result.length === 0) {

        grid.innerHTML = '';

        empty.style.display = 'block';

        return;

    }


    empty.style.display = 'none';


    grid.innerHTML =
        result
            .map(bookCard)
            .join('');

}


/* =====================================================
   FILTER BUTTON
   ===================================================== */

document
    .querySelectorAll('.genre-btn')
    .forEach(button => {

        button.addEventListener(
            'click',
            function() {

                activeFilter =
                    this.dataset.filter;


                document
                    .querySelectorAll('.genre-btn')
                    .forEach(btn => {

                        btn.classList.toggle(
                            'active',
                            btn === this
                        );

                    });


                render();

            }
        );

    });


/* =====================================================
   SEARCH
   ===================================================== */

document
    .getElementById('searchForm')
    .addEventListener(
        'submit',
        function(event) {

            event.preventDefault();

            searchText =
                document
                    .getElementById('searchInput')
                    .value;

            render();

        }
    );


document
    .getElementById('searchInput')
    .addEventListener(
        'input',
        function() {

            searchText =
                this.value;

            render();

        }
    );


/* =====================================================
   PEMINJAMAN
   ===================================================== */

grid.addEventListener(
    'click',
    async function(event) {


        const pinjam =
            event.target.closest('[data-pinjam]');


        if (pinjam) {

            const bukuID =
                pinjam.dataset.pinjam;


            pinjam.disabled = true;

            pinjam.textContent =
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
                                    buku_id: bukuID
                                })
                        }
                    );


                const hasil =
                    await response.json();


                if (hasil.success) {

                    loanStatusByBook[String(bukuID)] =
                        'pending';

                    render();

                }

                else {

                    pinjam.disabled = false;

                    pinjam.textContent =
                        'Ajukan peminjaman';

                    alert(
                        hasil.message ||
                        'Pengajuan gagal.'
                    );

                }

            }

            catch (error) {

                console.error(error);

                pinjam.disabled = false;

                pinjam.textContent =
                    'Ajukan peminjaman';

                alert(
                    'Terjadi kesalahan.'
                );

            }

            return;

        }


        /* BATAL */

        const batal =
            event.target.closest('[data-batal]');


        if (batal) {

            const bukuID =
                batal.dataset.batal;


            if (
                !confirm(
                    'Yakin ingin membatalkan pengajuan?'
                )
            ) {
                return;
            }


            batal.disabled = true;

            batal.textContent =
                'Membatalkan...';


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
                                    buku_id: bukuID
                                })
                        }
                    );


                const hasil =
                    await response.json();


                if (hasil.success) {

                    delete loanStatusByBook[
                        String(bukuID)
                    ];

                    render();

                }

                else {

                    batal.disabled = false;

                    batal.textContent =
                        'Batalkan pengajuan';

                    alert(
                        hasil.message ||
                        'Gagal membatalkan.'
                    );

                }

            }

            catch (error) {

                console.error(error);

                batal.disabled = false;

                batal.textContent =
                    'Batalkan pengajuan';

                alert(
                    'Terjadi kesalahan.'
                );

            }

            return;

        }


        /* DETAIL: klik kartu selain tombol akan membuka halaman detail */

        const kartu =
            event.target.closest('[data-detail]');

        if (kartu) {
            window.location.href =
                'detail-buku.php?id=' +
                encodeURIComponent(kartu.dataset.detail);
        }

    }
);

grid.addEventListener(
    'keydown',
    function(event) {

        if (
            event.key !== 'Enter' &&
            event.key !== ' '
        ) {
            return;
        }

        const kartu =
            event.target.closest('[data-detail]');

        if (kartu) {
            event.preventDefault();

            window.location.href =
                'detail-buku.php?id=' +
                encodeURIComponent(kartu.dataset.detail);
        }

    }
);


/* =====================================================
   MOBILE MENU (sama dengan index.php)
   ===================================================== */

const menuBtn = document.getElementById('menu-btn');
const mobileMenu = document.getElementById('menu-mobile');

function setMenu(open) {
    if (!menuBtn || !mobileMenu) return;
    mobileMenu.classList.toggle('open', open);
    menuBtn.setAttribute('aria-expanded', String(open));
}

if (menuBtn && mobileMenu) {
    menuBtn.addEventListener('click', function() {
        setMenu(!mobileMenu.classList.contains('open'));
    });

    mobileMenu.querySelectorAll('a').forEach(function(a) {
        a.addEventListener('click', function() {
            setMenu(false);
        });
    });
}

render();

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