<?php
// ---------- Output & navigasi ----------
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }

// ---------- Flash message (tampil sebagai toast) ----------
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function pull_flash(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

// ---------- CSRF ----------
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): bool {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

// ---------- Autentikasi ----------
function is_logged_in(): bool { return !empty($_SESSION['user_id']); }
function is_admin(): bool { return ($_SESSION['role'] ?? '') === 'admin'; }
function current_user(PDO $pdo): ?array {
    if (!is_logged_in()) return null;
    $st = $pdo->prepare('SELECT id,name,email,role,points,created_at FROM users WHERE id=? AND is_active=1');
    $st->execute([$_SESSION['user_id']]);
    $u = $st->fetch();
    if (!$u) { session_destroy(); return null; }
    return $u;
}
function require_login(): void {
    if (!is_logged_in()) {
        flash('warn', 'Masuk dulu untuk membuka halaman ini.');
        // Ingat halaman tujuan (hanya halaman di folder utama, metode GET) agar setelah masuk langsung kembali ke sana
        $to = 'login.php';
        $dir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && $dir === rtrim(BASE_URL, '/')) {
            $qs = $_SERVER['QUERY_STRING'] ?? '';
            $to .= '?next=' . rawurlencode(basename($_SERVER['SCRIPT_NAME']) . ($qs !== '' ? '?' . $qs : ''));
        }
        redirect($to);
    }
}
// Tujuan setelah masuk dari ?next= . Hanya nama berkas .php di folder utama (bukan URL luar), dan harus ada.
function safe_next(): ?string {
    $n = $_GET['next'] ?? '';
    if (!is_string($n) || !preg_match('/^[a-z0-9-]+\.php(\?[A-Za-z0-9=&_%-]*)?$/i', $n)) return null;
    $file = strtok($n, '?');
    if (in_array($file, ['login.php', 'register.php', 'logout.php'], true)) return null;
    return ready($file) ? $n : null;
}
function require_admin(): void {
    require_login();
    if (!is_admin()) { http_response_code(403); flash('error', 'Halaman ini khusus admin.'); redirect('index.php'); }
}

// ---------- Poin & pencapaian ----------
function add_points(PDO $pdo, int $userId, int $points): void {
    $pdo->prepare('UPDATE users SET points = points + ? WHERE id=?')->execute([$points, $userId]);
}
function award(PDO $pdo, int $userId, string $code): bool {
    $st = $pdo->prepare('SELECT id,name FROM achievements WHERE code=?');
    $st->execute([$code]);
    $a = $st->fetch();
    if (!$a) return false;
    $ins = $pdo->prepare('INSERT IGNORE INTO user_achievements (user_id, achievement_id) VALUES (?,?)');
    $ins->execute([$userId, $a['id']]);
    if ($ins->rowCount() > 0) { flash('success', 'Pencapaian baru: ' . $a['name']); return true; }
    return false;
}

