<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "perpus_skaju";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$pesan = "";
$tipe_pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama_lengkap = trim($_POST["nama_lengkap"] ?? "");
    $nis          = trim($_POST["nis"] ?? "");
    $kelas        = trim($_POST["kelas"] ?? "");
    $pilih_kelas  = trim($_POST["pilih_kelas"] ?? "");
    $password     = $_POST["password"] ?? "";

    if (
        empty($nama_lengkap) ||
        empty($nis) ||
        empty($kelas) ||
        empty($pilih_kelas) ||
        empty($password)
    ) {
        $pesan = "Semua kolom wajib diisi.";
        $tipe_pesan = "error";
    } elseif (strlen($password) < 6) {
        $pesan = "Password minimal 6 karakter.";
        $tipe_pesan = "error";
    } else {
        $cek = $conn->prepare(
            "SELECT UserID FROM user WHERE nis = ? LIMIT 1"
        );

        $cek->bind_param("s", $nis);
        $cek->execute();

        $hasil_cek = $cek->get_result();

        if ($hasil_cek->num_rows > 0) {
            $pesan = "NIS tersebut sudah terdaftar.";
            $tipe_pesan = "error";
        } else {
            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $role = "siswa";
            $status = "Aktif";
            $kelas_lengkap = $kelas . " - " . $pilih_kelas;
            $email = null;

            $sql = "
                INSERT INTO user
                (
                    nama,
                    nis,
                    email,
                    password_hash,
                    role,
                    kelas,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "sssssss",
                $nama_lengkap,
                $nis,
                $email,
                $password_hash,
                $role,
                $kelas_lengkap,
                $status
            );

            if ($stmt->execute()) {
                $pesan = "Pendaftaran berhasil. Silakan masuk menggunakan NIS dan password.";
                $tipe_pesan = "success";
            } else {
                $pesan = "Pendaftaran gagal. Silakan coba lagi.";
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            color: #0f172a;
            overflow-x: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background:
                radial-gradient(circle at 5% 10%, rgba(37, 99, 235, .12), transparent 25%),
                radial-gradient(circle at 95% 90%, rgba(14, 165, 233, .10), transparent 28%),
                linear-gradient(135deg, #eef6ff 0%, #f8fbff 50%, #eaf3ff 100%);
        }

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
            background: radial-gradient(circle, rgba(59, 130, 246, .18), transparent 70%);
        }

        .bg-light.two {
            width: 300px;
            height: 300px;
            right: -100px;
            bottom: 0;
            background: radial-gradient(circle, rgba(14, 165, 233, .17), transparent 70%);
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

        .page {
            position: relative;
            width: 1080px;
            max-width: 100%;
            z-index: 5;
        }

        .main-card {
            position: relative;
            width: 100%;
            height: 640px;
            background: rgba(255, 255, 255, .90);
            border: 1px solid rgba(255, 255, 255, .95);
            border-radius: 26px;
            overflow: hidden;
            box-shadow: 0 30px 80px rgba(15, 23, 42, .13), 0 10px 30px rgba(37, 99, 235, .06);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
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

        .top-line {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 3px;
            z-index: 50;
            background: linear-gradient(90deg, #1d4ed8, #38bdf8, #2563eb, #60a5fa, #1d4ed8);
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

        .left {
            width: 55%;
            padding: 28px 48px 24px 54px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            z-index: 20;
        }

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
            color: #0f172a;
        }

        .brand-icon {
            width: 37px;
            height: 37px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 14px;
            background: linear-gradient(135deg, #1d4ed8, #2563eb, #0ea5e9);
            box-shadow: 0 8px 20px rgba(37, 99, 235, .25);
        }

        .brand-name {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px;
            font-weight: 800;
        }

        .brand-sub {
            display: block;
            color: #94a3b8;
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
            color: #94a3b8;
            text-decoration: none;
            font-size: 10px;
            font-weight: 600;
            transition: .2s;
        }

        .nav-links a:hover {
            color: #2563eb;
        }

        .nav-links .active {
            color: #2563eb;
        }

        .form-content {
            width: 100%;
            max-width: 475px;
            margin-top: 5px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 10px;
            border-radius: 50px;
            background: rgba(37, 99, 235, .07);
            border: 1px solid rgba(37, 99, 235, .09);
            color: #2563eb;
            font-size: 8px;
            font-weight: 800;
            letter-spacing: 1px;
            margin-bottom: 11px;
        }

        .eyebrow-dot {
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: #2563eb;
            box-shadow: 0 0 10px rgba(37, 99, 235, .7);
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

        h1 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 34px;
            line-height: 1.12;
            letter-spacing: -1.7px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 9px;
        }

        h1 span {
            color: #2563eb;
        }

        .description {
            color: #64748b;
            font-size: 10px;
            line-height: 1.65;
            max-width: 410px;
            margin-bottom: 7px;
        }

        .login-text {
            font-size: 10px;
            color: #94a3b8;
            margin-bottom: 17px;
        }

        .login-text a {
            color: #2563eb;
            font-weight: 700;
            text-decoration: none;
        }

        .alert {
            padding: 9px 11px;
            border-radius: 9px;
            margin-bottom: 12px;
            font-size: 9px;
            font-weight: 600;
        }

        .alert.success {
            color: #047857;
            background: #ecfdf5;
            border: 1px solid #d1fae5;
        }

        .alert.error {
            color: #b91c1c;
            background: #fef2f2;
            border: 1px solid #fee2e2;
        }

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
            color: #475569;
            font-size: 9px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        input, select {
            width: 100%;
            height: 39px;
            padding: 0 11px;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            outline: none;
            background: #f8fafc;
            color: #0f172a;
            font-family: 'Inter', sans-serif;
            font-size: 10px;
            transition: .25s;
        }

        input::placeholder {
            color: #cbd5e1;
        }

        input:hover, select:hover {
            background: white;
            border-color: #cbd5e1;
        }

        input:focus, select:focus {
            background: white;
            border-color: #60a5fa;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .06);
            transform: translateY(-1px);
        }

        .password-box {
            position: relative;
        }

        .password-box input {
            padding-right: 75px;
        }

        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: none;
            color: #64748b;
            font-size: 8px;
            font-weight: 700;
            cursor: pointer;
        }

        .password-toggle:hover {
            color: #2563eb;
        }

        .password-info {
            font-size: 7px;
            color: #94a3b8;
            margin-top: 4px;
        }

        .actions {
            display: flex;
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

        .clear {
            width: 90px;
            background: #f1f5f9;
            color: #64748b;
        }

        .clear:hover {
            background: #e2e8f0;
            transform: translateY(-2px);
        }

        .submit {
            flex: 1;
            color: white;
            background: linear-gradient(110deg, #1d4ed8, #2563eb, #0ea5e9);
            background-size: 200% 100%;
            box-shadow: 0 9px 20px rgba(37, 99, 235, .20);
            animation: buttonMove 5s linear infinite;
            position: relative;
            overflow: hidden;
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
            background: linear-gradient(90deg, transparent, rgba(255,255,255,.25), transparent);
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
            box-shadow: 0 13px 27px rgba(37, 99, 235, .29);
        }

        .footer {
            font-size: 7px;
            color: #cbd5e1;
        }

        .library {
            position: absolute;
            right: 0;
            top: 0;
            width: 47%;
            height: 100%;
            overflow: hidden;
            background: linear-gradient(145deg, #0b3478, #075985 52%, #0ea5e9);
        }

        .library-glow {
            position: absolute;
            width: 420px;
            height: 420px;
            right: -130px;
            top: -110px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255,255,255,.22), transparent 68%);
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

        .library-curve {
            position: absolute;
            left: -130px;
            top: -5%;
            width: 220px;
            height: 110%;
            background: #fff;
            border-radius: 50%;
            transform: rotate(8deg);
            z-index: 5;
        }

        .library-content {
            position: absolute;
            z-index: 15;
            right: 38px;
            top: 42px;
            width: 270px;
            color: white;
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
        }

        .library-desc {
            font-size: 9px;
            line-height: 1.6;
            color: rgba(255,255,255,.72);
            width: 235px;
        }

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
            background: rgba(255,255,255,.75);
            box-shadow: 0 7px 20px rgba(0,0,0,.18);
        }

        .shelf.second {
            bottom: 82px;
        }

        .shelf.third {
            bottom: 164px;
        }

        .book {
            position: absolute;
            bottom: 8px;
            width: 28px;
            border-radius: 4px 4px 2px 2px;
            box-shadow: 4px 5px 12px rgba(0,0,0,.15);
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
            background: rgba(255,255,255,.55);
        }

        .book1 {
            right: 250px;
            height: 70px;
            background: #f8fafc;
            transform: rotate(-3deg);
        }

        .book2 {
            right: 222px;
            height: 84px;
            background: #93c5fd;
            transform: rotate(2deg);
        }

        .book3 {
            right: 193px;
            height: 64px;
            background: #bfdbfe;
            transform: rotate(-1deg);
        }

        .book4 {
            right: 164px;
            height: 91px;
            background: #e0f2fe;
            transform: rotate(3deg);
        }

        .book5 {
            right: 134px;
            height: 73px;
            background: #dbeafe;
            transform: rotate(-2deg);
        }

        .book6 {
            right: 105px;
            height: 87px;
            background: #eff6ff;
            transform: rotate(2deg);
        }

        .book7 {
            right: 76px;
            height: 67px;
            background: #bae6fd;
            transform: rotate(-2deg);
        }

        .book8 {
            right: 246px;
            bottom: 90px;
            height: 65px;
            background: #e0f2fe;
            transform: rotate(2deg);
        }

        .book9 {
            right: 216px;
            bottom: 90px;
            height: 78px;
            background: #bfdbfe;
            transform: rotate(-2deg);
        }

        .book10 {
            right: 184px;
            bottom: 90px;
            height: 60px;
            background: #f8fafc;
            transform: rotate(1deg);
        }

        .book11 {
            right: 154px;
            bottom: 90px;
            height: 82px;
            background: #dbeafe;
            transform: rotate(-3deg);
        }

        .book12 {
            right: 123px;
            bottom: 90px;
            height: 69px;
            background: #bae6fd;
            transform: rotate(2deg);
        }

        .book-card {
            position: absolute;
            right: 47px;
            top: 205px;
            z-index: 20;
            width: 205px;
            padding: 14px;
            border: 1px solid rgba(255,255,255,.20);
            border-radius: 14px;
            background: rgba(255,255,255,.12);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 20px 40px rgba(0,0,0,.14);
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

        .mini-book {
            width: 31px;
            height: 40px;
            border-radius: 4px;
            background: linear-gradient(135deg, #dbeafe, #ffffff);
            box-shadow: 3px 5px 10px rgba(0,0,0,.13);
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
            background: #60a5fa;
        }

        .book-card-label {
            color: rgba(255,255,255,.58);
            font-size: 7px;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .book-card-title {
            color: white;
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
            color: rgba(255,255,255,.58);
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
            background: #86efac;
            box-shadow: 0 0 8px rgba(134,239,172,.8);
        }

        .floating-book {
            position: absolute;
            right: 335px;
            top: 120px;
            width: 42px;
            height: 52px;
            border-radius: 5px;
            background: linear-gradient(135deg, rgba(255,255,255,.9), rgba(191,219,254,.8));
            box-shadow: 5px 10px 20px rgba(0,0,0,.12);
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
            background: #2563eb;
        }

        @keyframes littleBook {
            0%, 100% {
                transform: rotate(-12deg) translateY(0);
            }
            50% {
                transform: rotate(-8deg) translateY(-9px);
            }
        }

        .dot {
            position: absolute;
            z-index: 8;
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: rgba(255,255,255,.65);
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

        @media (max-width: 900px) {
            .main-card {
                height: auto;
                min-height: 650px;
            }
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
                min-height: 700px;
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
            .library-content, .book-card, .bookshelf, .floating-book, .dot {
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
            .clear, .submit {
                width: 100%;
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
                <header class="nav">
                    <a href="landing page.php" class="brand">
                        <div class="brand-icon">P</div>
                        <div>
                            <div class="brand-name">Perpus Skaju</div>
                            <span class="brand-sub">Perpustakaan Digital</span>
                        </div>
                    </a>

                    <nav class="nav-links">
                        <a href="landing page.php">Home</a>
                        <a href="#" class="active">Daftar</a>
                    </nav>
                </header>

                <div class="form-content">
                    <div class="eyebrow">
                        <span class="eyebrow-dot"></span>
                        ANGGOTA PERPUSTAKAAN SKAJU
                    </div>

                    <h1>Mulai perjalanan<br>membaca<span>.</span></h1>

                    <p class="description">
                        Daftarkan dirimu untuk menikmati layanan perpustakaan digital SMK Negeri 7 Batam.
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
                                <input type="text" name="nama_lengkap" placeholder="Nama lengkap" value="<?php echo htmlspecialchars($_POST["nama_lengkap"] ?? ""); ?>" required>
                            </div>

                            <div class="field">
                                <label>NIS</label>
                                <input type="text" name="nis" placeholder="Nomor induk siswa" value="<?php echo htmlspecialchars($_POST["nis"] ?? ""); ?>" required>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="field">
                                <label>Tingkat Kelas</label>
                                <select name="kelas" required>
                                    <option value="">Pilih tingkat</option>
                                    <option value="X" <?php echo (($_POST["kelas"] ?? "") === "X") ? "selected" : ""; ?>>X</option>
                                    <option value="XI" <?php echo (($_POST["kelas"] ?? "") === "XI") ? "selected" : ""; ?>>XI</option>
                                    <option value="XII" <?php echo (($_POST["kelas"] ?? "") === "XII") ? "selected" : ""; ?>>XII</option>
                                </select>
                            </div>

                            <div class="field">
                                <label>Kelas / Jurusan</label>
                                <input type="text" name="pilih_kelas" placeholder="Contoh: RPL 1" value="<?php echo htmlspecialchars($_POST["pilih_kelas"] ?? ""); ?>" required>
                            </div>
                        </div>

                        <div class="field">
                            <label>Password</label>
                            <div class="password-box">
                                <input type="password" name="password" id="password" placeholder="Minimal 6 karakter" minlength="6" required>
                                <button type="button" class="password-toggle" onclick="togglePassword()" id="passwordToggle">Tampilkan</button>
                            </div>
                            <div class="password-info">
                                Minimal 6 karakter untuk keamanan akun.
                            </div>
                        </div>

                        <div class="actions">
                            <button type="reset" class="btn clear">Bersihkan</button>
                            <button type="submit" class="btn submit">Daftar sebagai anggota</button>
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
                    <div class="library-small">PERPUSTAKAAN SKAJU</div>
                    <div class="library-title">Ruang untuk<br>menemukan cerita.</div>
                    <div class="library-desc">
                        Temukan buku, tambah wawasan, dan jadikan membaca bagian dari perjalananmu.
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
            const button = document.getElementById("passwordToggle");

            if (password.type === "password") {
                password.type = "text";
                button.innerText = "Sembunyikan";
            } else {
                password.type = "password";
                button.innerText = "Tampilkan";
            }
        }
    </script>
</body>
</html>