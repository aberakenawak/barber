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
    ['service' => 5, 'photo' => 'fade.jpg', 'video' => ''],
    ['service' => 1, 'photo' => 'haircut.jpg', 'video' => ''],
    ['service' => 6, 'photo' => 'beard.jpg', 'video' => ''],
];

// Get the name of one active service
$query = db()->prepare('SELECT name_en, name_am FROM services WHERE service_id = ? AND is_active = 1');

// Ethiopian clock: 6 hours behind the international one (08:30 is 2:30)
$ethTime = function (string $time): string {
    [$h, $m] = explode(':', $time);
    return (((int) $h + 5) % 12 + 1) . ':' . $m;
};

$title = $text['home'];
require __DIR__ . '/includes/header.php';
?>


<div class="hero text-center mb-4">
    <p class="mb-1"><?= e($text['welcome']) ?></p>
    <h1 class="fw-bold"><?= e(setting('shop_name')) ?></h1>
    <p><?= e($text['slogan']) ?></p>
    <a class="btn btn-gold btn-lg" href="book.php"><?= e($text['book_now']) ?></a>
</div>

<div class="row g-3 text-center mb-4">
    <div class="col-md-4">
        <div class="card info-card h-100"><div class="card-body">
            <h2 class="h5">📍 <?= e($text['address']) ?></h2>
            <p><?= e(setting('shop_address')) ?></p>
            <a href="https://maps.app.goo.gl/qRzYABsybh2qULwQ9?g_st=app.nicegram.Share" target="_blank" rel="noopener"><?= $lang === 'am' ? 'በካርታ ይክፈቱ' : 'Open in Google Maps' ?></a>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card info-card h-100"><div class="card-body">
            <h2 class="h5">🕒 <?= e($text['hours']) ?></h2>
            <p class="fs-3 mb-0"><?= e($ethTime(setting('opening_time'))) ?> - <?= e($ethTime(setting('closing_time'))) ?></p>
            <p class="mb-0"><?= $lang === 'am' ? 'ከጠዋት እስከ ምሽት (በኢትዮጵያ ሰዓት)' : 'Morning to night, Ethiopian time' ?></p>
            <small><?= e($text['every_day']) ?></small>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card info-card phone-card h-100"><div class="card-body">
            <h2 class="h5">📞 <?= e($text['phone']) ?></h2>
            <a class="phone-number" href="tel:<?= e(setting('shop_phone')) ?>"><?= e(setting('shop_phone')) ?></a>
            <a class="btn btn-light mt-2" href="tel:<?= e(setting('shop_phone')) ?>"><?= $lang === 'am' ? 'ይደውሉ' : 'Call the shop' ?></a>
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
            <div class="style-photo">✂
                <img src="assets/img/styles/<?= e($item['photo']) ?>" alt="<?= e($name) ?>" onerror="this.remove()">
            </div>
            <div class="card-body">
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
    <img src="assets/img/qr-book.png" alt="QR code to the booking page" class="img-fluid qr" onerror="this.parentElement.remove()">
</div>

<div id="about" class="text-center mt-5">
    <h2 class="h4"><?= $lang === 'am' ? 'ስለ እኛ' : 'About us' ?></h2>
    <p><?= $lang === 'am' ? 'ተራዎን በኢንተርኔት ይያዙ፣ መጠበቅ ይቅር።' : 'Expert Barber Shop lets you book your turn online and skip the waiting.' ?></p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
