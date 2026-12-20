<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$user = current_user($pdo);
$old = ['name' => $user['name'] ?? '', 'email' => $user['email'] ?? '', 'type' => 'saran', 'message' => ''];
$errors = [];
$types = ['saran' => 'Saran', 'kritik' => 'Kritik', 'pesan' => 'Pesan umum'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name']    = trim($_POST['name'] ?? '');
    $old['email']   = trim($_POST['email'] ?? '');
    $old['type']    = $_POST['type'] ?? 'saran';
    $old['message'] = trim($_POST['message'] ?? '');

    if (!csrf_check()) $errors['form'] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    if (trim($_POST['website'] ?? '') !== '') { flash('success', 'Terima kasih, pesanmu sudah terkirim.'); redirect('kontak.php'); } // kolom jebakan bot
    $ln = mb_strlen($old['name']);
    if ($ln < 2 || $ln > 80) $errors['name'] = 'Nama 2 sampai 80 karakter.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 120) $errors['email'] = 'Format email belum valid.';
    if (!isset($types[$old['type']])) $old['type'] = 'pesan';
    $lm = mb_strlen($old['message']);
    if ($lm < 10 || $lm > 2000) $errors['message'] = 'Pesan 10 sampai 2000 karakter.';
    if (!$errors && !cooldown('kontak', 30)) $errors['form'] = 'Tunggu sebentar sebelum mengirim pesan lagi.';

    if (!$errors) {
        $pdo->prepare('INSERT INTO suggestions (user_id, name, email, type, message) VALUES (?,?,?,?,?)')
            ->execute([$user['id'] ?? null, $old['name'], $old['email'], $old['type'], $old['message']]);
        flash('success', 'Terima kasih, pesanmu sudah terkirim.');
        redirect('kontak.php');
    }
}
$pageTitle = 'Kontak & Saran';
$pageDesc = 'Kirim saran, kritik, atau pesan untuk pengelola Selaras.';
require __DIR__ . '/includes/header.php';
$f = fn($k) => isset($errors[$k]) ? ' has-error' : '';
$m = fn($k) => isset($errors[$k]) ? '<span class="err">' . e($errors[$k]) . '</span>' : '';
?>
<section class="page-hero"><div class="container">
  <p class="crumbs">Beranda / Kontak</p>
  <h1>Ada saran untuk Selaras?</h1>
  <p class="lead">Masukanmu membantu platform ini tumbuh. Pesan akan dibaca oleh admin.</p>
</div></section>
<section class="section" style="padding-top:2rem"><div class="container two-col contact-layout">
  <form method="post" class="card form-card" novalidate data-once>
    <?php if (isset($errors['form'])): ?><div class="alert" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <div class="hp" aria-hidden="true"><label>Situs web <input name="website" tabindex="-1" autocomplete="off"></label></div>
    <div class="field<?= $f('name') ?>"><label for="name">Nama</label><input id="name" name="name" value="<?= e($old['name']) ?>" required><?= $m('name') ?></div>
    <div class="field<?= $f('email') ?>"><label for="email">Email</label><input id="email" name="email" type="email" value="<?= e($old['email']) ?>" required><?= $m('email') ?></div>
    <div class="field"><label for="type">Jenis pesan</label>
      <select id="type" name="type"><?php foreach ($types as $k => $l): ?><option value="<?= $k ?>"<?= $old['type'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div class="field<?= $f('message') ?>"><label for="message">Pesan</label><textarea id="message" name="message" rows="6" maxlength="2000" required><?= e($old['message']) ?></textarea><?= $m('message') ?></div>
    <button class="btn btn-primary" type="submit">Kirim pesan</button>
  </form>
  <div class="side-stack">
    <div class="card"><h3>Yang bisa kamu kirim</h3>
      <ul class="check"><li><span>Saran fitur atau topik artikel baru.</span></li><li><span>Kritik atas isi atau tampilan.</span></li><li><span>Laporan konten forum yang melanggar.</span></li></ul></div>
    <?php if (ready('ulasan.php')): ?>
    <div class="card"><h3>Mau menilai Selaras?</h3><p class="muted">Beri bintang dan baca ulasan pengguna lain di halaman ulasan.</p>
      <a class="btn btn-ghost btn-sm" href="<?= url('ulasan.php') ?>">Lihat ulasan</a></div>
    <?php endif; ?>
    <div class="card"><h3>Catatan</h3><p class="muted" style="margin:0">Selaras adalah proyek pembelajaran. Balasan tidak dikirim otomatis, tetapi setiap pesan dibaca.</p></div>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
