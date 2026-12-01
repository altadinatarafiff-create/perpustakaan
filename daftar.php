<?php

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/daftar.php');

$pesan = "";
$tipe_pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST["nama_lengkap"] ?? "");
    $nis = trim($_POST["nis"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $telepon = trim($_POST["telepon"] ?? "");
    $kelas = trim($_POST["kelas"] ?? "");
    $jurusan = trim($_POST["pilih_kelas"] ?? "");
    $password = $_POST["password"] ?? "";

    // Simpan nomor dalam format 08... agar seragam di halaman admin.
    $teleponBersih = preg_replace('/[^0-9+]/', '', $telepon);
    if (strpos($teleponBersih, '+62') === 0) {
        $teleponSimpan = '0' . substr($teleponBersih, 3);
    } elseif (strpos($teleponBersih, '62') === 0) {
        $teleponSimpan = '0' . substr($teleponBersih, 2);
    } else {
        $teleponSimpan = $teleponBersih;
    }

    if (
        empty($nama) ||
        empty($nis) ||
        empty($email) ||
        empty($telepon) ||
        empty($kelas) ||
        empty($jurusan) ||
        empty($password)
    ) {

        $pesan = "Semua kolom wajib diisi.";
        $tipe_pesan = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $pesan = "Format email tidak valid.";
        $tipe_pesan = "error";

    } elseif (!preg_match('/^(?:\+62|62|0)8[0-9]{7,12}$/', $teleponBersih)) {

        $pesan = "Nomor telepon tidak valid. Contoh: 0812 3456 7890.";
        $tipe_pesan = "error";

    } elseif (strlen($password) < 6) {

        $pesan = "Password minimal 6 karakter.";
        $tipe_pesan = "error";

    } else {

        $cek = $conn->prepare(
            "SELECT UserID FROM user WHERE nis = ? OR email = ? LIMIT 1"
        );

        $cek->bind_param("ss", $nis, $email);
        $cek->execute();

        $hasil = $cek->get_result();

        if ($hasil->num_rows > 0) {

            $pesan = "NIS atau email tersebut sudah terdaftar.";
            $tipe_pesan = "error";

        } else {

            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $role = "siswa";
            // Pendaftar baru wajib menunggu persetujuan (ACC) admin.
            // Nilai 'pending' ditangani di login.php dan admin-anggota.php.
            $status = "pending";
            $kelas_lengkap = $kelas . " - " . $jurusan;

            $sql = "INSERT INTO user
                (nama, nis, email, telepon, telepon_terverifikasi, password, role, kelas, status)
                VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "ssssssss",
                $nama,
                $nis,
                $email,
                $teleponSimpan,
                $password_hash,
                $role,
                $kelas_lengkap,
                $status
            );

            if ($stmt->execute()) {

                // Kirim notifikasi ke admin perpustakaan (arahkan ke halaman ACC anggota)
                kirimNotifAdmin(
                    $conn,
                    "Pendaftaran Anggota Baru",
                    "Siswa baru bernama " . $nama . " (" . $kelas_lengkap . ") mendaftar dan menunggu verifikasi.",
                    "peringatan",
                    "/perpustakaan/admin-anggota.php"
                );

                $pesan = "Pendaftaran berhasil dikirim. Akun Anda sedang menunggu persetujuan admin sebelum bisa masuk.";
                $tipe_pesan = "success";

            } else {

                $pesan = "Pendaftaran gagal: " . $stmt->error;
                $tipe_pesan = "error";
            }

            $stmt->close();
        }

        $cek->close();
    }
}

?>

<!DOCTYPE html>

<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Daftar Anggota | Perpustakaan Skaju</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>

<style>

