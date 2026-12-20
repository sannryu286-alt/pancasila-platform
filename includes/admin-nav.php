<?php
// Hero + subnavigasi panel admin. Set $adminTitle dan $adminDesc sebelum include.
$adminMenu = [
    'index.php' => ['Ringkasan', 'fa-gauge'], 'artikel.php' => ['Artikel', 'fa-book-open'], 'kuis.php' => ['Soal kuis', 'fa-circle-question'],
    'tantangan.php' => ['Tantangan', 'fa-hand-holding-heart'], 'pengguna.php' => ['Pengguna', 'fa-users'], 'forum.php' => ['Moderasi forum', 'fa-comments'], 'ulasan.php' => ['Ulasan', 'fa-star'], 'saran.php' => ['Pesan masuk', 'fa-inbox'],
];
$adminHere = basename($_SERVER['SCRIPT_NAME']);
$unread = (int)$pdo->query('SELECT COUNT(*) FROM suggestions WHERE is_read = 0')->fetchColumn();
?>
<section class="page-hero slim"><div class="container">
  <p class="crumbs">Panel admin</p>
  <h1><?= e($adminTitle ?? 'Admin') ?></h1>
  <?php if (!empty($adminDesc)): ?><p class="lead"><?= e($adminDesc) ?></p><?php endif; ?>
</div></section>
<div class="container">
  <nav class="admin-nav" aria-label="Menu admin">
    <?php foreach ($adminMenu as $f => [$l, $ico]): ?>
      <a class="<?= $adminHere === $f ? 'is-on' : '' ?>" href="<?= url('admin/' . $f) ?>"><i class="fa-solid <?= $ico ?>" aria-hidden="true"></i> <?= e($l) ?><?= ($f === 'saran.php' && $unread) ? ' <span class="count">' . $unread . '</span>' : '' ?></a>
    <?php endforeach; ?>
  </nav>
</div>
