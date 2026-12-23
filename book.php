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
                flash('success', 'Your booking was changed.');
            } else {
                $code = create_booking(db(), $me, (int) $b, $date, $time, (array) ($_POST['services'] ?? []),
                                       'website', null, $_SESSION['src'] ?? null);
                flash('success', "Booked! Your booking code is $code.");
            }
            redirect('customer/dashboard.php');
        } catch (BookingError $ex) {
            $error = $ex->getMessage();
        }
    }
    flash('danger', $error);
    redirect('book.php' . ($changeId ? "?change=$changeId" : ''));
}

$services = db()->query('SELECT * FROM services WHERE is_active = 1 ORDER BY name_en')->fetchAll();
$barbers  = db()->query('SELECT barber_id, display_name FROM barbers WHERE is_active = 1')->fetchAll();
$lastDay  = date('Y-m-d', strtotime('+' . (int) setting('advance_booking_days', '14') . ' days'));

$title = 'Book'; $width = '600px';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3"><?= $changeId ? 'Change your booking' : 'Book an appointment' ?></h1>
<form method="post" id="booking">
  <?= csrf_field() ?>
  <?php if (!$changeId): ?>
    <p class="form-label mb-1">1. Services</p>
    <?php foreach ($services as $s): ?>
      <label class="d-block">
        <input type="checkbox" class="form-check-input" name="services[]" value="<?= e($s['service_id']) ?>"
          <?= (int) ($_GET['service'] ?? 0) === (int) $s['service_id'] ? 'checked' : '' ?>>
        <?= e($s['name_en']) ?> (<?= e($s['price']) ?> Birr, <?= e($s['duration_min']) ?> min)
      </label>
    <?php endforeach; ?>
  <?php endif; ?>
  <label class="form-label mt-3" for="barber">2. Barber</label>
  <select class="form-select" name="barber" id="barber">
    <option value="0">Any available barber</option>
    <?php foreach ($barbers as $b): ?>
      <option value="<?= e($b['barber_id']) ?>"><?= e($b['display_name']) ?></option>
    <?php endforeach; ?>
  </select>
  <label class="form-label mt-3" for="date">3. Date</label>
  <input class="form-control" type="date" name="date" id="date" min="<?= date('Y-m-d') ?>" max="<?= e($lastDay) ?>" required>
  <label class="form-label mt-3" for="time">4. Free time</label>
  <select class="form-select" name="time" id="time" required><option value="">Choose services and a date first</option></select>
  <button class="btn btn-dark w-100 mt-3"><?= $changeId ? 'Save change' : 'Book now' ?></button>
</form>
<script>
// Whenever a choice changes, ask availability.php for the free times and refill the list.
const form = document.getElementById('booking');
const timeList = document.getElementById('time');
const changeId = <?= $changeId ?>;
let latest = 0;

async function loadTimes() {
  const request = ++latest;
  const data = new FormData(form);
  const query = new URLSearchParams({ barber: data.get('barber'), date: data.get('date'), change: changeId });
  data.getAll('services[]').forEach(id => query.append('services[]', id));
  timeList.innerHTML = '<option value="">Loading...</option>';
  const response = await fetch('availability.php?' + query);
  const times = await response.json();
  if (request !== latest) return;   // an older answer: ignore it
  timeList.innerHTML = times.length ? '' : '<option value="">No free times</option>';
  times.forEach(t => timeList.add(new Option(t, t)));
}
form.addEventListener('change', event => { if (event.target !== timeList) loadTimes(); });

// At least one service must be ticked.
form.addEventListener('submit', event => {
  if (!changeId && !form.querySelector('[name="services[]"]:checked')) {
    event.preventDefault();
    alert('Choose at least one service.');
  }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