/* ==================================================
   RESET
   ================================================== */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    min-height: 100vh;
    font-family: 'Inter', sans-serif;
    color: #17233C;
    overflow-x: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;

    background:
        radial-gradient(
            circle at 5% 10%,
            rgba(147, 197, 253, .16),
            transparent 25%
        ),
        radial-gradient(
            circle at 95% 90%,
            rgba(191, 219, 254, .18),
            transparent 28%
        ),
        linear-gradient(
            135deg,
            #F8FBFF 0%,
            #EFF6FF 50%,
            #FFFFFF 100%
        );
}


/* ==================================================
   BACKGROUND
   ================================================== */

.bg-light {
    position: fixed;
    border-radius: 50%;
    pointer-events: none;
    filter: blur(2px);
    animation: bgFloat 10s ease-in-out infinite;
}

.bg-light.one {
    width: 240px;
    height: 240px;
    left: -90px;
    top: 10%;

    background:
        radial-gradient(
            circle,
            rgba(147, 197, 253, .20),
            transparent 70%
        );
}

.bg-light.two {
    width: 300px;
    height: 300px;
    right: -100px;
    bottom: 0;

    background:
        radial-gradient(
            circle,
            rgba(96, 165, 250, .15),
            transparent 70%
        );

    animation-delay: -4s;
}

@keyframes bgFloat {
    0%, 100% {
        transform: translate(0, 0);
    }

    50% {
        transform: translate(20px, -20px);
    }
}


/* ==================================================
   PAGE
   ================================================== */

.page {
    position: relative;
    width: 1080px;
    max-width: 100%;
    z-index: 5;
}


/* ==================================================
   MAIN CARD
   ================================================== */

.main-card {
    position: relative;
    width: 100%;
    min-height: 680px;

    background: rgba(255, 255, 255, .90);
    border: 1px solid rgba(255, 255, 255, .95);
    border-radius: 26px;
    overflow: hidden;

    box-shadow:
        0 30px 80px rgba(23, 35, 60, .13),
        0 10px 30px rgba(96, 165, 250, .07);

    backdrop-filter: blur(20px);
    display: flex;

    animation: cardEntrance .8s cubic-bezier(.22, 1, .36, 1);
}

@keyframes cardEntrance {
    from {
        opacity: 0;
        transform: translateY(25px) scale(.975);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}


/* ==================================================
   TOP LINE
   ================================================== */

.top-line {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    height: 3px;
    z-index: 50;

    background:
        linear-gradient(
            90deg,
            #93C5FD,
            #DBEAFE,
            #60A5FA,
            #BFDBFE,
            #93C5FD
        );

    background-size: 250% 100%;
    animation: movingLine 5s linear infinite;
}

@keyframes movingLine {
    from {
        background-position: 0 0;
    }

    to {
        background-position: 250% 0;
    }
}


/* ==================================================
   LEFT
   ================================================== */

.left {
    width: 55%;
    padding: 28px 48px 24px 54px;

    display: flex;
    flex-direction: column;
    justify-content: space-between;

    position: relative;
    z-index: 20;
}


/* ==================================================
   NAVBAR
   ================================================== */

.nav {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.brand {
    display: flex;
    align-items: center;
    gap: 10px;

    text-decoration: none;
    color: #17233C;
}

.brand-icon {
    width: 37px;
    height: 37px;
    border-radius: 11px;

    display: flex;
    align-items: center;
    justify-content: center;

    color: #FFFFFF;

    font-family: 'Plus Jakarta Sans', sans-serif;
    font-weight: 800;
    font-size: 14px;

    background:
        linear-gradient(
            135deg,
            #60A5FA,
            #3B82F6,
            #2563EB
        );

    box-shadow:
        0 8px 20px rgba(59, 130, 246, .25);
}

.brand-name {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px;
    font-weight: 800;
    color: #17233C;
}

.brand-sub {
    display: block;
    color: #94A3B8;
    font-size: 7px;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-top: 2px;
}

.nav-links {
    display: flex;
    gap: 22px;
}

.nav-links a {
    color: #929FB0;
    text-decoration: none;
    font-size: 10px;
    font-weight: 600;
    transition: .2s;
}

.nav-links a:hover,
.nav-links .active {
    color: #2563EB;
}

@media (max-width: 639px) {
    .nav-links {
        gap: 12px;
    }

    .nav-links a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 44px;
        min-width: 56px;
        padding: 0 8px;
    }
}


/* ==================================================
   FORM CONTENT
   ================================================== */

.form-content {
    width: 100%;
    max-width: 475px;
    margin-top: 5px;
}


/* ==================================================
   EYEBROW
   ================================================== */

.eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 7px;

    padding: 6px 10px;
    border-radius: 50px;

    background: rgba(147, 197, 253, .15);
    border: 1px solid rgba(96, 165, 250, .25);

    color: #1E40AF;
    font-size: 8px;
    font-weight: 800;
    letter-spacing: 1px;
    margin-bottom: 11px;
}

