<?php
// --- 1. SESSION MANAGEMENT AND AUTHENTICATION CHECK ---
session_start();

// --- CRITICAL SECURITY CHANGE: EMBEDDED CONFIGURATION ---
// Variables that were previously in config.php are now defined here.
// IMPORTANT: Replace these placeholder values with your ACTUAL credentials.

// --- Database Credentials ---
$host = "localhost"; 
$username = "root"; 
$password = ""; // Your MySQL password
$database = "rental"; // Your database name

// --- Email Credentials (PHPMailer) ---
// IMPORTANT: For Gmail, $smtp_password MUST be an App Password, not your account password.
// Make sure you have included the PHPMailer files in a 'phpmailer' directory.
$smtp_host = 'smtp.gmail.com'; 
$smtp_username = 'anshkayasth1007@gmail.com'; // Your SMTP Username (usually your email)
$smtp_password = 'pyokbzpxopaebqfz'; // Your SMTP App Password or actual password
$admin_email = 'anshkayasth1007@gmail.com'; // Admin Sender Email
$admin_name = "Cars4Rent Support Team"; // Admin Sender Name

// Centralized Redirect Logic
if (!isset($_SESSION['admin_email']) && !isset($_COOKIE['admin_login_email'])) {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['admin_email']) && isset($_COOKIE['admin_login_email'])) {
    $_SESSION['admin_email'] = $_COOKIE['admin_login_email'];
}

$logged_in_admin_email = $_SESSION['admin_email'];
$rental_id = isset($_GET['rental_id']) ? intval($_GET['rental_id']) : 0;
$currentPage = basename($_SERVER['PHP_SELF']);

// --- Configuration for PHPMailer ---
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Assuming these files are correctly located relative to this script:
require 'phpmailer/src/Exception.php'; 
require 'phpmailer/src/PHPMailer.php';
require 'phpmailer/src/SMTP.php';

// Helper function for Sidebar Active State
function isActive($filename, $currentPage, $rental_id) {
    if ($filename === 'admin.php' && $rental_id == 0 && $currentPage === $filename) {
        return 'active'; 
    }
    return $currentPage === $filename ? 'active' : '';
}

