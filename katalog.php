<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/cover_helper.php';
require_once __DIR__ . '/genre_helper.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: landing.php");
    exit;
}

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/katalog.php');

$userID  = (int)($_SESSION['UserID'] ?? 0);
$username =$_SESSION['username'] ?? 'Pengunjung';
$role =$_SESSION['level'] ?? 'siswa';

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
$genreList = [];

$query = mysqli_query($conn,
    "SELECT
        b.BukuID,
        b.judul,
        b.penulis,
        b.kategori,
        b.stok,
        b.cover_path,
        b.cover_mime,
        b.cover_updated,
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
        b.cover_path,
        b.cover_mime,
        b.cover_updated
     ORDER BY b.BukuID DESC"
);

if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        // Genre diambil dari kolom kategori, jadi keyword baru langsung ikut tampil.
        $genres = genre_pecah($row['kategori']);
        foreach ($genres as $slugGenre => $namaGenre) {
            if (!isset($genreList[$slugGenre])) {
                $genreList[$slugGenre] = ['nama' => $namaGenre, 'jumlah' => 0];
            }
            $genreList[$slugGenre]['jumlah']++;
        }

        $books[] = [
            'id' => (int)$row['BukuID'],
            'title' => $row['judul'],
            'author' => $row['penulis'],
            'genres' => array_keys($genres),
            'genreLabels' => array_values($genres),
            'stok' => (int)$row['stok'],
            'popular' => (int)$row['jumlah_dipinjam'],
            'rating' => $row['rata_rating'] !== null ? round((float)$row['rata_rating'], 1) : 0,
            'totalUlasan' => (int)($row['total_ulasan'] ?? 0), 'img' => skaju_cover_url($row)
        ];
    }
}

// Genre terbanyak tampil lebih dulu supaya filter paling relevan ada di depan.
uasort($genreList, function ($a, $b) {
    if ($a['jumlah'] !== $b['jumlah']) return $b['jumlah'] <=> $a['jumlah'];
    return strcasecmp($a['nama'], $b['nama']);
});

/* =====================================================
   STATUS PEMINJAMAN USER
   ===================================================== */
$loanStatusByBook = [];

