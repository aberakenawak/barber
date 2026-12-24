<?php
require __DIR__ . '/includes/auth.php';   // no require_role(): anyone can open this page

// Remember the language the visitor chose
if (isset($_GET['lang']) && ($_GET['lang'] === 'en' || $_GET['lang'] === 'am')) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = (isset($_SESSION['lang']) && $_SESSION['lang'] === 'am') ? 'am' : 'en';
$text = require __DIR__ . '/lang/' . $lang . '.php';

// Featured styles. 'service' is the service number in the database.
// Paste the shop's TikTok video link between the quotes of 'video'.
$featured = [
    ['service' => 5, 'video' => ''],
    ['service' => 1, 'video' => ''],
    ['service' => 6, 'video' => ''],
];

// Get the name of one active service
$query = db()->prepare('SELECT name_en, name_am FROM services WHERE service_id = ? AND is_active = 1');

$title = $text['home'];
require __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="assets/css/style.css">

<!-- Page links and language switch -->
<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-sm btn-outline-dark" href="index.php"><?= e($text['home']) ?></a>
    <a class="btn btn-sm btn-outline-dark" href="services.php"><?= e($text['services']) ?></a>
    <a class="btn btn-sm btn-outline-dark" href="gallery.php"><?= e($text['gallery']) ?></a>
    <span class="ms-auto">
        <a class="btn btn-sm <?= $lang === 'en' ? 'btn-dark' : 'btn-outline-dark' ?>" href="?lang=en">English</a>
        <a class="btn btn-sm <?= $lang === 'am' ? 'btn-dark' : 'btn-outline-dark' ?>" href="?lang=am">አማርኛ</a>
    </span>
</div>

<div class="hero text-center mb-4">
    <p class="mb-1"><?= e($text['welcome']) ?></p>
    <h1 class="fw-bold"><?= e(setting('shop_name')) ?></h1>
    <p><?= e($text['slogan']) ?></p>
    <a class="btn btn-gold btn-lg" href="book.php"><?= e($text['book_now']) ?></a>
</div>

<div class="row g-3 text-center mb-4">
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <h2 class="h5">📍 <?= e($text['address']) ?></h2>
            <p class="mb-0"><?= e(setting('shop_address')) ?></p>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <h2 class="h5">🕒 <?= e($text['hours']) ?></h2>
            <p class="mb-0"><?= e(setting('opening_time')) ?> - <?= e(setting('closing_time')) ?></p>
            <small><?= e($text['every_day']) ?></small>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <h2 class="h5">📞 <?= e($text['phone']) ?></h2>
            <p class="mb-0"><a href="tel:<?= e(setting('shop_phone')) ?>"><?= e(setting('shop_phone')) ?></a></p>
        </div></div>
    </div>
</div>

<h2 class="h4 mb-3"><?= e($text['featured']) ?></h2>
<div class="row g-3 mb-4">
<?php foreach ($featured as $item): ?>
    <?php
    $query->execute([$item['service']]);
    $service = $query->fetch();
    if (!$service) {
        continue;   // the owner removed this service, so skip it
    }
    $name = ($lang === 'am' && $service['name_am']) ? $service['name_am'] : $service['name_en'];
    ?>
    <div class="col-md-4">
        <div class="card service-card h-100 text-center">
            <div class="card-body">
                <div class="display-5">✂️</div>
                <h3 class="h5"><?= e($name) ?></h3>
                <?php if ($item['video'] !== ''): ?>
                    <a class="btn btn-outline-dark mb-2" href="<?= e($item['video']) ?>" target="_blank" rel="noopener"><?= e($text['watch']) ?></a><br>
                <?php endif; ?>
                <a class="btn btn-gold" href="book.php?service=<?= e($item['service']) ?>&amp;src=tiktok"><?= e($text['book_style']) ?></a>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>

<div class="text-center">
    <h2 class="h5"><?= e($text['scan']) ?></h2>
    <img src="assets/img/qr-book.png" alt="QR code to the booking page" class="img-fluid qr">
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
