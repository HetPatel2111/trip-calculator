<?php
require_once '../config/db.php';
require_once '../config/check_login.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$error = '';

// Handle invitation via link
if (isset($_GET['code'])) {
    $trip_code = $_GET['code'];
    $query = "SELECT id FROM trips WHERE trip_code = ?";
    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $trip_code);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($trip = mysqli_fetch_assoc($result)) {
            $trip_id = $trip['id'];

            // Check if already a participant
            $check = "SELECT * FROM trip_participants WHERE trip_id = ? AND user_id = ?";
            $stmt_check = mysqli_prepare($conn, $check);
            mysqli_stmt_bind_param($stmt_check, "ii", $trip_id, $_SESSION['user_id']);
            mysqli_stmt_execute($stmt_check);
            $check_result = mysqli_stmt_get_result($stmt_check);

            if (mysqli_num_rows($check_result) == 0) {
                // Add participant
                $insert = "INSERT INTO trip_participants (trip_id, user_id) VALUES (?, ?)";
                $stmt_insert = mysqli_prepare($conn, $insert);
                mysqli_stmt_bind_param($stmt_insert, "ii", $trip_id, $_SESSION['user_id']);
                mysqli_stmt_execute($stmt_insert);
            }

            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid invitation code.";
        }
    } else {
        $error = "Database error.";
    }
}

// Join using form
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['logout'])) {
    $trip_code = $_POST['trip_code'];
    $query = "SELECT id FROM trips WHERE trip_code = ?";
    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $trip_code);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($trip = mysqli_fetch_assoc($result)) {
            $trip_id = $trip['id'];

            // Check if already a participant
            $check = "SELECT * FROM trip_participants WHERE trip_id = ? AND user_id = ?";
            $stmt_check = mysqli_prepare($conn, $check);
            mysqli_stmt_bind_param($stmt_check, "ii", $trip_id, $_SESSION['user_id']);
            mysqli_stmt_execute($stmt_check);
            $check_result = mysqli_stmt_get_result($stmt_check);

            if (mysqli_num_rows($check_result) == 0) {
                $insert = "INSERT INTO trip_participants (trip_id, user_id) VALUES (?, ?)";
                $stmt_insert = mysqli_prepare($conn, $insert);
                mysqli_stmt_bind_param($stmt_insert, "ii", $trip_id, $_SESSION['user_id']);
                mysqli_stmt_execute($stmt_insert);
            }

            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid trip code.";
        }
    } else {
        $error = "Database error.";
    }
}

// Logout logic
if (isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Join Trip</title>
    <style>
        body {
            background: linear-gradient(135deg, #00bcd4, #8e44ad);
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }
        .container {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        h2 { text-align: center; color: #333; }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            font-weight: bold;
            display: block;
        }
        .form-group input[type="text"] {
            width: 100%;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #bbb;
        }
        .btn, .logout-button {
            padding: 10px 18px;
            font-size: 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: 0.3s ease;
        }
        .btn {
            background-color: #007bff;
            color: white;
            width: 100%;
        }
        .btn:hover {
            background-color: #0056b3;
        }
        .logout-section {
            position: fixed;
            top: 20px;
            right: 20px;
        }
        .logout-button {
            background-color: #dc3545;
            color: white;
        }
        .logout-button:hover {
            background-color: #c82333;
        }
        .error {
            color: red;
            text-align: center;
            font-size: 15px;
        }
    </style>
</head>
<body>
<script src="../assets/js/preventBack.js"></script>

    <div class="logout-section">
        <form method="POST">
            <button type="submit" name="logout" class="logout-button">Logout</button>
        </form>
    </div>

    <div class="container">
        <h2>Join a Trip (Logged in as: <?= htmlspecialchars($_SESSION['username']) ?>)</h2>
        <p>Do you have an invite code?</p>
        <?php if ($error) echo "<p class='error'>" . htmlspecialchars($error) . "</p>"; ?>
        <form method="POST">
            <div class="form-group">
                <label>Trip Code:</label>
                <input type="text" name="trip_code" required>
            </div>
            <button type="submit" class="btn">Join Trip</button>
        </form>
        <p><a href="add_trip.php">Create a new trip instead</a></p>
    </div>
</body>
</html>
