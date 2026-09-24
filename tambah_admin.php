<?php
    session_start();
    require('koneksi.php');
    /** @var mysqli $conn */

    if(!isset($_SESSION['user_id'])){
        header("Location: login.php");
        exit();
    }

    // HANYA username 'apek' yang boleh tambah admin
    $current_id = (int)$_SESSION['user_id'];
    $current_username = strtolower(trim($_SESSION['username'] ?? ''));
    if($current_username !== 'apek'){
        header("Location: dashboard.php");
        exit();
    }

    // Pastikan yang login memang admin (cek ulang dari DB, anti session palsu)
    $stmt_me = mysqli_prepare($conn, "SELECT level, username FROM user WHERE user_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_me, "i", $current_id);
    mysqli_stmt_execute($stmt_me);
    $res_me = mysqli_stmt_get_result($stmt_me);
    $me = $res_me ? mysqli_fetch_assoc($res_me) : null;
    mysqli_stmt_close($stmt_me);

    if(!$me || $me['level'] !== 'admin' || strtolower(trim($me['username'])) !== 'apek'){
        // username apek wajib admin. Kalau belum, kunci halaman ini.
        $error = "Hanya username 'apek' dengan level admin yang boleh tambah admin. Perbaiki di database: UPDATE user SET level='admin' WHERE username='apek'.";
    }

    $error = $error ?? '';
    $success = '';

    if(isset($_POST['tambah_admin']) && empty($error)){
        $username = trim($_POST['username']);
        $namalengkap = trim($_POST['namalengkap']);
        $email = trim($_POST['email']);
        $pass = $_POST['password'];
        $alamat = trim($_POST['alamat']);
        $level = 'admin'; // dikunci, tidak dari input user

        if($username === '' || $pass === ''){
            $error = "Username dan password wajib diisi!";
        }else{
            $stmt_check = mysqli_prepare($conn, "SELECT user_id FROM user WHERE username = ?");
            mysqli_stmt_bind_param($stmt_check, "s", $username);
            mysqli_stmt_execute($stmt_check);
            mysqli_stmt_store_result($stmt_check);
            if(mysqli_stmt_num_rows($stmt_check) > 0){
                $error = "username tidak tersedia!";
            }else{
                $password_hash = password_hash($pass, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conn, "INSERT INTO user(username, password, email, nama_lengkap, alamat, level) VALUES(?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "ssssss", $username, $password_hash, $email, $namalengkap, $alamat, $level);
                if(mysqli_stmt_execute($stmt)){
                    $success = "Admin baru '$username' berhasil ditambahkan oleh Admin 1.";
                }else{
                    $error = "Gagal menambah admin.";
                }
                mysqli_stmt_close($stmt);
            }
            mysqli_stmt_close($stmt_check);
        }
    }

    // Daftar admin yang sudah ada (khusus apek)
    $list_admin = mysqli_query($conn, "SELECT user_id, username, email, nama_lengkap FROM user WHERE level = 'admin' ORDER BY user_id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Admin - Hanya apek</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Space+Mono:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders:opsz,wght@10..72,100..900&display=swap" rel="stylesheet">
    <link href="../dist/output.css" rel="stylesheet">
</head>
<body style="font-family: 'big shoulders';" class="bg-[#1a1a18] text-[#f4f1ea] min-h-screen">
    <nav class="flex items-center px-8 py-4 bg-[#1a1a18]">
        <a href="dashboard.php" class="text-[#E8B400] hover:text-white flex items-center gap-2 font-bold tracking-widest text-xl">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            DASHBOARD
        </a>
    </nav>
    <section class="bg-[#f4f1ea] text-[#1A1A18] mt-7 mx-4 md:mx-36 py-7 px-6 md:px-9">
        <p style="font-family: 'Space Mono';" class="text-[#7a0000] font-bold text-sm tracking-widest">KHUSUS APEK (username = apek)</p>
        <h1 class="text-3xl md:text-5xl font-extrabold tracking-tight">TAMBAH ADMIN.</h1>
        <p style="font-family: 'Space Mono';" class="text-sm mt-1">Hanya apek yang bisa buka halaman ini. Admin lain otomatis ditolak.</p>

        <?php if(!empty($error)): ?>
            <div class="bg-red-600 text-white px-4 py-2 rounded-sm mt-4 mb-4 font-bold border border-red-800">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        <?php if(!empty($success)): ?>
            <div class="bg-green-600 text-white px-4 py-2 rounded-sm mt-4 mb-4 font-bold border border-green-800">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <form action="" method="post" class="flex flex-col border border-dashed border-[#1a1a18] gap-3 px-4 py-6 mt-5">
            <input type="text" placeholder="Username admin baru" name="username" required class="placeholder:text-[#1A1A18] h-10 py-1 px-2 border text-sm border-[#1A1A18]/85 focus:outline-none">
            <input type="text" placeholder="Nama Lengkap" name="namalengkap" required class="placeholder:text-[#1A1A18] h-10 py-1 px-2 border text-sm border-[#1A1A18]/85 focus:outline-none">
            <input type="email" placeholder="Email" name="email" required class="placeholder:text-[#1A1A18] h-10 py-1 px-2 border text-sm border-[#1A1A18]/85 focus:outline-none">
            <input type="password" placeholder="Password" name="password" required class="placeholder:text-[#1A1A18] h-10 py-1 px-2 border text-sm border-[#1A1A18]/85 focus:outline-none">
            <input type="text" placeholder="Alamat" name="alamat" required class="placeholder:text-[#1A1A18] h-10 py-1 px-2 border text-sm border-[#1A1A18]/85 focus:outline-none">
            <input type="hidden" name="level" value="admin">
            <button name="tambah_admin" style="font-family:'Space Mono';" class="bg-[#E8B400] h-10 mt-2 py-1 px-2 text-[0.8rem] font-bold w-40 border border-black hover:bg-[#e8b400]/70 cursor-pointer">
                TAMBAH ADMIN
            </button>
        </form>

        <h2 class="text-2xl font-extrabold mt-8 mb-2">DAFTAR ADMIN</h2>
        <div class="border border-[#1a1a18]">
            <?php if($list_admin && mysqli_num_rows($list_admin) > 0): ?>
                <?php while($a = mysqli_fetch_assoc($list_admin)): ?>
                    <div class="flex justify-between px-3 py-2 border-b border-[#1a1a18]/20 text-sm" style="font-family: 'Space Mono';">
                        <span>#<?= (int)$a['user_id'] ?> @<?= htmlspecialchars($a['username']) ?><?= strtolower($a['username']) === 'apek' ? ' (ADMIN UTAMA)' : '' ?></span>
                        <span class="text-[#1a1a18]/70"><?= htmlspecialchars($a['email']) ?></span>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="font-family: 'Space Mono';" class="px-3 py-4 text-sm">Belum ada admin.</p>
            <?php endif; ?>
        </div>
    </section>
</body>
</html>