if ($userID > 0) {
    $stmt = mysqli_prepare($conn,
        "SELECT BukuID, status_peminjaman
         FROM peminjaman
         WHERE UserID = ?
         ORDER BY PeminjamanID DESC"
    );

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $userID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $bukuID,$status);

        while ($mysqli_fetch = mysqli_stmt_fetch($stmt)) {
            $bukuID = (int)$bukuID;
            if (!array_key_exists($bukuID, $loanStatusByBook)) {$loanStatusByBook[$bukuID] =$status;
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
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Katalog Buku - Skaju Pustaka</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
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
/* =====================================================
   HALAMAN KATALOG
   ===================================================== */
.catalog-page {
    padding: 38px 0 70px;
}

.catalog-page > .container {
    width: calc(100% - 80px);
    max-width: 1100px;
    margin-left: 40px;
    margin-right: auto;
}

/* HEADER KATALOG */
.catalog-header {
    margin-bottom: 20px;
}

.catalog-header h1 {
    margin: 0 0 7px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 38px;
    line-height: 1.15;
    font-weight: 800;
    color: #101828;
}

.catalog-header p {
    margin: 0;
    color: #60748c;
    font-size: 16px;
}

/* SEARCH */
.catalog-search {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    margin-bottom: 14px;
}

.catalog-search input {
    flex: 1;
    min-width: 0;
    height: 52px;
    padding: 0 17px;
    border: 1px solid #d8e3ef;
    border-radius: 12px;
    outline: none;
    background: #fff;
    color: #172033;
    font-family: inherit;
    font-size: 15px;
}

.catalog-search input:focus {
    border-color: #2454dc;
    box-shadow: 0 0 0 3px rgba(36, 84, 220, 0.08);
}

.catalog-search-btn {
    height: 52px;
    padding: 0 22px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: 1.5px solid #2563eb;
    border-radius: 12px;
    background: transparent;
    color: #2563eb;
    font-family: inherit;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s ease;
    white-space: nowrap;
}

.catalog-search-btn:hover {
    background: rgba(37, 99, 235, 0.08);
    border-color: #1d4ed8;
    color: #1d4ed8;
}

/* FILTER GENRE — scroll horizontal (chip tidak turun ke baris baru) */
.genre-list {
    display: flex;
    align-items: center;
    flex-wrap: nowrap;
    gap: 9px;
    margin-bottom: 17px;
    max-width: 100%;
    overflow-x: auto;
    overscroll-behavior-x: contain;
    -webkit-overflow-scrolling: touch;
    scroll-snap-type: x proximity;
    scroll-padding-inline: 4px;
    padding: 2px 4px 8px;
    scrollbar-width: thin;
    scrollbar-color: #c3d3e6 transparent;
}

.genre-list::-webkit-scrollbar {
    height: 6px;
}

.genre-list::-webkit-scrollbar-track {
    background: transparent;
}

.genre-list::-webkit-scrollbar-thumb {
    background: #c3d3e6;
    border-radius: 999px;
}

.genre-btn {
    flex: 0 0 auto;
    height: 40px;
    padding: 0 19px;
    border: 1px solid #d8e3ef;
    border-radius: 22px;
    background: #fff;
    color: #172033;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    white-space: nowrap;
    cursor: pointer;
    scroll-snap-align: start;
    transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
}

.genre-btn:hover {
    border-color: #2454dc;
    color: #2454dc;
}

.genre-btn.active {
    border-color: #2454dc;
    background: #2454dc;
    color: #fff;
}

.genre-btn:focus-visible,
.genre-list:focus-visible {
    outline: 2px solid #2454dc;
    outline-offset: 2px;
}

.catalog-info {
    margin: 0 0 15px;
    color: #60748c;
    font-size: 14px;
}

/* GRID & KARTU BUKU */
.book-grid-new {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 12px;
    width: 100%;
}

/* Kartu vertikal ala marketplace: cover di atas, info di bawah */
.book-item {
    position: relative;
    display: flex;
    flex-direction: column;
    width: 100%;
    padding: 10px;
    border: 1px solid #dce6f0;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 3px 10px rgba(20, 40, 80, 0.04);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    box-sizing: border-box;
}

.book-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(20, 40, 80, 0.08);
}

.book-item[data-detail] {
    cursor: pointer;
}

.book-item[data-detail]:focus-visible {
    outline: 3px solid rgba(36, 84, 220, 0.4);
    outline-offset: 2px;
}

.book-rating {
    display: flex;
    align-items: center;
    gap: 4px;
    margin: 0 0 4px;
    font-size: 11px;
    font-weight: 600;
    color: #60748c;
}

.book-rating .stars {
    color: #f5a623;
    font-size: 12px;
}

.book-rating .sep {
    color: #98a2b3;
}

/* Cover kotak (1:1) supaya kartu pendek — crop di tengah seperti kartu produk */
.book-cover {
    position: relative;
    width: 100%;
    aspect-ratio: 1 / 1;
    overflow: hidden;
    border-radius: 10px;
    background: #edf2f7;
}

.book-cover img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain; /* cover tampil utuh, tidak ter-crop */
}

/* Badge bahasa di pojok kiri atas cover */
.book-cover-badge {
    position: absolute;
    top: 6px;
    left: 6px;
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 3px 7px;
    border-radius: 7px;
    background: #fff;
    color: #101828;
    font-size: 10px;
    font-weight: 800;
    line-height: 1;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.18);
}

.book-cover-badge svg {
    flex-shrink: 0;
}

