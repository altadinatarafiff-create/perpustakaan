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
                radial-gradient(circle at 95% 90%, rgba(251, 191, 36, .10), transparent 28%),
                linear-gradient(135deg, #f8fbff, #fef9e7, #eaf3ff);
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
            background: linear-gradient(90deg, #1d4ed8, #fbbf24, #2563eb);
        }

        /* BAGIAN KIRI */

        .library {
            width: 43%;
            min-height: 640px;
            position: relative;
            overflow: hidden;
            background: linear-gradient(145deg, #0b3478, #1e3a5f 52%, #2563eb);
            z-index: 1;
        }

        .library-glow {
            position: absolute;
            width: 400px;
            height: 400px;
            left: -100px;
            top: -100px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(251,191,36,.22), transparent 70%);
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
            color: #fbbf24;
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

        /* RAK BUKU DENGAN ANIMASI HOVER & WARNA WARNI */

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

        /* Variasi warna-warni sampul buku */
        .b1 { left: 25px; height: 65px; background: #ef4444; transform: rotate(-3deg); }
        .b2 { left: 57px; height: 85px; background: #3b82f6; transform: rotate(2deg); }
        .b3 { left: 90px; height: 72px; background: #fbbf24; }
        .b4 { left: 123px; height: 95px; background: #10b981; transform: rotate(3deg); }
        .b5 { left: 157px; height: 75px; background: #8b5cf6; }
        .b6 { left: 190px; height: 88px; background: #ec4899; transform: rotate(-2deg); }
        .b7 { left: 224px; height: 68px; background: #06b6d4; }

        .b8 { left: 35px; bottom: 83px; height: 60px; background: #f97316; }
        .b9 { left: 68px; bottom: 83px; height: 72px; background: #14b8a6; }
        .b10 { left: 102px; bottom: 83px; height: 58px; background: #eab308; }
        .b11 { left: 136px; bottom: 83px; height: 80px; background: #6366f1; }
        .b12 { left: 170px; bottom: 83px; height: 65px; background: #ec4899; }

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
            background: linear-gradient(135deg, #1d4ed8, #2563eb, #fbbf24);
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
            background: #fbbf24;
            box-shadow: 0 0 10px rgba(251,191,36,.8);
        }

        h1 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 36px;
            line-height: 1.15;
            letter-spacing: -1.5px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 10px;
        }

        h1 span {
            color: #fbbf24;
        }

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

        /* TOMBOL (TIDAK TERLALU LEBAR) */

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
        }

        .clear {
            width: 100px;
            background: #f1f5f9;
            color: #64748b;
        }

        .clear:hover {
            background: #e2e8f0;
            transform: translateY(-2px);
        }

        .submit {
            width: 160px;
            color: white;
            background: linear-gradient(110deg, #1d4ed8, #2563eb, #fbbf24);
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

            .submit, .clear {
                width: 100%;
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
                <!-- Buku warna-warni dengan animasi hover -->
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
            // Ubah ikon SVG menjadi mata tercoret (sembunyikan)
            icon.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
            `;
        } else {
            password.type = "password";
            // Kembalikan ikon SVG mata normal (tampilkan)
            icon.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            `;
        }
    }
</script>

</body>
</html>