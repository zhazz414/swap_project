<?php
// booking_form.php
// Purpose: Create a NEW booking
// Facility ID and Facility Name are passed from homepage.php via URL

session_start();

/* ---------------------------------------------------------
   User details should come from login session
   DO NOT trust user-supplied form inputs for identity
---------------------------------------------------------- */
$requester_name = $_SESSION['name'] ?? '';
$requester_role = $_SESSION['role'] ?? ''; // 'student' / 'supervisor' / 'admin'

/* ---------------------------------------------------------
   Require login before allowing booking form access
---------------------------------------------------------- */
if ($requester_name === '' || $requester_role === '') {
    die("Error: You must be logged in to make a booking.");
}

/* ---------------------------------------------------------
   Facility info comes from URL (GET)
   NOTE: GET parameters are attacker-controlled.
   We validate facility_id and escape facility_name to prevent XSS.
---------------------------------------------------------- */
$facility_id   = $_GET['facility_id'] ?? '';
$facility_name = $_GET['facility_name'] ?? '';

/* Validate facility_id is numeric */
if ($facility_id === '' || !ctype_digit($facility_id)) {
    die("Error: Invalid facility selected.");
}

/* facility_name can contain any text, so we do output encoding later */
if ($facility_name === '') {
    die("Error: Facility not selected.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/styles.css">
    <title>Create Booking</title>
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

    <div class="form-container">
        <h1>Facility Booking</h1>

        <form method="POST" action="/swap_proj/hazel/booking_action.php">

            <!-- ---------------------------------------------------------
                 Display requester from SESSION (safe output)
                 htmlspecialchars prevents stored/reflected XSS in HTML context
            ---------------------------------------------------------- -->
            <label for="requester_display">Requester</label>
            <input type="text"
                   id="requester_display"
                   value="<?php echo htmlspecialchars($requester_name . ' (' . $requester_role . ')', ENT_QUOTES, 'UTF-8'); ?>"
                   readonly>

            <!-- ---------------------------------------------------------
                 Hidden fields are NOT security controls.
                 Attackers can edit hidden values in DevTools.
                 In booking_action.php, DO NOT trust these.
                 Always use $_SESSION values instead.
            ---------------------------------------------------------- -->
            <input type="hidden" name="requester_name"
                   value="<?php echo htmlspecialchars($requester_name, ENT_QUOTES, 'UTF-8'); ?>">

            <input type="hidden" name="requester_role"
                   value="<?php echo htmlspecialchars($requester_role, ENT_QUOTES, 'UTF-8'); ?>">

            <!-- ---------------------------------------------------------
                 Display facility name from GET safely (escape output)
                 Prevents XSS if attacker injects HTML/JS into URL
                 Example attack URL:
                 booking_form.php?facility_name=<script>alert(1)</script>
            ---------------------------------------------------------- -->
            <label for="facility_display">Facility</label>
            <input type="text"
                   id="facility_display"
                   value="<?php echo htmlspecialchars($facility_name, ENT_QUOTES, 'UTF-8'); ?>"
                   readonly>

            <!-- Facility ID used internally (validate in booking_action.php too) -->
            <input type="hidden"
                   name="facility_id"
                   value="<?php echo htmlspecialchars($facility_id, ENT_QUOTES, 'UTF-8'); ?>">

            <!-- Same note: do not trust hidden facility_location in backend -->
            <input type="hidden"
                   name="facility_location"
                   value="<?php echo htmlspecialchars($facility_name, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="helper-text">
                Facility is selected from the homepage and cannot be changed here.
            </div>

            <!-- Booking date -->
            <label for="booking_date">Booking Date</label>
            <input type="date"
                   id="booking_date"
                   name="booking_date"
                   required>

            <!-- Start time -->
            <label for="start_time">Start Time</label>
            <input type="time"
                   id="start_time"
                   name="start_time"
                   min="09:00"
                   max="18:00"
                   required>

            <!-- End time -->
            <label for="end_time">End Time</label>
            <input type="time"
                   id="end_time"
                   name="end_time"
                   min="09:00"
                   max="18:00"
                   required>

            <!-- ---------------------------------------------------------
                 Purpose field can contain malicious script input
                 Stored XSS happens if you later DISPLAY purpose without escaping.
                 Fix is in user_bookings.php / admin views:
                 echo htmlspecialchars($row['purpose'], ENT_QUOTES, 'UTF-8');
            ---------------------------------------------------------- -->
            <label for="purpose">Purpose</label>
            <input type="text"
                   id="purpose"
                   name="purpose"
                   placeholder="e.g. Project work / Training session"
                   required>

            <!-- Urgency -->
            <label for="purpose_tag">Urgency</label>
            <select id="purpose_tag" name="purpose_tag" required>
                <option value="normal" selected>Not urgent</option>
                <option value="urgent">Urgent</option>
            </select>

            <!-- Submit booking -->
            <input type="submit" value="Submit Booking">

        </form>
    </div>

</body>
</html>

