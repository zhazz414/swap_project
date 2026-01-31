<?php
declare(strict_types=1);

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/prioritisation.php';

header('X-Frame-Options: DENY');
header("Content-Security-Policy: frame-ancestors 'none';");

$timeout = 600; // 10 mins
if (!isset($_SESSION['last_seen'])) $_SESSION['last_seen'] = time();
if (time() - $_SESSION['last_seen'] > $timeout) {
  session_destroy();
  header('Location: /swap_proj/mengyao/pages/login.php');
  exit;
}
$_SESSION['last_seen'] = time();


if (session_status() !== PHP_SESSION_ACTIVE) session_start();

require_once __DIR__ . '/../config/config.php';

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }


$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['admin', 'supervisor'], true)) {
  http_response_code(403);
  exit('Access denied');
}

// --- Sorting (Name / Priority / Age) ---
$sort = $_GET['sort'] ?? 'name';
if (!in_array($sort, ['name','priority','age'], true)) $sort = 'name';

// Pull pending bookings (UPDATED columns)
$sql = "
  SELECT
    booking_id,
    requester_name,
    requester_role,
    facility_id,
    facility_location,
    booking_date,
    start_time,
    end_time,
    purpose,
    purpose_tag,
    priority_score,
    status,
    created_at
  FROM bookings
  WHERE status = 'pending'
";

$res = $conn->query($sql);
if (!$res) {
  http_response_code(500);
  exit('DB error: ' . h((string)$conn->error));
}

$rows = [];
while ($r = $res->fetch_assoc()) {
  // Use DB priority_score directly (your booking_action already sets it)
  $r['computed_priority'] = (int)($r['priority_score'] ?? 0);
  $rows[] = $r;
}

