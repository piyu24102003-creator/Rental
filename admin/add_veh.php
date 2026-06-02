<?php
// 1. SESSION MANAGEMENT AND AUTHENTICATION CHECK
session_start();

// Centralized Redirect Logic
if (!isset($_SESSION['admin_email']) && !isset($_COOKIE['admin_login_email'])) {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['admin_email']) && isset($_COOKIE['admin_login_email'])) {
    $_SESSION['admin_email'] = $_COOKIE['admin_login_email'];
}

$logged_in_admin_email = $_SESSION['admin_email'];

// --- Configuration and Database Connection ---
$host = "localhost";
$username = "root";
$password = "";
$database = "rental";

$conn = mysqli_connect($host, $username, $password, $database);
if (!$conn) {
    error_log("Database Connection failed: " . mysqli_connect_error());
    die("A critical server error occurred. Please contact support.");
}

// --- AJAX BACKEND LOGIC: HANDLE VEHICLE ADDITION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_add_vehicle'])) {
    
    // Disable error reporting for clean JSON
    error_reporting(0);
    ini_set('display_errors', 0);
    header('Content-Type: application/json');

    $response = ['status' => 'error', 'message' => 'Unknown error occurred'];

    $vehicalType = strtoupper(trim($_POST['vehical_type'] ?? ''));
    $vehicalName = trim($_POST['vehicalname'] ?? '');
    $registrationNo = strtoupper(trim($_POST['registration_no'] ?? ''));
    $price = intval($_POST['price'] ?? 0);
    
    $has_error = false;

    // 1. Validate inputs
    if (empty($vehicalType) || empty($vehicalName) || empty($registrationNo) || $price <= 0) {
        $response['message'] = 'All fields are required and price must be greater than 0.';
        echo json_encode($response); exit;
    }
    
    // 2. Validate registration number format
    if (!preg_match('/^[A-Z]{2}-[0-9]{2}-[A-Z]{1,2}-[0-9]{4}$/', $registrationNo)) {
        $response['message'] = 'Invalid registration number format. Use format: GJ-06-SC-4196.';
        echo json_encode($response); exit;
    }

    // 3. Check if registration number already exists
    $check_stmt = $conn->prepare("SELECT vid FROM vehicals WHERE registration_no = ?");
    $check_stmt->bind_param('s', $registrationNo);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $response['message'] = "A vehicle with registration number '$registrationNo' already exists.";
        $check_stmt->close();
        echo json_encode($response); exit;
    }
    $check_stmt->close();

    // 4. Image Upload Handling
    $imageData = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = $_FILES['image']['type'];
        
        if (!in_array($fileType, $allowedTypes)) {
            $response['message'] = 'Invalid image file type. Allowed types: JPG, PNG, GIF, WEBP.';
            echo json_encode($response); exit;
        }
        elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) { // 5MB Limit
            $response['message'] = 'Image size must be less than 5MB.';
            echo json_encode($response); exit;
        }
        else {
            $imageData = base64_encode(file_get_contents($_FILES['image']['tmp_name']));
        }
    } else {
        $response['message'] = 'Image upload is required.';
        echo json_encode($response); exit;
    }

    // 5. Database Insertion
    if ($imageData !== null) {
        $stmt_insert = $conn->prepare("INSERT INTO vehicals (vehical_type, vehicalname, registration_no, price, image, stat) VALUES (?, ?, ?, ?, ?, 'available')");
        $stmt_insert->bind_param("sssis", $vehicalType, $vehicalName, $registrationNo, $price, $imageData);
        
        if ($stmt_insert->execute()) {
            $response['status'] = 'success';
            $response['message'] = "Vehicle added successfully!\nRegistration: $registrationNo";
        } else {
            $response['message'] = "Database error: " . $stmt_insert->error;
        }
        $stmt_insert->close();
    }

    echo json_encode($response);
    exit; // Stop execution here so we don't load the HTML
}

$rental_id = isset($_GET['rental_id']) ? intval($_GET['rental_id']) : 0;
$currentPage = basename($_SERVER['PHP_SELF']);

