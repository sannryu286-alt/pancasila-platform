<?php
$menu = [
    'index.php' => 'Beranda', 'tentang.php' => 'Tentang', 'sila.php' => 'Lima Sila', 'penerapan.php' => 'Penerapan',
    'artikel.php' => 'Artikel', 'kuis.php' => 'Kuis', 'tantangan.php' => 'Tantangan', 'forum.php' => 'Forum', 'ulasan.php' => 'Ulasan', 'kontak.php' => 'Kontak',
];
$here = basename($_SERVER['SCRIPT_NAME']);
if (basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin') $here = 'admin/' . $here; // halaman admin tidak menyorot menu publik
$root = dirname(__DIR__);
// Nama untuk chip profil: disimpan di sesi agar tidak query di setiap halaman
$navName = '';
if (is_logged_in() && isset($pdo)) {
    if (!isset($_SESSION['name'])) {
        $navSt = $pdo->prepare('SELECT name FROM users WHERE id=?'); $navSt->execute([$_SESSION['user_id']]);
        $_SESSION['name'] = (string)$navSt->fetchColumn();
    }
    $navName = (string)$_SESSION['name'];
}
?>
<header class="nav-wrap" id="navbar">
  <nav class="nav container" aria-label="Navigasi utama">
    <a class="brand" href="<?= url('index.php') ?>" aria-label="<?= e(SITE_NAME) ?> - beranda">
      <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
      <span class="brand-name"><?= e(SITE_NAME) ?></span>
    </a>
    <button class="nav-toggle" id="navToggle" aria-expanded="false" aria-controls="navMenu" aria-label="Buka menu">
      <span></span><span></span><span></span>
    </button>
    <div class="nav-menu" id="navMenu">
      <ul class="nav-links">
        <?php foreach ($menu as $file => $label):
          $ready = file_exists($root . '/' . $file);
          $active = ($here === $file || ($file === 'artikel.php' && $here === 'detail-artikel.php')) ? ' is-active' : '';
        ?>
          <li><?php if ($ready): ?>
            <a class="<?= trim($active) ?>" href="<?= url($file) ?>"><?= e($label) ?></a>
          <?php else: ?>
            <span class="is-soon" title="Segera hadir"><?= e($label) ?></span>
          <?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
      <div class="nav-actions">
        <?php if (is_logged_in()): ?>
          <?php if (is_admin() && file_exists($root . '/admin/index.php')): ?><a class="btn btn-ghost btn-sm" href="<?= url('admin/index.php') ?>">Admin</a><?php endif; ?>
          <?php if (file_exists($root . '/dashboard.php')): ?><a class="btn btn-ghost btn-sm" href="<?= url('dashboard.php') ?>">Dashboard</a><?php endif; ?>
          <?php if (file_exists($root . '/profil.php')): ?>
            <a class="nav-user<?= $here === 'profil.php' ? ' is-active' : '' ?>" href="<?= url('profil.php') ?>" title="Profil saya" aria-label="Profil saya: <?= e($navName) ?>">
              <span class="avatar xs" aria-hidden="true"><?= e(initial($navName)) ?></span><span class="nav-user-name"><?= e(explode(' ', trim($navName))[0]) ?></span>
            </a>
          <?php endif; ?>
          <a class="btn btn-primary btn-sm" href="<?= url('logout.php') ?>">Keluar</a>
        <?php else: ?>
          <a class="btn btn-ghost btn-sm" href="<?= url('login.php') ?>">Masuk</a>
          <a class="btn btn-primary btn-sm" href="<?= url('register.php') ?>">Daftar</a>
        <?php endif; ?>
      </div>
    </div>
  </nav>
</header>
