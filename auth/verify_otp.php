<?php
require_once '../config/db.php';

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['verify_otp'])) {
        $entered_otp = $_POST['otp'];
        $email = $_SESSION['reset_email'];
        $current_time = date('Y-m-d H:i:s');

        $query = "SELECT * FROM password_resets WHERE email = ? AND otp = ? AND expiry > ? AND used = FALSE";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "sss", $email, $entered_otp, $current_time);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_fetch_assoc($result)) {
            $_SESSION['otp_verified'] = true;
            $message = "OTP verified successfully.";
        } else {
            $error = "Invalid or expired OTP.";
        }
    } elseif (isset($_POST['reset_password'])) {
        if (!isset($_SESSION['otp_verified']) || !$_SESSION['otp_verified']) {
            $error = "Please verify OTP first.";
        } else {
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];
            $email = $_SESSION['reset_email'];

            if ($new_password === $confirm_password) {
                // Update password in users table
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $query = "UPDATE users SET password = ? WHERE email = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "ss", $hashed_password, $email);
                mysqli_stmt_execute($stmt);

                $query = "UPDATE password_resets SET used = TRUE WHERE email = ? AND used = FALSE";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);

                unset($_SESSION['reset_email'], $_SESSION['otp_verified']);
                $_SESSION['message'] = "Password reset successfully. Please login.";
                header("Location: login.php");
                exit();
            } else {
                $error = "Passwords do not match.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Verify OTP</title>
    <style>
    body {
        margin: 0;
        padding: 0;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: linear-gradient(135deg, #00bcd4, #8e44ad);
        min-height: 100vh;
        justify-content: center;
        align-items: center;
    }
    

.wrapper {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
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
    input[type="text"],
    input[type="password"] {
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
    .error {
        color: red;
        font-size: 14px;
        margin-bottom: 10px;
    }
    .success {
        color: green;
        font-size: 14px;
        font-weight: bold;
        margin-bottom: 10px;
    }
    a {
        display: inline-block;
        margin-top: 12px;
        text-align: center;
        color: #007bff;
        text-decoration: none;
        width: 100%;
    }
    a:hover {
        text-decoration: underline;
    }
</style>

</head>
<body>
<script src="../assets/js/preventBack.js"></script>

    <div class="wrapper">
    <div class="container">
        <h2>Verify OTP</h2>
        <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>
        <?php if (isset($message)) echo "<p class='success'>$message</p>"; ?>
        
        <?php if (!isset($_SESSION['otp_verified']) || !$_SESSION['otp_verified']) { ?>
            <form method="POST">
                <div class="form-group">
                    <label>Enter OTP:</label>
                    <input type="text" name="otp" required>
                </div>
                <button type="submit" name="verify_otp">Verify OTP</button>
            </form>
        <?php } else { ?>
            <form method="POST">
                <div class="form-group">
                    <label>New Password:</label>
                    <input type="password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password:</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" name="reset_password">Reset Password</button>
            </form>
        <?php } ?>
        <p><a href="forgot_password.php">Resend OTP</a><a href="login.php">Back to Login</a></p>
    </div>
    </div>
</body>
</html>