// Helper function to check if a link is active
function isActive($filename, $currentPage, $rental_id) {
    if ($filename === 'admin.php' && $rental_id == 0 && $currentPage === $filename) {
        return 'active'; 
    }
    return $currentPage === $filename ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>AdminHub - Add Vehicle</title>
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
   
    --gradient-accent: linear-gradient(135deg, var(--main-color) 0%, var(--second-color) 100%);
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
   
   --sidebar-width: 250px;
   --sidebar-collapsed-width: 70px;
   --sidebar-bg: #2d2d2d;
    
   --form-bg: rgba(255, 255, 255, 0.9);
   --input-bg: rgba(255, 255, 255, 0.95);
   
   /* Alert Colors */
   --alert-success-bg: #e6ffe6;
   --alert-success-color: #008000;
   --alert-error-bg: #ffe6e6;
   --alert-error-color: #cc0000;
   --alert-info-bg: #e6f7ff;
   --alert-info-color: #0052cc;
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
    
    --form-bg: rgba(30, 30, 30, 0.95);
    --input-bg: rgba(45, 45, 45, 0.9);
    
    /* Dark Alert Colors */
    --alert-success-bg: #1f3f1f;
    --alert-success-color: #66ff66;
    --alert-error-bg: #3f1f1f;
    --alert-error-color: #ff6666;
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
    transition: background var(--transition-duration) ease, color var(--transition-duration) ease;
}
a { text-decoration: none; color: inherit; }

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

.side-menu li.active > a, 
.side-menu a:hover {
    background: var(--gradient-accent);
    color: white;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.2); transform: none; 
}

#sidebar.collapsed .side-menu a .text { display: none; opacity: 0; pointer-events: none; }
#sidebar.collapsed .side-menu a { justify-content: center; padding: 12px 0; margin: 4px auto; width: 45px; overflow: hidden; }
#sidebar.collapsed .side-menu a i { margin-right: 0; }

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
    min-height: calc(100vh - 80px); 
    display: flex; flex-direction: column; align-items: center;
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

.logout-btn-top {
    padding: 8px 15px; 
    background: var(--gradient-accent);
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
    background: var(--gradient-hover);
    transform: translateY(-1px); 
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.6);
}

.form-container { 
    background: var(--form-bg);
    border-radius: var(--border-radius);
    box-shadow: 0 5px 15px var(--shadow-key);
    padding: 40px;
    width: 100%;
    max-width: 540px;
    margin-top: 20px;
    transition: background 0.3s ease, color 0.3s ease;
}

#form-add-vehicles label {
    display: block;
    margin-bottom: 5px;
    font-weight: 700;
    color: var(--text-color);
    font-size: 1rem;
    margin-top: 15px;
}

#form-add-vehicles input,
#form-add-vehicles select {
    width: 100%;
    padding: 12px;
    margin-bottom: 15px;
    box-sizing: border-box;
    border: 2px solid var(--border);
    border-radius: var(--border-radius-small);
    font-size: 16px;
    background: var(--input-bg);
    transition: border-color 0.3s, background 0.3s, color 0.3s;
    color: var(--text-color);
}

#form-add-vehicles input:focus,
#form-add-vehicles select:focus {
    border-color: var(--main-color);
    outline: none;
    box-shadow: 0 0 0 3px rgba(254, 91, 61, 0.1);
}

.reg-format-hint {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: -10px;
    margin-bottom: 15px;
    padding: 8px 12px;
    background: rgba(254, 91, 61, 0.1);
    border-left: 3px solid var(--main-color);
    border-radius: var(--border-radius-small);
    font-size: 0.85rem;
    color: var(--text-secondary);
}

.reg-format-hint i {
    color: var(--main-color);
    font-size: 1rem;
}

.submit-btn {
    background: var(--gradient-accent);
    color: #fff;
    cursor: pointer;
    border: none;
    padding: 14px 0;
    border-radius: var(--border-radius-small);
    font-size: 1.1rem;
    font-weight: 600;
    box-shadow: 0 4px 15px rgba(254, 91, 61, 0.4);
    margin-top: 25px;
    transition: background 0.3s, transform 0.2s, box-shadow 0.3s;
    width: 100%;
}

