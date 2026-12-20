<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$errors = []; $edit = null; $mode = 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { flash('error', 'Sesi formulir kedaluwarsa. Coba lagi.'); redirect('admin/tantangan.php'); }
    $act = $_POST['action'] ?? '';
    if ($act === 'delete') {
        $pdo->prepare('DELETE FROM challenges WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('success', 'Tantangan dihapus (beserta catatan penyelesaiannya).'); redirect('admin/tantangan.php');
    }
    if ($act === 'toggle') {
        $pdo->prepare('UPDATE challenges SET is_active = 1 - is_active WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('success', 'Status tantangan diubah.'); redirect('admin/tantangan.php');
    }
    if ($act === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $edit = ['id' => $id, 'title' => trim($_POST['title'] ?? ''), 'description' => trim($_POST['description'] ?? ''), 'sila' => (int)($_POST['sila'] ?? 0),
                 'points' => (int)($_POST['points'] ?? 0), 'is_active' => isset($_POST['is_active']) ? 1 : 0];
        $lt = mb_strlen($edit['title']); $ld = mb_strlen($edit['description']);
        if ($lt < 5 || $lt > 120) $errors['title'] = 'Judul 5 sampai 120 karakter.';
        if ($ld < 10 || $ld > 255) $errors['description'] = 'Deskripsi 10 sampai 255 karakter.';
        if ($edit['sila'] < 1 || $edit['sila'] > 5) $errors['sila'] = 'Pilih sila 1 sampai 5.';
        if ($edit['points'] < 1 || $edit['points'] > 500) $errors['points'] = 'Poin 1 sampai 500.';
        if (!$errors) {
            $v = [$edit['title'], $edit['description'], $edit['sila'], $edit['points'], $edit['is_active']];
            if ($id) { $pdo->prepare('UPDATE challenges SET title=?, description=?, sila=?, points=?, is_active=? WHERE id=?')->execute([...$v, $id]); flash('success', 'Tantangan diperbarui.'); }
            else { $pdo->prepare('INSERT INTO challenges (title, description, sila, points, is_active) VALUES (?,?,?,?,?)')->execute($v); flash('success', 'Tantangan ditambahkan.'); }
            redirect('admin/tantangan.php');
        }
        $mode = 'form';
    }
}
if ($mode !== 'form') {
    if (isset($_GET['baru'])) { $mode = 'form'; $edit = ['id' => 0, 'title' => '', 'description' => '', 'sila' => 1, 'points' => 10, 'is_active' => 1]; }
    elseif (isset($_GET['edit'])) {
        $st = $pdo->prepare('SELECT * FROM challenges WHERE id = ?'); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch();
        if (!$edit) { flash('warn', 'Tantangan tidak ditemukan.'); redirect('admin/tantangan.php'); }
        $mode = 'form';
    }
}
if ($mode === 'list') {
    $rows = $pdo->query('SELECT c.id, c.title, c.sila, c.points, c.is_active, (SELECT COUNT(*) FROM user_challenges uc WHERE uc.challenge_id = c.id) AS done FROM challenges c ORDER BY c.sila, c.id')->fetchAll();
}
$pageTitle = 'Kelola tantangan'; $bodyClass = 'admin-page';
$adminTitle = $mode === 'form' ? ($edit['id'] ? 'Edit tantangan' : 'Tantangan baru') : 'Kelola tantangan';
$adminDesc = 'Tantangan nonaktif tidak tampil bagi pengguna tetapi riwayatnya tetap tersimpan.';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
$f = fn($k) => isset($errors[$k]) ? ' has-error' : '';
$m = fn($k) => isset($errors[$k]) ? '<span class="err">' . e($errors[$k]) . '</span>' : '';
?>
<section class="section" style="padding-top:2rem"><div class="container">
<?php if ($mode === 'form'): ?>
  <form method="post" class="card form-card wide" novalidate data-once>
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    <div class="field<?= $f('title') ?>"><label for="title">Judul</label><input id="title" name="title" maxlength="120" value="<?= e($edit['title']) ?>" required><?= $m('title') ?></div>
    <div class="field<?= $f('description') ?>"><label for="description">Deskripsi</label><textarea id="description" name="description" rows="3" maxlength="255" required><?= e($edit['description']) ?></textarea><?= $m('description') ?></div>
    <div class="field-row">
      <div class="field<?= $f('sila') ?>"><label for="sila">Sila terkait</label><select id="sila" name="sila"><?php foreach (sila_pendek() as $n => $nm): ?><option value="<?= $n ?>"<?= (int)$edit['sila'] === $n ? ' selected' : '' ?>>Sila <?= $n ?> - <?= e($nm) ?></option><?php endforeach; ?></select><?= $m('sila') ?></div>
      <div class="field<?= $f('points') ?>"><label for="points">Poin</label><input id="points" name="points" type="number" min="1" max="500" value="<?= (int)$edit['points'] ?>" required><?= $m('points') ?></div>
    </div>
    <label class="check-line"><input type="checkbox" name="is_active" value="1"<?= $edit['is_active'] ? ' checked' : '' ?>> Aktif (tampil untuk pengguna)</label>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan</button><a class="btn btn-ghost" href="<?= url('admin/tantangan.php') ?>">Batal</a></div>
  </form>
<?php else: ?>
  <div class="admin-bar"><a class="btn btn-primary" href="?baru=1"><i class="fa-solid fa-plus" aria-hidden="true"></i> Tantangan baru</a></div>
  <div class="table-wrap card"><table class="table">
    <thead><tr><th>Judul</th><th>Sila</th><th>Poin</th><th>Selesai</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td data-l="Judul"><?= e($r['title']) ?></td><td data-l="Sila"><span class="tag s<?= (int)$r['sila'] ?>">Sila <?= (int)$r['sila'] ?></span></td><td data-l="Poin"><?= (int)$r['points'] ?></td><td data-l="Selesai"><?= (int)$r['done'] ?>x</td>
        <td data-l="Status"><span class="pill <?= $r['is_active'] ? 'ok' : '' ?>"><?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
        <td class="acts"><a class="btn btn-ghost btn-sm" href="?edit=<?= (int)$r['id'] ?>">Edit</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
          <form method="post" data-confirm="Hapus tantangan ini? Catatan penyelesaian pengguna ikut terhapus."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Hapus</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="muted">Belum ada tantangan.</td></tr><?php endif; ?>
    </tbody></table></div>
<?php endif; ?>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