.eyebrow-dot {
    width: 5px;
    height: 5px;
    border-radius: 50%;

    background: #3B82F6;

    box-shadow:
        0 0 10px rgba(59, 130, 246, .55);

    animation: dotPulse 2s infinite;
}

@keyframes dotPulse {
    0%, 100% {
        transform: scale(1);
    }

    50% {
        transform: scale(.6);
    }
}


/* ==================================================
   TITLE
   ================================================== */

h1 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 34px;
    line-height: 1.12;
    letter-spacing: -1.7px;
    font-weight: 800;
    color: #17233C;
    margin-bottom: 9px;
}

h1 span {
    color: #3B82F6;
}


/* ==================================================
   DESCRIPTION
   ================================================== */

.description {
    color: #68798F;
    font-size: 10px;
    line-height: 1.65;
    max-width: 410px;
    margin-bottom: 7px;
}


/* ==================================================
   LOGIN TEXT
   ================================================== */

.login-text {
    font-size: 10px;
    color: #929FB0;
    margin-bottom: 17px;
}

.login-text a {
    color: #2563EB;
    font-weight: 700;
    text-decoration: none;
}

@media (max-width: 639px) {
    .login-text a {
        display: inline-flex;
        align-items: center;
        min-height: 44px;
        padding: 0 2px;
    }
}


/* ==================================================
   ALERT
   ================================================== */

.alert {
    padding: 9px 11px;
    border-radius: 9px;
    margin-bottom: 12px;
    font-size: 9px;
    font-weight: 600;
}

.alert.success {
    color: #166534;
    background: #F0FDF4;
    border: 1px solid #BBF7D0;
}

.alert.error {
    color: #991B1B;
    background: #FEF2F2;
    border: 1px solid #FECACA;
}


/* ==================================================
   FORM
   ================================================== */

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 11px;
}

.field {
    margin-bottom: 10px;
}

label {
    display: block;
    color: #17233C;
    font-size: 9px;
    font-weight: 700;
    margin-bottom: 5px;
}


/* ==================================================
   INPUT
   ================================================== */

input,
select {
    width: 100%;
    height: 39px;
    padding: 0 11px;

    border: 1px solid #DCE6F2;
    border-radius: 9px;
    outline: none;

    background: #F8FBFF;
    color: #17233C;

    font-family: 'Inter', sans-serif;
    font-size: 10px;
    transition: .25s;
}

input::placeholder {
    color: #A7B4C5;
}

input:hover,
select:hover {
    background: #FFFFFF;
    border-color: #BFDBFE;
}

input:focus,
select:focus {
    background: #FFFFFF;
    border-color: #60A5FA;

    box-shadow:
        0 0 0 3px rgba(96, 165, 250, .13);

    transform: translateY(-1px);
}


/* ==================================================
   PASSWORD
   ================================================== */

.password-box {
    position: relative;
}

.password-box input {
    padding-right: 42px;
}

