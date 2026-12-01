<?php
session_start();
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../helper_notif.php';
require_once __DIR__ . '/../helper_telepon.php';
require_once __DIR__ . '/helper.php';

$roleAdmin = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $roleAdmin !== 'admin') {
    header("Location: login.php");
    exit;
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'peminjaman') {
    $peminjamanID = (int)($_POST['peminjaman_id'] ?? 0);
    $aksiPinjam   = $_POST['aksi_pinjam'] ?? '';
    $kodeHasil    = 'ok';

    if ($peminjamanID > 0 && in_array($aksiPinjam, ['setuju', 'tolak', 'kembali', 'rusak_hilang'], true)) {
        $gagalVerifikasi = false;
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("SELECT p.BukuID, p.UserID, p.tgl_jatuh_tempo, p.status_peminjaman, u.telepon, u.telepon_terverifikasi FROM peminjaman p JOIN user u ON p.UserID = u.UserID WHERE p.PeminjamanID = ?");
            $stmt->bind_param("i", $peminjamanID);
            $stmt->execute();
            $pinjam = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$pinjam) throw new Exception('Transaksi tidak ditemukan.');

            $bukuID = (int)$pinjam['BukuID'];
            $userIDPeminjam = (int)$pinjam['UserID'];
            $statusLama = $pinjam['status_peminjaman'];

            if ($aksiPinjam === 'setuju' && $statusLama === 'pending') {
                $alasanTelepon = alasanTidakBolehPinjam([
                    'telepon' => trim((string)($pinjam['telepon'] ?? '')),
                    'terverifikasi' => (int)($pinjam['telepon_terverifikasi'] ?? 0) === 1,
                ]);
                if ($alasanTelepon !== null) {
                    $gagalVerifikasi = true;
                    throw new Exception($alasanTelepon);
                }

                $stmt = $conn->prepare("SELECT stok FROM buku WHERE BukuID = ? FOR UPDATE");
                $stmt->bind_param("i", $bukuID);
                $stmt->execute();
                $buku = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if (!$buku || (int)$buku['stok'] <= 0) throw new Exception('Stok buku habis.');

                $conn->query("UPDATE buku SET stok = stok - 1 WHERE BukuID = " . $bukuID);
                $stmt = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'dipinjam', tgl_jatuh_tempo = DATE_ADD(CURDATE(), INTERVAL 7 DAY) WHERE PeminjamanID = ?");
                $stmt->bind_param("i", $peminjamanID);
                $stmt->execute();
                $stmt->close();

                kirimNotifSiswa($conn, $userIDPeminjam, 'Peminjaman Buku Disetujui', 'Pengajuan peminjaman buku kamu telah disetujui admin. Batas pengembalian adalah 7 hari.', 'sukses', '/perpustakaan/peminjaman-siswa.php');

            } elseif ($aksiPinjam === 'tolak' && $statusLama === 'pending') {
                $stmt = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'ditolak' WHERE PeminjamanID = ?");
                $stmt->bind_param("i", $peminjamanID);
                $stmt->execute();
                $stmt->close();

                kirimNotifSiswa($conn, $userIDPeminjam, 'Peminjaman Buku Ditolak', 'Mohon maaf, pengajuan peminjaman buku kamu belum dapat disetujui oleh admin.', 'bahaya', '/perpustakaan/peminjaman-siswa.php');

            } elseif ($aksiPinjam === 'kembali' && $statusLama === 'dipinjam') {
                $tglJatuhTempo = $pinjam['tgl_jatuh_tempo'] ?? date('Y-m-d');
                $tglHariIni = date('Y-m-d');

                $stmt = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'kembali', tgl_kembali = CURDATE() WHERE PeminjamanID = ?");
                $stmt->bind_param("i", $peminjamanID);
                $stmt->execute();
                $stmt->close();

                $conn->query("UPDATE buku SET stok = stok + 1 WHERE BukuID = " . $bukuID);
                $conn->query("UPDATE permintaan_pengembalian SET status = 'diterima', tanggal_keputusan = NOW() WHERE PeminjamanID = " . $peminjamanID . " AND status = 'pending'");

                if ($tglHariIni <= $tglJatuhTempo) {
                    kelolaPoinSiswa($conn, $userIDPeminjam, 2, "Pengembalian buku tepat waktu");
                } else {
                    kelolaPoinSiswa($conn, $userIDPeminjam, -3, "Terlambat mengembalikan buku");
                }

            } elseif ($aksiPinjam === 'rusak_hilang' && $statusLama === 'dipinjam') {
                $stmt = $conn->prepare("UPDATE peminjaman SET status_peminjaman = 'hilang', tgl_kembali = CURDATE() WHERE PeminjamanID = ?");
                $stmt->bind_param("i", $peminjamanID);
                $stmt->execute();
                $stmt->close();

                kelolaPoinSiswa($conn, $userIDPeminjam, -5, "Laporan buku hilang atau rusak (Silakan konfirmasi ke ruang perpustakaan untuk penggantian)");
                $conn->query("UPDATE permintaan_pengembalian SET status = 'ditolak', catatan_admin = 'Ditutup otomatis: buku dilaporkan hilang atau rusak.', tanggal_keputusan = NOW() WHERE PeminjamanID = " . $peminjamanID . " AND status = 'pending'");
            } else {
                throw new Exception('Aksi tidak valid.');
            }
            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            $kodeHasil = $gagalVerifikasi ? 'verifikasi' : 'gagal';
        }
        header("Location: admin-transaksi.php?hasil=" . $kodeHasil);
        exit;
    }
}

