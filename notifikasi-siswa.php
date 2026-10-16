<?php
session_start();
require_once __DIR__ . '/koneksi.php';

$role = strtolower($_SESSION['level'] ?? $_SESSION['role'] ?? '');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $role !== 'siswa') {
    header("Location: login.php");
    exit;
}

$userID = (int)($_SESSION['UserID'] ?? 0);
$username = $_SESSION['username'] ?? 'Siswa';

// Tandai semua sudah dibaca jika diklik
if (isset($_GET['baca_semua'])) {
    $conn->query("UPDATE notifikasi SET dibaca = 1 WHERE UserID = $userID");
    header("Location: notifikasi-siswa.php");
    exit;
}

// Ambil daftar notifikasi
$notifList = [];
$stmt = $conn->prepare("SELECT * FROM notifikasi WHERE UserID = ? ORDER BY NotifikasiID DESC LIMIT 50");
if ($stmt) {
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $notifList[] = $row;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi & Poin - Perpustakaan Skaju</title>
    <link rel="stylesheet" href="style-skaju-murni.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .notif-card {
            transition: all 0.2s ease;
        }
        .notif-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.04);
        }
    </style>
</head>
<body style="background:var(--bg-body, #f0f6ff); font-family:var(--font-body, Inter, sans-serif); padding:30px;">
    <div class="container" style="max-width:800px; margin:0 auto;">
        
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h1 style="display:flex; align-items:center; gap:10px; font-size:24px;">
                <i class="bi bi-bell-fill" style="color:#2563eb;"></i> Notifikasi & Aktivitas Saya
            </h1>
            <div>
                <a href="notifikasi-siswa.php?baca_semua=1" style="font-size:13px; font-weight:600; margin-right:15px; color:#2563eb; text-decoration:none;">
                    <i class="bi bi-check2-all"></i> Tandai semua dibaca
                </a>
                <a href="dashboard_siswa.php" style="font-size:13px; font-weight:600; color:#2563eb; text-decoration:none;">
                    &larr; Dashboard
                </a>
            </div>
        </div>

        <div style="background:#fff; border-radius:14px; border:1px solid #dbeafe; padding:20px; box-shadow:0 4px 12px rgba(0,0,0,0.03);">
            <?php if (empty($notifList)): ?>
                <div style="text-align:center; color:#64748b; padding:40px;">
                    <i class="bi bi-inbox" style="font-size:36px; display:block; margin-bottom:10px; color:#94a3b8;"></i>
                    Belum ada notifikasi saat ini.
                </div>
            <?php else: ?>
                <div style="display:flex; flex-direction:column; gap:12px;">
                    <?php foreach ($notifList as $n): ?>
                        <div class="notif-card" style="padding:14px 16px; border-radius:10px; border:1px solid #e2e8f0; background: <?= $n['dibaca'] ? '#f8fafc' : '#eff6ff'; ?>; display:flex; gap:14px; align-items:flex-start;">
                            <div style="font-size:20px; color: <?= $n['tipe'] === 'success' ? '#16a34a' : ($n['tipe'] === 'danger' ? '#dc2626' : '#2563eb'); ?>; margin-top:2px;">
                                <?php if ($n['tipe'] === 'success'): ?>
                                    <i class="bi bi-check-circle-fill"></i>
                                <?php elseif ($n['tipe'] === 'danger'): ?>
                                    <i class="bi bi-exclamation-triangle-fill"></i>
                                <?php else: ?>
                                    <i class="bi bi-info-circle-fill"></i>
                                <?php endif; ?>
                            </div>
                            <div style="flex:1;">
                                <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                                    <strong style="font-size:14px; color:#0f172a;"><?= htmlspecialchars($n['judul']); ?></strong>
                                    <span style="font-size:11px; color:#64748b;"><?= $n['created_at']; ?></span>
                                </div>
                                <p style="font-size:13px; color:#334155; margin:0; line-height:1.5;"><?= htmlspecialchars($n['pesan']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</body>
</html>