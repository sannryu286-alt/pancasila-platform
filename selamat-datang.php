<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user($pdo);
if (!$user) { flash('warn', 'Akunmu tidak aktif atau tidak ditemukan.'); redirect('login.php'); }
$uid = (int)$user['id'];

$count = function (string $sql) use ($pdo, $uid): int {
    $s = $pdo->prepare($sql); $s->execute([$uid]); return (int)$s->fetchColumn();
};
// [judul, penjelasan, sudah selesai?, berkas tujuan, label tombol, ikon]
$steps = [
    ['Akun sudah dibuat', 'Kamu resmi bergabung. Poin dan progresmu mulai tercatat dari sini.', true, 'dashboard.php', 'Lihat dashboard', 'fa-id-card'],
    ['Kerjakan kuis pertama', 'Uji pemahamanmu tentang lima sila dan lihat pembahasan tiap jawaban.', $count('SELECT COUNT(*) FROM quiz_results WHERE user_id = ?') > 0, 'kuis.php', 'Mulai kuis', 'fa-circle-question'],
    ['Selesaikan satu tantangan', 'Pilih tugas kebaikan kecil yang bisa kamu lakukan hari ini.', $count('SELECT COUNT(*) FROM user_challenges WHERE user_id = ?') > 0, 'tantangan.php', 'Lihat tantangan', 'fa-hand-holding-heart'],
    ['Mulai satu diskusi', 'Tanyakan atau ceritakan pengalamanmu di forum dengan santun.', $count('SELECT COUNT(*) FROM forum_topics WHERE user_id = ?') > 0, 'forum.php', 'Buka forum', 'fa-comments'],
    ['Tulis ulasan untuk Selaras', 'Beri bintang dan ceritakan apa yang membantu. Dapat 5 poin dan pencapaian baru.', $count('SELECT COUNT(*) FROM reviews WHERE user_id = ?') > 0, 'ulasan.php', 'Tulis ulasan', 'fa-star'],
];
$done = count(array_filter($steps, fn($s) => $s[2]));
$pct = (int)round($done / count($steps) * 100);
$sila = sila_data();

$pageTitle = 'Selamat datang';
$pageDesc = 'Panduan singkat untuk memulai belajar di Selaras.';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><div class="container">
  <p class="crumbs">Beranda / Mulai</p>
  <h1>Selamat datang, <?= e(explode(' ', trim($user['name']))[0]) ?>.</h1>
  <p class="lead">Akunmu sudah siap. Ini lima langkah singkat untuk memulai. Kerjakan kapan saja, urutannya bebas.</p>
</div></section>

<section class="section" style="padding-top:2rem"><div class="container welcome-layout">
  <div>
    <div class="card prog-card">
      <div class="chal-top"><b><?= $done ?> dari <?= count($steps) ?> langkah selesai</b><span class="pts"><?= $pct ?>%</span></div>
      <div class="progress" data-progress="<?= $pct ?>"><span></span></div>
    </div>
    <?php if ($done === count($steps)): ?>
      <div class="notice">Semua langkah sudah kamu selesaikan. Terima kasih sudah mencoba semua fitur Selaras.</div>
    <?php endif; ?>
    <ol class="steps">
      <?php foreach ($steps as $i => [$judul, $desc, $ok, $file, $label, $ico]): ?>
        <li class="card step<?= $ok ? ' is-done' : '' ?>" style="--c:<?= e($sila[$i + 1]['warna']) ?>;--on:<?= e(on_color($sila[$i + 1]['warna'])) ?>">
          <span class="step-no" aria-hidden="true"><?= $ok ? '<i class="fa-solid fa-check"></i>' : $i + 1 ?></span>
          <div class="step-body">
            <h3><?= e($judul) ?><?= $ok ? ' <span class="sr-only">(selesai)</span>' : '' ?></h3>
            <p class="muted"><?= e($desc) ?></p>
          </div>
          <?php if (ready($file)): ?>
            <a class="btn <?= $ok ? 'btn-ghost' : 'btn-primary' ?> btn-sm" href="<?= url($file) ?>"><?= ($ok && $i > 0) ? 'Buka lagi' : e($label) ?></a>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>

  <div class="side-stack">
    <div class="card">
      <h3>Belum kenal lima sila?</h3>
      <p class="muted">Mulai dari dasarnya dulu supaya kuis dan tantangan terasa lebih mudah.</p>
      <a class="btn btn-terra btn-sm" href="<?= url('sila.php') ?>">Baca lima sila</a>
    </div>
    <div class="card">
      <h3>Akunmu</h3>
      <p class="muted" style="margin-bottom:.4rem"><?= e($user['email']) ?></p>
      <p style="margin-bottom:1rem"><b><?= (int)$user['points'] ?></b> poin</p>
      <div class="form-actions">
        <a class="btn btn-ghost btn-sm" href="<?= url('profil.php') ?>">Atur profil</a>
        <a class="btn btn-ghost btn-sm" href="<?= url('dashboard.php') ?>">Dashboard</a>
      </div>
    </div>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
