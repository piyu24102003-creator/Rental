<?php

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Establish a database connection
$conn = mysqli_connect("localhost", "root", "", "rental");

// Check the connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Retrieve data from the submitted form
$username = mysqli_real_escape_string($conn, $_POST['username']);
$email = mysqli_real_escape_string($conn, $_POST['email']);
$password = mysqli_real_escape_string($conn, $_POST['password']);
$contactno = mysqli_real_escape_string($conn, $_POST['contactno']);

// Hash the password for security
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Use prepared statements to insert data into the database
$stmt = mysqli_prepare($conn, "INSERT INTO users (username, email, contactno, password) VALUES (?, ?, ?, ?)");

// Bind the parameters
mysqli_stmt_bind_param($stmt, "ssss", $username, $email, $contactno, $hashedPassword);

// Execute the statement
$success = mysqli_stmt_execute($stmt);

// Close the statement
mysqli_stmt_close($stmt);

// Close the database connection
mysqli_close($conn);

// Redirect to the main page
if ($success) {
    header('Location: index.php');
} else {
    echo "Error: Unable to create user.";
}
?>
