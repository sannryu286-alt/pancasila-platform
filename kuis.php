<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
$uid = (int)$_SESSION['user_id'];

const QUIZ_COUNT   = 10;   // jumlah soal per kuis
const QUIZ_SECONDS = 600;  // batas waktu (detik)
const PTS_PER_GAIN = 5;    // poin untuk tiap kenaikan skor terbaik

// ---------- Proses form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { flash('error', 'Sesi formulir kedaluwarsa. Coba lagi.'); redirect('kuis.php'); }
    $act = $_POST['action'] ?? '';

    if ($act === 'start') {
        $ids = $pdo->query('SELECT id FROM quiz_questions ORDER BY RAND() LIMIT ' . QUIZ_COUNT)->fetchAll(PDO::FETCH_COLUMN);
        if (!$ids) { flash('warn', 'Belum ada soal kuis.'); redirect('kuis.php'); }
        $_SESSION['quiz'] = ['ids' => array_map('intval', $ids), 'start' => time()];
        redirect('kuis.php?main=1');
    }

    if ($act === 'submit') {
        $qz = $_SESSION['quiz'] ?? null;
        if (!$qz) { flash('warn', 'Sesi kuis tidak ditemukan. Mulai kuis baru ya.'); redirect('kuis.php'); }
        unset($_SESSION['quiz']);               // satu sesi hanya bisa dikirim sekali
        $ids = $qz['ids'];
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT * FROM quiz_questions WHERE id IN ($in)");
        $st->execute($ids);
        $rows = [];
        foreach ($st->fetchAll() as $r) $rows[(int)$r['id']] = $r;

        $ans = is_array($_POST['a'] ?? null) ? $_POST['a'] : [];
        $score = 0; $review = [];
        foreach ($ids as $qid) {
            if (!isset($rows[$qid])) continue;
            $r = $rows[$qid];
            $pick = strtoupper((string)($ans[$qid] ?? ''));
            if (!in_array($pick, ['A', 'B', 'C', 'D'], true)) $pick = '';
            $ok = $pick === $r['correct_option'];
            if ($ok) $score++;
            $review[] = ['q' => $r['question'], 'opts' => ['A' => $r['option_a'], 'B' => $r['option_b'], 'C' => $r['option_c'], 'D' => $r['option_d']],
                         'pick' => $pick, 'right' => $r['correct_option'], 'why' => $r['explanation'], 'ok' => $ok];
        }
        $total = count($review);
        if ($total === 0) { flash('warn', 'Soal kuis tidak tersedia lagi.'); redirect('kuis.php'); }

        $best = $pdo->prepare('SELECT COALESCE(MAX(score),0) FROM quiz_results WHERE user_id = ?');
        $best->execute([$uid]);
        $prevBest = (int)$best->fetchColumn();

        $dur = min(max(time() - (int)$qz['start'], 0), QUIZ_SECONDS);
        $pdo->prepare('INSERT INTO quiz_results (user_id, score, total, duration_seconds) VALUES (?,?,?,?)')->execute([$uid, $score, $total, $dur]);
        $rid = (int)$pdo->lastInsertId();

        $gain = max(0, $score - $prevBest) * PTS_PER_GAIN;
        if ($gain > 0) add_points($pdo, $uid, $gain);
        award($pdo, $uid, 'first_quiz');
        if ($score / $total >= 0.8) award($pdo, $uid, 'quiz_master');
        check_points_achievement($pdo, $uid);

        $_SESSION['quiz_review'] = ['id' => $rid, 'review' => $review, 'gain' => $gain];
        redirect('kuis.php?hasil=' . $rid);
    }
    redirect('kuis.php');
}

// ---------- Tentukan tampilan ----------
$view = 'home'; $questions = []; $remaining = QUIZ_SECONDS; $result = null; $review = []; $gain = 0;

if (isset($_GET['main'])) {
    $qz = $_SESSION['quiz'] ?? null;
    if (!$qz) { flash('warn', 'Mulai kuis dari halaman kuis.'); redirect('kuis.php'); }
    $in = implode(',', array_fill(0, count($qz['ids']), '?'));
    $st = $pdo->prepare("SELECT * FROM quiz_questions WHERE id IN ($in)");
    $st->execute($qz['ids']);
    $rows = [];
    foreach ($st->fetchAll() as $r) $rows[(int)$r['id']] = $r;
    foreach ($qz['ids'] as $qid) if (isset($rows[$qid])) $questions[] = $rows[$qid];
    $remaining = max(0, QUIZ_SECONDS - (time() - (int)$qz['start']));
    $view = 'play';
} elseif (isset($_GET['hasil'])) {
    $st = $pdo->prepare('SELECT * FROM quiz_results WHERE id = ? AND user_id = ?');
    $st->execute([(int)$_GET['hasil'], $uid]);
    $result = $st->fetch();
    if (!$result) { flash('warn', 'Hasil kuis tidak ditemukan.'); redirect('kuis.php'); }
    $rv = $_SESSION['quiz_review'] ?? null;
    if ($rv && (int)$rv['id'] === (int)$result['id']) { $review = $rv['review']; $gain = (int)$rv['gain']; }
    $view = 'result';
}

