<?php
// helper_notif.php

require_once __DIR__ . '/skaju-base.php';
require_once __DIR__ . '/push-sender-lib.php';

/**
 * Ubah tautan notifikasi menjadi path lokal.
 *
 * Notifikasi lama bisa saja menyimpan alamat lengkap dari alamat uji
 * (misalnya ngrok). Kalau alamatnya bukan situs yang sedang dibuka,
 * ambil bagian path-nya saja supaya tidak melempar pengguna ke alamat mati.
 */
function skaju_link_lokal($link, string $cadangan = ''): string
{
    $link = trim((string) ($link ?? ''));

    if ($link === '') {
        return $cadangan;
    }

    $fragmen = '';
    $posisiFragmen = strpos($link, '#');
    if ($posisiFragmen !== false) {
        $fragmen = substr($link, $posisiFragmen);
        $link = substr($link, 0, $posisiFragmen);
    }

    if (preg_match('#^https?://#i', $link)) {
        $bagian = parse_url($link);
        $link = (string) ($bagian['path'] ?? '/');
        if (isset($bagian['query'])) {
            $link .= '?' . $bagian['query'];
        }
    }

    $query = '';
    $posisiQuery = strpos($link, '?');
    if ($posisiQuery !== false) {
        $query = substr($link, $posisiQuery);
        $link = substr($link, 0, $posisiQuery);
    }

    return skaju_tautan_lokal($link) . $query . $fragmen;
}

/**
 * Apakah tabel notifikasi punya kolom "link"?
 * Sebagian database hosting lama belum punya kolom ini; notifikasi tetap
 * harus masuk, jadi insert menyesuaikan.
 */
function skaju_kolom_notif_link(mysqli $conn): bool
{
    static $ada = null;
    if ($ada !== null) {
        return $ada;
    }

    $ada = false;
    try {
        $r = @$conn->query("SHOW COLUMNS FROM notifikasi LIKE 'link'");
        if ($r instanceof mysqli_result) {
            $ada = $r->num_rows > 0;
            $r->free();
        }
    } catch (\Throwable $e) {
        $ada = false;
    }

    return $ada;
}

/**
 * Simpan satu baris notifikasi (tanpa mengirim push).
 */
function skaju_simpan_notifikasi(mysqli $conn, int $userId, string $judul, string $pesan, string $tipe, string $link): bool
{
    if (skaju_kolom_notif_link($conn)) {
        $stmt = $conn->prepare("INSERT INTO notifikasi (UserID, judul, pesan, tipe, link, dibaca) VALUES (?, ?, ?, ?, ?, 0)");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("issss", $userId, $judul, $pesan, $tipe, $link);
        $res = $stmt->execute();
        $stmt->close();
        return (bool) $res;
    }

    $stmt = $conn->prepare("INSERT INTO notifikasi (UserID, judul, pesan, tipe, dibaca) VALUES (?, ?, ?, ?, 0)");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("isss", $userId, $judul, $pesan, $tipe);
    $res = $stmt->execute();
    $stmt->close();
    return (bool) $res;
}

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
 * @param string|null $link URL tujuan saat notifikasi diklik (contoh: '/perpustakaan/peminjaman-siswa.php')
 */
function kirimNotifSiswa($conn, $userId, $judul, $pesan, $tipe = 'info', $link = null): bool {
    $userId = (int)$userId;
    if ($userId <= 0 || !($conn instanceof mysqli)) return false;

    $link = skaju_link_lokal($link, skaju_url('notifikasi-siswa.php'));
    if ($link === '') {
        $link = skaju_url('notifikasi-siswa.php');
    }

    $res = skaju_simpan_notifikasi($conn, $userId, (string)$judul, (string)$pesan, (string)$tipe, $link);

    if ($res) {
        // Kirim push notification ke HP siswa terkait
        @sendPushToUser($conn, $userId, (string)$judul, (string)$pesan, $link);
    }

    return $res;
}

/**
 * Kirim notifikasi ke Admin
 * @param string|null $link URL tujuan saat notifikasi diklik (contoh: '/perpustakaan/admin-transaksi.php')
 */
function kirimNotifAdmin($conn, $judul, $pesan, $tipe = 'info', $link = null): bool {
    if (!($conn instanceof mysqli)) return false;

    $adminID = 0;
    $link = skaju_link_lokal($link, skaju_url('notifikasi-admin.php'));
    if ($link === '') {
        $link = skaju_url('notifikasi-admin.php');
    }

    $res = skaju_simpan_notifikasi($conn, $adminID, (string)$judul, (string)$pesan, (string)$tipe, $link);

    if ($res) {
        // Kirim push notification hanya ke HP yang mendaftar sebagai admin
        @sendPushToAdmins($conn, (string)$judul, (string)$pesan, $link);
    }

    return $res;
}

