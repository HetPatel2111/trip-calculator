<?php

require_once '../config/db.php';
require_once '../config/check_login.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $currency = $_POST['currency'];
    
    // Generate unique trip code
    do {
        $trip_code = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789"), 0, 6);
        $query = "SELECT id FROM trips WHERE trip_code = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $trip_code);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    } while (mysqli_num_rows($result) > 0);
    

    $query = "INSERT INTO trips (name, currency, trip_code, created_by) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "sssi", $name, $currency, $trip_code, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $trip_id = mysqli_insert_id($conn);
    

    $query = "INSERT INTO trip_participants (trip_id, user_id) VALUES (?, ?)";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $trip_id, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    
    $success = "Trip created! Share this code with others: <strong>$trip_code</strong>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Trip</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #00bcd4, #8e44ad);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .container {
            width: 100%;
            max-width: 500px;
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        h2 {
            margin-top: 0;
            text-align: center;
            color: #333;
        }
        .form-group {
            margin-bottom: 18px;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            color: #333;
        }
        input[type="text"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 14px;
        }
        button {
            width: 100%;
            background-color: #007bff;
            color: white;
            padding: 10px;
            font-size: 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
        }
        button:hover {
            background-color: #0056b3;
        }
        .success {
            color: green;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 15px;
            text-align: center;
        }
        a {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #007bff;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<script src="../assets/js/preventBack.js"></script>

    <div class="container">
        <h2>Add New Trip (Logged in as: <?php echo $_SESSION['username']; ?>)</h2>
        <?php if (isset($success)) echo "<p class='success'>$success</p>"; ?>
        <form method="POST">
            <div class="form-group">
                <label>Trip Name:</label>
                <input type="text" name="name" required>
            </div>
            <div class="form-group">
                <label>Currency:</label>
                <input type="text" name="currency" required>
            </div>
            <button type="submit">Create Trip</button>
        </form>
        <p><a href="dashboard.php">Back to Dashboard</a></p>
    </div>
</body>
</html>