// --- BACKEND LOGIC: HANDLE AJAX REQUEST TO SEND REPLY AND MARK COMPLETE ---
if (isset($_POST['query_id_reply']) && isset($_POST['reply_content']) && isset($_POST['user_email']) && isset($_POST['original_user_query'])) {
    
    // Temporarily disable error reporting for clean JSON response
    error_reporting(0); 
    ini_set('display_errors', 0);

    header('Content-Type: application/json');

    $query_id = (int)$_POST['query_id_reply'];
    // Sanitize reply content for security
    $reply_content = htmlspecialchars($_POST['reply_content'], ENT_QUOTES, 'UTF-8');
    $user_email = filter_var($_POST['user_email'], FILTER_SANITIZE_EMAIL);
    $user_query = htmlspecialchars($_POST['original_user_query'], ENT_QUOTES, 'UTF-8');

    // 1. Initialize PHPMailer and configure SMTP
    $mail = new PHPMailer(true);

    try {
        // --- SMTP SETTINGS (USING EMBEDDED CONFIG VARIABLES) ---
        $mail->isSMTP(); 
        $mail->Host       = $smtp_host; // Loaded from embedded config
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp_username; // Loaded from embedded config
        $mail->Password   = $smtp_password; // Loaded from embedded config
        
        // --- Recommended Secure Configuration (SSL on port 465) ---
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Use 'ssl'
        $mail->Port       = 465; // Use port 465 for SMTPS

        // Recipients
        $mail->setFrom($admin_email, $admin_name);
        $mail->addAddress($user_email); 

        // Content
        $mail->isHTML(false); 
        $mail->Subject = "Official Response to Your Inquiry (Query ID: $query_id) - Cars4Rent";
        
        // Formal, structured email body
        $body = "Dear Valued Customer,\n\n" .
                "Thank you for contacting the $admin_name regarding your recent inquiry (Query ID: $query_id).\n\n" .
                "---------------------------------------------------\n" .
                "Your Original Query:\n" .
                "\"$user_query\"\n" . 
                "---------------------------------------------------\n\n" .
                "Our Official Response:\n" .
                "$reply_content\n\n" . 
                "We hope this provides a clear answer to your question. Your query has now been marked as resolved in our system.\n\n" .
                "Please do not hesitate to reply to this email if you require any further assistance.\n\n" .
                "Sincerely,\n" .
                "$admin_name\n" .
                "Website: [Your Website URL Here]"; 

        $mail->Body = $body;

        $mail->send();
        $email_sent = true;

    } catch (Exception $e) {
        error_log("Mailer Error: {$mail->ErrorInfo}"); 
        echo json_encode(['status' => 'error', 'message' => "Email failed to send. Mailer Error: {$mail->ErrorInfo}."]);
        error_reporting(E_ALL); 
        ini_set('display_errors', 1);
        exit;
    }

    // 2. Database Configuration (Using embedded config variables)
    $conn = new mysqli($host, $username, $password, $database);

    if ($conn->connect_error) {
        echo json_encode(['status' => 'warning', 'message' => 'Email sent successfully, but database connection failed. Query status NOT updated.']);
        error_reporting(E_ALL); ini_set('display_errors', 1); exit;
    }

    // 3. Update the 'contactus' table: Set stat to 'complete'
    $sql_update = "UPDATE contactus SET stat = 'complete' WHERE contactusid = ?";
    
    if ($stmt = $conn->prepare($sql_update)) {
        $stmt->bind_param("i", $query_id);
        
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Reply sent successfully and Query marked as complete.']);
        } else {
            $error_message = $conn->error;
            echo json_encode(['status' => 'error', 'message' => 'Email sent successfully, but failed to update query status. Database Error: ' . $error_message]);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Email sent successfully, but database query preparation failed.']);
    }

    $conn->close();
    error_reporting(E_ALL); 
    ini_set('display_errors', 1);
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>AdminHub - Customer Queries</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<style>
/* --- 🎨 Color Palette and Variables (LIGHT THEME - Unified with admin.php) --- */
:root {
    --background: linear-gradient(to right, #b5b5b5 0%, #c7c7c7 40%, #d8d8d8 70%, #e8e8e8 100%);
    --main-color: #fe5b3d;
    --second-color: #ffac38;
    --text-color: #222222; 
    --text-secondary: rgba(34, 34, 34, 0.8);
    --text-muted: rgba(34, 34, 34, 0.6);
    --gradient-primary: linear-gradient(to right, #8a8a8a 0%, #9e9e9e 40%, #afafaf 70%, #c0c0c0 100%);
    
    /* MODIFIED: PRIMARY GRADIENT (matching admin.php) */
    --gradient-accent: linear-gradient(135deg, var(--main-color) 0%, var(--second-color) 100%);
    
    /* ADDED: Hover Gradient (matching admin.php) */
    --gradient-hover: linear-gradient(135deg, #e54c2d 0%, #e59930 100%); 
    
    --gradient-surface: linear-gradient(135deg, rgba(255,255,255,0.4) 0%, rgba(230,230,230,0.5) 100%);
    --border: rgba(0, 0, 0, 0.1);
    --shadow-key: rgba(0, 0, 0, 0.1);
    --blur-glass: blur(8px);
    --border-radius: clamp(12px, 2vw, 24px);
    --border-radius-small: 8px;
    --transition-smooth: cubic-bezier(0.4, 0, 0.2, 1);
    --transition-duration: 0.4s;
    --sidebar-width: 250px;
    --sidebar-collapsed-width: 70px;
    --sidebar-bg: #2d2d2d; 
    --table-bg-odd: rgba(255, 255, 255, 0.9);
    --table-bg-even: rgba(255, 255, 255, 0.7);
    --table-bg-hover: rgba(255, 255, 255, 0.5);
    --alert-success-bg: #e6ffe6;
    --alert-success-color: #008000;
    --alert-error-bg: #ffe6e6;
    --alert-error-color: #cc0000;
    --alert-info-bg: #e6f7ff;
    --alert-info-color: #0052cc;
}

/* --- 🌙 Dark Theme Variables (Unified with admin.php) --- */
body.dark-theme {
    --background: linear-gradient(to right, #1a1a1a 0%, #202020 40%, #292929 70%, #303030 100%);
    --text-color: #e8e8e8;
    --text-secondary: rgba(232, 232, 232, 0.8);
    --text-muted: rgba(232, 232, 232, 0.6);
    --gradient-primary: linear-gradient(to right, #444444 0%, #555555 40%, #666666 70%, #777777 100%);
    --gradient-surface: linear-gradient(135deg, rgba(40, 40, 40, 0.6) 0%, rgba(55, 55, 55, 0.7) 100%);
    --border: rgba(255, 255, 255, 0.1);
    --shadow-key: rgba(0, 0, 0, 0.5);
    --sidebar-bg: #1f1f1f;
    --table-bg-odd: rgba(50, 50, 50, 0.9);
    --table-bg-even: rgba(40, 40, 40, 0.7);
    --table-bg-hover: rgba(50, 50, 50, 0.9);
    --alert-success-bg: #1f3f1f;
    --alert-success-color: #66ff66;
    --alert-error-bg: #3f1f1f;
    --alert-error-color: #ff6666;
    --alert-warning-bg: #3f3f1f;
    --alert-warning-color: #ffff66;
    --alert-info-bg: #1f2f3f;
    --alert-info-color: #66b2ff;
}

/* --- Base Styles --- */
body {
    margin: 0; padding: 0; box-sizing: border-box;
    background: var(--background); 
    font-family: 'Inter', sans-serif;
    overflow-x: hidden;
    color: var(--text-color);
    transition: background-color 0.3s, color 0.3s;
}
a { text-decoration: none; color: inherit; }

/* --- Sidebar Styles (Kept consistent with admin.php) --- */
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
.side-menu li.active > a, .side-menu a:hover {
    background: var(--gradient-accent); /* Used new variable */
    color: white;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.2); transform: none; 
}
#sidebar.collapsed .side-menu a .text { display: none; opacity: 0; pointer-events: none; }
#sidebar.collapsed .side-menu a { justify-content: center; padding: 12px 0; margin: 4px auto; width: 45px; overflow: hidden; }
#sidebar.collapsed .side-menu a i { margin-right: 0; }
#sidebar.collapsed .side-menu li.active > a { background: var(--gradient-accent); color: white; transform: none; }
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
    transition: background 0.3s, border-color 0.3s;
}

.top-controls {
    display: flex; justify-content: space-between; align-items: center;
    padding: 0 40px; margin-bottom: 25px;   top: 0; z-index: 990;
    background: transparent;
}
.head-title h1 {
    font-size: 2rem; color: var(--text-color); font-weight: 800; margin: 0;
    letter-spacing: 1px;
}

/* --- Theme Toggle Button Styling (Matching admin.php) --- */
.control-group {
    display: flex;
    align-items: center;
    gap: 15px; 
}

#theme-toggle-btn { /* Renamed ID to match admin.php */
    background: var(--gradient-surface); /* Updated style to match admin.php */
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
    line-height: 1;
    transition: all 0.3s;
    box-shadow: 0 2px 5px var(--shadow-key);
}
#theme-toggle-btn:hover {
    box-shadow: 0 4px 10px var(--shadow-key);
    transform: scale(1.05);
}

.logout-btn-top {
    padding: 8px 15px; 
    background: var(--gradient-accent); /* Used new variable */
    color: white; border-radius: 6px;
    font-weight: 600; transition: background 0.3s, transform 0.2s, box-shadow 0.3s;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.4); display: flex; align-items: center;
    gap: 6px; font-size: 0.95rem;
}
.logout-btn-top:hover { 
    background: var(--gradient-hover); /* Used new variable */
    transform: translateY(-1px); 
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.6); /* Updated shadow */
}

