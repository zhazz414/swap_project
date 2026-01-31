<?php
declare(strict_types=1);

/**
 * OWASP A01: Broken Access Control
 * - centralized role enforcement
 */
function requireRole(array $roles): void
{
    $role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? '';
    $role = strtolower((string)$role);

    $roles = array_map('strtolower', $roles);

    if ($role === '' || !in_array($role, $roles, true)) {
        http_response_code(403);
        exit('Access denied');
    }
}