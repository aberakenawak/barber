<?php
if (in_array($_GET['lang'] ?? '', ['en', 'am'], true)) $_SESSION['lang'] = $_GET['lang'];
$am = ($_SESSION['lang'] ?? '') === 'am';
$b  = $base ?? '';
$links = [
  'index.php'           => $am ? 'መነሻ' : 'Home',
  'services.php'        => $am ? 'አገልግሎቶች' : 'Services',
  'gallery.php'         => $am ? 'ፎቶዎች' : 'Gallery',
  'queue.php'           => $am ? 'ወረፋ' : 'Live queue',
  'index.php#about'     => $am ? 'ስለ እኛ' : 'About us',
  'gallery.php#find-us' => $am ? 'አድራሻ' : 'Location',
];
?>
<!doctype html>
<html lang="<?= $am ? 'am' : 'en' ?>" translate="no">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="google" content="notranslate">
  <title><?= e($title ?? 'Expert Barber Shop') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;700&family=Noto+Sans+Ethiopic:wght@400;600&display=swap" rel="stylesheet">
  <link href="<?= $b ?>assets/css/style.css?v=2" rel="stylesheet">
</head>
<body>
<div class="pole"></div>
<nav class="site-nav sticky-top">
  <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
    <a class="navbar-brand text-white text-decoration-none" href="<?= $b ?>index.php">✂ Expert Barber Shop</a>
    <div class="d-flex flex-wrap align-items-center gap-2">
      <div class="btn-group">
        <a class="btn btn-sm <?= $am ? 'btn-outline-light' : 'btn-light' ?>" href="?<?= e(http_build_query(array_merge($_GET, ['lang' => 'en']))) ?>">English</a>
        <a class="btn btn-sm <?= $am ? 'btn-light' : 'btn-outline-light' ?>" href="?<?= e(http_build_query(array_merge($_GET, ['lang' => 'am']))) ?>">አማርኛ</a>
      </div>
      <?php if (isset($_SESSION['user_id'])): ?>
        <span class="text-white mx-2"><?= e($_SESSION['name']) ?></span>
        <a class="btn btn-sm btn-outline-light" href="<?= $b ?><?= e(dashboard_page($_SESSION['role'] ?? '')) ?>">Dashboard</a>
        <form method="post" action="<?= $b ?>logout.php" class="m-0"><?= csrf_field() ?><button class="btn btn-sm btn-outline-light">Log out</button></form>
      <?php else: ?>
        <a class="btn btn-sm btn-outline-light" href="<?= $b ?>login.php">Log in</a>
        <a class="btn btn-sm btn-outline-light" href="<?= $b ?>register.php">Register</a>
      <?php endif; ?>
      <a class="btn btn-sm btn-gold" href="<?= $b ?>book.php"><?= $am ? 'አሁን ይያዙ' : 'Book now' ?></a>
    </div>
  </div>
  <div class="menu-row">
    <div class="container d-flex flex-wrap justify-content-center gap-4 py-2">
      <?php foreach ($links as $url => $label): ?>
        <a href="<?= $b . $url ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</nav>
<main class="container py-4" style="max-width: <?= $width ?? '1140px' ?>">
<?php foreach ($_SESSION['flash'] ?? [] as [$type, $message]): ?>
  <div class="alert alert-<?= e($type) ?>"><?= e($message) ?></div>
<?php endforeach; unset($_SESSION['flash']); ?>