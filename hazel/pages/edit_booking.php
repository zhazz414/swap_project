<?php
/* ---------------------------------------------------------
   Include database configuration file
   Establishes connection to MySQL
---------------------------------------------------------- */
require_once __DIR__ . '/../config/config.php';

/* ---------------------------------------------------------
   Get booking ID from URL parameter (?id=)
---------------------------------------------------------- */
$booking_id = $_GET["id"] ?? "";

/* ---------------------------------------------------------
   Validate booking ID
   - Must not be empty
   - Must contain only digits
   Prevents invalid input or basic tampering
---------------------------------------------------------- */
if ($booking_id === "" || !ctype_digit($booking_id)) {
  die("Invalid booking id.");
}

/* ---------------------------------------------------------
   Fetch existing booking from database
   NOTE:
   This query ONLY checks booking_id.
   It does NOT verify user ownership.
   → This makes it vulnerable to IDOR.
---------------------------------------------------------- */
$stmt = $conn->prepare("
  SELECT booking_id, booking_date, start_time, end_time,
         purpose, purpose_tag, priority_score, status
  FROM bookings
  WHERE booking_id = ?
  LIMIT 1
");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$res = $stmt->get_result();
$booking = $res->fetch_assoc();

/* ---------------------------------------------------------
   If booking not found, stop execution
---------------------------------------------------------- */
if (!$booking) {
  $stmt->close();
  $conn->close();
  die("Booking not found.");
}

$error = "";

/* =========================================================
   HANDLE FORM SUBMISSION (POST REQUEST)
========================================================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

  /* -----------------------------------------------------
     Retrieve and trim form inputs
     trim() removes leading/trailing whitespace
  ------------------------------------------------------ */
  $booking_date   = trim($_POST["booking_date"] ?? "");
  $start_time     = trim($_POST["start_time"] ?? "");
  $end_time       = trim($_POST["end_time"] ?? "");
  $purpose        = trim($_POST["purpose"] ?? "");
  $purpose_tag    = trim($_POST["purpose_tag"] ?? "");
  $priority_score = trim($_POST["priority_score"] ?? "");

  /* -----------------------------------------------------
     Basic server-side validation
     Ensures required fields are filled
  ------------------------------------------------------ */
  if ($booking_date === "" || $start_time === "" || $end_time === "" || $purpose === "") {
    $error = "Please fill in all required fields.";
  }

  /* -----------------------------------------------------
     Validate logical time order
     Prevents end time earlier than start time
  ------------------------------------------------------ */
  elseif ($end_time <= $start_time) {
    $error = "End time must be later than start time.";
  }

  else {

    /* -----------------------------------------------------
       Update booking record
       NOTE:
       Update condition only checks booking_id.
       If attacker changes ?id= in URL,
       this allows editing another user's booking.
       → IDOR vulnerability exists here.
    ------------------------------------------------------ */
    $upd = $conn->prepare("
      UPDATE bookings
      SET booking_date = ?,
          start_time = ?,
          end_time = ?,
          purpose = ?,
          purpose_tag = ?,
          priority_score = ?
      WHERE booking_id = ?
    ");

    $upd->bind_param(
      "sssssii",
      $booking_date,
      $start_time,
      $end_time,
      $purpose,
      $purpose_tag,
      $priority_score,
      $booking_id
    );

    $upd->execute();

    /* -----------------------------------------------------
       Close database connections
    ------------------------------------------------------ */
    $upd->close();
    $stmt->close();
    $conn->close();

    /* -----------------------------------------------------
       Redirect user back to bookings page
    ------------------------------------------------------ */
    header("Location: user_bookings.php");
    exit();
  }
}

/* ---------------------------------------------------------
   Close resources if no POST update occurred
---------------------------------------------------------- */
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <!-- Basic meta settings -->
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Modify Booking</title>

  <!-- External stylesheet -->
  <link rel="stylesheet" href="../css/styles.css">
</head>
<body>

<!-- Navigation bar -->
<nav>
  <div class="title">Advanced Manufacturing</div>
  <ul class="nav-links">
    <li><a href="homepage.php">Facilities</a></li>
    <li><a href="user_bookings.php" class="active">My Bookings</a></li>
  </ul>
</nav>

<!-- Main booking edit section -->
<section class="hero bookings-hero">
  <div class="container">

    <!-- Display booking ID safely (XSS prevention using htmlspecialchars) -->
    <h2 class="bookings-title">
      Modify Booking #<?php echo htmlspecialchars($booking["booking_id"]); ?>
    </h2>

    <!-- Display validation error safely -->
    <?php if ($error): ?>
      <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <!-- Booking edit form -->
    <form method="post" class="panel" style="padding:16px;">

      <!-- Date input -->
      <label>Date *</label><br>
      <input type="date" name="booking_date" required
        value="<?php echo htmlspecialchars($booking["booking_date"]); ?>">
      <br><br>

      <!-- Start time -->
      <label>Start Time *</label><br>
      <input type="time" name="start_time" required
        value="<?php echo htmlspecialchars($booking["start_time"]); ?>">
      <br><br>

      <!-- End time -->
      <label>End Time *</label><br>
      <input type="time" name="end_time" required
        value="<?php echo htmlspecialchars($booking["end_time"]); ?>">
      <br><br>

      <!-- Purpose (protected against XSS using htmlspecialchars) -->
      <label>Purpose *</label><br>
      <input type="text" name="purpose" required
        value="<?php echo htmlspecialchars($booking["purpose"]); ?>">
      <br><br>

      <!-- Optional urgency tag -->
      <label>Urgency</label><br>
      <input type="text" name="purpose_tag"
        value="<?php echo htmlspecialchars($booking["purpose_tag"]); ?>">
      <br><br>

      <!-- Priority score -->
      <label>Priority</label><br>
      <input type="number" name="priority_score"
        value="<?php echo htmlspecialchars($booking["priority_score"]); ?>">
      <br><br>

      <!-- Submit / Cancel buttons -->
      <button type="submit" class="btn">Save</button>
      <a class="btn secondary" href="user_bookings.php">Cancel</a>
    </form>

  </div>
</section>

</body>
</html>
