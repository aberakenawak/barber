<?php
// The customer's own bookings, with Change and Cancel.
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/booking.php';
require_role('customer');
$me = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // the Cancel button
    check_csrf();
    try {
        cancel_booking(db(), (int) ($_POST['id'] ?? 0), $me);   // $me = only my own booking
        flash('success', 'Your booking was cancelled.');
    } catch (BookingError $ex) {
        flash('danger', $ex->getMessage());
    }
    redirect('dashboard.php');
}

// WHERE customer_id = ? means a customer never sees other people's bookings.
$bookings = run(db(), "SELECT a.*, b.display_name,
        GROUP_CONCAT(s.name_en SEPARATOR ', ') AS services, SUM(x.price_at_booking) AS total
    FROM appointments a
    JOIN barbers b ON b.barber_id = a.barber_id
    JOIN appointment_services x ON x.appointment_id = a.appointment_id
    JOIN services s ON s.service_id = x.service_id
    WHERE a.customer_id = ?
    GROUP BY a.appointment_id
    ORDER BY a.appointment_date DESC, a.start_time DESC", [$me])->fetchAll();

$base = '../'; $title = 'My bookings';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3">My bookings</h1>
<a class="btn btn-dark mb-3" href="../book.php">New booking</a>
<div class="table-responsive">
<table class="table">
  <tr><th>Code</th><th>When</th><th>Barber</th><th>Services</th><th>Birr</th><th>Status</th><th></th></tr>
  <?php foreach ($bookings as $a): ?>
    <tr>
      <td><?= e($a['booking_code']) ?></td>
      <td><?= e($a['appointment_date']) ?> <?= e(substr($a['start_time'], 0, 5)) ?></td>
      <td><?= e($a['display_name']) ?></td>
      <td><?= e($a['services']) ?></td>
      <td><?= e($a['total']) ?></td>
      <td><?= e($a['status']) ?></td>
      <td class="text-nowrap">
        <?php if ($a['status'] === 'booked' && "{$a['appointment_date']} {$a['start_time']}" > date('Y-m-d H:i:s')): ?>
          <a class="btn btn-sm btn-outline-dark" href="../book.php?change=<?= e($a['appointment_id']) ?>">Change</a>
          <form method="post" class="d-inline" onsubmit="return confirm('Cancel this booking?')">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($a['appointment_id']) ?>">
            <button class="btn btn-sm btn-outline-danger">Cancel</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$bookings): ?><tr><td colspan="7">You have no bookings yet.</td></tr><?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
