<?php

session_start();
require_once __DIR__ . '/koneksi.php';
global $koneksi;
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo json_encode([
        'success' => false,
        'message' => 'Silakan login terlebih dahulu.'
    ]);
    exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);
$bukuID = isset($_POST['buku_id'])
    ? (int)$_POST['buku_id']
    : 0;

if ($userID <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'User tidak ditemukan.'
    ]);
    exit;
}

if ($bukuID <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Buku tidak valid.'
    ]);
    exit;
}

try {

    /*
    |--------------------------------------------------------------------------
    | MULAI TRANSAKSI
    |--------------------------------------------------------------------------
    */

    mysqli_begin_transaction($koneksi);


    /*
    |--------------------------------------------------------------------------
    | 1. CEK BUKU DAN STOK
    |--------------------------------------------------------------------------
    */

    $sqlBuku = "
        SELECT BukuID, judul, stok
        FROM buku
        WHERE BukuID = ?
        LIMIT 1
        FOR UPDATE
    ";

    $stmtBuku = mysqli_prepare($koneksi, $sqlBuku);

    if (!$stmtBuku) {
        throw new Exception(
            'Gagal menyiapkan pengecekan buku: ' .
            mysqli_error($koneksi)
        );
    }

    mysqli_stmt_bind_param(
        $stmtBuku,
        'i',
        $bukuID
    );

    if (!mysqli_stmt_execute($stmtBuku)) {
        throw new Exception(
            'Gagal mengecek buku: ' .
            mysqli_stmt_error($stmtBuku)
        );
    }

    mysqli_stmt_store_result($stmtBuku);

    if (mysqli_stmt_num_rows($stmtBuku) <= 0) {

        mysqli_stmt_close($stmtBuku);

        throw new Exception(
            'Buku tidak ditemukan.'
        );
    }

    /*
     * Penting:
     * Variabel $stok didefinisikan terlebih dahulu.
     */
    $stok = 0;
    $judulBuku = '';

    mysqli_stmt_bind_result(
        $stmtBuku,
        $idBukuDB,
        $judulBuku,
        $stok
    );

    mysqli_stmt_fetch($stmtBuku);

    mysqli_stmt_close($stmtBuku);

    $stok = (int)$stok;


    /*
    |--------------------------------------------------------------------------
    | 2. CEK STOK
    |--------------------------------------------------------------------------
    */

    if ($stok <= 0) {

        mysqli_rollback($koneksi);

        echo json_encode([
            'success' => false,
            'message' => 'Maaf, stok buku sedang habis.'
        ]);

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | 3. CEK APAKAH USER SUDAH PUNYA PENGAJUAN
    |--------------------------------------------------------------------------
    |
    | pending  = sedang menunggu admin
    | dipinjam = sudah disetujui / sedang dipinjam
    |
    */

    $sqlCek = "
        SELECT
            PeminjamanID,
            status_peminjaman
        FROM peminjaman
        WHERE UserID = ?
          AND BukuID = ?
          AND status_peminjaman IN ('pending', 'dipinjam')
        LIMIT 1
        FOR UPDATE
    ";

    $stmtCek = mysqli_prepare(
        $koneksi,
        $sqlCek
    );

    if (!$stmtCek) {
        throw new Exception(
            'Gagal mengecek pengajuan sebelumnya: ' .
            mysqli_error($koneksi)
        );
    }

    mysqli_stmt_bind_param(
        $stmtCek,
        'ii',
        $userID,
        $bukuID
    );

    if (!mysqli_stmt_execute($stmtCek)) {
        throw new Exception(
            'Gagal mengecek peminjaman: ' .
            mysqli_stmt_error($stmtCek)
        );
    }

    mysqli_stmt_store_result($stmtCek);

    $peminjamanID = 0;
    $statusLama = '';

    mysqli_stmt_bind_result(
        $stmtCek,
        $peminjamanID,
        $statusLama
    );

    $adaPeminjaman = mysqli_stmt_fetch(
        $stmtCek
    );

    mysqli_stmt_close($stmtCek);


    /*
    |--------------------------------------------------------------------------
    | 4. JIKA SUDAH ADA PENGAJUAN
    |--------------------------------------------------------------------------
    */

    if ($adaPeminjaman) {

        mysqli_commit($koneksi);

        if ($statusLama === 'pending') {

            echo json_encode([
                'success' => true,
                'already' => true,
                'pending' => true,
                'message' =>
                    'Kamu sudah memiliki pengajuan yang sedang menunggu admin.'
            ]);

        } else {

            echo json_encode([
                'success' => false,
                'already' => true,
                'pending' => false,
                'message' =>
                    'Kamu masih memiliki peminjaman buku ini.'
            ]);
        }

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | 5. BUAT PENGAJUAN BARU
    |--------------------------------------------------------------------------
    */

    $tglPinjam = date('Y-m-d');

    /*
     * Jatuh tempo 7 hari setelah tanggal peminjaman.
     */
    $tglJatuhTempo = date(
        'Y-m-d',
        strtotime('+7 days')
    );

    $status = 'pending';


    $sqlInsert = "
        INSERT INTO peminjaman
        (
            UserID,
            BukuID,
            tgl_pinjam,
            tgl_jatuh_tempo,
            tgl_kembali,
            status_peminjaman
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            NULL,
            ?
        )
    ";

    $stmtInsert = mysqli_prepare(
        $koneksi,
        $sqlInsert
    );

    if (!$stmtInsert) {
        throw new Exception(
            'Gagal menyiapkan pengajuan: ' .
            mysqli_error($koneksi)
        );
    }

    mysqli_stmt_bind_param(
        $stmtInsert,
        'iisss',
        $userID,
        $bukuID,
        $tglPinjam,
        $tglJatuhTempo,
        $status
    );

    if (!mysqli_stmt_execute($stmtInsert)) {

        $errorInsert =
            mysqli_stmt_error($stmtInsert);

        mysqli_stmt_close($stmtInsert);

        throw new Exception(
            'Pengajuan gagal disimpan: ' .
            $errorInsert
        );
    }

    mysqli_stmt_close($stmtInsert);


    /*
    |--------------------------------------------------------------------------
    | 6. JANGAN KURANGI STOK DI SINI
    |--------------------------------------------------------------------------
    |
    | Karena status masih "pending".
    |
    | Stok baru sebaiknya diproses ketika admin menyetujui.
    |
    */


    /*
    |--------------------------------------------------------------------------
    | 7. SELESAIKAN TRANSAKSI
    |--------------------------------------------------------------------------
    */

    mysqli_commit($koneksi);


    /*
    |--------------------------------------------------------------------------
    | 8. RESPONSE KE JAVASCRIPT
    |--------------------------------------------------------------------------
    */

    echo json_encode([
        'success' => true,
        'already' => false,
        'pending' => true,
        'message' =>
            'Pengajuan berhasil dikirim. Silakan tunggu persetujuan admin.'
    ]);

} catch (Throwable $e) {

    /*
    |--------------------------------------------------------------------------
    | ROLLBACK JIKA TERJADI ERROR
    |--------------------------------------------------------------------------
    */

    mysqli_rollback($koneksi);

    error_log(
        'Error pengajuan peminjaman: ' .
        $e->getMessage()
    );

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

exit;
?>