/**
 * Kelola Poin Siswa + Catat Log + Kirim Notifikasi Otomatis
 */
function kelolaPoinSiswa($conn, int $userId, int $perubahan, string $keterangan, bool $kirimNotif = true): bool {
    if (!($conn instanceof mysqli) || $userId <= 0 || $perubahan === 0) {
        return false;
    }

    // Sesuaikan dengan panjang kolom log_poin.keterangan (varchar 255)
    if (function_exists('mb_substr')) {
        $keterangan = mb_substr($keterangan, 0, 255);
    } else {
        $keterangan = substr($keterangan, 0, 255);
    }

    // 1 & 2. Update saldo poin dan catat riwayat dalam satu transaksi.
    // Jika salah satu gagal, keduanya dibatalkan agar user.poin dan log_poin tetap sinkron.
    $transaksiAktif = false;
    try {
        if (!mysqli_begin_transaction($conn)) {
            return false;
        }
        $transaksiAktif = true;

        $stmtUser = $conn->prepare("UPDATE user SET poin = GREATEST(0, COALESCE(poin, 3) + ?) WHERE UserID = ?");
        if (!$stmtUser) {
            mysqli_rollback($conn);
            return false;
        }
        $stmtUser->bind_param("ii", $perubahan, $userId);
        $resUser = $stmtUser->execute();
        $stmtUser->close();

        if (!$resUser) {
            mysqli_rollback($conn);
            return false;
        }

        $stmtLog = $conn->prepare("INSERT INTO log_poin (UserID, perubahan, keterangan) VALUES (?, ?, ?)");
        if (!$stmtLog) {
            mysqli_rollback($conn);
            return false;
        }
        $stmtLog->bind_param("iis", $userId, $perubahan, $keterangan);
        $resLog = $stmtLog->execute();
        $stmtLog->close();

        if (!$resLog) {
            mysqli_rollback($conn);
            return false;
        }

        if (!mysqli_commit($conn)) {
            mysqli_rollback($conn);
            return false;
        }
        $transaksiAktif = false;
    } catch (Throwable $e) {
        if ($transaksiAktif) {
            @mysqli_rollback($conn);
        }
        return false;
    }

    // 3. Buat notifikasi otomatis ke siswa (setelah transaksi berhasil)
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
        kirimNotifSiswa($conn, $userId, $judul, $pesan, $tipe, '/perpustakaan/dashboard_siswa.php');
    }

    return true;
}

/**
 * Ambil path foto profil user (string kosong jika belum diatur)
 */
function ambilFotoProfil($conn, int $userId): string {
    if (!($conn instanceof mysqli) || $userId <= 0) return '';

    $stmt = $conn->prepare("SELECT foto FROM user WHERE UserID = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && ($row = $res->fetch_assoc())) {
            $stmt->close();
            return trim((string)($row['foto'] ?? ''));
        }
        $stmt->close();
    }
    return '';
}

/**
 * Ambil Poin dan Peringkat Siswa yang Akurat (Sama dengan Leaderboard)
 */
function ambilPeringkatDanPoinSiswa($conn, int $userId): array {
    if (!($conn instanceof mysqli) || $userId <= 0) {
        return ['poin' => 3, 'rank' => '-'];
    }

    $sql = "
        SELECT 
            u.UserID,
            COALESCE(u.poin, 3) AS total_poin,
            COUNT(CASE WHEN p.status_peminjaman = 'kembali' THEN 1 END) AS total_baca
        FROM user u
        LEFT JOIN peminjaman p ON u.UserID = p.UserID
        WHERE LOWER(COALESCE(u.role, 'siswa')) = 'siswa'
        GROUP BY u.UserID, u.poin, u.nama
        ORDER BY total_poin DESC, total_baca DESC, u.nama ASC
    ";

    $res = $conn->query($sql);
    $rank = 1;
    $poin = 3;

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            if ((int)$row['UserID'] === $userId) {
                $poin = (int)$row['total_poin'];
                return ['poin' => $poin, 'rank' => $rank];
            }
            $rank++;
        }
    }

    return ['poin' => $poin, 'rank' => '-'];
}
?>