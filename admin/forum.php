<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { flash('error', 'Sesi formulir kedaluwarsa. Coba lagi.'); redirect('admin/forum.php'); }
    $id = (int)($_POST['id'] ?? 0); $act = $_POST['action'] ?? '';
    $tab = ($_POST['tab'] ?? '') === 'komentar' ? 'komentar' : 'topik';
    $table = $tab === 'komentar' ? 'forum_comments' : 'forum_topics';      // nilai tetap dari daftar putih, bukan input
    if ($act === 'hide' || $act === 'show') {
        $pdo->prepare("UPDATE $table SET status = ? WHERE id = ?")->execute([$act === 'hide' ? 'hidden' : 'published', $id]);
        flash('success', $act === 'hide' ? 'Konten disembunyikan dari publik.' : 'Konten ditampilkan kembali.');
    } elseif ($act === 'delete') {
        $pdo->prepare("DELETE FROM $table WHERE id = ?")->execute([$id]);
        flash('success', 'Konten dihapus permanen.');
    }
    redirect('admin/forum.php?tab=' . $tab);
}
$tab = ($_GET['tab'] ?? '') === 'komentar' ? 'komentar' : 'topik';
if ($tab === 'topik') {
    $rows = $pdo->query('SELECT t.id, t.title AS head, t.body, t.status, t.created_at, u.name, t.id AS topic_id FROM forum_topics t JOIN users u ON u.id = t.user_id ORDER BY t.created_at DESC, t.id DESC LIMIT 50')->fetchAll();
} else {
    $rows = $pdo->query('SELECT c.id, t.title AS head, c.body, c.status, c.created_at, u.name, c.topic_id FROM forum_comments c JOIN users u ON u.id = c.user_id JOIN forum_topics t ON t.id = c.topic_id ORDER BY c.created_at DESC, c.id DESC LIMIT 50')->fetchAll();
}
$pageTitle = 'Moderasi forum'; $bodyClass = 'admin-page';
$adminTitle = 'Moderasi forum'; $adminDesc = 'Sembunyikan konten yang melanggar etika diskusi, atau hapus permanen bila perlu.';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
?>
<section class="section" style="padding-top:2rem"><div class="container">
  <div class="chips"><a class="chip<?= $tab === 'topik' ? ' is-on' : '' ?>" href="?tab=topik">Topik</a><a class="chip<?= $tab === 'komentar' ? ' is-on' : '' ?>" href="?tab=komentar">Komentar</a></div>
  <div class="table-wrap card"><table class="table">
    <thead><tr><th><?= $tab === 'topik' ? 'Topik' : 'Komentar (pada topik)' ?></th><th>Penulis</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead><tbody>
    <?php foreach ($rows as $r): $hid = $r['status'] === 'hidden'; ?>
      <tr><td data-l="Isi"><?php if ($tab === 'topik'): ?><a href="<?= url('forum.php?id=' . (int)$r['topic_id']) ?>"><b><?= e($r['head']) ?></b></a><?php else: ?><b><?= e(excerpt($r['body'], 120)) ?></b><small class="muted">pada: <a href="<?= url('forum.php?id=' . (int)$r['topic_id']) ?>"><?= e(excerpt($r['head'], 60)) ?></a></small><?php endif; ?>
          <?php if ($tab === 'topik'): ?><small class="muted"><?= e(excerpt($r['body'], 120)) ?></small><?php endif; ?><small class="muted"><?= e(tgl($r['created_at'])) ?></small></td>
        <td data-l="Penulis"><?= e($r['name']) ?></td><td data-l="Status"><span class="pill <?= $hid ? 'bad' : 'ok' ?>"><?= $hid ? 'Disembunyikan' : 'Tayang' ?></span></td>
        <td class="acts">
          <form method="post"><?= csrf_field() ?><input type="hidden" name="tab" value="<?= $tab ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="<?= $hid ? 'show' : 'hide' ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= $hid ? 'Tampilkan' : 'Sembunyikan' ?></button></form>
          <form method="post" data-confirm="Hapus permanen? Tindakan ini tidak bisa dibatalkan."><?= csrf_field() ?><input type="hidden" name="tab" value="<?= $tab ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-danger btn-sm" type="submit">Hapus</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="4" class="muted">Belum ada konten.</td></tr><?php endif; ?>
    </tbody></table></div>
  <p class="muted" style="font-size:.9rem">Menampilkan 50 konten terbaru.</p>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
