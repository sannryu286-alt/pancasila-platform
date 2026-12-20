<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect('index.php');

$errors = []; $old = ['name' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name'] = trim($_POST['name'] ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $conf = $_POST['confirm'] ?? '';

    if (!csrf_check()) $errors['form'] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    $len = mb_strlen($old['name']);
    if ($len < 3 || $len > 80) $errors['name'] = 'Nama harus 3 sampai 80 karakter.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 120) $errors['email'] = 'Format email belum valid.';
    if (strlen($pass) < 8) $errors['password'] = 'Kata sandi minimal 8 karakter.';
    elseif ($pass !== $conf) $errors['confirm'] = 'Konfirmasi kata sandi tidak sama.';

    if (!$errors) {
        $st = $pdo->prepare('SELECT 1 FROM users WHERE email=?');
        $st->execute([$old['email']]);
        if ($st->fetch()) $errors['email'] = 'Email ini sudah terdaftar. Coba masuk.';
    }
    if (!$errors) {
        $ins = $pdo->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?, 'user')");
        $ins->execute([$old['name'], $old['email'], password_hash($pass, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$pdo->lastInsertId();
        $_SESSION['role'] = 'user';
        $_SESSION['name'] = $old['name'];
        flash('success', 'Akun berhasil dibuat. Selamat belajar, ' . $old['name'] . '.');
        redirect(ready('selamat-datang.php') ? 'selamat-datang.php' : (ready('dashboard.php') ? 'dashboard.php' : 'index.php'));
    }
}
$pageTitle = 'Daftar';
require __DIR__ . '/includes/header.php';
$f = fn($k) => isset($errors[$k]) ? ' has-error' : '';
$m = fn($k) => isset($errors[$k]) ? '<span class="err">' . e($errors[$k]) . '</span>' : '';
?>
<section class="auth">
  <div class="auth-side">
    <h2>Mulai dari satu akun</h2>
    <p>Dengan akun, kamu bisa mengerjakan kuis, menyelesaikan tantangan, ikut berdiskusi, dan melihat progres belajarmu.</p>
    <div class="bars" aria-hidden="true">
      <i style="--h:60%;--c:var(--sila1)"></i><i style="--h:85%;--c:var(--sila2)"></i><i style="--h:100%;--c:var(--sila3)"></i><i style="--h:75%;--c:var(--sila4)"></i><i style="--h:90%;--c:var(--sila5)"></i>
    </div>
  </div>
  <div class="auth-form">
    <form method="post" novalidate data-once>
      <h1 style="font-size:2rem">Buat akun</h1>
      <?php if (!empty($errors['form'])): ?><div class="alert" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
      <?= csrf_field() ?>
      <div class="field<?= $f('name') ?>"><label for="name">Nama</label>
        <input id="name" name="name" type="text" autocomplete="name" value="<?= e($old['name']) ?>" required><?= $m('name') ?></div>
      <div class="field<?= $f('email') ?>"><label for="email">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" value="<?= e($old['email']) ?>" required><?= $m('email') ?></div>
      <div class="field<?= $f('password') ?>"><label for="password">Kata sandi</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
        <span class="hint">Minimal 8 karakter.</span><?= $m('password') ?></div>
      <div class="field<?= $f('confirm') ?>"><label for="confirm">Ulangi kata sandi</label>
        <input id="confirm" name="confirm" type="password" autocomplete="new-password" required><?= $m('confirm') ?></div>
      <button class="btn btn-primary btn-block" type="submit">Buat akun</button>
      <p class="muted" style="margin-top:1.2rem">Sudah punya akun? <a href="<?= url('login.php') ?>">Masuk</a></p>
    </form>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
