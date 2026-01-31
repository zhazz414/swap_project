<?php
// booking_success.php
// Purpose: Landing / confirmation page after booking submission

require_once __DIR__ . '/../config/config.php';

$booking_id = $_GET["booking_id"] ?? "";

if ($booking_id === "" || !ctype_digit($booking_id)) {
    die("Invalid booking reference.");
}

$stmt = $conn->prepare("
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
    WHERE booking_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $booking_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Booking not found.");
}

$booking = $result->fetch_assoc();

$stmt->close();
$conn->close();

// Badge class helper
$badgeClass = "pending";
if ($booking["status"] === "approved") $badgeClass = "approved";
if ($booking["status"] === "rejected") $badgeClass = "rejected";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Submitted</title>

    <link rel="stylesheet" href="../css/styles.css">
</head>

<body>

    <nav>
        <div class="title">Advanced Manufacturing Centre</div>
        <ul class="nav-links">
            <li><a href="homepage.php">Facilities</a></li>
            <li><a href="user_bookings.php">My Bookings</a></li>
            <li><a href="#">Profile</a></li>
        </ul>
    </nav>

    <section class="hero">
        <div class="success-container">
            <div class="success-card">
                <h1>✅ Booking Submitted</h1>

                <div class="row">
                    <div class="label">Booking ID</div>
                    <div class="value"><?php echo htmlspecialchars($booking["booking_id"]); ?></div>
                </div>

                <div class="row">
                    <div class="label">Requester</div>
                    <div class="value">
                        <?php echo htmlspecialchars($booking["requester_name"]); ?>
                        (<?php echo htmlspecialchars($booking["requester_role"]); ?>)
                    </div>
                </div>

                <div class="row">
                    <div class="label">Facility</div>
                    <div class="value">
                        <?php echo htmlspecialchars($booking["facility_location"]); ?>
                        (ID: <?php echo htmlspecialchars($booking["facility_id"]); ?>)
                    </div>
                </div>

                <div class="row">
                    <div class="label">Purpose</div>
                    <div class="value"><?php echo htmlspecialchars($booking["purpose"]); ?></div>
                </div>

                <div class="row">
                    <div class="label">Urgency</div>
                    <div class="value"><?php echo htmlspecialchars($booking["purpose_tag"]); ?></div>
                </div>

                <div class="row">
                    <div class="label">Priority</div>
                    <div class="value"><?php echo htmlspecialchars($booking["priority_score"]); ?></div>
                </div>

                <div class="row">
                    <div class="label">Date</div>
                    <div class="value"><?php echo htmlspecialchars($booking["booking_date"]); ?></div>
                </div>

                <div class="row">
                    <div class="label">Time</div>
                    <div class="value">
                        <?php echo htmlspecialchars($booking["start_time"]); ?>
                        –
                        <?php echo htmlspecialchars($booking["end_time"]); ?>
                    </div>
                </div>

                <div class="row">
                    <div class="label">Status</div>
                    <div class="value">
                        <span class="badge <?php echo $badgeClass; ?>">
                            <?php echo htmlspecialchars($booking["status"]); ?>
                        </span>
                    </div>
                </div>

                <a href="homepage.php" class="btn">Back to Facilities</a>
            </div>
        </div>
    </section>

</body>
</html>
