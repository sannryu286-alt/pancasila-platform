<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$topicId = (int)($_GET['id'] ?? 0);

// ---------- Proses form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    $uid = (int)$_SESSION['user_id'];
    $act = $_POST['action'] ?? '';
    $back = $topicId ? 'forum.php?id=' . $topicId : 'forum.php';
    if (!csrf_check()) { flash('error', 'Sesi formulir kedaluwarsa. Coba lagi.'); redirect($back); }

    if ($act === 'topic') {
        $title = trim($_POST['title'] ?? ''); $body = trim($_POST['body'] ?? '');
        $lt = mb_strlen($title); $lb = mb_strlen($body);
        if ($lt < 5 || $lt > 150) { flash('error', 'Judul topik 5 sampai 150 karakter.'); $_SESSION['draft'] = [$title, $body]; redirect('forum.php#baru'); }
        if ($lb < 10 || $lb > 2000) { flash('error', 'Isi topik 10 sampai 2000 karakter.'); $_SESSION['draft'] = [$title, $body]; redirect('forum.php#baru'); }
        if (!cooldown('forum_post', 20)) { flash('warn', 'Tunggu sebentar sebelum mengirim lagi.'); $_SESSION['draft'] = [$title, $body]; redirect('forum.php#baru'); }
        $pdo->prepare('INSERT INTO forum_topics (user_id, title, body) VALUES (?,?,?)')->execute([$uid, $title, $body]);
        $newId = (int)$pdo->lastInsertId();
        flash('success', 'Topik berhasil dibuat.');
        award($pdo, $uid, 'first_topic');
        redirect('forum.php?id=' . $newId);
    }

    if ($act === 'comment' && $topicId) {
        $body = trim($_POST['body'] ?? ''); $lb = mb_strlen($body);
        $t = $pdo->prepare("SELECT id FROM forum_topics WHERE id = ? AND status = 'published'");
        $t->execute([$topicId]);
        if (!$t->fetch()) { flash('warn', 'Topik tidak tersedia.'); redirect('forum.php'); }
        if ($lb < 2 || $lb > 1000) { flash('error', 'Komentar 2 sampai 1000 karakter.'); $_SESSION['draft'] = ['', $body]; redirect($back . '#komentar'); }
        if (!cooldown('forum_post', 10)) { flash('warn', 'Tunggu sebentar sebelum mengirim lagi.'); $_SESSION['draft'] = ['', $body]; redirect($back . '#komentar'); }
        $pdo->prepare('INSERT INTO forum_comments (topic_id, user_id, body) VALUES (?,?,?)')->execute([$topicId, $uid, $body]);
        flash('success', 'Komentar terkirim.');
        redirect($back . '#komentar');
    }

    // Penulis (atau admin) boleh menghapus kontennya sendiri
    if ($act === 'del_topic') {
        $tid = (int)($_POST['tid'] ?? 0);
        $sql = is_admin() ? 'DELETE FROM forum_topics WHERE id = ?' : 'DELETE FROM forum_topics WHERE id = ? AND user_id = ' . $uid;
        $pdo->prepare($sql)->execute([$tid]);
        flash('success', 'Topik dihapus.'); redirect('forum.php');
    }
    if ($act === 'del_comment') {
        $cid = (int)($_POST['cid'] ?? 0);
        $sql = is_admin() ? 'DELETE FROM forum_comments WHERE id = ?' : 'DELETE FROM forum_comments WHERE id = ? AND user_id = ' . $uid;
        $pdo->prepare($sql)->execute([$cid]);
        flash('success', 'Komentar dihapus.'); redirect($back . '#komentar');
    }
    redirect($back);
}

$draft = $_SESSION['draft'] ?? ['', '']; unset($_SESSION['draft']);
$me = is_logged_in() ? (int)$_SESSION['user_id'] : 0;