// ---------- Teks ----------
function excerpt(string $s, int $n = 140): string {
    return mb_strlen($s) > $n ? mb_substr($s, 0, $n - 1) . '…' : $s;
}
function tgl(string $dt): string {
    $b = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $t = strtotime($dt);
    return date('j', $t) . ' ' . $b[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
}

// ---------- Data lima sila (dipakai beranda & halaman sila) ----------
function sila_data(): array {
    return [
        1 => ['nama' => 'Ketuhanan Yang Maha Esa', 'lambang' => 'Bintang', 'icon' => 'fa-star', 'warna' => '#C49A53',
              'makna' => 'Bangsa Indonesia mengakui adanya Tuhan dan menjamin kebebasan setiap warga untuk memeluk serta menjalankan keyakinannya dengan damai.',
              'nilai' => ['Percaya dan taat sesuai keyakinan', 'Saling menghormati antarumat beragama', 'Tidak memaksakan keyakinan kepada orang lain'],
              'contoh' => ['Memberi waktu bagi teman untuk beribadah', 'Tidak mengejek perayaan agama lain', 'Ikut menjaga kenyamanan saat hari besar keagamaan']],
        2 => ['nama' => 'Kemanusiaan yang Adil dan Beradab', 'lambang' => 'Rantai', 'icon' => 'fa-link', 'warna' => '#B66C50',
              'makna' => 'Setiap manusia memiliki martabat yang sama. Kita memperlakukan orang lain secara adil, santun, dan penuh empati.',
              'nilai' => ['Mengakui persamaan derajat dan hak', 'Mengembangkan sikap tenggang rasa', 'Berani membela kebenaran dan keadilan'],
              'contoh' => ['Tidak merundung teman di sekolah atau media sosial', 'Membantu korban bencana', 'Menolong orang yang kesulitan tanpa pamrih']],
        3 => ['nama' => 'Persatuan Indonesia', 'lambang' => 'Pohon beringin', 'icon' => 'fa-tree', 'warna' => '#4E7A5D',
              'makna' => 'Kita satu bangsa dengan beragam suku, bahasa, dan budaya. Perbedaan menjadi kekuatan, bukan alasan untuk berpecah.',
              'nilai' => ['Cinta tanah air dan bangsa', 'Menempatkan kepentingan bersama di atas golongan', 'Bangga pada keberagaman Indonesia'],
              'contoh' => ['Berteman tanpa memandang suku dan asal daerah', 'Mengikuti kerja bakti', 'Memakai produk dan budaya dalam negeri']],
        4 => ['nama' => 'Kerakyatan yang Dipimpin oleh Hikmat Kebijaksanaan dalam Permusyawaratan/Perwakilan', 'lambang' => 'Kepala banteng', 'icon' => 'fa-people-group', 'warna' => '#777D60',
              'makna' => 'Keputusan bersama diambil lewat musyawarah dengan kepala dingin, menghargai pendapat, dan bertanggung jawab pada hasilnya.',
              'nilai' => ['Mengutamakan musyawarah untuk mufakat', 'Menghargai pendapat yang berbeda', 'Menerima dan melaksanakan hasil keputusan bersama'],
              'contoh' => ['Memilih ketua kelas lewat pemungutan suara yang jujur', 'Diskusi kelompok yang memberi ruang bicara bagi semua', 'Rapat RT yang mendengarkan keluhan warga']],
        5 => ['nama' => 'Keadilan Sosial bagi Seluruh Rakyat Indonesia', 'lambang' => 'Padi dan kapas', 'icon' => 'fa-wheat-awn', 'warna' => '#D08C52',
              'makna' => 'Setiap orang berhak atas kesempatan, perlakuan, dan kesejahteraan yang layak, sehingga tidak ada yang tertinggal.',
              'nilai' => ['Bersikap adil kepada sesama', 'Menjaga keseimbangan hak dan kewajiban', 'Menghargai hasil kerja orang lain'],
              'contoh' => ['Membagi tugas kelompok secara merata', 'Tidak menyontek karena merugikan yang jujur', 'Berbagi dengan yang membutuhkan']],
    ];
}

// Cek apakah sebuah halaman sudah ada (dipakai agar tautan tahap berikutnya tidak rusak)
function ready(string $file): bool { return file_exists(dirname(__DIR__) . '/' . $file); }

// Warna teks yang terbaca di atas warna latar (hex): gelap untuk latar terang, krem untuk latar gelap
function on_color(string $hex): string {
    $h = ltrim($hex, '#');
    [$r, $g, $b] = array_map(fn($v) => hexdec($v) / 255, str_split($h, 2));
    $lin = fn($c) => $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
    $L = 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);
    return $L > 0.28 ? '#252923' : '#F2EADA';
}

// ---------- Helper tambahan (tahap lanjutan) ----------
// Pecah teks per paragraf (baris kosong) menjadi <p>, aman dari XSS
function paragraphs(string $s): string {
    $out = '';
    foreach (preg_split('/\R{2,}/', trim($s)) as $p) {
        $p = trim($p);
        if ($p !== '') $out .= '<p>' . nl2br(e($p)) . '</p>';
    }
    return $out;
}
function initial(string $name): string { return mb_strtoupper(mb_substr(trim($name), 0, 1)) ?: '?'; }

