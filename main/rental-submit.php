<?php
require_once __DIR__ . '/../db_config.php';
session_start();

$payid = $_GET['payid'] ?? '';
$registrationno = $_SESSION['registrationno'] ?? '';
$pickupdate = $_SESSION['pickupdate'] ?? '';
$returndate = $_SESSION['returndate'] ?? '';
$totalprice = $_SESSION['amount'] ?? '';
$email = $_SESSION['email'] ?? '';

// Database connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Update vehicle status
$updateVehicalQuery = "UPDATE vehicals SET stat='rented' WHERE registration_no = ?";
$stmt1 = mysqli_prepare($conn, $updateVehicalQuery);
if (!$stmt1) {
    die("Prepare failed: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt1, "s", $registrationno);
$exec1 = mysqli_stmt_execute($stmt1);
if (!$exec1) {
    die("Update vehical failed: " . mysqli_stmt_error($stmt1));
}

// Convert total price to string to avoid type issues
$totalprice_str = strval($totalprice);

// Insert rental record - all parameters as strings for safety
$insertRentedQuery = "INSERT INTO rented (registration_no, pickupdate, returndate, email, price, paymentid) VALUES (?, ?, ?, ?, ?, ?)";
$stmt2 = mysqli_prepare($conn, $insertRentedQuery);
if (!$stmt2) {
    die("Prepare insert failed: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt2, "ssssss", $registrationno, $pickupdate, $returndate, $email, $totalprice_str, $payid);
$exec2 = mysqli_stmt_execute($stmt2);

if (!$exec2) {
    die("Insert failed: " . mysqli_stmt_error($stmt2));
}

// Close statements and connection
mysqli_stmt_close($stmt1);
mysqli_stmt_close($stmt2);
mysqli_close($conn);

// Clear session variables related to rental
unset($_SESSION['registrationno'], $_SESSION['pickupdate'], $_SESSION['returndate'], $_SESSION['amount'], $_SESSION['email']);

// Redirect to main.php after successful insertion
header('Location: main.php');
exit;
?>
