<?php
// Helper cover buku.
// Cover baru disimpan sebagai BLOB di database supaya tetap tampil di laptop
// lain yang memakai database yang sama, tanpa bergantung file lokal.

function skaju_cover_fallback(): string {
    return 'perpus-images/no-cover.svg';
}

function skaju_cover_url(array $row): string {
    $id = (int)($row['BukuID'] ?? 0);
    $path = trim((string)($row['cover_path'] ?? ''));
    $path = str_replace('\\', '/', $path);
    $path = ltrim($path, '/');

    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }

    $isPlaceholder = ($path === ''
        || $path === 'perpus-images/no-cover.jpg'
        || $path === 'perpus-images/no-cover.svg'
        || strpos($path, '..') !== false);

    // Pakai file lokal kalau ada: cepat dan tidak perlu buka koneksi database.
    // Nama file selalu unik per upload, jadi kalau cover diedit dari laptop lain,
    // nama file di database berubah dan laptop ini otomatis memakai cover.php.
    if (!$isPlaceholder && is_file(__DIR__ . '/' . $path)) {
        return $path;
    }

    // File lokal tidak ada (misalnya cover baru diupload dari laptop lain).
    // Ambil dari database lewat cover.php.
    if ($id > 0 && !empty($row['cover_mime'])) {
        $ver = (int)($row['cover_updated'] ?? 0);
        $token = $ver > 0 ? (string)$ver : '';
        if ($path !== '') {
            $token .= ($token !== '' ? '-' : '') . substr(md5($path), 0, 10);
        }
        return 'cover.php?id=' . $id . ($token !== '' ? '&v=' . $token : '');
    }

    if (!$isPlaceholder) {
        return $path;
    }

    return skaju_cover_fallback();
}

function skaju_cover_mime(string $path): ?string {
    $info = @getimagesize($path);
    if (!$info || empty($info['mime'])) {
        return null;
    }

    $mime = strtolower((string)$info['mime']);
    return in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) ? $mime : null;
}
