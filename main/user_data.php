<?php
session_start();
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  
    $registration_no = $_POST['registration_nos'];
    

    // Add your registration logic here
    // For simplicity, let's assume a hardcoded validation
    $servername = "localhost";
    $usernameDB = "root";
    $passwordDB = "";
    $dbname = "rental"; // Replace with your actual database name

    $conn = mysqli_connect($servername, $usernameDB, $passwordDB, $dbname);
    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }

    // Check if the registration number already exists
    $checkQuery = "SELECT * FROM vehicals WHERE registration_no = '$registration_no'";
    $checkResult = mysqli_query($conn, $checkQuery);

    if (mysqli_num_rows($checkResult) > 0) {
         $row =mysqli_fetch_assoc($checkResult);
         
         $_SESSION['registration_no']=$row['registration_no'];
         $_SESSION['vehicalname']=$row['vehicalname'];
         $_SESSION['price']=$row['price'];
         $_SESSION['vehical_type']=$row['vehical_type'];
        header("location:update_vehical.php");
    }    
         mysqli_close($conn);
       
}
if (isset($_POST['update'])) {
    // Retrieve updated values from the form
    $registration_no = $_POST['registration_no'];
    $vehicalname = $_POST['vehicalname'];
    $price = $_POST['price'];
    $vehical_type = $_POST['vehical_type'];

    // Connect to the database
    $conn = mysqli_connect($servername, $usernameDB, $passwordDB, $dbname);
    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }

    // Prepare update query
    $updateQuery = "UPDATE vehicals SET vehicalname='$vehicalname',vehical_type='$vehical_type',registration_no='$registration_no',price=$price WHERE registration_no='$registration_no'";

    // Execute the update query
    if (mysqli_query($conn, $updateQuery)) {
        echo "Record updated successfully";
    } else {
        echo "Error updating record: " . mysqli_error($conn);
    }

    // Close database connection
    mysqli_close($conn);
}
?>