$history = []; $stat = ['n' => 0, 'best' => 0, 'avg' => 0];
if ($view === 'home') {
    $h = $pdo->prepare('SELECT id, score, total, duration_seconds, created_at FROM quiz_results WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 8');
    $h->execute([$uid]);
    $history = $h->fetchAll();
    $s = $pdo->prepare('SELECT COUNT(*) n, COALESCE(MAX(score/total*100),0) best, COALESCE(AVG(score/total*100),0) avg FROM quiz_results WHERE user_id = ?');
    $s->execute([$uid]);
    $stat = $s->fetch();
}
$bank = (int)$pdo->query('SELECT COUNT(*) FROM quiz_questions')->fetchColumn();

$pageTitle = 'Kuis';
$pageDesc = 'Kuis bertimer tentang Pancasila lengkap dengan pembahasan jawaban.';
$extraScripts = $view === 'play' ? ['assets/js/quiz.js'] : [];
require __DIR__ . '/includes/header.php';
$fmt = fn(int $s) => sprintf('%d:%02d', intdiv($s, 60), $s % 60);
?>

<?php if ($view === 'play'): ?>
<section class="section" style="padding-top:2rem"><div class="container quiz-wrap">
  <form id="quizForm" method="post" data-remaining="<?= (int)$remaining ?>" data-total="<?= count($questions) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="submit">
    <div class="quiz-bar">
      <div class="quiz-count">Soal <b id="qNow">1</b> dari <?= count($questions) ?></div>
      <div class="quiz-timer" id="qTimer" role="timer" aria-live="off"><i class="fa-regular fa-clock" aria-hidden="true"></i> <span id="qTime"><?= e($fmt($remaining)) ?></span></div>
    </div>
    <div class="progress" id="qProg" aria-hidden="true"><span style="width:0"></span></div>

    <?php foreach ($questions as $i => $r): ?>
      <fieldset class="q-step<?= $i === 0 ? ' is-active' : '' ?>" data-i="<?= $i ?>">
        <legend><span class="q-no"><?= $i + 1 ?></span> <?= nl2br(e($r['question'])) ?></legend>
        <div class="opts">
          <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $k => $col): ?>
            <label class="opt"><input type="radio" name="a[<?= (int)$r['id'] ?>]" value="<?= $k ?>"><span class="opt-k"><?= $k ?></span><span><?= e($r[$col]) ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    <?php endforeach; ?>

    <div class="q-dots" id="qDots" aria-label="Loncat ke soal"></div>
    <p class="q-note" id="qNote" role="status"></p>
    <div class="q-nav">
      <button type="button" class="btn btn-ghost" id="qPrev">Sebelumnya</button>
      <button type="button" class="btn btn-primary" id="qNext">Berikutnya</button>
      <button type="button" class="btn btn-terra" id="qFinish" hidden>Kirim jawaban</button>
    </div>
    <noscript><button class="btn btn-terra" type="submit">Kirim jawaban</button></noscript>
  </form>
</div></section>

<?php elseif ($view === 'result'): $pct = (int)round($result['score'] / max(1, $result['total']) * 100);
  $msg = $pct >= 80 ? 'Luar biasa. Pemahamanmu sudah kuat.' : ($pct >= 60 ? 'Bagus. Sedikit lagi untuk mencapai nilai terbaik.' : 'Tidak apa-apa. Baca pembahasannya lalu coba lagi.'); ?>
<section class="page-hero"><div class="container">
  <p class="crumbs"><a href="<?= url('kuis.php') ?>">Kuis</a> / Hasil</p>
  <h1>Skormu <?= (int)$result['score'] ?> dari <?= (int)$result['total'] ?></h1>
  <p class="lead"><?= e($msg) ?></p>
  <div class="result-chips">
    <span class="chip is-on"><?= $pct ?>%</span>
    <span class="chip">Waktu <?= e($fmt((int)$result['duration_seconds'])) ?></span>
    <?php if ($review): ?><span class="chip"><?= $gain > 0 ? '+' . $gain . ' poin' : 'Belum ada poin baru' ?></span><?php endif; ?>
  </div>