.password-toggle {
    position: absolute;
    right: 11px;
    top: 50%;
    transform: translateY(-50%);

    border: none;
    background: none;
    color: #7C8DA3;
    cursor: pointer;

    display: flex;
    align-items: center;
    justify-content: center;

    padding: 2px;
    transition: color .2s;
}

.password-toggle:hover {
    color: #2563EB;
}

.password-toggle svg {
    width: 16px;
    height: 16px;
}

.password-info {
    font-size: 7px;
    color: #94A3B8;
    margin-top: 4px;
}


/* ==================================================
   BUTTON
   ================================================== */

.actions {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-top: 13px;
}

.btn {
    height: 40px;
    border: none;
    border-radius: 9px;

    font-family: 'Inter', sans-serif;
    font-size: 9px;
    font-weight: 700;

    cursor: pointer;
    transition: .25s;
}


/* BUTTON CLEAR */

.clear {
    width: 90px;
    background: #EFF4FA;
    color: #243B5A;
}

.clear:hover {
    background: #17233C;
    color: #FFFFFF;
    transform: translateY(-2px);
}


/* BUTTON SUBMIT */

.submit {
    width: auto;
    min-width: 155px;
    padding: 0 22px;

    color: #FFFFFF;

    background:
        linear-gradient(
            110deg,
            #3B82F6,
            #60A5FA,
            #2563EB,
            #3B82F6
        );

    background-size: 200% 100%;

    box-shadow:
        0 9px 20px rgba(59, 130, 246, .22);

    animation: buttonMove 5s linear infinite;

    position: relative;
    overflow: hidden;
    white-space: nowrap;
}

@keyframes buttonMove {
    0% {
        background-position: 0;
    }

    50% {
        background-position: 100%;
    }

    100% {
        background-position: 0;
    }
}

.submit::after {
    content: "";
    position: absolute;
    top: 0;
    left: -100%;
    width: 60%;
    height: 100%;

    background:
        linear-gradient(
            90deg,
            transparent,
            rgba(255,255,255,.30),
            transparent
        );

    transform: skewX(-20deg);
    animation: shine 3.5s infinite;
}

@keyframes shine {
    0% {
        left: -100%;
    }

    45%, 100% {
        left: 140%;
    }
}

.submit:hover {
    transform: translateY(-2px);

    box-shadow:
        0 13px 27px rgba(59, 130, 246, .30);
}


/* ==================================================
   FOOTER
   ================================================== */

.footer {
    font-size: 7px;
    color: #A7B4C5;
}


/* ==================================================
   LIBRARY
   ================================================== */

.library {
    position: absolute;
    right: 0;
    top: 0;
    width: 47%;
    height: 100%;
    overflow: hidden;

    background:
        linear-gradient(
            145deg,
            #DBEAFE 0%,
            #93C5FD 52%,
            #60A5FA 100%
        );
}


/* ==================================================
   LIBRARY GLOW
   ================================================== */

.library-glow {
    position: absolute;
    width: 420px;
    height: 420px;
    right: -130px;
    top: -110px;
    border-radius: 50%;

    background:
        radial-gradient(
            circle,
            rgba(255,255,255,.38),
            transparent 68%
        );

    animation: glowFloat 8s ease-in-out infinite;
}

@keyframes glowFloat {
    0%, 100% {
        transform: translate(0,0);
    }

    50% {
        transform: translate(-25px,20px);
    }
}


/* ==================================================
   CURVE
   ================================================== */

.library-curve {
    position: absolute;
    left: -130px;
    top: -5%;
    width: 220px;
    height: 110%;

    background: #FFFFFF;
    border-radius: 50%;
    transform: rotate(8deg);
    z-index: 5;
}


/* ==================================================
   LIBRARY CONTENT
   ================================================== */

.library-content {
    position: absolute;
    z-index: 15;
    right: 38px;
    top: 42px;
    width: 270px;
    color: #17233C;
}

