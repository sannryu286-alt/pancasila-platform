<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user($pdo);
if (!$user) { flash('warn', 'Akunmu tidak aktif atau tidak ditemukan.'); redirect('login.php'); }
$uid = (int)$user['id'];
$lv = level_info((int)$user['points']);

$one = function (string $sql, array $args = []) use ($pdo) { $s = $pdo->prepare($sql); $s->execute($args); return $s->fetch(); };
$qs = $one('SELECT COUNT(*) n, COALESCE(MAX(score/total*100),0) best, COALESCE(AVG(score/total*100),0) avg FROM quiz_results WHERE user_id = ?', [$uid]);
$chDone = (int)$one('SELECT COUNT(*) c FROM user_challenges WHERE user_id = ?', [$uid])['c'];
$chAll  = (int)$pdo->query('SELECT COUNT(*) FROM challenges WHERE is_active = 1')->fetchColumn();
$topics = (int)$one('SELECT COUNT(*) c FROM forum_topics WHERE user_id = ?', [$uid])['c'];
$hasReview = (int)$one('SELECT COUNT(*) c FROM reviews WHERE user_id = ?', [$uid])['c'] > 0;

$recent = $pdo->prepare('SELECT id, score, total, created_at FROM quiz_results WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 6');
$recent->execute([$uid]);
$recent = array_reverse($recent->fetchAll());           // lama -> baru untuk grafik batang

$doneList = $pdo->prepare('SELECT c.title, c.points, c.sila, uc.completed_at FROM user_challenges uc JOIN challenges c ON c.id = uc.challenge_id WHERE uc.user_id = ? ORDER BY uc.completed_at DESC, uc.id DESC LIMIT 5');
$doneList->execute([$uid]);
$doneList = $doneList->fetchAll();

$ach = $pdo->prepare('SELECT a.name, a.description, a.icon, ua.earned_at FROM achievements a LEFT JOIN user_achievements ua ON ua.achievement_id = a.id AND ua.user_id = ? ORDER BY ua.earned_at IS NULL, ua.earned_at, a.id');
$ach->execute([$uid]);
$ach = $ach->fetchAll();
$earned = count(array_filter($ach, fn($a) => $a['earned_at']));

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><div class="container">
  <p class="crumbs">Beranda / Dashboard</p>
  <h1>Halo, <?= e(explode(' ', trim($user['name']))[0]) ?>.</h1>
  <p class="lead">Ringkasan progres belajarmu sejak bergabung pada <?= e(tgl($user['created_at'])) ?>.</p>
  <div class="hero-cta" style="margin-top:1.4rem">
    <?php if (ready('selamat-datang.php')): ?><a class="btn btn-primary btn-sm" href="<?= url('selamat-datang.php') ?>">Panduan mulai</a><?php endif; ?>
    <?php if (ready('profil.php')): ?><a class="btn btn-ghost btn-sm" href="<?= url('profil.php') ?>">Profil saya</a><?php endif; ?>
    <?php if (ready('ulasan.php')): ?><a class="btn btn-ghost btn-sm" href="<?= url('ulasan.php#ulasan-saya') ?>"><?= $hasReview ? 'Ulasanku' : 'Beri ulasan' ?></a><?php endif; ?>
  </div>
</div></section>

<section class="section" style="padding-top:2rem"><div class="container">
  <div class="kpis">
    <div class="card kpi level">
      <span class="kpi-l">Level <?= $lv['level'] ?></span>
      <b data-count="<?= (int)$user['points'] ?>">0</b><span>poin</span>
      <div class="progress" data-progress="<?= $lv['pct'] ?>"><span></span></div>
      <small class="muted"><?= $lv['next'] ?> poin lagi menuju level <?= $lv['level'] + 1 ?></small>
    </div>
    <div class="card kpi"><span class="kpi-l">Kuis</span><b><?= (int)$qs['n'] ?></b><span>dikerjakan</span><small class="muted">Terbaik <?= (int)round($qs['best']) ?>% &middot; rata-rata <?= (int)round($qs['avg']) ?>%</small></div>
    <div class="card kpi"><span class="kpi-l">Tantangan</span><b><?= $chDone ?></b><span>dari <?= $chAll ?> selesai</span><div class="progress" data-progress="<?= $chAll ? (int)round($chDone / $chAll * 100) : 0 ?>"><span></span></div></div>
    <div class="card kpi"><span class="kpi-l">Forum</span><b><?= $topics ?></b><span>topik dibuat</span><small class="muted"><?= $earned ?> dari <?= count($ach) ?> pencapaian</small></div>
  </div>

  <div class="two-col dash-cols">
    <div class="card">
      <h2 style="font-size:1.4rem">Nilai kuis terakhir</h2>
      <?php if (!$recent): ?>
        <p class="muted">Belum ada data. <?php if (ready('kuis.php')): ?><a href="<?= url('kuis.php') ?>">Kerjakan kuis pertamamu</a>.<?php endif; ?></p>
      <?php else: ?>
        <div class="mini-bars" role="img" aria-label="Grafik batang nilai kuis terakhir">
          <?php foreach ($recent as $r): $p = (int)round($r['score'] / max(1, $r['total']) * 100); ?>
            <div class="mb"><span class="mb-v"><?= $p ?>%</span><i style="--h:<?= max($p, 4) ?>%"></i><small><?= e(date('j/n', strtotime($r['created_at']))) ?></small></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <div class="card">
      <h2 style="font-size:1.4rem">Tantangan terbaru</h2>
      <?php if (!$doneList): ?>
        <p class="muted">Belum ada tantangan selesai. <?php if (ready('tantangan.php')): ?><a href="<?= url('tantangan.php') ?>">Pilih satu untuk memulai</a>.<?php endif; ?></p>
      <?php else: ?>
        <ul class="plain-list">
          <?php foreach ($doneList as $d): ?>
            <li><span><span class="tag s<?= (int)$d['sila'] ?>">Sila <?= (int)$d['sila'] ?></span> <?= e($d['title']) ?></span><small class="muted">+<?= (int)$d['points'] ?> poin &middot; <?= e(tgl($d['completed_at'])) ?></small></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>

  <h2 style="font-size:1.6rem;margin-top:2.6rem">Pencapaian</h2>
  <div class="badges">
    <?php foreach ($ach as $a): $on = (bool)$a['earned_at']; ?>
      <div class="badge-card<?= $on ? ' is-on' : '' ?>">
        <span class="b-ico"><i class="fa-solid <?= e($a['icon']) ?>" aria-hidden="true"></i></span>
        <div><b><?= e($a['name']) ?></b><small><?= e($a['description']) ?></small>
          <small class="state"><?= $on ? 'Diraih ' . e(tgl($a['earned_at'])) : 'Belum diraih' ?></small></div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if (ready('ulasan.php') && !$hasReview): ?>
    <div class="cta reveal" style="margin-top:2.6rem">
      <div><h2 style="font-size:1.6rem">Bagaimana pengalamanmu di Selaras?</h2><p>Beri bintang dan ceritakan apa yang membantu. Kamu mendapat 5 poin dan satu pencapaian baru.</p></div>
      <a class="btn btn-primary" href="<?= url('ulasan.php#ulasan-saya') ?>">Tulis ulasan</a>
    </div>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