</div></section>
<section class="section" style="padding-top:2rem"><div class="container quiz-wrap">
  <?php if ($review): ?>
    <h2 style="font-size:1.6rem">Pembahasan</h2>
    <?php if ($gain === 0): ?><p class="muted">Poin hanya bertambah saat skor terbaikmu naik, jadi mengulang kuis tetap aman untuk berlatih.</p><?php endif; ?>
    <?php foreach ($review as $i => $r): ?>
      <article class="review <?= $r['ok'] ? 'ok' : 'bad' ?>">
        <h3><span class="q-no"><?= $i + 1 ?></span> <?= nl2br(e($r['q'])) ?></h3>
        <ul class="opts-static">
          <?php foreach ($r['opts'] as $k => $t): $cls = $k === $r['right'] ? 'right' : ($k === $r['pick'] ? 'wrong' : ''); ?>
            <li class="<?= $cls ?>"><span class="opt-k"><?= $k ?></span><span><?= e($t) ?></span>
              <?php if ($k === $r['right']): ?><em>Jawaban benar</em><?php elseif ($k === $r['pick']): ?><em>Jawabanmu</em><?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($r['pick'] === ''): ?><p class="muted"><small>Soal ini tidak dijawab.</small></p><?php endif; ?>
        <p class="why"><b>Pembahasan:</b> <?= e($r['why']) ?></p>
      </article>
    <?php endforeach; ?>
  <?php else: ?>
    <p class="muted">Pembahasan hanya ditampilkan tepat setelah kuis selesai dikerjakan.</p>
  <?php endif; ?>
  <div class="hero-cta" style="margin-top:1.6rem">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="start"><button class="btn btn-primary" type="submit">Ulangi dengan soal baru</button></form>
    <?php if (ready('dashboard.php')): ?><a class="btn btn-ghost" href="<?= url('dashboard.php') ?>">Lihat dashboard</a><?php endif; ?>
  </div>
</div></section>

<?php else: ?>
<section class="page-hero"><div class="container">
  <p class="crumbs">Beranda / Kuis</p>
  <h1>Seberapa paham kamu soal Pancasila?</h1>
  <p class="lead"><?= QUIZ_COUNT ?> soal acak dari <?= $bank ?> soal, dengan batas waktu <?= intdiv(QUIZ_SECONDS, 60) ?> menit. Setiap jawaban dilengkapi pembahasan.</p>
</div></section>
<section class="section" style="padding-top:2rem"><div class="container two-col quiz-home">
  <div class="card">
    <h2 style="font-size:1.6rem">Mulai kuis baru</h2>
    <ul class="check" style="margin-bottom:1.4rem">
      <li><span><?= QUIZ_COUNT ?> soal pilihan ganda, urutannya diacak.</span></li>
      <li><span>Timer <?= intdiv(QUIZ_SECONDS, 60) ?> menit. Jawaban terkirim otomatis saat waktu habis.</span></li>
      <li><span>Poin <?= PTS_PER_GAIN ?> untuk setiap kenaikan skor terbaikmu.</span></li>
    </ul>
    <?php if ($bank > 0): ?>
      <form method="post" data-once><?= csrf_field() ?><input type="hidden" name="action" value="start"><button class="btn btn-primary" type="submit">Mulai sekarang</button></form>
    <?php else: ?><p class="muted">Belum ada soal. Admin perlu menambahkannya dulu.</p><?php endif; ?>
  </div>
  <div class="card">
    <h2 style="font-size:1.6rem">Riwayatmu</h2>
    <?php if (!$history): ?>
      <p class="muted">Belum ada kuis yang dikerjakan. Hasilmu akan muncul di sini.</p>
    <?php else: ?>
      <div class="mini-stats">
        <div><b><?= (int)$stat['n'] ?></b><span>Kuis</span></div>
        <div><b><?= (int)round($stat['best']) ?>%</b><span>Terbaik</span></div>
        <div><b><?= (int)round($stat['avg']) ?>%</b><span>Rata-rata</span></div>
      </div>
      <ul class="plain-list hist">
        <?php foreach ($history as $h): ?>
          <li><a href="<?= url('kuis.php?hasil=' . (int)$h['id']) ?>"><b><?= (int)$h['score'] ?>/<?= (int)$h['total'] ?></b> <span class="muted"><?= e(tgl($h['created_at'])) ?> &middot; <?= e($fmt((int)$h['duration_seconds'])) ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div></section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