.library-small {
    font-size: 8px;
    letter-spacing: 2px;
    font-weight: 700;
    opacity: .65;
    text-transform: uppercase;
    margin-bottom: 7px;
}

.library-title {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 25px;
    line-height: 1.2;
    letter-spacing: -1px;
    font-weight: 800;
    margin-bottom: 7px;
    color: #17233C;
}

.library-desc {
    font-size: 9px;
    line-height: 1.6;
    color: rgba(23,35,60,.68);
    width: 235px;
}


/* ==================================================
   BOOKSHELF
   ================================================== */

.bookshelf {
    position: absolute;
    z-index: 12;
    right: 32px;
    bottom: 45px;
    width: 300px;
    height: 260px;
}

.shelf {
    position: absolute;
    right: 0;
    bottom: 0;
    width: 295px;
    height: 8px;
    border-radius: 5px;

    background: #243B5A;

    box-shadow:
        0 7px 20px rgba(23,35,60,.18);
}

.shelf.second {
    bottom: 82px;
}

.shelf.third {
    bottom: 164px;
}


/* ==================================================
   BOOK
   ================================================== */

.book {
    position: absolute;
    bottom: 8px;
    width: 28px;
    border-radius: 4px 4px 2px 2px;

    box-shadow:
        4px 5px 12px rgba(23,35,60,.15);

    transition: transform .3s ease;
}

.book:hover {
    transform: translateY(-8px);
}

.book::after {
    content: "";
    position: absolute;
    left: 5px;
    top: 12px;
    width: 3px;
    height: 35%;
    border-radius: 3px;

    background: rgba(23,35,60,.20);
}


/* ==================================================
   WARNA BUKU
   ================================================== */

.book1 {
    right: 250px;
    height: 70px;
    background: #243B5A;
    transform: rotate(-3deg);
}

.book2 {
    right: 222px;
    height: 84px;
    background: #FFFFFF;
    transform: rotate(2deg);
}

.book3 {
    right: 193px;
    height: 64px;
    background: #BFDBFE;
    transform: rotate(-1deg);
}

.book4 {
    right: 164px;
    height: 91px;
    background: #334E73;
    transform: rotate(3deg);
}

.book5 {
    right: 134px;
    height: 73px;
    background: #FFFFFF;
    transform: rotate(-2deg);
}

.book6 {
    right: 105px;
    height: 87px;
    background: #DBEAFE;
    transform: rotate(2deg);
}

.book7 {
    right: 76px;
    height: 67px;
    background: #17233C;
    transform: rotate(-2deg);
}

.book8 {
    right: 246px;
    bottom: 90px;
    height: 65px;
    background: #EFF6FF;
    transform: rotate(2deg);
}

.book9 {
    right: 216px;
    bottom: 90px;
    height: 78px;
    background: #BFDBFE;
    transform: rotate(-2deg);
}

.book10 {
    right: 184px;
    bottom: 90px;
    height: 60px;
    background: #FFFFFF;
    transform: rotate(1deg);
}

.book11 {
    right: 154px;
    bottom: 90px;
    height: 82px;
    background: #DBEAFE;
    transform: rotate(-3deg);
}

.book12 {
    right: 123px;
    bottom: 90px;
    height: 69px;
    background: #334E73;
    transform: rotate(2deg);
}


/* ==================================================
   BOOK CARD
   ================================================== */

.book-card {
    position: absolute;
    right: 47px;
    top: 205px;
    z-index: 20;
    width: 205px;
    padding: 14px;

    border: 1px solid rgba(255,255,255,.45);
    border-radius: 14px;
    background: rgba(255,255,255,.35);

    backdrop-filter: blur(16px);

    box-shadow:
        0 20px 40px rgba(23,35,60,.13);

    animation: cardFloat 5s ease-in-out infinite;
}

@keyframes cardFloat {
    0%, 100% {
        transform: translateY(0);
    }

    50% {
        transform: translateY(-7px);
    }
}

