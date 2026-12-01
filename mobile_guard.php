<?php
/**
 * Penjaga mode tampilan.
 *
 * Pengunjung dari HP diarahkan ke versi mobile, kecuali sudah memilih
 * desktop lewat tombol "Buka Versi Desktop" (?desktop=1).
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('skaju_jaga_mobile')) {
    function skaju_jaga_mobile($tujuan)
    {
        if (isset($_GET['mobile'])) {
            unset($_SESSION['prefer_desktop']);
        }

        if (isset($_GET['desktop'])) {
            $_SESSION['prefer_desktop'] = true;
            return;
        }

        if (isset($_SESSION['prefer_desktop'])) {
            return;
        }

        // Hanya alihkan permintaan GET. POST jangan dialihkan supaya data form
        // tidak hilang di tengah jalan.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return;
        }

        $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');

        if (preg_match('/mobile|android|iphone|ipad|ipod|blackberry|opera mini|iemobile|wpdesktop/i', $ua)) {
            header('Location: ' . $tujuan);
            exit;
        }
    }
}
