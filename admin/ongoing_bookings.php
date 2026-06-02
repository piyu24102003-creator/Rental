<?php
// --- 1. SESSION MANAGEMENT AND AUTHENTICATION CHECK ---
session_start();

if (!isset($_SESSION['admin_email']) && !isset($_COOKIE['admin_login_email'])) {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['admin_email']) && isset($_COOKIE['admin_login_email'])) {
    $_SESSION['admin_email'] = $_COOKIE['admin_login_email'];
}

$logged_in_admin_email = $_SESSION['admin_email'];

// --- REQUIRED PHPMailer INCLUDES ---
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP; 

// Adjust these paths if necessary
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// --- Configuration and Database Connection ---
$host = "localhost";
$username = "root";
$password = "";
$database = "rental";

// --- GLOBAL EMAIL CONFIGURATION (Must match user-side files) ---
$admin_email = 'anshkayasth1007@gmail.com'; 
$admin_name = "Cars4Rent Support Team";
$smtp_host = 'smtp.gmail.com'; 
$smtp_username = 'anshkayasth1007@gmail.com'; 
$smtp_password = 'pyokbzpxopaebqfz'; // **App Password**
// ----------------------------------------------------------------

$rental_id = isset($_GET['rental_id']) ? intval($_GET['rental_id']) : 0;
$currentPage = basename($_SERVER['PHP_SELF']);

// Helper function to check if a link is active
function isActive($filename, $currentPage, $rental_id) {
    if ($filename === 'admin.php' && $rental_id == 0 && $currentPage === $filename) {
        return 'active'; 
    }
    return $currentPage === $filename ? 'active' : '';
}

// --- UTILITY FUNCTIONS FOR RETURN INVOICE ---

/**
 * Generates the HTML content for a successful vehicle return invoice.
 */
function getReturnInvoiceHtml($rental_id, $registration_no, $pickupdate, $returndate, $received_date, $original_price, $admin_email, $admin_name) {
    $pickup_f = date('d M Y', strtotime($pickupdate));
    $return_f = date('d M Y', strtotime($returndate));
    $received_f = date('d M Y H:i:s', strtotime($received_date));
    $currency = '₹';

    $html = '
    <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #2ecc71; border-radius: 8px; overflow: hidden; background-color: #ffffff;">
        <div style="padding: 20px; text-align: center; background-color: #2ecc71; color: #ffffff;">
            <h2 style="margin: 0;">Vehicle Successfully Returned</h2>
            <p style="margin: 5px 0 0;">Final Rental Invoice</p>
        </div>
        
        <div style="padding: 20px;">
            <p style="text-align: right; color: #555;">Received Date: ' . $received_f . '</p>
            
            <h3 style="color: #2ecc71; border-bottom: 2px solid #2ecc71; padding-bottom: 5px;">Rental Summary</h3>
            <table width="100%" cellpadding="10" cellspacing="0" style="margin-bottom: 20px; border-collapse: collapse;">
                <tr><td style="border-bottom: 1px dashed #eee; font-weight: bold;">Booking ID:</td><td style="border-bottom: 1px dashed #eee; text-align: right;">#' . htmlspecialchars($rental_id) . '</td></tr>
                <tr><td style="border-bottom: 1px dashed #eee; font-weight: bold;">Vehicle:</td><td style="border-bottom: 1px dashed #eee; text-align: right;">' . htmlspecialchars($registration_no) . '</td></tr>
                <tr><td style="border-bottom: 1px dashed #eee; font-weight: bold;">Pickup Date:</td><td style="border-bottom: 1px dashed #eee; text-align: right;">' . $pickup_f . '</td></tr>
                <tr><td style="border-bottom: 1px dashed #eee; font-weight: bold;">Expected Return Date:</td><td style="border-bottom: 1px dashed #eee; text-align: right;">' . $return_f . '</td></tr>
            </table>

            <h3 style="color: #2ecc71; border-bottom: 2px solid #2ecc71; padding-bottom: 5px;">Billing Details</h3>
            <table width="100%" cellpadding="10" cellspacing="0" style="margin-bottom: 20px; border-collapse: collapse;">
                <tr style="background-color: #f5fff9;">
                    <td style="border-top: 2px solid #2ecc71; font-weight: bold; font-size: 1.2em;">TOTAL CHARGE:</td>
                    <td style="border-top: 2px solid #2ecc71; text-align: right; font-weight: bold; font-size: 1.5em; color: #27ae60;">' . $currency . number_format($original_price, 2) . '</td>
                </tr>
            </table>
            <p style="font-size: 0.9em; color: #888; text-align: center; margin-top: 20px;">
                Thank you for renting with us. Your rental period is officially closed.
            </p>
        </div>
        
        <div style="padding: 15px; text-align: center; border-top: 1px solid #ddd; background-color: #f7f7f7; font-size: 0.8em; color: #777;">
            ' . htmlspecialchars($admin_name) . ' | Contact: ' . htmlspecialchars($admin_email) . '
        </div>
    </div>';
    return $html;
}

