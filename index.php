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
            <a class="btn btn-outline-dark px-4" href="https://maps.app.goo.gl/qRzYABsybh2qULwQ9?g_st=app.nicegram.Share" target="_blank" rel="noopener">🧭 <?= $lang === 'am' ? 'አቅጣጫ ያግኙ' : 'Get directions' ?></a>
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

<?php $am = $lang === 'am'; ?>
<div id="about" class="hero text-center mt-5">
    <h2 class="display-6 mb-3"><?= $am ? 'ስለ እኛ' : 'About us' ?></h2>
    <p class="lead mx-auto mb-5" style="max-width: 640px">
        <?= $am
            ? 'ኤክስፐርት የፀጉር ቤት በፊጋ የሚገኝ የወንዶች ፀጉር ቤት ነው። ተራዎን በኢንተርኔት ይይዛሉ፣ በሰዓትዎ ይመጣሉ፣ አምረው ይወጣሉ።'
            : 'Expert Barber Shop is a men’s barbershop in Figa. Book your turn online, arrive on time and leave looking sharp.' ?>
    </p>
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="fs-1">✂️</div>
            <h3 class="h5"><?= $am ? 'ጥራት ያለው ሥራ' : 'Sharp cuts' ?></h3>
            <p class="mb-0"><?= $am ? 'ፌድ፣ መደበኛ ቁርጥ እና የፂም ማስተካከል።' : 'Fades, classic haircuts and beard shaping.' ?></p>
        </div>
        <div class="col-md-4">
            <div class="fs-1">📅</div>
            <h3 class="h5"><?= $am ? 'በኢንተርኔት ቀጠሮ' : 'Online booking' ?></h3>
            <p class="mb-0"><?= $am ? 'አስተካካይዎን እና ሰዓትዎን ይምረጡ።' : 'Choose your barber and your time.' ?></p>
        </div>
        <div class="col-md-4">
            <div class="fs-1">🕒</div>
            <h3 class="h5"><?= $am ? 'በየቀኑ ክፍት' : 'Open every day' ?></h3>
            <p class="mb-0"><?= $am ? 'ከ2:30 እስከ 3:30 (በኢትዮጵያ ሰዓት)።' : '2:30 to 3:30, Ethiopian time.' ?></p>
        </div>
    </div>
        <div class="border-top pt-4">
        <h3 class="h4"><?= $am ? 'ሥራችንን በቲክቶክ ይመልከቱ' : 'See our work on TikTok' ?></h3>
        <p><?= $am ? 'ፌድ፣ ቴፐር እና የፀጉር ዲዛይኖች ከሱቃችን።' : 'Clean fades, tapers and hair designs, straight from our chairs.' ?></p>
        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a class="btn btn-gold btn-lg" href="book.php"><?= $am ? 'አሁን ይያዙ' : 'Book now' ?></a>
            <a class="btn btn-outline-light btn-lg" href="https://www.tiktok.com/@amanbarber_1" target="_blank" rel="noopener">
                <?= $am ? 'በቲክቶክ ይከተሉን' : 'Follow @amanbarber_1' ?>
            </a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
