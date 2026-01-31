<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

require_once __DIR__ . '/../../dana/config/config.php';
require_once __DIR__ . '/../../dana/pages/audit.php';

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$role = $_SESSION['role'] ?? '';
if ($role !== 'admin') {
  http_response_code(403);
  exit('Access denied');
}

$filters = [
  'action' => $_GET['action'] ?? '',
  'table_name' => $_GET['table_name'] ?? '',
  'date_from' => $_GET['date_from'] ?? '',
  'date_to' => $_GET['date_to'] ?? ''
];

$logs  = getAuditLogs($conn, $filters, 100);
$stats = getAuditStats($conn);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Audit Logs</title>
  <link rel="stylesheet" href="../styles.css">
  <style>
    .wrap { max-width: 1100px; margin: 24px auto; background:#fff; padding:18px; border-radius:12px; box-shadow:0 10px 24px rgba(0,0,0,.08); }
    .stats { display:grid; grid-template-columns: repeat(4, 1fr); gap:12px; margin-bottom:16px; }
    .stat { background:#f6f7f9; border-radius:12px; padding:14px; }
    .stat b { display:block; font-size:22px; }
    table { width:100%; border-collapse: collapse; }
    th, td { padding: 10px; border-bottom: 1px solid #eee; vertical-align: top; }
    th { background:#111; color:#fff; font-size:12px; text-transform:uppercase; letter-spacing:.05em; }
    .pill { display:inline-block; padding:4px 10px; border-radius:999px; background:#e8f0fe; color:#1a73e8; font-size:12px; font-weight:700; }
    .muted { color:#666; font-size:12px; }
    .filters { display:flex; gap:10px; flex-wrap:wrap; margin:14px 0; }
    input, select { padding:8px 10px; border:1px solid #ccc; border-radius:10px; }
    .btn { padding:8px 12px; border-radius:10px; border:1px solid #ccc; background:#fff; cursor:pointer; }
  </style>
</head>
<body>

<div class="wrap">
  <h2>Audit Logs</h2>
  <p class="muted">Tracks WHO did WHAT, WHEN, and what changed (for accountability).</p>

  <div class="stats">
    <div class="stat"><div class="muted">Total Logs</div><b><?= (int)$stats['total_logs'] ?></b></div>
    <div class="stat"><div class="muted">Logs Today</div><b><?= (int)$stats['logs_today'] ?></b></div>
    <div class="stat"><div class="muted">Failed Logins (24h)</div><b><?= (int)$stats['failed_logins_24h'] ?></b></div>
    <div class="stat"><div class="muted">Actions Tracked</div><b><?= count($stats['actions_breakdown']) ?></b></div>
  </div>

  <form method="get" class="filters">
    <select name="action">
      <option value="">All Actions</option>
      <?php foreach (['LOGIN','LOGIN_FAILED','LOGOUT','CREATE_BOOKING','APPROVE','REJECT'] as $a): ?>
        <option value="<?= h($a) ?>" <?= ($filters['action']===$a?'selected':'') ?>><?= h($a) ?></option>
      <?php endforeach; ?>
    </select>

    <select name="table_name">
      <option value="">All Tables</option>
      <?php foreach (['users','bookings','audit_logs'] as $t): ?>
        <option value="<?= h($t) ?>" <?= ($filters['table_name']===$t?'selected':'') ?>><?= h($t) ?></option>
      <?php endforeach; ?>
    </select>

    <input type="date" name="date_from" value="<?= h((string)$filters['date_from']) ?>">
    <input type="date" name="date_to" value="<?= h((string)$filters['date_to']) ?>">

    <button class="btn" type="submit">Filter</button>
    <a class="btn" href="audit_logs.php">Clear</a>
  </form>

  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Time</th>
        <th>User</th>
        <th>Role</th>
        <th>Action</th>
        <th>Table</th>
        <th>Record</th>
        <th>IP</th>
        <th>Changes</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$logs): ?>
        <tr><td colspan="9">No logs found.</td></tr>
      <?php else: ?>
        <?php foreach ($logs as $log): ?>
          <tr>
            <td>#<?= (int)$log['log_id'] ?></td>
            <td>
              <?= h((string)$log['created_at']) ?>
            </td>
            <td><?= h((string)($log['user_name'] ?? 'System')) ?></td>
            <td><span class="pill"><?= h((string)($log['user_role'] ?? '-')) ?></span></td>
            <td><span class="pill"><?= h((string)$log['action']) ?></span></td>
            <td><?= h((string)($log['table_name'] ?? '-')) ?></td>
            <td><?= h((string)($log['record_id'] ?? '-')) ?></td>
            <td class="muted"><?= h((string)($log['ip_address'] ?? '-')) ?></td>
            <td class="muted">
              <?php
                $old = $log['old_values'] ? json_decode((string)$log['old_values'], true) : null;
                $new = $log['new_values'] ? json_decode((string)$log['new_values'], true) : null;
                if (!$old && !$new) {
                  echo '-';
                } else {
                  echo 'old/new saved';
                }
              ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

</body>
</html>