/* --- Table Styles --- */
.data-table-section { width: 100%; margin-bottom: 40px; }
.data-table-section h2 {
    font-size: 1.5rem; font-weight: 700; color: var(--text-color);
    margin-bottom: 20px; border-left: 4px solid var(--main-color); padding-left: 10px;
}
table {
    border-collapse: collapse; width: 100%; border-radius: var(--border-radius);
    overflow: hidden; box-shadow: 0 5px 15px var(--shadow-key);
}
th, td { border: none; padding: 15px 10px; text-align: left; vertical-align: middle; }
th {
    background: var(--gradient-primary); color: white; font-size: 0.9rem;
    font-weight: 600; letter-spacing: 0.5px; text-transform: uppercase;
}
tbody tr:nth-child(even) td { background: var(--table-bg-even); }
tbody tr:nth-child(odd) td { background: var(--table-bg-odd); }
tbody tr:hover td { background-color: var(--table-bg-hover); cursor: default; }

/* Specific column width for Query text */
td:nth-child(4) { max-width: 300px; word-wrap: break-word; white-space: normal; }

/* --- Button Styles --- */
.btn-primary {
    padding: 8px 15px; font-size: 0.85rem; cursor: pointer; border: none; border-radius: 6px;
    transition: background 0.3s, transform 0.2s, box-shadow 0.3s;
    background: var(--gradient-accent); /* Used new variable */
    color: #fff; font-weight: 600;
    box-shadow: 0 4px 15px rgba(254, 91, 61, 0.3); text-decoration: none;
    display: inline-block; text-align: center;
}
.btn-primary:hover {
    background: var(--gradient-hover); /* Used new variable */
    box-shadow: 0 6px 20px rgba(254, 91, 61, 0.5); /* Updated shadow */
    transform: translateY(-2px);
}

