<?php
// get_image.php - Dedicated script to serve BLOB images
// CRITICAL: Do NOT use ob_start() or any HTML output here.

// --- Database Configuration (VERIFY THESE) ---
$host = "localhost";
$username = "root";
$password = "";
$database = "rental";

if (!isset($_GET['regno'])) {
    http_response_code(404);
    die(); 
}

$conn = @mysqli_connect($host, $username, $password, $database);
if (!$conn) {
    http_response_code(500);
    // You can echo an error here for debugging purposes temporarily
    // die("Database connection error: " . mysqli_connect_error());
    die(); 
}

$regNo = trim($_GET['regno']);

// --- Fetch Image Data using Prepared Statement ---
$stmt = $conn->prepare("SELECT image FROM vehicals WHERE registration_no = ?");
if (!$stmt) {
    http_response_code(500);
    $conn->close();
    die(); 
}
$stmt->bind_param("s", $regNo);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $imageData = $row['image'];

    if (empty($imageData)) {
        http_response_code(404);
        $stmt->close();
        $conn->close();
        die();
    }

    // --- Output Image Headers and Data ---
    // IMPORTANT: SET THIS TO image/png IF YOUR FILES ARE PNG!
    header("Content-Type: image/jpeg"); 
    header("Content-Length: " . strlen($imageData));
    header("Cache-Control: public, max-age=2592000"); 
    
    // Output the raw binary image data
    echo $imageData;
} else {
    http_response_code(404);
    $stmt->close();
    $conn->close();
    die();
}

$stmt->close();
$conn->close();
?>