<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// ---------- Selesaikan tantangan ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    $uid = (int)$_SESSION['user_id'];
    if (!csrf_check()) { flash('error', 'Sesi formulir kedaluwarsa. Coba lagi.'); redirect('tantangan.php'); }
    $cid = (int)($_POST['challenge_id'] ?? 0);
    $st = $pdo->prepare('SELECT id, title, points FROM challenges WHERE id = ? AND is_active = 1');
    $st->execute([$cid]);
    $c = $st->fetch();
    if (!$c) { flash('warn', 'Tantangan tidak ditemukan atau sudah tidak aktif.'); redirect('tantangan.php'); }

    $ins = $pdo->prepare('INSERT IGNORE INTO user_challenges (user_id, challenge_id) VALUES (?, ?)');
    $ins->execute([$uid, $cid]);
    if ($ins->rowCount() > 0) {                       // hanya pertama kali yang memberi poin
        add_points($pdo, $uid, (int)$c['points']);
        flash('success', '+' . (int)$c['points'] . ' poin: ' . $c['title']);
        award($pdo, $uid, 'first_challenge');
        $n = $pdo->prepare('SELECT COUNT(*) FROM user_challenges WHERE user_id = ?');
        $n->execute([$uid]);
        if ((int)$n->fetchColumn() >= 5) award($pdo, $uid, 'challenge_5');
        check_points_achievement($pdo, $uid);
    } else {
        flash('info', 'Tantangan ini sudah kamu selesaikan.');
    }
    redirect('tantangan.php' . (isset($_POST['sila']) && (int)$_POST['sila'] > 0 ? '?sila=' . (int)$_POST['sila'] : ''));
}

$filter = (int)($_GET['sila'] ?? 0);
if ($filter < 1 || $filter > 5) $filter = 0;
$list = $pdo->query('SELECT id, title, description, sila, points FROM challenges WHERE is_active = 1 ORDER BY sila, id')->fetchAll();
$done = [];
if (is_logged_in()) {
    $d = $pdo->prepare('SELECT challenge_id FROM user_challenges WHERE user_id = ?');
    $d->execute([$_SESSION['user_id']]);
    $done = array_flip($d->fetchAll(PDO::FETCH_COLUMN));
}
$sila = sila_data(); $pendek = sila_pendek();
$totalAll = count($list);
$doneAll = count(array_filter($list, fn($c) => isset($done[$c['id']])));
$shown = $filter ? array_values(array_filter($list, fn($c) => (int)$c['sila'] === $filter)) : $list;

$pageTitle = 'Tantangan Kebaikan';
$pageDesc = 'Tugas kecil sehari-hari yang memberi poin dan pencapaian.';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><div class="container">
  <p class="crumbs">Beranda / Tantangan</p>
  <h1>Satu tindakan kecil, satu sila yang hidup</h1>
  <p class="lead">Pilih tantangan, lakukan di dunia nyata, lalu tandai selesai untuk mengumpulkan poin.</p>
</div></section>

<section class="section" style="padding-top:2rem"><div class="container">
  <?php if (is_logged_in()): ?>
    <div class="card prog-card">
      <div><b><?= $doneAll ?></b> dari <?= $totalAll ?> tantangan selesai</div>
      <div class="progress" data-progress="<?= $totalAll ? (int)round($doneAll / $totalAll * 100) : 0 ?>"><span></span></div>
    </div>
  <?php else: ?>
    <div class="notice">Kamu bisa melihat semua tantangan. <a href="<?= url('login.php') ?>">Masuk</a> atau <a href="<?= url('register.php') ?>">daftar</a> untuk menyimpan progres dan mengumpulkan poin.</div>
  <?php endif; ?>

  <div class="chips" aria-label="Filter sila">
    <a class="chip<?= $filter === 0 ? ' is-on' : '' ?>" href="tantangan.php">Semua sila</a>
    <?php foreach ($pendek as $n => $nm): ?>
      <a class="chip<?= $filter === $n ? ' is-on' : '' ?>" href="?sila=<?= $n ?>">Sila <?= $n ?> &middot; <?= e($nm) ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (!$shown): ?>
    <div class="empty"><h3>Belum ada tantangan untuk sila ini</h3><a class="btn btn-ghost btn-sm" href="tantangan.php">Lihat semua</a></div>
  <?php else: ?>
  <div class="grid grid-2">
    <?php foreach ($shown as $i => $c): $isDone = isset($done[$c['id']]); $col = $sila[(int)$c['sila']]['warna'] ?? '#C49A53'; ?>
      <article class="card chal reveal<?= $isDone ? ' is-done' : '' ?>" data-d="<?= ($i % 6) * 60 ?>" style="--c:<?= e($col) ?>">
        <div class="chal-top">
          <span class="tag s<?= (int)$c['sila'] ?>">Sila <?= (int)$c['sila'] ?> &middot; <?= e($pendek[(int)$c['sila']] ?? '') ?></span>
          <span class="pts">+<?= (int)$c['points'] ?> poin</span>
        </div>
        <h3><?= e($c['title']) ?></h3>
        <p class="muted"><?= e($c['description']) ?></p>
        <?php if ($isDone): ?>
          <span class="done-badge"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Selesai</span>
        <?php elseif (is_logged_in()): ?>
          <form method="post" data-once>
            <?= csrf_field() ?><input type="hidden" name="challenge_id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="sila" value="<?= $filter ?>">
            <button class="btn btn-primary btn-sm" type="submit">Tandai selesai</button>
          </form>
        <?php else: ?>
          <a class="btn btn-ghost btn-sm" href="<?= url('login.php') ?>">Masuk untuk ikut</a>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
