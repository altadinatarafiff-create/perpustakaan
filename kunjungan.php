<?php

session_start();

require_once __DIR__ . '/koneksi.php';


/*
|--------------------------------------------------------------------------
| CEK LOGIN
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| DATA USER
|--------------------------------------------------------------------------
*/

$userID = (int)($_SESSION['UserID'] ?? 0);

$username = $_SESSION['username'] ?? 'Pengunjung';

$kelasUser = $_SESSION['kelas'] ?? '';


/*
|--------------------------------------------------------------------------
| PESAN
|--------------------------------------------------------------------------
*/

$pesanKunjungan = '';

$jenisPesan = '';


/*
|--------------------------------------------------------------------------
| FUNCTION AMAN
|--------------------------------------------------------------------------
*/

function aman($data)
{
    return htmlspecialchars(
        (string)($data ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


/*
|--------------------------------------------------------------------------
| NILAI FORM
|--------------------------------------------------------------------------
*/

$nilaiNama = $_POST['nama'] ?? $username;

$nilaiKelas = $_POST['kelas'] ?? $kelasUser;

$nilaiTanggal = $_POST['tanggal'] ?? '';

$nilaiKeperluan = $_POST['perlu'] ?? '';


/*
|--------------------------------------------------------------------------
| PROSES FORM
|--------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['kirim_kunjungan'])
) {

    $nama = trim($_POST['nama'] ?? '');

    $kelas = trim($_POST['kelas'] ?? '');

    $tanggal = trim($_POST['tanggal'] ?? '');

    $keperluan = trim($_POST['perlu'] ?? '');


    /*
    |--------------------------------------------------------------------------
    | VALIDASI
    |--------------------------------------------------------------------------
    */

    if ($userID <= 0) {

        $pesanKunjungan =
            'Sesi login tidak ditemukan. Silakan login kembali.';

        $jenisPesan = 'error';

    }

    elseif (mb_strlen($nama) < 3) {

        $pesanKunjungan =
            'Nama minimal 3 huruf.';

        $jenisPesan = 'error';

    }

    elseif ($kelas === '') {

        $pesanKunjungan =
            'Isi kelas terlebih dahulu.';

        $jenisPesan = 'error';

    }

    elseif ($tanggal === '') {

        $pesanKunjungan =
            'Pilih tanggal kunjungan.';

        $jenisPesan = 'error';

    }

    elseif ($tanggal < date('Y-m-d')) {

        $pesanKunjungan =
            'Tanggal kunjungan tidak boleh sebelum hari ini.';

        $jenisPesan = 'error';

    }

    elseif ($keperluan === '') {

        $pesanKunjungan =
            'Pilih keperluan terlebih dahulu.';

        $jenisPesan = 'error';

    }

    else {

        /*
        |--------------------------------------------------------------------------
        | CEK APAKAH USER SUDAH MENGAJUKAN KUNJUNGAN
        | PADA TANGGAL YANG SAMA
        |--------------------------------------------------------------------------
        */

        $cek = mysqli_prepare(
            $conn,
            "SELECT KunjunganID
             FROM kunjungan
             WHERE UserID = ?
             AND tgl_rencana = ?
             AND status IN ('Menunggu', 'Disetujui')
             LIMIT 1"
        );


        if ($cek) {

            mysqli_stmt_bind_param(
                $cek,
                "is",
                $userID,
                $tanggal
            );

            mysqli_stmt_execute($cek);

            mysqli_stmt_store_result($cek);


            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesanKunjungan =
                    'Kamu sudah memiliki pengajuan kunjungan pada tanggal tersebut.';

                $jenisPesan = 'error';

                mysqli_stmt_close($cek);

            }

            else {

                mysqli_stmt_close($cek);


                /*
                |--------------------------------------------------------------------------
                | SIMPAN KE DATABASE
                |--------------------------------------------------------------------------
                */

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO kunjungan
                    (
                        UserID,
                        nama,
                        kelas,
                        tgl_rencana,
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
                        'Menunggu'
                    )"
                );


                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "issss",
                        $userID,
                        $nama,
                        $kelas,
                        $tanggal,
                        $keperluan
                    );


                    if (mysqli_stmt_execute($stmt)) {

                        $pesanKunjungan =
                            'Pendaftaran kunjungan berhasil dikirim. Silakan tunggu persetujuan admin.';

                        $jenisPesan = 'success';

                        $nilaiTanggal = '';

                        $nilaiKeperluan = '';

                    }

                    else {

                        $pesanKunjungan =
                            'Pendaftaran kunjungan gagal disimpan.';

                        $jenisPesan = 'error';

                    }


                    mysqli_stmt_close($stmt);

                }

                else {

                    $pesanKunjungan =
                        'Gagal menyiapkan proses database.';

                    $jenisPesan = 'error';

                }

            }

        }

        else {

            $pesanKunjungan =
                'Gagal memeriksa data kunjungan.';

            $jenisPesan = 'error';

        }

    }

}

?>


<!DOCTYPE html>

<html lang="en">

<head>
<?php require __DIR__ . '/navbarkatalog.php'; ?>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Daftar Kunjungan</title>

   <link
    rel="stylesheet"
    href="style-skaju-murni.css?v=20261002-status"
>

</head>

<body>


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
                        value="<?= aman($nilaiNama); ?>"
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
                        value="<?= aman($nilaiKelas); ?>"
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
                        value="<?= aman($nilaiTanggal); ?>"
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

                        <option
                            value="Pinjam untuk tugas"
                            <?= $nilaiKeperluan === 'Pinjam untuk tugas' ? 'selected' : ''; ?>
                        >
                            Pinjam untuk tugas
                        </option>

                        <option
                            value="Sesi literasi 1 jam"
                            <?= $nilaiKeperluan === 'Sesi literasi 1 jam' ? 'selected' : ''; ?>
                        >
                            Sesi literasi 1 jam
                        </option>

                        <option
                            value="Bedah buku dengan pustakawan"
                            <?= $nilaiKeperluan === 'Bedah buku dengan pustakawan' ? 'selected' : ''; ?>
                        >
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


</body>

</html>