/* Tombol hati (favorit) di pojok kanan atas cover */
.book-fav {
    position: absolute;
    top: 2px;
    right: 2px;
    display: grid;
    place-items: center;
    width: 30px;
    height: 30px;
    border: none;
    border-radius: 50%;
    background: transparent;
    color: #1f2937;
    cursor: pointer;
    transition: transform 0.15s ease, color 0.15s ease;
}

.book-fav:hover {
    transform: scale(1.12);
}

.book-fav.active {
    color: #ef4444;
}

.book-content {
    min-width: 0;
    display: flex;
    flex-direction: column;
    flex: 1;
    min-height: 0;
    padding: 8px 1px 0;
}

.book-name {
    margin: 0 0 8px;
    color: #101828;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 14px;
    line-height: 1.35;
    font-weight: 700;

    /* Judul hanya 1 baris, sisanya dipotong jadi "..." */
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 1;
    line-clamp: 1;
    overflow: hidden;
    overflow-wrap: anywhere;
    text-overflow: ellipsis;
    min-height: 1.35em;
}

.book-author {
    margin: 0 0 2px;
    color: #60748c;
    font-size: 11px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.book-genres {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    margin: 0 0 10px;
}

.book-genre {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 999px;
    background: #eef4ff;
    color: #2454dc;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.2px;
}

.borrow-btn {
    width: 100%;
    height: 38px;
    min-height: 38px;
    margin: auto 0 0;
    padding: 7px 8px;
    border: none;
    border-radius: 9px;
    background: linear-gradient(90deg, #2454dc, #149fe0);
    color: #fff;
    font-family: inherit;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    cursor: pointer;
    transition: filter 0.2s ease;
}

.borrow-btn:hover {
    filter: brightness(0.96);
}

.borrow-btn:disabled {
    cursor: not-allowed;
}

.borrow-btn.cancel {
    border: 1px solid #ffb020;
    background: #fffaf0;
    color: #d97706;
}

.borrow-btn.cancel:hover {
    background: #fff4dc;
}

.borrow-btn.accepted {
    background: #16a34a;
    color: #fff;
}

.empty-result {
    padding: 45px 20px;
    text-align: center;
    color: #60748c;
}

.empty-result h2 {
    margin: 0 0 8px;
    color: #172033;
}

.empty-result p {
    margin: 0;
}

/* PAGINATION */
.catalog-pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 26px;
}

.catalog-pagination[hidden] {
    display: none;
}

.page-btn {
    min-width: 42px;
    height: 42px;
    padding: 0 13px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    border: 1px solid #d8e3ef;
    border-radius: 10px;
    background: #fff;
    color: #172033;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    line-height: 1;
    cursor: pointer;
    transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
}

.page-btn:hover:not(:disabled):not([aria-current="page"]) {
    border-color: #2454dc;
    color: #2454dc;
}

.page-btn:focus-visible {
    outline: 2px solid #2454dc;
    outline-offset: 2px;
}

.page-btn[aria-current="page"] {
    border-color: #2454dc;
    background: #2454dc;
    color: #fff;
    cursor: default;
}

.page-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

.page-ellipsis {
    min-width: 26px;
    text-align: center;
    color: #60748c;
    font-size: 14px;
    font-weight: 600;
    user-select: none;
}

#bookGrid {
    scroll-margin-top: 90px;
}

