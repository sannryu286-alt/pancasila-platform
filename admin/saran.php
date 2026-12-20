<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { flash('error', 'Sesi formulir kedaluwarsa. Coba lagi.'); redirect('admin/saran.php'); }
    $id = (int)($_POST['id'] ?? 0); $act = $_POST['action'] ?? '';
    if ($act === 'read') $pdo->prepare('UPDATE suggestions SET is_read = 1 - is_read WHERE id = ?')->execute([$id]);
    elseif ($act === 'all_read') { $pdo->exec('UPDATE suggestions SET is_read = 1 WHERE is_read = 0'); flash('success', 'Semua pesan ditandai sudah dibaca.'); }
    elseif ($act === 'delete') { $pdo->prepare('DELETE FROM suggestions WHERE id = ?')->execute([$id]); flash('success', 'Pesan dihapus.'); }
    redirect('admin/saran.php' . (!empty($_POST['f']) ? '?f=baru' : ''));
}
$onlyNew = ($_GET['f'] ?? '') === 'baru';
$where = $onlyNew ? 'WHERE is_read = 0' : '';
$per = 10;
$total = (int)$pdo->query("SELECT COUNT(*) FROM suggestions $where")->fetchColumn();
$page = min(page_num(), max(1, (int)ceil($total / $per)));
$st = $pdo->prepare("SELECT id, name, email, type, message, is_read, created_at FROM suggestions $where ORDER BY created_at DESC, id DESC LIMIT :lim OFFSET :off");
$st->bindValue(':lim', $per, PDO::PARAM_INT); $st->bindValue(':off', ($page - 1) * $per, PDO::PARAM_INT);
$st->execute(); $rows = $st->fetchAll();

$pageTitle = 'Pesan masuk'; $bodyClass = 'admin-page';
$adminTitle = 'Pesan masuk'; $adminDesc = 'Saran, kritik, dan pesan dari formulir kontak.';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
?>
<section class="section" style="padding-top:2rem"><div class="container">
  <div class="admin-bar">
    <div class="chips" style="margin:0"><a class="chip<?= $onlyNew ? '' : ' is-on' ?>" href="saran.php">Semua</a><a class="chip<?= $onlyNew ? ' is-on' : '' ?>" href="?f=baru">Belum dibaca</a></div>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="all_read"><button class="btn btn-ghost btn-sm" type="submit">Tandai semua dibaca</button></form>
  </div>
  <?php if (!$rows): ?><div class="empty"><h3>Tidak ada pesan</h3></div><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <article class="card msg<?= $r['is_read'] ? '' : ' unread' ?>">
      <div class="msg-head"><div><b><?= e($r['name']) ?></b> <span class="pill <?= $r['type'] === 'kritik' ? 'bad' : ($r['type'] === 'saran' ? 'ok' : '') ?>"><?= e($r['type']) ?></span>
        <small class="muted"><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a> &middot; <?= e(tgl($r['created_at'])) ?></small></div>
        <div class="acts">
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="f" value="<?= $onlyNew ? 'baru' : '' ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= $r['is_read'] ? 'Tandai belum dibaca' : 'Tandai dibaca' ?></button></form>
          <form method="post" data-confirm="Hapus pesan ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="f" value="<?= $onlyNew ? 'baru' : '' ?>"><button class="btn btn-danger btn-sm" type="submit">Hapus</button></form></div></div>
      <div class="prose"><?= paragraphs($r['message']) ?></div>
    </article>
  <?php endforeach; ?>
  <?= pager($total, $per, $page, $onlyNew ? ['f' => 'baru'] : []) ?>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
