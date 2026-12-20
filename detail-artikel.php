<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT a.*, c.name AS cat, c.slug AS cat_slug, u.name AS author
                     FROM articles a JOIN categories c ON c.id = a.category_id LEFT JOIN users u ON u.id = a.author_id WHERE a.id = ?');
$st->execute([$id]);
$a = $st->fetch();
if (!$a) { http_response_code(404); flash('warn', 'Artikel tidak ditemukan.'); redirect('artikel.php'); }

// Hitung pembaca sekali per sesi agar angka tidak membengkak saat halaman dimuat ulang
if (empty($_SESSION['read'][$id])) {
    $pdo->prepare('UPDATE articles SET views = views + 1 WHERE id = ?')->execute([$id]);
    $_SESSION['read'][$id] = true;
    $a['views']++;
}
$rel = $pdo->prepare('SELECT id, title, read_minutes FROM articles WHERE category_id = ? AND id <> ? ORDER BY created_at DESC LIMIT 3');
$rel->execute([$a['category_id'], $id]);
$related = $rel->fetchAll();

$pageTitle = $a['title'];
$pageDesc = $a['summary'];
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><div class="container">
  <p class="crumbs"><a href="<?= url('index.php') ?>">Beranda</a> / <a href="<?= url('artikel.php') ?>">Artikel</a> / <?= e($a['cat']) ?></p>
  <h1><?= e($a['title']) ?></h1>
  <p class="lead"><?= e($a['summary']) ?></p>
  <p class="meta-line"><?= e(tgl($a['created_at'])) ?> &middot; <?= (int)$a['read_minutes'] ?> menit baca &middot; <?= (int)$a['views'] ?>x dibaca<?= $a['author'] ? ' &middot; oleh ' . e($a['author']) : '' ?></p>
</div></section>

<section class="section" style="padding-top:2.5rem"><div class="container article-layout">
  <article class="prose reveal">
    <?= paragraphs($a['content']) ?>
    <p class="prose-end"><a class="btn btn-ghost btn-sm" href="<?= url('artikel.php?kat=' . urlencode($a['cat_slug'])) ?>">Artikel lain di kategori <?= e($a['cat']) ?></a></p>
  </article>
  <aside class="side-stack">
    <?php if ($related): ?>
      <div class="card side-card">
        <h3>Bacaan terkait</h3>
        <ul class="plain-list">
          <?php foreach ($related as $r): ?>
            <li><a href="<?= url('detail-artikel.php?id=' . (int)$r['id']) ?>"><?= e($r['title']) ?></a><small class="muted"><?= (int)$r['read_minutes'] ?> menit baca</small></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
    <?php if (ready('kuis.php')): ?>
      <div class="card side-card">
        <h3>Sudah paham?</h3>
        <p class="muted">Uji pemahamanmu lewat kuis bertimer dan dapatkan poin.</p>
        <a class="btn btn-primary btn-sm" href="<?= url('kuis.php') ?>">Coba kuis</a>
      </div>
    <?php endif; ?>
  </aside>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
