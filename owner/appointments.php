<?php
require __DIR__ . '/../includes/auth.php';
require_role('owner');
require __DIR__ . '/../includes/booking.php';
require __DIR__ . '/../includes/search.php';

$in = fn(array $a, string $k): string => is_string($a[$k] ?? null) ? trim($a[$k]) : '';
$canMove = function_exists('reschedule_booking'); // Kenawak's function
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $in($_POST, 'action');
    $id = (int) $in($_POST, 'id');
    try {
        if ($action === 'book') {
            $name = $in($_POST, 'full_name');
            $phone = $in($_POST, 'phone');
            if (!preg_match('/^0[79]\d{8}$/', $phone)) throw new BookingError('Enter a 10-digit phone number starting with 09 or 07.');
            $q = db()->prepare('SELECT user_id, role_id, status FROM users WHERE phone = ?');
            $q->execute([$phone]);
            $user = $q->fetch();
            if ($user) {
                if ((int) $user['role_id'] !== 1 || $user['status'] !== 'active') throw new BookingError('That phone number belongs to a staff or disabled account.');
                $customerId = (int) $user['user_id'];
            } else {
                $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                if (mb_strlen($name) < 3 || mb_strlen($name) > 100) throw new BookingError('New customer: enter the full name (3 to 100 characters).');
                if (strlen($password) < 8 || strlen($password) > 72) throw new BookingError('New customer: type a temporary password of 8 to 72 characters.');
                db()->prepare('INSERT INTO users (role_id, full_name, phone, password_hash) VALUES (1, ?, ?, ?)')
                    ->execute([$name, $phone, password_hash($password, PASSWORD_DEFAULT)]);
                $customerId = (int) db()->lastInsertId();
            }
            $code = create_booking(db(), $customerId, (int) $in($_POST, 'barber_id'), $in($_POST, 'date'), $in($_POST, 'time'),
                (array) ($_POST['services'] ?? []), 'staff_entry', (int) $_SESSION['user_id']);
            flash('success', "Booking saved. Code: $code");
            redirect('appointments.php');
        }
        if ($action === 'cancel') {
            $q = db()->prepare("UPDATE appointments SET status = 'cancelled' WHERE appointment_id = ? AND status IN ('booked','arrived')");
            $q->execute([$id]);
            flash($q->rowCount() ? 'success' : 'warning', $q->rowCount() ? 'Booking cancelled.' : 'That booking can no longer be cancelled.');
            redirect('appointments.php');
        }
        if ($action === 'move' && $canMove) {
            reschedule_booking(db(), $id, (int) $in($_POST, 'barber_id'), $in($_POST, 'date'), $in($_POST, 'time'));
            flash('success', 'Booking moved.');
            redirect('appointments.php');
        }
    } catch (BookingError $ex) {
        $error = $ex->getMessage();
    }
}

$f = [];
foreach (['q', 'status', 'from', 'to', 'sort'] as $k) $f[$k] = $in($_GET, $k);
$page = max(1, (int) $in($_GET, 'page'));
$result = search_appointments(db(), $f, $page);
$pages = max(1, (int) ceil($result['total'] / 10));
$barbers = db()->query('SELECT barber_id, display_name FROM barbers WHERE is_active = 1 ORDER BY display_name')->fetchAll();
$services = db()->query('SELECT service_id, name_en, duration_min FROM services WHERE is_active = 1 ORDER BY name_en')->fetchAll();
$move = $canMove ? (int) $in($_GET, 'move') : 0;
$step = max(1, (int) setting('slot_minutes', '30')) * 60;

$base = '../'; $title = 'Bookings';
require __DIR__ . '/../includes/header.php';

function when_fields(array $barbers, int $step): void { ?>
  <div class="col-md-4"><label class="form-label">Barber</label>
    <select class="form-select" name="barber_id" required><option value="">Choose</option>
    <?php foreach ($barbers as $b): ?><option value="<?= e($b['barber_id']) ?>" <?= ($_POST['barber_id'] ?? '') == $b['barber_id'] ? 'selected' : '' ?>><?= e($b['display_name']) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-md-4"><label class="form-label">Date</label>
    <input type="date" class="form-control" name="date" min="<?= date('Y-m-d') ?>" value="<?= e($_POST['date'] ?? '') ?>" required></div>
  <div class="col-md-4"><label class="form-label">Time</label>
    <input type="time" class="form-control" name="time" step="<?= $step ?>" value="<?= e($_POST['time'] ?? '') ?>" required></div>
<?php } ?>
<h1 class="h3">Bookings</h1>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<?php if ($move): ?>
<form method="post" class="row g-2 mb-4 border rounded p-3">
  <h2 class="h5">Move booking</h2>
  <?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="id" value="<?= $move ?>">
  <?php when_fields($barbers, $step); ?>
  <div class="col-12"><button class="btn btn-dark">Move booking</button> <a href="appointments.php" class="btn btn-link">Close</a></div>
