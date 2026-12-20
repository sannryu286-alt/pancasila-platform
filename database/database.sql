-- ============================================================
-- Selaras (Platform Pancasila) - database.sql
-- Import lewat phpMyAdmin. Database: pancasila_platform
-- ============================================================
CREATE DATABASE IF NOT EXISTS pancasila_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pancasila_platform;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS user_achievements, achievements, user_challenges, challenges, forum_comments, forum_topics,
  suggestions, reviews, quiz_results, quiz_questions, articles, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  points INT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  slug VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE articles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  author_id INT UNSIGNED NULL,
  title VARCHAR(160) NOT NULL,
  summary VARCHAR(255) NOT NULL,
  content MEDIUMTEXT NOT NULL,
  read_minutes TINYINT UNSIGNED NOT NULL DEFAULT 3,
  views INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE quiz_questions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question TEXT NOT NULL,
  option_a VARCHAR(255) NOT NULL,
  option_b VARCHAR(255) NOT NULL,
  option_c VARCHAR(255) NOT NULL,
  option_d VARCHAR(255) NOT NULL,
  correct_option CHAR(1) NOT NULL,
  explanation TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE quiz_results (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  score TINYINT UNSIGNED NOT NULL,
  total TINYINT UNSIGNED NOT NULL,
  duration_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE challenges (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(255) NOT NULL,
  sila TINYINT UNSIGNED NOT NULL,
  points INT UNSIGNED NOT NULL DEFAULT 10,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE user_challenges (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  challenge_id INT UNSIGNED NOT NULL,
  completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_user_challenge (user_id, challenge_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE forum_topics (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  body TEXT NOT NULL,
  status ENUM('published','hidden') NOT NULL DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE forum_comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  topic_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  status ENUM('published','hidden') NOT NULL DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE suggestions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  name VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL,
  type ENUM('saran','kritik','pesan') NOT NULL DEFAULT 'saran',
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE reviews (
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

CREATE TABLE achievements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(200) NOT NULL,
  icon VARCHAR(40) NOT NULL DEFAULT 'fa-star'
) ENGINE=InnoDB;

CREATE TABLE user_achievements (
  user_id INT UNSIGNED NOT NULL,
  achievement_id INT UNSIGNED NOT NULL,
  earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, achievement_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================ DATA AWAL ============================
-- Akun demo: admin@selaras.test / admin123  |  budi@selaras.test / user12345
INSERT INTO users (name, email, password, role, points) VALUES
('Admin Selaras', 'admin@selaras.test', '$2y$10$qP57SxtRUx1uNCwi3hEeiunbvD0zshZDNJ1pqi06qfxJc8dzfivM.', 'admin', 0),
('Budi Santoso',  'budi@selaras.test',  '$2y$10$XFC0oovVBNFZXuqG0ggFkuypTnYKk/mmHH2jofoJ0idSJn0QyZ01q', 'user', 0);

INSERT INTO categories (name, slug) VALUES
('Sejarah','sejarah'),('Nilai & Makna','nilai-makna'),('Kehidupan Sehari-hari','sehari-hari'),('Dunia Digital','digital');

INSERT INTO articles (category_id, author_id, title, summary, content, read_minutes) VALUES
(1,1,'Sidang BPUPKI dan lahirnya rumusan dasar negara','Bagaimana para pendiri bangsa berdebat, berbeda pendapat, lalu bersepakat soal dasar negara.',
'Sidang Badan Penyelidik Usaha-usaha Persiapan Kemerdekaan (BPUPKI) berlangsung pada 29 Mei sampai 1 Juni 1945. Dalam sidang itu beberapa tokoh menyampaikan gagasan tentang dasar negara. Pada 1 Juni 1945, Ir. Soekarno menyampaikan pidato yang kemudian dikenal sebagai hari lahir Pancasila.\n\nGagasan itu kemudian dibahas oleh Panitia Sembilan dan menghasilkan rumusan yang tertuang dalam Piagam Jakarta pada 22 Juni 1945. Pada 18 Agosto 1945, sehari setelah proklamasi, PPKI mengesahkan Pancasila dalam Pembukaan UUD 1945 dengan rumusan yang kita kenal sekarang.\n\nPelajaran pentingnya: dasar negara kita lahir dari musyawarah dan kesediaan untuk mencari titik temu, bukan dari satu kelompok saja.',4),
(2,1,'Mengapa sila-sila Pancasila harus dibaca sebagai satu kesatuan','Kelima sila saling menjiwai. Memahaminya terpisah-pisah justru mengurangi maknanya.',
'Pancasila sering dihafalkan berurutan, padahal kelimanya saling terkait. Sila pertama menjiwai sila-sila lain, sementara sila kedua sampai kelima menjelaskan bagaimana nilai itu hidup bersama manusia lain.\n\nContohnya, persatuan (sila ketiga) tanpa keadilan (sila kelima) mudah retak. Musyawarah (sila keempat) tanpa kemanusiaan (sila kedua) bisa berubah menjadi sekadar adu suara.\n\nKarena itu, ketika menilai sebuah tindakan, tanyakan pada kelima sila sekaligus: apakah ini menghormati keyakinan, memanusiakan, mempersatukan, dibicarakan bersama, dan adil bagi semua?',3),
(3,1,'Gotong royong di zaman serba sibuk','Gotong royong tidak harus kerja bakti. Bentuknya bisa berubah, nilainya tetap sama.',
'Gotong royong adalah kerja bersama untuk kepentingan bersama tanpa mengharapkan imbalan pribadi. Di desa bentuknya bisa membangun jalan atau membersihkan saluran air. Di kota bentuknya bisa patungan membantu tetangga yang sakit, mengelola bank sampah, atau menjadi relawan kegiatan sekolah.\n\nMulailah dari yang kecil: hadir saat diundang kerja bakti, menawarkan bantuan tanpa diminta, dan tidak menumpuk pekerjaan kelompok pada satu orang.',3),
(3,1,'Toleransi bukan berarti setuju, tetapi menghormati','Cara menjaga hubungan baik di tengah perbedaan keyakinan, pendapat, dan latar belakang.',
'Toleransi sering disalahartikan sebagai harus menyetujui semua hal. Padahal toleransi berarti mengakui hak orang lain untuk berbeda dan memperlakukan mereka dengan hormat.\n\nDi sekolah, toleransi tampak ketika teman yang sedang beribadah diberi ruang dan waktu. Di kelas diskusi, toleransi tampak ketika kita mendengarkan sampai selesai sebelum menanggapi. Di lingkungan rumah, toleransi tampak ketika hari besar agama tetangga dihormati.',3),
(4,1,'Bijak bermedia sosial sebagai wujud nilai Pancasila','Dari memeriksa kabar sampai menahan komentar kasar: etika digital juga bagian dari Pancasila.',
'Ruang digital adalah ruang bersama. Nilai kemanusiaan menuntut kita tidak merundung. Nilai persatuan menuntut kita tidak menyebarkan kabar yang memecah belah. Nilai keadilan menuntut kita tidak menghakimi orang sebelum fakta jelas.\n\nKebiasaan sederhana yang membantu: periksa sumber sebelum membagikan, jeda sebelum membalas komentar yang memancing emosi, dan jangan membagikan data pribadi orang lain.',4),
(2,1,'Keadilan sosial: dari ruang kelas sampai kebijakan','Sila kelima bukan hanya urusan pemerintah. Ada bagian yang bisa kita kerjakan sendiri.',
'Keadilan sosial berarti setiap orang mendapat kesempatan dan perlakuan yang layak. Dalam kehidupan sehari-hari, ia tampak pada hal sederhana: pembagian tugas kelompok yang adil, memberi ruang bicara pada yang pendiam, dan tidak membeda-bedakan teman berdasarkan latar belakang ekonomi.\n\nDi tingkat yang lebih luas, keadilan sosial berarti peduli pada akses pendidikan, kesehatan, dan pekerjaan yang merata.',3);

INSERT INTO quiz_questions (question, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES
('Pancasila pertama kali dikemukakan oleh Ir. Soekarno dalam sidang BPUPKI pada tanggal...','29 Mei 1945','1 Juni 1945','22 Juni 1945','18 Agustus 1945','B','Pidato Soekarno tentang dasar negara disampaikan pada 1 Juni 1945, yang kini diperingati sebagai Hari Lahir Pancasila.'),
('Lambang sila pertama Pancasila adalah...','Rantai','Pohon beringin','Bintang','Kepala banteng','C','Sila pertama dilambangkan bintang bersudut lima dengan latar hitam.'),
('Lambang sila kedua, Kemanusiaan yang Adil dan Beradab, adalah...','Rantai','Padi dan kapas','Pohon beringin','Kepala banteng','A','Rantai bermata bulat dan persegi melambangkan hubungan sesama manusia.'),
('Pohon beringin merupakan lambang sila ke...','Pertama','Kedua','Ketiga','Keempat','C','Pohon beringin melambangkan sila Persatuan Indonesia karena akarnya kuat dan daunnya meneduhkan.'),
('Kepala banteng melambangkan sila yang berkaitan dengan...','Ketuhanan','Musyawarah dan kerakyatan','Keadilan sosial','Kemanusiaan','B','Kepala banteng melambangkan sila keempat, kerakyatan yang dipimpin oleh hikmat kebijaksanaan dalam permusyawaratan/perwakilan.'),
('Padi dan kapas adalah lambang sila...','Kedua','Ketiga','Kelima','Keempat','C','Padi dan kapas melambangkan kecukupan pangan dan sandang, yaitu keadilan sosial bagi seluruh rakyat Indonesia.'),
('Pancasila disahkan sebagai dasar negara oleh PPKI pada tanggal...','1 Juni 1945','17 Agustus 1945','18 Agustus 1945','5 Juli 1959','C','Sehari setelah proklamasi, PPKI mengesahkan UUD 1945 beserta Pembukaannya yang memuat Pancasila.'),
('Mengikuti kerja bakti di lingkungan RT adalah contoh pengamalan sila...','Pertama','Kedua','Ketiga','Keempat','C','Kerja bakti menumbuhkan kebersamaan dan semangat gotong royong yang memperkuat persatuan.'),
('Menghargai teman yang sedang beribadah merupakan pengamalan sila...','Pertama','Kedua','Keempat','Kelima','A','Menghormati kebebasan beribadah adalah inti sila Ketuhanan Yang Maha Esa.'),
('Menyelesaikan perbedaan pendapat di kelas dengan diskusi dan voting adalah wujud sila...','Pertama','Ketiga','Keempat','Kelima','C','Musyawarah untuk mufakat adalah semangat sila keempat.'),
('Tidak membeda-bedakan teman berdasarkan suku atau kekayaan sesuai dengan sila...','Kedua dan kelima','Hanya pertama','Hanya keempat','Tidak ada','A','Sikap itu mencerminkan perlakuan manusiawi (sila kedua) dan keadilan bagi semua (sila kelima).'),
('Semboyan Bhinneka Tunggal Ika berarti...','Satu nusa satu bangsa','Berbeda-beda tetapi tetap satu','Bersatu kita teguh','Tanah air kita','B','Semboyan ini menggambarkan persatuan di tengah keberagaman bangsa Indonesia.'),
('Sebelum membagikan kabar di media sosial, sikap paling tepat adalah...','Langsung membagikan agar cepat tersebar','Memeriksa sumber dan kebenarannya','Membagikan jika temannya banyak yang percaya','Menambahkan komentar pedas','B','Memeriksa kebenaran informasi mencerminkan tanggung jawab dan menjaga persatuan.'),
('Sila kelima Pancasila berbunyi...','Persatuan Indonesia','Keadilan sosial bagi seluruh rakyat Indonesia','Kemanusiaan yang adil dan beradab','Ketuhanan Yang Maha Esa','B','Sila kelima: Keadilan sosial bagi seluruh rakyat Indonesia.'),
('Pembukaan UUD 1945 yang memuat Pancasila terdapat pada alinea ke...','Pertama','Kedua','Ketiga','Keempat','D','Rumusan Pancasila tercantum pada alinea keempat Pembukaan UUD 1945.');

INSERT INTO challenges (title, description, sila, points) VALUES
('Bantu satu orang hari ini','Tawarkan bantuan kepada teman, tetangga, atau keluarga tanpa diminta.',2,15),
('Sapa dan kenali teman beda latar belakang','Ajak bicara seseorang yang jarang kamu ajak ngobrol di kelas atau lingkungan.',3,15),
('Jaga kebersihan lingkungan','Buang sampah pada tempatnya dan rapikan satu area bersama yang berantakan.',5,10),
('Ikut kerja bakti atau kegiatan kelompok','Hadir dan berkontribusi dalam kegiatan bersama, sekecil apa pun.',3,20),
('Dengarkan sampai selesai','Dalam satu diskusi, dengarkan pendapat berbeda sampai selesai sebelum menanggapi.',4,10),
('Ucapkan selamat hari raya','Ucapkan selamat pada teman atau tetangga yang merayakan hari besar agamanya.',1,10),
('Periksa sebelum membagikan','Cek kebenaran satu kabar di media sosial sebelum membagikannya.',2,10),
('Bagi giliran bicara','Dalam kerja kelompok, pastikan semua anggota mendapat kesempatan menyampaikan ide.',5,15);

INSERT INTO achievements (code, name, description, icon) VALUES
('first_quiz','Langkah Pertama','Menyelesaikan kuis pertama.','fa-flag'),
('quiz_master','Paham Sila','Mendapat nilai 80 atau lebih pada kuis.','fa-graduation-cap'),
('first_challenge','Tangan Terbuka','Menyelesaikan tantangan pertama.','fa-hand-holding-heart'),
('challenge_5','Rutin Berbuat Baik','Menyelesaikan 5 tantangan.','fa-seedling'),
('first_topic','Penyambung Lidah','Membuat topik diskusi pertama.','fa-comments'),
('points_100','Seratus Poin','Mengumpulkan 100 poin.','fa-trophy'),
('first_review','Suara Pengguna','Menulis ulasan pertama untuk Selaras.','fa-star');

INSERT INTO forum_topics (user_id, title, body) VALUES
(2,'Bagaimana cara bersikap saat teman beda pendapat soal agama?','Kadang diskusi dengan teman jadi panas. Menurut kalian bagaimana cara menjaga hubungan tetap baik tanpa harus mengalah soal keyakinan sendiri?'),
(2,'Contoh gotong royong yang pernah kalian ikuti','Boleh cerita pengalaman gotong royong di sekolah, kampus, atau lingkungan rumah. Siapa tahu bisa jadi ide kegiatan baru.');
INSERT INTO forum_comments (topic_id, user_id, body) VALUES
(1,1,'Mulai dari mendengarkan dulu. Menghormati tidak sama dengan menyetujui, dan keduanya bisa berjalan bersama.'),
(2,1,'Di kampus kami ada program bersih-bersih sungai tiap bulan. Seru dan terasa dampaknya.');

INSERT INTO reviews (user_id, rating, title, message) VALUES
(2,5,'Belajarnya jadi tidak membosankan','Kuis dan tantangan hariannya membuat saya mau membuka materi Pancasila lagi. Pembahasan jawaban di kuis juga jelas dan mudah dipahami.');
