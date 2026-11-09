<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

// Cek Login
$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'User';
$siswaNama = $username;
$adminNama = $username;
$activePage = 'profil';

// Ambil data detail user dari database
$stmtUser = mysqli_prepare($conn, "SELECT * FROM user WHERE UserID = ? LIMIT 1");
mysqli_stmt_bind_param($stmtUser, "i", $userID);
mysqli_stmt_execute($stmtUser);
$resUser = mysqli_stmt_get_result($stmtUser);
$userData = mysqli_fetch_assoc($resUser) ?: [];
mysqli_stmt_close($stmtUser);

$namaLengkap = $userData['nama'] ?? $userData['nama_lengkap'] ?? $username;
$emailUser = $userData['email'] ?? '-';
$nisUser = $userData['nis'] ?? '-';
$kelasUser = $userData['kelas'] ?? ($_SESSION['kelas'] ?? '-');
$fotoProfil = !empty($userData['foto']) ? $userData['foto'] : (!empty($userData['avatar']) ? $userData['avatar'] : '');
$hurufDepan = strtoupper(substr($namaLengkap, 0, 1));

if ($role === 'admin') {
    // Statistik Khusus Admin
    $totalBuku = 0;
    $resB = mysqli_query($conn, "SELECT COUNT(*) as c FROM buku");
    if ($resB) { $totalBuku = (int)mysqli_fetch_assoc($resB)['c']; }

    $totalSirkulasi = 0;
    $resS = mysqli_query($conn, "SELECT COUNT(*) as c FROM peminjaman WHERE status_peminjaman = 'dipinjam'");
    if ($resS) { $totalSirkulasi = (int)mysqli_fetch_assoc($resS)['c']; }

    $totalKunjungan = 0;
    $resK = mysqli_query($conn, "SELECT COUNT(*) as c FROM kunjungan");
    if ($resK) { $totalKunjungan = (int)mysqli_fetch_assoc($resK)['c']; }

    // Sirkulasi Terbaru untuk dipantau Admin
    $aktivitasTerbaru = [];
    $resTrx = mysqli_query($conn, "SELECT p.*, u.nama as nama_user, b.judul FROM peminjaman p JOIN user u ON p.UserID = u.UserID JOIN buku b ON p.BukuID = b.BukuID ORDER BY p.PeminjamanID DESC LIMIT 4");
    if ($resTrx) {
        while ($row = mysqli_fetch_assoc($resTrx)) { $aktivitasTerbaru[] = $row; }
    }
} else {
    // Data Khusus Siswa: Poin & Peringkat Leaderboard
    $dataRank = ambilPeringkatDanPoinSiswa($conn, $userID);
    $poinSiswa = $dataRank['poin'];
    $rankSiswa = $dataRank['rank'];

    // Total Buku Selesai Dibaca
    $totalDibaca = 0;
    $stmtBaca = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE UserID = ? AND status_peminjaman = 'kembali'");
    if ($stmtBaca) {
        mysqli_stmt_bind_param($stmtBaca, "i", $userID);
        mysqli_stmt_execute($stmtBaca);
        $resB = mysqli_stmt_get_result($stmtBaca);
        if ($rB = mysqli_fetch_assoc($resB)) {
            $totalDibaca = (int)$rB['total'];
        }
        mysqli_stmt_close($stmtBaca);
    }

    // Ambil Buku yang Sedang Dipinjam Siswa
    $bukuAktif = [];
    $stmtAktif = mysqli_prepare($conn, "SELECT p.*, b.judul, b.cover_path FROM peminjaman p JOIN buku b ON p.BukuID = b.BukuID WHERE p.UserID = ? AND p.status_peminjaman = 'dipinjam' ORDER BY p.PeminjamanID DESC");
    if ($stmtAktif) {
        mysqli_stmt_bind_param($stmtAktif, "i", $userID);
        mysqli_stmt_execute($stmtAktif);
        $resAktif = mysqli_stmt_get_result($stmtAktif);
        while ($row = mysqli_fetch_assoc($resAktif)) {
            $bukuAktif[] = $row;
        }
        mysqli_stmt_close($stmtAktif);
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | <?= $role === 'admin' ? 'Admin ' : ''; ?>Skaju Pustaka</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style-skaju-murni.css?v=20261109-table3">

    <script>
        (function () {
            const savedTheme = localStorage.getItem('theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
                document.documentElement.classList.add('dark');
                document.documentElement.classList.add('dark-mode');
            } else {
                document.documentElement.classList.remove('dark');
                document.documentElement.classList.remove('dark-mode');
            }
        })();
    </script>

    <style>
        :root {
            --bg-body: #FFFDF7;
            --card-bg: #FFFFFF;
            --ink: #17233C;
            --muted: #64748B;
            --line: #E2E8F0;
            --primary: #2563EB;
            --font-body: 'Inter', sans-serif;
            --font-display: 'Plus Jakarta Sans', sans-serif;
        }

        html.dark, html.dark-mode {
            --bg-body: #0B132B;
            --card-bg: #14233C;
            --ink: #F1F5F9;
            --muted: #94A3B8;
            --line: #1E3A5F;
            --primary: #38BDF8;
        }

        body {
            background: var(--bg-body) !important;
            color: var(--ink) !important;
            font-family: var(--font-body);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
            transition: background 0.3s ease, color 0.3s ease;
        }

        .profile-container {
            max-width: 900px;
            margin: 0 auto;
            width: 100%;
            padding: 36px 16px;
            flex: 1;
            box-sizing: border-box;
        }

        .profile-card {
            background: var(--card-bg);
            border: 1px solid var(--line);
            border-radius: 20px;
            padding: 32px;
            margin-bottom: 24px;
        }

        html.dark .text-kuning,
        html.dark-mode .text-kuning,
        html.dark .footer-navy-heading,
        html.dark-mode .footer-navy-heading {
            color: #FBBF24 !important;
        }

        .avatar-circle {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #38BDF8;
            background: #2563EB;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            font-weight: 800;
            flex-shrink: 0;
        }

        .stat-metric {
            font-family: var(--font-display);
            font-size: 26px;
            font-weight: 800;
            color: #2563EB;
        }
        html.dark .stat-metric,
        html.dark-mode .stat-metric {
            color: #38BDF8 !important;
        }

        .btn-edit-profil {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 18px;
            background: #17233C;
            color: #fff;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: 0.2s;
        }
        html.dark .btn-edit-profil,
        html.dark-mode .btn-edit-profil {
            background: #2563EB;
        }
        .btn-edit-profil:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid var(--line);
        }

        .info-item small {
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            color: var(--muted);
            letter-spacing: 0.5px;
            display: block;
            margin-bottom: 4px;
        }

        .info-item span {
            font-size: 14px;
            font-weight: 700;
            color: var(--ink);
        }
    </style>
</head>
<body>

    <!-- PEMILIHAN NAVBAR SESUAI ROLE -->
    <?php 
    if ($role === 'admin') {
        require __DIR__ . '/Navbar-admin.php';
    } else {
        require __DIR__ . '/Navbar-siswa.php';
    }
    ?>

    <main id="atas" class="profile-container">

        <!-- KARTU PROFIL UTAMA -->
        <div class="profile-card">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
                <div style="display: flex; align-items: center; gap: 20px;">
                    <?php if (!empty($fotoProfil) && file_exists(__DIR__ . '/' . $fotoProfil)): ?>
                        <img src="<?= htmlspecialchars($fotoProfil); ?>" alt="Avatar" class="avatar-circle">
                    <?php else: ?>
                        <div class="avatar-circle"><?= $hurufDepan; ?></div>
                    <?php endif; ?>

                    <div>
                        <h1 class="text-kuning" style="font-family: var(--font-display); font-size: 24px; font-weight: 800; margin: 0 0 4px;">
                            @<?= htmlspecialchars($username); ?>
                        </h1>
                        <p style="font-size: 15px; font-weight: 600; color: var(--muted); margin: 0 0 8px;">
                            <?= htmlspecialchars($namaLengkap); ?>
                        </p>
                        <span style="display: inline-block; padding: 4px 12px; background: <?= $role === 'admin' ? 'rgba(245, 158, 11, 0.15)' : 'rgba(37, 99, 235, 0.12)'; ?>; color: <?= $role === 'admin' ? '#D97706' : '#2563EB'; ?>; font-size: 11px; font-weight: 700; border-radius: 999px; text-transform: uppercase;">
                            <?= $role === 'admin' ? 'ADMINISTRATOR' : 'SISWA PERPUSTAKAAN'; ?>
                        </span>
                    </div>
                </div>

                <a href="pengaturan.php" class="btn-edit-profil">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                    </svg>
                    Edit Profil
                </a>
            </div>

            <!-- TIGA METRIK UTAMA SESUAI STATUS ROLE -->
            <?php if ($role === 'admin'): ?>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 32px; padding: 20px 0; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); text-align: center;">
                    <div>
                        <div class="stat-metric"><?= $totalBuku; ?></div>
                        <div style="font-size: 12px; font-weight: 700; color: var(--muted); margin-top: 4px;">Koleksi Buku</div>
                    </div>
                    <div>
                        <div class="stat-metric" style="color: #EA580C;"><?= $totalSirkulasi; ?></div>
                        <div style="font-size: 12px; font-weight: 700; color: var(--muted); margin-top: 4px;">Buku Sedang Dipinjam</div>
                    </div>
                    <div>
                        <div class="stat-metric" style="color: #16A34A;"><?= $totalKunjungan; ?></div>
                        <div style="font-size: 12px; font-weight: 700; color: var(--muted); margin-top: 4px;">Total Kunjungan</div>
                    </div>
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 32px; padding: 20px 0; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); text-align: center;">
                    <div>
                        <div class="stat-metric"><?= $poinSiswa; ?></div>
                        <div style="font-size: 12px; font-weight: 700; color: var(--muted); margin-top: 4px;">Poin Literasi</div>
                    </div>
                    <div>
                        <div class="stat-metric" style="color: #F59E0B;">#<?= $rankSiswa; ?></div>
                        <div style="font-size: 12px; font-weight: 700; color: var(--muted); margin-top: 4px;">Peringkat Leaderboard</div>
                    </div>
                    <div>
                        <div class="stat-metric"><?= $totalDibaca; ?></div>
                        <div style="font-size: 12px; font-weight: 700; color: var(--muted); margin-top: 4px;">Buku Dibaca</div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- DETAIL IDENTITAS USER -->
            <div class="info-grid">
                <div class="info-item">
                    <small><?= $role === 'admin' ? 'NIP / ID Petugas' : 'NIS / Nomor Induk'; ?></small>
                    <span><?= htmlspecialchars($nisUser); ?></span>
                </div>
                <div class="info-item">
                    <small><?= $role === 'admin' ? 'Jabatan' : 'Kelas'; ?></small>
                    <span><?= htmlspecialchars($role === 'admin' ? 'Pengelola Perpustakaan' : $kelasUser); ?></span>
                </div>
                <div class="info-item">
                    <small>Email Terdaftar</small>
                    <span><?= htmlspecialchars($emailUser); ?></span>
                </div>
                <div class="info-item">
                    <small>Status Akun</small>
                    <span style="color: #16A34A; display: inline-flex; align-items: center; gap: 6px;">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: #16A34A;"></span> Aktif
                    </span>
                </div>
            </div>
        </div>

        <!-- SEKSI AKTIVITAS: BUKU PINJAMAN SISWA / SIRKULASI ADMIN -->
        <div class="profile-card">
            <?php if ($role === 'admin'): ?>
                <h3 class="text-kuning" style="font-family: var(--font-display); font-size: 17px; font-weight: 800; margin: 0 0 16px;">
                    Sirkulasi Terakhir (Monitoring Admin)
                </h3>
                <?php if (empty($aktivitasTerbaru)): ?>
                    <p style="color: var(--muted); font-size: 13px; margin: 0;">Belum ada riwayat transaksi peminjaman di sistem.</p>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 14px;">
                        <?php foreach ($aktivitasTerbaru as $trx): ?>
                            <div style="padding: 14px; border: 1px solid var(--line); border-radius: 12px; background: rgba(0,0,0,0.02);">
                                <div style="font-weight: 700; font-size: 13px; margin-bottom: 2px;"><?= htmlspecialchars($trx['judul']); ?></div>
                                <div style="font-size: 12px; color: var(--primary); font-weight: 600;">Oleh: <?= htmlspecialchars($trx['nama_user']); ?></div>
                                <div style="font-size: 11px; color: var(--muted); margin-top: 4px;">Status: <strong><?= ucfirst($trx['status_peminjaman']); ?></strong></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <h3 class="text-kuning" style="font-family: var(--font-display); font-size: 17px; font-weight: 800; margin: 0 0 16px;">
                    Buku yang Sedang Dipinjam
                </h3>
                <?php if (empty($bukuAktif)): ?>
                    <p style="color: var(--muted); font-size: 13px; margin: 0;">Saat ini tidak ada buku yang sedang kamu pinjam.</p>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 16px;">
                        <?php foreach ($bukuAktif as $b): ?>
                            <div style="padding: 14px; border: 1px solid var(--line); border-radius: 12px; background: rgba(0,0,0,0.02);">
                                <div style="font-weight: 700; font-size: 13px; margin-bottom: 4px;"><?= htmlspecialchars($b['judul']); ?></div>
                                <div style="font-size: 11px; color: var(--muted);">Jatuh tempo: <?= !empty($b['tgl_jatuh_tempo']) ? date('d M Y', strtotime($b['tgl_jatuh_tempo'])) : '-'; ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

    </main>

    <!-- FOOTER NAVY LENGKAP 3 KOLOM SESUAI ROLE -->
    <footer class="site-footer site-footer-navy">
        <div class="container footer-navy-grid">
            <!-- Kolom 1: Profil Sekolah & Operasional -->
            <div>
                <a href="#atas" class="footer-navy-brand" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                    <img 
                        src="pic/logo-skaju.png" 
                        alt="Logo Skaju Pustaka" 
                        style="width: 46px; height: 46px; object-fit: contain; display: block; border: 0; outline: none;" 
                        onerror="this.src='logo-skaju.png'"
                    >
                    <span>
                        <span class="footer-navy-name">Skaju Pustaka</span>
                        <span class="footer-navy-sub">SMK NEGERI 7 BATAM</span>
                    </span>
                </a>
                <p class="footer-navy-desc">
                    Perpustakaan digital sekolah untuk menemukan koleksi buku, informasi, dan kegiatan literasi.
                </p>
                <ul class="footer-navy-list">
                    <li class="footer-navy-row">
                        <span class="footer-dot" aria-hidden="true" style="width:8px; height:8px; border-radius:50%; background:#F97316; display:inline-block; margin-top:6px;"></span>
                        <span><strong>Lokasi:</strong> Samping Lab TKJ, SMK Negeri 7 Batam</span>
                    </li>
                    <li class="footer-navy-row">
                        <span class="footer-dot" aria-hidden="true" style="width:8px; height:8px; border-radius:50%; background:#F97316; display:inline-block; margin-top:6px;"></span>
                        <span><strong>Jam buka:</strong> Senin sampai Jumat, 07.00 sampai 15.30 WIB</span>
                    </li>
                </ul>
            </div>

            <!-- Kolom 2: Layanan -->
            <nav aria-label="Layanan perpustakaan">
                <h2 class="footer-navy-heading">LAYANAN</h2>
                <ul class="footer-navy-list">
                    <li class="footer-navy-row">
                        <span class="footer-dot" aria-hidden="true"></span>
                        <span>Maksimal 3 buku selama 7 hari</span>
                    </li>
                    <li class="footer-navy-row">
                        <span class="footer-dot" aria-hidden="true"></span>
                        <span>Verifikasi dengan kartu pelajar</span>
                    </li>
                    <li>
                        <a href="<?= $role === 'admin' ? 'admin-kunjungan.php' : 'kunjungan-siswa.php'; ?>" class="footer-navy-link">Jadwal kunjungan kelas</a>
                    </li>
                    <li>
                        <a href="pilihan.php" class="footer-navy-link">Pilihan pustakawan</a>
                    </li>
                </ul>
            </nav>

            <!-- Kolom 3: Tautan -->
            <nav aria-label="Tautan cepat">
                <h2 class="footer-navy-heading">TAUTAN</h2>
                <ul class="footer-navy-list">
                    <li>
                        <a href="katalog.php#baru" class="footer-navy-link">Buku baru per rak</a>
                    </li>
                    <li>
                        <a href="katalog.php" class="footer-navy-link">Katalog buku</a>
                    </li>
                    <li>
                        <a href="daftar.php" class="footer-navy-link">Daftar akun</a>
                    </li>
                    <li>
                        <a href="login.php" class="footer-navy-link">Login siswa dan admin</a>
                    </li>
                </ul>
            </nav>
        </div>

        <div class="container footer-navy-bottom" style="margin-top:35px; padding:20px 0;">
            <div>
                <p class="footer-navy-title">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
                <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
            </div>
            <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
        </div>
    </footer>

    <!-- SCRIPT TEMA: TOGGLE DARK / LIGHT MODE -->
    <script>
        function updateThemeIcons(isDark) {
            const sunIcon = document.getElementById('sunIcon');
            const moonIcon = document.getElementById('moonIcon');
            if (sunIcon) sunIcon.style.display = isDark ? 'block' : 'none';
            if (moonIcon) moonIcon.style.display = isDark ? 'none' : 'block';
        }

        function toggleTheme() {
            const html = document.documentElement;
            const isDark = html.classList.contains('dark') || html.classList.contains('dark-mode');
            if (isDark) {
                html.classList.remove('dark', 'dark-mode');
                localStorage.setItem('theme', 'light');
                updateThemeIcons(false);
            } else {
                html.classList.add('dark', 'dark-mode');
                localStorage.setItem('theme', 'dark');
                updateThemeIcons(true);
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const isDark = document.documentElement.classList.contains('dark') || document.documentElement.classList.contains('dark-mode');
            updateThemeIcons(isDark);
        });
    </script>
</body>
</html>