if ($topicId) {
    $st = $pdo->prepare("SELECT t.*, u.name FROM forum_topics t JOIN users u ON u.id = t.user_id WHERE t.id = ? AND t.status = 'published'");
    $st->execute([$topicId]);
    $topic = $st->fetch();
    if (!$topic) { http_response_code(404); flash('warn', 'Topik tidak ditemukan.'); redirect('forum.php'); }
    $cm = $pdo->prepare("SELECT c.*, u.name FROM forum_comments c JOIN users u ON u.id = c.user_id WHERE c.topic_id = ? AND c.status = 'published' ORDER BY c.created_at, c.id");
    $cm->execute([$topicId]);
    $comments = $cm->fetchAll();
    $pageTitle = $topic['title'];
} else {
    $per = 8;
    $total = (int)$pdo->query("SELECT COUNT(*) FROM forum_topics WHERE status = 'published'")->fetchColumn();
    $page = min(page_num(), max(1, (int)ceil($total / $per)));
    $st = $pdo->prepare("SELECT t.id, t.title, t.body, t.created_at, u.name,
                           (SELECT COUNT(*) FROM forum_comments c WHERE c.topic_id = t.id AND c.status = 'published') AS replies
                         FROM forum_topics t JOIN users u ON u.id = t.user_id WHERE t.status = 'published'
                         ORDER BY t.created_at DESC, t.id DESC LIMIT :lim OFFSET :off");
    $st->bindValue(':lim', $per, PDO::PARAM_INT);
    $st->bindValue(':off', ($page - 1) * $per, PDO::PARAM_INT);
    $st->execute();
    $topics = $st->fetchAll();
    $pageTitle = 'Forum Diskusi';
}
$pageDesc = 'Diskusi santun tentang toleransi, persatuan, dan keadilan.';
require __DIR__ . '/includes/header.php';
?>
<?php if ($topicId): ?>
<section class="page-hero"><div class="container">
  <p class="crumbs"><a href="<?= url('forum.php') ?>">Forum</a> / Topik</p>
  <h1><?= e($topic['title']) ?></h1>
  <p class="meta-line">oleh <?= e($topic['name']) ?> &middot; <?= e(tgl($topic['created_at'])) ?></p>
</div></section>
<section class="section" style="padding-top:2rem"><div class="container thread">
  <article class="card post">
    <div class="post-head"><span class="avatar"><?= e(initial($topic['name'])) ?></span><div><b><?= e($topic['name']) ?></b><small class="muted"><?= e(tgl($topic['created_at'])) ?></small></div>
      <?php if ($me && ($me === (int)$topic['user_id'] || is_admin())): ?>
        <form method="post" class="post-del" data-confirm="Hapus topik ini beserta semua komentarnya?"><?= csrf_field() ?><input type="hidden" name="action" value="del_topic"><input type="hidden" name="tid" value="<?= (int)$topic['id'] ?>"><button class="link-btn" type="submit">Hapus</button></form>
      <?php endif; ?></div>
    <div class="prose"><?= paragraphs($topic['body']) ?></div>
  </article>

  <h2 id="komentar" style="font-size:1.5rem;margin-top:2rem"><?= count($comments) ?> komentar</h2>
  <?php foreach ($comments as $c): ?>
    <div class="card post comment">
      <div class="post-head"><span class="avatar sm"><?= e(initial($c['name'])) ?></span><div><b><?= e($c['name']) ?></b><small class="muted"><?= e(tgl($c['created_at'])) ?></small></div>
        <?php if ($me && ($me === (int)$c['user_id'] || is_admin())): ?>
          <form method="post" class="post-del" data-confirm="Hapus komentar ini?"><?= csrf_field() ?><input type="hidden" name="action" value="del_comment"><input type="hidden" name="cid" value="<?= (int)$c['id'] ?>"><button class="link-btn" type="submit">Hapus</button></form>
        <?php endif; ?></div>
      <div class="prose"><?= paragraphs($c['body']) ?></div>
    </div>
  <?php endforeach; ?>
  <?php if (!$comments): ?><p class="muted">Belum ada komentar. Jadilah yang pertama menanggapi.</p><?php endif; ?>

  <?php if (is_logged_in()): ?>
    <form method="post" class="card form-card" data-once>
      <?= csrf_field() ?><input type="hidden" name="action" value="comment">
      <div class="field"><label for="body">Tulis komentar</label>
        <textarea id="body" name="body" rows="4" maxlength="1000" required><?= e($draft[1]) ?></textarea>
        <span class="hint">Tanggapi idenya, bukan orangnya. Maksimal 1000 karakter.</span></div>
      <button class="btn btn-primary" type="submit">Kirim komentar</button>
    </form>
  <?php else: ?>
    <div class="notice"><a href="<?= url('login.php') ?>">Masuk</a> untuk ikut berkomentar.</div>
  <?php endif; ?>
</div></section>

<?php else: ?>
<section class="page-hero"><div class="container">
  <p class="crumbs">Beranda / Forum</p>
  <h1>Ruang bicara yang santun</h1>
  <p class="lead">Bahas toleransi, persatuan, dan keadilan dengan kepala dingin. Admin dapat menyembunyikan konten yang melanggar.</p>
</div></section>
<section class="section" style="padding-top:2rem"><div class="container forum-layout">
  <div>
    <?php if (!$topics): ?>
      <div class="empty"><h3>Belum ada topik</h3><p class="muted">Mulai diskusi pertama lewat formulir di samping.</p></div>
    <?php endif; ?>
    <?php foreach ($topics as $t): ?>
      <a class="card lift topic" href="<?= url('forum.php?id=' . (int)$t['id']) ?>">
        <span class="avatar"><?= e(initial($t['name'])) ?></span>
        <span class="topic-main">
          <h3><?= e($t['title']) ?></h3>
          <span class="muted"><?= e(excerpt($t['body'], 130)) ?></span>
          <small class="muted"><?= e($t['name']) ?> &middot; <?= e(tgl($t['created_at'])) ?></small>
        </span>
        <span class="replies"><b><?= (int)$t['replies'] ?></b>balasan</span>
      </a>
    <?php endforeach; ?>
    <?= pager($total, $per, $page) ?>
  </div>
  <aside class="side-stack" id="baru">
    <?php if (is_logged_in()): ?>
      <form method="post" class="card form-card" data-once>
        <h3>Mulai topik baru</h3>
        <?= csrf_field() ?><input type="hidden" name="action" value="topic">
        <div class="field"><label for="title">Judul</label><input id="title" name="title" maxlength="150" required value="<?= e($draft[0]) ?>"></div>
        <div class="field"><label for="body">Isi</label><textarea id="body" name="body" rows="5" maxlength="2000" required><?= e($draft[1]) ?></textarea></div>
        <button class="btn btn-primary btn-block" type="submit">Terbitkan</button>
      </form>
    <?php else: ?>
      <div class="card"><h3>Ingin ikut berdiskusi?</h3><p class="muted">Masuk untuk membuat topik dan berkomentar.</p>
        <a class="btn btn-primary btn-sm" href="<?= url('login.php') ?>">Masuk</a> <a class="btn btn-ghost btn-sm" href="<?= url('register.php') ?>">Daftar</a></div>
    <?php endif; ?>
    <div class="card"><h3>Etika diskusi</h3>
      <ul class="check"><li><span>Hormati perbedaan keyakinan dan pendapat.</span></li><li><span>Tanpa hinaan, ujaran kebencian, atau data pribadi.</span></li><li><span>Periksa fakta sebelum menyebarkan klaim.</span></li></ul></div>
  </aside>
</div></section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
