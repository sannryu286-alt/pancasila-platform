<?php
$pageTitle = 'Belajar Pancasila lewat praktik';
require_once __DIR__ . '/includes/header.php';

$stat = [
    'Anggota'            => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn(),
    'Kuis dikerjakan'    => (int)$pdo->query('SELECT COUNT(*) FROM quiz_results')->fetchColumn(),
    'Tantangan selesai'  => (int)$pdo->query('SELECT COUNT(*) FROM user_challenges')->fetchColumn(),
    'Artikel'            => (int)$pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn(),
];
$latest = $pdo->query('SELECT a.id,a.title,a.summary,a.read_minutes,a.created_at,c.name AS cat FROM articles a JOIN categories c ON c.id=a.category_id ORDER BY a.created_at DESC, a.id DESC LIMIT 3')->fetchAll();
$rv = review_summary($pdo);
$rvLatest = $rv['n'] ? $pdo->query("SELECT r.rating, r.title, r.message, r.created_at, u.name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.status = 'published' ORDER BY r.created_at DESC, r.id DESC LIMIT 3")->fetchAll() : [];
$sila = sila_data();
$pendek = [1 => 'Ketuhanan', 2 => 'Kemanusiaan', 3 => 'Persatuan', 4 => 'Musyawarah', 5 => 'Keadilan'];
$fitur = [
    ['kuis.php', 'fa-circle-question', 'Kuis bertimer', 'Uji pemahamanmu, lihat pembahasan tiap jawaban, dan pantau riwayat nilai.'],
    ['tantangan.php', 'fa-hand-holding-heart', 'Tantangan kebaikan', 'Tugas kecil sehari-hari yang memberi poin dan pencapaian saat selesai.'],
    ['forum.php', 'fa-comments', 'Forum diskusi', 'Bahas toleransi, persatuan, dan keadilan dengan tetap santun dan dimoderasi.'],
    ['artikel.php', 'fa-book-open', 'Artikel edukasi', 'Bacaan singkat per kategori, lengkap dengan pencarian.'],
];
?>
<section class="hero">
  <div class="hero-deco" aria-hidden="true">
    <div class="glow"></div>
    <div class="ring" data-parallax="0.12"><svg viewBox="0 0 400 400" class="ring-rot" fill="none" stroke="#C49A53"><circle cx="200" cy="200" r="190" stroke-opacity=".38" stroke-dasharray="2 8"/><circle cx="200" cy="200" r="160" stroke-opacity=".2"/><circle cx="200" cy="200" r="92" stroke-opacity=".14"/><line x1="200.0" y1="82.0" x2="200.0" y2="10.0" stroke="#C49A53" stroke-opacity=".28"/><line x1="312.2" y1="163.5" x2="380.7" y2="141.3" stroke="#C49A53" stroke-opacity=".28"/><line x1="269.4" y1="295.5" x2="311.7" y2="353.7" stroke="#C49A53" stroke-opacity=".28"/><line x1="130.6" y1="295.5" x2="88.3" y2="353.7" stroke="#C49A53" stroke-opacity=".28"/><line x1="87.8" y1="163.5" x2="19.3" y2="141.3" stroke="#C49A53" stroke-opacity=".28"/><circle cx="200.0" cy="10.0" r="16" fill="none" stroke="#C49A53" stroke-opacity=".45"/><circle cx="200.0" cy="10.0" r="8" fill="#C49A53"/><circle cx="380.7" cy="141.3" r="16" fill="none" stroke="#B66C50" stroke-opacity=".45"/><circle cx="380.7" cy="141.3" r="8" fill="#B66C50"/><circle cx="311.7" cy="353.7" r="16" fill="none" stroke="#6c9a7b" stroke-opacity=".45"/><circle cx="311.7" cy="353.7" r="8" fill="#6c9a7b"/><circle cx="88.3" cy="353.7" r="16" fill="none" stroke="#777D60" stroke-opacity=".45"/><circle cx="88.3" cy="353.7" r="8" fill="#777D60"/><circle cx="19.3" cy="141.3" r="16" fill="none" stroke="#D08C52" stroke-opacity=".45"/><circle cx="19.3" cy="141.3" r="8" fill="#D08C52"/></svg><svg viewBox="0 0 400 400" class="ring-rot back"><polygon points="200.0,82.0 227.6,162.0 312.2,163.5 244.7,214.5 269.4,295.5 200.0,247.0 130.6,295.5 155.3,214.5 87.8,163.5 172.4,162.0" fill="rgba(196,154,83,.10)" stroke="#C49A53" stroke-opacity=".7" stroke-width="1.2" stroke-linejoin="round"/><circle cx="200" cy="200" r="5" fill="#C49A53"/></svg></div>
  </div>
  <div class="container hero-grid">
    <div>
      <h1 data-split>Pancasila itu dipraktikkan, bukan sekadar dihafalkan.</h1>
      <p class="lead" data-in style="--k:3">Selaras membantu kamu memahami lima sila lewat artikel, kuis, tantangan harian, dan diskusi yang sopan. Mulai dari hal kecil di kelas, rumah, dan layar ponselmu.</p>
      <div class="hero-cta" data-in style="--k:4">
        <a class="btn btn-primary" href="<?= url('sila.php') ?>">Mulai dari lima sila</a>
        <?php if (!is_logged_in()): ?><a class="btn btn-ghost" href="<?= url('register.php') ?>">Buat akun gratis</a>
        <?php elseif (ready('kuis.php')): ?><a class="btn btn-ghost" href="<?= url('kuis.php') ?>">Coba kuis</a><?php endif; ?>
      </div>
    </div>
    <div class="bands" role="list" aria-label="Lima sila Pancasila">
      <?php foreach ($sila as $n => $s): ?>
        <a class="band" role="listitem" href="<?= url('sila.php#sila-' . $n) ?>" style="--c:<?= e($s['warna']) ?>;--on:<?= e(on_color($s['warna'])) ?>" aria-label="Sila <?= $n ?>: <?= e($pendek[$n]) ?>">
          <span class="b-no"><?= $n ?></span>
          <i class="fa-solid <?= e($s['icon']) ?> b-icon" aria-hidden="true"></i>
          <span class="b-label"><?= e($pendek[$n]) ?></span>
          <div class="b-body">
            <h3><?= e($pendek[$n]) ?></h3>
            <p><?= e(excerpt($s['makna'], 110)) ?></p>
            <span>Pelajari sila <?= $n ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container split-layout">
    <div class="section-head reveal">
      <h2>Empat cara belajar yang bisa kamu pakai sekarang</h2>
      <p>Setiap fitur punya fungsi sendiri. Pilih yang paling cocok dengan waktumu.</p>
    </div>
    <div class="feature-list reveal" data-d="120">
      <?php foreach ($fitur as [$file, $ico, $judul, $desc]): $ok = ready($file); ?>
        <a class="feature<?= $ok ? '' : ' is-soon' ?>" href="<?= $ok ? url($file) : '#' ?>">
          <span class="f-ico"><i class="fa-solid <?= $ico ?>" aria-hidden="true"></i></span>
          <span><h3><?= e($judul) ?><?= $ok ? '' : ' (segera hadir)' ?></h3><p><?= e($desc) ?></p></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section sec-forest">
  <div class="container">
    <div class="section-head reveal">
      <h2>Bacaan terbaru</h2>
      <p>Artikel singkat yang bisa selesai dibaca dalam beberapa menit.</p>
    </div>
    <div class="grid grid-3">
      <?php foreach ($latest as $i => $a): $ok = ready('detail-artikel.php'); ?>
        <a class="card lift art-card reveal" data-d="<?= $i * 90 ?>" href="<?= $ok ? url('detail-artikel.php?id=' . (int)$a['id']) : '#' ?>">
          <span class="tag"><?= e($a['cat']) ?></span>
          <h3><?= e($a['title']) ?></h3>
          <p class="muted"><?= e($a['summary']) ?></p>
          <span class="meta"><?= e(tgl($a['created_at'])) ?> &middot; <?= (int)$a['read_minutes'] ?> menit baca</span>
          <?php if ($ok): ?><span class="more">Baca selengkapnya</span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section tint" style="margin-top:clamp(1.5rem,4vw,3rem)">
  <div class="container">
    <div class="section-head reveal"><h2>Aktivitas di Selaras</h2><p>Angka ini diambil langsung dari database dan berubah seiring pengguna beraktivitas.</p></div>
    <div class="stats">
      <?php $warna = ['var(--sila3)', 'var(--sila2)', 'var(--sila5)', 'var(--sila1)']; $i = 0; foreach ($stat as $label => $val): ?>
        <div class="stat reveal" data-d="<?= $i * 80 ?>" style="--c:<?= $warna[$i++] ?>"><b data-count="<?= $val ?>">0</b><span><?= e($label) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if (ready('ulasan.php') && $rvLatest): ?>
