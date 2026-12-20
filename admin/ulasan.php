<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$map = ['tayang' => "WHERE r.status = 'published'", 'sembunyi' => "WHERE r.status = 'hidden'"];
$s = is_string($_GET['s'] ?? null) ? $_GET['s'] : '';
if (!isset($map[$s])) $s = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = 'admin/ulasan.php' . (is_string($_POST['s'] ?? null) && isset($map[$_POST['s']]) ? '?s=' . $_POST['s'] : '');
    if (!csrf_check()) { flash('error', 'Sesi formulir kedaluwarsa. Coba lagi.'); redirect($back); }
    $id = (int)($_POST['id'] ?? 0); $act = $_POST['action'] ?? '';
    if ($act === 'hide' || $act === 'show') {
        $pdo->prepare('UPDATE reviews SET status = ? WHERE id = ?')->execute([$act === 'hide' ? 'hidden' : 'published', $id]);
        flash('success', $act === 'hide' ? 'Ulasan disembunyikan dari publik.' : 'Ulasan ditampilkan kembali.');
    } elseif ($act === 'delete') {
        $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
        flash('success', 'Ulasan dihapus permanen.');
    }
    redirect($back);
}

$sum = review_summary($pdo);
$hiddenN = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'hidden'")->fetchColumn();
$where = $map[$s] ?? '';
$per = 15;
$total = (int)$pdo->query("SELECT COUNT(*) FROM reviews r $where")->fetchColumn();
$page = min(page_num(), max(1, (int)ceil($total / $per)));
$st = $pdo->prepare("SELECT r.id, r.rating, r.title, r.message, r.status, r.created_at, u.name, u.email FROM reviews r JOIN users u ON u.id = r.user_id $where ORDER BY r.created_at DESC, r.id DESC LIMIT :lim OFFSET :off");
$st->bindValue(':lim', $per, PDO::PARAM_INT); $st->bindValue(':off', ($page - 1) * $per, PDO::PARAM_INT);
$st->execute(); $rows = $st->fetchAll();

$pageTitle = 'Moderasi ulasan'; $bodyClass = 'admin-page';
$adminTitle = 'Ulasan pengguna'; $adminDesc = 'Pantau rating dan sembunyikan ulasan yang melanggar etika atau tidak pantas.';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
?>
<section class="section" style="padding-top:2rem"><div class="container">
  <div class="admin-bar">
    <div class="chips" style="margin:0">
      <a class="chip<?= $s === '' ? ' is-on' : '' ?>" href="ulasan.php">Semua</a>
      <a class="chip<?= $s === 'tayang' ? ' is-on' : '' ?>" href="?s=tayang">Tayang</a>
      <a class="chip<?= $s === 'sembunyi' ? ' is-on' : '' ?>" href="?s=sembunyi">Disembunyikan <small>(<?= $hiddenN ?>)</small></a>
    </div>
    <p class="muted" style="margin:0">
      <?php if ($sum['n']): ?>Rata-rata <b><?= e(num1($sum['avg'])) ?></b> dari 5 &middot; <?= $sum['n'] ?> ulasan tayang
      <?php else: ?>Belum ada ulasan tayang<?php endif; ?>
    </p>
  </div>
  <div class="table-wrap card"><table class="table">
    <thead><tr><th>Ulasan</th><th>Penulis</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead><tbody>
    <?php foreach ($rows as $r): $hid = $r['status'] === 'hidden'; ?>
      <tr>
        <td data-l="Ulasan"><?= stars_html((float)$r['rating']) ?>
          <?php if ($r['title'] !== ''): ?><b style="display:block"><?= e($r['title']) ?></b><?php endif; ?>
          <small class="muted"><?= e(excerpt($r['message'], 200)) ?></small><small class="muted"><?= e(tgl($r['created_at'])) ?></small></td>
        <td data-l="Penulis"><?= e($r['name']) ?><small class="muted"><?= e($r['email']) ?></small></td>
        <td data-l="Status"><span class="pill <?= $hid ? 'bad' : 'ok' ?>"><?= $hid ? 'Disembunyikan' : 'Tayang' ?></span></td>
        <td class="acts">
          <form method="post"><?= csrf_field() ?><input type="hidden" name="s" value="<?= e($s) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="<?= $hid ? 'show' : 'hide' ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= $hid ? 'Tampilkan' : 'Sembunyikan' ?></button></form>
          <form method="post" data-confirm="Hapus ulasan ini permanen? Tindakan ini tidak bisa dibatalkan."><?= csrf_field() ?><input type="hidden" name="s" value="<?= e($s) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-danger btn-sm" type="submit">Hapus</button></form></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="4" class="muted">Belum ada ulasan.</td></tr><?php endif; ?>
    </tbody></table></div>
  <?= pager($total, $per, $page, $s !== '' ? ['s' => $s] : []) ?>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
