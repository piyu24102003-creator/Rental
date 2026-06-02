<?php
// Establish connection to your database
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "rental";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize variables to hold the success or error message
$message = "";

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve data from the form
    $name = $_POST['name'];
    $email = $_POST['email'];
    $query = $_POST['query'];

    // Prepare and execute SQL query to insert data into the database
    $sql = "INSERT INTO contactus (name, email, query) VALUES ('$name', '$email', '$query')";
    if ($conn->query($sql) === TRUE) {
        // Success message
        $message = "New record created successfully";
        // Display alert box
        echo "<script>alert('$message'); window.location.href = 'query.php';</script>";
    } else {
        // Error message
        $message = "Error: " . $sql . "<br>" . $conn->error;
        // Display alert box
        echo "<script>alert('$message'); window.location.href = 'query.php';</script>";
    }
}
?>