// Sort in PHP (safe)
if ($sort === 'priority') {
  usort($rows, fn($a,$b) => (int)$b['computed_priority'] <=> (int)$a['computed_priority']);
} elseif ($sort === 'age') {
  usort($rows, fn($a,$b) => strtotime((string)$a['created_at']) <=> strtotime((string)$b['created_at']));
} else {
  // Name sort: role rank, then requester name alphabetical
  $rank = function(string $t): int {
    $t = strtolower($t);
    if ($t === 'admin') return 1;
    if ($t === 'supervisor') return 2;
    return 3; // student
  };
  usort($rows, function($a,$b) use ($rank) {
    $ra = $rank((string)($a['requester_role'] ?? 'student'));
    $rb = $rank((string)($b['requester_role'] ?? 'student'));
    if ($ra !== $rb) return $ra <=> $rb;
    return strcmp((string)($a['requester_name'] ?? ''), (string)($b['requester_name'] ?? ''));
  });
}
// Priority class helper (keeps your styling)
function priority_class(int $score): string {
  if ($score >= 8) return 'priority-high';
  if ($score >= 4) return 'priority-mid';
  return 'priority-low';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Admin Queue</title>
  <style>
    body { font-family: 'Segoe UI', Arial, sans-serif; background:#f4f6f8; padding:32px; margin:0; }
    .topbar { display:flex; align-items:center; gap:16px; margin:0 auto 18px; max-width:980px; }
    .muted { color:#666; font-size:13px; }
    .form-wrapper { max-width:980px; margin:0 auto; background:#fff; padding:22px 24px; border-radius:14px; box-shadow:0 12px 30px rgba(0,0,0,0.08); }
    table { width:100%; border-collapse:collapse; margin-top:12px; }
    th { background:#111; color:#fff; font-size:12px; text-transform:uppercase; letter-spacing:.05em; }
    th,td { padding:12px; border-bottom:1px solid #eee; vertical-align: top; }
    tr:hover { background:#fafafa; }
    .pill { background:#e8f0fe; color:#1a73e8; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:600; display:inline-block; }
    select { padding:8px 10px; border-radius:8px; border:1px solid #ccc; font-size:13px; }
    .priority { padding:6px 12px; border-radius:999px; font-weight:800; font-size:13px; display:inline-block; min-width:48px; text-align:center; }
    .priority-high { background:#d93025; color:#fff; }
    .priority-mid  { background:#fbbc04; color:#111; }
    .priority-low  { background:#34a853; color:#fff; }

    .actions { display:flex; justify-content:center; gap:16px; margin-top:22px; }
    .btn { padding:12px 18px; border-radius:10px; border:none; cursor:pointer; font-weight:700; }
    .btn.approve { background:#1e8e3e; color:#fff; }
    .btn.reject { background:#d93025; color:#fff; }
    .btn.link { background:#fff; border:1px solid #ccc; font-weight:600; text-decoration:none; color:#111; padding:10px 14px; border-radius:10px; display:inline-block; }
    .notice { margin-top:16px; padding:14px 18px; border-radius:10px; text-align:center; font-weight:600; }
    .notice.success { background:#e6f4ea; color:#137333; }
    .notice.error { background:#fce8e6; color:#b3261e; }
    small { color:#666; }
  </style>
</head>

<body>
<div class="topbar">
  <strong>Admin Queue</strong>

  <div style="margin-left:auto; display:flex; gap:12px; align-items:center;">
    <form method="get">
      <label class="muted" for="sort">Sort by:</label>
      <select id="sort" name="sort" onchange="this.form.submit()">
        <option value="name" <?= $sort==='name'?'selected':'' ?>>Name</option>
        <option value="priority" <?= $sort==='priority'?'selected':'' ?>>Priority</option>
        <option value="age" <?= $sort==='age'?'selected':'' ?>>Age</option>
      </select>
    </form>

    <a class="btn link" href="/swap_proj/mengyao/pages/logout.php">Logout</a>
  </div>
</div>

<div class="form-wrapper">
  <form method="post" action="/swap_proj/kelly/pages/admin_batch_action.php">
    <table>
      <thead>
        <tr>
          <th style="width:48px;">Pick</th>
          <th>ID</th>
          <th>Requester</th>
          <th>Role</th>
          <th>Facility</th>
          <th>Session</th>
          <th>Purpose</th>
          <th>Purpose Tag</th>
          <th>Created</th>
          <th>Priority</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="10">No pending bookings.</td></tr>
      <?php else: ?>
        <?php foreach ($rows as $r): ?>
          <?php $score = (int)$r['computed_priority']; ?>
          <tr>
            <td><input type="checkbox" name="booking_ids[]" value="<?= (int)$r['booking_id'] ?>"></td>
            <td><?= (int)$r['booking_id'] ?></td>

            <td><?= h((string)$r['requester_name']) ?></td>
            <td><span class="pill"><?= h((string)$r['requester_role']) ?></span></td>

            <td>
              <?= h((string)$r['facility_location']) ?>
              <br><small>ID: <?= h((string)$r['facility_id']) ?></small>
            </td>

            <td>
              <?= h((string)$r['booking_date']) ?><br>
              <small><?= h((string)$r['start_time']) ?> - <?= h((string)$r['end_time']) ?></small>
            </td>

            <td><?= h((string)$r['purpose']) ?></td>
            <td><span class="pill"><?= h((string)$r['purpose_tag']) ?></span></td>

            <td><?= h((string)$r['created_at']) ?></td>

            <td><span class="priority <?= h(priority_class($score)) ?>"><?= $score ?></span></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>

    <div class="actions">
      <button class="btn approve" type="submit" name="action" value="approve">Batch Approve</button>
      <button class="btn reject" type="submit" name="action" value="reject">Batch Reject</button>
    </div>

    <?php if (!empty($_GET['msg'])): ?>
      <div class="notice success"><?= h((string)$_GET['msg']) ?></div>
    <?php endif; ?>
    <?php if (!empty($_GET['err'])): ?>
      <div class="notice error"><?= h((string)$_GET['err']) ?></div>
    <?php endif; ?>
  </form>
</div>

</body>
</html>
