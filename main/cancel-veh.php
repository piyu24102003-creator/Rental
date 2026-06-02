<?php


    // Add your registration logic here
    // For simplicity, let's assume a hardcoded validation
    $servername = "localhost";
    $usernameDB = "root";
    $passwordDB = "";
    $dbname = "rental"; // Replace with your actual database name
    $registration_no = $_GET['registration_no'];
    $pickupdate = $_GET['pickupdate'];
    $today_date = date("Y-m-d");
    $conn = mysqli_connect($servername, $usernameDB, $passwordDB, $dbname);

    $updateQuery = "UPDATE vehicals SET stat='available' where registration_no ='$registration_no' ";
    $updateQuery2="UPDATE rented SET returndate=' $today_date',remarks ='booking cancled  on $today_date' where registration_no ='$registration_no'&& pickupdate='$pickupdate' ";
    // Execute the update query
    if (mysqli_query($conn, $updateQuery) && mysqli_query($conn, $updateQuery2)) {
        header('location: bookings.php');
    } else {
        echo "Error updating record: " . mysqli_error($conn);
    }

    // Close database connection
    mysqli_close($conn);

?>