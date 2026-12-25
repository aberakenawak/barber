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
<html lang="<?= $am ? 'am' : 'en' ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Expert Barber Shop') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;700&family=Noto+Sans+Ethiopic:wght@400;600&display=swap" rel="stylesheet">
  <link href="<?= $b ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="pole"></div>
<nav class="navbar navbar-expand-xl navbar-dark site-nav sticky-top" style="background:#14213d">
  <div class="container">
    <a class="navbar-brand" href="<?= $b ?>index.php">✂ Expert Barber Shop</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav me-auto">
        <?php foreach ($links as $url => $label): ?>
          <li class="nav-item"><a class="nav-link" href="<?= $b . $url ?>"><?= $label ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="d-flex flex-wrap gap-2 align-items-center py-2">
        <a class="nav-link text-white" href="?<?= e(http_build_query(array_merge($_GET, ['lang' => $am ? 'en' : 'am']))) ?>"><?= $am ? 'English' : 'አማርኛ' ?></a>
        <?php if (isset($_SESSION['user_id'])): ?>
          <a class="btn btn-sm btn-light" href="<?= $b ?><?= e(dashboard_page($_SESSION['role'] ?? '')) ?>">Dashboard</a>
          <span class="text-white"><?= e($_SESSION['name']) ?></span>
          <form method="post" action="<?= $b ?>logout.php"><?= csrf_field() ?><button class="btn btn-sm btn-outline-light">Log out</button></form>
        <?php else: ?>
          <a class="btn btn-sm btn-outline-light" href="<?= $b ?>login.php">Log in</a>
          <a class="btn btn-sm btn-light" href="<?= $b ?>register.php">Register</a>
        <?php endif; ?>
        <a class="btn btn-sm btn-gold" href="<?= $b ?>book.php"><?= $am ? 'አሁን ይያዙ' : 'Book now' ?></a>
      </div>
    </div>
  </div>
</nav>
<main class="container py-4" style="max-width: <?= $width ?? '1140px' ?>">
<?php foreach ($_SESSION['flash'] ?? [] as [$type, $message]): ?>
  <div class="alert alert-<?= e($type) ?>"><?= e($message) ?></div>
<?php endforeach; unset($_SESSION['flash']); ?>
