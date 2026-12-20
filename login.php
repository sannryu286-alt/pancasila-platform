<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect('index.php');

$error = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $fails = $_SESSION['login_fails'] ?? 0;
    $last  = $_SESSION['login_last'] ?? 0;
    if ($fails >= 5 && time() - $last < 300) {
        $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam beberapa menit.';
    } elseif (!csrf_check()) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif ($email === '' || $pass === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Isi email yang valid dan kata sandi.';
    } else {
        $st = $pdo->prepare('SELECT id,name,password,role,is_active FROM users WHERE email=?');
        $st->execute([$email]);
        $u = $st->fetch();
        if ($u && $u['is_active'] && password_verify($pass, $u['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$u['id'];
            $_SESSION['role'] = $u['role'];
            $_SESSION['name'] = $u['name'];
            unset($_SESSION['login_fails'], $_SESSION['login_last']);
            flash('success', 'Selamat datang kembali, ' . $u['name'] . '.');
            // Kembali ke halaman yang tadi dituju (?next=), kalau tidak ada: admin -> panel, pengguna -> dashboard
            redirect(safe_next() ?? (($u['role'] === 'admin' && ready('admin/index.php')) ? 'admin/index.php' : (ready('dashboard.php') ? 'dashboard.php' : 'index.php')));
        }
        $_SESSION['login_fails'] = $fails + 1; $_SESSION['login_last'] = time();
        $error = 'Email atau kata sandi tidak cocok.';
    }
}
$pageTitle = 'Masuk';
require __DIR__ . '/includes/header.php';
?>
<section class="auth">
  <div class="auth-side">
    <h2>Lanjutkan belajarmu</h2>
    <p>Poin, riwayat kuis, dan tantangan yang sudah kamu selesaikan tersimpan di akunmu.</p>
    <div class="bars" aria-hidden="true">
      <i style="--h:60%;--c:var(--sila1)"></i><i style="--h:85%;--c:var(--sila2)"></i><i style="--h:100%;--c:var(--sila3)"></i><i style="--h:75%;--c:var(--sila4)"></i><i style="--h:90%;--c:var(--sila5)"></i>
    </div>
  </div>
  <div class="auth-form">
    <form method="post" novalidate data-once>
      <h1 style="font-size:2rem">Masuk</h1>
      <?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
      <?= csrf_field() ?>
      <div class="field"><label for="email">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" value="<?= e($email) ?>" required></div>
      <div class="field"><label for="password">Kata sandi</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button type="button" class="btn btn-sm" style="padding:.2rem 0;color:var(--terra-d)" data-toggle-pass="password">Tampilkan</button></div>
      <button class="btn btn-primary btn-block" type="submit">Masuk</button>
      <p class="muted" style="margin-top:1.2rem">Belum punya akun? <a href="<?= url('register.php') ?>">Daftar di sini</a></p>
    </form>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
