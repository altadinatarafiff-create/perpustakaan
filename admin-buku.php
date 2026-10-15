<?php
session_start();
require_once __DIR__ . '/koneksi.php';

// Proses simpan data (Tambah / Edit / Hapus)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'tambah') {
        $judul = trim($_POST['judul'] ?? '');
        $penulis = ucwords(strtolower(trim($_POST['penulis'] ?? '')));
        $kategori = ucwords(strtolower(trim($_POST['kategori'] ?? '')));
        $stok = (int)($_POST['stok'] ?? 0);
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $penerbit = trim($_POST['penerbit'] ?? '');
        $tahun_terbit = !empty($_POST['tahun_terbit']) ? (int)$_POST['tahun_terbit'] : 0;
        $isbn = trim($_POST['isbn'] ?? '');
        $halaman = !empty($_POST['halaman']) ? (int)$_POST['halaman'] : 0;
        $bahasa = trim($_POST['bahasa'] ?? 'Indonesia');
        if ($bahasa === '') $bahasa = 'Indonesia';
        $coverPath = 'perpus-images/no-cover.jpg';  

        if (isset($_FILES['cover_file']) && $_FILES['cover_file']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['cover_file']['tmp_name'];
            $fileName = $_FILES['cover_file']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($fileExtension, $allowedExtensions)) {
                $uploadFileDir = __DIR__ . '/buku/';
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }
                $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
                $dest_path = $uploadFileDir . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $coverPath = 'buku/' . $newFileName;
                }
            }
        }

        if (!empty($judul) && !empty($penulis)) {
            $stmt = $conn->prepare("INSERT INTO buku (judul, penulis, kategori, stok, cover_path, deskripsi, penerbit, tahun_terbit, isbn, halaman, bahasa) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssisssisis", $judul, $penulis, $kategori, $stok, $coverPath, $deskripsi, $penerbit, $tahun_terbit, $isbn, $halaman, $bahasa);
            $stmt->execute();
            $stmt->close();
            header("Location: admin-buku.php");
            exit;
        }
    } elseif ($action === 'edit') {
        $bukuID = (int)($_POST['buku_id'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $penulis = ucwords(strtolower(trim($_POST['penulis'] ?? '')));
        $kategori = ucwords(strtolower(trim($_POST['kategori'] ?? '')));
        $stok = (int)($_POST['stok'] ?? 0);
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $penerbit = trim($_POST['penerbit'] ?? '');
        $tahun_terbit = !empty($_POST['tahun_terbit']) ? (int)$_POST['tahun_terbit'] : 0;
        $isbn = trim($_POST['isbn'] ?? '');
        $halaman = !empty($_POST['halaman']) ? (int)$_POST['halaman'] : 0;
        $bahasa = trim($_POST['bahasa'] ?? 'Indonesia');
        if ($bahasa === '') $bahasa = 'Indonesia';

        if ($bukuID > 0 && !empty($judul)) {
            if (isset($_FILES['cover_file']) && $_FILES['cover_file']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['cover_file']['tmp_name'];
                $fileName = $_FILES['cover_file']['name'];
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                if (in_array($fileExtension, $allowedExtensions)) {
                    $uploadFileDir = __DIR__ . '/buku/';
                    if (!is_dir($uploadFileDir)) {
                        mkdir($uploadFileDir, 0755, true);
                    }
                    $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
                    $dest_path = $uploadFileDir . $newFileName;
                    
                    if (move_uploaded_file($fileTmpPath, $dest_path)) {
                        $coverPath = 'buku/' . $newFileName;
                        $stmt = $conn->prepare("UPDATE buku SET judul = ?, penulis = ?, kategori = ?, stok = ?, cover_path = ?, deskripsi = ?, penerbit = ?, tahun_terbit = ?, isbn = ?, halaman = ?, bahasa = ? WHERE BukuID = ?");
                        $stmt->bind_param("sssisssisisi", $judul, $penulis, $kategori, $stok, $coverPath, $deskripsi, $penerbit, $tahun_terbit, $isbn, $halaman, $bahasa, $bukuID);
                        $stmt->execute();
                        $stmt->close();
                        header("Location: admin-buku.php");
                        exit;
                    }
                }
            }

            $stmt = $conn->prepare("UPDATE buku SET judul = ?, penulis = ?, kategori = ?, stok = ?, deskripsi = ?, penerbit = ?, tahun_terbit = ?, isbn = ?, halaman = ?, bahasa = ? WHERE BukuID = ?");
            $stmt->bind_param("sssissisisi", $judul, $penulis, $kategori, $stok, $deskripsi, $penerbit, $tahun_terbit, $isbn, $halaman, $bahasa, $bukuID);
            $stmt->execute();
            $stmt->close();
            header("Location: admin-buku.php");
            exit;
        }
    } elseif ($action === 'hapus') {
        $bukuID = (int)($_POST['buku_id'] ?? 0);
        if ($bukuID > 0) {
            $stmt = $conn->prepare("DELETE FROM buku WHERE BukuID = ?");
            $stmt->bind_param("i", $bukuID);
            $stmt->execute();    
            $stmt->close();
            header("Location: admin-buku.php");
            exit;
        }
    }
}

$username = $_SESSION['username'] ?? 'Admin Skaju';

// Ambil data buku dari database
$bukuList = [];
$query = mysqli_query($conn, "SELECT * FROM buku ORDER BY BukuID DESC");
if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        $bukuList[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Buku | Admin Perpustakaan Skaju</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS Kustom Skaju Murni -->
    <link rel="stylesheet" href="style-skaju-murni.css">
    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <style>
        :root {
            --bg-body: #f0f6ff;
            --card-bg: #ffffff;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #dbeafe;
            --yellow-accent: #facc15;
        }

        .dark {
            --bg-body: #0f172a;
            --card-bg: #1e293b;
            --ink: #f1f5f9;
            --muted: #94a3b8;
            --line: #334155;
            --yellow-accent: #facc15;
        }

        body {
            background: var(--bg-body) !important;
            color: var(--ink) !important;
            font-family: var(--font-body);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .site-header {
            background: rgba(255, 255, 255, 0.9) !important;
            border-bottom: 1px solid var(--line) !important;
        }
        .dark .site-header {
            background: rgba(30, 41, 59, 0.9) !important;
        }

        /* Navigasi & Menu Aktif */
        .main-nav a {
            padding: 6px 12px;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        .main-nav a:hover {
            color: #B45309;
            background: rgba(250, 204, 21, 0.15);
        }
        .dark .main-nav a:hover {
            color: var(--yellow-accent) !important;
            background: rgba(250, 204, 21, 0.1) !important;
        }
        .main-nav a.active, .main-nav a[aria-current="page"] {
            color: #2563eb;
            background: rgba(37, 99, 235, 0.1);
            font-weight: 700;
        }
        .dark .main-nav a.active, .dark .main-nav a[aria-current="page"] {
            color: var(--yellow-accent) !important;
            background: rgba(250, 204, 21, 0.15) !important;
        }

        /* KHUSUS MODE GELAP: Judul Utama, H3, dan Header Tabel Jadi Kuning */
        .dark h1,
        .dark h3,
        .dark .card-table-title,
        .dark table.data th {
            color: var(--yellow-accent) !important;
        }

        .card-table {
            background: var(--card-bg) !important;
            border-color: var(--line) !important;
            color: var(--ink) !important;
        }

        table.data th {
            background: rgba(0,0,0,0.02);
            color: var(--muted);
            border-bottom: 1px solid var(--line);
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: .5px;
        }
        .dark table.data th {
            background: #111827 !important;
            border-bottom: 1px solid #334155 !important;
        }
        table.data td {
            border-bottom: 1px solid var(--line);
            color: var(--ink) !important;
        }
        .dark table.data td {
            background: #1e293b !important;
            color: #f1f5f9 !important;
            border-bottom: 1px solid #334155 !important;
        }
        .dark table.data tr:hover td {
            background: #273548 !important;
        }

        .search-input-box {
            width: 100%;
            max-width: 340px;
            padding: 10px 14px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: var(--card-bg);
            color: var(--ink);
            outline: none;
            font-size: 13px;
        }

        .btn-primary-skaju {
            background: linear-gradient(135deg, #1d4ed8, #2563eb, #0ea5e9);
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            transition: .2s;
        }
        .btn-primary-skaju:hover {
            filter: brightness(1.05);
            transform: translateY(-1px);
        }

        .cover-img {
            width: 45px;
            height: 60px;
            object-fit: cover;
            border-radius: 6px;
            background: #e2e8f0;
        }

        .modal-overlay {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 100;
            padding: 20px;
        }
        .modal-card {
            background: var(--card-bg);
            color: var(--ink);
            width: 100%;
            max-width: 520px;
            max-height: 88vh;
            overflow-y: auto;
            border-radius: 16px;
            border: 1px solid var(--line);
            padding: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            animation: modalPop .3s ease;
        }
        @keyframes modalPop {
            from { transform: scale(0.95); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        .modal-group {
            margin-bottom: 14px;
        }
        .modal-group label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: var(--muted);
            margin-bottom: 6px;
        }
        .modal-group input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--card-bg);
            color: var(--ink);
            outline: none;
            font-size: 13px;
        }
        .modal-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--card-bg);
            color: var(--ink);
            outline: none;
            font-size: 13px;
            font-family: inherit;
        }
        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }
    </style>
</head>
<body>

    <!-- Tombol Toggle Mode Terang/Gelap -->
    <div style="position:fixed; top:20px; right:20px; z-index:99;">
        <button id="themeToggle" onclick="toggleTheme()" class="p-3 bg-white dark:bg-slate-800 text-blue-600 dark:text-yellow-400 border border-blue-200 dark:border-slate-700 rounded-full shadow-lg hover:scale-105 transition-all flex items-center justify-center focus:outline-none" aria-label="Toggle Mode" style="width:45px; height:45px; cursor:pointer; border-radius:50%; border:1px solid var(--line); background:var(--card-bg);">
            <svg id="sunIcon" class="hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
            <svg id="moonIcon" class="block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
            </svg>
        </button>
    </div>

    <!-- NAVBAR ADMIN KONSISTEN -->
    <?php 
    $adminNama = $username;
    $activePage = 'buku';
    require __DIR__ . '/Navbar-admin.php'; 
    ?>

    <!-- CONTENT -->
    <main id="atas" class="container" style="flex:1; padding: 36px 0;">
        
        <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap:wrap; gap:16px;">
            <div>
                <h1 style="font-family: var(--font-display); font-size: 26px; font-weight: 800; letter-spacing: -0.5px;">Kelola Data Buku</h1>
                <p style="color: var(--muted); font-size: 13px; margin-top: 4px;">CRUD buku khusus Admin. Tambah, ubah, atau hapus koleksi.</p>
            </div>
            <button onclick="bukaModalTambah()" class="btn-primary-skaju">
                + Tambah Buku
            </button>
        </div>

        <!-- PENCARIAN & TABEL BUKU -->
        <div class="card-table" style="border: 1px solid var(--line); border-radius: 18px; padding: 24px; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03);">
            
            <div style="margin-bottom: 20px;">
                <input type="text" id="searchBuku" placeholder="Cari judul, penulis, atau kategori..." class="search-input-box" onkeyup="filterTabelBuku()">
            </div>

            <div class="table-wrap" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 12px;">
                <table class="data" id="tabelBuku">
                    <thead>
                        <tr>
                            <th>Cover</th>
                            <th>Judul</th>
                            <th>Penulis</th>
                            <th>Kategori</th>
                            <th>Penerbit</th>
                            <th>Tahun</th>
                            <th>Stok</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($bukuList)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 24px; color: var(--muted);">Belum ada koleksi buku di database.</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($bukuList as $buku): ?>
                            <tr>
                                <td>
                                    <img src="<?= htmlspecialchars($buku['cover_path'] ?? 'perpus-images/no-cover.jpg'); ?>" alt="Cover" class="cover-img" onerror="this.src='perpus-images/no-cover.jpg'">
                                </td>
                                <td><strong><?= htmlspecialchars($buku['judul']); ?></strong><br><small style="color:var(--muted);"><?= htmlspecialchars(mb_strimwidth($buku['deskripsi'] ?? '', 0, 60, '...')); ?></small></td>
                                <td><?= htmlspecialchars($buku['penulis']); ?></td>
                                <td><?= htmlspecialchars($buku['kategori']); ?></td>
                                <td><?= htmlspecialchars($buku['penerbit'] ?? '-'); ?></td>
                                <td><?= !empty($buku['tahun_terbit']) ? (int)$buku['tahun_terbit'] : '-'; ?></td>
                                <td><span style="font-weight:700; color: #2563eb;"><?= (int)$buku['stok']; ?></span></td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <button onclick="bukaModalEdit(<?= htmlspecialchars(json_encode($buku)); ?>)" style="padding: 6px 12px; background: #e0f2fe; color: #0369a1; border: none; border-radius: 6px; font-weight: 600; font-size: 11px; cursor: pointer; margin-right: 4px;">Edit</button>
                                    
                                    <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus buku <?= htmlspecialchars($buku['judul']); ?>?')">
                                        <input type="hidden" name="action" value="hapus">
                                        <input type="hidden" name="buku_id" value="<?= $buku['BukuID']; ?>">
                                        <button type="submit" style="padding: 6px 12px; background: #fee2e2; color: #991b1b; border: none; border-radius: 6px; font-weight: 600; font-size: 11px; cursor: pointer;">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </main>

    <!-- MODAL FORM TAMBAH / EDIT BUKU -->
    <div id="modalBuku" class="modal-overlay">
        <div class="modal-card">
            <h3 id="modalTitle" style="font-family: var(--font-display); font-size: 18px; font-weight: 700; margin-bottom: 16px;">Tambah Buku Baru</h3>
            
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="tambah">
                <input type="hidden" name="buku_id" id="formBukuID" value="">

                <div class="modal-group">
                    <label>Judul Buku</label>
                    <input type="text" name="judul" id="inputJudul" placeholder="Contoh: Laskar Pelangi" required>
                </div>

                <div class="modal-group">
                    <label>Penulis</label>
                    <input type="text" name="penulis" id="inputPenulis" placeholder="Contoh: Andrea Hirata" required>
                </div>

                <div class="modal-group">
                    <label>Kategori</label>
                    <input type="text" name="kategori" id="inputKategori" placeholder="Contoh: Fiksi Populer" required>
                </div>

                <div class="modal-group">
                    <label>Stok</label>
                    <input type="number" name="stok" id="inputStok" placeholder="Contoh: 5" min="0" required>
                </div>

                <div class="modal-group">
                    <label>Deskripsi / Sinopsis</label>
                    <textarea name="deskripsi" id="inputDeskripsi" placeholder="Ringkasan isi buku..." rows="3" style="width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:8px;background:var(--card-bg);color:var(--ink);font-size:13px;font-family:inherit;resize:vertical;"></textarea>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div class="modal-group">
                    <label>Penerbit</label>
                    <input type="text" name="penerbit" id="inputPenerbit" placeholder="Contoh: Gramedia">
                </div>
                <div class="modal-group">
                    <label>Tahun terbit</label>
                    <input type="number" name="tahun_terbit" id="inputTahun" placeholder="Contoh: 2020" min="1900" max="2030">
                </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div class="modal-group">
                    <label>ISBN</label>
                    <input type="text" name="isbn" id="inputIsbn" placeholder="Contoh: 978-602-...">
                </div>
                <div class="modal-group">
                    <label>Jumlah halaman</label>
                    <input type="number" name="halaman" id="inputHalaman" placeholder="Contoh: 320" min="0">
                </div>
                </div>

                <div class="modal-group">
                    <label>Bahasa</label>
                    <input type="text" name="bahasa" id="inputBahasa" placeholder="Indonesia" value="Indonesia">
                </div>

                <div class="modal-group">
                    <label>File Cover Buku (Gambar)</label>
                    <input type="file" name="cover_file" id="inputFileCover" accept="image/jpeg,image/png,image/webp" style="padding: 7px; cursor: pointer;">
                    <small style="font-size: 11px; color: var(--muted); display: block; margin-top: 4px;">Format: JPG, PNG, atau WEBP.</small>
                </div>

                <div class="modal-actions">
                    <button type="button" onclick="tutupModal()" style="padding: 9px 16px; background: #f1f5f9; color: #64748b; border: none; border-radius: 8px; font-weight: 600; font-size: 12px; cursor: pointer;">Batal</button>
                    <button type="submit" class="btn-primary-skaju" style="padding: 9px 18px; font-size: 12px;">Simpan Buku</button>
                </div>
            </form>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="site-footer site-footer-navy">

        <div class="container footer-navy-grid">

            <div>

                <a href="#atas" class="footer-navy-brand">
                    <img src="pic/logobuk.jpg" alt="Logo Perpustakaan Skaju" class="footer-navy-logo">
                    <span>
                        <span class="footer-navy-name">Perpustakaan Skaju</span>
                        <span class="footer-navy-sub">SMK Negeri 7 Batam</span>
                    </span>
                </a>

                <p class="footer-navy-desc">
                    Perpustakaan digital sekolah untuk
                    menemukan koleksi buku, informasi,
                    dan kegiatan literasi.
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


            <nav aria-label="Layanan perpustakaan">

                <h2 class="footer-navy-heading">Layanan</h2>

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
                        <a href="admin-transaksi.php" class="footer-navy-link">Kelola transaksi</a>
                    </li>

                    <li>
                        <a href="admin-anggota.php" class="footer-navy-link">Data anggota</a>
                    </li>

                </ul>

            </nav>


            <nav aria-label="Tautan cepat">

                <h2 class="footer-navy-heading">Tautan</h2>

                <ul class="footer-navy-list">

                    <li>
                        <a href="dashboard_admin.php" class="footer-navy-link">Dashboard</a>
                    </li>

                    <li>
                        <a href="admin-buku.php" class="footer-navy-link">Kelola buku</a>
                    </li>

                    <li>
                        <a href="katalog.php" class="footer-navy-link">Katalog buku</a>
                    </li>

                    <li>
                        <a href="index.php" class="footer-navy-link">Beranda</a>
                    </li>

                </ul>

            </nav>

        </div>


        <div class="container footer-navy-bottom">

            <div>
                <p class="footer-navy-title">Perpustakaan Skaju, Platform Digital SMK Negeri 7 Batam</p>
                <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
            </div>

            <a href="#atas" class="footer-navy-top">Kembali ke atas ↑</a>

        </div>

    </footer>

    <script>
        function toggleTheme() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.theme = 'light';
            } else {
                document.documentElement.classList.add('dark');
                localStorage.theme = 'dark';
            }
        }

        function filterTabelBuku() {
            let input = document.getElementById('searchBuku').value.toLowerCase();
            let rows = document.getElementById('tabelBuku').getElementsByTagName('tbody')[0].getElementsByTagName('tr');
            
            for (let i = 0; i < rows.length; i++) {
                let text = rows[i].textContent.toLowerCase();
                rows[i].style.display = text.includes(input) ? '' : 'none';
            }
        }

        const modal = document.getElementById('modalBuku');
        const modalTitle = document.getElementById('modalTitle');
        const formAction = document.getElementById('formAction');
        const formBukuID = document.getElementById('formBukuID');
        const inputJudul = document.getElementById('inputJudul');
        const inputPenulis = document.getElementById('inputPenulis');
        const inputKategori = document.getElementById('inputKategori');
        const inputStok = document.getElementById('inputStok');
        const inputDeskripsi = document.getElementById('inputDeskripsi');
        const inputPenerbit = document.getElementById('inputPenerbit');
        const inputTahun = document.getElementById('inputTahun');
        const inputIsbn = document.getElementById('inputIsbn');
        const inputHalaman = document.getElementById('inputHalaman');
        const inputBahasa = document.getElementById('inputBahasa');

        function bukaModalTambah() {
            modalTitle.textContent = "Tambah Buku Baru";
            formAction.value = "tambah";
            formBukuID.value = "";
            inputJudul.value = "";
            inputPenulis.value = "";
            inputKategori.value = "";
            inputStok.value = "";
            inputDeskripsi.value = "";
            inputPenerbit.value = "";
            inputTahun.value = "";
            inputIsbn.value = "";
            inputHalaman.value = "";
            inputBahasa.value = "Indonesia";
            document.getElementById('inputFileCover').value = "";
            modal.style.display = "flex";
        }

        function bukaModalEdit(buku) {
            modalTitle.textContent = "Edit Data Buku";
            formAction.value = "edit";
            formBukuID.value = buku.BukuID;
            inputJudul.value = buku.judul;
            inputPenulis.value = buku.penulis;
            inputKategori.value = buku.kategori;
            inputStok.value = buku.stok;
            inputDeskripsi.value = buku.deskripsi || "";
            inputPenerbit.value = buku.penerbit || "";
            inputTahun.value = buku.tahun_terbit || "";
            inputIsbn.value = buku.isbn || "";
            inputHalaman.value = buku.halaman || "";
            inputBahasa.value = buku.bahasa || "Indonesia";
            document.getElementById('inputFileCover').value = "";
            modal.style.display = "flex";
        }

        function tutupModal() {
            modal.style.display = "none";
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                tutupModal();
            }
        }
    </script>
</body>
</html>