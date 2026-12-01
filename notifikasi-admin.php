<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helper_notif.php';

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/notifikasi.php');

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'admin') {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'] ?? 'Admin Skaju';

// Tandai semua notifikasi admin sudah dibaca (UserID = 0)
if (isset($_GET['baca_semua'])) {
    $conn->query("UPDATE notifikasi SET dibaca = 1 WHERE UserID = 0");
    header("Location: notifikasi-admin.php");
    exit;
}

// Tandai satu notifikasi telah dibaca
if (isset($_GET['baca_id'])) {
    $bacaID = (int)$_GET['baca_id'];
    if ($bacaID > 0) {
        $conn->query("UPDATE notifikasi SET dibaca = 1 WHERE NotifikasiID = $bacaID AND UserID = 0");
    }
    header("Location: notifikasi-admin.php");
    exit;
}

// Ambil daftar notifikasi untuk admin (UserID = 0)
$notifAdminList = [];
$stmt = $conn->prepare("SELECT * FROM notifikasi WHERE UserID = 0 ORDER BY NotifikasiID DESC LIMIT 60");
if ($stmt) {
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $notifAdminList[] = $row;
    }
    $stmt->close();
}

function aman($data) {
    return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Notifikasi Admin | Skaju Pustaka</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style-skaju-murni.css?v=20261109-table3">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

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
            --gold: #F59E0B;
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
            --gold: #FBBF24;
        }

        body {
            margin: 0;
            background: var(--bg-body) !important;
            color: var(--ink) !important;
            font-family: var(--font-body);
            transition: background-color 0.3s ease, color 0.3s ease;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* WARNA KUNING EMAS DI DARK MODE */
        html.dark .notif-title,
        html.dark-mode .notif-title,
        html.dark .footer-navy-heading,
        html.dark-mode .footer-navy-heading,
        html.dark .text-kuning,
        html.dark-mode .text-kuning {
            color: #FBBF24 !important;
        }

        .notif-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 34px 16px 70px;
            flex: 1;
            width: 100%;
            box-sizing: border-box;
        }

        .notif-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 24px;
        }

        .notif-card-box {
            background: var(--card-bg);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 24px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.03);
        }

        .notif-item {
            padding: 16px 18px;
            border-radius: 12px;
            border: 1px solid var(--line);
            margin-bottom: 12px;
            display: flex;
            gap: 16px;
            align-items: flex-start;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .notif-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.05);
        }

        .notif-unread {
            background: rgba(37, 99, 235, 0.04);
            border-left: 4px solid var(--primary) !important;
        }

        html.dark .notif-unread,
        html.dark-mode .notif-unread {
            background: rgba(56, 189, 248, 0.08);
            border-left: 4px solid var(--primary) !important;
        }

        .notif-read {
            background: var(--card-bg);
            opacity: 0.85;
        }

        .notif-icon-circle {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 18px;
        }

        .tipe-sukses .notif-icon-circle,
        .tipe-success .notif-icon-circle {
            background: rgba(22, 163, 74, 0.12);
            color: #16a34a;
        }

        .tipe-peringatan .notif-icon-circle,
        .tipe-bahaya .notif-icon-circle,
        .tipe-danger .notif-icon-circle {
            background: rgba(220, 38, 38, 0.12);
            color: #dc2626;
        }

        .tipe-info .notif-icon-circle {
            background: rgba(37, 99, 235, 0.12);
            color: #2563eb;
        }

        html.dark .tipe-sukses .notif-icon-circle,
        html.dark .tipe-success .notif-icon-circle {
            background: rgba(34, 197, 94, 0.18);
            color: #4ade80;
        }

        html.dark .tipe-peringatan .notif-icon-circle,
        html.dark .tipe-bahaya .notif-icon-circle,
        html.dark .tipe-danger .notif-icon-circle {
            background: rgba(239, 68, 68, 0.18);
            color: #f87171;
        }

        html.dark .tipe-info .notif-icon-circle {
            background: rgba(56, 189, 248, 0.18);
            color: #38bdf8;
        }
    </style>
