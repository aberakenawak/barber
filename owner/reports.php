<?php
require __DIR__ . '/../includes/auth.php';   // get the lock and the pipe
require_role('owner');                       // only the boss may enter

// 1. Which days? Start with this month, until today.
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

// Accept real dates only (like 2026-12-23)
function good_date($d) {
    $x = is_string($d) ? DateTime::createFromFormat('!Y-m-d', $d) : false;
    return $x && $x->format('Y-m-d') === $d;
}
$ok = good_date($from) && good_date($to) && $from <= $to;

// 2. Ask the notebook the two questions (from section 7.3)
$services = $barbers = [];
if ($ok) {
    // Report 1: revenue by service
    $q = db()->prepare("SELECT s.name_en, COUNT(*) AS times_booked, SUM(aps.price_at_booking) AS revenue
        FROM appointment_services aps
        JOIN appointments a ON a.appointment_id = aps.appointment_id
        JOIN services s ON s.service_id = aps.service_id
        WHERE a.status = 'completed' AND a.appointment_date BETWEEN :from AND :to
        GROUP BY s.service_id, s.name_en
        ORDER BY revenue DESC");
    $q->execute([':from' => $from, ':to' => $to]);
    $services = $q->fetchAll();

    // Report 2: bookings and no-shows per barber
    $q = db()->prepare("SELECT b.display_name, COUNT(*) AS bookings, SUM(a.status = 'no_show') AS no_shows
        FROM appointments a
        JOIN barbers b ON b.barber_id = a.barber_id
        WHERE a.appointment_date BETWEEN :from AND :to
        GROUP BY b.barber_id, b.display_name");
    $q->execute([':from' => $from, ':to' => $to]);
    $barbers = $q->fetchAll();
}

// 3. Show the answers
$base = '../';
$title = 'Reports';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3">Reports</h1>
<p><a href="dashboard.php">Back to dashboard</a></p>

<form method="get" class="row g-2 mb-4">
  <div class="col-auto">
    <label class="form-label" for="from">From</label>
    <input type="date" class="form-control" id="from" name="from" value="<?= e(is_string($from) ? $from : '') ?>" required>
  </div>
  <div class="col-auto">
    <label class="form-label" for="to">To</label>
    <input type="date" class="form-control" id="to" name="to" value="<?= e(is_string($to) ? $to : '') ?>" required>
  </div>
  <div class="col-auto align-self-end"><button class="btn btn-dark">Show</button></div>
</form>

<?php if (!$ok): ?>
  <div class="alert alert-warning">Choose two valid dates. "From" cannot be after "To".</div>
<?php else: ?>
  <h2 class="h5">Revenue by service</h2>
  <table class="table table-bordered">
    <tr><th>Service</th><th>Times booked</th><th>Revenue (ETB)</th></tr>
    <?php foreach ($services as $row): ?>
      <tr><td><?= e($row['name_en']) ?></td><td><?= e($row['times_booked']) ?></td><td><?= e($row['revenue']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$services): ?><tr><td colspan="3">No completed visits in these dates.</td></tr><?php endif; ?>
  </table>

  <h2 class="h5">Bookings and no-shows per barber</h2>
  <table class="table table-bordered">
    <tr><th>Barber</th><th>Bookings</th><th>No-shows</th></tr>
    <?php foreach ($barbers as $row): ?>
      <tr><td><?= e($row['display_name']) ?></td><td><?= e($row['bookings']) ?></td><td><?= e($row['no_shows']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$barbers): ?><tr><td colspan="3">No bookings in these dates.</td></tr><?php endif; ?>
  </table>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
