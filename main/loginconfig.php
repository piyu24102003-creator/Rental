<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', '1');

session_start();
$conn = mysqli_connect("localhost", "root", "", "rental");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$email = mysqli_real_escape_string($conn, $_POST['useremail']);
$password = mysqli_real_escape_string($conn, $_POST['userpassword']);

// Use prepared statements to select data from the database
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email=?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Check if a row is returned (meaning the email exists)
if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);

    // Verify the password using password_verify
    if (password_verify($password, $row['password'])) {
        // Set session variable for the logged-in user
        
        $_SESSION["sessionemail"] = $email;

        // Redirect to the main page
        header('location: main.php');
    } else {
        // Invalid password, show an error message
        echo "Invalid email or password. Please try again.";
    }
} else {
    // Invalid email, show an error message
    echo "Invalid email or password. Please try again.";
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
