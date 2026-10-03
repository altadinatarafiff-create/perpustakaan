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


/* =====================================================
   DATA BUKU
   ===================================================== */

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
        COUNT(p.PeminjamanID) AS jumlah_dipinjam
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
    href="style-skaju-murni.css"
>

<style>
*{
    box-sizing:border-box;
}

body{
    margin:0;
    font-family:'Inter',sans-serif;
    color:#101828;
    background:#fff;
}


/* =====================================================
   TOPBAR
   ===================================================== */

.topbar{
    background:#0d6fa5;
    color:#fff;
}

.topbar .container,
.site-header .container{
    max-width:1200px;
    margin:0 auto;
}

.topbar-inner{
    min-height:44px;

    display:flex;
    align-items:center;
    justify-content:space-between;

    gap:20px;
    padding:0 20px;
}

.topbar p{
    margin:0;

    font-size:13px;
    font-weight:600;
}


/* =====================================================
   HEADER
   ===================================================== */

.site-header{
    background:#fff;
    border-bottom:1px solid #e3ebf4;
}

.header-inner{
    min-height:90px;

    display:flex;
    align-items:center;
    justify-content:space-between;

    gap:28px;
    padding:0 20px;
}


/* LOGO */

.brand{
    display:flex;
    align-items:center;

    gap:12px;

    color:inherit;
    text-decoration:none;
}

.brand-logo{
    width:48px;
    height:48px;

    display:grid;
    place-items:center;

    border-radius:13px;

    background:linear-gradient(
        135deg,
        #2454dc,
        #149fe0
    );

    color:#fff;

    font-size:22px;
    font-weight:800;
}

.brand-text{
    display:flex;
    flex-direction:column;
}

.brand-title{
    font-family:'Plus Jakarta Sans',sans-serif;

    font-size:20px;
    font-weight:800;
}

.brand-sub{
    margin-top:2px;

    color:#718096;

    font-size:11px;
    letter-spacing:.4px;
}


/* NAVIGASI */

.main-nav{
    display:flex;
    align-items:center;

    gap:28px;
}

.main-nav a{
    color:#172033;

    text-decoration:none;

    font-size:14px;
    font-weight:600;
}

.main-nav a:hover{
    color:#2454dc;
}


/* PROFILE */

.profile-btn{
     display: flex;
    align-items: center;
    gap: 10px;

    min-height: 48px;

    padding: 0;

    border: 0;
    border-radius: 9999px;

    background: transparent;

    color: #2563eb;

    text-decoration: none;

    font-weight: 700;

    transition: .2s;
}

.profile-letter{
   width: 38px;
    height: 38px;

    border-radius: 50%;

    background: var(--grad);

    color: #fff;

    display: grid;
    place-items: center;

    font-weight: 700;
    font-size: 15px;
}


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
    height:52px;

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
        repeat(3,minmax(0,1fr));

    gap:10px;

    width:82%;
}


/* =====================================================
   KARTU BUKU
   ===================================================== */

.book-item{
    position:relative;

    display:grid;
    grid-template-columns:80px minmax(0,1fr);
    column-gap:16px;

    width:100%;
    height:220px;
   

    padding:18px;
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


/* =====================================================
   COVER BUKU
   ===================================================== */

.book-cover{
    width:80px;
    height:120px;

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

    .main-nav{
        display:none;
    }

    .catalog-page>.container{
        width:calc(100% - 40px);

        margin-left:20px;
        margin-right:20px;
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

    .topbar-sub{
        display:none;
    }

    .header-inner{
        min-height:75px;
    }

    .brand-title{
        font-size:17px;
    }

    .brand-sub{
        font-size:9px;
    }

    .profile-name{
        display:none;
    }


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
</style>

</head>

<body>


<!-- HEADER -->

<div class="topbar">

    <div class="container topbar-inner">

        <p>
            Perpustakaan SMK Negeri 7 Batam,
            Senin sampai Jumat, 07.00 sampai 16.00
        </p>

        <p class="topbar-sub">
            Selamat datang, <?= aman($username); ?>
        </p>

    </div>

</div>


<header class="site-header">

    <div class="container header-inner">

        <a
            href="index.php"
            class="brand"
        >

            <span class="brand-logo">
                P
            </span>

            <span class="brand-text">

                <span class="brand-title">
                    Perpus SKaju
                </span>

                <span class="brand-sub">
                    PERPUSTAKAAN DIGITAL
                </span>

            </span>

        </a>


      <nav
            class="main-nav"
            aria-label="Navigasi utama"
        >

            <a href="index.php">
             beranda
            </a>

            <a href="#pilihan">
                Pilihan Pustakawan
            </a>

            <a href="#kolaborasi">
                Kolaborasi
            </a>

            <a href="#baru">
                Buku Baru
            </a>

            <a href="#kunjungan">
                Kunjungan
            </a>

        </nav>


        <div class="header-actions">

            <a
                href="katalog.php"
                class="btn btn-outline btn-sm-inline"
            >
                Cari buku
            </a>

            <a
                href="<?= aman($linkProfile); ?>"
                class="profile-btn"
            >

                <span class="profile-letter">
                    <?= aman($hurufProfil); ?>
                </span>

                <span class="profile-name">
                    Profile
                </span>

            </a>

    </div>

</header>


<!-- KATALOG -->

<main class="catalog-page">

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
            🔍 Cari buku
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
            data-filter="romance"
        >
          klasik
        </button>

        <button
            type="button"
            class="genre-btn"
            data-filter="fantasy"
        >
          ....
        </button>

        <button
            type="button"
            class="genre-btn"
            data-filter="action"
        >
          .....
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
        activeFilter === 'romance' ||
        activeFilter === 'fantasy' ||
        activeFilter === 'action'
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


    return `

        <article class="book-item">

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

        }

    }
);


/* =====================================================
   MULAI
   ===================================================== */

render();

</script>

</body>
</html>