</head>
<body>

    <?php
    $adminNama = $username;
    require __DIR__ . '/navbar-notif-admin.php';
    ?>

    <main class="notif-container" id="atas">
        
        <div class="notif-header">
            <div>
                <h1 class="notif-title" style="font-family: var(--font-display); font-size:24px; font-weight:800; margin:0 0 6px;">
                    Pemberitahuan Sistem & Sirkulasi
                </h1>
                <p style="font-size:13px; color:var(--muted); margin:0;">
                    Pantau pengajuan peminjaman baru, pendaftaran kunjungan kelas, dan peringatan perpustakaan.
                </p>
            </div>

            <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                <a href="admin-transaksi.php" style="padding:8px 14px; background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; font-size:12px; font-weight:700; border-radius:10px; text-decoration:none;">
                    Buka Halaman Transaksi
                </a>
                <a href="notifikasi-admin.php?baca_semua=1" style="padding:8px 14px; background:var(--card-bg); color:var(--ink); border:1px solid var(--line); font-size:12px; font-weight:700; border-radius:10px; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                    <i class="bi bi-check2-all" style="font-size:15px;"></i>
                    <span>Tandai Semua Dibaca</span>
                </a>
            </div>
        </div>

        <?php include __DIR__ . '/push-aktifkan.php'; ?>

        <div class="notif-card-box">
            <?php if (empty($notifAdminList)): ?>
                <div style="text-align:center; color:var(--muted); padding:50px 20px;">
                    <div style="width:60px; height:60px; border-radius:50%; background:rgba(100,116,139,0.1); display:flex; align-items:center; justify-content:center; margin:0 auto 14px;">
                        <i class="bi bi-inbox" style="font-size:28px; color:var(--muted);"></i>
                    </div>
                    <strong style="display:block; font-size:15px; margin-bottom:4px; color:var(--ink);">Belum ada notifikasi baru</strong>
                    <span style="font-size:13px;">Semua laporan permohonan siswa dan sistem akan tampil di sini.</span>
                </div>
            <?php else: ?>
                <div>
                    <?php foreach ($notifAdminList as $n): ?>
                        <?php 
                        $tipe = strtolower($n['tipe'] ?? 'info');
                        $isUnread = !(bool)$n['dibaca'];
                        $notifLinkAdmin = !empty($n['link']) ? htmlspecialchars(skaju_link_lokal($n['link'], 'notifikasi-admin.php'), ENT_QUOTES, 'UTF-8') : 'notifikasi-admin.php';
                        ?>
                        <div class="notif-item <?= $isUnread ? 'notif-unread' : 'notif-read'; ?> tipe-<?= aman($tipe); ?>" onclick="window.location.href='<?= $notifLinkAdmin; ?>';" style="cursor:pointer;">
                            
                            <div class="notif-icon-circle">
                                <?php if ($tipe === 'sukses' || $tipe === 'success'): ?>
                                    <i class="bi bi-check-circle-fill"></i>
                                <?php elseif ($tipe === 'peringatan' || $tipe === 'danger' || $tipe === 'bahaya'): ?>
                                    <i class="bi bi-exclamation-triangle-fill"></i>
                                <?php else: ?>
                                    <i class="bi bi-info-circle-fill"></i>
                                <?php endif; ?>
                            </div>

                            <div style="flex:1;">
                                <div style="display:flex; justify-content:space-between; align-items:baseline; margin-bottom:4px; gap:8px;">
                                    <strong style="font-size:14px; color:var(--ink);">
                                        <?= aman($n['judul']); ?>
                                        <?php if ($isUnread): ?>
                                            <span style="display:inline-block; width:6px; height:6px; border-radius:50%; background:#2563eb; margin-left:6px; vertical-align:middle;"></span>
                                        <?php endif; ?>
                                    </strong>
                                    <span style="font-size:11px; color:var(--muted); white-space:nowrap;">
                                        <?= !empty($n['created_at']) ? date('d M Y, H:i', strtotime($n['created_at'])) : ''; ?>
                                    </span>
                                </div>
                                
                                <p style="font-size:13px; color:var(--muted); margin:0; line-height:1.6;">
                                    <?= aman($n['pesan']); ?>
                                </p>

                                <?php if ($isUnread): ?>
                                    <div style="margin-top:8px;">
                                        <a href="notifikasi-admin.php?baca_id=<?= (int)$n['NotifikasiID']; ?>" class="notif-read-link" onclick="event.stopPropagation();" style="font-size:11px; font-weight:700; color:var(--primary); text-decoration:none;">
                                            Tandai sudah dibaca
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>

                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </main>

    <!-- FOOTER NAVY LENGKAP 3 KOLOM -->
    <footer class="site-footer site-footer-navy">
        <div class="container footer-navy-grid">
            <!-- Kolom 1: Profil Sekolah & Jam Operasional -->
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
                        <span class="footer-dot" aria-hidden="true"></span>
                        <span><strong>Lokasi:</strong> Samping Lab TKJ, SMK Negeri 7 Batam</span>
                    </li>
                    <li class="footer-navy-row">
                        <span class="footer-dot" aria-hidden="true"></span>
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
                        <a href="admin-kunjungan.php" class="footer-navy-link">Jadwal kunjungan kelas</a>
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

        <!-- Baris Bawah Copyright & Tombol Kembali ke Atas -->
        <div class="container footer-navy-bottom" style="margin-top:35px; padding:20px 0;">
            <div>
                <p class="footer-navy-title">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
                <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
            </div>
            <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
        </div>
    </footer>

    <!-- SCRIPT TEMA -->
    <script>
        function updateThemeIcons(isDark) {
            const sunIcon = document.getElementById('sunIcon');
            const moonIcon = document.getElementById('moonIcon');
            if (!sunIcon || !moonIcon) return;
            sunIcon.style.display = isDark ? 'block' : 'none';
            moonIcon.style.display = isDark ? 'none' : 'block';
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