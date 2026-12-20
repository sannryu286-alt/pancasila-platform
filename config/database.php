<?php
// Konfigurasi koneksi database (XAMPP default: user root, password kosong)
define('DB_HOST', 'localhost');
define('DB_NAME', 'pancasila_platform');
define('DB_USER', 'root');
define('DB_PASS', '');
// Sesuaikan jika nama folder proyek di htdocs berbeda
define('BASE_URL', '/pancasila-platform');
define('SITE_NAME', 'Selaras');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $ex) {
    http_response_code(500);
    exit('<p style="font-family:sans-serif;padding:2rem">Koneksi database gagal. Pastikan MySQL di XAMPP aktif dan database <b>pancasila_platform</b> sudah diimpor.</p>');
}

// Migrasi otomatis: buat tabel ulasan bila belum ada (untuk database lama yang belum mengimpor upgrade-ulasan.sql)
try {
    if (!$pdo->query("SHOW TABLES LIKE 'reviews'")->fetchColumn()) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS reviews (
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
        ) ENGINE=InnoDB");
        $pdo->exec("INSERT IGNORE INTO achievements (code, name, description, icon) VALUES
          ('first_review','Suara Pengguna','Menulis ulasan pertama untuk Selaras.','fa-star')");
    }
} catch (PDOException $ex) {
    // Dibiarkan: jika tabel dasar belum diimpor, halaman akan menampilkan pesan error yang relevan
}

