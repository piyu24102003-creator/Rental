<?php
require_once __DIR__ . '/../db_config.php';
session_start();
$sessionemail = $_SESSION["sessionemail"];

// Database connection parameters
$servername = "localhost";
$usernameDB = "root";
$passwordDB = "";
$dbname = "rental"; // Replace with your actual database name

// Escape user inputs for security
$username = $_POST['username'];
$email = $_POST['email'];
$contactno = $_POST['contactno'];
$password = $_POST['password'];

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if the new email already exists in the database
$checkEmailQuery = "SELECT * FROM users WHERE email = '$email'";
$checkEmailResult = $conn->query($checkEmailQuery);

if ($checkEmailResult->num_rows > 0 && $email !== $sessionemail) {
    // Email already exists, ask the user to enter another email
    echo "Email already exists. Please enter another email.";
} else {
    // Hash the password for security
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Update data in the database with hashed password
    $sql = "UPDATE users SET contactno='$contactno', username='$username', password='$hashedPassword', email='$email' WHERE email = '$sessionemail' ";

    // Check if the query executes successfully
    if ($conn->query($sql) === TRUE) {
        echo "Record updated successfully";

        // Update session email with the new email
        $_SESSION["sessionemail"] = $email;
    } else {
        echo "Error updating record: " . $conn->error;
    }
}

// Close the database connection
mysqli_close($conn);
