<?php
// One page for a NEW booking (book.php) and for CHANGING one (book.php?change=5).
define('LOGIN_PAGE', 'login.php');
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/booking.php';

// Not logged in? Remember this address (with ?service=..&src=..) and come back after login.
if (!isset($_SESSION['user_id'])) $_SESSION['after_login'] = $_SERVER['REQUEST_URI'];
require_role('customer');

$me       = (int) $_SESSION['user_id'];
$changeId = (int) ($_GET['change'] ?? 0);
if (preg_match('/^[a-z0-9_-]{1,30}$/', (string) ($_GET['src'] ?? ''))) $_SESSION['src'] = $_GET['src'];

// Language: the same choice as the public pages
if (in_array($_GET['lang'] ?? '', ['en', 'am'], true)) $_SESSION['lang'] = $_GET['lang'];
$lang = ($_SESSION['lang'] ?? '') === 'am' ? 'am' : 'en';

// Amharic for each English sentence. In English the sentence is shown as it is.
$am = [
    'Book' => 'ቀጠሮ',
    'Book an appointment' => 'ቀጠሮ ይያዙ',
    'Change your booking' => 'ቀጠሮዎን ይቀይሩ',
    '1. Services' => '1. አገልግሎቶች',
    'Choose' => 'ይምረጡ',
    'Service' => 'አገልግሎት',
    'Price (Birr)' => 'ዋጋ (ብር)',
    'Minutes' => 'ደቂቃ',
    'You can choose only one haircut.' => 'አንድ የፀጉር ቁርጥ ብቻ መምረጥ ይችላሉ።',
    '2. Barber' => '2. ፀጉር አስተካካይ',
    'Any available barber' => 'ማንኛውም ነፃ የሆነ አስተካካይ',
    '3. Date' => '3. ቀን',
    '4. Free time' => '4. ነፃ ሰዓት',
    'Choose services and a date first' => 'መጀመሪያ አገልግሎት እና ቀን ይምረጡ',
    'Save change' => 'ለውጡን አስቀምጥ',
    'Book now' => 'አሁን ይያዙ',
    'Loading...' => 'በመጫን ላይ...',
    'No free times' => 'ነፃ ሰዓት የለም',
    'Choose at least one service.' => 'ቢያንስ አንድ አገልግሎት ይምረጡ።',
    'Choose only one haircut.' => 'አንድ የፀጉር ቁርጥ ብቻ ይምረጡ።',
    'Your booking was changed.' => 'ቀጠሮዎ ተቀይሯል።',
    'Booked! Your booking code is' => 'ተይዟል! የቀጠሮ ኮድዎ',
    'No barber is available.' => 'ነፃ አስተካካይ የለም።',
    'That barber is not available.' => 'ይህ አስተካካይ አይገኝም።',
    'One of the services is not available.' => 'ከአገልግሎቶቹ አንዱ አይገኝም።',
    'Choose a valid date and time.' => 'ትክክለኛ ቀን እና ሰዓት ይምረጡ።',
    'That time has already passed.' => 'ይህ ሰዓት አልፏል።',
    'That date is too far ahead.' => 'ይህ ቀን በጣም ሩቅ ነው።',
    "That is the barber's day off." => 'ይህ የአስተካካዩ የእረፍት ቀን ነው።',
    'Choose a time from the list.' => 'ከዝርዝሩ ውስጥ ሰዓት ይምረጡ።',
    'The visit must fit within opening hours.' => 'ቀጠሮው በሥራ ሰዓት ውስጥ መሆን አለበት።',
    'That time is blocked.' => 'ይህ ሰዓት ተዘግቷል።',
    'That time is already taken.' => 'ይህ ሰዓት ተይዟል።',
];
$t = fn(string $en): string => $lang === 'am' ? ($am[$en] ?? $en) : $en;

// When the form is sent
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $barberId = (int) ($_POST['barber'] ?? 0);
    $date     = (string) ($_POST['date'] ?? '');
    $time     = (string) ($_POST['time'] ?? '');
    // "Any barber": try each active barber until one is free.
    $barbers  = $barberId ? [$barberId]
        : db()->query('SELECT barber_id FROM barbers WHERE is_active = 1')->fetchAll(PDO::FETCH_COLUMN);
    $error = 'No barber is available.';
    foreach ($barbers as $b) {
        try {
            if ($changeId) {
                move_booking(db(), $changeId, (int) $b, $date, $time, $me);
                flash('success', $t('Your booking was changed.'));
            } else {
                $code = create_booking(db(), $me, (int) $b, $date, $time, (array) ($_POST['services'] ?? []),
                                       'website', null, $_SESSION['src'] ?? null);
                flash('success', $t('Booked! Your booking code is') . " $code.");
            }
            redirect('customer/dashboard.php');
        } catch (BookingError $ex) {
            $error = $ex->getMessage();
        }
    }
    flash('danger', $t($error));
    redirect('book.php' . ($changeId ? "?change=$changeId" : ''));
}