</form>
<?php endif; ?>

<details class="mb-4" <?= $error && ($_POST['action'] ?? '') === 'book' ? 'open' : '' ?>>
  <summary class="btn btn-dark">New phone booking</summary>
  <form method="post" class="row g-2 mt-2" id="book">
    <?= csrf_field() ?><input type="hidden" name="action" value="book">
    <div class="col-md-4"><label class="form-label">Phone</label>
      <input class="form-control" name="phone" pattern="0[79][0-9]{8}" inputmode="numeric" value="<?= e($_POST['phone'] ?? '') ?>" required></div>
    <div class="col-md-4"><label class="form-label">Name (new customers)</label>
      <input class="form-control" name="full_name" minlength="3" maxlength="100" value="<?= e($_POST['full_name'] ?? '') ?>"></div>
    <div class="col-md-4"><label class="form-label">Temporary password (new customers)</label>
      <input class="form-control" name="password" minlength="8" maxlength="72" autocomplete="off"></div>
    <div class="col-12">
      <?php foreach ($services as $s): ?><label class="form-check form-check-inline">
        <input class="form-check-input" type="checkbox" name="services[]" value="<?= e($s['service_id']) ?>" <?= in_array($s['service_id'], (array) ($_POST['services'] ?? [])) ? 'checked' : '' ?>>
        <?= e($s['name_en']) ?> (<?= e($s['duration_min']) ?> min)</label><?php endforeach; ?>
    </div>
    <?php when_fields($barbers, $step); ?>
    <div class="col-12"><button class="btn btn-dark">Save booking</button></div>
  </form>
</details>

<form method="get" class="row g-2 mb-3">
  <div class="col-md-3"><input class="form-control" name="q" placeholder="Name, phone or code" value="<?= e($f['q']) ?>"></div>
  <div class="col-md-2"><select class="form-select" name="status"><option value="">All statuses</option>
    <?php foreach (['booked','arrived','in_progress','completed','cancelled','no_show'] as $s): ?><option <?= $f['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
  <div class="col-6 col-md-2"><input type="date" class="form-control" name="from" aria-label="From date" value="<?= e($f['from']) ?>"></div>
  <div class="col-6 col-md-2"><input type="date" class="form-control" name="to" aria-label="To date" value="<?= e($f['to']) ?>"></div>
  <div class="col-8 col-md-2"><select class="form-select" name="sort">
    <?php foreach (['newest' => 'Newest first', 'oldest' => 'Oldest first', 'customer' => 'Customer name'] as $v => $label): ?><option value="<?= $v ?>" <?= $f['sort'] === $v ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></div>
  <div class="col-4 col-md-1"><button class="btn btn-outline-dark w-100">Show</button></div>
</form>

<div class="table-responsive"><table class="table align-middle">
  <tr><th>Code</th><th>Customer</th><th>Phone</th><th>Barber</th><th>Date</th><th>Time</th><th>Status</th><th></th></tr>
  <?php foreach ($result['rows'] as $r): ?>
  <tr>
    <?php foreach (['booking_code','full_name','phone','display_name','appointment_date'] as $k): ?><td><?= e($r[$k]) ?></td><?php endforeach; ?>
    <td><?= e(substr($r['start_time'], 0, 5)) ?></td><td><?= e($r['status']) ?></td>
    <td class="text-nowrap">
    <?php if (in_array($r['status'], ['booked','arrived'], true)): ?>
      <?php if ($canMove): ?><a class="btn btn-sm btn-outline-dark" href="?move=<?= e($r['appointment_id']) ?>">Move</a><?php endif; ?>
      <form method="post" class="d-inline" onsubmit="return confirm('Cancel this booking?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= e($r['appointment_id']) ?>">
        <button class="btn btn-sm btn-outline-danger">Cancel</button></form>
    <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$result['rows']): ?><tr><td colspan="8">No bookings match. Change or clear the filters.</td></tr><?php endif; ?>
</table></div>
<p>
  <?php if ($page > 1): ?><a href="?<?= e(http_build_query($f + ['page' => $page - 1])) ?>">Previous</a><?php endif; ?>
  Page <?= $page ?> of <?= $pages ?> (<?= $result['total'] ?> bookings)
  <?php if ($page < $pages): ?><a href="?<?= e(http_build_query($f + ['page' => $page + 1])) ?>">Next</a><?php endif; ?>
</p>
<script>
const boxes = document.querySelectorAll('#book [name="services[]"]');
function checkServices() {
  if (boxes[0]) boxes[0].setCustomValidity([...boxes].some(b => b.checked) ? '' : 'Choose at least one service.');
}
boxes.forEach(b => b.addEventListener('change', checkServices));
checkServices();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
