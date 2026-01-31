<?php
// user_bookings.php
// Purpose: Show ONLY the logged-in user's bookings ("My Bookings")
//
// Security focus:
// 1) Access Control: filter by user_id so user cannot view others' bookings
// 2) Stored XSS prevention: output-encode ALL DB values using htmlspecialchars()

session_start();
require_once __DIR__ . '/../config/config.php';

/* ---------------------------------------------------------
   Require login before viewing this page
---------------------------------------------------------- */
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}

/* ---------------------------------------------------------
   Logged-in user's ID from session
   Used for filtering and access control
---------------------------------------------------------- */
$user_id = (int)$_SESSION['user_id'];

/* ---------------------------------------------------------
   Helper function for safe HTML output
   Prevents Stored XSS by escaping:
   - < > & " '
---------------------------------------------------------- */
function e($str) {
  return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

$bookings = [];

/* ---------------------------------------------------------
   Access Control (IMPORTANT):
   Only retrieve bookings that belong to the logged-in user
   This prevents other users' bookings from being displayed
---------------------------------------------------------- */
$stmt = $conn->prepare("
  SELECT
    booking_id,
    requester_name,
    requester_role,
    user_id,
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
  WHERE user_id = ?
  ORDER BY booking_date DESC, start_time DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result) {
  while ($row = $result->fetch_assoc()) {
    $bookings[] = $row;
  }
}

/* Close DB resources */
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Bookings</title>
  <link rel="stylesheet" href="../css/styles.css">
</head>

<body>

<!-- Navigation bar -->
<nav>
  <div class="title">Advanced Manufacturing</div>
  <ul class="nav-links">
    <li><a href="homepage.php">Facilities</a></li>
    <li><a href="user_bookings.php" class="active">My Bookings</a></li>
    <li><a href="#">Profile</a></li>
  </ul>
</nav>

<section class="hero bookings-hero">
<div class="container">

  <h2 class="bookings-title">My Bookings</h2>

  <!-- If no bookings exist for this user -->
  <?php if (count($bookings) === 0): ?>
    <div class="empty">No bookings found.</div>
  <?php else: ?>

    <div class="panel">
      <table>
        <thead>
          <tr>
            <th>Booking ID</th>
            <th>Requester</th>
            <th>Facility</th>
            <th>Date</th>
            <th>Time</th>
            <th>Purpose</th>
            <th>Urgency</th>
            <th>Priority</th>
            <th>Status</th>
            <th>Created At</th>
            <th>Actions</th>
          </tr>
        </thead>

        <tbody>
        <?php foreach ($bookings as $b): ?>
          <tr>

            <!-- booking_id is numeric, but still escape output -->
            <td><?php echo e($b["booking_id"]); ?></td>

            <!-- Requester fields are stored in DB, so output-encode -->
            <td>
              <?php echo e($b["requester_name"]); ?>
              (<?php echo e($b["requester_role"]); ?>)
            </td>

            <!-- Facility details: output-encode to prevent Stored XSS -->
            <td>
              <?php echo e($b["facility_location"]); ?><br>
              <small>ID: <?php echo e($b["facility_id"]); ?></small>
            </td>

            <!-- Booking date/time: encode output -->
            <td><?php echo e($b["booking_date"]); ?></td>

            <td>
              <?php echo e($b["start_time"]); ?> -
              <?php echo e($b["end_time"]); ?>
            </td>

            <!-- ---------------------------------------------------------
                 STORED XSS FIX (core):
                 Purpose is user-controlled input stored in DB.
                 Output encoding prevents scripts from executing.
            ---------------------------------------------------------- -->
            <td><?php echo e($b["purpose"]); ?></td>

            <td><?php echo e($b["purpose_tag"]); ?></td>
            <td><?php echo e($b["priority_score"]); ?></td>

            <!-- Status badge with whitelist for CSS class -->
            <td>
              <?php
                // Use a safe whitelist for CSS class names
                $status = strtolower($b["status"] ?? "cancelled");
                $allowed = ["pending", "approved", "rejected", "cancelled"];

                if (!in_array($status, $allowed, true)) {
                  $status = "cancelled";
                }

                $class = "badge " . $status;
              ?>
              <span class="<?php echo e($class); ?>">
                <?php echo e($b["status"]); ?>
              </span>
            </td>

            <td><?php echo e($b["created_at"]); ?></td>

            <td class="actions">

              <!-- Modify booking link (booking_id encoded in URL) -->
              <a class="btn" href="edit_booking.php?id=<?php echo urlencode($b["booking_id"]); ?>">
                Modify
              </a>

              <!-- Cancel booking form
                   NOTE: cancel_booking.php MUST also verify ownership (user_id)
                   because hidden input can be tampered with -->
              <form method="post" action="/swap_proj/hazel/cancel_booking.php" style="display:inline;">
                <input type="hidden" name="booking_id" value="<?php echo e($b["booking_id"]); ?>">
                <button class="btn danger" type="submit"
                        onclick="return confirm('Cancel this booking?');">
                  Cancel
                </button>
              </form>

            </td>

          </tr>
        <?php endforeach; ?>
        </tbody>

      </table>
    </div>

  <?php endif; ?>

</div>
</section>

</body>
</html>