$services = db()->query('SELECT * FROM services WHERE is_active = 1 ORDER BY name_en')->fetchAll();
$barbers  = db()->query('SELECT barber_id, display_name FROM barbers WHERE is_active = 1')->fetchAll();
$lastDay  = date('Y-m-d', strtotime('+' . (int) setting('advance_booking_days', '14') . ' days'));

$title = $t('Book'); $width = '600px';
require __DIR__ . '/includes/header.php';
?>
<div class="text-end mb-2">
  <a class="btn btn-sm <?= $lang === 'en' ? 'btn-dark' : 'btn-outline-dark' ?>" href="?<?= e(http_build_query(array_merge($_GET, ['lang' => 'en']))) ?>">English</a>
  <a class="btn btn-sm <?= $lang === 'am' ? 'btn-dark' : 'btn-outline-dark' ?>" href="?<?= e(http_build_query(array_merge($_GET, ['lang' => 'am']))) ?>">አማርኛ</a>
</div>
<h1 class="h3"><?= e($t($changeId ? 'Change your booking' : 'Book an appointment')) ?></h1>
<form method="post" id="booking">
  <?= csrf_field() ?>
  <?php if (!$changeId): ?>
    <p class="form-label mb-1"><?= e($t('1. Services')) ?></p>
    <div class="table-responsive">
      <table class="table table-bordered table-hover align-middle mb-1">
        <thead class="table-dark">
          <tr><th><?= e($t('Choose')) ?></th><th><?= e($t('Service')) ?></th><th><?= e($t('Price (Birr)')) ?></th><th><?= e($t('Minutes')) ?></th></tr>
        </thead>
        <tbody>
        <?php foreach ($services as $s): ?>
          <tr>
            <td class="text-center">
              <input type="checkbox" class="form-check-input <?= in_array($s['name_en'], HAIRCUTS, true) ? 'haircut' : '' ?>"
                name="services[]" id="service<?= e($s['service_id']) ?>" value="<?= e($s['service_id']) ?>"
                <?= (int) ($_GET['service'] ?? 0) === (int) $s['service_id'] ? 'checked' : '' ?>>
            </td>
            <td><label class="d-block" for="service<?= e($s['service_id']) ?>"><?= e($lang === 'am' && $s['name_am'] ? $s['name_am'] : $s['name_en']) ?></label></td>
            <td><?= e($s['price']) ?></td>
            <td><?= e($s['duration_min']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <small class="text-muted"><?= e($t('You can choose only one haircut.')) ?></small>
  <?php endif; ?>
  <label class="form-label mt-3" for="barber"><?= e($t('2. Barber')) ?></label>
  <select class="form-select" name="barber" id="barber">
    <option value="0"><?= e($t('Any available barber')) ?></option>
    <?php foreach ($barbers as $b): ?>
      <option value="<?= e($b['barber_id']) ?>"><?= e($b['display_name']) ?></option>
    <?php endforeach; ?>
  </select>
  <label class="form-label mt-3" for="date"><?= e($t('3. Date')) ?></label>
  <input class="form-control" type="date" name="date" id="date" min="<?= date('Y-m-d') ?>" max="<?= e($lastDay) ?>" required>
  <label class="form-label mt-3" for="time"><?= e($t('4. Free time')) ?></label>
  <select class="form-select" name="time" id="time" required><option value=""><?= e($t('Choose services and a date first')) ?></option></select>
  <button class="btn btn-dark w-100 mt-3"><?= e($t($changeId ? 'Save change' : 'Book now')) ?></button>
</form>
<script>
// Whenever a choice changes, ask availability.php for the free times and refill the list.
const form = document.getElementById('booking');
const timeList = document.getElementById('time');
const changeId = <?= $changeId ?>;
let latest = 0;

// Ticking one haircut unticks the other haircuts.
document.querySelectorAll('.haircut').forEach(box => box.addEventListener('change', () => {
  if (box.checked) document.querySelectorAll('.haircut').forEach(other => { if (other !== box) other.checked = false; });
}));

async function loadTimes() {
  const request = ++latest;
  const data = new FormData(form);
  const query = new URLSearchParams({ barber: data.get('barber'), date: data.get('date'), change: changeId });
  data.getAll('services[]').forEach(id => query.append('services[]', id));
  timeList.innerHTML = '<option value="">' + <?= json_encode($t('Loading...')) ?> + '</option>';
  const response = await fetch('availability.php?' + query);
  const times = await response.json();
  if (request !== latest) return;   // an older answer: ignore it
  timeList.innerHTML = times.length ? '' : '<option value="">' + <?= json_encode($t('No free times')) ?> + '</option>';
  times.forEach(t => timeList.add(new Option(t, t)));
}
form.addEventListener('change', event => { if (event.target !== timeList) loadTimes(); });

// At least one service must be ticked.
form.addEventListener('submit', event => {
  if (!changeId && !form.querySelector('[name="services[]"]:checked')) {
    event.preventDefault();
    alert(<?= json_encode($t('Choose at least one service.')) ?>);
  }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