/**
 * Sends the Return Invoice Email to the customer.
 */
function sendReturnInvoiceEmail($customer_email, $booking_data, $admin_email, $admin_name, $smtp_host, $smtp_username, $smtp_password) {
    
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP(); $mail->Host = $smtp_host; $mail->SMTPAuth = true;
        $mail->Username = $smtp_username; $mail->Password = $smtp_password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; $mail->Port = 465;

        $mail->setFrom($admin_email, $admin_name);
        $mail->addAddress($customer_email);
        $mail->isHTML(true);
        $mail->Subject = 'Rental Completion Invoice - #' . $booking_data['rental_id'];
        
        $mail->Body = getReturnInvoiceHtml(
            $booking_data['rental_id'],
            $booking_data['registration_no'],
            $booking_data['pickupdate'],
            $booking_data['returndate'],
            $booking_data['received_date'], // New field
            $booking_data['price'],
            $admin_email,
            $admin_name
        );

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log error but allow script to continue
        error_log("Return invoice email failed: " . $mail->ErrorInfo);
        return false; 
    }
}


// --- BACKEND LOGIC: HANDLE AJAX REQUEST TO VERIFY OTP ---
if (isset($_POST['rental_id']) && isset($_POST['otp'])) {
    header('Content-Type: application/json');
    error_reporting(0); // Suppress errors for clean JSON output

    $rental_id = $_POST['rental_id'];
    $entered_otp = $_POST['otp'];
    $received_date = date('Y-m-d H:i:s'); // Capture current time for the DB and email

    $conn_ajax = new mysqli($host, $username, $password, $database);

    if ($conn_ajax->connect_error) {
        echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
        exit;
    }

    $booking_data = [];
    $customer_email = '';
    $reg_no = '';

    // 1. Fetch stored OTP and all other necessary details for the email
    $sql_fetch = "SELECT otp, registration_no, email, pickupdate, returndate, price FROM rented WHERE rental_id = ?";
    if ($stmt_fetch = $conn_ajax->prepare($sql_fetch)) { 
        $stmt_fetch->bind_param("i", $rental_id);
        $stmt_fetch->execute();
        $result = $stmt_fetch->get_result();

        if ($result->num_rows === 0) {
            echo json_encode(['status' => 'error', 'message' => 'Booking ID not found']);
            exit;
        }

        $row = $result->fetch_assoc();
        $booking_data = $row; // Store all booking details
        $stored_otp = $row['otp'];
        $reg_no = $row['registration_no'];
        $customer_email = $row['email'];
        $stmt_fetch->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Query failed']);
        exit;
    }

    // 2. Validate OTP
    if (empty($stored_otp) || $stored_otp != $entered_otp) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid verification code']);
        exit;
    }

    // 3. Transaction to update status
    $conn_ajax->begin_transaction();
    $success = true;

    // Update rented status and set received_date
    $sql_rented_update = "UPDATE rented SET remarks = 'Returned (OTP Verified)', otp = NULL, received_date = ? WHERE rental_id = ?";
    if ($stmt_rented = $conn_ajax->prepare($sql_rented_update)) {
        $stmt_rented->bind_param("si", $received_date, $rental_id);
        if (!$stmt_rented->execute()) $success = false;
        $stmt_rented->close();
    } else {
        $success = false;
    }

    // Free the vehicle status
    if ($success) {
        $sql_cars_update = "UPDATE vehicals SET stat = 'available' WHERE registration_no = ?";
        if ($stmt_cars = $conn_ajax->prepare($sql_cars_update)) {
            $stmt_cars->bind_param("s", $reg_no);
            if (!$stmt_cars->execute()) $success = false;
            $stmt_cars->close();
        } else {
            $success = false;
        }
    }

    if ($success) {
        $conn_ajax->commit();
        
        // --- SEND RETURN INVOICE EMAIL ---
        $booking_data['received_date'] = $received_date; // Add the actual received time to the data array
        sendReturnInvoiceEmail($customer_email, $booking_data, $admin_email, $admin_name, $smtp_host, $smtp_username, $smtp_password);
        // ---------------------------------

        echo json_encode(['status' => 'success', 'message' => 'Vehicle returned successfully']);
    } else {
        $conn_ajax->rollback();
        echo json_encode(['status' => 'error', 'message' => 'Transaction failed']);
    }
    $conn_ajax->close();
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>AdminHub - Ongoing Bookings</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<style>
/* --- 🎨 Color Palette and Variables (LIGHT THEME) --- */
:root {
    --background: linear-gradient(to right, #b5b5b5 0%, #c7c7c7 40%, #d8d8d8 70%, #e8e8e8 100%);
    --main-color: #fe5b3d;
    --second-color: #ffac38;
    --text-color: #222222; 
    --text-secondary: rgba(34, 34, 34, 0.8);
    --text-muted: rgba(34, 34, 34, 0.6);
    --gradient-primary: linear-gradient(to right, #8a8a8a 0%, #9e9e9e 40%, #afafaf 70%, #c0c0c0 100%);
    
    /* MODIFIED: PRIMARY GRADIENT (main-color to second-color) */
    --gradient-accent: linear-gradient(135deg, var(--main-color) 0%, var(--second-color) 100%);
    
    /* MODIFIED: DARKER GRADIENT FOR HOVER/ACTIVE STATE */
    --gradient-hover: linear-gradient(135deg, #e54c2d 0%, #e59930 100%); 
    
    --gradient-surface: linear-gradient(135deg, rgba(255,255,255,0.4) 0%, rgba(230,230,230,0.5) 100%);
    --border: rgba(0, 0, 0, 0.1);
    --shadow-ambient: rgba(0, 0, 0, 0.05);
    --shadow-key: rgba(0, 0, 0, 0.1);
    --blur-glass: blur(8px);
    --border-radius: clamp(12px, 2vw, 24px);
    --border-radius-small: 8px;
    --transition-smooth: cubic-bezier(0.4, 0, 0.2, 1);
    --transition-duration: 0.4s;
    
    /* Layout variables */
    --sidebar-width: 250px;
    --sidebar-collapsed-width: 70px;
    --sidebar-bg: #2d2d2d; 
    --table-bg-odd: rgba(255, 255, 255, 0.9);
    --table-bg-even: rgba(255, 255, 255, 0.7);
    --table-bg-hover: rgba(255, 255, 255, 0.5);
    --remarks-bg: rgba(255, 255, 255, 0.8);
}

/* --- 🌙 Dark Theme Variables --- */
body.dark-theme {
    --background: linear-gradient(to right, #1a1a1a 0%, #202020 40%, #292929 70%, #303030 100%);
    --text-color: #e8e8e8;
    --text-secondary: rgba(232, 232, 232, 0.8);
    --text-muted: rgba(232, 232, 232, 0.6);
    --gradient-primary: linear-gradient(to right, #444444 0%, #555555 40%, #666666 70%, #777777 100%);
    --gradient-surface: linear-gradient(135deg, rgba(40, 40, 40, 0.6) 0%, rgba(55, 55, 55, 0.7) 100%);
    --border: rgba(255, 255, 255, 0.1);
    --shadow-ambient: rgba(0, 0, 0, 0.3);
    --shadow-key: rgba(0, 0, 0, 0.5);
    --sidebar-bg: #1f1f1f;
    --table-bg-odd: rgba(50, 50, 50, 0.9);
    --table-bg-even: rgba(40, 40, 40, 0.7);
    --table-bg-hover: rgba(50, 50, 50, 0.9);
    --remarks-bg: rgba(50, 50, 50, 0.8);
}

/* --- Base Styles --- */
body {
    margin: 0; padding: 0; box-sizing: border-box;
    background: var(--background); 
    font-family: 'Inter', sans-serif;
    overflow-x: hidden;
    color: var(--text-color);
    transition: background var(--transition-duration) ease, color var(--transition-duration) ease;
}
a { text-decoration: none; color: inherit; }

/* --- Sidebar Styles --- */
#sidebar {
    height: 100vh; width: var(--sidebar-width); position: fixed; left: 0; top: 0;
    background: var(--sidebar-bg); padding: 20px 0; box-shadow: 2px 0 15px var(--shadow-key);
    transition: width var(--transition-duration) var(--transition-smooth); z-index: 1000;
    display: flex; flex-direction: column;
}
#sidebar.collapsed { width: var(--sidebar-collapsed-width); }

#sidebar a.brand {
    display: flex; align-items: center; justify-content: flex-start; padding: 18px 25px;
    color: white; font-size: 24px; font-weight: 700; overflow: hidden; cursor: pointer; 
}
#sidebar a.brand img {
    height: 35px; margin-right: 12px; filter: drop-shadow(0 0 5px rgba(254, 91, 61, 0.5)); 
    transition: margin-right var(--transition-duration) var(--transition-smooth), opacity var(--transition-duration) var(--transition-smooth);
}
#sidebar a.brand .text { opacity: 1; transition: opacity var(--transition-duration) var(--transition-smooth); display: block; }

#sidebar.collapsed a.brand { justify-content: center; padding: 18px 0; }
#sidebar.collapsed a.brand img { margin-right: 0; }
#sidebar.collapsed a.brand .text { opacity: 0; display: none; }
#sidebarToggle { display: none; }

.sidebar-menu-section { padding: 0 15px; margin-top: 20px; }
.sidebar-menu-title {
    color: #888; font-size: 0.75rem; font-weight: 600; text-transform: uppercase;
    padding: 10px 10px 5px 10px; letter-spacing: 0.5px; white-space: nowrap;
    opacity: 1; transition: opacity 0.2s ease-out; 
}
#sidebar.collapsed .sidebar-menu-title { opacity: 0; height: 0; padding: 0; margin-top: 0; overflow: hidden; }

.side-menu { list-style: none; padding: 0; margin: 0; }
.side-menu.system-menu { margin-top: auto; padding-bottom: 10px; }
.side-menu a {
    display: flex; align-items: center; padding: 12px 10px; margin: 4px 10px; 
    color: #b5b5b5; font-size: 1rem; font-weight: 500; border-radius: var(--border-radius-small);
    white-space: nowrap; transition: all var(--transition-duration) var(--transition-smooth); 
}
.side-menu a i { font-size: 20px; margin-right: 15px; min-width: 20px; text-align: center; }

/* Apply Gradient to Active/Hover Sidebar Links */
.side-menu li.active > a, 
.side-menu a:hover {
    background: var(--gradient-accent); /* Updated to use gradient variable */
    color: white;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.2); transform: none; 
}

#sidebar.collapsed .side-menu a .text { display: none; opacity: 0; pointer-events: none; }
#sidebar.collapsed .side-menu a { justify-content: center; padding: 12px 0; margin: 4px auto; width: 45px; overflow: hidden; }
#sidebar.collapsed .side-menu a i { margin-right: 0; }
#sidebar.collapsed .side-menu li.active > a { 
    background: var(--gradient-accent); /* Updated to use gradient variable */
    color: white; transform: none; 
}
#sidebar.collapsed .side-menu li.active > a i { color: white; }

