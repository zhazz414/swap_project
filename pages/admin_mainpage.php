<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();
sendSecurityHeaders();
requireRole(['admin']);

$adminName = $_SESSION['name'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Main Page</title>
    <link rel="stylesheet" href="/swap_proj/bernice/css/style.css">
</head>

<body>

<div class="nav-bar">
    <div class="nav-bar-left">
        <h1>TP AMC Booking System - Admin Dashboard</h1>
    </div>

    <div class="nav-bar-right">
        <a class="nav-btn" href="/swap_proj/kelly/pages/adminDashboard.php">Manage</a>
        <a class="nav-btn logout" href="/swap_proj/mengyao/pages/logout.php">Logout</a>
        <a class="nav-btn audit" href="/swap_proj/dana/pages/audit_logs.php">Audit Logs</a>
    </div>
</div>

<div class="page-container">
    <div class="admin-main">

        <div class="admin-card">
            <h2>Manage All Users</h2>
            <p>Approve account requests, assign roles, and edit users.</p>
            <a href="/swap_proj/mengyao/pages/adminDashboard.php">
                Go to User Management
            </a>
        </div>

        <div class="admin-card">
            <h2>Manage All Bookings</h2>
            <p>View, approve, and reject all facility bookings.</p>
            <a href="/swap_proj/kelly/pages/adminDashboard.php">
                Go to Booking Management
            </a>
        </div>

    </div>
</div>

</body>
</html>
