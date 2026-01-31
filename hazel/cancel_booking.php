<?php
require_once __DIR__ . '/../config/config.php';  // ✅ FIXED PATH

// Only allow POST request
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: /swap_proj/hazel/pages/user_bookings.php");
    exit();
}

// Validate booking_id
$booking_id = $_POST["booking_id"] ?? "";

if ($booking_id === "" || !ctype_digit($booking_id)) {
    header("Location: /swap_proj/hazel/pages/user_bookings.php");
    exit();
}

// Soft delete: change status to cancelled
$stmt = $conn->prepare("UPDATE bookings SET status = 'cancelled' WHERE booking_id = ?");
$stmt->bind_param("i", $booking_id);
$stmt->execute();

$stmt->close();
$conn->close();

// Redirect back
header("Location: /swap_proj/hazel/pages/user_bookings.php");
exit();
