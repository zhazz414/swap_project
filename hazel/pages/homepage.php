<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Manufacturing Centre - Facility Booking</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
</head>
<body>
    <nav>
        <div class="title">Advanced Manufacturing Centre</div>
        <ul class="nav-links">
            <li><a href="#" class="active">Facilities</a></li>
            <li><a href="user_bookings.php">My Bookings</a></li>
            <li><a href="#">Profile</a></li>
        </ul>
    </nav>
    <section class="hero">
        <div class="container">

            <h2>Available Facilities</h2>

            <div class="grid">

                <!-- Facility Card 1 -->
                <div class="card">
                    <img src="/swap_proj/hazel/images/robo-centre.jpg" alt="Robotics & Automation Centre">
                    <div class="card-body">
                        <div class="title">Robotics & Automation Centre</div>
                        <div class="desc">Level 2 • Safety briefing required</div>

                        <!-- User is redirected to booking form with facility pre-filled -->
                        <a class="btn" href="booking_form.php?facility_id=1&facility_name=Robotics%20%26%20Automation%20Centre">
                            Select
                        </a>
                    </div>
                </div>

                <!-- Facility Card 2 -->
                <div class="card">
                    <img src="/swap_proj/hazel/images/innovation-centre.jpg" alt="TP-HRG Robotics Innovation Centre">
                    <div class="card-body">
                        <div class="title">TP-HRG Robotics Innovation Centre</div>
                        <div class="desc">Level 1 • PLA / ABS supported</div>

                        <a class="btn" href="booking_form.php?facility_id=2&facility_name=TP-HRG%20Robotics%20Innovation%20Centre">
                            Select
                        </a>
                    </div>
                </div>

                <div class="card">
                    <img src="/swap_proj/hazel/images/ai-tech.jpg" alt="T-Nvidia AI Technology Centre">
                    <div class="card-body">
                        <div class="title">T-Nvidia AI Technology Centre</div>
                        <div class="desc">Level 2 • PLA / ABS supported</div>

                        <a class="btn" href="booking_form.php?facility_id=3&facility_name=T-Nvidia%20AI%20Technology%20Centre">
                            Select
                        </a>
                    </div>
                </div>

                <div class="card">
                    <img src="/swap_proj/hazel/images/digital-fabri.jpg" alt="Digital Fabrication & Additive Manufacturing Centre">
                    <div class="card-body">
                        <div class="title">Digital Fabrication & Additive Manufacturing Centre</div>
                        <div class="desc">Level 1 • Safety briefing required</div>

                        <a class="btn" href="booking_form.php?facility_id=4&facility_name=Digital%20Fabrication%20%26%20Additive%20Manufacturing%20Centre">
                            Select
                        </a>
                    </div>
                </div>

                <div class="card">
                    <img src="/swap_proj/hazel/images/clean-energy.jpg" alt="Clean Energy Research Centre Laboratories">
                    <div class="card-body">
                        <div class="title">Clean Energy Research Centre Laboratories</div>
                        <div class="desc">Level 2 • PLA / ABS supported</div>

                        <a class="btn" href="booking_form.php?facility_id=5&facility_name=Clean%20Energy%20Research%20Centre%20Laboratories">
                            Select
                        </a>
                    </div>
                </div>

                <div class="card">
                    <img src="/swap_proj/hazel/images/healthcare.jpg" alt="Healthcare Engineering Centre Laboratories">
                    <div class="card-body">
                        <div class="title">Healthcare Engineering Centre Laboratories</div>
                        <div class="desc">Level 2 • Safety briefing required</div>

                        <a class="btn" href="booking_form.php?facility_id=6&facility_name=Healthcare%20Engineering%20Centre%20Laboratories">
                            Select
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </section>
</body>
</html>