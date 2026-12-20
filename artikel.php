<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$q   = trim($_GET['q'] ?? '');
$kat = trim($_GET['kat'] ?? '');
$cats = $pdo->query('SELECT c.name, c.slug, COUNT(a.id) AS n FROM categories c LEFT JOIN articles a ON a.category_id = c.id GROUP BY c.id, c.name, c.slug ORDER BY c.id')->fetchAll();

$where = []; $args = [];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(a.title LIKE :q1 OR a.summary LIKE :q2 OR a.content LIKE :q3)';
    $args[':q1'] = $args[':q2'] = $args[':q3'] = $like;
}
if ($kat !== '') { $where[] = 'c.slug = :kat'; $args[':kat'] = $kat; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$per = 6;
$st = $pdo->prepare("SELECT COUNT(*) FROM articles a JOIN categories c ON c.id = a.category_id $w");
$st->execute($args);
$total = (int)$st->fetchColumn();
$page = min(page_num(), max(1, (int)ceil($total / $per)));

$st = $pdo->prepare("SELECT a.id, a.title, a.summary, a.read_minutes, a.views, a.created_at, c.name AS cat
                     FROM articles a JOIN categories c ON c.id = a.category_id $w
                     ORDER BY a.created_at DESC, a.id DESC LIMIT :lim OFFSET :off");
foreach ($args as $k => $v) $st->bindValue($k, $v);
$st->bindValue(':lim', $per, PDO::PARAM_INT);
$st->bindValue(':off', ($page - 1) * $per, PDO::PARAM_INT);
$st->execute();
$items = $st->fetchAll();

$query = array_filter(['q' => $q, 'kat' => $kat], fn($v) => $v !== '');
$pageTitle = 'Artikel';
$pageDesc = 'Bacaan singkat tentang sejarah, makna, dan penerapan nilai Pancasila.';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><div class="container">
  <p class="crumbs">Beranda / Artikel</p>
  <h1>Bacaan singkat untuk memahami Pancasila</h1>
  <p class="lead">Cari berdasarkan kata kunci atau pilih kategori. Setiap artikel bisa selesai dibaca dalam beberapa menit.</p>
</div></section>

<section class="section" style="padding-top:2rem"><div class="container">
  <form class="toolbar" method="get" role="search">
    <div class="field search">
      <label class="sr-only" for="q">Cari artikel</label>
      <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Cari judul atau isi artikel…">
    </div>
    <?php if ($kat !== ''): ?><input type="hidden" name="kat" value="<?= e($kat) ?>"><?php endif; ?>
    <button class="btn btn-primary" type="submit">Cari</button>
  </form>

  <div class="chips" aria-label="Filter kategori">
    <a class="chip<?= $kat === '' ? ' is-on' : '' ?>" href="?<?= e(http_build_query($q !== '' ? ['q' => $q] : [])) ?>">Semua</a>
    <?php foreach ($cats as $c): ?>
      <a class="chip<?= $kat === $c['slug'] ? ' is-on' : '' ?>" href="?<?= e(http_build_query(array_filter(['q' => $q, 'kat' => $c['slug']]))) ?>"><?= e($c['name']) ?> <small><?= (int)$c['n'] ?></small></a>
    <?php endforeach; ?>
  </div>

  <?php if (!$items): ?>
    <div class="empty">
      <i class="fa-regular fa-face-frown" aria-hidden="true"></i>
      <h3>Tidak ada artikel yang cocok</h3>
      <p class="muted">Coba kata kunci lain atau hapus filter kategori.</p>
      <a class="btn btn-ghost btn-sm" href="artikel.php">Lihat semua artikel</a>
    </div>
  <?php else: ?>
    <p class="muted result-count"><?= $total ?> artikel<?= $q !== '' ? ' untuk &ldquo;' . e($q) . '&rdquo;' : '' ?></p>
    <div class="grid grid-3">
      <?php foreach ($items as $i => $a): ?>
        <a class="card lift art-card reveal" data-d="<?= $i * 70 ?>" href="<?= url('detail-artikel.php?id=' . (int)$a['id']) ?>">
          <span class="tag"><?= e($a['cat']) ?></span>
          <h3><?= e($a['title']) ?></h3>
          <p class="muted"><?= e($a['summary']) ?></p>
          <span class="meta"><?= e(tgl($a['created_at'])) ?> &middot; <?= (int)$a['read_minutes'] ?> menit baca &middot; <?= (int)$a['views'] ?>x dibaca</span>
          <span class="more">Baca selengkapnya</span>
        </a>
      <?php endforeach; ?>
    </div>
    <?= pager($total, $per, $page, $query) ?>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
