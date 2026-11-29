<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_notif.php';
require_once __DIR__ . '/helper.php';

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (($_SESSION['login'] ?? false) !== true || $role !== 'admin') {
    header('Location: login.php');
    exit;
}

$pesan = '';
$jenisPesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPengembalian = (int)($_POST['pengembalian_id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if ($idPengembalian <= 0 || !in_array($aksi, ['terima', 'tolak'], true)) {
        $pesan = 'Permintaan tidak valid.';
        $jenisPesan = 'error';
    } else {
        $transaksiAktif = false;
        try {
            $conn->begin_transaction();
            $transaksiAktif = true;

            $stmt = $conn->prepare("SELECT PeminjamanID, UserID, status FROM permintaan_pengembalian WHERE PengembalianID = ? FOR UPDATE");
            $stmt->bind_param('i', $idPengembalian);
            $stmt->execute();
            $stmt->bind_result($idPeminjaman, $idSiswaPemohon, $statusPermintaan);
            $permintaanDitemukan = $stmt->fetch();
            $stmt->close();

            if (!$permintaanDitemukan || strtolower((string)$statusPermintaan) !== 'pending') {
                $conn->rollback();
                $transaksiAktif = false;
                $pesan = 'Permintaan tidak ditemukan atau sudah diproses.';
                $jenisPesan = 'error';
            } elseif ($aksi === 'terima') {
                $stmt = $conn->prepare("SELECT p.BukuID, p.UserID, p.tgl_jatuh_tempo, p.status_peminjaman, b.judul FROM peminjaman p INNER JOIN buku b ON b.BukuID = p.BukuID WHERE p.PeminjamanID = ? FOR UPDATE");
                $stmt->bind_param('i', $idPeminjaman);
                $stmt->execute();
                $stmt->bind_result($bukuID, $idPeminjam, $tglJatuhTempo, $statusPinjam, $judulBuku);
                $peminjamanDitemukan = $stmt->fetch();
                $stmt->close();

                if (!$peminjamanDitemukan || strtolower((string)$statusPinjam) !== 'dipinjam') {
                    $stmt = $conn->prepare("UPDATE permintaan_pengembalian SET status = 'ditolak', catatan_admin = 'Ditutup otomatis: peminjaman sudah tidak aktif.', tanggal_keputusan = NOW() WHERE PengembalianID = ?");
                    $stmt->bind_param('i', $idPengembalian);
                    $stmt->execute();
                    $stmt->close();
                    $conn->commit();
                    $transaksiAktif = false;
                    $pesan = 'Peminjaman sudah tidak aktif, pengajuan ditutup otomatis.';
                    $jenisPesan = 'info';
                } else {
                    $stmt = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'kembali', tgl_kembali = CURDATE() WHERE PeminjamanID = ?");
                    $stmt->bind_param('i', $idPeminjaman);
                    $stmt->execute();
                    $stmt->close();

                    $conn->query("UPDATE buku SET stok = stok + 1 WHERE BukuID = " . (int)$bukuID);

                    $tglHariIni = date('Y-m-d');
                    if (!empty($tglJatuhTempo) && $tglHariIni <= $tglJatuhTempo) {
                        kelolaPoinSiswa($conn, (int)$idPeminjam, 2, "Pengembalian buku tepat waktu");
                    } else {
                        kelolaPoinSiswa($conn, (int)$idPeminjam, -3, "Terlambat mengembalikan buku");
                    }

                    $stmt = $conn->prepare("UPDATE permintaan_pengembalian SET status = 'diterima', tanggal_keputusan = NOW() WHERE PengembalianID = ?");
                    $stmt->bind_param('i', $idPengembalian);
                    $stmt->execute();
                    $stmt->close();

                    $conn->commit();
                    $transaksiAktif = false;
                    $pesan = 'Pengembalian buku "' . $judulBuku . '" dikonfirmasi.';
                    $jenisPesan = 'success';
                }
            } else {
                $statusBaru = 'ditolak';
                $stmt = $conn->prepare("UPDATE permintaan_pengembalian SET status = ?, tanggal_keputusan = NOW() WHERE PengembalianID = ?");
                $stmt->bind_param('si', $statusBaru, $idPengembalian);
                $stmt->execute();
                $stmt->close();

                kirimNotifSiswa(
                    $conn,
                    (int)$idSiswaPemohon,
                    'Pengajuan Pengembalian Ditolak',
                    'Pengajuan pengembalian buku kamu ditolak admin. Buku masih tercatat dipinjam, silakan konfirmasi ke ruang perpustakaan.',
                    'bahaya',
                    '/perpustakaan/peminjaman-siswa.php'
                );
                $conn->commit();
                $transaksiAktif = false;
                $pesan = 'Pengajuan pengembalian berhasil ditolak.';
                $jenisPesan = 'success';
            }
        } catch (Throwable $e) {
            if ($transaksiAktif) @$conn->rollback();
            $pesan = 'Terjadi kesalahan saat memproses pengajuan.';
            $jenisPesan = 'error';
        }
    }
}

