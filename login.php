<?php
session_start();
require_once __DIR__ . '/koneksi.php';

$pesan = '';

if (isset($_POST['login'])) {
    $nama = trim($_POST['nama']);
    $password = $_POST['password'];

    $stmt = mysqli_prepare($conn, "SELECT * FROM user WHERE nama = ? AND status = 'aktif'");
    mysqli_stmt_bind_param($stmt, "s", $nama);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $loginBerhasil = false;

    while ($data = mysqli_fetch_assoc($hasil)) {
        $passwordDB = $data['password'];

        if (password_verify($password, $passwordDB)) {
            $loginBerhasil = true;
        } elseif (hash_equals($passwordDB, $password)) {
            $loginBerhasil = true;

            $passwordBaru = password_hash($password, PASSWORD_DEFAULT);

            $update = mysqli_prepare($conn, "UPDATE user SET password = ? WHERE UserID = ?");
            mysqli_stmt_bind_param($update, "si", $passwordBaru, $data['UserID']);
            mysqli_stmt_execute($update);
            mysqli_stmt_close($update);
        }

        if ($loginBerhasil) {
            $_SESSION['UserID'] = $data['UserID'];
            $_SESSION['username'] = $data['nama'];
            $_SESSION['level'] = $data['role'];
            $_SESSION['kelas'] = $data['kelas'];
            $_SESSION['login'] = true;

            break;
        }
    }

    mysqli_stmt_close($stmt);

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

        body {
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background:
                radial-gradient(circle at 5% 10%, rgba(37, 99, 235, .12), transparent 25%),
                radial-gradient(circle at 95% 90%, rgba(14, 165, 233, .10), transparent 28%),
                linear-gradient(135deg, #eef6ff, #f8fbff, #eaf3ff);
        }

        .page {
            width: 1080px;
            max-width: 100%;
        }

        .main-card {
            position: relative;
            width: 100%;
            min-height: 640px;
            background: white;
            border: 1px solid rgba(255,255,255,.95);
            border-radius: 26px;
            overflow: hidden;
            box-shadow: 0 30px 80px rgba(15,23,42,.13);
            display: flex;
        }

        .top-line {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            z-index: 20;
            background: linear-gradient(90deg, #1d4ed8, #38bdf8, #2563eb);
        }

        /* BAGIAN KIRI */

        .library {
            width: 43%;
            min-height: 640px;
            position: relative;
            overflow: hidden;
            background: linear-gradient(145deg, #0b3478, #075985 52%, #0ea5e9);
            z-index: 1;
        }

        .library-glow {
            position: absolute;
            width: 400px;
            height: 400px;
            left: -100px;
            top: -100px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255,255,255,.2), transparent 70%);
        }

        .library-content {
            position: absolute;
            top: 55px;
            left: 40px;
            right: 25px;
            z-index: 5;
            color: white;
        }

        .library-small {
            font-size: 10px;
            letter-spacing: 2px;
            font-weight: 700;
            opacity: .65;
            margin-bottom: 12px;
        }

        .library-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 31px;
            line-height: 1.2;
            letter-spacing: -1px;
            font-weight: 800;
            margin-bottom: 12px;
        }

        .library-desc {
            font-size: 12px;
            line-height: 1.7;
            color: rgba(255,255,255,.75);
            max-width: 280px;
        }

        .book-card {
            position: absolute;
            left: 35px;
            top: 245px;
            z-index: 5;
            width: 250px;
            padding: 16px;
            border: 1px solid rgba(255,255,255,.2);
            border-radius: 15px;
            background: rgba(255,255,255,.12);
            backdrop-filter: blur(16px);
            box-shadow: 0 20px 40px rgba(0,0,0,.14);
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
            background: linear-gradient(135deg, #dbeafe, white);
            position: relative;
        }

        .mini-book::before {
            content: "";
            position: absolute;
            left: 7px;
            top: 8px;
            width: 3px;
            height: 30px;
            background: #60a5fa;
            border-radius: 3px;
        }

        .book-card-label {
            color: rgba(255,255,255,.6);
            font-size: 8px;
            letter-spacing: 1px;
            margin-bottom: 5px;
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

        /* RAK BUKU */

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
            background: rgba(255,255,255,.8);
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
            box-shadow: 4px 5px 12px rgba(0,0,0,.15);
        }

        .book::after {
            content: "";
            position: absolute;
            left: 6px;
            top: 12px;
            width: 3px;
            height: 35%;
            background: rgba(255,255,255,.6);
        }

        .b1 { left: 25px; height: 65px; background: #f8fafc; transform: rotate(-3deg); }
        .b2 { left: 57px; height: 85px; background: #93c5fd; transform: rotate(2deg); }
        .b3 { left: 90px; height: 72px; background: #bfdbfe; }
        .b4 { left: 123px; height: 95px; background: #e0f2fe; transform: rotate(3deg); }
        .b5 { left: 157px; height: 75px; background: #dbeafe; }
        .b6 { left: 190px; height: 88px; background: #eff6ff; transform: rotate(-2deg); }
        .b7 { left: 224px; height: 68px; background: #bae6fd; }

        .b8 { left: 35px; bottom: 83px; height: 60px; background: #e0f2fe; }
        .b9 { left: 68px; bottom: 83px; height: 72px; background: #bfdbfe; }
        .b10 { left: 102px; bottom: 83px; height: 58px; background: #f8fafc; }
        .b11 { left: 136px; bottom: 83px; height: 80px; background: #dbeafe; }
        .b12 { left: 170px; bottom: 83px; height: 65px; background: #bae6fd; }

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

        .right::before {
            content: "";
            position: absolute;
            top: -5%;
            left: -70px;
            width: 340px;
            height: 110%;
            background: #fff;
            border-radius: 50% 0 0 50%;
            z-index: -1;
        }

        .nav,
        .form-content,
        .footer {
            position: relative;
            z-index: 2;
        }

        /* NAVBAR */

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
            background: linear-gradient(135deg, #1d4ed8, #2563eb, #0ea5e9);
            box-shadow: 0 8px 20px rgba(37,99,235,.25);
        }

        .brand-name {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 15px;
            font-weight: 800;
        }

        .brand-sub {
            display: block;
            color: #94a3b8;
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
            color: #94a3b8;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: .2s;
        }

        .nav-links a:hover,
        .nav-links .active {
            color: #2563eb;
        }

        /* FORM */

        .form-content {
            width: 100%;
            max-width: 4300px;
            margin: auto;
            padding: 25px 0;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 12px;
            border-radius: 50px;
            background: rgba(37,99,235,.07);
            border: 1px solid rgba(37,99,235,.09);
            color: #2563eb;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1px;
            margin-bottom: 17px;
        }

        .eyebrow-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #2563eb;
            box-shadow: 0 0 10px rgba(37,99,235,.7);
        }

        h1 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 39px;
            line-height: 1.15;
            letter-spacing: -1.8px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 12px;
        }

        h1 span {
            color: #2563eb;
        }

        .description {
            color: #64748b;
            font-size: 12px;
            line-height: 1.7;
            margin-bottom: 10px;
        }

        .register-text {
            font-size: 12px;
            color: #94a3b8;
            margin-bottom: 30px;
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
            margin-bottom: 19px;
        }

        label {
            display: block;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            height: 49px;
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
            border-color: #60a5fa;
            box-shadow: 0 0 0 4px rgba(37,99,235,.07);
        }

        .password-box {
            position: relative;
        }

        .password-box input {
            padding-right: 100px;
        }

        .password-toggle {
            position: absolute;
            right: 13px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: none;
            color: #2563eb;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
        }

        /* TOMBOL */

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .btn {
            height: 50px;
            border: none;
            border-radius: 11px;
            font-family: 'Inter', sans-serif;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: .25s;
        }

        .clear {
            width: 105px;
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
            box-shadow: 0 9px 20px rgba(37,99,235,.2);
        }

        .submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 13px 27px rgba(37,99,235,.29);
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
        }

        @media (max-width: 380px) {
            .right {
                padding: 20px 15px;
            }

            .nav-links {
                gap: 10px;
            }

            .actions {
                flex-direction: column;
            }

            .clear,
            .submit {
                width: 100%;
                flex: auto;
            }
        }
    </style>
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
                <div class="book b1"></div>
                <div class="book b2"></div>
                <div class="book b3"></div>
                <div class="book b4"></div>
                <div class="book b5"></div>
                <div class="book b6"></div>
                <div class="book b7"></div>

                <div class="book b8"></div>
                <div class="book b9"></div>
                <div class="book b10"></div>
                <div class="book b11"></div>
                <div class="book b12"></div>

                <div class="shelf"></div>
                <div class="shelf second"></div>
                <div class="shelf third"></div>
            </div>

        </section>

        <section class="right">

            <header class="nav">
                <a href="index.php" class="brand">
                    <div class="brand-icon">P</div>

                    <div>
                        <div class="brand-name">Perpus Skaju</div>
                        <span class="brand-sub">Perpustakaan Digital</span>
                    </div>
                </a>

                <nav class="nav-links">
                    <a href="index.php">Home</a>
                    <a href="login.php" class="active">Masuk</a>
                </nav>
            </header>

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

                            <button
                                type="button"
                                class="password-toggle"
                                onclick="togglePassword()"
                                id="passwordToggle"
                            >
                                Tampilkan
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