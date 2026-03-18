<?php
require_once '../config/db.php';
require_once '../config/check_login.php';
if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$trip_id = $_GET['id'];

// Fetch trip details
$trip_query = "SELECT * FROM trips WHERE id = ?";
$stmt = mysqli_prepare($conn, $trip_query);
mysqli_stmt_bind_param($stmt, "i", $trip_id);
mysqli_stmt_execute($stmt);
$trip = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Fetch participants
$part_query = "SELECT u.username, u.id FROM trip_participants tp 
               JOIN users u ON tp.user_id = u.id 
               WHERE tp.trip_id = ?";
$stmt = mysqli_prepare($conn, $part_query);
mysqli_stmt_bind_param($stmt, "i", $trip_id);
mysqli_stmt_execute($stmt);
$participants = mysqli_stmt_get_result($stmt);
$all_participants = [];
while ($participant = mysqli_fetch_assoc($participants)) {
    $all_participants[] = $participant;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = $_POST['amount'];
    $summary = $_POST['summary'];
    $split_type = $_POST['split_type'];
    $split_users = ($split_type == 'custom' && isset($_POST['split_users'])) ? $_POST['split_users'] : array_column($all_participants, 'id');

    if (empty($split_users)) {
        $error = "Please select at least one person to split with.";
    } elseif ($split_type == 'custom') {
        $total_split_amount = 0;
        foreach ($split_users as $user_id) {
            $user_amount = isset($_POST['amount_' . $user_id]) ? (float)$_POST['amount_' . $user_id] : 0;
            if ($user_amount <= 0) {
                $error = "Please provide a valid amount for each selected participant.";
                break;
            }
            $total_split_amount += $user_amount;
        }
        if (!isset($error) && abs($total_split_amount - $amount) > 0.01) {
            $error = "The sum of participant amounts must equal the total amount.";
        }
    }

    if (!isset($error)) {
        $query = "INSERT INTO transactions (trip_id, amount, summary, created_by) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "idsi", $trip_id, $amount, $summary, $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);
        $transaction_id = mysqli_insert_id($conn);

        $split_count = count($split_users);
        $split_amount = $split_type == 'equal' ? $amount / $split_count : 0;

        $split_query = "INSERT INTO transaction_splits (transaction_id, user_id, amount) VALUES (?, ?, ?)";
        foreach ($split_users as $user_id) {
            $user_amount = $split_type == 'equal' ? $split_amount : (float)$_POST['amount_' . $user_id];
            $stmt = mysqli_prepare($conn, $split_query);
            mysqli_stmt_bind_param($stmt, "iid", $transaction_id, $user_id, $user_amount);
            mysqli_stmt_execute($stmt);
        }
    }
}

$trans_query = "SELECT t.*, u.username FROM transactions t 
                JOIN users u ON t.created_by = u.id 
                WHERE t.trip_id = ?";
