<?php
require __DIR__ . '/../includes/auth.php';   // get the lock and the pipe
require_role('owner');                       // only the boss may enter

// A tiny helper: ask the notebook one question, get one number back
function ask($question) {
    return db()->query($question)->fetchColumn();
}

$today = ask("SELECT COUNT(*) FROM appointments
              WHERE appointment_date = CURDATE() AND status <> 'cancelled'");

$waiting = ask("SELECT COUNT(*) FROM queue_entries WHERE status = 'waiting'");

// money: add up the prices of finished visits this month
$money = ask("SELECT COALESCE(SUM(s.price_at_booking), 0)
              FROM appointments a
              JOIN appointment_services s ON s.appointment_id = a.appointment_id
              WHERE a.status = 'completed'
                AND YEAR(a.appointment_date) = YEAR(CURDATE())
                AND MONTH(a.appointment_date) = MONTH(CURDATE())");

$barbers = ask("SELECT COUNT(*) FROM barbers WHERE is_active = 1");

$base = '../';
$title = 'Owner dashboard';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Owner dashboard</h1>

<div class="row g-3 mb-4">
  <?php foreach (["Today's bookings" => $today, 'People waiting' => $waiting,
                  'Revenue this month (ETB)' => number_format($money, 2),
                  'Active barbers' => $barbers] as $label => $number): ?>
    <div class="col-md-3">
      <div class="card card-body">
        <div><?= e($label) ?></div>
        <div class="h3"><?= e($number) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="list-group">
  <a class="list-group-item" href="appointments.php">Bookings</a>
  <a class="list-group-item" href="services.php">Services</a>
  <a class="list-group-item" href="barbers.php">Barbers</a>
  <a class="list-group-item" href="blocked.php">Blocked times</a>
  <a class="list-group-item" href="settings.php">Settings</a>
  <a class="list-group-item" href="reports.php">Reports</a>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>