// Pencapaian "Seratus Poin": panggil setiap selesai menambah poin
function check_points_achievement(PDO $pdo, int $userId): void {
    $st = $pdo->prepare('SELECT points FROM users WHERE id=?');
    $st->execute([$userId]);
    if ((int)$st->fetchColumn() >= 100) award($pdo, $userId, 'points_100');
}
// Level: setiap 50 poin naik satu level
function level_info(int $points): array {
    $size = 50; $into = $points % $size;
    return ['level' => intdiv($points, $size) + 1, 'into' => $into, 'size' => $size, 'pct' => (int)round($into / $size * 100), 'next' => $size - $into];
}
// Jeda antar kiriman (anti-spam sederhana berbasis sesi). true = boleh kirim.
function cooldown(string $key, int $seconds): bool {
    $now = time();
    if ($now - ($_SESSION['cd_' . $key] ?? 0) < $seconds) return false;
    $_SESSION['cd_' . $key] = $now;
    return true;
}
// Pagination: nomor halaman aktif dari ?hal=
function page_num(): int { return max(1, (int)($_GET['hal'] ?? 1)); }
function pager(int $total, int $per, int $page, array $query = []): string {
    $pages = (int)ceil($total / $per);
    if ($pages <= 1) return '';
    unset($query['hal']);
    $link = function (int $p, string $label, string $cls = '', string $aria = '') use ($query) {
        $qs = http_build_query($p > 1 ? $query + ['hal' => $p] : $query);
        return '<a class="' . $cls . '" href="?' . e($qs) . '"' . ($aria ? ' aria-label="' . e($aria) . '"' : '') . '>' . $label . '</a>';
    };
    $h = '<nav class="pager" aria-label="Halaman">';
    if ($page > 1) $h .= $link($page - 1, '&larr;', 'pg', 'Halaman sebelumnya');
    for ($i = 1; $i <= $pages; $i++) {
        if ($i === 1 || $i === $pages || abs($i - $page) <= 1) $h .= $link($i, (string)$i, $i === $page ? 'pg is-on' : 'pg');
        elseif (abs($i - $page) === 2) $h .= '<span class="pg gap">…</span>';
    }
    if ($page < $pages) $h .= $link($page + 1, '&rarr;', 'pg', 'Halaman berikutnya');
    return $h . '</nav>';
}
// Peta nomor sila -> nama pendek
function sila_pendek(): array { return [1 => 'Ketuhanan', 2 => 'Kemanusiaan', 3 => 'Persatuan', 4 => 'Musyawarah', 5 => 'Keadilan']; }

// ---------- Ulasan & rating ----------
// Bintang statis. $value boleh pecahan (mis. rata-rata 4.3) -> bintang terisi sebagian.
function stars_html(float $value, string $class = ''): string {
    $value = max(0, min(5, $value));
    $pct = round($value / 5 * 100, 1);
    $label = str_replace('.', ',', (string)round($value, 1)) . ' dari 5';
    return '<span class="stars ' . e($class) . '" role="img" aria-label="Rating ' . e($label) . '">'
         . '<span class="stars-bg" aria-hidden="true">★★★★★</span>'
         . '<span class="stars-fg" aria-hidden="true" style="width:' . $pct . '%">★★★★★</span></span>';
}
// Ringkasan ulasan yang tayang: jumlah, rata-rata, dan sebaran per bintang (5..1)
function review_summary(PDO $pdo): array {
    $row = $pdo->query("SELECT COUNT(*) n, COALESCE(AVG(rating),0) avg FROM reviews WHERE status='published'")->fetch();
    $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    foreach ($pdo->query("SELECT rating, COUNT(*) c FROM reviews WHERE status='published' GROUP BY rating") as $r) {
        if (isset($dist[(int)$r['rating']])) $dist[(int)$r['rating']] = (int)$r['c'];
    }
    return ['n' => (int)$row['n'], 'avg' => (float)$row['avg'], 'dist' => $dist];
}
// Angka desimal gaya Indonesia: 4,3
function num1(float $v): string { return number_format($v, 1, ',', '.'); }

