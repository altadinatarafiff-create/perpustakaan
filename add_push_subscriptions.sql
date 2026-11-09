-- Jalankan lewat phpMyAdmin atau command line MySQL/TiDB
CREATE TABLE IF NOT EXISTS push_subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL COMMENT 'ID user yang terkait, boleh NULL untuk broadcast',
    endpoint TEXT NOT NULL COMMENT 'Endpoint push browser',
    p256dh TEXT NOT NULL COMMENT 'Kunci publik client untuk enkripsi',
    auth TEXT NOT NULL COMMENT 'Kunci auth client',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