.book-card-top {
    display: flex;
    align-items: center;
    gap: 11px;
}


/* ==================================================
   MINI BOOK
   ================================================== */

.mini-book {
    width: 31px;
    height: 40px;
    border-radius: 4px;

    background:
        linear-gradient(
            135deg,
            #17233C,
            #334E73
        );

    box-shadow:
        3px 5px 10px rgba(23,35,60,.18);

    position: relative;
}

.mini-book::before {
    content: "";
    position: absolute;
    left: 6px;
    top: 8px;
    width: 3px;
    height: 23px;
    border-radius: 3px;
    background: #93C5FD;
}


/* ==================================================
   BOOK CARD TEXT
   ================================================== */

.book-card-label {
    color: rgba(23,35,60,.60);
    font-size: 7px;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 4px;
}

.book-card-title {
    color: #17233C;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 10px;
    font-weight: 700;
    line-height: 1.35;
}

.book-card-bottom {
    margin-top: 10px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    color: rgba(23,35,60,.55);
    font-size: 7px;
}

.available {
    display: flex;
    align-items: center;
    gap: 5px;
}

.available-dot {
    width: 5px;
    height: 5px;
    border-radius: 50%;

    background: #2563EB;

    box-shadow:
        0 0 8px rgba(37,99,235,.35);
}


/* ==================================================
   FLOATING BOOK
   ================================================== */

.floating-book {
    position: absolute;
    right: 335px;
    top: 120px;
    width: 42px;
    height: 52px;
    border-radius: 5px;

    background:
        linear-gradient(
            135deg,
            rgba(255,255,255,.98),
            rgba(219,234,254,.92)
        );

    box-shadow:
        5px 10px 20px rgba(23,35,60,.12);

    z-index: 13;
    transform: rotate(-12deg);

    animation: littleBook 4s ease-in-out infinite;
}

.floating-book::before {
    content: "";
    position: absolute;
    left: 8px;
    top: 8px;
    width: 4px;
    height: 35px;
    border-radius: 3px;
    background: #334E73;
}

@keyframes littleBook {
    0%, 100% {
        transform: rotate(-12deg) translateY(0);
    }

    50% {
        transform: rotate(-8deg) translateY(-9px);
    }
}


/* ==================================================
   DOTS
   ================================================== */

.dot {
    position: absolute;
    z-index: 8;
    width: 4px;
    height: 4px;
    border-radius: 50%;

    background: rgba(37,99,235,.45);

    animation: dotFloat 6s ease-in-out infinite;
}

.dot.one {
    right: 70px;
    top: 95px;
}

.dot.two {
    right: 320px;
    top: 280px;
    animation-delay: -2s;
}

.dot.three {
    right: 90px;
    bottom: 250px;
    animation-delay: -4s;
}

@keyframes dotFloat {
    0%, 100% {
        transform: translateY(0);
        opacity: .4;
    }

    50% {
        transform: translateY(-14px);
        opacity: 1;
    }
}


/* ==================================================
   RESPONSIVE
   ================================================== */

@media (max-width: 900px) {
    .left {
        padding-left: 38px;
        padding-right: 35px;
    }

    .library {
        width: 44%;
    }

    .library-content {
        right: 25px;
        width: 230px;
    }

    .bookshelf {
        right: 20px;
        transform: scale(.85);
        transform-origin: bottom right;
    }

    .book-card {
        right: 25px;
        transform: scale(.85);
        transform-origin: top right;
    }
}

@media (max-width: 720px) {
    body {
        padding: 12px;
    }

    .main-card {
        min-height: 750px;
    }

    .left {
        width: 100%;
        padding: 25px 24px;
    }

    .library {
        width: 100%;
        height: 180px;
        top: auto;
        bottom: 0;
        opacity: .17;
    }

    .library-curve {
        display: none;
    }

    .library-content,
    .book-card,
    .bookshelf,
    .floating-book,
    .dot {
        display: none;
    }

    .form-content {
        max-width: none;
        margin-top: 30px;
    }
}

