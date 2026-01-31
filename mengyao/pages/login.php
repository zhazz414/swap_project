<?php

require_once __DIR__ . '/../../dana/pages/audit.php'; 
require_once __DIR__ . '/../config/config.php';

// starts a secure session
session_set_cookie_params([
    'httponly' => true,
    'secure' => isset($_SERVER['HTTPS']),
    'samesite' => 'Strict'
]);
session_start(); 

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);            
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("
    SELECT 
        id,
        name,
        email,
        password_hash,
        role
    FROM bookings_db.users
    WHERE email = ?
");
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    if (password_verify($password_hash, $user['password'])) {

        session_regenerate_id(true);

        $_SESSION['user_id']    = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['name']       = $user['name'];
        $_SESSION['user_role']  = $user['role'];
        $_SESSION['role']       = strtolower($user['role']);

        $role = strtolower($user['role']);

        switch ($role) {
            case 'admin':
                header('Location: /swap_proj/bernice/pages/admin_mainpage.php');
                exit;

            case 'supervisor':
            case 'student':
                header('Location: /swap_proj/hazel/pages/homepage.php');
                exit;

            default:
                header('Location: /swap_proj/mengyao/pages/login.php');
                exit;
              }
           }
        }
            else {
                logAudit($conn, 'LOGIN_FAILED', 'users', null, null, [
                    'email' => $email,
                    'reason' => 'wrong_password'
                    ]);

                $error = "Invalid email or password."; 
            }
        } else {
            logAudit($conn, 'LOGIN_FAILED', 'users', null, null, [
                'email' => $email,
                'reason' => 'email_not_found'
                ]);

            $error = "Invalid email or password."; 
        }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login | TP AMC Booking System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <!-- navigation bar -->
    <div class="nav-bar">
        <div class="nav-bar-left">
            <h1>TP AMC Booking System</h1>
        </div>
        <div class="nav-bar-right">
            <a href="/swap_proj/mengyao/pages/login.php">Home</a>
            <a href="/swap_proj/mengyao/pages/about.php">About</a>
        </div>
    </div>

    <div class="page-container">
        <div class="login-card">
            
            <!-- left side -->
            <div class="login-form">
                <h2>Welcome to TP AMC</h2>
                <p class="words">Enter your email and password to access your account</p>

                <!-- display error when user enters wrong email or password -->
                <?php if (!empty($error)): ?>
                    <p style="color:red;"><?php echo $error; ?></p>
                <?php endif; ?>

                <!-- login form -->
                <form method="POST" action="/swap_proj/mengyao/pages/login.php">
                    <label>Email:</label>
                    <input type="email" name="email" required>

                    <label>Password:</label>
                    <input type="password" name="password" required>

                    <button type="submit" class="login-btn">Login</button>
                    <p>Don't have an account? <a href="/swap_proj/mengyao/pages/requestAccount.php">Register here</a></p>
                </form>
            </div>

            <!-- right side -->
            <div class="login-image">
                <img src="../images/amc.png" alt="AMC Logo">
            </div>
        </div>
    </div>
</body>
</html>
