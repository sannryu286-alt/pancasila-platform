<?php
$pageTitle = 'Lima Sila Pancasila';
require_once __DIR__ . '/includes/header.php';
$sila = sila_data();
$lambangDetail = [
  1 => 'Bintang bersudut lima dengan latar hitam, melambangkan cahaya kerohanian dan sumber nilai bagi sila-sila lain.',
  2 => 'Rantai dengan mata bulat dan persegi yang saling mengait, melambangkan hubungan antarmanusia yang saling membutuhkan.',
  3 => 'Pohon beringin dengan akar yang menjalar dan kuat, melambangkan tempat bernaung bagi seluruh warga yang beragam.',
  4 => 'Kepala banteng, hewan yang hidup berkelompok, melambangkan kekuatan rakyat yang bermusyawarah.',
  5 => 'Padi dan kapas, melambangkan kecukupan pangan dan sandang sebagai dasar kesejahteraan bersama.',
];
?>
<section class="page-hero"><div class="container">
  <p class="crumbs">Beranda / Lima Sila</p>
  <h1>Lima sila, satu kesatuan nilai</h1>
  <p class="lead">Pilih satu sila untuk melihat lambang, makna, nilai yang terkandung, dan contoh penerapannya.</p>
</div></section>

<section class="section" style="padding-top:1.5rem"><div class="container">
  <div class="tabs" data-tabs data-hash>
    <div class="tab-list" role="tablist" aria-label="Pilih sila" aria-orientation="vertical">
      <?php foreach ($sila as $n => $s): ?>
        <button class="tab-btn" role="tab" id="tab-sila-<?= $n ?>" aria-controls="sila-<?= $n ?>" aria-selected="false" tabindex="-1" style="--c:<?= e($s['warna']) ?>;--on:<?= e(on_color($s['warna'])) ?>">
          <span class="n"><?= $n ?></span><span>Sila <?= $n ?></span>
        </button>
      <?php endforeach; ?>
    </div>
    <div>
      <?php foreach ($sila as $n => $s): ?>
        <article class="tab-panel" role="tabpanel" id="sila-<?= $n ?>" aria-labelledby="tab-sila-<?= $n ?>" style="--c:<?= e($s['warna']) ?>;--on:<?= e(on_color($s['warna'])) ?>">
          <div class="panel-card">
            <div class="panel-top">
              <span class="big-ico float"><i class="fa-solid <?= e($s['icon']) ?>" aria-hidden="true"></i></span>
              <div><small>Sila <?= $n ?> &middot; lambang: <?= e($s['lambang']) ?></small><h2><?= e($s['nama']) ?></h2></div>
            </div>
            <div class="panel-body">
              <div><h3>Makna</h3><p><?= e($s['makna']) ?></p><p class="muted"><?= e($lambangDetail[$n]) ?></p></div>
              <div class="two-col">
                <div><h3>Nilai yang terkandung</h3><ul class="check"><?php foreach ($s['nilai'] as $v): ?><li><?= e($v) ?></li><?php endforeach; ?></ul></div>
                <div><h3>Contoh sehari-hari</h3><ul class="check"><?php foreach ($s['contoh'] as $v): ?><li><?= e($v) ?></li><?php endforeach; ?></ul></div>
              </div>
              <div style="display:flex;gap:.6rem;flex-wrap:wrap">
                <?php if ($n > 1): ?><a class="btn btn-ghost btn-sm" href="#sila-<?= $n - 1 ?>" data-goto="sila-<?= $n - 1 ?>">Sila sebelumnya</a><?php endif; ?>
                <?php if ($n < 5): ?><a class="btn btn-primary btn-sm" href="#sila-<?= $n + 1 ?>" data-goto="sila-<?= $n + 1 ?>">Sila berikutnya</a>
                <?php else: ?><a class="btn btn-primary btn-sm" href="<?= url('penerapan.php') ?>">Lihat penerapannya</a><?php endif; ?>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</div></section>
<script>
// Tombol sebelumnya/berikutnya memicu tab yang sesuai (tanpa pindah halaman)
document.addEventListener('click', function (e) {
  var a = e.target.closest('[data-goto]'); if (!a) return;
  e.preventDefault(); e.stopPropagation();
  var t = document.querySelector('[aria-controls="' + a.dataset.goto + '"]'); if (t) { t.click(); window.scrollTo({top: 0, behavior: 'smooth'}); }
}, true);
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
