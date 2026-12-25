<?php
require __DIR__ . '/includes/auth.php';   // no require_role(): anyone can open this page

// Remember the language the visitor chose
if (isset($_GET['lang']) && ($_GET['lang'] === 'en' || $_GET['lang'] === 'am')) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = (isset($_SESSION['lang']) && $_SESSION['lang'] === 'am') ? 'am' : 'en';
$text = require __DIR__ . '/lang/' . $lang . '.php';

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

<h2 class="h3 text-center mb-4"><?= e($text['featured']) ?></h2>
<div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3 justify-content-center mb-5">
<?php for ($i = 1; $i <= 5; $i++): ?>
    <div class="col">
        <img src="assets/img/cut<?= $i ?>.png" alt="Haircut" class="w-100 rounded shadow"
             style="aspect-ratio:9/16; object-fit:cover; border-bottom:5px solid #c9a227">
    </div>
<?php endfor; ?>
</div>

<div class="text-center">
    <h2 class="h5"><?= e($text['scan']) ?></h2>
    <img src="assets/img/qr-book.png" alt="QR code to the booking page" class="img-fluid qr" onerror="this.parentElement.remove()">
</div>

<?php $am = $lang === 'am'; ?>
<div id="about" class="hero mt-5 px-4 px-md-5">
    <div class="mx-auto" style="max-width: 800px">
        <h2 class="display-6 text-center mb-4"><?= $am ? 'ስለ እኛ' : 'About us' ?></h2>
        <p class="lead text-center mb-5"><?= $am
            ? 'ኤክስፐርት የፀጉር ቤት በፊጋ፣ ፈይዱ ህንፃ 1ኛ ፎቅ የሚገኝ የወንዶች ፀጉር ቤት ነው።'
            : 'Expert Barber Shop is a men’s barbershop on the 1st floor of the Feydu building in Figa.' ?></p>

        <h3 class="h4"><?= $am ? 'ዓላማችን' : 'Our aim' ?></h3>
        <p class="mb-4"><?= $am
            ? 'ጥሩ የፀጉር ቁርጥ ከመልክ በላይ ነው፤ በራስ መተማመንን ይሰጣል። ለሥራ፣ ለትምህርት፣ ለሰርግ ወይም ለበዓል ቢዘጋጁ፣ እያንዳንዱ ደንበኛ አምሮ እንዲወጣ እንፈልጋለን።'
            : 'A good haircut is more than a look; it changes how you carry yourself. Whether you are getting ready for work, school, a wedding or a holiday, we want every customer to leave feeling fresh, neat and confident.' ?></p>

        <h3 class="h4"><?= $am ? 'የምንሠራው' : 'What we do' ?></h3>
        <p class="mb-2"><?= $am
            ? 'ከቀላል ቁርጥ እስከ ዝርዝር ዲዛይን ድረስ እንሠራለን፦'
            : 'From a simple trim to a detailed design, our services cover what a man needs to look his best:' ?></p>
        <ul class="mb-4">
            <li><?= $am ? 'ንጹህ ፌድ እና ቴፐር' : 'Clean fades and tapers with smooth blending' ?></li>
            <li><?= $am ? 'መደበኛ የፀጉር ቁርጥ' : 'Classic haircuts for an everyday neat look' ?></li>
            <li><?= $am ? 'የፂም ማስተካከል' : 'Beard trimming and shaping to suit your face' ?></li>
            <li><?= $am ? 'የፀጉር ቀለም እና ዲዛይን' : 'Hair dye and hair designs for a bolder style' ?></li>
            <li><?= $am ? 'የፊት እንፋሎት እና ስክራብ' : 'Face steam and scrub to refresh your skin' ?></li>
        </ul>

        <h3 class="h4"><?= $am ? 'ለምን እኛ?' : 'Why choose us' ?></h3>
        <p class="mb-4"><?= $am
            ? 'ጊዜዎን እናከብራለን። የሚፈልጉትን አስተካካይ እና ሰዓት መምረጥ ይችላሉ፣ ዋጋውንም አስቀድመው ያያሉ። ወረፋውን በቀጥታ መከታተልም ይችላሉ።'
            : 'We respect your time. You choose your barber and your hour, you see the price of each service before you book, and you can follow the live queue instead of sitting and guessing how long you will wait.' ?></p>

        <h3 class="h4"><?= $am ? 'እንዴት ቀጠሮ ይይዛሉ' : 'How booking works' ?></h3>
        <ol class="mb-4">
            <li><?= $am ? 'ይመዝገቡ ወይም ይግቡ።' : 'Register or log in with your phone number.' ?></li>
            <li><?= $am ? 'አገልግሎት፣ አስተካካይ፣ ቀን እና ሰዓት ይምረጡ።' : 'Pick your services, barber, date and a free time.' ?></li>
            <li><?= $am ? 'በሰዓትዎ ይምጡ።' : 'Arrive on time and take your seat.' ?></li>
        </ol>

        <h3 class="h4"><?= $am ? 'ይጎብኙን' : 'Visit us' ?></h3>
        <p class="mb-5"><?= $am
            ? 'በየቀኑ ከ2:30 እስከ 3:30 ክፍት ነን። ጥያቄ ካለዎት በ0980453293 ይደውሉ። ወንበሩ እየጠበቀዎት ነው።'
            : 'We are open every day from 2:30 to 3:30, Ethiopian time. If you have a question, call us on 0980453293. Your chair is waiting.' ?></p>
    </div>

    <div class="border-top pt-4 text-center">
        <h3 class="h4"><?= $am ? 'ሥራችንን በቲክቶክ ይመልከቱ' : 'See our work on TikTok' ?></h3>
        <div class="d-flex flex-wrap justify-content-center gap-3 mt-3">
            <a class="btn btn-gold btn-lg" href="book.php"><?= $am ? 'አሁን ይያዙ' : 'Book now' ?></a>
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<a class="btn btn-outline-light btn-lg" href="https://www.tiktok.com/@amanbarber_1" target="_blank" rel="noopener" aria-label="TikTok"><i class="bi bi-tiktok"></i></a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
