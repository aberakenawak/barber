<?php
require __DIR__ . '/includes/auth.php';   // no require_role(): anyone can open this page

// Remember the language the visitor chose
if (isset($_GET['lang']) && ($_GET['lang'] === 'en' || $_GET['lang'] === 'am')) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = (isset($_SESSION['lang']) && $_SESSION['lang'] === 'am') ? 'am' : 'en';
$text = require __DIR__ . '/lang/' . $lang . '.php';

// Paste the shop's TikTok page link between the quotes
$tiktok = '';

// Every picture saved in assets/img/gallery/ is shown automatically
$photos = glob(__DIR__ . '/assets/img/gallery/*.{jpg,jpeg,png,JPG,JPEG,PNG}', GLOB_BRACE);

$title = $text['gallery'];
require __DIR__ . '/includes/header.php';
?>


<h1 class="h3 mb-3"><?= e($text['our_work']) ?></h1>

<?php if (!$photos): ?>
    <p class="alert alert-info"><?= e($text['no_photos']) ?></p>
<?php endif; ?>

<div class="row g-3 mb-4">
<?php foreach ($photos as $photo): ?>
    <div class="col-6 col-md-4">
        <img src="assets/img/gallery/<?= e(rawurlencode(basename($photo))) ?>" alt="<?= e($text['our_work']) ?>" class="gallery-photo">
    </div>
<?php endforeach; ?>
</div>

<h2 class="h4"><?= e($text['contact']) ?></h2>
<p class="mb-1">📍 <a href="https://maps.app.goo.gl/qRzYABsybh2qULwQ9?g_st=app.nicegram.Share" target="_blank" rel="noopener"><?= e(setting('shop_address')) ?></a></p>
<p>📞 <a href="tel:<?= e(setting('shop_phone')) ?>"><?= e(setting('shop_phone')) ?></a></p>

<div class="d-flex flex-wrap gap-2 mb-4">
    <a class="btn btn-gold" href="book.php"><?= e($text['book_now']) ?></a>
    <?php if ($tiktok !== ''): ?>
        <a class="btn btn-outline-dark" href="<?= e($tiktok) ?>" target="_blank" rel="noopener"><?= e($text['follow']) ?></a>
    <?php endif; ?>
</div>

<h2 class="h4" id="find-us"><?= e($text['find_us']) ?></h2>
<p><a class="btn btn-gold" href="https://maps.app.goo.gl/qRzYABsybh2qULwQ9?g_st=app.nicegram.Share" target="_blank" rel="noopener"><?= $lang === 'am' ? 'በካርታ ይክፈቱ' : 'Open in Google Maps' ?></a></p>
<iframe class="map" title="Map" loading="lazy"
        src="https://www.google.com/maps?q=Figa,+Addis+Ababa&amp;output=embed"></iframe>

<?php require __DIR__ . '/includes/footer.php'; ?>
