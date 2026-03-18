<?php

require_once '../config/db.php';
require_once '../config/check_login.php';
if (isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}

// Fetch user's trips
$query = "SELECT t.*, u.username as creator 
          FROM trips t 
          JOIN users u ON t.created_by = u.id 
          WHERE t.created_by = ? OR t.id IN (
              SELECT trip_id FROM trip_participants WHERE user_id = ?)";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $_SESSION['user_id'], $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$trips = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($trips) == 0) {
    header("Location: join_trip.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .nav-links { margin-bottom: 20px; }
        .invite-section { float: right; margin-top: -40px; } 
        .trip-card { margin-bottom: 15px; }
        .invite-button {
            background-color: #28a745;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        .invite-button:hover {
            background-color: #218838;
        }
        .logout-section {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000; 
        }
        .logout-button {
            background-color: #dc3545;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .logout-button:hover {
            background-color: #c82333;
        }
    </style>
</head>
<body>
<script src="../assets/js/preventBack.js"></script>

    <div class="logout-section">
        <form method="POST" class="logout-form">
            <button type="submit" name="logout" class="logout-button">Logout</button>
        </form>
    </div>

    <div class="container">
        <h2>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></h2>
        <div class="nav-links">
            <a href="add_trip.php">Add New Trip</a>
            <a href="join_trip.php">Join Trip</a>
        </div>

        <div class="invite-section">
            <a href="invite_friend.php" class="invite-button">Invite Your Friends</a>
        </div>

        <h3>Your Trips</h3>
        <?php 
        mysqli_data_seek($trips, 0);
        while ($trip = mysqli_fetch_assoc($trips)): ?>
            <div class="trip-card">
                <h4><?php echo htmlspecialchars($trip['name']); ?> (Code: <?php echo htmlspecialchars($trip['trip_code']); ?>)</h4>
                <p>Created by: <?php echo htmlspecialchars($trip['creator']); ?></p>
                <p>Currency: <?php echo htmlspecialchars($trip['currency']); ?></p>
                <a href="trip_details.php?id=<?php echo $trip['id']; ?>">View Details</a>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>