$dataPengembalian = [];
$sql = "
    SELECT pg.PengembalianID, pg.PeminjamanID, pg.UserID, pg.tanggal_pengajuan, pg.status,
           p.tgl_pinjam, p.tgl_jatuh_tempo, p.status_peminjaman,
           b.BukuID, b.judul, b.cover_path, b.cover_mime, b.cover_updated,
           u.nama AS nama_siswa
    FROM permintaan_pengembalian AS pg
    INNER JOIN peminjaman AS p ON p.PeminjamanID = pg.PeminjamanID
    INNER JOIN buku AS b ON b.BukuID = p.BukuID
    LEFT JOIN user AS u ON u.UserID = pg.UserID
    ORDER BY CASE WHEN pg.status = 'pending' THEN 0 ELSE 1 END, pg.tanggal_pengajuan DESC
";
if ($res = $conn->query($sql)) {
    while ($row = $res->fetch_assoc()) $dataPengembalian[] = $row;
    $res->free();
}

$jmlPending = 0; $jmlDiterima = 0; $jmlDitolak = 0;
foreach ($dataPengembalian as $d) {
    $st = strtolower($d['status'] ?? '');
    if ($st === 'pending') $jmlPending++;
    elseif ($st === 'diterima') $jmlDiterima++;
    elseif ($st === 'ditolak') $jmlDitolak++;
}

$pageTitle = 'Permintaan Pengembalian';
$activePage = 'admin';
include 'header.php';
?>

<div class="m-page">
    <div class="m-back-row">
        <a href="admin.php" class="m-btn m-btn-ghost m-btn-sm" style="padding-left: 0;">
            <i class="bi bi-arrow-left"></i>
            <span>Panel Admin</span>
        </a>
    </div>

    <div class="m-section-title" style="margin-top: 0;">Permintaan Pengembalian</div>

    <?php if ($pesan !== ''): ?>
        <div class="m-alert <?= $jenisPesan === 'success' ? 'm-alert-success' : ($jenisPesan === 'info' ? 'm-alert-info' : 'm-alert-error') ?>">
            <i class="bi <?= $jenisPesan === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i>
            <span><?= mAman($pesan) ?></span>
        </div>
    <?php endif; ?>

    <div class="m-stats">
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--accent-orange);"><?= $jmlPending ?></div>
            <div class="m-stat-label">Pending</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--success);"><?= $jmlDiterima ?></div>
            <div class="m-stat-label">Diterima</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--danger);"><?= $jmlDitolak ?></div>
            <div class="m-stat-label">Ditolak</div>
        </div>
    </div>

    <?php if (empty($dataPengembalian)): ?>
        <div class="m-empty">
            <div class="m-empty-icon"><i class="bi bi-arrow-return-left"></i></div>
            <div class="m-empty-text">Belum ada pengajuan pengembalian</div>
        </div>
    <?php else: ?>
        <?php foreach ($dataPengembalian as $d):
            $st = strtolower($d['status'] ?? '');
            $pc = match($st) { 'diterima'=>'m-pill-green', 'ditolak'=>'m-pill-red', default=>'m-pill-orange' };
        ?>
        <div class="m-table-card">
            <div style="display: flex; gap: 12px; align-items: flex-start;">
                <a href="detail-buku.php?id=<?= (int)$d['BukuID'] ?>">
                    <img src="<?= mAman(mCoverUrl($d)) ?>" alt="Cover <?= mAman($d['judul']) ?>" class="m-thumb" loading="lazy" onerror="this.onerror=null;this.src='<?= mAman(mCoverFallback()) ?>'">
                </a>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 6px; margin-bottom: 3px;">
                        <div style="font-weight: 700; font-size: 13.5px; line-height: 1.3;"><?= mAman($d['judul']) ?></div>
                        <span class="m-pill <?= $pc ?>"><?= ucfirst($st) ?></span>
                    </div>
                    <div style="font-size: 12px; color: var(--muted);">
                        <?= mAman($d['nama_siswa'] ?? 'Siswa') ?> &middot; Ajuan: <?= date('d M Y', strtotime($d['tanggal_pengajuan'])) ?>
                    </div>
                    <div style="font-size: 11.5px; color: var(--muted); margin-top: 3px;">
                        Jatuh tempo: <?= date('d M Y', strtotime($d['tgl_jatuh_tempo'])) ?>
                    </div>
                </div>
            </div>
            <?php if ($st === 'pending'): ?>
            <div style="display: flex; gap: 8px; margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--line);">
                <form method="POST" style="flex: 1;">
                    <input type="hidden" name="pengembalian_id" value="<?= (int)$d['PengembalianID'] ?>">
                    <input type="hidden" name="aksi" value="terima">
                    <button type="submit" class="m-btn m-btn-success m-btn-sm m-btn-block">Terima Kembali</button>
                </form>
                <form method="POST" style="flex: 1;">
                    <input type="hidden" name="pengembalian_id" value="<?= (int)$d['PengembalianID'] ?>">
                    <input type="hidden" name="aksi" value="tolak">
                    <button type="submit" class="m-btn m-btn-danger-outline m-btn-sm m-btn-block">Tolak</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
