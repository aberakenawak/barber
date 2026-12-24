<?php
require __DIR__ . '/includes/auth.php';
date_default_timezone_set('Africa/Addis_Ababa');

// Work out the number waiting and the estimated wait
function queue_status() {
    $today = date('Y-m-d');

    $q = db()->prepare("SELECT COUNT(*) FROM queue_entries
                        WHERE status = 'waiting' AND DATE(arrival_time) = ?");
    $q->execute([$today]);
    $waiting = (int) $q->fetchColumn();

    // minutes of walk-ins waiting or being served
    $q = db()->prepare("SELECT COALESCE(SUM(s.duration_min), 0)
                        FROM queue_entries q JOIN services s ON s.service_id = q.service_id
                        WHERE q.status IN ('waiting','in_service') AND DATE(q.arrival_time) = ?");
    $q->execute([$today]);
    $minutes = (int) $q->fetchColumn();

    // minutes of bookings starting in the next hour
    $q = db()->prepare("SELECT COALESCE(SUM(x.duration_at_booking), 0)
                        FROM appointments a JOIN appointment_services x ON x.appointment_id = a.appointment_id
                        WHERE a.appointment_date = ? AND a.status IN ('booked','arrived')
                          AND a.start_time BETWEEN ? AND ?");
    $q->execute([$today, date('H:i:s'), date('H:i:s', time() + 3600)]);
    $minutes += (int) $q->fetchColumn();

    // barbers whose day off is not today (1 = Monday ... 7 = Sunday)
    $q = db()->prepare("SELECT COUNT(*) FROM barbers WHERE is_active = 1 AND day_off <> ?");
    $q->execute([date('N')]);
    $barbers = (int) $q->fetchColumn();

    if ($minutes == 0) {
        $wait = 0;
    } elseif ($barbers == 0) {
        $wait = null;
    } else {
        $wait = (int) (ceil($minutes / $barbers / 5) * 5);
    }
    return ['waiting' => $waiting, 'wait' => $wait];
}

$status = queue_status();

// JavaScript asks for this every 30 seconds
if (isset($_GET['json'])) {
    header('Content-Type: application/json');
    echo json_encode($status);
    exit;
}

$title = 'Live queue';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-3">Live queue</h1>
<div class="row g-3">
  <div class="col-12 col-sm-6">
    <div class="card text-center"><div class="card-body">
      <p class="mb-1">People waiting</p>
      <p class="display-4 mb-0" id="waiting"><?= e($status['waiting']) ?></p>
    </div></div>
  </div>
  <div class="col-12 col-sm-6">
    <div class="card text-center"><div class="card-body">
      <p class="mb-1">Estimated wait</p>
      <p class="display-4 mb-0" id="wait"><?= e($status['wait'] === null ? 'No barber today' : $status['wait'] . ' min') ?></p>
    </div></div>
  </div>
</div>
<p class="text-muted mt-3">This page updates every 30 seconds.</p>
<script>
setInterval(function () {
    fetch('queue.php?json=1')
        .then(function (r) { return r.json(); })
        .then(function (d) {
            document.getElementById('waiting').textContent = d.waiting;
            document.getElementById('wait').textContent =
                d.wait === null ? 'No barber today' : d.wait + ' min';
        })
        .catch(function () {}); // keep the old numbers if the request fails
}, 30000);
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