/* --- Content & Main Styles --- */
#content {
    margin-left: var(--sidebar-width); min-height: 100vh; padding: 40px; box-sizing: border-box;
    width: calc(100vw - var(--sidebar-width));
    transition: margin-left var(--transition-duration) var(--transition-smooth), width var(--transition-duration) var(--transition-smooth);
    position: relative;
}
#content.expanded {
    margin-left: var(--sidebar-collapsed-width);
    width: calc(100vw - var(--sidebar-collapsed-width));
}

main {
    width: 100%; max-width: 1400px; margin: 0 auto; padding: 30px;
    background: var(--gradient-surface); backdrop-filter: var(--blur-glass);
    border: 1px solid var(--border); border-radius: var(--border-radius);
    box-shadow: 0 10px 30px var(--shadow-key);
    transition: background var(--transition-duration) ease, border var(--transition-duration) ease;
}

.top-controls {
    display: flex; justify-content: space-between; align-items: center;
    padding: 0 40px; margin-bottom: 25px; top: 0; z-index: 990;
    background: transparent;
}
.head-title h1 {
    font-size: 2rem; color: var(--text-color); font-weight: 800; margin: 0;
    letter-spacing: 1px; text-shadow: 0 1px 2px var(--shadow-ambient);
}
.action-buttons {
    display: flex;
    gap: 15px; 
    align-items: center;
}

