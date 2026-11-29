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
    $idPerpanjangan = (int)($_POST['perpanjangan_id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if ($idPerpanjangan <= 0 || !in_array($aksi, ['terima', 'tolak'], true)) {
        $pesan = 'Permintaan tidak valid.';
        $jenisPesan = 'error';
    } else {
        $transaksiAktif = false;
        try {
            $conn->begin_transaction();
            $transaksiAktif = true;

            $stmt = $conn->prepare("SELECT PeminjamanID, UserID, status, durasi_hari FROM permintaan_perpanjangan WHERE PerpanjanganID = ? FOR UPDATE");
            $stmt->bind_param('i', $idPerpanjangan);
            $stmt->execute();
            $stmt->bind_result($idPeminjaman, $userID, $statusPermintaan, $durasiHari);
            $permintaanDitemukan = $stmt->fetch();
            $stmt->close();

            if (!$permintaanDitemukan || strtolower((string)$statusPermintaan) !== 'pending') {
                $conn->rollback();
                $transaksiAktif = false;
                $pesan = 'Permintaan tidak ditemukan atau sudah diproses.';
                $jenisPesan = 'error';
            } elseif ($aksi === 'terima') {
                $stmt = $conn->prepare("SELECT status_peminjaman FROM peminjaman WHERE PeminjamanID = ? FOR UPDATE");
                $stmt->bind_param('i', $idPeminjaman);
                $stmt->execute();
                $stmt->bind_result($statusPeminjaman);
                $peminjamanDitemukan = $stmt->fetch();
                $stmt->close();

                if (!$peminjamanDitemukan || strtolower((string)$statusPeminjaman) !== 'dipinjam') {
                    $conn->rollback();
                    $transaksiAktif = false;
                    $pesan = 'Peminjaman tidak ditemukan atau statusnya bukan dipinjam.';
                    $jenisPesan = 'error';
                } else {
                    if ((int)$durasiHari < 1) $durasiHari = 3;
                    $stmt = $conn->prepare("UPDATE peminjaman SET tgl_jatuh_tempo = DATE_ADD(tgl_jatuh_tempo, INTERVAL ? DAY) WHERE PeminjamanID = ? AND LOWER(status_peminjaman) = 'dipinjam' AND tgl_jatuh_tempo IS NOT NULL");
                    $stmt->bind_param('ii', $durasiHari, $idPeminjaman);
                    $stmt->execute();
                    $jumlahDiubah = $stmt->affected_rows;
                    $stmt->close();

                    if ($jumlahDiubah < 1) {
                        $conn->rollback();
                        $transaksiAktif = false;
                        $pesan = 'Batas pengembalian gagal diperbarui.';
                        $jenisPesan = 'error';
                    } else {
                        $statusBaru = 'diterima';
                        $stmt = $conn->prepare("UPDATE permintaan_perpanjangan SET status = ?, tanggal_keputusan = NOW() WHERE PerpanjanganID = ?");
                        $stmt->bind_param('si', $statusBaru, $idPerpanjangan);
                        $stmt->execute();
                        $stmt->close();

                        $conn->commit();
                        $transaksiAktif = false;

                        kirimNotifSiswa(
                            $conn,
                            $userID,
                            'Perpanjangan Buku Disetujui',
                            'Permintaan perpanjangan buku kamu telah disetujui admin. Batas pengembalian bertambah ' . $durasiHari . ' hari.',
                            'sukses',
                            '/perpustakaan/peminjaman-siswa.php'
                        );
                        $pesan = 'Perpanjangan ' . $durasiHari . ' hari disetujui.';
                        $jenisPesan = 'success';
                    }
                }
            } else {
                $statusBaru = 'ditolak';
                $stmt = $conn->prepare("UPDATE permintaan_perpanjangan SET status = ?, tanggal_keputusan = NOW() WHERE PerpanjanganID = ?");
                $stmt->bind_param('si', $statusBaru, $idPerpanjangan);
                $stmt->execute();
                $stmt->close();

                $conn->commit();
                $transaksiAktif = false;

                kirimNotifSiswa(
                    $conn,
                    $userID,
                    'Perpanjangan Buku Ditolak',
                    'Mohon maaf, permintaan perpanjangan buku kamu tidak disetujui oleh admin.',
                    'bahaya',
                    '/perpustakaan/peminjaman-siswa.php'
                );
                $pesan = 'Pengajuan perpanjangan berhasil ditolak.';
                $jenisPesan = 'success';
            }
        } catch (Throwable $e) {
            if ($transaksiAktif) @$conn->rollback();
            $pesan = 'Terjadi kesalahan saat memproses pengajuan.';
            $jenisPesan = 'error';
        }
    }
}