/* --- MODAL STYLES (Theme Adapted) --- */
.modal { 
    display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; 
    overflow: auto; background-color: rgba(0,0,0,0.6); backdrop-filter: blur(4px);
}
.modal-content { 
    background: var(--table-bg-odd); margin: 10% auto; padding: 30px; 
    border: 1px solid var(--border); width: 80%; max-width: 600px; 
    border-radius: var(--border-radius); box-shadow: 0 15px 40px var(--shadow-key);
    border-top: 5px solid var(--main-color);
}
.modal-content h2 { 
    margin-bottom: 20px; color: var(--text-color); font-size: 1.5rem; font-weight: 700;
}
.close { color: var(--text-muted); float: right; font-size: 28px; font-weight: bold; transition: 0.3s; }
.close:hover, .close:focus { color: var(--main-color); text-decoration: none; cursor: pointer; }
.query-box { 
    background: var(--table-bg-even); padding: 15px; margin-bottom: 20px; border-radius: 8px; 
    font-style: italic; color: var(--text-secondary); border-left: 4px solid var(--second-color);
}
textarea { 
    width: 100%; padding: 12px; margin-bottom: 15px; border: 1px solid var(--border); 
    border-radius: 8px; resize: vertical; min-height: 150px; background: var(--table-bg-odd);
    font-family: inherit; font-size: 1rem; outline: none; color: var(--text-color);
}
textarea:focus { border-color: var(--main-color); }
label { font-weight: 600; color: var(--text-color); margin-bottom: 5px; display: block; }

/* Alert Box Styles */
.alert-box {
    position: fixed; top: 20px; right: 20px; padding: 15px 25px; 
    border-radius: 8px; z-index: 1100; font-weight: 600; box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    display: none;
}
.alert-success { background-color: var(--alert-success-bg); color: var(--alert-success-color); border: 1px solid var(--alert-success-color); }
.alert-error { background-color: var(--alert-error-bg); color: var(--alert-error-color); border: 1px solid var(--alert-error-color); }
.alert-warning { background-color: var(--alert-warning-bg); color: var(--alert-warning-color); border: 1px solid var(--alert-warning-color); }
.alert-info { background-color: var(--alert-info-bg); color: var(--alert-info-color); border: 1px solid var(--alert-info-color); }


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
    .top-controls { justify-content: space-between; gap: 10px; padding: 15px 10px; }
    #sidebarToggleBtn { display: block !important; } 
    .logout-btn-top { display: none; }
    .control-group { gap: 10px; }
}
/* Ensure the toggle button is shown on mobile and hidden on desktop */
#sidebarToggleBtn { display: none; } 
@media (max-width: 768px) {
    #sidebarToggleBtn { display: block; }
}
</style>
</head>
<body>
    
<div id="alertBox" class="alert-box" role="alert"></div>

