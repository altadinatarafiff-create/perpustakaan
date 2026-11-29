<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../cover_helper.php';
require_once __DIR__ . '/../genre_helper.php';
require_once __DIR__ . '/helper.php';

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'admin') {
    header("Location: login.php");
    exit;
}

$pesan = '';
$tipePesan = '';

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
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && filesize($fileTmpPath) <= 2 * 1024 * 1024) {
                $uploadDir = __DIR__ . '/../buku/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $newFile = md5(time() . $fileName . bin2hex(random_bytes(4))) . '.' . $ext;
                $dest = $uploadDir . $newFile;
                if (move_uploaded_file($fileTmpPath, $dest)) {
                    $coverMime = skaju_cover_mime($dest);
                    $coverData = $coverMime !== null ? file_get_contents($dest) : null;
                    if ($coverData === false || $coverMime === null) {
                        @unlink($dest);
                        $coverData = null;
                        $coverMime = null;
                        $pesanCover = 'File cover tidak valid. Buku disimpan tanpa cover.';
                    } else {
                        $coverPath = 'buku/' . $newFile;
                        $coverUpdated = time();
                    }
                }
            } else {
                $pesanCover = 'Cover harus JPG/PNG/WEBP maksimal 2 MB.';
            }
        }

        if ($judul !== '' && $penulis !== '') {
            $stmt = $conn->prepare("INSERT INTO buku (judul, penulis, kategori, stok, cover_path, cover_data, cover_mime, cover_updated, deskripsi, penerbit, tahun_terbit, isbn, halaman, bahasa) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssisssissisis", $judul, $penulis, $kategoriTeks, $stok, $coverPath, $coverData, $coverMime, $coverUpdated, $deskripsi, $penerbit, $tahun_terbit, $isbn, $halaman, $bahasa);
            $stmt->execute();
            $stmt->close();
            $redir = 'admin-buku.php?ok=' . urlencode($pesanCover !== '' ? $pesanCover : 'Buku baru berhasil ditambahkan.');
            header("Location: " . $redir);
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

        if ($bukuID > 0 && $judul !== '' && $penulis !== '') {
            $coverUpdatedOk = false;
            if (isset($_FILES['cover_file']) && $_FILES['cover_file']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['cover_file']['tmp_name'];
                $fileName = $_FILES['cover_file']['name'];
                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && filesize($fileTmpPath) <= 2 * 1024 * 1024) {
                    $uploadDir = __DIR__ . '/../buku/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $newFile = md5(time() . $fileName . bin2hex(random_bytes(4))) . '.' . $ext;
                    $dest = $uploadDir . $newFile;
                    if (move_uploaded_file($fileTmpPath, $dest)) {
                        $coverMime = skaju_cover_mime($dest);
                        $coverData = $coverMime !== null ? file_get_contents($dest) : null;
                        if ($coverData !== false && $coverMime !== null) {
                            $coverPath = 'buku/' . $newFile;
                            $coverUpdated = time();
                            $stmt = $conn->prepare("UPDATE buku SET judul = ?, penulis = ?, kategori = ?, stok = ?, cover_path = ?, cover_data = ?, cover_mime = ?, cover_updated = ?, deskripsi = ?, penerbit = ?, tahun_terbit = ?, isbn = ?, halaman = ?, bahasa = ? WHERE BukuID = ?");
                            $stmt->bind_param("sssisssissisisi", $judul, $penulis, $kategoriTeks, $stok, $coverPath, $coverData, $coverMime, $coverUpdated, $deskripsi, $penerbit, $tahun_terbit, $isbn, $halaman, $bahasa, $bukuID);
                            $stmt->execute();
                            $stmt->close();
                            $coverUpdatedOk = true;
                        } else {
                            @unlink($dest);
                        }
                    }
                }
            }
            if (!$coverUpdatedOk) {
                $stmt = $conn->prepare("UPDATE buku SET judul = ?, penulis = ?, kategori = ?, stok = ?, deskripsi = ?, penerbit = ?, tahun_terbit = ?, isbn = ?, halaman = ?, bahasa = ? WHERE BukuID = ?");
                $stmt->bind_param("sssissisisi", $judul, $penulis, $kategoriTeks, $stok, $deskripsi, $penerbit, $tahun_terbit, $isbn, $halaman, $bahasa, $bukuID);
                $stmt->execute();
                $stmt->close();
            }
            header("Location: admin-buku.php?ok=" . urlencode('Data buku berhasil diperbarui.'));
            exit;
        }
    } elseif ($action === 'hapus') {
        $bukuID = (int)($_POST['buku_id'] ?? 0);
        if ($bukuID > 0) {
            try {
                $stmt = $conn->prepare("DELETE FROM buku WHERE BukuID = ?");
                $stmt->bind_param("i", $bukuID);
                $stmt->execute();
                $stmt->close();
                header("Location: admin-buku.php?ok=" . urlencode('Buku berhasil dihapus.'));
                exit;
            } catch (Throwable $e) {
                header("Location: admin-buku.php?err=" . urlencode('Buku tidak bisa dihapus karena masih terkait riwayat peminjaman.'));
                exit;
            }
        }
    }
}

