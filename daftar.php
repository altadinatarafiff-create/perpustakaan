<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "perpustakaan";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$pesan = "";
$tipe_pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama_lengkap"] ?? "");
    $nis = trim($_POST["nis"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $kelas = trim($_POST["kelas"] ?? "");
    $jurusan = trim($_POST["pilih_kelas"] ?? "");
    $password = $_POST["password"] ?? "";

    if (
        empty($nama) ||
        empty($nis) ||
        empty($email) ||
        empty($kelas) ||
        empty($jurusan) ||
        empty($password)
    ) {
        $pesan = "Semua kolom wajib diisi.";
        $tipe_pesan = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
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
            $status = "Aktif";
            $kelas_lengkap = $kelas . " - " . $jurusan;

            $sql = "INSERT INTO user
                    (nama, nis, email, password_hash, role, kelas, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "sssssss",
                $nama,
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
    <title>daftar anggota perpustakaan</title>
</head>

<body>
<<<<<<< HEAD
<<<<<<< HEAD
<<<<<<< HEAD
    
<<<<<<< HEAD
=======
    aku rajin
>>>>>>> bc5111ab35a0eae747c39678539e5cabcc788ab7
=======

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
        <input
            type="text"
            name="nama_lengkap"
            placeholder="Nama lengkap"
            value="<?php echo htmlspecialchars($_POST["nama_lengkap"] ?? ""); ?>"
            required>
    </div>

    <div class="field">
        <label>NIS</label>
        <input
            type="text"
            name="nis"
            placeholder="Nomor induk siswa"
            value="<?php echo htmlspecialchars($_POST["nis"] ?? ""); ?>"
            required>
    </div>

</div>

<div class="field">
    <label>Email</label>
    <input
        type="email"
        name="email"
        placeholder="Contoh: nama@gmail.com"
        value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>"
        required>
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
        <input
            type="text"
            name="pilih_kelas"
            placeholder="Contoh: RPL 1"
            value="<?php echo htmlspecialchars($_POST["pilih_kelas"] ?? ""); ?>"
            required>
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
            required>

        <button
            type="button"
            class="password-toggle"
            onclick="togglePassword()"
            id="passwordToggle">
            Tampilkan
        </button>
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

>>>>>>> 3280b132afc60785072ce5b8b5e808439765c389
</body>
=======
    
>>>>>>> ffd806cedf19854b3f79640a6d23cbc73e611588
=======
</body>
>>>>>>> 8823d6106f30ad9c5ea597d00635b4c1ed977dd8
</html>