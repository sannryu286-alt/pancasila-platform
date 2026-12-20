</main>
<footer class="footer">
  <div class="container footer-grid">
    <div>
      <a class="brand" href="<?= url('index.php') ?>"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span><span class="brand-name"><?= e(SITE_NAME) ?></span></a>
      <p class="footer-note">Tempat belajar dan berlatih nilai Pancasila dalam keseharian. Dibuat sebagai proyek pembelajaran.</p>
    </div>
    <div>
      <h4>Belajar</h4>
      <ul>
        <li><a href="<?= url('tentang.php') ?>">Tentang Pancasila</a></li>
        <li><a href="<?= url('sila.php') ?>">Lima Sila</a></li>
        <li><a href="<?= url('penerapan.php') ?>">Penerapan nilai</a></li>
        <?php foreach (['artikel.php' => 'Artikel', 'kuis.php' => 'Kuis', 'tantangan.php' => 'Tantangan', 'forum.php' => 'Forum', 'ulasan.php' => 'Ulasan & rating', 'kontak.php' => 'Kontak & saran'] as $f => $l): if (ready($f)): ?>
          <li><a href="<?= url($f) ?>"><?= e($l) ?></a></li>
        <?php endif; endforeach; ?>
      </ul>
    </div>
    <div>
      <h4>Akun</h4>
      <ul>
        <?php if (is_logged_in()): ?>
          <?php if (ready('dashboard.php')): ?><li><a href="<?= url('dashboard.php') ?>">Dashboard</a></li><?php endif; ?>
          <?php if (ready('profil.php')): ?><li><a href="<?= url('profil.php') ?>">Profil saya</a></li><?php endif; ?>
          <li><a href="<?= url('logout.php') ?>">Keluar</a></li>
        <?php else: ?>
          <li><a href="<?= url('login.php') ?>">Masuk</a></li>
          <li><a href="<?= url('register.php') ?>">Daftar</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
  <div class="container footer-bottom"><span>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?></span></div>
</footer>
<script src="<?= url('assets/js/main.js') ?>"></script>
<script src="<?= url('assets/js/animation.js') ?>"></script>
<?php foreach (($extraScripts ?? []) as $s): ?><script src="<?= url($s) ?>"></script><?php endforeach; ?>
</body>
</html>
