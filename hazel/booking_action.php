<?php
// booking_action.php
// Handles CREATE booking with validation + conflict checking

require_once __DIR__ . '/../hazel/config/config.php';

session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Error: Invalid request method.");
}

// Logged-in user (from session)
$requester_name = $_SESSION["name"] ?? "";
$requester_role = $_SESSION["role"] ?? "";

if ($requester_name === "" || $requester_role === "") {
    die("Error: You must be logged in.");
}

if (!in_array($requester_role, ["student","supervisor","admin"], true)) {
    die("Error: Invalid role.");
}

// Get inputs (from form)
$facility_id        = $_POST["facility_id"] ?? "";
$facility_location  = trim($_POST["facility_location"] ?? "");
$booking_date       = $_POST["booking_date"] ?? "";
$start_time         = $_POST["start_time"] ?? "";
$end_time           = $_POST["end_time"] ?? "";
$purpose            = trim($_POST["purpose"] ?? "");
$purpose_tag        = $_POST["purpose_tag"] ?? "normal"; // normal / urgent

// 1) Required fields
if ($facility_id === "" || $facility_location === "" || $booking_date === "" || $start_time === "" || $end_time === "" || $purpose === "") {
    die("Error: All fields are required.");
}

// 2) Validate facility_id numeric
if (!ctype_digit((string)$facility_id)) {
    die("Error: Invalid facility ID.");
}
$facility_id = (int)$facility_id;

// 2b) Validate purpose_tag
if (!in_array($purpose_tag, ["normal","urgent"], true)) {
    die("Error: Invalid urgency value.");
}

// 3) Date cannot be in the past
if ($booking_date < date("Y-m-d")) {
    die("Error: Booking date cannot be in the past.");
}

// 4) Time rules (09:00–18:00)
$start = strtotime($start_time);
$end   = strtotime($end_time);

if ($start < strtotime("09:00") || $end > strtotime("18:00")) {
    die("Error: Bookings allowed only between 09:00 and 18:00.");
}

if ($start >= $end) {
    die("Error: End time must be later than start time.");
}

// 5) Conflict check
$conflictStmt = $conn->prepare("
    SELECT booking_id
    FROM bookings
    WHERE facility_id = ?
      AND booking_date = ?
      AND status IN ('pending','approved')
      AND (? < end_time AND ? > start_time)
    LIMIT 1
");

$conflictStmt->bind_param(
    "isss",
    $facility_id,
    $booking_date,
    $start_time,
    $end_time
);

$conflictStmt->execute();
$conflict = $conflictStmt->get_result();

if ($conflict->num_rows > 0) {
    die("Error: Time slot already booked.");
}

$conflictStmt->close();

$priority_score = 0;

// Urgency weight
$priority_score += ($purpose_tag === 'urgent') ? 4 : 1;

// Time-based growth
$createdAt = strtotime($created_at);
if ($createdAt !== false) {
    $hoursPassed = floor((time() - $createdAt) / 3600);
    $priority_score += min(6, $hoursPassed);
}

// Cap
$priority_score = min(10, $priority_score);


// 7) Insert booking (matches your new table)
$stmt = $conn->prepare("
    INSERT INTO bookings
    (requester_name, requester_role, facility_id, facility_location, purpose, purpose_tag, booking_date, start_time, end_time, priority_score, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
");

$stmt->bind_param(
    "ssissssssi",
    $requester_name,
    $requester_role,
    $facility_id,
    $facility_location,
    $purpose,
    $purpose_tag,
    $booking_date,
    $start_time,
    $end_time,
    $priority_score
);

$stmt->execute();
$newId = $stmt->insert_id;

$stmt->close();
$conn->close();

// Redirect
header("Location: /swap_proj/hazel/pages/booking_success.php?booking_id=" . $newId);
exit;
