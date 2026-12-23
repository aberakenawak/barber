<?php
// Booking list with search, filters, sorting and pagination (for owner/appointments.php).
function search_appointments(PDO $pdo, array $f, int $page = 1, int $perPage = 10): array
{
    $where = ['1 = 1'];
    $params = [];
    if (($f['q'] ?? '') !== '') {
        $where[] = '(u.full_name LIKE :q1 OR u.phone LIKE :q2 OR a.booking_code LIKE :q3)';
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        $params += [':q1' => $like, ':q2' => $like, ':q3' => $like];
    }
    foreach (['status' => 'a.status = :status', 'from' => 'a.appointment_date >= :from',
              'to' => 'a.appointment_date <= :to'] as $key => $condition) {
        if (($f[$key] ?? '') !== '') {
            $where[] = $condition;
            $params[":$key"] = $f[$key];
        }
    }
    // Sort choices are a fixed list, never raw user input.
    $orders = [
        'newest'   => 'a.appointment_date DESC, a.start_time',
        'oldest'   => 'a.appointment_date, a.start_time',
        'customer' => 'u.full_name, a.appointment_date DESC',
    ];
    $order = $orders[$f['sort'] ?? ''] ?? $orders['newest'];
    $from = 'FROM appointments a JOIN users u ON u.user_id = a.customer_id
             JOIN barbers b ON b.barber_id = a.barber_id WHERE ' . implode(' AND ', $where);

    $count = $pdo->prepare("SELECT COUNT(*) $from");
    $count->execute($params);

    $q = $pdo->prepare("SELECT a.appointment_id, a.booking_code, u.full_name, u.phone, b.display_name,
                        a.appointment_date, a.start_time, a.status $from ORDER BY $order LIMIT :lim OFFSET :off");
    foreach ($params as $name => $value) $q->bindValue($name, $value);
    $q->bindValue(':lim', $perPage, PDO::PARAM_INT);
    $q->bindValue(':off', (max(1, $page) - 1) * $perPage, PDO::PARAM_INT);
    $q->execute();
    return ['rows' => $q->fetchAll(), 'total' => (int) $count->fetchColumn()];
}
