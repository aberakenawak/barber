<?php
require __DIR__ . '/../includes/auth.php';
require_role('barber', 'owner');
date_default_timezone_set('Africa/Addis_Ababa');

$today = date('Y-m-d');

// Which barber is logged in? The owner has no barber row and may see everyone.
$q = db()->prepare("SELECT barber_id FROM barbers WHERE user_id = ?");
$q->execute([$_SESSION['user_id']]);
$myBarberId = (int) $q->fetchColumn();

$q = db()->prepare("SELECT r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id WHERE u.user_id = ?");
$q->execute([$_SESSION['user_id']]);
$isOwner = $q->fetchColumn() === 'owner';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    $type   = $_POST['type'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);

    // action => [status it must have now, new status]
    $rules = [
        'appointment' => [
            'arrived' => ['booked', 'arrived'],
            'start'   => ['arrived', 'in_progress'],
            'finish'  => ['in_progress', 'completed'],
            'noshow'  => ['booked', 'no_show'],
        ],
        'queue' => [
            'start' => ['waiting', 'in_service'],
            'done'  => ['in_service', 'done'],
            'left'  => ['waiting', 'left'],
        ],
    ];

    $changed = 0;
    if (isset($rules[$type][$action])) {
        [$from, $to] = $rules[$type][$action];

        if ($type === 'appointment') {
            $sql = "UPDATE appointments SET status = ?
                    WHERE appointment_id = ? AND status = ? AND appointment_date = ?";
            $params = [$to, $id, $from, $today];
            if (!$isOwner) {                       // only your own appointments
                $sql .= " AND barber_id = ?";
                $params[] = $myBarberId;
            }
            if ($action === 'noshow') {            // not before the start time
                $sql .= " AND start_time <= ?";
                $params[] = date('H:i:s');
            }
        } else {
            $sql = "UPDATE queue_entries SET status = ?";
            $params = [$to];
            if ($action === 'start' && !$isOwner) { // take an unassigned walk-in
                $sql .= ", barber_id = ?";
                $params[] = $myBarberId;
            }
            $sql .= " WHERE queue_id = ? AND status = ? AND DATE(arrival_time) = ?";
            array_push($params, $id, $from, $today);
            if (!$isOwner) {
                $sql .= " AND (barber_id = ? OR barber_id IS NULL)";
                $params[] = $myBarberId;
            }
        }
        $q = db()->prepare($sql);
        $q->execute($params);
        $changed = $q->rowCount();
    }

    if ($changed) {
        flash('success', 'Status updated.');
    } else {
        flash('danger', 'That change is not allowed.');
    }
    redirect('dashboard.php');
}

// Today's appointments
$sql = "SELECT a.appointment_id, a.start_time, a.status, u.full_name, b.display_name,
               GROUP_CONCAT(s.name_en SEPARATOR ', ') AS services
        FROM appointments a
        JOIN users u ON u.user_id = a.customer_id
        JOIN barbers b ON b.barber_id = a.barber_id
        JOIN appointment_services x ON x.appointment_id = a.appointment_id
        JOIN services s ON s.service_id = x.service_id
        WHERE a.appointment_date = ? AND a.status <> 'cancelled'";
$params = [$today];
if (!$isOwner) { $sql .= " AND a.barber_id = ?"; $params[] = $myBarberId; }
$sql .= " GROUP BY a.appointment_id, a.start_time, a.status, u.full_name, b.display_name
          ORDER BY a.start_time";
$q = db()->prepare($sql);
$q->execute($params);
$appointments = $q->fetchAll(PDO::FETCH_ASSOC);

// Today's waiting line
$sql = "SELECT q.queue_id, q.walk_in_name, q.arrival_time, q.status, s.name_en, b.display_name
        FROM queue_entries q
        JOIN services s ON s.service_id = q.service_id
        LEFT JOIN barbers b ON b.barber_id = q.barber_id
        WHERE DATE(q.arrival_time) = ? AND q.status IN ('waiting','in_service')";
$params = [$today];
if (!$isOwner) { $sql .= " AND (q.barber_id = ? OR q.barber_id IS NULL)"; $params[] = $myBarberId; }
$sql .= " ORDER BY q.arrival_time";
$q = db()->prepare($sql);
$q->execute($params);
$queue = $q->fetchAll(PDO::FETCH_ASSOC);

$grace = (int) setting('grace_period_minutes');

// One small form for each status button
function status_button($type, $id, $action, $label, $style) {
    ?>
    <form method="post" class="d-inline">
      <?= csrf_field() ?>
      <input type="hidden" name="type" value="<?= e($type) ?>">
      <input type="hidden" name="id" value="<?= e($id) ?>">
      <button class="btn btn-sm btn-<?= e($style) ?> mb-1" name="action" value="<?= e($action) ?>"><?= e($label) ?></button>
    </form>
    <?php
}

$base = '../'; $title = 'Barber dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
  <h1 class="h3">Today, <?= e(date('D d M')) ?></h1>
  <a class="btn btn-primary" href="walkin.php">Add walk-in</a>
</div>

<h2 class="h5">Appointments</h2>
<?php if (!$appointments): ?><p>No appointments today.</p><?php else: ?>
<div class="table-responsive"><table class="table align-middle">
  <tr><th>Time</th><th>Customer</th><th>Services</th><th>Barber</th><th>Status</th><th>Action</th></tr>
  <?php foreach ($appointments as $a):
      $late = $a['status'] === 'booked'
              && time() > strtotime($today . ' ' . $a['start_time']) + $grace * 60; ?>
  <tr>
    <td><?= e(substr($a['start_time'], 0, 5)) ?></td>
    <td><?= e($a['full_name']) ?></td>
    <td><?= e($a['services']) ?></td>
    <td><?= e($a['display_name']) ?></td>
    <td><?= e(str_replace('_', ' ', $a['status'])) ?>
        <?php if ($late): ?><span class="badge bg-danger">Late</span><?php endif; ?></td>
    <td>
      <?php if ($a['status'] === 'booked') {
          status_button('appointment', $a['appointment_id'], 'arrived', 'Arrived', 'primary');
          status_button('appointment', $a['appointment_id'], 'noshow', 'No show', 'outline-danger');
      } elseif ($a['status'] === 'arrived') {
          status_button('appointment', $a['appointment_id'], 'start', 'Start', 'warning');
      } elseif ($a['status'] === 'in_progress') {
          status_button('appointment', $a['appointment_id'], 'finish', 'Finish', 'success');
      } ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>

<h2 class="h5 mt-4">Waiting line</h2>
<?php if (!$queue): ?><p>No one is waiting.</p><?php else: ?>
<div class="table-responsive"><table class="table align-middle">
  <tr><th>Arrived</th><th>Name</th><th>Service</th><th>Barber</th><th>Status</th><th>Action</th></tr>
  <?php foreach ($queue as $w): ?>
  <tr>
    <td><?= e(date('H:i', strtotime($w['arrival_time']))) ?></td>
    <td><?= e($w['walk_in_name']) ?></td>
    <td><?= e($w['name_en']) ?></td>
    <td><?= e($w['display_name'] ?? 'Any') ?></td>
    <td><?= e(str_replace('_', ' ', $w['status'])) ?></td>
    <td>
      <?php if ($w['status'] === 'waiting') {
          status_button('queue', $w['queue_id'], 'start', 'Start', 'warning');
          status_button('queue', $w['queue_id'], 'left', 'Left', 'outline-secondary');
      } else {
          status_button('queue', $w['queue_id'], 'done', 'Done', 'success');
      } ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
