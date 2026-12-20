<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user($pdo);
if (!$user) { flash('warn', 'Akunmu tidak aktif atau tidak ditemukan.'); redirect('login.php'); }
$uid = (int)$user['id'];

$errors = [];
$oldName = $user['name'];
$str = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : ''; // nilai mentah (kata sandi tidak di-trim)

// ---------- Proses form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { flash('error', 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.'); redirect('profil.php'); }
    $act = $str('action');

    if ($act === 'profile') {
        $oldName = trim($str('name'));
        $len = mb_strlen($oldName);
        if ($len < 3 || $len > 80) $errors['name'] = 'Nama harus 3 sampai 80 karakter.';
        if (!$errors) {
            $pdo->prepare('UPDATE users SET name = ? WHERE id = ?')->execute([$oldName, $uid]);
            $_SESSION['name'] = $oldName;
            flash('success', 'Nama berhasil diperbarui.');
            redirect('profil.php');
        }
    } elseif ($act === 'password') {
        $cur = $str('current'); $new = $str('newpass'); $conf = $str('confirm');
        $h = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $h->execute([$uid]);
        if (!password_verify($cur, (string)$h->fetchColumn())) $errors['current'] = 'Kata sandi saat ini tidak cocok.';
        if (strlen($new) < 8) $errors['newpass'] = 'Kata sandi baru minimal 8 karakter.';
        elseif ($new === $cur) $errors['newpass'] = 'Kata sandi baru harus berbeda dari yang lama.';
        elseif ($new !== $conf) $errors['confirm'] = 'Konfirmasi kata sandi tidak sama.';
        if (!$errors) {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true);
            flash('success', 'Kata sandi berhasil diganti.');
            redirect('profil.php');
        }
    }
}

// ---------- Data tampilan ----------
$count = function (string $sql) use ($pdo, $uid): int {
    $s = $pdo->prepare($sql); $s->execute([$uid]); return (int)$s->fetchColumn();
};
$lv = level_info((int)$user['points']);
$st = $pdo->prepare('SELECT rating, status FROM reviews WHERE user_id = ?');
$st->execute([$uid]);
$myReview = $st->fetch() ?: null;
$stat = [
    ['Kuis dikerjakan', $count('SELECT COUNT(*) FROM quiz_results WHERE user_id = ?')],
    ['Tantangan selesai', $count('SELECT COUNT(*) FROM user_challenges WHERE user_id = ?')],
    ['Topik forum', $count('SELECT COUNT(*) FROM forum_topics WHERE user_id = ?')],
    ['Pencapaian', $count('SELECT COUNT(*) FROM user_achievements WHERE user_id = ?')],
];

$pageTitle = 'Profil saya';
$pageDesc = 'Kelola data akun dan kata sandimu.';
require __DIR__ . '/includes/header.php';
$f = fn($k) => isset($errors[$k]) ? ' has-error' : '';
$m = fn($k) => isset($errors[$k]) ? '<span class="err">' . e($errors[$k]) . '</span>' : '';
?>
<section class="page-hero"><div class="container">
  <p class="crumbs"><a href="<?= url('index.php') ?>">Beranda</a> / Profil</p>
  <h1>Profil saya</h1>
  <p class="lead">Kelola data akunmu dan lihat ringkasan aktivitasmu di Selaras.</p>
</div></section>

<section class="section" style="padding-top:2rem"><div class="container">
  <div class="card profile-head">
    <span class="avatar big" aria-hidden="true"><?= e(initial($user['name'])) ?></span>
    <div class="profile-id">
      <h2 style="font-size:1.6rem;margin:0"><?= e($user['name']) ?> <span class="pill <?= $user['role'] === 'admin' ? 'warn' : 'ok' ?>"><?= $user['role'] === 'admin' ? 'Admin' : 'Anggota' ?></span></h2>
      <p class="muted" style="margin:0"><?= e($user['email']) ?> &middot; bergabung <?= e(tgl($user['created_at'])) ?></p>
      <div class="profile-level">
        <span><b>Level <?= $lv['level'] ?></b> &middot; <?= (int)$user['points'] ?> poin</span>
        <div class="progress" data-progress="<?= $lv['pct'] ?>"><span></span></div>
        <small class="muted"><?= $lv['next'] ?> poin lagi menuju level <?= $lv['level'] + 1 ?></small>
      </div>
    </div>
  </div>

  <div class="profile-stats">
    <?php foreach ($stat as [$l, $v]): ?><div class="card"><b><?= $v ?></b><span class="muted"><?= e($l) ?></span></div><?php endforeach; ?>
  </div>

  <div class="two-col" style="align-items:start">
    <form method="post" class="card form-card" novalidate data-once>
      <h3>Data akun</h3>
      <?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <div class="field<?= $f('name') ?>"><label for="name">Nama</label>
        <input id="name" name="name" autocomplete="name" value="<?= e($oldName) ?>" required><?= $m('name') ?></div>
      <div class="field"><label for="email">Email</label>
        <input id="email" value="<?= e($user['email']) ?>" disabled>
        <span class="hint">Email dipakai untuk masuk dan tidak dapat diubah di sini.</span></div>
      <button class="btn btn-primary" type="submit">Simpan nama</button>
    </form>

    <form method="post" class="card form-card" novalidate data-once>
      <h3>Ganti kata sandi</h3>
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <div class="field<?= $f('current') ?>"><label for="current">Kata sandi saat ini</label>
        <input id="current" name="current" type="password" autocomplete="current-password" required><?= $m('current') ?></div>
      <div class="field<?= $f('newpass') ?>"><label for="newpass">Kata sandi baru</label>
        <input id="newpass" name="newpass" type="password" autocomplete="new-password" minlength="8" required>
        <span class="hint">Minimal 8 karakter.</span><?= $m('newpass') ?>
        <button type="button" class="link-btn" data-toggle-pass="newpass">Tampilkan</button></div>
      <div class="field<?= $f('confirm') ?>"><label for="confirm">Ulangi kata sandi baru</label>
        <input id="confirm" name="confirm" type="password" autocomplete="new-password" required><?= $m('confirm') ?></div>
      <button class="btn btn-primary" type="submit">Ganti kata sandi</button>
    </form>
  </div>

  <div class="card" style="margin-top:1.8rem">
    <h3>Ulasanmu</h3>
    <?php if ($myReview): ?>
      <p style="margin-bottom:.8rem"><?= stars_html((float)$myReview['rating']) ?>
        <span class="muted"> &middot; <?= $myReview['status'] === 'hidden' ? 'sedang disembunyikan admin' : 'tayang di halaman ulasan' ?></span></p>
      <a class="btn btn-ghost btn-sm" href="<?= url('ulasan.php#ulasan-saya') ?>">Ubah ulasan</a>
    <?php else: ?>
      <p class="muted">Kamu belum menulis ulasan. Pendapatmu membantu Selaras berkembang.</p>
      <a class="btn btn-primary btn-sm" href="<?= url('ulasan.php#ulasan-saya') ?>">Tulis ulasan</a>
    <?php endif; ?>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
