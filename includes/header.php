<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Expert Barber Shop') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= $base ?? '' ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="<?= $base ?? '' ?>index.php">Expert Barber Shop</a>
    <div class="d-flex gap-2 align-items-center">
      <?php if (isset($_SESSION['user_id'])): ?>
        <a class="btn btn-sm btn-light" href="<?= $base ?? '' ?><?= e(dashboard_page($_SESSION['role'] ?? '')) ?>">Dashboard</a>
        <span class="text-white"><?= e($_SESSION['name']) ?></span>
        <form method="post" action="<?= $base ?? '' ?>logout.php"><?= csrf_field() ?><button class="btn btn-sm btn-outline-light">Log out</button></form>
      <?php else: ?>
        <a class="btn btn-sm btn-outline-light" href="<?= $base ?? '' ?>login.php">Log in</a>
        <a class="btn btn-sm btn-light" href="<?= $base ?? '' ?>register.php">Register</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<main class="container py-4" style="max-width: <?= $width ?? '1140px' ?>">
<?php foreach ($_SESSION['flash'] ?? [] as [$type, $message]): ?>
  <div class="alert alert-<?= e($type) ?>"><?= e($message) ?></div>
<?php endforeach; unset($_SESSION['flash']); ?>