/* Theme Toggle Button - Added */
#theme-toggle-btn {
    background: var(--gradient-surface);
    color: var(--text-color);
    border: 1px solid var(--border);
    border-radius: 50%;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 1.3rem;
    transition: all 0.3s ease;
    box-shadow: 0 2px 5px var(--shadow-ambient);
}

#theme-toggle-btn:hover {
    box-shadow: 0 4px 10px var(--shadow-key);
    transform: scale(1.05);
}

/* Top Logout Button - Updated to use gradient */
.logout-btn-top {
    padding: 8px 15px; 
    background: var(--gradient-accent); /* Updated to use gradient variable */
    color: white; 
    border-radius: 6px;
    font-weight: 600; 
    transition: background 0.3s, transform 0.2s, box-shadow 0.3s;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.4); 
    display: flex; 
    align-items: center;
    gap: 6px; font-size: 0.95rem;
}
.logout-btn-top:hover { 
    background: var(--gradient-hover); /* Updated to use hover gradient variable */
    transform: translateY(-1px); 
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.6);
}

/* --- Table Styles --- */
.data-table-section { width: 100%; }
.data-table-section h2 {
    font-size: 1.5rem; font-weight: 700; color: var(--text-color);
    margin-bottom: 20px; border-left: 4px solid var(--main-color); padding-left: 10px;
}
table {
    border-collapse: collapse; width: 100%; border-radius: var(--border-radius);
    overflow: hidden; box-shadow: var(--shadow-key);
}
th, td { border: none; padding: 15px 10px; text-align: left; vertical-align: middle; }
th {
    background: var(--gradient-primary); 
    color: var(--text-color); 
    font-size: 0.9rem;
    font-weight: 600; letter-spacing: 0.5px; text-transform: uppercase;
}
tbody tr:nth-child(even) td { background: var(--table-bg-even); }
tbody tr:nth-child(odd) td { background: var(--table-bg-odd); }
tbody tr:hover td { background-color: var(--table-bg-hover); cursor: default; }


