<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

function getClientIP(): string {
  // Basic safe IP retrieval
  if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ipList = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
    return trim($ipList[0]);
  }
  return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

function getUserAgent(): string {
  return substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 500);
}

/**
 * Log an action (WHO did WHAT, WHEN, and WHAT CHANGED)
 *
 * @param mysqli $conn
 * @param string $action
 * @param string|null $tableName
 * @param int|null $recordId
 * @param array|null $oldValues
 * @param array|null $newValues
 * @return bool
 */
function logAudit(
  mysqli $conn,
  string $action,
  ?string $tableName = null,
  ?int $recordId = null,
  ?array $oldValues = null,
  ?array $newValues = null
): bool {
  try {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();

    $userId   = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    $userName = isset($_SESSION['name']) ? (string)$_SESSION['name'] : null;
    $userRole = isset($_SESSION['role']) ? (string)$_SESSION['role'] : null;

    $oldJson = $oldValues ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null;
    $newJson = $newValues ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null;

    $ip = getClientIP();
    $ua = getUserAgent();

    $stmt = $conn->prepare("
      INSERT INTO audit_logs
      (user_id, user_name, user_role, action, table_name, record_id, old_values, new_values, ip_address, user_agent)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    // types: i = int, s = string
    // user_id and record_id can be NULL -> use bind_param with variables that can be null (mysqli supports it)
    $stmt->bind_param(
      "issssissss",
      $userId,
      $userName,
      $userRole,
      $action,
      $tableName,
      $recordId,
      $oldJson,
      $newJson,
      $ip,
      $ua
    );

    $stmt->execute();
    $stmt->close();
    return true;

  } catch (Throwable $e) {
    error_log("Audit Log Error: " . $e->getMessage());
    return false;
  }
}

/**
 * Get audit logs with filters (admin page)
 */
function getAuditLogs(mysqli $conn, array $filters = [], int $limit = 100, int $offset = 0): array {
  $sql = "SELECT * FROM audit_logs WHERE 1=1";
  $params = [];
  $types = "";

  if (!empty($filters['action'])) {
    $sql .= " AND action = ?";
    $params[] = $filters['action'];
    $types .= "s";
  }
  if (!empty($filters['table_name'])) {
    $sql .= " AND table_name = ?";
    $params[] = $filters['table_name'];
    $types .= "s";
  }
  if (!empty($filters['date_from'])) {
    $sql .= " AND DATE(created_at) >= ?";
    $params[] = $filters['date_from'];
    $types .= "s";
  }
  if (!empty($filters['date_to'])) {
    $sql .= " AND DATE(created_at) <= ?";
    $params[] = $filters['date_to'];
    $types .= "s";
  }

  $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
  $params[] = $limit;
  $params[] = $offset;
  $types .= "ii";

  $stmt = $conn->prepare($sql);
  $stmt->bind_param($types, ...$params);
  $stmt->execute();
  $res = $stmt->get_result();

  $rows = [];
  while ($r = $res->fetch_assoc()) $rows[] = $r;

  $stmt->close();
  return $rows;
}

/**
 * Simple audit stats for admin page
 */
function getAuditStats(mysqli $conn): array {
  $stats = [];

  $res = $conn->query("SELECT COUNT(*) AS total FROM audit_logs");
  $stats['total_logs'] = (int)($res->fetch_assoc()['total'] ?? 0);

  $res = $conn->query("SELECT COUNT(*) AS today FROM audit_logs WHERE DATE(created_at) = CURDATE()");
  $stats['logs_today'] = (int)($res->fetch_assoc()['today'] ?? 0);

  $res = $conn->query("
    SELECT COUNT(*) AS failed
    FROM audit_logs
    WHERE action = 'LOGIN_FAILED'
      AND created_at >= (NOW() - INTERVAL 24 HOUR)
  ");
  $stats['failed_logins_24h'] = (int)($res->fetch_assoc()['failed'] ?? 0);

  $res = $conn->query("
    SELECT action, COUNT(*) AS count
    FROM audit_logs
    GROUP BY action
    ORDER BY count DESC
  ");

  $stats['actions_breakdown'] = [];
  while ($r = $res->fetch_assoc()) $stats['actions_breakdown'][] = $r;

  return $stats;
}