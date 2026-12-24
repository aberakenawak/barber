<?php
require __DIR__ . '/includes/auth.php';   // no require_role(): anyone can open this page

// Remember the language the visitor chose
if (isset($_GET['lang']) && ($_GET['lang'] === 'en' || $_GET['lang'] === 'am')) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = (isset($_SESSION['lang']) && $_SESSION['lang'] === 'am') ? 'am' : 'en';
$text = require __DIR__ . '/lang/' . $lang . '.php';

// Get every active service from the database
$query = db()->prepare('SELECT service_id, name_en, name_am, description, price, duration_min
                        FROM services WHERE is_active = 1 ORDER BY name_en');
$query->execute();
$services = $query->fetchAll();

$title = $text['services'];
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

<h1 class="h3 mb-3"><?= e($text['services']) ?></h1>

<?php if (!$services): ?>
    <p class="alert alert-info"><?= e($text['no_services']) ?></p>
<?php endif; ?>

<div class="row g-3">
<?php foreach ($services as $service): ?>
    <?php
    // Show the Amharic name if Amharic is chosen and the name exists
    $name = ($lang === 'am' && $service['name_am']) ? $service['name_am'] : $service['name_en'];
    ?>
    <div class="col-12 col-sm-6 col-lg-4">
        <div class="card service-card h-100">
            <div class="card-body d-flex flex-column">
                <h2 class="h5"><?= e($name) ?></h2>
                <?php if ($lang === 'en'): ?>
                    <p class="text-muted"><?= e($service['description']) ?></p>
                <?php endif; ?>
                <p class="price mb-1"><?= e($text['price']) ?>: <?= e(number_format((float) $service['price'], 2)) ?> <?= e($text['birr']) ?></p>
                <p>🕒 <?= e($service['duration_min']) ?> <?= e($text['minutes']) ?></p>
                <a class="btn btn-gold mt-auto" href="book.php?service=<?= e($service['service_id']) ?>"><?= e($text['book_now']) ?></a>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