/* --- Button Styles (All Buttons use the gradient) --- */
/* Button for View Receipt (btn-primary) */
.btn-primary {
    padding: 6px 12px; font-size: 0.85rem; cursor: pointer; border: none; border-radius: 6px;
    transition: background 0.3s, transform 0.2s, box-shadow 0.3s; 
    background: var(--gradient-accent); /* Updated to use primary gradient */
    color: #fff;
    font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.3);
}
.btn-primary:hover { 
    background: var(--gradient-hover); /* Updated to use hover gradient */
    transform: translateY(-2px); 
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.5);
}

/* Button for Receive (btn-action) - NOW ALMOST IDENTICAL TO btn-primary */
.btn-action {
    padding: 6px 12px; font-size: 0.85rem; cursor: pointer; border: none; border-radius: 6px;
    transition: background 0.3s, transform 0.2s, box-shadow 0.3s; 
    background: var(--gradient-accent); /* Updated to use primary gradient */
    color: #fff; /* Changed color to white for gradient visibility */
    font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.3);
}
.btn-action:hover { 
    background: var(--gradient-hover); /* Updated to use hover gradient */
    transform: translateY(-2px); 
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.5);
}

/* --- ⚙️ Loading Overlay Styles --- */
#loading-overlay {
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0, 0, 0, 0.7); /* Dark semi-transparent background */
    z-index: 2000; /* Ensure it's above all other content */
    display: flex;
    justify-content: center;
    align-items: center;
    backdrop-filter: blur(5px);
    transition: opacity 0.3s ease;
}

