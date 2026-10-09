<?php
session_start();
require_once __DIR__ . '/koneksi.php';

$pesan = '';

if (isset($_POST['login'])) {
    $nama = trim($_POST['nama']);
    $password =$_POST['password'];
    global $conn;
    $stmt = mysqli_prepare($conn, "SELECT * FROM user WHERE nama = ? AND status = 'aktif'");
    mysqli_stmt_bind_param($stmt, "s", $nama);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);$loginBerhasil = false;

    while ($data = mysqli_fetch_assoc($hasil)) {
        $passwordDB =$data['password'];

        if (password_verify($password, $passwordDB)) {$loginBerhasil = true;
        } elseif (hash_equals($passwordDB, $password)) {$loginBerhasil = true;

            $passwordBaru = password_hash($password, PASSWORD_DEFAULT);

            $update = mysqli_prepare($conn, "UPDATE user SET password = ? WHERE UserID = ?");
            mysqli_stmt_bind_param($update, "si", $passwordBaru,$data['UserID']);
            mysqli_stmt_execute($update);
        }

        if ($loginBerhasil) {$_SESSION['UserID'] = $data['UserID'];$_SESSION['username'] = $data['nama'];$_SESSION['level'] = $data['role'];$_SESSION['kelas'] = $data['kelas'];$_SESSION['login'] = true;

            break;
        }
    }

    if ($loginBerhasil) {
        header("Location: index.php");
        exit;
    } else {
        $pesan = "Nama atau password salah.";
    }
}
?>  
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | Perpustakaan Skaju</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    :root {
        --yellow: #FFD600;
        --yellow-light: #FFF4A3;
        --yellow-soft: #FFFBE5;

        --navy: #17233C;
        --navy-light: #263653;

        --white: #FFFFFF;
        --off-white: #FAFAF7;

        --text: #17233C;
        --muted: #7C8491;
        --border: #E7E8E5;
    }

    body {
        min-height: 100vh;
        font-family: 'Inter', sans-serif;
        color: var(--text);

        display: flex;
        align-items: center;
        justify-content: center;

        padding: 24px;

        background:
            radial-gradient(
                circle at 5% 10%,
                rgba(255, 214, 0, .32),
                transparent 25%
            ),
            radial-gradient(
                circle at 95% 90%,
                rgba(255, 214, 0, .20),
                transparent 28%
            ),
            linear-gradient(
                135deg,
                #FFFDF1 0%,
                #FFF9D9 45%,
                #FFFFFF 100%
            );
    }

    .page {
        width: 1080px;
        max-width: 100%;
    }

    .main-card {
        position: relative;

        width: 100%;
        min-height: 640px;

        display: flex;

        background: var(--white);

        border: 1px solid rgba(23, 35, 60, .08);
        border-radius: 28px;

        overflow: hidden;

        box-shadow:
            0 30px 80px rgba(23, 35, 60, .12),
            0 10px 30px rgba(255, 214, 0, .10);
    }

    /* ==================================================
       TOP ACCENT
       ================================================== */

    .top-line {
        position: absolute;

        top: 0;
        left: 0;

        width: 100%;
        height: 5px;

        background: var(--yellow);

        z-index: 30;
    }


    /* ==================================================
       LEFT — YELLOW LIBRARY
       ================================================== */

    .library {
        width: 43%;
        min-height: 640px;

        position: relative;
        overflow: hidden;

        background:
            radial-gradient(
                circle at 20% 15%,
                rgba(255,255,255,.48),
                transparent 26%
            ),
            linear-gradient(
                145deg,
                #FFE83B 0%,
                #FFD600 52%,
                #FFC928 100%
            );

        z-index: 1;
    }

    /* dekorasi lingkaran */

    .library::before {
        content: "";

        position: absolute;

        width: 280px;
        height: 280px;

        right: -120px;
        top: -100px;

        border-radius: 50%;

        background: rgba(255,255,255,.18);
    }

    .library::after {
        content: "";

        position: absolute;

        width: 190px;
        height: 190px;

        left: -90px;
        bottom: -90px;

        border-radius: 50%;

        background: rgba(23,35,60,.06);
    }

    .library-glow {
        position: absolute;

        width: 420px;
        height: 420px;

        left: -150px;
        top: -150px;

        border-radius: 50%;

        background:
            radial-gradient(
                circle,
                rgba(255,255,255,.28),
                transparent 68%
            );
    }

    .library-content {
        position: absolute;

        top: 55px;
        left: 40px;
        right: 25px;

        z-index: 5;

        color: var(--navy);
    }

    .library-small {
        font-size: 10px;

        letter-spacing: 2px;

        font-weight: 800;

        color: var(--navy);

        margin-bottom: 12px;
    }

    .library-title {
        font-family: 'Plus Jakarta Sans', sans-serif;

        font-size: 31px;
        line-height: 1.2;

        letter-spacing: -1.3px;

        font-weight: 800;

        color: var(--navy);

        margin-bottom: 12px;

        max-width: 310px;
    }

    .library-desc {
        font-size: 12px;
        line-height: 1.7;

        color: rgba(23,35,60,.68);

        max-width: 280px;
    }


    /* ==================================================
       FLOATING BOOK CARD
       ================================================== */

    .book-card {
        position: absolute;

        left: 35px;
        top: 245px;

        z-index: 6;

        width: 250px;

        padding: 16px;

        border: 1px solid rgba(255,255,255,.45);

        border-radius: 16px;

        background: rgba(255,255,255,.45);

        backdrop-filter: blur(18px);

        box-shadow:
            0 18px 40px rgba(23,35,60,.13);

        animation: melayang 5s ease-in-out infinite;
    }

    @keyframes melayang {
        50% {
            transform: translateY(-8px);
        }
    }

    .book-card-top {
        display: flex;

        align-items: center;

        gap: 12px;
    }

    .mini-book {
        width: 38px;
        height: 48px;

        border-radius: 5px;

        background: var(--navy);

        position: relative;

        box-shadow:
            0 7px 18px rgba(23,35,60,.18);
    }

    .mini-book::before {
        content: "";

        position: absolute;

        left: 7px;
        top: 8px;

        width: 3px;
        height: 30px;

        background: var(--yellow);

        border-radius: 3px;
    }

    .book-card-label {
        color: var(--navy);

        font-size: 8px;

        letter-spacing: 1px;

        margin-bottom: 5px;

        font-weight: 800;
    }

    .book-card-title {
        color: var(--navy);

        font-family: 'Plus Jakarta Sans', sans-serif;

        font-size: 12px;

        font-weight: 800;
    }

    .book-card-bottom {
        margin-top: 13px;

        display: flex;

        justify-content: space-between;

        color: rgba(23,35,60,.55);

        font-size: 9px;
    }

    .available {
        display: flex;

        align-items: center;

        gap: 6px;
    }

    .available-dot {
        width: 6px;
        height: 6px;

        border-radius: 50%;

        background: var(--navy);
    }


    /* ==================================================
       BOOKSHELF
       ================================================== */

    .bookshelf {
        position: absolute;

        left: 35px;
        bottom: 45px;

        width: 340px;
        height: 230px;

        z-index: 4;
    }

    .shelf {
        position: absolute;

        left: 0;
        bottom: 0;

        width: 330px;
        height: 8px;

        border-radius: 5px;

        background: var(--navy);

        box-shadow:
            0 7px 20px rgba(23,35,60,.20);
    }

    .shelf.second {
        bottom: 75px;
    }

    .shelf.third {
        bottom: 150px;
    }

    .book {
        position: absolute;

        bottom: 8px;

        width: 30px;

        border-radius: 4px 4px 2px 2px;

        box-shadow:
            4px 5px 12px rgba(23,35,60,.18);

        transition:
            transform .25s ease,
            box-shadow .25s ease;

        cursor: pointer;
    }

    .book:hover {
        transform: translateY(-12px) scale(1.03);

        box-shadow:
            6px 12px 20px rgba(23,35,60,.25);

        z-index: 10;
    }

    .book::after {
        content: "";

        position: absolute;

        left: 6px;
        top: 12px;

        width: 3px;
        height: 35%;

        background: rgba(255,255,255,.75);
    }

    .b1 {
        left: 25px;
        height: 65px;

        background: var(--navy);

        transform: rotate(-3deg);
    }

    .b2 {
        left: 57px;
        height: 85px;

        background: #FFFFFF;

        transform: rotate(2deg);
    }

    .b3 {
        left: 90px;
        height: 72px;

        background: #FFF1A0;
    }

    .b4 {
        left: 123px;
        height: 95px;

        background: var(--navy);

        transform: rotate(3deg);
    }

    .b5 {
        left: 157px;
        height: 75px;

        background: #FFFFFF;
    }

    .b6 {
        left: 190px;
        height: 88px;

        background: var(--navy-light);

        transform: rotate(-2deg);
    }

    .b7 {
        left: 224px;
        height: 68px;

        background: #FFF0A0;
    }

    .b8 {
        left: 35px;
        bottom: 83px;
        height: 60px;

        background: #FFFFFF;
    }

    .b9 {
        left: 68px;
        bottom: 83px;
        height: 72px;

        background: var(--navy);
    }

    .b10 {
        left: 102px;
        bottom: 83px;
        height: 58px;

        background: #FFF1A0;
    }

    .b11 {
        left: 136px;
        bottom: 83px;
        height: 80px;

        background: #FFFFFF;
    }

    .b12 {
        left: 170px;
        bottom: 83px;
        height: 65px;

        background: var(--navy);
    }


    /* ==================================================
       RIGHT — WHITE
       ================================================== */

    .right {
        width: 57%;

        padding: 35px 55px;

        display: flex;

        flex-direction: column;

        justify-content: space-between;

        position: relative;

        background: #FFFFFF;

        isolation: isolate;

        z-index: 2;
    }

    .right::before {
        content: "";

        position: absolute;

        top: -5%;
        left: -70px;

        width: 340px;
        height: 110%;

        background: #FFFFFF;

        border-radius: 50% 0 0 50%;

        z-index: -1;
    }

    .nav,
    .form-content,
    .footer {
        position: relative;

        z-index: 2;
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

        color: var(--navy);
    }

    .brand-icon {
        width: 42px;
        height: 42px;

        border-radius: 12px;

        display: flex;

        align-items: center;

        justify-content: center;

        color: var(--navy);

        font-family: 'Plus Jakarta Sans', sans-serif;

        font-weight: 900;

        font-size: 17px;

        background: var(--yellow);

        box-shadow:
            0 8px 20px rgba(255,214,0,.30);
    }

    .brand-name {
        font-family: 'Plus Jakarta Sans', sans-serif;

        font-size: 15px;

        font-weight: 800;

        color: var(--navy);
    }

    .brand-sub {
        display: block;

        color: #A0A5AE;

        font-size: 8px;

        font-weight: 600;

        letter-spacing: 1px;

        margin-top: 3px;
    }

    .nav-links {
        display: flex;

        gap: 25px;
    }

    .nav-links a {
        color: #9298A2;

        text-decoration: none;

        font-size: 12px;

        font-weight: 600;

        transition: .2s;
    }

    .nav-links a:hover,
    .nav-links .active {
        color: var(--navy);
    }


    /* ==================================================
       FORM
       ================================================== */

    .form-content {
        width: 100%;

        max-width: 430px;

        margin: auto;

        padding: 25px 0;
    }

    .eyebrow {
        display: inline-flex;

        align-items: center;

        gap: 8px;

        padding: 7px 12px;

        border-radius: 50px;

        background: var(--yellow);

        border: 1px solid var(--yellow);

        color: var(--navy);

        font-size: 10px;

        font-weight: 900;

        letter-spacing: 1px;

        margin-bottom: 17px;

        box-shadow:
            0 7px 18px rgba(255,214,0,.20);
    }

    .eyebrow-dot {
        width: 6px;
        height: 6px;

        border-radius: 50%;

        background: var(--navy);
    }

    h1 {
        font-family: 'Plus Jakarta Sans', sans-serif;

        font-size: 36px;

        line-height: 1.15;

        letter-spacing: -1.5px;

        font-weight: 800;

        color: var(--navy);

        margin-bottom: 10px;
    }

    h1 span {
        color: var(--yellow);

        position: relative;

        text-shadow:
            0 1px 0 rgba(23,35,60,.08);
    }

    .description {
        color: #68717E;

        font-size: 12px;

        line-height: 1.7;

        margin-bottom: 8px;
    }

    .register-text {
        font-size: 12px;

        color: #9298A2;

        margin-bottom: 24px;
    }

    .register-text a {
        color: var(--navy);

        font-weight: 800;

        text-decoration: none;

        border-bottom: 2px solid var(--yellow);

        padding-bottom: 1px;

        transition: .2s;
    }

    .register-text a:hover {
        background: var(--yellow);
    }


    /* ==================================================
       ALERT
       ================================================== */

    .alert {
        padding: 12px;

        border-radius: 10px;

        margin-bottom: 15px;

        font-size: 12px;

        font-weight: 600;

        color: var(--navy);

        background: var(--yellow-soft);

        border: 1px solid #FFE36A;
    }


    /* ==================================================
       INPUT
       ================================================== */

    .field {
        margin-bottom: 17px;
    }

    label {
        display: block;

        color: var(--navy);

        font-size: 12px;

        font-weight: 700;

        margin-bottom: 6px;
    }

    input {
        width: 100%;

        height: 46px;

        padding: 0 15px;

        border: 1px solid var(--border);

        border-radius: 11px;

        outline: none;

        background: var(--off-white);

        color: var(--navy);

        font-family: 'Inter', sans-serif;

        font-size: 13px;

        transition: .25s;
    }

    input::placeholder {
        color: #B7BBC2;
    }

    input:hover {
        background: #FFFFFF;

        border-color: #D5D8D5;
    }

    input:focus {
        background: #FFFFFF;

        border-color: var(--yellow);

        box-shadow:
            0 0 0 4px rgba(255,214,0,.15);
    }


    /* ==================================================
       PASSWORD
       ================================================== */

    .password-box {
        position: relative;
    }

    .password-box input {
        padding-right: 48px;
    }

    .password-toggle {
        position: absolute;

        right: 14px;
        top: 50%;

        transform: translateY(-50%);

        border: none;

        background: none;

        color: #818894;

        cursor: pointer;

        display: flex;

        align-items: center;

        justify-content: center;

        padding: 4px;

        transition: color .2s;
    }

    .password-toggle:hover {
        color: var(--navy);
    }

    .password-toggle svg {
        width: 18px;
        height: 18px;
    }


    /* ==================================================
       BUTTON
       ================================================== */

    .actions {
        display: flex;

        gap: 12px;

        margin-top: 22px;
    }

    .btn {
        height: 46px;

        border: none;

        border-radius: 11px;

        font-family: 'Inter', sans-serif;

        font-size: 12px;

        font-weight: 800;

        cursor: pointer;

        transition: .25s;
    }

    .clear {
        width: 100px;

        background: #F1F2F3;

        color: var(--navy);
    }

    .clear:hover {
        background: var(--navy);

        color: #FFFFFF;

        transform: translateY(-2px);
    }

    .submit {
        width: 160px;

        color: var(--navy);

        background: var(--yellow);

        box-shadow:
            0 10px 22px rgba(255,214,0,.30);
    }

    .submit:hover {
        transform: translateY(-2px);

        background: #FFE033;

        box-shadow:
            0 14px 30px rgba(255,214,0,.38);
    }


    /* ==================================================
       FOOTER
       ================================================== */

    .footer {
        font-size: 9px;

        color: #B7BBC2;
    }


    /* ==================================================
       RESPONSIVE
       ================================================== */

    @media (max-width: 850px) {

        .main-card {
            min-height: 600px;
        }

        .right {
            padding: 30px;
        }

        .library-content {
            left: 25px;
        }

        .library-title {
            font-size: 25px;
        }

        .book-card {
            left: 20px;

            width: 220px;
        }

<<<<<<< HEAD
=======
        .book-card-top {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .mini-book {
            width: 38px;
            height: 48px;
            border-radius: 5px;
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            position: relative;
        }

        .mini-book::before {
            content: "";
            position: absolute;
            left: 7px;
            top: 8px;
            width: 3px;
            height: 30px;
            background: #ffffff;
            border-radius: 3px;
        }

        .book-card-label {
            color: #fbbf24;
            font-size: 8px;
            letter-spacing: 1px;
            margin-bottom: 5px;
            font-weight: 700;
        }

        .book-card-title {
            color: white;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 12px;
            font-weight: 700;
        }

        .book-card-bottom {
            margin-top: 13px;
            display: flex;
            justify-content: space-between;
            color: rgba(255,255,255,.65);
            font-size: 9px;
        }

        .available {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .available-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #86efac;
        }

        /* RAK BUKU DENGAN WARNA SAMPUL YANG SELARAS DENGAN NUANSA BIRU */

>>>>>>> ba8704154ff25dab7b7dd45a8da02726ffcc7ad0
        .bookshelf {
            left: 15px;

            transform: scale(.8);

            transform-origin: bottom left;
        }

<<<<<<< HEAD
=======
        .shelf {
            position: absolute;
            left: 0;
            bottom: 0;
            width: 330px;
            height: 8px;
            border-radius: 5px;
            background: rgba(255,255,255,.9);
            box-shadow: 0 7px 20px rgba(0,0,0,.18);
        }

        .shelf.second {
            bottom: 75px;
        }

        .shelf.third {
            bottom: 150px;
        }

        .book {
            position: absolute;
            bottom: 8px;
            width: 30px;
            border-radius: 4px 4px 2px 2px;
            box-shadow: 4px 5px 12px rgba(0,0,0,.2);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
            cursor: pointer;
        }

        .book:hover {
            transform: translateY(-12px) scale(1.03);
            box-shadow: 6px 12px 20px rgba(0,0,0,.3);
            z-index: 10;
        }

        .book::after {
            content: "";
            position: absolute;
            left: 6px;
            top: 12px;
            width: 3px;
            height: 35%;
            background: rgba(255,255,255,.7);
        }

        /* Variasi warna sampul buku yang masuk dalam tone biru dan aksen selaras */
        .b1 { left: 25px; height: 65px; background: #2563eb; transform: rotate(-3deg); }
        .b2 { left: 57px; height: 85px; background: #38bdf8; transform: rotate(2deg); }
        .b3 { left: 90px; height: 72px; background: #1d4ed8; }
        .b4 { left: 123px; height: 95px; background: #0ea5e9; transform: rotate(3deg); }
        .b5 { left: 157px; height: 75px; background: #4f46e5; }
        .b6 { left: 190px; height: 88px; background: #fbbf24; transform: rotate(-2deg); }
        .b7 { left: 224px; height: 68px; background: #0284c7; }

        .b8 { left: 35px; bottom: 83px; height: 60px; background: #60a5fa; }
        .b9 { left: 68px; bottom: 83px; height: 72px; background: #0369a1; }
        .b10 { left: 102px; bottom: 83px; height: 58px; background: #f59e0b; }
        .b11 { left: 136px; bottom: 83px; height: 80px; background: #1e40af; }
        .b12 { left: 170px; bottom: 83px; height: 65px; background: #3b82f6; }

        /* BAGIAN KANAN */

        .right {
            width: 57%;
            padding: 35px 55px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            background: transparent;
            isolation: isolate;
            z-index: 2;
        }

        /* PEMBATAS MELENGKUNG */

>>>>>>> ba8704154ff25dab7b7dd45a8da02726ffcc7ad0
        .right::before {
            left: -130px;

            width: 260px;
        }
    }


    @media (max-width: 650px) {

        body {
            padding: 12px;
        }

        .main-card {
            flex-direction: column;

            min-height: auto;
        }

        .library {
            width: 100%;

            min-height: 210px;
        }

        .library-content {
            top: 25px;

            left: 25px;

            right: 15px;
        }

<<<<<<< HEAD
        .library-title {
            font-size: 23px;
=======
        .brand-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 17px;
            background: #2563eb;
            box-shadow: 0 8px 20px rgba(37,99,235,.25);
>>>>>>> ba8704154ff25dab7b7dd45a8da02726ffcc7ad0
        }

        .library-desc {
            font-size: 10px;

            max-width: 250px;
        }

        .book-card,
        .bookshelf {
            display: none;
        }

        .right {
            width: 100%;

            padding: 25px 22px;

            min-height: 550px;

            background: #FFFFFF;
        }

        .right::before {
            display: none;
        }

        .form-content {
            padding: 35px 0;
        }

        h1 {
            font-size: 33px;
        }

        .brand-sub {
            display: none;
        }

<<<<<<< HEAD
        .nav-links {
            gap: 15px;
=======
        .description {
            color: #64748b;
            font-size: 12px;
            line-height: 1.7;
            margin-bottom: 8px;
        }

        .register-text {
            font-size: 12px;
            color: #94a3b8;
            margin-bottom: 24px;
        }

        .register-text a {
            color: #2563eb;
            font-weight: 700;
            text-decoration: none;
        }

        .alert {
            padding: 12px;
            border-radius: 9px;
            margin-bottom: 15px;
            font-size: 12px;
            font-weight: 600;
            color: #b91c1c;
            background: #fef2f2;
            border: 1px solid #fee2e2;
        }

        .field {
            margin-bottom: 17px;
        }

        label {
            display: block;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 6px;
        }

        input {
            width: 100%;
            height: 46px;
            padding: 0 15px;
            border: 1px solid #e2e8f0;
            border-radius: 11px;
            outline: none;
            background: #f8fafc;
            color: #0f172a;
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            transition: .25s;
        }

        input::placeholder {
            color: #cbd5e1;
        }

        input:hover {
            background: white;
            border-color: #cbd5e1;
        }

        input:focus {
            background: white;
            border-color: #fbbf24;
            box-shadow: 0 0 0 4px rgba(251,191,36,.12);
        }

        .password-box {
            position: relative;
        }

        .password-box input {
            padding-right: 48px;
        }

        .password-toggle {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: none;
            color: #64748b;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4px;
            transition: color .2s;
        }

        .password-toggle:hover {
            color: #2563eb;
        }

        .password-toggle svg {
            width: 18px;
            height: 18px;
        }

        /* TOMBOL (SATU WARNA BIRU SOLID, TANPA GRADASI) */

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 22px;
        }

        .btn {
            height: 46px;
            border: none;
            border-radius: 11px;
            font-family: 'Inter', sans-serif;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: .25s;
>>>>>>> ba8704154ff25dab7b7dd45a8da02726ffcc7ad0
        }

        .submit,
        .clear {
            width: 100%;
        }
<<<<<<< HEAD
    }
</style>
=======

        .clear:hover {
            background: #e2e8f0;
            transform: translateY(-2px);
        }

        .submit {
            width: 160px;
            color: white;
            background: #2563eb;
            box-shadow: 0 6px 16px rgba(37,99,235,.22);
        }

        .submit:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(37,99,235,.3);
        }

        .footer {
            font-size: 9px;
            color: #cbd5e1;
        }

        /* RESPONSIVE */

        @media (max-width: 850px) {
            .main-card {
                min-height: 600px;
            }

            .right {
                padding: 30px;
            }

            .library-content {
                left: 25px;
            }

            .library-title {
                font-size: 25px;
            }

            .book-card {
                left: 20px;
                width: 220px;
            }

            .bookshelf {
                left: 15px;
                transform: scale(.8);
                transform-origin: bottom left;
            }

            .right::before {
                left: -130px;
                width: 260px;
            }
        }

        @media (max-width: 650px) {
            body {
                padding: 12px;
            }

            .main-card {
                flex-direction: column;
                min-height: auto;
            }

            .library {
                width: 100%;
                min-height: 210px;
            }

            .library-content {
                top: 25px;
                left: 25px;
                right: 15px;
            }

            .library-title {
                font-size: 23px;
            }

            .library-desc {
                font-size: 10px;
                max-width: 250px;
            }

            .book-card,
            .bookshelf {
                display: none;
            }

            .right {
                width: 100%;
                padding: 25px 22px;
                min-height: 550px;
                background: white;
            }

            .right::before {
                display: none;
            }

            .form-content {
                padding: 35px 0;
            }

            h1 {
                font-size: 33px;
            }

            .brand-sub {
                display: none;
            }

            .nav-links {
                gap: 15px;
            }

            .submit, .clear {
                width: 100%;
            }
        }
    </style>
>>>>>>> ba8704154ff25dab7b7dd45a8da02726ffcc7ad0
</head>

<body>

<main class="page">
    <div class="main-card">

        <div class="top-line"></div>

        <section class="library">

            <div class="library-glow"></div>

            <div class="library-content">
                <div class="library-small">PERPUSTAKAAN SKAJU</div>

                <div class="library-title">
                    Selamat datang<br>kembali.
                </div>

                <div class="library-desc">
                    Masuk ke akunmu dan lanjutkan perjalanan menemukan ilmu, wawasan, dan cerita baru.
                </div>
            </div>

            <div class="book-card">
                <div class="book-card-top">
                    <div class="mini-book"></div>

                    <div>
                        <div class="book-card-label">KOLEKSI HARI INI</div>
                        <div class="book-card-title">Temukan buku favoritmu</div>
                    </div>
                </div>

                <div class="book-card-bottom">
                    <div class="available">
                        <span class="available-dot"></span>
                        Koleksi tersedia
                    </div>
                    <span>SKAJU LIBRARY</span>
                </div>
            </div>

            <div class="bookshelf">
                <!-- Buku warna-warni yang senada dengan nuansa biru -->
                <div class="book b1" title="Fiksi"></div>
                <div class="book b2" title="Sains"></div>
                <div class="book b3" title="Sejarah"></div>
                <div class="book b4" title="Teknologi"></div>
                <div class="book b5" title="Novel"></div>
                <div class="book b6" title="Biografi"></div>
                <div class="book b7" title="Ekonomi"></div>

                <div class="book b8" title="Bahasa"></div>
                <div class="book b9" title="Seni"></div>
                <div class="book b10" title="Religi"></div>
                <div class="book b11" title="Komputer"></div>
                <div class="book b12" title="Ensiklopedia"></div>

                <div class="shelf"></div>
                <div class="shelf second"></div>
                <div class="shelf third"></div>
            </div>

        </section>

        <section class="right">

            <?php
            $guest_variant = 'auth';
            $auth_page = 'login';$home_url = 'index.php';
            require __DIR__ . '/navbar-guest.php';
            ?>

            <div class="form-content">

                <div class="eyebrow">
                    <span class="eyebrow-dot"></span>
                    ANGGOTA PERPUSTAKAAN SKAJU
                </div>

                <h1>
                    Selamat datang<br>kembali<span>.</span>
                </h1>

                <p class="description">
                    Masuk menggunakan akun perpustakaanmu untuk menikmati layanan digital SMK Negeri 7 Batam.
                </p>

                <div class="register-text">
                    Belum punya akun?
                    <a href="daftar.php">Daftar sekarang</a>
                </div>

                <?php if (!empty($pesan)): ?>
                    <div class="alert">
                        <?php echo htmlspecialchars($pesan); ?>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" autocomplete="off">

                    <div class="field">
                        <label for="nama">Nama Lengkap</label>

                        <input
                            type="text"
                            name="nama"
                            id="nama"
                            placeholder="Masukkan nama kamu"
                            value="<?php echo htmlspecialchars($_POST['nama'] ?? ''); ?>"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="password">Password</label>

                        <div class="password-box">
                            <input
                                type="password"
                                name="password"
                                id="password"
                                placeholder="Masukkan password"
                                required
                            >

                            <!-- TOMBOL ICON MATA (SVG) UNTUK TOGGLE PASSWORD -->
                            <button
                                type="button"
                                class="password-toggle"
                                onclick="togglePassword()"
                                id="passwordToggle"
                                aria-label="Tampilkan password"
                            >
                                <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="actions">
                        <button type="reset" class="btn clear">
                            Bersihkan
                        </button>

                        <button type="submit" name="login" class="btn submit">
                            Masuk ke akun
                        </button>
                    </div>

                </form>
            </div>

            <div class="footer">
                © 2026 Perpustakaan Skaju · Sistem Perpustakaan Digital
            </div>

        </section>

    </div>
</main>

<script>
    function togglePassword() {
        const password = document.getElementById("password");
        const icon = document.getElementById("eyeIcon");

        if (password.type === "password") {
            password.type = "text";
            icon.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
            `;
        } else {
            password.type = "password";
            icon.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            `;
        }
    }
</script>

</body>
</html>