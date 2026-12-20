-- ============================================================
-- Selaras - UPGRADE: fitur Ulasan & Rating
-- Untuk database yang SUDAH terlanjur diimpor (data lama tidak dihapus).
-- Jalankan lewat phpMyAdmin > pilih database pancasila_platform > tab SQL / Import.
-- Aman dijalankan lebih dari sekali.
-- ============================================================
USE pancasila_platform;

CREATE TABLE IF NOT EXISTS reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  title VARCHAR(100) NOT NULL DEFAULT '',
  message TEXT NOT NULL,
  status ENUM('published','hidden') NOT NULL DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_review_user (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO achievements (code, name, description, icon) VALUES
('first_review','Suara Pengguna','Menulis ulasan pertama untuk Selaras.','fa-star');