.loader-container {
    background: var(--table-bg-odd); /* Use a dynamic background for theme compatibility */
    padding: 30px 40px;
    border-radius: var(--border-radius);
    display: flex;
    flex-direction: column;
    align-items: center;
    box-shadow: 0 10px 30px var(--shadow-key);
}

.spinner {
    border: 5px solid var(--border);
    border-top: 5px solid var(--main-color); /* Primary color for the spinning part */
    border-radius: 50%;
    width: 50px;
    height: 50px;
    animation: spin 1s linear infinite;
    margin-bottom: 15px;
}

.loading-text {
    color: var(--text-color);
    font-size: 1.1rem;
    font-weight: 600;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Media Queries */
@media (max-width: 1024px) {
    #content { padding: 20px; } main { padding: 20px; } .top-controls { padding: 0 20px; }
}
@media (max-width: 768px) {
    #sidebar { width: var(--sidebar-collapsed-width); }
    #content { margin-left: var(--sidebar-collapsed-width); width: calc(100vw - var(--sidebar-collapsed-width)); padding: 10px; }
    #content.expanded { margin-left: var(--sidebar-width); width: calc(100vw - var(--sidebar-width)); }
    .head-title h1 { font-size: 1.5rem; }
    th, td { padding: 10px 8px; font-size: 0.9rem; }
    .top-controls { justify-content: space-between; gap: 0; }
    .logout-btn-top { 
        display: flex;
        padding: 8px;
        font-size: 0; 
        width: 40px;
        height: 40px;
        justify-content: center;
        align-items: center;
    }
    .logout-btn-top i {
        margin: 0;
        font-size: 1.2rem;
    }
}
</style>
</head>
<body id="body-main">

<section id="sidebar" class="collapsed">
    <a href="admin.php" class="brand" id="brandToggle">
        <img src="img/jeep.png" alt="Jeep Logo" />
        <span class="text">Car Admin</span>
    </a>

    <div class="sidebar-menu-section">
        <h3 class="sidebar-menu-title">Core Management</h3>
        <ul class="side-menu">
            <li class="<?= isActive('admin.php', $currentPage, $rental_id) ?>"><a href="admin.php"><i class='bx bxs-dashboard'></i><span class="text">Dashboard</span></a></li>
            <li class="<?= isActive('ongoing_bookings.php', $currentPage, $rental_id) ?>"><a href="ongoing_bookings.php"><i class='bx bx-time-five'></i><span class="text">Ongoing Bookings</span></a></li>
            <li class="<?= isActive('allbookings.php', $currentPage, $rental_id) ?>"><a href="allbookings.php"><i class='bx bx-list-ul'></i><span class="text">All Bookings</span></a></li>
        </ul>
    </div>

    <div class="sidebar-menu-section">
        <h3 class="sidebar-menu-title">Vehicle Control</h3>
        <ul class="side-menu">
            <li class="<?= isActive('add_veh.php', $currentPage, $rental_id) ?>"><a href="add_veh.php"><i class='bx bx-plus-circle'></i><span class="text">Add Vehicle</span></a></li>
            <li class="<?= isActive('remove_veh.php', $currentPage, $rental_id) ?>"><a href="remove_veh.php"><i class='bx bx-trash'></i><span class="text">Remove Vehicle</span></a></li>
            <li class="<?= isActive('updatevehicle.php', $currentPage, $rental_id) ?>"><a href="updatevehicle.php"><i class='bx bx-refresh'></i><span class="text">Update Vehicle</span></a></li>
        </ul>
    </div>
    
    <div class="sidebar-menu-section system-menu">
        <h3 class="sidebar-menu-title">Reporting & Tools</h3>
        <ul class="side-menu">
            <li class="<?= isActive('query.php', $currentPage, $rental_id) ?>"><a href="query.php"><i class='bx bx-question-mark'></i><span class="text">Customer Queries</span></a></li>
             
            <li class="<?= isActive('gps.php', $currentPage, $rental_id) ?>"><a href="gps.php"><i class='bx bx-map'></i><span class="text">GPS Tracking</span></a></li>
        </ul>
        <ul class="side-menu">
            <li class="<?= isActive('setting.php', $currentPage, $rental_id) ?>"><a href="setting.php"><i class='bx bx-cog'></i><span class="text">Settings</span></a></li>
           
        </ul>
    </div>
</section>

<section id="content" class="expanded">
    <div class="top-controls">
        <button id="sidebarToggle" aria-label="Toggle Sidebar"><i class="bx bx-menu"></i></button> 
        <div class="head-title"><h1>Ongoing Bookings</h1></div>
        <div class="action-buttons">
            <button id="theme-toggle-btn" aria-label="Toggle Dark/Light Theme">
                <i class='bx bxs-sun' id="theme-icon"></i>
            </button>
            <a href="logout.php" class="logout-btn-top">
                <i class='bx bx-log-out'></i>
                Logout
            </a>
        </div>
    </div>

    <main>
        <div class="data-table-section">
           
            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Car Reg No</th>
                        <th>Customer Email</th>
                        <th>Pickup Date</th>
                        <th>Return Date</th>
                        <th>Total Price</th>
                        <th>Receipt</th>
                        <th>Action</th> 
                    </tr>
                </thead>
                <tbody>
                <?php
                    // Separate connection for display
                    $conn_display = mysqli_connect($host, $username, $password, $database);

                    if (!$conn_display) {
                        echo '<tr><td colspan="8" style="color:red; text-align:center;">Database connection failed.</td></tr>';
                    } else {
                        // Fetch bookings
                       $sql = "SELECT rental_id, registration_no, email, pickupdate, returndate, price, remarks 
        FROM rented 
        WHERE 
            (received_date IS NULL OR received_date = '0000-00-00 00:00:00') 
            AND (cancel_date IS NULL OR cancel_date = '0000-00-00 00:00:00')
            AND (
                remarks IS NULL 
                OR (
                    remarks NOT LIKE '%cancled%' 
                    AND remarks NOT LIKE '%Cancelled%' 
                    AND remarks NOT LIKE '%Returned%'
                )
            )
        ORDER BY rental_id DESC";
                        $result = $conn_display->query($sql);

                        if ($result && $result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                $rental_id = htmlspecialchars($row["rental_id"]);
                                echo '<tr id="row-'.$rental_id.'">';
                                echo '<td>' . $rental_id . '</td>';
                                echo '<td>' . htmlspecialchars($row["registration_no"]) . '</td>';
                                echo '<td>' . htmlspecialchars($row["email"]) . '</td>';
                                echo '<td>' . htmlspecialchars($row["pickupdate"]) . '</td>';
                                echo '<td>' . htmlspecialchars($row["returndate"]) . '</td>';
                                echo '<td>₹' . htmlspecialchars(number_format($row["price"], 2)) . '</td>';
                                echo '<td>
                                                <a href="recipt.php?rental_id=' . $rental_id . '" 
                                                    class="btn-primary">
                                                     <i class=\'bx bx-receipt\' style="margin-right: 5px;"></i> View Receipt
                                                </a>
                                           </td>';
                                echo '<td><button class="btn-action" onclick="adminReceiveVehicle(\'' . $rental_id . '\')"><i class="bx bx-check-circle"></i> Receive</button></td>';
                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="8" style="text-align: center; padding: 25px; color: var(--text-muted);">No active bookings currently requiring return.</td></tr>';
                        }
                        $conn_display->close();
                    }
                ?>
                </tbody>
            </table>
        </div>
    </main>
</section>

<div id="loading-overlay" style="display: none;">
    <div class="loader-container">
        <div class="spinner"></div>
        <p class="loading-text">Processing Return...</p>
    </div>
</div>
<script>
const brandToggleBtn = document.getElementById('brandToggle'); 
const sidebar = document.getElementById('sidebar');
const content = document.getElementById('content');
const body = document.getElementById('body-main'); // Added ID to body
const themeToggleBtn = document.getElementById('theme-toggle-btn');
const themeIcon = document.getElementById('theme-icon');

/* --- Sidebar Toggle Logic (From admin.php) --- */
function toggleSidebar(e) {
    const isOnDashboard = window.location.pathname.endsWith('admin.php') && !new URLSearchParams(window.location.search).has('rental_id');
    
    if (e.target.tagName === 'A' || e.target.closest('a.brand') || isOnDashboard) {
           e.preventDefault(); 
    } else {
        return; 
    }

    const isCollapsed = sidebar.classList.toggle('collapsed');
    content.classList.toggle('expanded', isCollapsed);
    localStorage.setItem('sidebarCollapsed', isCollapsed);
}

/* --- Theme Toggle Logic (From admin.php) --- */
function applyTheme(theme) {
    if (theme === 'dark') {
        body.classList.add('dark-theme');
        themeIcon.classList.remove('bxs-sun');
        themeIcon.classList.add('bxs-moon');
        localStorage.setItem('theme', 'dark');
    } else {
        body.classList.remove('dark-theme');
        themeIcon.classList.remove('bxs-moon');
        themeIcon.classList.add('bxs-sun');
        localStorage.setItem('theme', 'light');
    }
}

function toggleTheme() {
    const currentTheme = body.classList.contains('dark-theme') ? 'dark' : 'light';
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    applyTheme(newTheme);
}

document.addEventListener('DOMContentLoaded', () => {
    /* 1. Sidebar Setup */
    if (window.innerWidth < 768) {
        sidebar.classList.add('collapsed');
        content.classList.add('expanded');
    } else {
        const storedState = localStorage.getItem('sidebarCollapsed');
        if (storedState === 'true') {
            sidebar.classList.add('collapsed');
            content.classList.add('expanded');
        } else {
            sidebar.classList.remove('collapsed');
            content.classList.remove('expanded');
        }
    }

    brandToggleBtn.addEventListener('click', toggleSidebar);

    /* 2. Theme Setup */
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        applyTheme(savedTheme);
    } else {
        applyTheme('light'); 
    }

    themeToggleBtn.addEventListener('click', toggleTheme);
});


