<?php
require __DIR__ . '/includes/auth.php';   // no require_role(): anyone can open this page

// Remember the language the visitor chose
if (isset($_GET['lang']) && ($_GET['lang'] === 'en' || $_GET['lang'] === 'am')) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = (isset($_SESSION['lang']) && $_SESSION['lang'] === 'am') ? 'am' : 'en';
$text = require __DIR__ . '/lang/' . $lang . '.php';

// The haircut pictures: cut1.png, cut2.png and so on in assets/img
$photos = glob(__DIR__ . '/assets/img/cut*.png');

$title = $text['gallery'];
require __DIR__ . '/includes/header.php';
?>

<h1 class="h3 text-center mb-4"><?= e($text['our_work']) ?></h1>

<?php if (!$photos): ?>
    <p class="alert alert-info"><?= e($text['no_photos']) ?></p>
<?php endif; ?>

<div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3 justify-content-center mb-5">
<?php foreach ($photos as $photo): ?>
    <div class="col">
        <img src="assets/img/<?= e(basename($photo)) ?>" alt="<?= e($text['our_work']) ?>" class="w-100 rounded shadow"
             style="aspect-ratio:9/16; object-fit:cover; border-bottom:5px solid #c9a227">
    </div>
<?php endforeach; ?>
</div>

<?php $am = $lang === 'am'; $phone = setting('shop_phone'); ?>
<h2 class="h3 mb-3" id="find-us"><?= e($text['contact']) ?></h2>
<div class="card border-0 shadow overflow-hidden mb-4">
  <div class="row g-0">
    <div class="col-lg-5 p-4 p-lg-5 text-white" style="background:#14213d">
      <h3 class="h5" style="color:#c9a227">📍 <?= e($text['address']) ?></h3>
      <p class="mb-4"><?= e(setting('shop_address')) ?></p>

      <h3 class="h5" style="color:#c9a227">🕒 <?= e($text['hours']) ?></h3>
      <p class="mb-4"><?= $am ? 'በየቀኑ ከ2:30 እስከ 3:30 (በኢትዮጵያ ሰዓት)' : 'Every day, 2:30 to 3:30 Ethiopian time' ?></p>

      <h3 class="h5" style="color:#c9a227">📞 <?= e($text['phone']) ?></h3>
      <p class="h2 mb-4"><?= e($phone) ?></p>

      <div class="d-grid gap-2">
        <a class="btn btn-gold btn-lg" href="tel:<?= e($phone) ?>"><?= $am ? 'ይደውሉ' : 'Call us' ?></a>
        <a class="btn btn-outline-light" href="https://maps.app.goo.gl/qRzYABsybh2qULwQ9?g_st=app.nicegram.Share" target="_blank" rel="noopener"><?= $am ? 'አቅጣጫ ያግኙ' : 'Get directions' ?></a>
        <a class="btn btn-outline-light" href="https://www.tiktok.com/@amanbarber_1" target="_blank" rel="noopener"><?= e($text['follow']) ?></a>
      </div>
    </div>
    <div class="col-lg-7">
      <iframe class="d-block w-100 h-100 border-0" style="min-height:420px" title="Map" loading="lazy"
              src="https://www.google.com/maps?q=Figa,+Addis+Ababa&amp;output=embed"></iframe>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>