/* =========================================================
   DARK MODE KATALOG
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

html.dark-mode .catalog-header h1,
html.dark .catalog-header h1 {
    color: #FBBF24 !important;
}

html.dark-mode .catalog-header p,
html.dark .catalog-header p {
    color: #94A3B8 !important;
}

html.dark-mode .catalog-info,
html.dark .catalog-info {
    color: #94A3B8 !important;
}

html.dark-mode .catalog-search input,
html.dark .catalog-search input {
    background: #1E293B !important;
    color: #F1F5F9 !important;
    border-color: #334155 !important;
}

html.dark-mode .catalog-search input::placeholder,
html.dark .catalog-search input::placeholder {
    color: #94A3B8 !important;
}

html.dark-mode .catalog-search-btn,
html.dark .catalog-search-btn {
    border-color: #38bdf8 !important;
    color: #38bdf8 !important;
    background: rgba(56, 189, 248, 0.08) !important;
}

html.dark-mode .catalog-search-btn:hover,
html.dark .catalog-search-btn:hover {
    background: rgba(56, 189, 248, 0.18) !important;
    border-color: #7dd3fc !important;
    color: #7dd3fc !important;
}

html.dark-mode .genre-btn,
html.dark .genre-btn {
    background: rgba(251, 191, 36, 0.08) !important;
    color: #FBBF24 !important;
    border: 1px solid rgba(251, 191, 36, 0.35) !important;
}

html.dark-mode .genre-btn:hover,
html.dark .genre-btn:hover {
    background: rgba(251, 191, 36, 0.18) !important;
    border-color: #FBBF24 !important;
    color: #FDE68A !important;
}

html.dark-mode .genre-btn.active,
html.dark .genre-btn.active {
    background: #FBBF24 !important;
    color: #0F172A !important;
    border-color: #FBBF24 !important;
    font-weight: 700;
}

html.dark-mode .genre-list,
html.dark .genre-list {
    scrollbar-color: #475569 transparent;
}

html.dark-mode .genre-list::-webkit-scrollbar-thumb,
html.dark .genre-list::-webkit-scrollbar-thumb {
    background: #475569;
}

html.dark-mode .genre-btn:focus-visible,
html.dark .genre-btn:focus-visible,
html.dark-mode .genre-list:focus-visible,
html.dark .genre-list:focus-visible {
    outline-color: #FBBF24;
}

html.dark-mode .book-item,
html.dark .book-item {
    background: #1E293B !important;
    border-color: #334155 !important;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25) !important;
}

html.dark-mode .book-item:hover,
html.dark .book-item:hover {
    background: #263449 !important;
    border-color: #475569 !important;
}

html.dark-mode .book-item .book-name,
html.dark .book-item .book-name {
    color: #F8FAFC !important;
}

html.dark-mode .book-item .book-author,
html.dark .book-item .book-author {
    color: #94A3B8 !important;
}

html.dark-mode .book-item .book-genre,
html.dark .book-item .book-genre {
    background: #172F4F !important;
    color: #93C5FD !important;
}

html.dark-mode .book-item .book-cover,
html.dark .book-item .book-cover {
    background: #334155 !important;
}

html.dark-mode .book-item .book-rating,
html.dark .book-item .book-rating {
    color: #94A3B8 !important;
}

html.dark-mode .book-fav,
html.dark .book-fav {
    color: #f1f5f9 !important;
}

html.dark-mode .book-fav.active,
html.dark .book-fav.active {
    color: #f87171 !important;
}

html.dark-mode .page-btn,
html.dark .page-btn {
    background: #1E293B !important;
    border-color: #334155 !important;
    color: #E2E8F0 !important;
}

html.dark-mode .page-btn:hover:not(:disabled):not([aria-current="page"]),
html.dark .page-btn:hover:not(:disabled):not([aria-current="page"]) {
    border-color: #38bdf8 !important;
    color: #38bdf8 !important;
}

html.dark-mode .page-btn[aria-current="page"],
html.dark .page-btn[aria-current="page"] {
    background: #38bdf8 !important;
    border-color: #38bdf8 !important;
    color: #0F172A !important;
}

html.dark-mode .page-btn:focus-visible,
html.dark .page-btn:focus-visible {
    outline-color: #38bdf8;
}

html.dark-mode .page-ellipsis,
html.dark .page-ellipsis {
    color: #94A3B8 !important;
}

html.dark-mode .book-item .borrow-btn.cancel,
html.dark .book-item .borrow-btn.cancel {
    background: #302617 !important;
    color: #FBBF24 !important;
    border-color: #D97706 !important;
}

html.dark-mode .site-footer-navy,
html.dark .site-footer-navy {
    background: #14233C !important;
    border-top: 1px solid #1E3A5F !important;
}

/* RESPONSIVE */
@media(max-width:1150px){
    .catalog-page > .container {
        width: calc(100% - 40px);
        margin-left: 20px;
        margin-right: 20px;
    }
    .borrow-btn {
        padding-left: 6px;
        padding-right: 6px;
    }
}