$dataPerpanjangan = [];
$sql = "
    SELECT pp.PerpanjanganID, pp.PeminjamanID, pp.UserID, pp.tanggal_pengajuan, pp.status, pp.durasi_hari,
           p.tgl_pinjam, p.tgl_jatuh_tempo, p.status_peminjaman,
           b.BukuID, b.judul, b.cover_path, b.cover_mime, b.cover_updated,
           u.nama AS nama_siswa
    FROM permintaan_perpanjangan AS pp
    INNER JOIN peminjaman AS p ON p.PeminjamanID = pp.PeminjamanID
    INNER JOIN buku AS b ON b.BukuID = p.BukuID
    LEFT JOIN user AS u ON u.UserID = pp.UserID
    ORDER BY CASE WHEN pp.status = 'pending' THEN 0 ELSE 1 END, pp.tanggal_pengajuan DESC
";
if ($res = $conn->query($sql)) {
    while ($row = $res->fetch_assoc()) $dataPerpanjangan[] = $row;
    $res->free();
}

$jmlPending = 0; $jmlDiterima = 0; $jmlDitolak = 0;
foreach ($dataPerpanjangan as $d) {
    $st = strtolower($d['status'] ?? '');
    if ($st === 'pending') $jmlPending++;
    elseif ($st === 'diterima') $jmlDiterima++;
    elseif ($st === 'ditolak') $jmlDitolak++;
}

$pageTitle = 'Permintaan Perpanjangan';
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

    <div class="m-section-title" style="margin-top: 0;">Permintaan Perpanjangan</div>

    <?php if ($pesan !== ''): ?>
        <div class="m-alert <?= $jenisPesan === 'success' ? 'm-alert-success' : 'm-alert-error' ?>">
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

    <?php if (empty($dataPerpanjangan)): ?>
        <div class="m-empty">
            <div class="m-empty-icon"><i class="bi bi-clock-history"></i></div>
            <div class="m-empty-text">Belum ada pengajuan perpanjangan</div>
        </div>
    <?php else: ?>
        <?php foreach ($dataPerpanjangan as $d):
            $st = strtolower($d['status'] ?? '');
            $pc = match($st) { 'diterima'=>'m-pill-green', 'ditolak'=>'m-pill-red', default=>'m-pill-orange' };
            $dur = max(1, (int)($d['durasi_hari'] ?? 3));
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
                        <?= mAman($d['nama_siswa'] ?? 'Siswa') ?> &middot; +<?= $dur ?> hari
                    </div>
                    <div style="font-size: 11.5px; color: var(--muted); margin-top: 3px;">
                        Tempo saat ini: <?= date('d M Y', strtotime($d['tgl_jatuh_tempo'])) ?>
                    </div>
                </div>
            </div>
            <?php if ($st === 'pending'): ?>
            <div style="display: flex; gap: 8px; margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--line);">
                <form method="POST" style="flex: 1;">
                    <input type="hidden" name="perpanjangan_id" value="<?= (int)$d['PerpanjanganID'] ?>">
                    <input type="hidden" name="aksi" value="terima">
                    <button type="submit" class="m-btn m-btn-primary m-btn-sm m-btn-block">Terima (+<?= $dur ?> hr)</button>
                </form>
                <form method="POST" style="flex: 1;">
                    <input type="hidden" name="perpanjangan_id" value="<?= (int)$d['PerpanjanganID'] ?>">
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
