<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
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
            $_POST['perlu'] ?? ''
        );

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
            mysqli_prepare(
                $conn,
                "INSERT INTO kunjungan
                (
                    UserID,
                    nama,
                    kelas,
                    tanggal_rencana,
                    keperluan,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?)"
            );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "isssss",
                $userID,
                $nama,
                $kelas,
                $tanggal,
                $keperluan,
                $statusKunjungan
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

</head>

<body>

<a href="#baru" class="skip-link">
    Lompat ke katalog
</a>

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


<!-- ==================== KATALOG ==================== -->

<!-- <section
    id="katalog"
    class="section"
>

    <div class="container">

        <div class="section-head">

            <div>

                <h2 class="section-title">
                    Katalog cepat
                </h2>

                <p class="section-sub">
                    Ketik judul atau penulis
                    untuk mencari buku.
                </p>

            </div>

            <button
                id="reset-btn"
                type="button"
                class="link-more hidden"
            >
                Atur ulang
            </button>

        </div>


        <form
            id="search-form"
            class="search-form"
        >

            <label
                for="q"
                class="sr-only"
            >
                Cari buku
            </label>

            <input
                id="q"
                class="search-input"
                type="search"
                placeholder="Contoh: judul atau nama penulis"
                autocomplete="off"
            >

            <button
                type="submit"
                class="search-btn on-dark"
            >
                Cari buku
            </button>

        </form>


        <div
            class="filter-group"
            role="group"
        >

            <button
                type="button"
                data-cat="semua"
                class="cat-btn active"
            >
                Semua
            </button>

            <button
                type="button"
                data-cat="fiksi"
                class="cat-btn"
            >
                Fiksi Populer
            </button>

            <button
                type="button"
                data-cat="klasik"
                class="cat-btn"
            >
                Klasik dan Tugas
            </button>

            <button
                type="button"
                data-cat="anak"
                class="cat-btn"
            >
                Bacaan Anak
            </button>

        </div>


        <p
            id="count"
            class="count"
        ></p>


        <div
            id="grid"
            class="book-grid"
        ></div>


        <div class="catalog-more">

            <a
                href="katalog.php"
                class="link-more"
            >
                Lihat semua buku →
            </a>

        </div>


        <div
            id="empty"
            class="empty hidden"
        >

            <p class="empty-title">
                Tidak ketemu.
            </p>

            <p class="empty-sub">
                Coba kata lebih pendek
                atau tanya pustakawan.
            </p>

            <button
                id="empty-reset"
                type="button"
                class="btn btn-primary on-dark"
            >
                Tampilkan semua
            </button>

        </div>

    </div>

</section> -->


<!-- ==================== PILIHAN PUSTAKAWAN ==================== -->

<section
    id="pilihan"
    class="section large"
>

    <div class="container">

        <div class="picks">

            <div class="picks-side">

                <p class="picks-eyebrow">
                    Pilihan pustakawan
                </p>

                <h2 class="picks-title">
                    Bukan sekadar membaca,
                    tetapi menemukan wawasan baru.
                </h2>

                <p class="picks-desc">
                    Temukan rekomendasi buku pilihan
                    yang dapat membantu kegiatan belajar
                    dan menambah pengetahuan.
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

                    <label for="perlu">
                        Keperluan
                    </label>

                    <select
                        id="perlu"
                        name="perlu"
                        required
                    >

                        <option value="">
                            Pilih satu
                        </option>

                        <option>
                            Pinjam untuk tugas
                        </option>

                        <option>
                            Sesi literasi 1 jam
                        </option>

                        <option>
                            Bedah buku dengan pustakawan
                        </option>

                    </select>

                    <p
                        id="e-perlu"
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

<footer class="site-footer">

    <div
        class="gold-rule"
        aria-hidden="true"
    ></div>

    <div class="container footer-inner">

        <div>

            <p class="footer-title">
                Perpus SKaju
            </p>

            <p class="footer-desc">
                Perpustakaan digital sekolah untuk
                menemukan koleksi buku, informasi,
                dan kegiatan literasi.
            </p>

        </div>


        <nav class="footer-nav">

            <a href="katalog.php">
                Katalog
            </a>

            <a href="#pilihan">
                Pilihan
            </a>

            <a href="#baru">
                Buku Baru
            </a>

            <a href="#kunjungan">
                Kunjungan
            </a>

        </nav>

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

const picks =
    books
        .filter(
            b => b.stok > 0
        )
        .slice(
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


/* ==================== SLIDER ==================== */

let cur =
    0;


const slides =
    Array.from(
        document.querySelectorAll(
            '.slide'
        )
    );


const dots =
    Array.from(
        document.querySelectorAll(
            '.dot-btn'
        )
    );


function show(i)
{
    cur =
        (i + slides.length) %
        slides.length;


    slides.forEach(
        (
            slide,
            index
        ) => {

            slide.hidden =
                index !== cur;

        }
    );


    dots.forEach(
        (
            dot,
            index
        ) => {

            dot.classList.toggle(
                'active',
                index === cur
            );

        }
    );
}


document
    .getElementById(
        'next'
    )
    .addEventListener(
        'click',
        () => show(
            cur + 1
        )
    );


document
    .getElementById(
        'prev'
    )
    .addEventListener(
        'click',
        () => show(
            cur - 1
        )
    );


dots.forEach(
    (
        dot,
        index
    ) => {

        dot.addEventListener(
            'click',
            () => show(
                index
            )
        );

    }
);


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
        'perlu'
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