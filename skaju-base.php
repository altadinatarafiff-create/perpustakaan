<?php
/**
 * skaju-base.php
 *
 * Alamat dasar aplikasi.
 *
 * Aplikasi ini bisa dipasang di akar domain (https://situs/) atau di dalam
 * subfolder (https://situs/perpustakaan/). Semua alamat di kode mengikuti
 * hasil fungsi ini, jadi tidak perlu diubah lagi saat pindah lokasi.
 */

if (!function_exists('skaju_base')) {
    /**
     * Alamat dasar aplikasi, selalu diawali dan diakhiri garis miring.
     * Contoh: '/' atau '/perpustakaan/'.
     */
    function skaju_base(): string
    {
        static $base = null;

        if ($base !== null) {
            return $base;
        }

        $aplikasi = str_replace('\\', '/', (string) (realpath(__DIR__) ?: __DIR__));

        $akar = isset($_SERVER['DOCUMENT_ROOT']) ? (string) $_SERVER['DOCUMENT_ROOT'] : '';
        $akar = str_replace('\\', '/', (string) (realpath($akar) ?: $akar));
        $akar = rtrim($akar, '/');

        $base = '/';

        if ($akar !== '' && strpos($aplikasi . '/', $akar . '/') === 0) {
            $sisa = trim(substr($aplikasi, strlen($akar)), '/');
            if ($sisa !== '') {
                $base = '/' . $sisa . '/';
            }
        }

        return $base;
    }
}

if (!function_exists('skaju_path_lokal')) {
    /**
     * Samakan path dengan lokasi aplikasi sekarang.
     * Path lama yang masih memakai awalan /perpustakaan/ ikut diperbaiki,
     * supaya data lama di database tetap mengarah ke halaman yang benar.
     */
    function skaju_path_lokal(string $path): string
    {
        $base = skaju_base();
        $path = '/' . ltrim($path, '/');

        if ($base !== '/' && strpos($path, $base) === 0) {
            return $path;
        }

        if ($path === '/perpustakaan' || strpos($path, '/perpustakaan/') === 0) {
            $path = substr($path, strlen('/perpustakaan'));
            if ($path === '') {
                $path = '/';
            }
        }

        return $base === '/' ? $path : rtrim($base, '/') . $path;
    }
}

if (!function_exists('skaju_url')) {
    /**
     * Alamat lengkap dari path di dalam aplikasi.
     * Contoh: skaju_url('push-client.js') -> '/push-client.js'.
     */
    function skaju_url(string $path = ''): string
    {
        return skaju_path_lokal($path);
    }
}

if (!function_exists('skaju_tautan_lokal')) {
    /**
     * Hanya path absolut yang disesuaikan; tautan relatif dibiarkan apa adanya.
     */
    function skaju_tautan_lokal(string $url): string
    {
        return ($url !== '' && $url[0] === '/') ? skaju_path_lokal($url) : $url;
    }
}
