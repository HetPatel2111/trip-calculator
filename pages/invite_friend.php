<?php
require_once '../config/db.php';
require_once '../config/check_login.php';
require_once '../PHPMailer-master/src/PHPMailer.php';
require_once '../PHPMailer-master/src/SMTP.php';
require_once '../PHPMailer-master/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$smtpUsername = getenv('SMTP_USERNAME') ?: '';
$smtpPassword = getenv('SMTP_PASSWORD') ?: '';
$smtpFromEmail = getenv('SMTP_FROM_EMAIL') ?: $smtpUsername;
$smtpFromName = getenv('SMTP_FROM_NAME') ?: 'Trip Calculator';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

// Fetch user trips
$query = "SELECT t.id, t.name 
          FROM trips t 
          WHERE t.created_by = ? OR t.id IN (
              SELECT trip_id FROM trip_participants WHERE user_id = ?)";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $_SESSION['user_id'], $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$trips = mysqli_stmt_get_result($stmt);

$invite_message = '';
$invite_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['invite_friend'])) {
    $email = $_POST['email'];
    $trip_id = $_POST['trip_id'];

    $query = "SELECT id FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($user = mysqli_fetch_assoc($result)) {
        $query = "SELECT trip_code FROM trips WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $trip_id);
        mysqli_stmt_execute($stmt);
        $trip_result = mysqli_stmt_get_result($stmt);
        $trip = mysqli_fetch_assoc($trip_result);

        $trip_code = $trip['trip_code'];
        $invite_link = "http://localhost/web%20project%201/pages/join_trip.php?code=" . urlencode($trip_code);

        $mail = new PHPMailer(true);
        try {
            if ($smtpUsername === '' || $smtpPassword === '' || $smtpFromEmail === '') {
                throw new Exception('SMTP credentials are not configured on this server.');
            }

            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $smtpUsername;
            $mail->Password = $smtpPassword;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom($smtpFromEmail, $smtpFromName);
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = 'Trip Invitation';
            $mail->Body = "You've been invited to join a trip! <a href='$invite_link'>Click here</a> to join. Please log in first if not already.";
            $mail->AltBody = "You've been invited to join a trip! Visit this link to join: $invite_link";

            $mail->send();
            $invite_message = "Invitation sent to $email!";
        } catch (Exception $e) {
            $invite_error = "Failed to send email: " . $mail->ErrorInfo;
        }
    } else {
        $invite_error = "Email not found in system.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Invite a Friend</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f7fa;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border: 1px solid #e0e0e0;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
        }
        input, select {
            padding: 10px;
            width: 100%;
            border-radius: 4px;
            border: 1px solid #ddd;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        input:focus, select:focus {
            border-color: #4CAF50;
            outline: none;
        }
        .success {
            color: #28a745;
            background-color: #e7f9e7;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .error {
            color: #dc3545;
            background-color: #f8d7da;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .send-button {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 12px 20px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        .send-button:hover {
            background-color: #218838;
        }
        .back-button {
            background-color: #6c757d;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 20px;
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        .back-button:hover {
            background-color: #5a6268;
        }
        h2 {
            font-size: 24px;
            margin-bottom: 15px;
            color: #333;
        }
    </style>
</head>
<body>
<script src="../assets/js/preventBack.js"></script>

<div class="container">
    <a href="dashboard.php" class="back-button">← Back to Dashboard</a>
    <h2>Invite a Friend to a Trip</h2>

    <?php if ($invite_message) echo "<p class='success'>$invite_message</p>"; ?>
    <?php if ($invite_error) echo "<p class='error'>$invite_error</p>"; ?>

    <form method="POST">
        <div class="form-group">
            <label for="email">Friend's Email:</label>
            <input type="email" name="email" required>
        </div>

        <div class="form-group">
            <label for="trip_id">Select Trip:</label>
            <select name="trip_id" required>
                <option value="">-- Select --</option>
                <?php while ($trip = mysqli_fetch_assoc($trips)): ?>
                    <option value="<?= $trip['id'] ?>"><?= htmlspecialchars($trip['name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>

        <button type="submit" name="invite_friend" class="send-button">Send Invitation</button>
    </form>
</div>
</body>
</html>
