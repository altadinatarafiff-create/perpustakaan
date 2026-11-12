-- Jalankan sekali di TiDB Cloud SQL Editor
-- Tabel untuk kelola kategori/genre buku secara dinamis
CREATE TABLE IF NOT EXISTS kategori_buku (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_kategori VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    warna VARCHAR(20) DEFAULT '#2563EB',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel relasi buku ke kategori (satu buku boleh banyak kategori)
CREATE TABLE IF NOT EXISTS buku_kategori_relasi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    BukuID INT NOT NULL,
    kategori_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_buku_kategori (BukuID, kategori_id),
    INDEX idx_buku (BukuID),
    INDEX idx_kategori (kategori_id)
);

-- Contoh data awal (opsional, bisa dihapus)
INSERT IGNORE INTO kategori_buku (nama_kategori, slug, warna) VALUES
('Fiksi', 'fiksi', '#3b82f6'),
('Non-Fiksi', 'non-fiksi', '#10b981'),
('Thriller', 'thriller', '#ef4444'),
('Romansa', 'romansa', '#ec4899'),
('Fantasi', 'fantasi', '#8b5cf6'),
('Horor', 'horor', '#dc2626'),
('Misteri', 'misteri', '#6366f1'),
('Anak-Anak', 'anak-anak', '#f59e0b'),
('Klasik', 'klasik', '#64748b'),
('Novel', 'novel', '#0891b2');