if (!empty($_GET['ok'])) {
    $pesan = (string)$_GET['ok'];
    $tipePesan = 'success';
} elseif (!empty($_GET['err'])) {
    $pesan = (string)$_GET['err'];
    $tipePesan = 'error';
}

$bukuList = [];
$query = mysqli_query($conn, "SELECT BukuID, judul, penulis, kategori, stok, cover_path, cover_mime, cover_updated, is_pilihan, deskripsi, penerbit, tahun_terbit, isbn, halaman, bahasa FROM buku ORDER BY BukuID DESC");
if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        $bukuList[] = $row;
    }
}

$pageTitle = 'Data Buku';
$activePage = 'admin';
include 'header.php';
?>

<div class="m-page">
    <div class="m-back-row">
        <a href="admin.php" class="m-btn m-btn-ghost m-btn-sm" style="padding-left: 0;">
            <i class="bi bi-arrow-left"></i>
            <span>Panel Admin</span>
        </a>
        <span style="font-size: 12px; font-weight: 600; color: var(--muted);"><?= count($bukuList) ?> buku</span>
    </div>

    <div class="m-section-title" style="margin-top: 0;">Kelola Data Buku</div>

    <?php if ($pesan !== ''): ?>
        <div class="m-alert <?= $tipePesan === 'success' ? 'm-alert-success' : 'm-alert-error' ?>">
            <i class="bi <?= $tipePesan === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i>
            <span><?= mAman($pesan) ?></span>
        </div>
    <?php endif; ?>

    <!-- TAMBAH BUKU -->
    <details class="m-details">
        <summary>
            <span>Tambah Buku Baru</span>
            <i class="bi bi-plus-lg"></i>
        </summary>
        <div class="m-details-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="tambah">
                <div class="m-form-group">
                    <label class="m-form-label">Judul Buku</label>
                    <input type="text" name="judul" class="m-form-input" required>
                </div>
                <div class="m-form-row-2">
                    <div class="m-form-group">
                        <label class="m-form-label">Penulis</label>
                        <input type="text" name="penulis" class="m-form-input" required>
                    </div>
                    <div class="m-form-group">
                        <label class="m-form-label">Stok</label>
                        <input type="number" name="stok" min="0" value="1" class="m-form-input" required>
                    </div>
                </div>
                <div class="m-form-group">
                    <label class="m-form-label">Kategori / Genre</label>
                    <input type="text" name="kategori_teks" class="m-form-input" placeholder="Contoh: Novel, Fiksi Populer">
                </div>
                <div class="m-form-row-2">
                    <div class="m-form-group">
                        <label class="m-form-label">Penerbit</label>
                        <input type="text" name="penerbit" class="m-form-input">
                    </div>
                    <div class="m-form-group">
                        <label class="m-form-label">Tahun Terbit</label>
                        <input type="number" name="tahun_terbit" class="m-form-input">
                    </div>
                </div>
                <div class="m-form-row-2">
                    <div class="m-form-group">
                        <label class="m-form-label">ISBN</label>
                        <input type="text" name="isbn" class="m-form-input">
                    </div>
                    <div class="m-form-group">
                        <label class="m-form-label">Halaman</label>
                        <input type="number" name="halaman" class="m-form-input">
                    </div>
                </div>
                <div class="m-form-group">
                    <label class="m-form-label">Bahasa</label>
                    <input type="text" name="bahasa" value="Indonesia" class="m-form-input">
                </div>
                <div class="m-form-group">
                    <label class="m-form-label">Cover Buku (JPG/PNG/WEBP, maks 2MB)</label>
                    <input type="file" name="cover_file" accept=".jpg,.jpeg,.png,.webp" class="m-form-input" style="padding-top: 9px;">
                </div>
                <div class="m-form-group">
                    <label class="m-form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="m-form-textarea"></textarea>
                </div>
                <button type="submit" class="m-btn m-btn-primary m-btn-block">Simpan Buku</button>
            </form>
        </div>
    </details>

    <!-- SEARCH -->
    <div class="m-search">
        <i class="bi bi-search m-search-icon"></i>
        <input type="text" id="bukuSearch" class="m-search-input" placeholder="Cari judul, penulis, kategori...">
    </div>

    <!-- DAFTAR BUKU -->
    <div id="adminBukuList">
        <?php foreach ($bukuList as $b):
            $id = (int)$b['BukuID'];
        ?>
        <div class="m-table-card buku-item" data-search="<?= mAman(strtolower($b['judul'] . ' ' . $b['penulis'] . ' ' . $b['kategori'])) ?>">
            <div style="display: flex; gap: 12px; align-items: flex-start;">
                <a href="detail-buku.php?id=<?= $id ?>">
                    <img src="<?= mAman(mCoverUrl($b)) ?>" alt="Cover <?= mAman($b['judul']) ?>" class="m-thumb" loading="lazy" onerror="this.onerror=null;this.src='<?= mAman(mCoverFallback()) ?>'">
                </a>
                <div style="flex: 1; min-width: 0;">
                    <div style="font-weight: 700; font-size: 14px; line-height: 1.3; margin-bottom: 2px;">
                        <?= mAman($b['judul']) ?>
                    </div>
                    <div style="font-size: 12px; color: var(--muted); margin-bottom: 6px;">
                        <?= mAman($b['penulis']) ?> &middot; <?= mAman($b['kategori'] ?: 'Umum') ?>
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                        <span class="m-pill <?= (int)$b['stok'] > 0 ? 'm-pill-green' : 'm-pill-red' ?>">
                            Stok <?= (int)$b['stok'] ?>
                        </span>
                        <?php if ((int)$b['is_pilihan'] === 1): ?>
                            <span class="m-pill m-pill-blue">Pilihan</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <details style="margin-top: 10px; padding-top: 8px; border-top: 1px solid var(--line);">
                <summary style="cursor: pointer; font-size: 12.5px; font-weight: 700; color: var(--primary); list-style: none; display: flex; justify-content: space-between; align-items: center;">
                    <span>Edit / Hapus Buku</span>
                    <i class="bi bi-chevron-down"></i>
                </summary>
                <form method="POST" enctype="multipart/form-data" style="margin-top: 10px;">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="buku_id" value="<?= $id ?>">
                    <div class="m-form-group">
                        <label class="m-form-label">Judul</label>
                        <input type="text" name="judul" class="m-form-input" value="<?= mAman($b['judul']) ?>" required>
                    </div>
                    <div class="m-form-row-2">
                        <div class="m-form-group">
                            <label class="m-form-label">Penulis</label>
                            <input type="text" name="penulis" class="m-form-input" value="<?= mAman($b['penulis']) ?>" required>
                        </div>
                        <div class="m-form-group">
                            <label class="m-form-label">Stok</label>
                            <input type="number" name="stok" min="0" class="m-form-input" value="<?= (int)$b['stok'] ?>" required>
                        </div>
                    </div>
                    <div class="m-form-group">
                        <label class="m-form-label">Kategori</label>
                        <input type="text" name="kategori_teks" class="m-form-input" value="<?= mAman($b['kategori']) ?>">
                    </div>
                    <div class="m-form-row-2">
                        <div class="m-form-group">
                            <label class="m-form-label">Penerbit</label>
                            <input type="text" name="penerbit" class="m-form-input" value="<?= mAman($b['penerbit'] ?? '') ?>">
                        </div>
                        <div class="m-form-group">
                            <label class="m-form-label">Tahun</label>
                            <input type="number" name="tahun_terbit" class="m-form-input" value="<?= !empty($b['tahun_terbit']) ? (int)$b['tahun_terbit'] : '' ?>">
                        </div>
                    </div>
                    <div class="m-form-row-2">
                        <div class="m-form-group">
                            <label class="m-form-label">ISBN</label>
                            <input type="text" name="isbn" class="m-form-input" value="<?= mAman($b['isbn'] ?? '') ?>">
                        </div>
                        <div class="m-form-group">
                            <label class="m-form-label">Halaman</label>
                            <input type="number" name="halaman" class="m-form-input" value="<?= !empty($b['halaman']) ? (int)$b['halaman'] : '' ?>">
                        </div>
                    </div>
                    <div class="m-form-group">
                        <label class="m-form-label">Bahasa</label>
                        <input type="text" name="bahasa" class="m-form-input" value="<?= mAman($b['bahasa'] ?? 'Indonesia') ?>">
                    </div>
                    <div class="m-form-group">
                        <label class="m-form-label">Ganti Cover (opsional)</label>
                        <input type="file" name="cover_file" accept=".jpg,.jpeg,.png,.webp" class="m-form-input" style="padding-top: 9px;">
                    </div>
                    <div class="m-form-group">
                        <label class="m-form-label">Deskripsi</label>
                        <textarea name="deskripsi" class="m-form-textarea"><?= mAman($b['deskripsi'] ?? '') ?></textarea>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <button type="submit" class="m-btn m-btn-primary m-btn-sm" style="flex: 1;">Simpan Perubahan</button>
                        <button type="submit" form="hapusBuku<?= $id ?>" class="m-btn m-btn-danger-outline m-btn-sm" onclick="return confirm('Hapus buku ini?')">Hapus</button>
                    </div>
                </form>
                <form method="POST" id="hapusBuku<?= $id ?>" style="display: none;">
                    <input type="hidden" name="action" value="hapus">
                    <input type="hidden" name="buku_id" value="<?= $id ?>">
                </form>
            </details>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
document.getElementById('bukuSearch').addEventListener('input', function() {
    var q = this.value.toLowerCase().trim();
    document.querySelectorAll('.buku-item').forEach(function(el) {
        el.style.display = (!q || (el.dataset.search || '').includes(q)) ? '' : 'none';
    });
});
</script>

<?php include 'footer.php'; ?>
