<?php

if (php_sapi_name() === 'cli') {
    
    $host = 'localhost';
} else {
   
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
}
$base = '/swap_proj';

if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}

if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}

if (!defined('DB_PASS')) {
    define('DB_PASS', '');
}

if (!defined('DB_NAME')) {
    define('DB_NAME', 'booking_db');
}




$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

$conn->set_charset('utf8');
?>