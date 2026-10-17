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

/**
 * Kelola Poin Siswa + Catat Log + Kirim Notifikasi Otomatis
 *
 * @param mysqli $conn Koneksi database
 * @param int $userId ID Siswa penerima poin
 * @param int $perubahan Jumlah poin (+2, -3, +10, dsb)
 * @param string $keterangan Alasan perubahan poin
 * @param bool $kirimNotif Kirim notifikasi otomatis atau tidak
 * @return bool Berhasil atau gagal
 */
function kelolaPoinSiswa($conn, int $userId, int $perubahan, string $keterangan, bool $kirimNotif = true): bool {
    if (!($conn instanceof mysqli) || $userId <= 0 || $perubahan === 0) {
        return false;
    }

    // 1. Update kolom poin di tabel user
    $stmtUser = $conn->prepare("UPDATE user SET poin = GREATEST(0, COALESCE(poin, 3) + ?) WHERE UserID = ?");
    if (!$stmtUser) return false;
    $stmtUser->bind_param("ii", $perubahan, $userId);
    $resUser = $stmtUser->execute();
    $stmtUser->close();

    if (!$resUser) return false;

    // 2. Catat ke tabel log_poin
    $stmtLog = $conn->prepare("INSERT INTO log_poin (UserID, perubahan, keterangan) VALUES (?, ?, ?)");
    if ($stmtLog) {
        $stmtLog->bind_param("iis", $userId, $perubahan, $keterangan);
        $stmtLog->execute();
        $stmtLog->close();
    }

    // 3. Buat notifikasi otomatis ke siswa
    if ($kirimNotif) {
        if ($perubahan > 0) {
            $judul = "Perolehan Poin Literasi";
            $pesan = "Selamat! Kamu mendapatkan +" . $perubahan . " poin. Alasan: " . $keterangan . ".";
            $tipe = "sukses";
        } else {
            $judul = "Pengurangan Poin Literasi";
            $pesan = "Poinmu berkurang " . abs($perubahan) . " poin. Keterangan: " . $keterangan . ".";
            $tipe = "peringatan";
        }
        kirimNotifSiswa($conn, $userId, $judul, $pesan, $tipe);
    }

    return true;
}
?>