<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'Beranda';
$pageDesc  = $pageDesc ?? 'Belajar dan mempraktikkan nilai-nilai Pancasila lewat artikel, kuis, tantangan, dan diskusi.';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
  <meta name="description" content="<?= e($pageDesc) ?>">
  <script>(function(d){d.classList.add("js");try{if(sessionStorage.getItem("curtain")){sessionStorage.removeItem("curtain");d.classList.add("curtain-on","no-pre")}else if(sessionStorage.getItem("seen")){d.classList.add("no-pre")}}catch(e){}})(document.documentElement)</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/animation.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/pages.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/responsive.css') ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>
<div class="curtain" id="curtain" aria-hidden="true"></div>
<div class="preloader" id="preloader" aria-hidden="true">
  <span class="brand-mark big"><i></i><i></i><i></i><i></i><i></i></span>
</div>
<a class="skip-link" href="#konten">Lewati ke konten</a>
<?php include __DIR__ . '/navbar.php'; ?>
<div class="toasts" id="toasts" aria-live="polite" data-flash='<?= e(json_encode(pull_flash(), JSON_UNESCAPED_UNICODE)) ?>'></div>
<main id="konten" class="page">
