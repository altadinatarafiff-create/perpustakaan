<?php

function kirimNotifSiswa($conn, $userId, $judul, $pesan, $tautan = null, $tipe = 'info'): bool {
    $userId = (int)$userId;
    if ($userId <= 0 || !($conn instanceof mysqli)) return false;

    $stmt = $conn->prepare("INSERT INTO notifikasi (UserID, role_target, judul, pesan, tautan, tipe, dibaca) VALUES (?, 'siswa', ?, ?, ?, ?, 0)");
    if ($stmt) {
        $stmt->bind_param("issss", $userId, $judul, $pesan, $tautan, $tipe);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }
    return false;
}

function kirimNotifAdmin($conn, $judul, $pesan, $tautan = 'admin-transaksi.php', $tipe = 'info'): bool {
    if (!($conn instanceof mysqli)) return false;

    $stmt = $conn->prepare("INSERT INTO notifikasi (UserID, role_target, judul, pesan, tautan, tipe, dibaca) VALUES (0, 'admin', ?, ?, ?, ?, 0)");
    if ($stmt) {
        $stmt->bind_param("ssss", $judul, $pesan, $tautan, $tipe);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }
    return false;
}

function hitungNotifBelumDibaca($conn, $userId, $role): int {
    $role = strtolower((string)$role);
    $total = 0;

    if ($role === 'admin') {
        $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM notifikasi WHERE role_target = 'admin' AND dibaca = 0");
    } else {
        $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM notifikasi WHERE UserID = ? AND dibaca = 0");
        if ($stmt) $stmt->bind_param("i", $userId);
    }

    if ($stmt) {
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $total = (int)$row['total'];
        }
        $stmt->close();
    }
    return $total;
}
?>