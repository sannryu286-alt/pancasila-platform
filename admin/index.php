<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$n = fn(string $sql) => (int)$pdo->query($sql)->fetchColumn();
$rs = review_summary($pdo);
$avgRating = $rs['n'] ? num1($rs['avg']) . ' / 5' : '-';
$cards = [
    ['Pengguna aktif', $n("SELECT COUNT(*) FROM users WHERE role='user' AND is_active=1"), 'fa-users', 'pengguna.php'],
    ['Artikel', $n('SELECT COUNT(*) FROM articles'), 'fa-book-open', 'artikel.php'],
    ['Soal kuis', $n('SELECT COUNT(*) FROM quiz_questions'), 'fa-circle-question', 'kuis.php'],
    ['Tantangan aktif', $n('SELECT COUNT(*) FROM challenges WHERE is_active=1'), 'fa-hand-holding-heart', 'tantangan.php'],
    ['Topik forum', $n("SELECT COUNT(*) FROM forum_topics WHERE status='published'"), 'fa-comments', 'forum.php'],
    ['Ulasan tayang', $n("SELECT COUNT(*) FROM reviews WHERE status='published'"), 'fa-star', 'ulasan.php'],
    ['Pesan belum dibaca', $n('SELECT COUNT(*) FROM suggestions WHERE is_read=0'), 'fa-inbox', 'saran.php'],
    ['Rating rata-rata', $avgRating, 'fa-ranking-star', 'ulasan.php'],
];
$users = $pdo->query("SELECT name, email, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT 5")->fetchAll();
$msgs = $pdo->query('SELECT name, type, message, is_read, created_at FROM suggestions ORDER BY created_at DESC, id DESC LIMIT 5')->fetchAll();

$pageTitle = 'Admin'; $bodyClass = 'admin-page';
$adminTitle = 'Ringkasan'; $adminDesc = 'Gambaran cepat isi dan aktivitas platform.';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
?>
<section class="section" style="padding-top:2rem"><div class="container">
  <div class="admin-cards">
    <?php foreach ($cards as [$l, $v, $ico, $href]): ?>
      <a class="card lift admin-card" href="<?= url('admin/' . $href) ?>"><i class="fa-solid <?= $ico ?>" aria-hidden="true"></i><b><?= $v ?></b><span><?= e($l) ?></span></a>
    <?php endforeach; ?>
  </div>
  <div class="two-col" style="margin-top:2rem">
    <div class="card"><h2 style="font-size:1.3rem">Pengguna terbaru</h2>
      <ul class="plain-list"><?php foreach ($users as $u): ?><li><span><b><?= e($u['name']) ?></b><small class="muted"><?= e($u['email']) ?></small></span><small class="muted"><?= e(tgl($u['created_at'])) ?></small></li><?php endforeach; ?></ul>
    </div>
    <div class="card"><h2 style="font-size:1.3rem">Pesan terbaru</h2>
      <?php if (!$msgs): ?><p class="muted">Belum ada pesan masuk.</p><?php endif; ?>
      <ul class="plain-list"><?php foreach ($msgs as $m): ?><li><span><b><?= e($m['name']) ?></b> <span class="pill <?= $m['is_read'] ? '' : 'warn' ?>"><?= e($m['type']) ?></span><small class="muted"><?= e(excerpt($m['message'], 90)) ?></small></span><small class="muted"><?= e(tgl($m['created_at'])) ?></small></li><?php endforeach; ?></ul>
    </div>
  </div>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