@media (max-width: 480px) {
    .main-card {
        border-radius: 20px;
    }

    .left {
        padding: 21px 17px;
    }

    .brand-sub {
        display: none;
    }

    .nav-links {
        gap: 14px;
    }

    h1 {
        font-size: 29px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .actions {
        flex-direction: column;
    }

    .clear,
    .submit {
        width: 100%;
    }
}

@media (max-width: 639px) {
    .password-toggle {
        width: 44px;
        height: 44px;
    }

    .back-btn {
        min-width: 44px;
        min-height: 44px;
    }

    select {
        min-height: 44px;
    }

    /* Cegah iOS memperbesar halaman saat input difokuskan. */
    input,
    select {
        height: 44px;
        font-size: 16px;
    }
}

</style>

</head>

<body>

<div class="bg-light one"></div>

<div class="bg-light two"></div>

<main class="page">

<div class="main-card">

<div class="top-line"></div>

<section class="left">

<?php

// Navbar guest varian auth (logo gambar dipertahankan).

$guest_variant = 'auth';

$auth_page = 'daftar';

$home_url = 'Landing.php';

require __DIR__ . '/navbar-guest.php';

?>

<div class="form-content">

<div class="eyebrow">

    <span class="eyebrow-dot"></span>

    ANGGOTA PERPUSTAKAAN SKAJU

</div>

<h1>
    Mulai perjalanan<br>
    membaca<span>.</span>
</h1>

<p class="description">

    Daftarkan dirimu untuk menikmati layanan perpustakaan digital SMK Negeri 7 Batam. Setelah mendaftar, akunmu akan menunggu persetujuan admin sebelum bisa dipakai masuk.

</p>

<div class="login-text">

    Sudah punya akun?

    <a href="login.php">Masuk sekarang</a>

</div>

<?php if (!empty($pesan)): ?>

    <div class="alert <?php echo $tipe_pesan; ?>">

        <?php echo htmlspecialchars($pesan); ?>

    </div>

<?php endif; ?>

<form action="" method="POST" autocomplete="off">

<div class="form-grid">

    <div class="field">

        <label>Nama Lengkap</label>

        <input
            type="text"
            name="nama_lengkap"
            placeholder="Nama lengkap"
            value="<?php echo htmlspecialchars($_POST["nama_lengkap"] ?? ""); ?>"
            required
        >

    </div>

    <div class="field">

        <label>NIS</label>

        <input
            type="number"
            name="nis"
            placeholder="Nomor induk siswa"
            value="<?php echo htmlspecialchars($_POST["nis"] ?? ""); ?>"
            required
        >

    </div>

</div>


<div class="field">

    <label>Email</label>

    <input
        type="email"
        name="email"
        placeholder="Contoh: nama@gmail.com"
        value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>"
        required
    >

</div>


<div class="field">

    <label>No. Telepon</label>

    <input
        type="tel"
        name="telepon"
        placeholder="Contoh: 0812 3456 7890"
        value="<?php echo htmlspecialchars($_POST["telepon"] ?? ""); ?>"
        inputmode="tel"
        autocomplete="off"
        maxlength="20"
        required
    >

    <div class="password-info">

        Hanya admin perpustakaan yang bisa melihat nomor ini. Nomor dikonfirmasi pustakawan sebelum kamu bisa meminjam buku.

    </div>

</div>


<div class="form-grid">

    <div class="field">

        <label>Tingkat Kelas</label>

        <select name="kelas" required>

            <option value="">Pilih tingkat</option>

            <option
                value="X"
                <?php echo (($_POST["kelas"] ?? "") === "X") ? "selected" : ""; ?>
            >
                X
            </option>

            <option
                value="XI"
                <?php echo (($_POST["kelas"] ?? "") === "XI") ? "selected" : ""; ?>
            >
                XI
            </option>

            <option
                value="XII"
                <?php echo (($_POST["kelas"] ?? "") === "XII") ? "selected" : ""; ?>
            >
                XII
            </option>

        </select>

    </div>


    <div class="field">

        <label>Kelas / Jurusan</label>

        <input
            type="text"
            name="pilih_kelas"
            placeholder="Contoh: RPL 1"
            value="<?php echo htmlspecialchars($_POST["pilih_kelas"] ?? ""); ?>"
            required
        >

    </div>

</div>


<div class="field">

    <label>Password</label>

    <div class="password-box">

        <input
            type="password"
            name="password"
            id="password"
            placeholder="Minimal 6 karakter"
            minlength="6"
            required
        >

        <button
            type="button"
            class="password-toggle"
            onclick="togglePassword()"
            id="passwordToggle"
            aria-label="Tampilkan password"
        >
            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <!-- Bawaan saat password tertutup: Mata dicoret / bersilang -->
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
            </svg>
        </button>

    </div>

    <div class="password-info">

        Minimal 6 karakter untuk keamanan akun.

    </div>

</div>


<div class="actions">

    <button
        type="reset"
        class="btn clear"
    >
        Bersihkan
    </button>

    <button
        type="submit"
        class="btn submit"
    >
        Daftar sebagai anggota
    </button>

</div>

</form>

</div>


<div class="footer">

    © 2026 Perpustakaan Skaju · Sistem Perpustakaan Digital

</div>

</section>


<section class="library">

<div class="library-glow"></div>

<div class="library-curve"></div>

<div class="dot one"></div>

<div class="dot two"></div>

<div class="dot three"></div>

<div class="floating-book"></div>


<div class="library-content">

    <div class="library-small">
        PERPUSTAKAAN SKAJU
    </div>

    <div class="library-title">
        Ruang untuk<br>
        menemukan cerita.
    </div>

    <div class="library-desc">

        Temukan buku, tambah wawasan, dan jadikan membaca bagian dari perjalananmu.

    </div>

</div>


<div class="book-card">

    <div class="book-card-top">

        <div class="mini-book"></div>

        <div>

            <div class="book-card-label">
                KOLEKSI HARI INI
            </div>

            <div class="book-card-title">
                Temukan buku favoritmu
            </div>

        </div>

    </div>


    <div class="book-card-bottom">

        <div class="available">

            <span class="available-dot"></span>

            Koleksi tersedia

        </div>

        <span>
            SKAJU LIBRARY
        </span>

    </div>

</div>


<div class="bookshelf">

    <div class="book book1"></div>

    <div class="book book2"></div>

    <div class="book book3"></div>

    <div class="book book4"></div>

    <div class="book book5"></div>

    <div class="book book6"></div>

    <div class="book book7"></div>

    <div class="book book8"></div>

    <div class="book book9"></div>

    <div class="book book10"></div>

    <div class="book book11"></div>

    <div class="book book12"></div>

    <div class="shelf"></div>

    <div class="shelf second"></div>

    <div class="shelf third"></div>

</div>

</section>

</div>

</main>


<script>

function togglePassword() {

    const password = document.getElementById("password");

    const icon = document.getElementById("eyeIcon");

    const toggleBtn = document.getElementById("passwordToggle");

    if (password.type === "password") {

        // Password ditampilkan menjadi teks -> ganti ke ikon mata terbuka
        password.type = "text";

        toggleBtn.setAttribute("aria-label", "Sembunyikan password");

        icon.innerHTML = `
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
        `;

    } else {

        // Password disembunyikan -> ganti kembali ke ikon mata dicoret
        password.type = "password";

        toggleBtn.setAttribute("aria-label", "Tampilkan password");

        icon.innerHTML = `
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
        `;

    }

}

</script>

</body>

</html>