$stmt = mysqli_prepare($conn, $trans_query);
mysqli_stmt_bind_param($stmt, "i", $trip_id);
mysqli_stmt_execute($stmt);
$transactions = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Trip Details</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
    body {
        background: linear-gradient(135deg, #00bcd4, #8e44ad);
        margin: 0;
        padding: 0;
        font-family: Arial, sans-serif;
    }

    .form-group {
        margin-bottom: 15px;
    }

    .error {
        color: red;
    }

    .custom-split-section {
        display: none;
        margin-top: 10px;
        border: 1px solid #ccc;
        padding: 15px;
        border-radius: 10px;
        background-color: rgba(255, 255, 255, 0.9);
    }

    .participant-item {
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: flex-start;
        gap: 30px;
        padding: 10px 0;
        border-bottom: 1px dashed #ccc;
    }

    .participant-item label {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 200px;
        font-weight: bold;
    }

    .participant-item input[type="checkbox"] {
        transform: scale(1.2);
    }

    .participant-item input[type="number"] {
        width: 120px;
        padding: 6px;
        border-radius: 5px;
        border: 1px solid #aaa;
        font-size: 14px;
    }

    .participant-item:last-child {
        border-bottom: none;
    }

    button[type="submit"] {
        margin-top: 10px;
        background-color: #2d89ef;
        color: white;
        border: none;
        padding: 10px 20px;
        font-size: 16px;
        border-radius: 5px;
        cursor: pointer;
        transition: background-color 0.3s ease;
    }

    button[type="submit"]:hover {
        background-color: #1b5fb4;
    }

    .transaction {
        margin-bottom: 10px;
        background-color: rgba(255, 255, 255, 0.8);
        padding: 10px;
        border-left: 4px solid #2d89ef;
        border-radius: 6px;
    }

    .nav-links {
        margin: 20px 0;
        display: flex;
        gap: 10px;
    }

    .nav-links a {
        text-decoration: none;
        padding: 8px 16px;
        background-color: #2d89ef;
        color: white;
        border-radius: 5px;
        font-weight: bold;
        transition: background-color 0.3s ease;
    }

    .nav-links a:hover {
        background-color: #1b5fb4;
    }
</style>

</head>
<body>
<script src="../assets/js/preventBack.js"></script>

<div class="container">
    <h2><?= htmlspecialchars($trip['name']) ?> (Code: <?= htmlspecialchars($trip['trip_code']) ?>) (Logged in as: <?= htmlspecialchars($_SESSION['username']) ?>)</h2>
    <div class="nav-links">
        <a href="view_result.php?id=<?= $trip_id ?>">View Result</a>  
        <a href="dashboard.php">Back to Dashboard</a>
    </div>

    <h3>Participants</h3>
    <ul>
        <?php foreach ($all_participants as $participant): ?>
            <li><?= htmlspecialchars($participant['username']) ?></li>
        <?php endforeach; ?>
    </ul>

    <h3>Add Transaction</h3>
    <?php if (isset($error)) echo "<p class='error'>" . htmlspecialchars($error) . "</p>"; ?>
    <form method="POST">
        <div class="form-group">
            <label>Amount:</label>
            <input type="number" name="amount" step="0.01" required>
        </div>
        <div class="form-group">
            <label>Summary:</label>
            <input type="text" name="summary" required>
        </div>
        <div class="form-group">
            <label for="split_type">Split Type:</label>
            <select name="split_type" id="split_type" onchange="toggleSplitType()">
                <option value="equal">Equal</option>
                <option value="custom">Custom</option>
            </select>
        </div>

        <div class="form-group custom-split-section" id="custom_split_section">
            <label>Choose participants and specify their amounts:</label>
            <?php foreach ($all_participants as $participant): ?>
                <div class="participant-item">
                    <label><input type="checkbox" name="split_users[]" value="<?= $participant['id'] ?>" onchange="toggleAmountInput(this, <?= $participant['id'] ?>)"> <?= htmlspecialchars($participant['username']) ?></label>
                    <input type="number" step="0.01" name="amount_<?= $participant['id'] ?>" id="amount_input_<?= $participant['id'] ?>" style="display:none;" placeholder="Amount">
                </div>
            <?php endforeach; ?>
        </div>

        <button type="submit" <?= empty($all_participants) ? 'disabled' : '' ?>>Add Transaction</button>
    </form>

    <h3>Transactions</h3>
    <?php while ($trans = mysqli_fetch_assoc($transactions)): ?>
        <div class="transaction">
            <p><?= htmlspecialchars($trans['summary']) ?> - <?= htmlspecialchars($trans['amount']) ?> (by <?= htmlspecialchars($trans['username']) ?>)</p>
        </div>
    <?php endwhile; ?>

    <h3>Expense Report</h3>
    <?php
    $report_query = "SELECT u.username, SUM(ts.amount) as total 
                    FROM transaction_splits ts 
                    JOIN users u ON ts.user_id = u.id 
                    WHERE ts.transaction_id IN (SELECT id FROM transactions WHERE trip_id = ?) 
                    GROUP BY ts.user_id";
    $stmt = mysqli_prepare($conn, $report_query);
    mysqli_stmt_bind_param($stmt, "i", $trip_id);
    mysqli_stmt_execute($stmt);
    $report = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($report)): ?>
        <p><?= htmlspecialchars($row['username']) ?>: <?= htmlspecialchars($row['total']) ?></p>
    <?php endwhile; ?>
</div>

<script>
function toggleSplitType() {
    const type = document.getElementById('split_type').value;
    document.getElementById('custom_split_section').style.display = (type === 'custom') ? 'block' : 'none';
    if (type !== 'custom') {
        document.querySelectorAll('[id^="amount_input_"]').forEach(input => {
            input.style.display = 'none';
            input.value = '';
        });
        document.querySelectorAll('input[name="split_users[]"]').forEach(cb => cb.checked = false);
    }
}
function toggleAmountInput(checkbox, userId) {
    const input = document.getElementById('amount_input_' + userId);
    if (checkbox.checked) {
        input.style.display = 'inline-block';
    } else {
        input.style.display = 'none';
        input.value = '';
    }
}
</script>

</body>
</html>