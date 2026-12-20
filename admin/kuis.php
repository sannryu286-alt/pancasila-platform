<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$errors = []; $edit = null; $mode = 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { flash('error', 'Sesi formulir kedaluwarsa. Coba lagi.'); redirect('admin/kuis.php'); }
    $act = $_POST['action'] ?? '';
    if ($act === 'delete') {
        $pdo->prepare('DELETE FROM quiz_questions WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        flash('success', 'Soal dihapus.'); redirect('admin/kuis.php');
    }
    if ($act === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $edit = ['id' => $id, 'question' => trim($_POST['question'] ?? ''), 'option_a' => trim($_POST['option_a'] ?? ''), 'option_b' => trim($_POST['option_b'] ?? ''),
                 'option_c' => trim($_POST['option_c'] ?? ''), 'option_d' => trim($_POST['option_d'] ?? ''), 'correct_option' => strtoupper($_POST['correct_option'] ?? ''),
                 'explanation' => trim($_POST['explanation'] ?? '')];
        if (mb_strlen($edit['question']) < 10) $errors['question'] = 'Pertanyaan minimal 10 karakter.';
        foreach (['a', 'b', 'c', 'd'] as $k) {
            $v = $edit['option_' . $k];
            if ($v === '' || mb_strlen($v) > 255) $errors['option_' . $k] = 'Pilihan wajib diisi (maksimal 255 karakter).';
        }
        if (!in_array($edit['correct_option'], ['A', 'B', 'C', 'D'], true)) $errors['correct_option'] = 'Pilih jawaban yang benar.';
        if (mb_strlen($edit['explanation']) < 10) $errors['explanation'] = 'Pembahasan minimal 10 karakter.';
        if (!$errors) {
            $vals = [$edit['question'], $edit['option_a'], $edit['option_b'], $edit['option_c'], $edit['option_d'], $edit['correct_option'], $edit['explanation']];
            if ($id) { $pdo->prepare('UPDATE quiz_questions SET question=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?, explanation=? WHERE id=?')->execute([...$vals, $id]); flash('success', 'Soal diperbarui.'); }
            else { $pdo->prepare('INSERT INTO quiz_questions (question, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES (?,?,?,?,?,?,?)')->execute($vals); flash('success', 'Soal ditambahkan.'); }
            redirect('admin/kuis.php');
        }
        $mode = 'form';
    }
}
if ($mode !== 'form') {
    if (isset($_GET['baru'])) { $mode = 'form'; $edit = ['id' => 0, 'question' => '', 'option_a' => '', 'option_b' => '', 'option_c' => '', 'option_d' => '', 'correct_option' => 'A', 'explanation' => '']; }
    elseif (isset($_GET['edit'])) {
        $st = $pdo->prepare('SELECT * FROM quiz_questions WHERE id = ?'); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch();
        if (!$edit) { flash('warn', 'Soal tidak ditemukan.'); redirect('admin/kuis.php'); }
        $mode = 'form';
    }
}
if ($mode === 'list') {
    $per = 12;
    $total = (int)$pdo->query('SELECT COUNT(*) FROM quiz_questions')->fetchColumn();
    $page = min(page_num(), max(1, (int)ceil($total / $per)));
    $st = $pdo->prepare('SELECT id, question, correct_option FROM quiz_questions ORDER BY id DESC LIMIT :lim OFFSET :off');
    $st->bindValue(':lim', $per, PDO::PARAM_INT); $st->bindValue(':off', ($page - 1) * $per, PDO::PARAM_INT);
    $st->execute(); $rows = $st->fetchAll();
}
$pageTitle = 'Kelola soal kuis'; $bodyClass = 'admin-page';
$adminTitle = $mode === 'form' ? ($edit['id'] ? 'Edit soal' : 'Soal baru') : 'Kelola soal kuis';
$adminDesc = 'Bank soal untuk kuis pengguna. Setiap kuis mengambil 10 soal secara acak.';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin-nav.php';
$f = fn($k) => isset($errors[$k]) ? ' has-error' : '';
$m = fn($k) => isset($errors[$k]) ? '<span class="err">' . e($errors[$k]) . '</span>' : '';
?>
<section class="section" style="padding-top:2rem"><div class="container">
<?php if ($mode === 'form'): ?>
  <form method="post" class="card form-card wide" novalidate data-once>
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    <div class="field<?= $f('question') ?>"><label for="question">Pertanyaan</label><textarea id="question" name="question" rows="3" required><?= e($edit['question']) ?></textarea><?= $m('question') ?></div>
    <div class="field-row">
      <?php foreach (['a', 'b', 'c', 'd'] as $k): ?>
        <div class="field<?= $f('option_' . $k) ?>"><label for="option_<?= $k ?>">Pilihan <?= strtoupper($k) ?></label><input id="option_<?= $k ?>" name="option_<?= $k ?>" maxlength="255" value="<?= e($edit['option_' . $k]) ?>" required><?= $m('option_' . $k) ?></div>
      <?php endforeach; ?>
    </div>
    <div class="field<?= $f('correct_option') ?>"><label for="correct_option">Jawaban benar</label>
      <select id="correct_option" name="correct_option"><?php foreach (['A', 'B', 'C', 'D'] as $k): ?><option<?= $edit['correct_option'] === $k ? ' selected' : '' ?>><?= $k ?></option><?php endforeach; ?></select><?= $m('correct_option') ?></div>
    <div class="field<?= $f('explanation') ?>"><label for="explanation">Pembahasan</label><textarea id="explanation" name="explanation" rows="3" required><?= e($edit['explanation']) ?></textarea><span class="hint">Ditampilkan kepada pengguna setelah kuis selesai.</span><?= $m('explanation') ?></div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan</button><a class="btn btn-ghost" href="<?= url('admin/kuis.php') ?>">Batal</a></div>
  </form>
<?php else: ?>
  <div class="admin-bar"><a class="btn btn-primary" href="?baru=1"><i class="fa-solid fa-plus" aria-hidden="true"></i> Soal baru</a><span class="muted"><?= $total ?> soal</span></div>
  <div class="table-wrap card"><table class="table">
    <thead><tr><th>Pertanyaan</th><th>Kunci</th><th><span class="sr-only">Aksi</span></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td data-l="Pertanyaan"><?= e(excerpt($r['question'], 110)) ?></td><td data-l="Kunci"><span class="pill"><?= e($r['correct_option']) ?></span></td>
        <td class="acts"><a class="btn btn-ghost btn-sm" href="?edit=<?= (int)$r['id'] ?>">Edit</a>
          <form method="post" data-confirm="Hapus soal ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Hapus</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="3" class="muted">Belum ada soal.</td></tr><?php endif; ?>
    </tbody></table></div>
  <?= pager($total, $per, $page) ?>
<?php endif; ?>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