@media(max-width:640px){
    .book-grid-new {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media(max-width:480px){
    .book-grid-new {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .borrow-btn {
        font-size: 12px;
    }
}

@media(max-width:560px){
    .catalog-page > .container {
        width: calc(100% - 30px);
        margin-left: 15px;
        margin-right: 15px;
    }
    .catalog-header h1 {
        font-size: 30px;
    }
    .catalog-search {
        flex-direction: column;
    }
    .catalog-search-btn {
        width: 100%;
    }
}

/* Ponsel: judul boleh 2 baris, tombol tetap 44px agar mudah disentuh. */
@media(max-width:639px){
    .book-name {
        -webkit-line-clamp: 2;
        line-clamp: 2;
        min-height: 2.7em;
    }
    .book-fav {
        top: 0;
        right: 0;
        width: 44px;
        height: 44px;
    }
    .borrow-btn {
        height: auto;
        min-height: 44px;
        padding: 9px 8px;
        white-space: normal;
        line-height: 1.25;
    }

    /* Jumlah buku ganjil: kartu terakhir melebar penuh, cover di kiri,
       supaya kolom kanan tidak menganggur. */
    .book-grid-new > .book-item:last-child:nth-child(odd) {
        grid-column: 1 / -1;
        display: grid;
        grid-template-columns: 108px minmax(0, 1fr);
        column-gap: 12px;
        align-items: start;
    }

    .book-grid-new > .book-item:last-child:nth-child(odd) .book-content {
        padding-top: 0;
    }

    .book-grid-new > .book-item:last-child:nth-child(odd) .book-name {
        min-height: 0;
        margin-bottom: 6px;
    }
    .genre-list {
        padding-right: 16px;
    }
    .page-btn {
        min-width: 44px;
        height: 44px;
    }
    .page-label {
        display: none;
    }
}
</style>
</head>

<body>

<?php require __DIR__ . '/Navbarkatalog.php'; ?>

<!-- KATALOG -->
<main id="atas" class="catalog-page">
<div class="container">

    <div class="catalog-header">
        <h1>Cari Buku</h1>
        <p>
            Temukan buku yang kamu butuhkan dari koleksi Perpustakaan Skaju.
        </p>
    </div>

    <!-- SEARCH FORM -->
    <form id="searchForm" class="catalog-search">
        <input
            type="search"
            id="searchInput"
            placeholder="Cari berdasarkan judul atau nama penulis..."
            autocomplete="off"
        >
        <button type="submit" class="catalog-search-btn">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <span>Buku</span>
        </button>
    </form>

    <!-- GENRE / FILTER PILIHAN KUNING -->
    <div class="genre-list" id="genreList" role="group" aria-label="Filter genre buku" tabindex="0">
        <button type="button" class="genre-btn active" data-filter="semua">Semua</button>
        <button type="button" class="genre-btn" data-filter="populer">Populer</button>
        <button type="button" class="genre-btn" data-filter="terbaru">Terbaru</button>
        <?php foreach ($genreList as $slugGenre => $genre): ?>
        <button type="button" class="genre-btn" data-filter="<?= aman($slugGenre); ?>"><?= aman($genre['nama']); ?></button>
        <?php endforeach; ?>
    </div>

    <p id="catalogInfo" class="catalog-info"></p>

    <div id="bookGrid" class="book-grid-new"></div>

    <nav id="catalogPagination" class="catalog-pagination" aria-label="Navigasi halaman katalog" hidden></nav>

    <div id="emptyResult" class="empty-result" style="display:none;">
        <h2>Buku tidak ditemukan</h2>
        <p>Coba gunakan judul, nama penulis, atau kategori yang berbeda.</p>
    </div>

</div>
</main>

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
                    <a href="index.php#kunjungan" class="footer-navy-link">Jadwal kunjungan kelas</a>
                </li>
                <li>
                    <a href="index.php#pilihan" class="footer-navy-link">Pilihan pustakawan</a>
                </li>
            </ul>
        </nav>

        <nav aria-label="Tautan cepat">
            <h2 class="footer-navy-heading" style="color:#F59E0B; font-weight:700; text-transform:uppercase; font-size:13px; margin-bottom:16px;">Tautan</h2>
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

    <div class="container footer-navy-bottom" style="margin-top:35px; padding:20px 0;">
        <div>
            <p class="footer-navy-title">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
            <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
        </div>
        <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
    </div>
</footer>

<script>
const books = <?= json_encode($books, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
const loanStatusByBook = <?= json_encode($loanStatusByBook, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

/* Favorit disimpan di browser (localStorage), tanpa database */
let favoritIds = [];
try {
    const tersimpan = JSON.parse(localStorage.getItem('skaju-favorit'));
    if (Array.isArray(tersimpan)) favoritIds = tersimpan.map(Number);
} catch (error) {
    favoritIds = [];
}

let activeFilter = 'semua';
let searchText = '';
let currentPage = 1;

const PER_PAGE = 10;

const grid = document.getElementById('bookGrid');
const info = document.getElementById('catalogInfo');
const empty = document.getElementById('emptyResult');
const pagination = document.getElementById('catalogPagination');

function esc(value) {
    return String(value ?? '').replace(/[&<>"']/g, function(char) {
        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char];
    });
}

function getBooks() {
    let result = [...books];

    if (searchText.trim() !== '') {
        const q = searchText.trim().toLowerCase();
        result = result.filter(book =>
            book.title.toLowerCase().includes(q) ||
            book.author.toLowerCase().includes(q) ||
            (book.genreLabels || []).join(' ').toLowerCase().includes(q)
        );
    }

    if (activeFilter === 'populer') {
        result.sort((a, b) => b.popular - a.popular);
    } else if (activeFilter === 'terbaru') {
        result.sort((a, b) => b.id - a.id);
    } else if (activeFilter !== 'semua') {
        result = result.filter(book =>
            (book.genres || []).includes(activeFilter)
        );
    }

    return result;
}

function getStatus(id) {
    return loanStatusByBook[String(id)] || null;
}

function bookCard(book) {
    const status = getStatus(book.id);
    let button = '';

    if (status === 'pending') {
        button = `<button type="button" class="borrow-btn cancel" data-batal="${book.id}">Batalkan pengajuan</button>`;
    } else if (status === 'dipinjam') {
        button = `<button type="button" class="borrow-btn accepted" disabled>Peminjaman diterima</button>`;
    } else if (book.stok <= 0) {
        button = `<button type="button" class="borrow-btn" disabled>Stok habis</button>`;
    } else {
        button = `<button type="button" class="borrow-btn" data-pinjam="${book.id}">Ajukan peminjaman</button>`;
    }

    const fav = favoritIds.includes(Number(book.id));

    return `
        <article class="book-item" data-detail="${book.id}" tabindex="0" role="link" aria-label="Lihat detail ${esc(book.title)}">
            <div class="book-cover">
                <img src="${esc(book.img)}" alt="Cover ${esc(book.title)}" loading="lazy" onerror="this.onerror=null;this.src='perpus-images/no-cover.svg'">
                <span class="book-cover-badge" title="Bahasa Indonesia">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="M2 12h20"></path>
                        <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                    </svg>
                    ID
                </span>
                <button type="button" class="book-fav${fav ? ' active' : ''}" data-fav="${book.id}" aria-pressed="${fav}" aria-label="Tandai ${esc(book.title)} sebagai favorit">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"></path>
                    </svg>
                </button>
            </div>
            <div class="book-content">
                ${ratingHTML(book)}
                <p class="book-author">${esc(book.author)}</p>
                ${(book.genreLabels || []).length ? `<div class="book-genres">${book.genreLabels.map(g => `<span class="book-genre">${esc(g)}</span>`).join('')}</div>` : ''}
                <h2 class="book-name">${esc(book.title)}</h2>
                ${button}
            </div>
        </article>
    `;
}

function ratingHTML(book) {
    const nilai = book.rating || 0;
    const teks = book.rating > 0 ? nilai.toFixed(1).replace('.', ',') : 'N/A';
    const stok = book.stok > 0 ? `Sisa stok ${esc(book.stok)}` : 'Stok habis';
    return `<div class="book-rating"><span class="stars">★</span><span>${esc(teks)}</span><span class="sep">•</span><span>${stok}</span></div>`;
}



function pageNumbers(current, total) {
    if (total <= 7) {
        return Array.from({ length: total }, function(_, index) { return index + 1; });
    }

    const pages = [1];
    const start = Math.max(2, current - 1);
    const end = Math.min(total - 1, current + 1);

    if (start > 2) pages.push('...');
    for (let nomor = start; nomor <= end; nomor++) pages.push(nomor);
    if (end < total - 1) pages.push('...');
    pages.push(total);

    return pages;
}

function renderPagination(totalItems) {
    const totalPages = Math.ceil(totalItems / PER_PAGE);

    if (totalPages <= 1) {
        pagination.hidden = true;
        pagination.innerHTML = '';
        return;
    }

    pagination.hidden = false;

    const chevronKiri = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>';
    const chevronKanan = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>';

    let html = `<button type="button" class="page-btn page-nav" data-page="${currentPage - 1}"${currentPage <= 1 ? ' disabled' : ''} aria-label="Halaman sebelumnya">${chevronKiri}<span class="page-label">Sebelumnya</span></button>`;

    pageNumbers(currentPage, totalPages).forEach(function(item) {
        if (item === '...') {
            html += '<span class="page-ellipsis" aria-hidden="true">&hellip;</span>';
        } else if (item === currentPage) {
            html += `<button type="button" class="page-btn" data-page="${item}" aria-current="page">${item}</button>`;
        } else {
            html += `<button type="button" class="page-btn" data-page="${item}" aria-label="Halaman ${item}">${item}</button>`;
        }
    });

    html += `<button type="button" class="page-btn page-nav" data-page="${currentPage + 1}"${currentPage >= totalPages ? ' disabled' : ''} aria-label="Halaman berikutnya"><span class="page-label">Berikutnya</span>${chevronKanan}</button>`;

    pagination.innerHTML = html;
}

function render() {
    const result = getBooks();
    const totalPages = Math.max(1, Math.ceil(result.length / PER_PAGE));

    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;

    const startIndex = (currentPage - 1) * PER_PAGE;
    const pageItems = result.slice(startIndex, startIndex + PER_PAGE);

    if (result.length === 0) {
        info.textContent = `Menampilkan 0 dari ${books.length} buku`;
        grid.innerHTML = '';
        empty.style.display = 'block';
        renderPagination(0);
        return;
    }

    empty.style.display = 'none';
    info.textContent = `Menampilkan ${startIndex + 1}\u2013${startIndex + pageItems.length} dari ${result.length} buku`;
    grid.innerHTML = pageItems.map(bookCard).join('');
    renderPagination(result.length);
}

document.querySelectorAll('.genre-btn').forEach(button => {
    button.addEventListener('click', function() {
        activeFilter = this.dataset.filter;
        currentPage = 1;
        document.querySelectorAll('.genre-btn').forEach(btn => {
            btn.classList.toggle('active', btn === this);
        });
        render();
    });
});

document.getElementById('searchForm').addEventListener('submit', function(event) {
    event.preventDefault();
    searchText = document.getElementById('searchInput').value;
    currentPage = 1;
    render();
});

document.getElementById('searchInput').addEventListener('input', function() {
    searchText = this.value;
    currentPage = 1;
    render();
});

pagination.addEventListener('click', function(event) {
    const tombol = event.target.closest('[data-page]');
    if (!tombol || tombol.disabled) return;

    const tujuan = Number(tombol.dataset.page);
    const totalPages = Math.max(1, Math.ceil(getBooks().length / PER_PAGE));

    if (!Number.isInteger(tujuan) || tujuan < 1 || tujuan > totalPages || tujuan === currentPage) return;

    currentPage = tujuan;
    render();

    // Pindahkan fokus ke kartu pertama supaya pengguna keyboard tidak kehilangan posisi.
    const kartuPertama = grid.querySelector('.book-item');
    if (kartuPertama) kartuPertama.focus({ preventScroll: true });

    const perilaku = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
    grid.scrollIntoView({ behavior: perilaku, block: 'start' });
});

grid.addEventListener('click', async function(event) {
    const favBtn = event.target.closest('[data-fav]');
    if (favBtn) {
        const id = Number(favBtn.dataset.fav);
        favoritIds = favoritIds.includes(id) ? favoritIds.filter(x => x !== id) : favoritIds.concat(id);
        try {
            localStorage.setItem('skaju-favorit', JSON.stringify(favoritIds));
        } catch (error) { /* penyimpanan penuh / mode privat */ }
        const aktif = favoritIds.includes(id);
        favBtn.classList.toggle('active', aktif);
        favBtn.setAttribute('aria-pressed', aktif ? 'true' : 'false');
        return;
    }

    const pinjam = event.target.closest('[data-pinjam]');
    if (pinjam) {
        const bukuID = pinjam.dataset.pinjam;
        pinjam.disabled = true;
        pinjam.textContent = 'Memproses...';

        try {
            const response = await fetch('aksi_pinjam_buku.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ buku_id: bukuID })
            });
            const hasil = await response.json();
            if (hasil.success) {
                loanStatusByBook[String(bukuID)] = 'pending';
                render();
            } else {
                pinjam.disabled = false;
                pinjam.textContent = 'Ajukan peminjaman';
                alert(hasil.message || 'Pengajuan gagal.');
            }
        } catch (error) {
            console.error(error);
            pinjam.disabled = false;
            pinjam.textContent = 'Ajukan peminjaman';
            alert('Terjadi kesalahan.');
        }
        return;
    }

    const batal = event.target.closest('[data-batal]');
    if (batal) {
        const bukuID = batal.dataset.batal;
        if (!confirm('Yakin ingin membatalkan pengajuan?')) return;

        batal.disabled = true;
        batal.textContent = 'Membatalkan...';

        try {
            const response = await fetch('batal_pinjam_buku.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ buku_id: bukuID })
            });
            const hasil = await response.json();
            if (hasil.success) {
                delete loanStatusByBook[String(bukuID)];
                render();
            } else {
                batal.disabled = false;
                batal.textContent = 'Batalkan pengajuan';
                alert(hasil.message || 'Gagal membatalkan.');
            }
        } catch (error) {
            console.error(error);
            batal.disabled = false;
            batal.textContent = 'Batalkan pengajuan';
            alert('Terjadi kesalahan.');
        }
        return;
    }

    const kartu = event.target.closest('[data-detail]');
    if (kartu) {
        window.location.href = 'detail-buku.php?id=' + encodeURIComponent(kartu.dataset.detail);
    }
});

grid.addEventListener('keydown', function(event) {
    if (event.key !== 'Enter' && event.key !== ' ') return;
    const kartu = event.target.closest('[data-detail]');
    if (kartu) {
        event.preventDefault();
        window.location.href = 'detail-buku.php?id=' + encodeURIComponent(kartu.dataset.detail);
    }
});

render();
</script>

<!-- SCRIPT PENGATURAN TEMA DI NAVBAR -->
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