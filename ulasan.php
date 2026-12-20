<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$user = current_user($pdo);
$uid  = $user ? (int)$user['id'] : 0;

// Ulasan milik pengguna yang sedang masuk (satu pengguna = satu ulasan, bisa diubah)
$mine = null;
if ($uid) {
    $st = $pdo->prepare('SELECT id, rating, title, message, status FROM reviews WHERE user_id = ?');
    $st->execute([$uid]);
    $mine = $st->fetch() ?: null;
}
$old = ['rating' => (int)($mine['rating'] ?? 0), 'title' => $mine['title'] ?? '', 'message' => $mine['message'] ?? ''];
$errors = [];
$post = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';

// ---------- Proses form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$uid) { flash('warn', 'Masuk dulu untuk menulis ulasan.'); redirect('login.php?next=ulasan.php'); }
    if (!csrf_check()) { flash('error', 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.'); redirect('ulasan.php'); }
    $act = $post('action');

    if ($act === 'delete') {
        $pdo->prepare('DELETE FROM reviews WHERE user_id = ?')->execute([$uid]);
        flash('success', 'Ulasanmu sudah dihapus.');
        redirect('ulasan.php');
    }

    $old['rating']  = (int)$post('rating');
    $old['title']   = $post('title');
    $old['message'] = $post('message');
    if ($old['rating'] < 1 || $old['rating'] > 5) $errors['rating'] = 'Pilih jumlah bintang, 1 sampai 5.';
    if (mb_strlen($old['title']) > 100) $errors['title'] = 'Judul maksimal 100 karakter.';
    $lm = mb_strlen($old['message']);
    if ($lm < 10 || $lm > 1000) $errors['message'] = 'Ulasan harus 10 sampai 1000 karakter.';
    if (!$errors && !cooldown('ulasan', 15)) $errors['form'] = 'Tunggu sebentar sebelum mengirim lagi.';

    if (!$errors) {
        if ($mine) {
            // Status (tayang/disembunyikan) tidak diubah oleh pengguna
            $pdo->prepare('UPDATE reviews SET rating = ?, title = ?, message = ? WHERE user_id = ?')
                ->execute([$old['rating'], $old['title'], $old['message'], $uid]);
            flash('success', 'Ulasanmu sudah diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO reviews (user_id, rating, title, message) VALUES (?,?,?,?)')
                ->execute([$uid, $old['rating'], $old['title'], $old['message']]);
            add_points($pdo, $uid, 5);
            flash('success', 'Terima kasih! Ulasanmu sudah tayang dan kamu mendapat 5 poin.');
            award($pdo, $uid, 'first_review');
            check_points_achievement($pdo, $uid);
        }
        redirect('ulasan.php#ulasan-saya');
    }
}

// ---------- Data tampilan ----------
$sum = review_summary($pdo);
$filter = (int)($_GET['bintang'] ?? 0);
if ($filter < 1 || $filter > 5) $filter = 0;
$where = "WHERE r.status = 'published'" . ($filter ? ' AND r.rating = ' . $filter : ''); // $filter sudah pasti angka 1-5

$per = 6;
$total = (int)$pdo->query("SELECT COUNT(*) FROM reviews r $where")->fetchColumn();
$page = min(page_num(), max(1, (int)ceil($total / $per)));
$st = $pdo->prepare("SELECT r.user_id, r.rating, r.title, r.message, r.created_at, u.name FROM reviews r JOIN users u ON u.id = r.user_id $where ORDER BY r.created_at DESC, r.id DESC LIMIT :lim OFFSET :off");
$st->bindValue(':lim', $per, PDO::PARAM_INT);
$st->bindValue(':off', ($page - 1) * $per, PDO::PARAM_INT);
$st->execute();
$rows = $st->fetchAll();

$pageTitle = 'Ulasan & Rating';
$pageDesc  = 'Baca ulasan pengguna dan beri penilaianmu untuk Selaras.';
require __DIR__ . '/includes/header.php';
$f = fn($k) => isset($errors[$k]) ? ' has-error' : '';
$m = fn($k) => isset($errors[$k]) ? '<span class="err">' . e($errors[$k]) . '</span>' : '';
?>
<section class="page-hero"><div class="container">
  <p class="crumbs">Beranda / Ulasan</p>
  <h1>Ulasan &amp; rating</h1>
  <p class="lead">Seberapa membantu Selaras untukmu? Ceritakan pengalamanmu, dan lihat apa kata pengguna lain.</p>
</div></section>

<section class="section" style="padding-top:2rem"><div class="container">
  <div class="rv-layout">
    <!-- Ringkasan rating -->
    <div class="card rv-summary">
      <?php if ($sum['n']): ?>
        <div class="rv-score">
          <b class="rv-avg"><?= e(num1($sum['avg'])) ?></b>
          <div><?= stars_html($sum['avg'], 'lg') ?><small class="muted">dari <?= $sum['n'] ?> ulasan</small></div>
        </div>
      <?php else: ?>
        <h2 style="font-size:1.4rem">Belum ada ulasan</h2>
        <p class="muted">Jadilah yang pertama menilai Selaras.</p>
      <?php endif; ?>
      <div class="rv-dist" role="group" aria-label="Sebaran rating">
        <?php foreach ($sum['dist'] as $star => $c): $pct = $sum['n'] ? round($c / $sum['n'] * 100) : 0; ?>
          <a class="rv-row<?= $filter === $star ? ' is-on' : '' ?>" href="?bintang=<?= $star ?>#daftar" aria-label="Tampilkan ulasan <?= $star ?> bintang (<?= $c ?>)">
            <span class="rv-star"><?= $star ?> ★</span>
            <span class="rv-bar" aria-hidden="true"><i style="--w:<?= $pct ?>%"></i></span>
            <span class="rv-n"><?= $c ?></span>
          </a>
        <?php endforeach; ?>
      </div>
      <?php if ($filter): ?><a class="link-btn" href="<?= url('ulasan.php') ?>#daftar">Tampilkan semua ulasan</a><?php endif; ?>
    </div>

    <!-- Form ulasan -->
    <?php if ($user): ?>
      <div class="card form-card" id="ulasan-saya">
        <h2 style="font-size:1.5rem"><?= $mine ? 'Ubah ulasanmu' : 'Tulis ulasanmu' ?></h2>
        <?php if ($mine): ?>
          <p class="notice" style="font-size:.95rem">
            <?= $mine['status'] === 'hidden'
                ? 'Ulasanmu sedang disembunyikan oleh admin sehingga tidak tampil di daftar publik.'
                : 'Ulasanmu sudah tayang di daftar. Kamu bisa mengubahnya kapan saja.' ?>
          </p>
        <?php else: ?>
          <p class="muted">Ulasan pertamamu memberi <b>+5 poin</b> dan pencapaian baru.</p>
        <?php endif; ?>
        <form method="post" novalidate data-once>
          <?php if (isset($errors['form'])): ?><div class="alert" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <fieldset class="field rate-field<?= $f('rating') ?>">
            <legend>Penilaian</legend>
            <div class="stars-input">
              <?php for ($i = 5; $i >= 1; $i--): ?>
                <input type="radio" id="rate<?= $i ?>" name="rating" value="<?= $i ?>"<?= $old['rating'] === $i ? ' checked' : '' ?>>
                <label for="rate<?= $i ?>" title="<?= $i ?> bintang"><span class="sr-only"><?= $i ?> bintang</span>★</label>
              <?php endfor; ?>
            </div>
            <?= $m('rating') ?>
          </fieldset>
          <div class="field<?= $f('title') ?>"><label for="title">Judul <small class="muted">(boleh dikosongkan)</small></label>
            <input id="title" name="title" maxlength="100" value="<?= e($old['title']) ?>" placeholder="Ringkas dalam satu kalimat"><?= $m('title') ?></div>
          <div class="field<?= $f('message') ?>"><label for="message">Ulasan</label>
            <textarea id="message" name="message" rows="5" maxlength="1000" placeholder="Apa yang membantu? Apa yang bisa lebih baik?" required><?= e($old['message']) ?></textarea>
            <span class="hint">10 sampai 1000 karakter.</span><?= $m('message') ?></div>
          <button class="btn btn-primary" type="submit"><?= $mine ? 'Simpan perubahan' : 'Kirim ulasan' ?></button>
        </form>
        <?php if ($mine): ?>
          <form method="post" data-confirm="Hapus ulasanmu? Tindakan ini tidak bisa dibatalkan." style="margin-top:.8rem">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete">
            <button class="btn btn-danger btn-sm" type="submit">Hapus ulasanku</button>
          </form>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="card rv-cta">
        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
        <h2 style="font-size:1.5rem">Masuk untuk menulis ulasan</h2>
        <p class="muted">Satu akun satu ulasan, supaya penilaian tetap jujur. Membaca ulasan tidak perlu akun.</p>
        <div class="form-actions">
          <a class="btn btn-primary" href="<?= url('login.php?next=ulasan.php') ?>">Masuk</a>
          <a class="btn btn-ghost" href="<?= url('register.php') ?>">Buat akun</a>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <!-- Daftar ulasan -->
  <h2 id="daftar" style="font-size:1.7rem;margin:3rem 0 1.2rem">
    <?= $filter ? 'Ulasan ' . $filter . ' bintang' : 'Apa kata pengguna' ?>
  </h2>
  <?php if (!$rows): ?>
    <div class="empty"><i class="fa-regular fa-comment-dots" aria-hidden="true"></i><h3>Belum ada ulasan di sini</h3>
      <p class="muted" style="margin:0"><?= $filter ? 'Belum ada ulasan dengan jumlah bintang ini.' : 'Ulasan yang masuk akan tampil di halaman ini.' ?></p></div>
  <?php endif; ?>
  <div class="rv-list">
    <?php foreach ($rows as $r): $own = (int)$r['user_id'] === $uid; ?>
      <article class="card rv-item<?= $own ? ' is-mine' : '' ?>">
        <div class="post-head">
          <span class="avatar sm" aria-hidden="true"><?= e(initial($r['name'])) ?></span>
          <div><b><?= e($r['name']) ?><?= $own ? ' <span class="pill ok">Kamu</span>' : '' ?></b><small class="muted"><?= e(tgl($r['created_at'])) ?></small></div>
          <span class="post-del"><?= stars_html((float)$r['rating']) ?></span>
        </div>
        <?php if ($r['title'] !== ''): ?><h3 style="margin-bottom:.4rem"><?= e($r['title']) ?></h3><?php endif; ?>
        <div class="prose"><?= paragraphs($r['message']) ?></div>
      </article>
    <?php endforeach; ?>
  </div>
  <?= pager($total, $per, $page, $filter ? ['bintang' => $filter] : []) ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