$hasilTransaksi = $_GET['hasil'] ?? '';
$peminjamanList = [];
$resPList = mysqli_query($conn,
    "SELECT p.*, u.nama as nama_user, u.telepon as telepon_user, u.telepon_terverifikasi as telepon_verifikasi_user,
        b.judul, b.cover_path, b.cover_mime, b.cover_updated
     FROM peminjaman p
     JOIN user u ON p.UserID = u.UserID
     JOIN buku b ON p.BukuID = b.BukuID
     ORDER BY (p.status_peminjaman = 'pending') DESC, p.PeminjamanID DESC"
);
if ($resPList) {
    while ($row = mysqli_fetch_assoc($resPList)) $peminjamanList[] = $row;
}

$cntPending = 0; $cntDipinjam = 0; $cntKembali = 0;
foreach ($peminjamanList as $it) {
    $st = strtolower($it['status_peminjaman']);
    if ($st === 'pending') $cntPending++;
    elseif ($st === 'dipinjam') $cntDipinjam++;
    elseif ($st === 'kembali') $cntKembali++;
}

$pageTitle = 'Transaksi Peminjaman';
$activePage = 'admin';
include 'header.php';
?>

<div class="m-page">
    <div class="m-back-row">
        <a href="admin.php" class="m-btn m-btn-ghost m-btn-sm" style="padding-left: 0;">
            <i class="bi bi-arrow-left"></i>
            <span>Panel Admin</span>
        </a>
        <a href="laporan-admin.php" class="m-section-link">Laporan &rarr;</a>
    </div>

    <div class="m-section-title" style="margin-top: 0;">Transaksi Peminjaman</div>

    <?php if ($hasilTransaksi === 'ok'): ?>
        <div class="m-alert m-alert-success"><i class="bi bi-check-circle"></i><span>Transaksi berhasil diperbarui.</span></div>
    <?php elseif ($hasilTransaksi === 'verifikasi'): ?>
        <div class="m-alert m-alert-warning"><i class="bi bi-exclamation-circle"></i><span>Peminjam belum memiliki nomor telepon terverifikasi. Konfirmasi di menu Pengguna dulu.</span></div>
    <?php elseif ($hasilTransaksi === 'gagal'): ?>
        <div class="m-alert m-alert-error"><i class="bi bi-exclamation-circle"></i><span>Gagal memproses transaksi. Periksa stok buku atau status.</span></div>
    <?php endif; ?>

    <div class="m-stats">
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--accent-orange);"><?= $cntPending ?></div>
            <div class="m-stat-label">Pending</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number"><?= $cntDipinjam ?></div>
            <div class="m-stat-label">Dipinjam</div>
        </div>
        <div class="m-stat">
            <div class="m-stat-number" style="color: var(--success);"><?= $cntKembali ?></div>
            <div class="m-stat-label">Kembali</div>
        </div>
    </div>

    <div class="m-search">
        <i class="bi bi-search m-search-icon"></i>
        <input type="text" id="trxSearch" class="m-search-input" placeholder="Cari peminjam atau judul buku...">
    </div>

    <div class="m-chips">
        <button type="button" class="m-chip active" data-filter="semua">Semua</button>
        <button type="button" class="m-chip" data-filter="pending">Pending</button>
        <button type="button" class="m-chip" data-filter="dipinjam">Dipinjam</button>
        <button type="button" class="m-chip" data-filter="kembali">Kembali</button>
        <button type="button" class="m-chip" data-filter="ditolak">Ditolak</button>
        <button type="button" class="m-chip" data-filter="hilang">Hilang</button>
    </div>

    <?php if (empty($peminjamanList)): ?>
        <div class="m-empty">
            <div class="m-empty-icon"><i class="bi bi-arrow-left-right"></i></div>
            <div class="m-empty-text">Belum ada transaksi peminjaman</div>
        </div>
    <?php else: ?>
        <div id="trxList">
        <?php foreach ($peminjamanList as $p):
            $st = strtolower($p['status_peminjaman']);
            $pc = match($st) {
                'dipinjam' => 'm-pill-blue',
                'kembali' => 'm-pill-green',
                'pending' => 'm-pill-orange',
                'ditolak', 'hilang' => 'm-pill-red',
                default => 'm-pill-gray'
            };
            $telpOk = (int)($p['telepon_verifikasi_user'] ?? 0) === 1;
        ?>
        <div class="m-table-card trx-card" data-status="<?= mAman($st) ?>" data-search="<?= mAman(strtolower($p['nama_user'] . ' ' . $p['judul'])) ?>">
            <div style="display: flex; gap: 12px; align-items: flex-start; margin-bottom: 8px;">
                <a href="detail-buku.php?id=<?= (int)$p['BukuID'] ?>">
                    <img src="<?= mAman(mCoverUrl($p)) ?>" alt="Cover <?= mAman($p['judul']) ?>" class="m-thumb" loading="lazy" onerror="this.onerror=null;this.src='<?= mAman(mCoverFallback()) ?>'">
                </a>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 6px; margin-bottom: 3px;">
                        <div style="font-weight: 700; font-size: 13.5px; line-height: 1.3;"><?= mAman($p['judul']) ?></div>
                        <span class="m-pill <?= $pc ?>"><?= ucfirst($st) ?></span>
                    </div>
                    <div style="font-size: 12px; color: var(--muted);">
                        <?= mAman($p['nama_user']) ?> &middot; TRX-<?= str_pad((string)$p['PeminjamanID'], 4, '0', STR_PAD_LEFT) ?>
                    </div>
                    <div style="font-size: 11.5px; color: var(--muted); margin-top: 4px;">
                        Pinjam: <?= date('d M Y', strtotime($p['tgl_pinjam'])) ?> &middot; Tempo: <?= date('d M Y', strtotime($p['tgl_jatuh_tempo'])) ?>
                    </div>
                    <?php if ($st === 'pending'): ?>
                        <div style="margin-top: 5px;">
                            <span class="m-pill <?= $telpOk ? 'm-pill-green' : 'm-pill-orange' ?>">
                                <?= $telpOk ? 'Telp Terverifikasi' : 'Telp Belum Verifikasi' ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($st === 'pending'): ?>
            <div style="display: flex; gap: 8px; padding-top: 10px; border-top: 1px solid var(--line);">
                <form method="POST" style="flex: 1;">
                    <input type="hidden" name="action" value="peminjaman">
                    <input type="hidden" name="peminjaman_id" value="<?= (int)$p['PeminjamanID'] ?>">
                    <input type="hidden" name="aksi_pinjam" value="setuju">
                    <button type="submit" class="m-btn m-btn-primary m-btn-sm m-btn-block">Setujui</button>
                </form>
                <form method="POST" style="flex: 1;">
                    <input type="hidden" name="action" value="peminjaman">
                    <input type="hidden" name="peminjaman_id" value="<?= (int)$p['PeminjamanID'] ?>">
                    <input type="hidden" name="aksi_pinjam" value="tolak">
                    <button type="submit" class="m-btn m-btn-danger-outline m-btn-sm m-btn-block">Tolak</button>
                </form>
            </div>
            <?php elseif ($st === 'dipinjam'): ?>
            <div style="display: flex; gap: 8px; padding-top: 10px; border-top: 1px solid var(--line);">
                <form method="POST" style="flex: 1;">
                    <input type="hidden" name="action" value="peminjaman">
                    <input type="hidden" name="peminjaman_id" value="<?= (int)$p['PeminjamanID'] ?>">
                    <input type="hidden" name="aksi_pinjam" value="kembali">
                    <button type="submit" class="m-btn m-btn-success m-btn-sm m-btn-block">Konfirmasi Kembali</button>
                </form>
                <form method="POST" onsubmit="return confirm('Laporkan buku rusak/hilang (-5 poin)?')">
                    <input type="hidden" name="action" value="peminjaman">
                    <input type="hidden" name="peminjaman_id" value="<?= (int)$p['PeminjamanID'] ?>">
                    <input type="hidden" name="aksi_pinjam" value="rusak_hilang">
                    <button type="submit" class="m-btn m-btn-danger-outline m-btn-sm">Hilang/Rusak</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
var activeFilter = 'semua';
var searchEl = document.getElementById('trxSearch');
function applyFilter() {
    var q = (searchEl.value || '').toLowerCase().trim();
    document.querySelectorAll('.trx-card').forEach(function(card) {
        var st = card.dataset.status || '';
        var s = card.dataset.search || '';
        var show = (activeFilter === 'semua' || st === activeFilter) && (!q || s.includes(q));
        card.style.display = show ? '' : 'none';
    });
}
searchEl.addEventListener('input', applyFilter);
document.querySelectorAll('.m-chips .m-chip').forEach(function(chip) {
    chip.addEventListener('click', function() {
        document.querySelectorAll('.m-chips .m-chip').forEach(function(c){ c.classList.remove('active'); });
        chip.classList.add('active');
        activeFilter = chip.dataset.filter;
        applyFilter();
    });
});
</script>

<?php include 'footer.php'; ?>
