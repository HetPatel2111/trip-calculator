<?php

require_once '../config/db.php';
require_once '../config/check_login.php';
if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$trip_id = $_GET['id'];

// Get trip info
$trip_query = "SELECT * FROM trips WHERE id = ?";
$stmt = mysqli_prepare($conn, $trip_query);
mysqli_stmt_bind_param($stmt, "i", $trip_id);
mysqli_stmt_execute($stmt);
$trip = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Initialize all participants
$balances = [];
$user_query = "SELECT u.id, u.username FROM trip_participants tp JOIN users u ON tp.user_id = u.id WHERE tp.trip_id = ?";
$stmt = mysqli_prepare($conn, $user_query);
mysqli_stmt_bind_param($stmt, "i", $trip_id);
mysqli_stmt_execute($stmt);
$users_result = mysqli_stmt_get_result($stmt);
$users = [];

while ($row = mysqli_fetch_assoc($users_result)) {
    $user_id = $row['id'];
    $users[$user_id] = $row['username'];
    $balances[$user_id] = ['paid' => 0, 'owed' => 0];
}

// Sum what each user actually PAID (based on who created the transaction)
$trans_query = "SELECT id, created_by, amount FROM transactions WHERE trip_id = ?";
$stmt = mysqli_prepare($conn, $trans_query);
mysqli_stmt_bind_param($stmt, "i", $trip_id);
mysqli_stmt_execute($stmt);
$trans_result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($trans_result)) {
    $creator = $row['created_by'];
    $amount = $row['amount'];
    $balances[$creator]['paid'] += $amount;
}

// Sum what each user OWES (from splits)
$split_query = "SELECT ts.user_id, SUM(ts.amount) as total_owed
                FROM transaction_splits ts 
                JOIN transactions t ON t.id = ts.transaction_id 
                WHERE t.trip_id = ?
                GROUP BY ts.user_id";
$stmt = mysqli_prepare($conn, $split_query);
mysqli_stmt_bind_param($stmt, "i", $trip_id);
mysqli_stmt_execute($stmt);
$split_result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($split_result)) {
    $uid = $row['user_id'];
    $balances[$uid]['owed'] = $row['total_owed'];
}

$net_balances = [];
foreach ($balances as $uid => $data) {
    $net_balances[$uid] = $data['paid'] - $data['owed'];
}

$creditors = [];
$debtors = [];
foreach ($net_balances as $uid => $balance) {
    if ($balance > 0.01) $creditors[$uid] = $balance;
    elseif ($balance < -0.01) $debtors[$uid] = -$balance;
}

$payments = [];
while (!empty($debtors) && !empty($creditors)) {
    $debtor_id = key($debtors);
    $creditor_id = key($creditors);

    $pay_amount = min($debtors[$debtor_id], $creditors[$creditor_id]);
    $payments[] = [
        'from' => $users[$debtor_id],
        'to' => $users[$creditor_id],
        'amount' => $pay_amount
    ];

    $debtors[$debtor_id] -= $pay_amount;
    $creditors[$creditor_id] -= $pay_amount;

    if ($debtors[$debtor_id] < 0.01) unset($debtors[$debtor_id]);
    if ($creditors[$creditor_id] < 0.01) unset($creditors[$creditor_id]);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Result</title>
    <style>
        /* @import url('https://fonts.googleapis.com/css2?family=Pacifico&display=swap'); */

body {
    font-family: Arial, sans-serif;
    margin: 0;
    padding: 0;
    height: 100vh;
    background: linear-gradient(135deg, #00bcd4, #8e44ad);
    display: flex;
    justify-content: center;
    align-items: center;
    color: #333;
}

.container {
    max-width: 480px;
    padding: 30px 25px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    text-align: center;
}

h2 {
    font-family: 'Pacifico', cursive;
    font-size: 36px;
    color: #333;
    margin-bottom: 10px;
}

h3 {
    font-size: 22px;
    margin: 20px 0 10px;
    color: #8e44ad;
}

ul {
    list-style: none;
    padding: 0;
    margin-top: 10px;
}

ul li {
    background-color: #f1f1f1;
    padding: 12px 15px;
    margin-bottom: 10px;
    border-left: 5px solid #00bcd4;
    border-radius: 8px;
    font-size: 16px;
    text-align: left;
}

a {
    display: inline-block;
    margin-top: 15px;
    color: #007bff;
    text-decoration: none;
    font-weight: 600;
}

a:hover {
    text-decoration: underline;
}

    </style>
</head>
<body>
<script src="../assets/js/preventBack.js"></script>

<div class="container">
    <h2><?php echo $trip['name']; ?> Result (Logged in as: <?php echo $_SESSION['username']; ?>)</h2>
    <h3>Who Pays Whom</h3>
    <?php if (empty($payments)): ?>
        <p>No payments needed. All balances are settled.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($payments as $payment): ?>
                <li><?php echo $payment['from']; ?> pays <?php echo $payment['to']; ?>: 
                    <?php echo number_format($payment['amount'], 2); ?> <?php echo $trip['currency']; ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <p><a href="trip_details.php?id=<?php echo $trip_id; ?>">Back to Trip Details</a></p>
</div>
</body>
</html>
