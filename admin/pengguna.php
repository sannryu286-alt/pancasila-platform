<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$me = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { flash('error', 'Sesi formulir kedaluwarsa. Coba lagi.'); redirect('admin/pengguna.php'); }
    $id = (int)($_POST['id'] ?? 0); $act = $_POST['action'] ?? '';
    if ($id === $me) { flash('warn', 'Akunmu sendiri tidak bisa diubah dari sini.'); redirect('admin/pengguna.php'); }
    if ($act === 'toggle') {
        $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        flash('success', 'Status akun diubah.');
    } elseif ($act === 'role') {
        $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'user';
        $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]);
        flash('success', 'Peran pengguna diubah menjadi ' . $role . '.');
    }
    redirect('admin/pengguna.php' . (!empty($_POST['q']) ? '?q=' . urlencode($_POST['q']) : ''));
}

$q = trim($_GET['q'] ?? '');
$where = ''; $args = [];
if ($q !== '') { $where = 'WHERE name LIKE :a OR email LIKE :b'; $like = '%' . addcslashes($q, '%_\\') . '%'; $args = [':a' => $like, ':b' => $like]; }
$per = 12;
$c = $pdo->prepare("SELECT COUNT(*) FROM users $where"); $c->execute($args);
$total = (int)$c->fetchColumn();
$page = min(page_num(), max(1, (int)ceil($total / $per)));
$st = $pdo->prepare("SELECT id, name, email, role, points, is_active, created_at FROM users $where ORDER BY created_at DESC, id DESC LIMIT :lim OFFSET :off");
foreach ($args as $k => $v) $st->bindValue($k, $v);
$st->bindValue(':lim', $per, PDO::PARAM_INT); $st->bindValue(':off', ($page - 1) * $per, PDO::PARAM_INT);
$st->execute(); $rows = $st->fetchAll();

$pageTitle = 'Kelola pengguna'; $bodyClass = 'admin-page';
$adminTitle = 'Kelola pengguna'; $adminDesc = 'Nonaktifkan akun yang melanggar atau ubah peran. Akun nonaktif tidak bisa masuk.';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
?>
<section class="section" style="padding-top:2rem"><div class="container">
  <form class="toolbar" method="get" role="search">
    <div class="field search"><label class="sr-only" for="q">Cari pengguna</label><input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Cari nama atau email…"></div>
    <button class="btn btn-primary" type="submit">Cari</button>
  </form>
  <div class="table-wrap card"><table class="table">
    <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Poin</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead><tbody>
    <?php foreach ($rows as $r): $self = (int)$r['id'] === $me; ?>
      <tr><td data-l="Nama"><b><?= e($r['name']) ?></b><?= $self ? ' <span class="pill">Kamu</span>' : '' ?><small class="muted"><?= e(tgl($r['created_at'])) ?></small></td>
        <td data-l="Email"><?= e($r['email']) ?></td><td data-l="Peran"><span class="pill <?= $r['role'] === 'admin' ? 'warn' : '' ?>"><?= e($r['role']) ?></span></td><td data-l="Poin"><?= (int)$r['points'] ?></td>
        <td data-l="Status"><span class="pill <?= $r['is_active'] ? 'ok' : 'bad' ?>"><?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
        <td class="acts"><?php if (!$self): ?>
          <form method="post" data-confirm="<?= $r['is_active'] ? 'Nonaktifkan akun ini?' : 'Aktifkan kembali akun ini?' ?>"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="q" value="<?= e($q) ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
          <form method="post" data-confirm="<?= $r['role'] === 'admin' ? 'Jadikan pengguna biasa?' : 'Jadikan admin? Dia akan punya akses penuh ke panel ini.' ?>"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="role" value="<?= $r['role'] === 'admin' ? 'user' : 'admin' ?>"><input type="hidden" name="q" value="<?= e($q) ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= $r['role'] === 'admin' ? 'Jadikan user' : 'Jadikan admin' ?></button></form>
        <?php else: ?><span class="muted">-</span><?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="muted">Tidak ada pengguna yang cocok.</td></tr><?php endif; ?>
    </tbody></table></div>
  <?= pager($total, $per, $page, $q !== '' ? ['q' => $q] : []) ?>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
