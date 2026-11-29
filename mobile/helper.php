<?php
/**
 * Helper umum untuk tampilan mobile Skaju Pustaka.
 */
require_once __DIR__ . '/../cover_helper.php';

if (!function_exists('mAman')) {
    function mAman($s): string {
        return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('mCoverFallback')) {
    function mCoverFallback(): string {
        return '../' . ltrim(skaju_cover_fallback(), '/');
    }
}

if (!function_exists('mCoverUrl')) {
    /**
     * Mengubah URL cover dari skaju_cover_url() agar valid dipanggil dari folder /mobile/.
     */
    function mCoverUrl(array $row): string {
        $url = skaju_cover_url($row);
        if ($url === '') {
            return mCoverFallback();
        }
        if (preg_match('#^(https?:)?//#i', $url)
            || strncmp($url, '../', 3) === 0
            || strncmp($url, '/', 1) === 0) {
            return $url;
        }
        return '../' . ltrim($url, '/');
    }
}