<section class="section">
  <div class="container">
    <div class="rv-home-head reveal">
      <div class="section-head" style="margin:0"><h2>Kata pengguna</h2><p>Penilaian dari anggota yang sudah mencoba Selaras.</p></div>
      <div class="rv-score">
        <b class="rv-avg"><?= e(num1($rv['avg'])) ?></b>
        <div><?= stars_html($rv['avg'], 'lg') ?><small class="muted">dari <?= $rv['n'] ?> ulasan</small></div>
      </div>
    </div>
    <div class="grid grid-3">
      <?php foreach ($rvLatest as $i => $r): ?>
        <article class="card rv-item reveal" data-d="<?= $i * 90 ?>">
          <div class="post-head">
            <span class="avatar sm" aria-hidden="true"><?= e(initial($r['name'])) ?></span>
            <div><b><?= e($r['name']) ?></b><small class="muted"><?= e(tgl($r['created_at'])) ?></small></div>
          </div>
          <p style="margin-bottom:.5rem"><?= stars_html((float)$r['rating']) ?></p>
          <?php if ($r['title'] !== ''): ?><h3 style="margin-bottom:.4rem"><?= e($r['title']) ?></h3><?php endif; ?>
          <p class="muted" style="margin:0"><?= e(excerpt($r['message'], 160)) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
    <p style="margin:1.8rem 0 0"><a class="btn btn-ghost" href="<?= url('ulasan.php') ?>">Lihat semua ulasan</a>
      <a class="btn btn-primary" href="<?= url('ulasan.php#ulasan-saya') ?>">Tulis ulasanmu</a></p>
  </div>
</section>
<?php endif; ?>

<section class="section" style="padding-top:0">
  <div class="container">
    <div class="cta reveal">
      <div><h2>Siap mencoba?</h2><p>Buat akun, kumpulkan poin dari tantangan, dan lihat progresmu di dashboard.</p></div>
      <?php if (is_logged_in()): ?>
        <a class="btn btn-primary" href="<?= url(ready('dashboard.php') ? 'dashboard.php' : 'sila.php') ?>"><?= ready('dashboard.php') ? 'Buka dashboard' : 'Lanjut belajar' ?></a>
      <?php else: ?>
        <a class="btn btn-primary" href="<?= url('register.php') ?>">Daftar sekarang</a>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