.submit-btn:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}

.submit-btn:hover:not(:disabled) {
    background: var(--gradient-hover);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(254, 91, 61, 0.6);
}

/* --- Alert Box Styles (From query.php) --- */
.alert-box {
    position: fixed; top: 20px; right: 20px; padding: 15px 25px; 
    border-radius: 8px; z-index: 1100; font-weight: 600; box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    display: none;
    color: #fff;
}
.alert-success { background-color: var(--alert-success-bg); color: var(--alert-success-color); border: 1px solid var(--alert-success-color); }
.alert-error { background-color: var(--alert-error-bg); color: var(--alert-error-color); border: 1px solid var(--alert-error-color); }
.alert-info { background-color: var(--alert-info-bg); color: var(--alert-info-color); border: 1px solid var(--alert-info-color); }

@media (max-width: 1024px) {
      #content { padding: 20px; }
      main { padding: 20px; }
      .top-controls { padding: 0 20px; }
}
@media (max-width: 768px) {
      #sidebar { width: var(--sidebar-collapsed-width); }
      #content {
            margin-left: var(--sidebar-collapsed-width);
            width: calc(100vw - var(--sidebar-collapsed-width));
            padding: 10px;
      }
      #content.expanded {
            margin-left: var(--sidebar-width);
            width: calc(100vw - var(--sidebar-width));
      }
      .head-title h1 { font-size: 1.5rem; }
      .top-controls { justify-content: space-between; gap: 0; }
      .logout-btn-top {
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
    
<div id="alertBox" class="alert-box" role="alert"></div>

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
            <div class="head-title"><h1>Add Vehicle</h1></div>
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
            <div class="form-container">
                  <form id="form-add-vehicles" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="ajax_add_vehicle" value="1">
                        
                        <label for="vehical_type">Select Vehicle type:</label>
                        <select name="vehical_type" id="vehical_type" required>
                              <option value="" disabled selected>Select Vehicle type</option>
                              <option value="BIKE">Bike</option>
                              <option value="CAR">Car</option>
                        </select>
                        
                        <label for="vehicalname">Enter Vehicle name (e.g., Hyundai Creta, KTM Duke):</label>
                        <input type="text" name="vehicalname" id="vehicalname" required />
                        
                        <label for="registration_no">Enter Vehicle registration number:</label>
                        <input type="text" name="registration_no" id="registration_no" placeholder="GJ-06-SC-4196" maxlength="15" required />
                        <div class="reg-format-hint">
                            <i class='bx bx-info-circle'></i>
                            <span>Format: <strong>GJ-06-SC-4196</strong> (State-District-Series-Number with dashes)</span>
                        </div>
                        
                        <label for="price">Enter Price (per day):</label>
                        <input type="number" step="1" min="1" name="price" id="price" placeholder="e.g., 1500" required />
                        
                        <label for="image">Upload Vehicle Image (JPG, PNG, GIF, WEBP):</label>
                        <input type="file" name="image" id="image" accept="image/jpeg, image/png, image/gif, image/webp" required />
                        
                        <button type="submit" id="submitBtn" class="submit-btn">ADD VEHICLE</button>
                  </form>
            </div>
      </main>
</section>

<script>
const brandToggleBtn = document.getElementById('brandToggle'); 
const sidebar = document.getElementById('sidebar');
const content = document.getElementById('content');
const body = document.getElementById('body-main');
const themeToggleBtn = document.getElementById('theme-toggle-btn');
const themeIcon = document.getElementById('theme-icon');
const regInput = document.getElementById('registration_no');
const priceInput = document.getElementById('price');

/* --- Utility: Alert Box --- */
function showAlert(message, type = 'success') {
    const alertBox = $('#alertBox');
    alertBox.removeClass().addClass('alert-box alert-' + type).text(message).fadeIn(300);
    
    if(type !== 'info') {
        setTimeout(() => {
            alertBox.fadeOut(500);
        }, 5000);
    }
}

/* --- Theme Toggle Logic --- */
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

/* --- Sidebar Toggle Logic --- */
function toggleSidebar(e) {
      e.preventDefault(); 
      const isCollapsed = sidebar.classList.toggle('collapsed');
      content.classList.toggle('expanded', isCollapsed);
      localStorage.setItem('sidebarCollapsed', isCollapsed);
}

/* --- Registration Number Auto-Format --- */
function formatRegistrationNumber(value) {
    let cleaned = value.replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
    let formatted = '';
    
    if (cleaned.length > 0) formatted += cleaned.substring(0, 2);
    if (cleaned.length > 2) formatted += '-' + cleaned.substring(2, 4);
    if (cleaned.length > 4) formatted += '-' + cleaned.substring(4, 6);
    if (cleaned.length > 6) formatted += '-' + cleaned.substring(6, 10);
    
    return formatted;
}

regInput.addEventListener('input', function(e) {
    const cursorPosition = e.target.selectionStart;
    const oldValue = e.target.value;
    const newValue = formatRegistrationNumber(oldValue);
    
    e.target.value = newValue;
    
    if (newValue.length > oldValue.length) {
        e.target.setSelectionRange(cursorPosition + 1, cursorPosition + 1);
    } else {
        e.target.setSelectionRange(cursorPosition, cursorPosition);
    }
});

/* --- Price Input Validation --- */
priceInput.addEventListener('input', function(e) {
    if (this.value.startsWith('0')) this.value = this.value.replace(/^0+/, '');
    if (this.value < 1 && this.value !== '') this.value = '';
});

priceInput.addEventListener('keydown', function(e) {
    if (e.key === '-' || e.key === '+' || e.key === '.' || e.key === 'e' || e.key === 'E') {
        e.preventDefault();
    }
});

/* --- AJAX FORM SUBMISSION (Replaces standard submit) --- */
$(document).ready(function() {
    $('#form-add-vehicles').submit(function(e) {
        e.preventDefault();
        
        const regNo = $('#registration_no').val();
        const price = parseFloat($('#price').val());
        const regPattern = /^[A-Z]{2}-[0-9]{2}-[A-Z]{1,2}-[0-9]{4}$/;
        
        // Client-side Validation
        if (!regPattern.test(regNo)) {
            showAlert('Invalid format: GJ-06-SC-4196', 'error');
            $('#registration_no').focus();
            return;
        }
        if (isNaN(price) || price < 1) {
            showAlert('Price must be greater than 0.', 'error');
            $('#price').focus();
            return;
        }

        const submitBtn = $('#submitBtn');
        
        // 1. Trigger IMMEDIATE Alert
        showAlert('Uploading image and adding vehicle... Please wait.', 'info');
        
        // Disable button
        submitBtn.prop('disabled', true).html('<i class="bx bx-loader-alt bx-spin"></i> Processing...');

        // Create FormData object (Needed for file upload via AJAX)
        var formData = new FormData(this);

        $.ajax({
            url: 'add_veh.php', // Send to self
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false, // Important for file upload
            contentType: false, // Important for file upload
            success: function(response) {
                if (response.status === 'success') {
                    // 2. Show SUCCESS Alert
                    showAlert(response.message, 'success');
                    
                    // 3. REFRESH Page after 1.5s
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    // Handle Error
                    showAlert(response.message, 'error');
                    submitBtn.prop('disabled', false).text('ADD VEHICLE');
                }
            },
            error: function(xhr, status, error) {
                console.error(error);
                showAlert('Network Error: Failed to connect to server.', 'error');
                submitBtn.prop('disabled', false).text('ADD VEHICLE');
            }
        });
    });
});

document.addEventListener('DOMContentLoaded', () => {
      // Sidebar Setup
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
      
      const sidebarToggleHidden = document.getElementById('sidebarToggle');
      sidebarToggleHidden.addEventListener('click', (e) => {
        e.preventDefault(); 
        toggleSidebar(e);
      });

      // Theme Setup
      const savedTheme = localStorage.getItem('theme');
      if (savedTheme) {
        applyTheme(savedTheme);
      } else {
        applyTheme('light'); 
      }

      themeToggleBtn.addEventListener('click', toggleTheme);
});
</script>
</body>
</html>