<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$cats = $pdo->query('SELECT id, name, slug FROM categories ORDER BY id')->fetchAll();
$catIds = array_map('intval', array_column($cats, 'id'));
$errors = []; $edit = null; $mode = 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { flash('error', 'Sesi formulir kedaluwarsa. Coba lagi.'); redirect('admin/artikel.php'); }
    $act = $_POST['action'] ?? '';

    if ($act === 'delete') {
        $pdo->prepare('DELETE FROM articles WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('success', 'Artikel dihapus.'); redirect('admin/artikel.php');
    }
    if ($act === 'add_cat') {
        $name = trim($_POST['cat_name'] ?? '');
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        if (mb_strlen($name) < 3 || mb_strlen($name) > 60 || $slug === '') flash('error', 'Nama kategori 3 sampai 60 karakter.');
        else {
            $ins = $pdo->prepare('INSERT IGNORE INTO categories (name, slug) VALUES (?, ?)');
            $ins->execute([$name, $slug]);
            flash($ins->rowCount() ? 'success' : 'warn', $ins->rowCount() ? 'Kategori ditambahkan.' : 'Kategori dengan nama itu sudah ada.');
        }
        redirect('admin/artikel.php');
    }
    if ($act === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $edit = ['id' => $id, 'category_id' => (int)($_POST['category_id'] ?? 0), 'title' => trim($_POST['title'] ?? ''), 'summary' => trim($_POST['summary'] ?? ''),
                 'content' => trim($_POST['content'] ?? ''), 'read_minutes' => (int)($_POST['read_minutes'] ?? 0)];
        $lt = mb_strlen($edit['title']); $ls = mb_strlen($edit['summary']);
        if ($lt < 5 || $lt > 160) $errors['title'] = 'Judul 5 sampai 160 karakter.';
        if ($ls < 10 || $ls > 255) $errors['summary'] = 'Ringkasan 10 sampai 255 karakter.';
        if (mb_strlen($edit['content']) < 50) $errors['content'] = 'Isi artikel minimal 50 karakter.';
        if (!in_array($edit['category_id'], $catIds, true)) $errors['category_id'] = 'Pilih kategori yang tersedia.';
        if ($edit['read_minutes'] < 1) $edit['read_minutes'] = max(1, (int)ceil(str_word_count($edit['content']) / 200)); // otomatis dari jumlah kata
        $edit['read_minutes'] = min($edit['read_minutes'], 60);
        if (!$errors) {
            if ($id) {
                $pdo->prepare('UPDATE articles SET category_id=?, title=?, summary=?, content=?, read_minutes=? WHERE id=?')
                    ->execute([$edit['category_id'], $edit['title'], $edit['summary'], $edit['content'], $edit['read_minutes'], $id]);
                flash('success', 'Artikel diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO articles (category_id, author_id, title, summary, content, read_minutes) VALUES (?,?,?,?,?,?)')
                    ->execute([$edit['category_id'], $_SESSION['user_id'], $edit['title'], $edit['summary'], $edit['content'], $edit['read_minutes']]);
                flash('success', 'Artikel diterbitkan.');
            }
            redirect('admin/artikel.php');
        }
        $mode = 'form';
    }
}
if ($mode !== 'form') {
    if (isset($_GET['baru'])) { $mode = 'form'; $edit = ['id' => 0, 'category_id' => $catIds[0] ?? 0, 'title' => '', 'summary' => '', 'content' => '', 'read_minutes' => 0]; }
    elseif (isset($_GET['edit'])) {
        $st = $pdo->prepare('SELECT id, category_id, title, summary, content, read_minutes FROM articles WHERE id = ?');
        $st->execute([(int)$_GET['edit']]);
        $edit = $st->fetch();
        if (!$edit) { flash('warn', 'Artikel tidak ditemukan.'); redirect('admin/artikel.php'); }
        $mode = 'form';
    }
}
if ($mode === 'list') {
    $per = 10;
    $total = (int)$pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn();
    $page = min(page_num(), max(1, (int)ceil($total / $per)));
    $st = $pdo->prepare('SELECT a.id, a.title, a.views, a.created_at, c.name AS cat FROM articles a JOIN categories c ON c.id = a.category_id ORDER BY a.created_at DESC, a.id DESC LIMIT :lim OFFSET :off');
    $st->bindValue(':lim', $per, PDO::PARAM_INT); $st->bindValue(':off', ($page - 1) * $per, PDO::PARAM_INT);
    $st->execute();
    $rows = $st->fetchAll();
}
$pageTitle = 'Kelola artikel'; $bodyClass = 'admin-page';
$adminTitle = $mode === 'form' ? ($edit['id'] ? 'Edit artikel' : 'Artikel baru') : 'Kelola artikel';
$adminDesc = 'Tambah, ubah, atau hapus artikel edukasi.';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
$f = fn($k) => isset($errors[$k]) ? ' has-error' : '';
$m = fn($k) => isset($errors[$k]) ? '<span class="err">' . e($errors[$k]) . '</span>' : '';
?>
<section class="section" style="padding-top:2rem"><div class="container">
<?php if ($mode === 'form'): ?>
  <form method="post" class="card form-card wide" novalidate data-once>
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    <div class="field<?= $f('title') ?>"><label for="title">Judul</label><input id="title" name="title" maxlength="160" value="<?= e($edit['title']) ?>" required><?= $m('title') ?></div>
    <div class="field-row">
      <div class="field<?= $f('category_id') ?>"><label for="category_id">Kategori</label>
        <select id="category_id" name="category_id"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$edit['category_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><?= $m('category_id') ?></div>
      <div class="field"><label for="read_minutes">Menit baca</label><input id="read_minutes" name="read_minutes" type="number" min="0" max="60" value="<?= (int)$edit['read_minutes'] ?>"><span class="hint">Isi 0 untuk dihitung otomatis.</span></div>
    </div>
    <div class="field<?= $f('summary') ?>"><label for="summary">Ringkasan</label><textarea id="summary" name="summary" rows="2" maxlength="255" required><?= e($edit['summary']) ?></textarea><?= $m('summary') ?></div>
    <div class="field<?= $f('content') ?>"><label for="content">Isi artikel</label><textarea id="content" name="content" rows="14" required><?= e($edit['content']) ?></textarea><span class="hint">Pisahkan paragraf dengan satu baris kosong.</span><?= $m('content') ?></div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan</button><a class="btn btn-ghost" href="<?= url('admin/artikel.php') ?>">Batal</a></div>
  </form>
<?php else: ?>
  <div class="admin-bar"><a class="btn btn-primary" href="?baru=1"><i class="fa-solid fa-plus" aria-hidden="true"></i> Artikel baru</a></div>
  <div class="table-wrap card"><table class="table">
    <thead><tr><th>Judul</th><th>Kategori</th><th>Dibaca</th><th>Tanggal</th><th><span class="sr-only">Aksi</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td data-l="Judul"><a href="<?= url('detail-artikel.php?id=' . (int)$r['id']) ?>"><?= e($r['title']) ?></a></td><td data-l="Kategori"><?= e($r['cat']) ?></td><td data-l="Dibaca"><?= (int)$r['views'] ?></td><td data-l="Tanggal"><?= e(tgl($r['created_at'])) ?></td>
        <td class="acts"><a class="btn btn-ghost btn-sm" href="?edit=<?= (int)$r['id'] ?>">Edit</a>
          <form method="post" data-confirm="Hapus artikel ini secara permanen?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Hapus</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="muted">Belum ada artikel.</td></tr><?php endif; ?>
    </tbody></table></div>
  <?= pager($total, $per, $page) ?>
  <form method="post" class="card form-card inline-add" data-once>
    <h3>Tambah kategori</h3>
    <?= csrf_field() ?><input type="hidden" name="action" value="add_cat">
    <div class="field"><label class="sr-only" for="cat_name">Nama kategori</label><input id="cat_name" name="cat_name" maxlength="60" placeholder="Nama kategori baru" required></div>
    <button class="btn btn-ghost btn-sm" type="submit">Tambah</button>
    <p class="muted" style="margin:.4rem 0 0;font-size:.9rem">Kategori sekarang: <?= e(implode(', ', array_column($cats, 'name'))) ?></p>
  </form>
<?php endif; ?>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