<section id="sidebar" class="collapsed">
    <a href="admin.php" class="brand" id="brandLink">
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
        <button id="sidebarToggleBtn" aria-label="Toggle Sidebar"><i class="bx bx-menu"></i></button> 
        
        <div class="head-title"><h1>Customer Queries</h1></div>
        
        <div class="control-group">
            <button id="theme-toggle-btn" aria-label="Toggle Dark/Light Theme">
                <i class='bx bx-sun' id="theme-icon"></i> </button>
            
            <a href="logout.php" class="logout-btn-top">
                <i class='bx bx-log-out'></i>
                Logout
            </a>
        </div>
    </div>

    <main>
        <div class="data-table-section">
            <h2>Pending Queries</h2>
            <table>
                <thead>
                    <tr>
                        <th>Query ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Query</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="pendingQueriesBody">
                    <?php
                    // Database Configuration (Using embedded config variables)
                    $conn = mysqli_connect($host, $username, $password, $database);

                    if (!$conn) {
                        die("<tr><td colspan='5'>Connection failed: " . mysqli_connect_error() . "</td></tr>");
                    }
                    
                    $sql_pending = "SELECT * FROM contactus WHERE stat = 'pending' ORDER BY contactusid DESC";
                    $result_pending = $conn->query($sql_pending);

                    if ($result_pending && $result_pending->num_rows > 0) {
                        while ($row = $result_pending->fetch_assoc()) {
                            $query_id = htmlspecialchars($row["contactusid"]);
                            $user_email = htmlspecialchars($row["email"]);
                            // Escape query text for use inside Javascript string in onclick
                            $user_query_js = str_replace(["\\", "'"], ["\\\\", "\\'"], htmlspecialchars($row["query"], ENT_QUOTES)); 
                            
                            echo '<tr id="row-' . $query_id . '">';
                            echo '<td>' . $query_id . '</td>';
                            echo '<td>' . htmlspecialchars($row["name"]) . '</td>';
                            echo '<td>' . $user_email . '</td>';
                            echo '<td>' . htmlspecialchars($row["query"]) . '</td>';
                            // Pass the JS escaped query text to the function
                            echo '<td><button class="btn-primary" onclick="openReplyModal(\'' . $query_id . '\', \'' . $user_email . '\', \'' . $user_query_js . '\')">Reply & Complete</button></td>'; 
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr id="noPendingQueries"><td colspan="5" style="text-align: center; color: var(--text-muted); padding: 20px;">No pending queries found.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <div class="data-table-section">
            <h2>Completed Queries</h2>
            <table>
                <thead>
                    <tr>
                        <th>Query ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Query</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="completedQueriesBody">
                    <?php
                    // Use the existing connection if it hasn't been closed
                    $sql_complete = "SELECT * FROM contactus WHERE stat = 'complete' ORDER BY contactusid DESC";
                    $result_complete = $conn->query($sql_complete);

                    if ($result_complete && $result_complete->num_rows > 0) {
                        while ($row = $result_complete->fetch_assoc()) {
                            $query_id = htmlspecialchars($row["contactusid"]);
                            echo '<tr class="completed-row">';
                            echo '<td>' . $query_id . '</td>';
                            echo '<td>' . htmlspecialchars($row["name"]) . '</td>';
                            echo '<td>' . htmlspecialchars($row["email"]) . '</td>';
                            echo '<td>' . htmlspecialchars($row["query"]) . '</td>';
                            echo '<td><span style="color: #2ecc71; font-weight: bold;">' . ucfirst(htmlspecialchars($row["stat"])) . '</span></td>'; 
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr><td colspan="5" style="text-align: center; color: var(--text-muted); padding: 20px;">No completed queries found.</td></tr>';
                    }
                    $conn->close(); 
                    ?>
                </tbody>
            </table>
        </div>
    </main>
</section>

<div id="replyModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeReplyModal()">&times;</span>
        <h2>Reply to Query <span id="modal-query-id"></span></h2>
        
        <p>User Email: <strong id="modal-user-email" style="color: var(--main-color);"></strong></p>
        <p>Original Query:</p>
        <div id="modal-user-query" class="query-box"></div>
        
        <form id="replyForm">
            <input type="hidden" id="reply-query-id" name="query_id_reply">
            <input type="hidden" id="reply-user-email" name="user_email">
            <input type="hidden" id="original-user-query" name="original_user_query"> 
            
            <label for="reply_content">Your Formal Reply (emailed to user):</label>
            <textarea id="reply_content" name="reply_content" required placeholder="Type your response here..."></textarea>
            
            <button type="submit" class="btn-primary" id="sendReplyBtn" style="width: 100%; font-size: 1rem;">Send Reply & Mark Complete</button>
        </form>
    </div>
</div>

<script>
// --- GLOBAL UTILITIES ---
function showAlert(message, type = 'success') {
    const alertBox = $('#alertBox');
    alertBox.removeClass().addClass('alert-box alert-' + type).text(message).fadeIn(300);
    
    // Only hide automatically if it's NOT a processing/info message
    if(type !== 'info') {
        setTimeout(() => {
            alertBox.fadeOut(500);
        }, 5000);
    }
}

// --- SIDEBAR TOGGLE LOGIC ---
const brandLink = document.getElementById('brandLink'); 
const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
const sidebar = document.getElementById('sidebar');
const content = document.getElementById('content');

function toggleSidebar() {
    const isCollapsed = sidebar.classList.toggle('collapsed');
    content.classList.toggle('expanded', isCollapsed);
    localStorage.setItem('sidebarCollapsed', isCollapsed);
}

// --- THEME TOGGLE LOGIC (Updated to match admin.php IDs) ---
const themeToggleBtn = document.getElementById('theme-toggle-btn'); // Updated ID
const themeIcon = document.getElementById('theme-icon'); // Updated ID

function applyTheme(isDark) {
    if (isDark) {
        document.body.classList.add('dark-theme');
        themeIcon.className = 'bx bxs-moon'; // Solid moon icon
    } else {
        document.body.classList.remove('dark-theme');
        themeIcon.className = 'bx bxs-sun'; // Solid sun icon
    }
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
}

themeToggleBtn.addEventListener('click', () => {
    const isDark = document.body.classList.contains('dark-theme');
    applyTheme(!isDark);
});

document.addEventListener('DOMContentLoaded', () => {
    // 1. Apply saved theme preference
    const savedTheme = localStorage.getItem('theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    
    // Default to light unless saved as dark or system prefers dark
    let initialTheme = (savedTheme === 'dark' || (savedTheme === null && prefersDark));
    applyTheme(initialTheme);

    // 2. Initialize Sidebar state
    if (window.innerWidth < 768) {
        // Always collapsed on mobile
        sidebar.classList.add('collapsed');
        content.classList.add('expanded');
    } else {
        const storedState = localStorage.getItem('sidebarCollapsed');
        if (storedState === 'true') {
            sidebar.classList.add('collapsed');
            content.classList.add('expanded');
        } else {
            // Initial state based on desktop default (expanded)
            sidebar.classList.remove('collapsed');
            content.classList.remove('expanded');
        }
    }
    
    // 3. Attach Sidebar toggle event listeners
    brandLink.addEventListener('click', (e) => {
        // Toggle when clicking the brand/logo area
        if (window.innerWidth >= 768) { // Only allow click toggle on desktop
            e.preventDefault();
            toggleSidebar();
        }
    });
    sidebarToggleBtn.addEventListener('click', toggleSidebar); // Mobile toggle button
});


// --- MODAL FUNCTIONS ---
const replyModal = document.getElementById('replyModal');
const replyForm = document.getElementById('replyForm');
const sendReplyBtn = document.getElementById('sendReplyBtn');

function openReplyModal(queryId, email, userQuery) {
    document.getElementById('modal-query-id').textContent = '#' + queryId;
    document.getElementById('modal-user-email').textContent = email;
    
    // Unescape the query text for display in the modal and for submission
    const unescapedQuery = userQuery.replace(/\\'/g, "'").replace(/\\\\/g, "\\");
    document.getElementById('modal-user-query').textContent = unescapedQuery; 
    
    document.getElementById('reply-query-id').value = queryId;
    document.getElementById('reply-user-email').value = email;
    document.getElementById('original-user-query').value = unescapedQuery; 
    
    document.getElementById('reply_content').value = ''; 
    
    replyModal.style.display = 'block';
}

function closeReplyModal() {
    replyModal.style.display = 'none';
}

window.onclick = function(event) {
    if (event.target == replyModal) {
        closeReplyModal();
    }
}

// --- AJAX SUBMISSION HANDLER ---
$(document).ready(function() {
    $('#replyForm').submit(function(e) {
        e.preventDefault(); 
        
        const queryId = $('#reply-query-id').val();
        
        // 1. Close modal instantly
        closeReplyModal();

        // 2. TRIGGER IMMEDIATE ALERT (Processing state)
        showAlert('Sending reply and updating database. Please wait...', 'info');

        // Disable button
        sendReplyBtn.disabled = true;
        sendReplyBtn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i> Sending...';

        $.ajax({
            url: 'query.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                // Re-enable button 
                sendReplyBtn.disabled = false;
                sendReplyBtn.innerHTML = 'Send Reply & Mark Complete';
                
                if (response.status === 'success' || response.status === 'warning') {
                    // 3. Show SUCCESS notification
                    showAlert(response.message, response.status);
                    
                    // Remove row from Pending table immediately
                    $('#row-' + queryId).fadeOut(500, function() {
                        $(this).remove();
                        // 4. REFRESH PAGE after 1.5 seconds
                        setTimeout(function() {
                            location.reload(); 
                        }, 1500); 
                    });
                    
                } else {
                    // response.status === 'error'
                    showAlert(response.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                sendReplyBtn.disabled = false;
                sendReplyBtn.innerHTML = 'Send Reply & Mark Complete';
                console.error("AJAX Status: " + status + ", Error: " + error);
                showAlert("❌ Action Failed: A network or server error occurred.", 'error');
            }
        });
    });
});
</script>
</body>
</html>