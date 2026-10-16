<?php
// helper_notif.php

/**
 * Hitung jumlah notifikasi belum dibaca
 */
function hitungNotifBelumDibaca($conn, $userId, $role): int {
    if (!($conn instanceof mysqli)) return 0;

    $role = strtolower((string)$role);
    $total = 0;

    // Jika admin, cek notifikasi dengan UserID = 0
    // Jika siswa, cek notifikasi dengan UserID milik siswa tersebut
    $targetID = ($role === 'admin') ? 0 : (int)$userId;

    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM notifikasi WHERE UserID = ? AND dibaca = 0");
    if ($stmt) {
        $stmt->bind_param("i", $targetID);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $total = (int)$row['total'];
        }
        $stmt->close();
    }
    return $total;
}

/**
 * Kirim notifikasi ke Siswa
 */
function kirimNotifSiswa($conn, $userId, $judul, $pesan, $tipe = 'info'): bool {
    $userId = (int)$userId;
    if ($userId <= 0 || !($conn instanceof mysqli)) return false;

    $stmt = $conn->prepare("INSERT INTO notifikasi (UserID, judul, pesan, tipe, dibaca) VALUES (?, ?, ?, ?, 0)");
    if ($stmt) {
        $stmt->bind_param("isss", $userId, $judul, $pesan, $tipe);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }
    return false;
}

/**
 * Kirim notifikasi ke Admin
 */
function kirimNotifAdmin($conn, $judul, $pesan, $tipe = 'info'): bool {
    if (!($conn instanceof mysqli)) return false;

    $adminID = 0;
    $stmt = $conn->prepare("INSERT INTO notifikasi (UserID, judul, pesan, tipe, dibaca) VALUES (?, ?, ?, ?, 0)");
    if ($stmt) {
        $stmt->bind_param("isss", $adminID, $judul, $pesan, $tipe);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }
    return false;
}
?>