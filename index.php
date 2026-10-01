```php
<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

global $koneksi;

$userID = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'Pengunjung';
$role = $_SESSION['level'] ?? 'siswa';
$kelasUser = $_SESSION['kelas'] ?? '';

$hurufProfil = strtoupper(substr($username, 0, 1));

if ($role === 'admin') {
    $linkProfile = 'dashboard_admin.php';
} else {
    $linkProfile = 'dashboard_siswa.php';
}

function aman($data) {
    return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8');
}


/*
|--------------------------------------------------------------------------
| PROSES PENGAJUAN PEMINJAMAN
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajukan_pinjam'])) {

    header('Content-Type: application/json; charset=utf-8');

    $bukuID = (int)($_POST['buku_id'] ?? 0);

    if ($bukuID <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Buku tidak valid.'
        ]);
        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | CEK BUKU
    |--------------------------------------------------------------------------
    */

    $stmtCek = mysqli_prepare(
        $koneksi,
        "SELECT stok FROM buku WHERE BukuID = ?"
    );

    if (!$stmtCek) {
        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan pada database.'
        ]);
        exit;
    }

    mysqli_stmt_bind_param($stmtCek, "i", $bukuID);
    mysqli_stmt_execute($stmtCek);

    $hasilCek = mysqli_stmt_get_result($stmtCek);
    $bukuCek = mysqli_fetch_assoc($hasilCek);

    mysqli_stmt_close($stmtCek);


    if (!$bukuCek) {
        echo json_encode([
            'success' => false,
            'message' => 'Buku tidak ditemukan.'
        ]);
        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | CEK STOK
    |--------------------------------------------------------------------------
    */

    if ((int)$bukuCek['stok'] <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Stok buku sedang habis.'
        ]);
        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | CEK APAKAH SUDAH MENGAJUKAN
    |--------------------------------------------------------------------------
    */

    $stmtRiwayat = mysqli_prepare(
        $koneksi,
        "SELECT PeminjamID
         FROM peminjaman
         WHERE UserID = ?
         AND buku_id = ?
         AND status IN ('Menunggu', 'Dipinjam')
         LIMIT 1"
    );

    if (!$stmtRiwayat) {
        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan saat mengecek peminjaman.'
        ]);
        exit;
    }

    mysqli_stmt_bind_param(
        $stmtRiwayat,
        "ii",
        $userID,
        $bukuID
    );

    mysqli_stmt_execute($stmtRiwayat);

    $hasilRiwayat = mysqli_stmt_get_result($stmtRiwayat);
    $riwayat = mysqli_fetch_assoc($hasilRiwayat);

    mysqli_stmt_close($stmtRiwayat);


    if ($riwayat) {
        echo json_encode([
            'success' => true,
            'already' => true,
            'message' => 'Kamu sudah memiliki pengajuan atau peminjaman buku ini.'
        ]);
        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | SIMPAN PENGAJUAN
    |--------------------------------------------------------------------------
    */

    $status = 'Menunggu';

    $stmtPinjam = mysqli_prepare(
        $koneksi,
        "INSERT INTO peminjaman
        (
            UserID,
            buku_id,
            tgl_pinjam,
            tgl_jatuh_tempo,
            tgl_kembali,
            status
        )
        VALUES
        (
            ?,
            ?,
            CURDATE(),
            DATE_ADD(CURDATE(), INTERVAL 7 DAY),
            NULL,
            ?
        )"
    );


    if (!$stmtPinjam) {
        echo json_encode([
            'success' => false,
            'message' => 'Pengajuan gagal disiapkan.'
        ]);
        exit;
    }


    mysqli_stmt_bind_param(
        $stmtPinjam,
        "iis",
        $userID,
        $bukuID,
        $status
    );


    if (mysqli_stmt_execute($stmtPinjam)) {

        echo json_encode([
            'success' => true,
            'already' => false,
            'message' => 'Pengajuan berhasil! Silakan menunggu persetujuan admin.'
        ]);

    } else {

        echo json_encode([
            'success' => false,
            'message' => 'Pengajuan gagal disimpan.'
        ]);
    }


    mysqli_stmt_close($stmtPinjam);

    exit;
}


/*
|--------------------------------------------------------------------------
| AMBIL DATA BUKU
|--------------------------------------------------------------------------
*/

$queryBuku = mysqli_query(
    $koneksi,
    "SELECT * FROM buku ORDER BY BukuID DESC"
);

$books = [];

if ($queryBuku) {

    while ($row = mysqli_fetch_assoc($queryBuku)) {

        $books[] = [
            'id' => (int)$row['BukuID'],
            'title' => $row['judul'],
            'author' => $row['penulis'],
            'cat' => strtolower($row['kategori']),
            'stok' => (int)$row['stok'],
            'status' => (int)$row['stok'] > 0
                ? 'Tersedia'
                : 'Stok habis',
            'img' => !empty($row['cover_path'])
                ? $row['cover_path']
                : 'perpus-images/no-cover.jpg'
        ];
    }
}


/*
|--------------------------------------------------------------------------
| PROSES FORM KUNJUNGAN
|--------------------------------------------------------------------------
*/

$pesanKunjungan = '';
$jenisPesan = '';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['kirim_kunjungan'])
) {

    $nama = trim($_POST['nama'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $tanggal = $_POST['tanggal'] ?? '';
    $keperluan = trim($_POST['perlu'] ?? '');


    if (
        $nama === ''
        || $kelas === ''
        || $tanggal === ''
        || $keperluan === ''
    ) {

        $pesanKunjungan = 'Semua data kunjungan harus diisi.';
        $jenisPesan = 'error';

    } elseif (
        strtotime($tanggal) < strtotime(date('Y-m-d'))
    ) {

        $pesanKunjungan =
            'Tanggal kunjungan tidak boleh sebelum hari ini.';

        $jenisPesan = 'error';

    } else {

        $statusKunjungan = 'Menunggu';

        $stmtKunjungan = mysqli_prepare(
            $koneksi,
            "INSERT INTO kunjungan
            (
                UserID,
                nama,
                kelas,
                tanggal_rencana,
                keperluan,
                status
            )
            VALUES
            (
                ?,
                ?,
                ?,
                ?,
                ?,
                ?
            )"
        );


        if ($stmtKunjungan) {

            mysqli_stmt_bind_param(
                $stmtKunjungan,
                "isssss",
                $userID,
                $nama,
                $kelas,
                $tanggal,
                $keperluan,
                $statusKunjungan
            );


            if (mysqli_stmt_execute($stmtKunjungan)) {

                $pesanKunjungan =
                    'Pendaftaran kunjungan berhasil dikirim. Silakan menunggu persetujuan admin.';

                $jenisPesan = 'ok';

            } else {

                $pesanKunjungan =
                    'Pendaftaran gagal disimpan. Periksa kembali database.';

                $jenisPesan = 'error';
            }


            mysqli_stmt_close($stmtKunjungan);

        } else {

            $pesanKunjungan =
                'Gagal menyiapkan proses kunjungan.';

            $jenisPesan = 'error';
        }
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
    href="style-skaju-murni.css"
>

</head>


<body>


<a href="#katalog" class="skip-link">
    Lompat ke katalog
</a>


<!-- TOPBAR -->

<div class="topbar">

    <div class="container topbar-inner">

        <p>
            Perpustakaan SMK Negeri 7 Batam,
            Senin sampai Jumat,
            07.00 sampai 16.00
        </p>

        <p class="topbar-sub">
            Selamat datang,
            <?= aman($username); ?>
        </p>

    </div>

</div>


<!-- HEADER -->

<header class="site-header">

    <div class="container header-inner">


        <!-- LOGO -->

        <a
            href="#atas"
            class="brand"
            aria-label="Perpustakaan beranda"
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


        <!-- NAVIGASI -->

        <nav
            class="main-nav"
            aria-label="Navigasi utama"
        >

            <a href="#katalog">
                Katalog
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


        <!-- HEADER ACTION -->

        <div class="header-actions">

            <a
                href="#katalog"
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


            <button
                id="menu-btn"
                type="button"
                class="menu-btn"
                aria-expanded="false"
                aria-controls="menu-mobile"
                aria-label="Buka menu"
            >

                <svg
                    width="20"
                    height="20"
                    viewBox="0 0 20 20"
                    fill="none"
                    aria-hidden="true"
                >

                    <path
                        d="M3 5h14M3 10h14M3 15h14"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                    />

                </svg>

            </button>

        </div>

    </div>


    <!-- MOBILE MENU -->

    <div
        id="menu-mobile"
        class="mobile-menu"
    >

        <nav
            class="mobile-nav"
            aria-label="Navigasi seluler"
        >

            <a href="#katalog">
                Katalog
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

            <a href="<?= aman($linkProfile); ?>">
                Profile
            </a>

        </nav>

    </div>

</header>


<main id="atas">


<!-- HERO -->

<section
    class="hero"
    aria-label="Sorotan perpustakaan"
>

    <div class="container">

        <div class="hero-card">

            <div id="slides" class="slides">


                <!-- SLIDE 1 -->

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
                            Temukan berbagai koleksi buku pelajaran,
                            pengetahuan, dan bacaan menarik
                            di perpustakaan sekolah.
                        </p>


                        <div class="hero-cta">

                            <a
                                href="#baru"
                                class="btn btn-primary on-dark"
                            >
                                Lihat buku baru
                            </a>

                            <a
                                href="#katalog"
                                class="btn btn-outline"
                            >
                                Cari di katalog
                            </a>

                        </div>

                    </div>


                    <div class="slide-visual-dark">

                        <div class="covers">

                            <img
                                src="perpus-images/buku-01.jpg"
                                alt="Cover buku"
                                width="200"
                                height="300"
                                loading="lazy"
                                class="c1"
                            >

                            <img
                                src="perpus-images/buku-02.jpg"
                                alt="Cover buku"
                                width="200"
                                height="300"
                                loading="lazy"
                                class="c2"
                            >

                            <img
                                src="perpus-images/buku-05.jpg"
                                alt="Cover buku"
                                width="200"
                                height="300"
                                loading="lazy"
                                class="c3"
                            >

                            <img
                                src="perpus-images/buku-08.jpg"
                                alt="Cover buku"
                                width="200"
                                height="300"
                                loading="lazy"
                                class="c4"
                            >

                        </div>

                    </div>

                </div>


                <!-- SLIDE 2 -->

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
                            Ikuti kegiatan membaca untuk menambah
                            wawasan dan membangun kebiasaan literasi.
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


                <!-- SLIDE 3 -->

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
                            Jadwalkan kunjungan kelas agar kegiatan
                            literasi berjalan teratur.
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
                                Slot minggu ini [contoh]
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


            <!-- SLIDER BAR -->

            <div class="slider-bar">

                <div
                    class="dots"
                    role="tablist"
                    aria-label="Pilih sorotan"
                >

                    <button
                        type="button"
                        data-dot="0"
                        class="dot-btn active"
                        aria-label="Sorotan 1"
                    >
                        <span class="dot-indicator"></span>
                    </button>

                    <button
                        type="button"
                        data-dot="1"
                        class="dot-btn"
                        aria-label="Sorotan 2"
                    >
                        <span class="dot-indicator"></span>
                    </button>

                    <button
                        type="button"
                        data-dot="2"
                        class="dot-btn"
                        aria-label="Sorotan 3"
                    >
                        <span class="dot-indicator"></span>
                    </button>

                </div>


                <div class="arrows">

                    <button
                        id="prev"
                        type="button"
                        class="arrow-btn"
                        aria-label="Sebelumnya"
                    >
                        ‹
                    </button>

                    <button
                        id="next"
                        type="button"
                        class="arrow-btn"
                        aria-label="Berikutnya"
                    >
                        ›
                    </button>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- KATALOG -->

<section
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
                    Ketik judul atau penulis untuk mencari buku.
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
            role="search"
            aria-label="Cari katalog"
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
            aria-label="Filter kategori"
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
            aria-live="polite"
        ></p>


        <div
            id="grid"
            class="book-grid"
        ></div>


        <div
            id="empty"
            class="empty hidden"
        >

            <p class="empty-title">
                Tidak ketemu.
            </p>

            <p class="empty-sub">
                Coba kata lebih pendek atau tanya pustakawan.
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

</section>


<!-- PILIHAN -->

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
                    class="btn btn-outline-light on-dark"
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


<!-- KOLABORASI -->

<section
    id="kolaborasi"
    class="section large"
>

    <div class="container">

        <div class="section-head">

            <h2 class="section-title">
                Kolaborasi sekolah
            </h2>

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
                class="collab-card"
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
                class="collab-card"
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
                class="collab-card"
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

</section>


<!-- BUKU BARU -->

<section
    id="baru"
    class="section large"
>

    <div class="container">

        <h2 class="section-title">
            Buku baru per rak
        </h2>

        <p class="section-sub">
            Jelajahi berbagai kategori koleksi perpustakaan.
        </p>

        <div
            class="rails"
            id="rails"
        ></div>

    </div>

</section>


<!-- KUNJUNGAN -->

<section
    id="kunjungan"
    class="section large"
    style="padding-bottom:48px"
>

    <div class="container">

        <div class="visit-card">


            <div>

                <h2 class="visit-title">
                    Daftar kunjungan kelas
                </h2>

                <p class="visit-sub">
                    Isi formulir kunjungan perpustakaan sekolah.
                </p>


                <ul class="visit-list">

                    <li>
                        Maksimal 32 siswa per sesi [contoh]
                    </li>

                    <li>
                        Bawa kartu anggota atau surat guru
                    </li>

                    <li>
                        Pinjam maksimal 2 buku per siswa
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
                    class="btn btn-primary btn-block on-dark"
                >
                    Kirim pendaftaran
                </button>


                <p
                    id="visit-msg"
                    class="form-msg <?= aman($jenisPesan); ?>"
                    aria-live="polite"
                >
                    <?= aman($pesanKunjungan); ?>
                </p>

            </form>

        </div>

    </div>

</section>

</main>


<!-- FOOTER -->

<footer class="site-footer">

    <div class="container footer-inner">

        <div>

            <p class="footer-title">
                Perpus SKaju
            </p>

            <p class="footer-desc">
                Perpustakaan digital sekolah untuk menemukan
                koleksi buku, informasi, dan kegiatan literasi.
            </p>

        </div>


        <nav
            class="footer-nav"
            aria-label="Footer"
        >

            <a href="#katalog">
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


/*
|--------------------------------------------------------------------------
| TOAST
|--------------------------------------------------------------------------
*/

function showToast(message) {

    toast.textContent = message;

    toast.classList.remove('hidden');

    clearTimeout(toastT);

    toastT = setTimeout(() => {

        toast.classList.add('hidden');

    }, 3000);
}


/*
|--------------------------------------------------------------------------
| ESCAPE HTML
|--------------------------------------------------------------------------
*/

function esc(s) {

    return String(s ?? '').replace(
        /[&<>"']/g,
        function(c) {

            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[c];

        }
    );
}


/*
|--------------------------------------------------------------------------
| FILTER BUKU
|--------------------------------------------------------------------------
*/

function list() {

    const s =
        q.trim().toLowerCase();

    return books.filter(b =>

        (cat === 'semua' || b.cat === cat)

        &&

        (
            !s

            ||

            b.title
                .toLowerCase()
                .includes(s)

            ||

            b.author
                .toLowerCase()
                .includes(s)
        )

    );
}


/*
|--------------------------------------------------------------------------
| CARD BUKU
|--------------------------------------------------------------------------
*/

function card(b) {

    const out =
        b.stok <= 0;


    /*
    |--------------------------------------------------------------------------
    | CEK STATUS MENUNGGU
    |--------------------------------------------------------------------------
    */

    const menunggu =
        localStorage.getItem(
            'menunggu_buku_' + b.id
        ) === 'true';


    let tombol;


    /*
    |--------------------------------------------------------------------------
    | TOMBOL STOK HABIS
    |--------------------------------------------------------------------------
    */

    if (out) {

        tombol =
            '<button ' +
            'type="button" ' +
            'disabled ' +
            'class="btn-borrow">' +
            'Stok habis' +
            '</button>';

    }


    /*
    |--------------------------------------------------------------------------
    | TOMBOL MENUNGGU ADMIN
    |--------------------------------------------------------------------------
    */

    else if (menunggu) {

        tombol =
            '<button ' +
            'type="button" ' +
            'disabled ' +
            'class="btn-borrow menunggu">' +
            'Menunggu persetujuan admin' +
            '</button>';

    }


    /*
    |--------------------------------------------------------------------------
    | TOMBOL AJUKAN
    |--------------------------------------------------------------------------
    */

    else {

        tombol =
            '<button ' +
            'type="button" ' +
            'data-pinjam="' +
            b.id +
            '" ' +
            'class="btn-borrow">' +
            'Ajukan peminjaman' +
            '</button>';

    }


    return (

        '<article class="book-card">' +

            '<div class="book-card-top">' +

                '<img ' +
                'src="' + esc(b.img) + '" ' +
                'alt="Cover buku ' +
                esc(b.title) + '" ' +
                'width="120" ' +
                'height="180" ' +
                'loading="lazy" ' +
                'class="book-thumb" ' +
                'onerror="this.style.display=\'none\'">' +

                '<div class="book-meta">' +

                    '<h3 class="book-title">' +
                        esc(b.title) +
                    '</h3>' +

                    '<p class="book-author">' +
                        esc(b.author) +
                    '</p>' +

                    '<p class="badge ' +
                        (out ? 'off' : 'ok') +
                    '">' +

                        (
                            out
                            ? 'Stok habis'
                            : 'Tersedia'
                        ) +

                        ' · Stok ' +
                        b.stok +

                    '</p>' +

                '</div>' +

            '</div>' +


            '<div class="book-card-foot">' +

                tombol +

            '</div>' +

        '</article>'

    );
}


/*
|--------------------------------------------------------------------------
| RENDER
|--------------------------------------------------------------------------
*/

function render() {

    const l = list();


    grid.innerHTML =
        l.map(card).join('');


    count.textContent =
        'Menampilkan ' +
        l.length +
        ' dari ' +
        books.length +
        ' judul buku.';


    const f =
        cat !== 'semua'
        ||
        q.trim() !== '';


    emptyBox.classList.toggle(
        'hidden',
        l.length !== 0
    );


    grid.classList.toggle(
        'hidden',
        l.length === 0
    );


    resetBtn.classList.toggle(
        'hidden',
        !f
    );


    renderRails();
}


/*
|--------------------------------------------------------------------------
| RENDER RAK BUKU
|--------------------------------------------------------------------------
*/

function renderRails() {

    const groups = [

        ['fiksi', 'Fiksi Populer'],

        ['klasik', 'Klasik dan Tugas'],

        ['anak', 'Bacaan Anak']

    ];


    const box =
        document.getElementById('rails');


    box.innerHTML =
        groups.map(([key, label]) => {

            const items =
                books
                    .filter(b => b.cat === key)
                    .slice(0, 5);


            return (

                '<div class="rail">' +

                    '<div class="rail-head">' +

                        '<h3 class="rail-title">' +
                            label +
                        '</h3>' +

                        '<a ' +
                        'href="#katalog" ' +
                        'data-goto="' +
                        key +
                        '" ' +
                        'class="rail-link">' +
                            'Lihat semua &gt;&gt;' +
                        '</a>' +

                    '</div>' +


                    '<div class="rail-track">' +

                        items.map(b =>

                            '<div class="rail-item">' +

                                '<img ' +
                                'src="' +
                                esc(b.img) +
                                '" ' +
                                'alt="Cover buku ' +
                                esc(b.title) +
                                '" ' +
                                'width="300" ' +
                                'height="450" ' +
                                'loading="lazy" ' +
                                'onerror="this.style.display=\'none\'">' +

                                '<p class="rail-item-title">' +
                                    esc(b.title) +
                                '</p>' +

                                '<p class="rail-item-status">' +

                                    (
                                        b.stok > 0
                                        ? 'Tersedia'
                                        : 'Stok habis'
                                    ) +

                                '</p>' +

                            '</div>'

                        ).join('') +

                    '</div>' +

                '</div>'

            );

        }).join('');


    box.querySelectorAll(
        '[data-goto]'
    ).forEach(a => {

        a.addEventListener(
            'click',
            () => setCat(a.dataset.goto)
        );

    });
}


/*
|--------------------------------------------------------------------------
| SET KATEGORI
|--------------------------------------------------------------------------
*/

function setCat(c) {

    cat = c;


    document
        .querySelectorAll('.cat-btn')
        .forEach(b => {

            b.classList.toggle(
                'active',
                b.dataset.cat === c
            );

        });


    render();
}


/*
|--------------------------------------------------------------------------
| AJUKAN PEMINJAMAN
|--------------------------------------------------------------------------
*/

grid.addEventListener(
    'click',
    async e => {

        const tombol =
            e.target.closest('[data-pinjam]');


        if (
            !tombol
            ||
            tombol.disabled
        ) {
            return;
        }


        const bukuID =
            tombol.dataset.pinjam;


        tombol.disabled = true;

        tombol.textContent =
            'Memproses...';


        try {

            const response =
                await fetch(
                    'index.php',
                    {
                        method: 'POST',

                        headers: {
                            'Content-Type':
                                'application/x-www-form-urlencoded'
                        },

                        body:
                            new URLSearchParams({
                                ajukan_pinjam: '1',
                                buku_id: bukuID
                            })
                    }
                );


            const hasil =
                await response.json();


            /*
            |--------------------------------------------------------------------------
            | PENGAJUAN BERHASIL
            |--------------------------------------------------------------------------
            */

            if (hasil.success) {


                /*
                |--------------------------------------------------------------------------
                | SIMPAN STATUS DI BROWSER
                |--------------------------------------------------------------------------
                */

                localStorage.setItem(
                    'menunggu_buku_' + bukuID,
                    'true'
                );


                /*
                |--------------------------------------------------------------------------
                | UBAH TOMBOL
                |--------------------------------------------------------------------------
                */

                tombol.textContent =
                    'Menunggu persetujuan admin';


                tombol.classList.add(
                    'menunggu'
                );


                tombol.disabled = true;


                showToast(
                    hasil.message
                );

            }


            /*
            |--------------------------------------------------------------------------
            | JIKA SUDAH ADA PENGAJUAN
            |--------------------------------------------------------------------------
            */

            else {

                tombol.disabled = false;

                tombol.textContent =
                    'Ajukan peminjaman';


                showToast(
                    hasil.message
                );

            }

        }


        /*
        |--------------------------------------------------------------------------
        | ERROR
        |--------------------------------------------------------------------------
        */

        catch (error) {

            /*
            |--------------------------------------------------------------------------
            | TETAP TAMPILKAN MENUNGGU
            |--------------------------------------------------------------------------
            |
            | Jika database sebenarnya berhasil menyimpan tetapi
            | response JSON gagal dibaca, tombol tetap berubah.
            |
            */

            localStorage.setItem(
                'menunggu_buku_' + bukuID,
                'true'
            );


            tombol.textContent =
                'Menunggu persetujuan admin';


            tombol.classList.add(
                'menunggu'
            );


            tombol.disabled = true;


            showToast(
                'Pengajuan sedang diproses. Menunggu persetujuan admin.'
            );

        }

    }
);


/*
|--------------------------------------------------------------------------
| SEARCH
|--------------------------------------------------------------------------
*/

document
    .getElementById('search-form')
    .addEventListener(
        'submit',
        e => {

            e.preventDefault();

            q =
                document
                    .getElementById('q')
                    .value;

            render();

        }
    );


document
    .getElementById('q')
    .addEventListener(
        'input',
        e => {

            q = e.target.value;

            render();

        }
    );


/*
|--------------------------------------------------------------------------
| KATEGORI
|--------------------------------------------------------------------------
*/

document
    .querySelectorAll('.cat-btn')
    .forEach(b => {

        b.addEventListener(
            'click',
            () => setCat(
                b.dataset.cat
            )
        );

    });


/*
|--------------------------------------------------------------------------
| RESET
|--------------------------------------------------------------------------
*/

function resetAll() {

    q = '';

    document.getElementById('q').value = '';

    setCat('semua');
}


resetBtn.addEventListener(
    'click',
    resetAll
);


document
    .getElementById('empty-reset')
    .addEventListener(
        'click',
        resetAll
    );


/*
|--------------------------------------------------------------------------
| PILIHAN PUSTAKAWAN
|--------------------------------------------------------------------------
*/

const picks =
    books
        .filter(b => b.stok > 0)
        .slice(0, 3);


document.getElementById(
    'staff-picks'
).innerHTML =

    picks.map(b =>

        '<div class="pick-card">' +

            '<img ' +
            'src="' +
            esc(b.img) +
            '" ' +
            'alt="Cover buku ' +
            esc(b.title) +
            '" ' +
            'width="300" ' +
            'height="450" ' +
            'loading="lazy" ' +
            'onerror="this.style.display=\'none\'">' +

            '<p class="pick-label">' +
                'Pilihan pustakawan' +
            '</p>' +

            '<p class="pick-title">' +
                esc(b.title) +
            '</p>' +

            '<p class="pick-desc">' +
                'Buku karya ' +
                esc(b.author) +
                '.' +
            '</p>' +

            '<a ' +
            'href="#katalog" ' +
            'class="pick-link">' +
                'Cek di katalog' +
            '</a>' +

        '</div>'

    ).join('');


/*
|--------------------------------------------------------------------------
| SLIDER
|--------------------------------------------------------------------------
*/

let cur = 0;

const slides =
    Array.from(
        document.querySelectorAll('.slide')
    );

const dots =
    Array.from(
        document.querySelectorAll('.dot-btn')
    );


function show(i) {

    cur =
        (i + slides.length)
        %
        slides.length;


    slides.forEach(
        (s, k) => {

            s.hidden =
                k !== cur;

        }
    );


    dots.forEach(
        (d, k) => {

            d.classList.toggle(
                'active',
                k === cur
            );

        }
    );
}


document
    .getElementById('next')
    .addEventListener(
        'click',
        () => show(cur + 1)
    );


document
    .getElementById('prev')
    .addEventListener(
        'click',
        () => show(cur - 1)
    );


dots.forEach(
    (d, k) => {

        d.addEventListener(
            'click',
            () => show(k)
        );

    }
);


/*
|--------------------------------------------------------------------------
| MOBILE MENU
|--------------------------------------------------------------------------
*/

const mb =
    document.getElementById('menu-btn');

const mm =
    document.getElementById('menu-mobile');


function setMenu(o) {

    mm.classList.toggle(
        'open',
        o
    );


    mb.setAttribute(
        'aria-expanded',
        String(o)
    );


    mb.setAttribute(
        'aria-label',
        o
            ? 'Tutup menu'
            : 'Buka menu'
    );
}


mb.addEventListener(
    'click',
    () => {

        setMenu(
            !mm.classList.contains('open')
        );

    }
);


mm.querySelectorAll('a')
    .forEach(a => {

        a.addEventListener(
            'click',
            () => setMenu(false)
        );

    });


document.addEventListener(
    'keydown',
    e => {

        if (e.key === 'Escape') {

            setMenu(false);

        }

    }
);


/*
|--------------------------------------------------------------------------
| VALIDASI KUNJUNGAN
|--------------------------------------------------------------------------
*/

const nama =
    document.getElementById('nama');

const kelas =
    document.getElementById('kelas');

const tgl =
    document.getElementById('tanggal');

const perlu =
    document.getElementById('perlu');


function vvalid() {

    const a =
        nama.value.trim().length >= 3;

    const b =
        kelas.value.trim() !== '';

    const c =
        tgl.value !== '';

    const d =
        perlu.value !== '';


    document
        .getElementById('e-nama')
        .classList.toggle(
            'show',
            !a && nama.value !== ''
        );


    document
        .getElementById('e-kelas')
        .classList.toggle(
            'show',
            !b && kelas.value !== ''
        );


    document
        .getElementById('e-tanggal')
        .classList.toggle(
            'show',
            !c && tgl.value !== ''
        );


    document
        .getElementById('e-perlu')
        .classList.toggle(
            'show',
            !d && perlu.value !== ''
        );


    return a && b && c && d;
}


[
    nama,
    kelas,
    tgl,
    perlu
].forEach(el => {

    el.addEventListener(
        'input',
        vvalid
    );

    el.addEventListener(
        'change',
        vvalid
    );

});


/*
|--------------------------------------------------------------------------
| JALANKAN
|--------------------------------------------------------------------------
*/

render();

show(0);

</script>


</body>

</html>
```
