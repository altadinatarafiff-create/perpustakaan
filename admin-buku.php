<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/cover_helper.php';
require_once __DIR__ . '/genre_helper.php';

require_once __DIR__ . '/mobile_guard.php';
skaju_jaga_mobile('mobile/admin-buku.php');

// Cek autentikasi admin
$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'admin') {
    header("Location: login.php");
    exit;
}

// Proses simpan data (Tambah / Edit / Hapus)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $judul = trim($_POST['judul'] ?? '');
        $penulis = ucwords(strtolower(trim($_POST['penulis'] ?? '')));
        $kategoriTeks = genre_rapikan($_POST['kategori_teks'] ?? '');
        $stok = (int)($_POST['stok'] ?? 0);
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $penerbit = trim($_POST['penerbit'] ?? '');
        $tahun_terbit = !empty($_POST['tahun_terbit']) ? (int)$_POST['tahun_terbit'] : 0;
        $isbn = trim($_POST['isbn'] ?? '');
        $halaman = !empty($_POST['halaman']) ? (int)$_POST['halaman'] : 0;
        $bahasa = trim($_POST['bahasa'] ?? 'Indonesia');
        if ($bahasa === '') $bahasa = 'Indonesia';
        $coverPath = 'perpus-images/no-cover.svg';
        $coverData = null;
        $coverMime = null;
        $coverUpdated = null;
        $pesanCover = '';

        if (isset($_FILES['cover_file']) && $_FILES['cover_file']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['cover_file']['tmp_name'];
            $fileName = $_FILES['cover_file']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            $maxCoverSize = 2 * 1024 * 1024; // 2 MB

            if (in_array($fileExtension, $allowedExtensions, true) && filesize($fileTmpPath) <= $maxCoverSize) {
                $uploadFileDir = __DIR__ . '/buku/';
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }
                $newFileName = md5(time() . $fileName . bin2hex(random_bytes(4))) . '.' . $fileExtension;
                $dest_path = $uploadFileDir . $newFileName;

                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $coverMime = skaju_cover_mime($dest_path);
                    $coverData = $coverMime !== null ? file_get_contents($dest_path) : null;
                    if ($coverData === false || $coverMime === null) {
                        @unlink($dest_path);
                        $coverData = null;
                        $coverMime = null;
                        $pesanCover = 'File cover tidak valid. Buku tetap disimpan tanpa cover.';
                    } else {
                        $coverPath = 'buku/' . $newFileName;
                        $coverUpdated = time();
                    }
                } else {
                    $pesanCover = 'Gagal menyimpan file cover. Buku tetap disimpan tanpa cover.';
                }
            } else {
                $pesanCover = 'Cover harus JPG/PNG/WEBP dan maksimal 2 MB. Buku tetap disimpan tanpa cover.';
            }
        } elseif (isset($_FILES['cover_file']) && $_FILES['cover_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $pesanCover = 'Cover gagal diunggah (kode ' . (int)$_FILES['cover_file']['error'] . '). Buku tetap disimpan tanpa cover.';
        }

        if (!empty($judul) && !empty($penulis)) {
            $stmt = $conn->prepare("INSERT INTO buku (judul, penulis, kategori, stok, cover_path, cover_data, cover_mime, cover_updated, deskripsi, penerbit, tahun_terbit, isbn, halaman, bahasa) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssisssissisis", $judul, $penulis, $kategoriTeks, $stok, $coverPath, $coverData, $coverMime, $coverUpdated, $deskripsi, $penerbit, $tahun_terbit, $isbn, $halaman, $bahasa);
            $stmt->execute();
            $stmt->close();

            $redirect = 'admin-buku.php';
            if ($pesanCover !== '') {
                $redirect .= '?cover_error=' . urlencode($pesanCover);
            }
            header("Location: " . $redirect);
            exit;
        }
    } elseif ($action === 'edit') {
        $bukuID = (int)($_POST['buku_id'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $penulis = ucwords(strtolower(trim($_POST['penulis'] ?? '')));
        $kategoriTeks = genre_rapikan($_POST['kategori_teks'] ?? '');
        $stok = (int)($_POST['stok'] ?? 0);
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $penerbit = trim($_POST['penerbit'] ?? '');
        $tahun_terbit = !empty($_POST['tahun_terbit']) ? (int)$_POST['tahun_terbit'] : 0;
        $isbn = trim($_POST['isbn'] ?? '');
        $halaman = !empty($_POST['halaman']) ? (int)$_POST['halaman'] : 0;
        $bahasa = trim($_POST['bahasa'] ?? 'Indonesia');
        if ($bahasa === '') $bahasa = 'Indonesia';

        if ($bukuID > 0 && !empty($judul) && !empty($penulis)) {
            $pesanCover = '';

            if (isset($_FILES['cover_file']) && $_FILES['cover_file']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['cover_file']['tmp_name'];
                $fileName = $_FILES['cover_file']['name'];
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                $maxCoverSize = 2 * 1024 * 1024; // 2 MB

                if (in_array($fileExtension, $allowedExtensions, true) && filesize($fileTmpPath) <= $maxCoverSize) {
                    $uploadFileDir = __DIR__ . '/buku/';
                    if (!is_dir($uploadFileDir)) {
                        mkdir($uploadFileDir, 0755, true);
                    }
                    $newFileName = md5(time() . $fileName . bin2hex(random_bytes(4))) . '.' . $fileExtension;
                    $dest_path = $uploadFileDir . $newFileName;

                    if (move_uploaded_file($fileTmpPath, $dest_path)) {
                        $coverMime = skaju_cover_mime($dest_path);
                        $coverData = $coverMime !== null ? file_get_contents($dest_path) : null;
                        if ($coverData !== false && $coverMime !== null) {
                            $coverPath = 'buku/' . $newFileName;
                            $coverUpdated = time();
                            $stmt = $conn->prepare("UPDATE buku SET judul = ?, penulis = ?, kategori = ?, stok = ?, cover_path = ?, cover_data = ?, cover_mime = ?, cover_updated = ?, deskripsi = ?, penerbit = ?, tahun_terbit = ?, isbn = ?, halaman = ?, bahasa = ? WHERE BukuID = ?");
                            $stmt->bind_param("sssisssissisisi", $judul, $penulis, $kategoriTeks, $stok, $coverPath, $coverData, $coverMime, $coverUpdated, $deskripsi, $penerbit, $tahun_terbit, $isbn, $halaman, $bahasa, $bukuID);
                            $stmt->execute();
                            $stmt->close();
                            header("Location: admin-buku.php");
                            exit;
                        }

                        @unlink($dest_path);
                        $pesanCover = 'File cover tidak valid. Perubahan lain tetap disimpan tanpa mengganti cover.';
                    } else {
                        $pesanCover = 'Gagal menyimpan file cover. Perubahan lain tetap disimpan tanpa mengganti cover.';
                    }
                } else {
                    $pesanCover = 'Cover harus JPG/PNG/WEBP dan maksimal 2 MB. Perubahan lain tetap disimpan tanpa mengganti cover.';
                }
            } elseif (isset($_FILES['cover_file']) && $_FILES['cover_file']['error'] !== UPLOAD_ERR_NO_FILE) {
                $pesanCover = 'Cover gagal diunggah (kode ' . (int)$_FILES['cover_file']['error'] . '). Perubahan lain tetap disimpan tanpa mengganti cover.';
            }

            $stmt = $conn->prepare("UPDATE buku SET judul = ?, penulis = ?, kategori = ?, stok = ?, deskripsi = ?, penerbit = ?, tahun_terbit = ?, isbn = ?, halaman = ?, bahasa = ? WHERE BukuID = ?");
            $stmt->bind_param("sssissisisi", $judul, $penulis, $kategoriTeks, $stok, $deskripsi, $penerbit, $tahun_terbit, $isbn, $halaman, $bahasa, $bukuID);
            $stmt->execute();
            $stmt->close();

            $redirect = 'admin-buku.php';
            if ($pesanCover !== '') {
                $redirect .= '?cover_error=' . urlencode($pesanCover);
            }
            header("Location: " . $redirect);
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
$query = mysqli_query($conn, "SELECT BukuID, judul, penulis, kategori, stok, cover_path, cover_mime, cover_updated, is_pilihan, deskripsi, penerbit, tahun_terbit, isbn, halaman, bahasa FROM buku ORDER BY BukuID DESC");
if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        $bukuList[] = $row;
    }
}

// Daftar genre yang sudah dipakai, untuk saran saat mengetik genre baru.
$genreOptions = [];
foreach ($bukuList as $b) {
    foreach (genre_pecah($b['kategori'] ?? '') as $slugGenre => $namaGenre) {
        $genreOptions[$slugGenre] = $namaGenre;
    }
}
ksort($genreOptions);
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Buku | Skaju Pustaka</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
            --yellow-accent: #FBBF24;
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
            --yellow-accent: #FBBF24;
        }

        body {
            background: var(--bg-body) !important;
            color: var(--ink) !important;
            font-family: var(--font-body);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* KHUSUS MODE GELAP: Aksen Kuning */
        html.dark h1,
        html.dark-mode h1,
        html.dark h3,
        html.dark-mode h3,
        html.dark .card-table-title,
        html.dark-mode .card-table-title,
        html.dark table.data th,
        html.dark-mode table.data th,
        html.dark .footer-navy-heading,
        html.dark-mode .footer-navy-heading {
            color: var(--yellow-accent) !important;
        }

        .card-table {
            background: var(--card-bg) !important;
            border-color: var(--line) !important;
            color: var(--ink) !important;
            width: 100%;
            box-sizing: border-box;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
        }

        table.data th {
            background: rgba(15, 23, 42, 0.04);
            color: var(--muted);
            border-bottom: 1px solid var(--line);
            text-transform: uppercase;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .5px;
            padding: 14px 18px;
        }

        table.data td {
            border-bottom: 1px solid var(--line);
            color: var(--ink) !important;
            padding: 14px 18px;
            font-size: 13px;
        }

        html.dark .table-wrap,
        html.dark-mode .table-wrap {
            background: #101B30 !important;
            border-color: #1E3A5F !important;
        }

        html.dark table.data th,
        html.dark-mode table.data th {
            background: #0B132B !important;
            border-bottom-color: #1E3A5F !important;
        }

        html.dark table.data td,
        html.dark-mode table.data td {
            background: #14233C !important;
            border-bottom-color: rgba(30, 58, 95, 0.6) !important;
            color: #E2E8F0 !important;
        }

        html.dark table.data tr:hover td,
        html.dark-mode table.data tr:hover td {
            background: #1B2E4F !important;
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
            box-sizing: border-box;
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
            display: inline-flex;
            align-items: center;
            justify-content: center;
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
            box-sizing: border-box;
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
            box-sizing: border-box;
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

        .modal-group input,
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
            box-sizing: border-box;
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

    <!-- NAVBAR ADMIN KONSISTEN -->
    <?php 
    $adminNama = $username;
    $activePage = 'buku';
    require __DIR__ . '/navbar-admin.php'; 
    ?>

    <!-- CONTENT -->
    <main id="atas" class="container" style="flex:1; width:100%; max-width:1200px; margin:0 auto; padding: 32px 16px; box-sizing:border-box;">
        
        <?php if (!empty($_GET['cover_error'])): ?>
            <div class="alert-box error" style="margin-bottom:16px; padding:12px 14px; border-radius:10px; background:#fef2f2; color:#991b1b; border:1px solid #fecaca; font-size:13px;"><?= htmlspecialchars((string)$_GET['cover_error']); ?></div>
        <?php endif; ?>

        <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap:wrap; gap:16px;">
            <div>
                <h1 style="font-family: var(--font-display); font-size: 26px; font-weight: 800; letter-spacing: -0.5px; margin: 0 0 4px;">Kelola Data Buku</h1>
                <p style="color: var(--muted); font-size: 13px; margin: 0;">CRUD buku khusus Admin. Tambah, ubah, atau hapus koleksi.</p>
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

            <div class="table-wrap cards-mobile cards-mobile--book" style="overflow-x: auto; border: 1px solid var(--line); border-radius: 14px; width: 100%;">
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
                                    <img src="<?= htmlspecialchars(skaju_cover_url($buku)); ?>" alt="Cover" class="cover-img" onerror="this.onerror=null;this.src='<?= skaju_cover_fallback(); ?>'">
                                </td>
                                <td><strong><?= htmlspecialchars($buku['judul']); ?></strong><br><small style="color:var(--muted);"><?= htmlspecialchars(mb_strimwidth($buku['deskripsi'] ?? '', 0, 60, '...')); ?></small></td>
                                <td><?= htmlspecialchars($buku['penulis']); ?></td>
                                <td>
                                    <?php
                                    $genreBuku = genre_pecah($buku['kategori'] ?? '');
                                    if (empty($genreBuku)) {
                                        echo '<span style="font-size:11px;color:var(--muted);">-</span>';
                                    } else {
                                        foreach ($genreBuku as $namaGenre) {
                                            echo '<span style="display:inline-block;padding:3px 8px;border-radius:12px;font-size:11px;font-weight:700;background:#eef4ff;color:#2454dc;border:1px solid #c7d7f7;margin-right:4px;margin-bottom:4px;">' . htmlspecialchars($namaGenre) . '</span>';
                                        }
                                    }
                                    ?>
                                </td>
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
                    <label for="inputKategoriTeks">Kategori / Genre</label>
                    <input type="text" name="kategori_teks" id="inputKategoriTeks" list="daftarGenre" placeholder="Contoh: Thriller, Psikologis" autocomplete="off">
                    <datalist id="daftarGenre">
                        <?php foreach ($genreOptions as $namaGenre): ?>
                        <option value="<?= htmlspecialchars($namaGenre); ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                    <small style="font-size:11px;color:var(--muted);">Pisahkan dengan koma bila lebih dari satu. Genre baru otomatis muncul di filter katalog.</small>
                </div>

                <div class="modal-group">
                    <label>Stok</label>
                    <input type="number" name="stok" id="inputStok" placeholder="Contoh: 5" min="0" required>
                </div>

                <div class="modal-group">
                    <label>Deskripsi / Sinopsis</label>
                    <textarea name="deskripsi" id="inputDeskripsi" placeholder="Ringkasan isi buku..." rows="3" style="resize:vertical;"></textarea>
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

    <!-- FOOTER NAVY LENGKAP 3 KOLOM ADMIN -->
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
                        <a href="admin-transaksi.php" class="footer-navy-link">Kelola transaksi</a>
                    </li>
                    <li>
                        <a href="admin-pengguna.php" class="footer-navy-link">Data Siswa</a>
                    </li>
                </ul>
            </nav>

            <!-- Kolom 3: Tautan -->
            <nav aria-label="Tautan cepat">
                <h2 class="footer-navy-heading">TAUTAN</h2>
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

        <!-- Bagian Bottom Copyright & Tombol Kembali ke Atas -->
        <div class="container footer-navy-bottom" style="margin-top:35px; padding:20px 0;">
            <div>
                <p class="footer-navy-title">Skaju Pustaka, Platform Digital SMK Negeri 7 Batam</p>
                <p class="footer-navy-copy">&copy; 2026 <strong>KK KELOMPOK 3</strong>, Pembimbing: <strong>Debby Fransurya, S.Kom., Gr.</strong></p>
            </div>
            <a href="#atas" class="footer-navy-top" style="text-decoration:none;">Kembali ke atas &uarr;</a>
        </div>
    </footer>

    <!-- SCRIPT TEMA & MODAL -->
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
        const inputKategoriTeks = document.getElementById('inputKategoriTeks');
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
            inputKategoriTeks.value = "";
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
            inputKategoriTeks.value = buku.kategori || "";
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