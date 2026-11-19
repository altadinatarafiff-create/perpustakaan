<?php
/*
 * Aturan nomor telepon siswa.
 *
 * Nomor telepon hanya dipakai admin. Halaman siswa hanya boleh
 * menampilkan status verifikasi, bukan nomornya.
 */

// Saklar darurat: set false untuk membuka peminjaman tanpa verifikasi.
const VERIFIKASI_TELEPON_WAJIB = true;

function normalisasiTelepon(string $telepon): string
{
    $bersih = preg_replace('/[^0-9+]/', '', $telepon);

    if (strpos($bersih, '+62') === 0) {
        return '0' . substr($bersih, 3);
    }

    if (strpos($bersih, '62') === 0) {
        return '0' . substr($bersih, 2);
    }

    return $bersih;
}

function teleponValid(string $telepon): bool
{
    $bersih = preg_replace('/[^0-9+]/', '', $telepon);
    return (bool) preg_match('/^(?:\+62|62|0)8[0-9]{7,12}$/', $bersih);
}

/**
 * Ambil nomor dan status verifikasi milik satu siswa.
 * Nilai nomor hanya untuk dipakai halaman admin.
 */
function ambilStatusTelepon(mysqli $conn, int $userID): array
{
    $hasil = ['telepon' => '', 'terverifikasi' => false];

    $stmt = $conn->prepare("SELECT telepon, telepon_terverifikasi FROM user WHERE UserID = ? LIMIT 1");
    if (!$stmt) {
        return $hasil;
    }

    $stmt->bind_param('i', $userID);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $hasil['telepon'] = trim((string) ($row['telepon'] ?? ''));
        $hasil['terverifikasi'] = (int) ($row['telepon_terverifikasi'] ?? 0) === 1;
    }

    return $hasil;
}

/**
 * Alasan siswa belum boleh meminjam, atau null bila boleh.
 */
function alasanTidakBolehPinjam(array $statusTelepon): ?string
{
    if (!VERIFIKASI_TELEPON_WAJIB) {
        return null;
    }

    if ($statusTelepon['telepon'] === '') {
        return 'Nomor telepon akun kamu belum diisi. Hubungi pustakawan untuk melengkapinya.';
    }

    if (!$statusTelepon['terverifikasi']) {
        return 'Nomor telepon akun kamu belum diverifikasi pustakawan. Hubungi pustakawan untuk konfirmasi.';
    }

    return null;
}
