<?php
declare(strict_types=1);


require_once __DIR__ . '/csrf.php';

header('X-Frame-Options: DENY');
header("Content-Security-Policy: frame-ancestors 'none';");


if (session_status() !== PHP_SESSION_ACTIVE) session_start();

// IMPORTANT: adjust this path if your config is elsewhere
require_once __DIR__ . '/../config/config.php';

function back_with_msg(string $key, string $msg): void {
  // CHANGE THIS to your actual dashboard filename:
  header('Location: adminDashboard.php?' . $key . '=' . urlencode($msg));
  exit;
}

$role = $_SESSION['role'] ?? '';
if ($role !== 'admin') {
  http_response_code(403);
  exit('Access denied');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  back_with_msg('err', 'Invalid request.');
}

$action = $_POST['action'] ?? '';
if (!in_array($action, ['approve', 'reject'], true)) {
  back_with_msg('err', 'Invalid action.');
}

$ids = $_POST['booking_ids'] ?? [];
if (!is_array($ids) || count($ids) === 0) {
  back_with_msg('err', 'Please select at least one booking.');
}

// batch limit
$BATCH_MAX = 20;
$ids = array_slice($ids, 0, $BATCH_MAX);

// sanitise IDs
$clean = [];
foreach ($ids as $id) {
  $id = (int)$id;
  if ($id > 0) $clean[] = $id;
}
if (!$clean) {
  back_with_msg('err', 'Invalid booking IDs.');
}

$newStatus = ($action === 'approve') ? 'approved' : 'rejected';
$decidedBy = $_SESSION['name'] ?? 'Admin'; 

try {
  // Make mysqli throw exceptions (so catch works properly)
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

  $conn->begin_transaction();

  $placeholders = implode(',', array_fill(0, count($clean), '?'));
  $types = 'ss' . str_repeat('i', count($clean)); // status(string), decided_by(int), ids(int...)

  $sql = "UPDATE bookings
          SET status = ?, decided_by = ?, decided_at = NOW()
          WHERE status = 'pending' AND booking_id IN ($placeholders)";

  $stmt = $conn->prepare($sql);

  // bind_param needs references, so bind using variables array by reference
  $params = [];
  $params[] = $types;

  $statusVar = $newStatus;
  $decidedVar = $decidedBy;

  $params[] = &$statusVar;
  $params[] = &$decidedVar;

  foreach ($clean as $k => $v) {
    $clean[$k] = (int)$v;          // ensure int
    $params[] = &$clean[$k];       // pass by reference
  }

  call_user_func_array([$stmt, 'bind_param'], $params);

  $stmt->execute();
  $affected = $stmt->affected_rows;

  $stmt->close();
  $conn->commit();

  $actionText = ($action === 'approve') ? 'approved' : 'rejected';
  back_with_msg('msg', $affected . " booking(s) successfully $actionText.");

} catch (Throwable $e) {
  if (isset($conn) && $conn->errno === 0) {
    // ignore
  } else {
    $conn->rollback();
  }
  error_log($e->getMessage());
  back_with_msg('err', 'Batch action failed. Please try again.');
}