// Page Specific Functions (Modified)
function receipt(rental_id) {
    window.location.href = 'admin.php?rental_id=' + encodeURIComponent(rental_id); // Changed to admin.php for receipt view consistency
}

function adminReceiveVehicle(rental_id) {
    if(!confirm("Start return process? The customer must provide the OTP.")) return;
    let enteredOTP = prompt("Enter 6-digit verification code:");
    if(enteredOTP != null && enteredOTP !== "") {
        verifyOTP(rental_id, enteredOTP);
    }
}

function verifyOTP(rental_id, otp) {
    // Show the loading overlay
    $('#loading-overlay').fadeIn(300); // Fades in smoothly

    $.ajax({
        url: 'ongoing_bookings.php',
        type: 'POST',
        data: { rental_id: rental_id, otp: otp },
        dataType: 'json',
        success: function(response) {
            // Hide the loading overlay on success
            $('#loading-overlay').fadeOut(300, function() {
                if(response.status === 'success') {
                    alert("✅ Success! Vehicle returned. Invoice sent to customer email.");
                    $('#row-' + rental_id).remove(); 
                    if ($('tbody tr').length === 0) {
                        $('tbody').html('<tr><td colspan="8" style="text-align: center; padding: 25px; color: var(--text-muted);">No active bookings.</td></tr>');
                    }
                } else {
                    alert("❌ Verification Failed: " + response.message);
                }
            });
        },
        error: function(xhr, status, error) {
            // Hide the loading overlay on error
            $('#loading-overlay').fadeOut(300, function() {
                alert("System error. Check console.");
                console.log(xhr.responseText);
            });
        }
    });
}
</script>
</body>
</html>