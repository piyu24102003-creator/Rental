<?php
// 1. SESSION MANAGEMENT AND AUTHENTICATION CHECK
session_start();

// --- Configuration ---
$host = "localhost";
$db_username = "root";
$db_password = "";
$database = "rental";
// ---------------------

// Initialize variables for messages
$error_message = '';
$success_message = '';

// Centralized Redirect Logic
if (!isset($_SESSION['admin_email']) && !isset($_COOKIE['admin_login_email'])) {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['admin_email']) && isset($_COOKIE['admin_login_email'])) {
    // Restore session via "remember me" cookie
    $_SESSION['admin_email'] = $_COOKIE['admin_login_email'];
}

// Retrieve the logged-in admin's email
$logged_in_admin_email = $_SESSION['admin_email'];

// Create connection
$conn = new mysqli($host, $db_username, $db_password, $database);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// --- 2. UPDATE LOGIC (Handling Form Submission) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Escape user inputs for security
    $adminname = trim($_POST['name'] ?? '');
    $newEmail = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmpassword = $_POST['confirmpassword'] ?? '';
    $sessionemail_old = $logged_in_admin_email; // The email before update

    // Basic Validation
    if ($password !== $confirmpassword) {
        $error_message = "New Password and Confirm Password do not match.";
    } else if (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else if (empty($adminname) || empty($newEmail)) {
        $error_message = "Name and Email fields are required.";
    } else {
        // Encrypt the password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Check if the new email already exists (excluding the current admin's email)
        $stmt = $conn->prepare("SELECT email FROM admin WHERE email = ? AND email != ?");
        $stmt->bind_param("ss", $newEmail, $sessionemail_old);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error_message = "Error: Email already exists in the database. Please choose a different email.";
            $stmt->close();
        } else {
            $stmt->close();
            
            // Proceed with updating data using a Prepared Statement
            // Note: The original logic updated the name, email, AND password on submit.
            $update_stmt = $conn->prepare("UPDATE admin SET name=?, password=?, email=? WHERE email=?");
            $update_stmt->bind_param("ssss", $adminname, $hashedPassword, $newEmail, $sessionemail_old);

            if ($update_stmt->execute()) {
                // Success!
                // Clear all session variables and cookies related to login
                session_unset();
                session_destroy();
                if (isset($_COOKIE['admin_login_email'])) {
                    setcookie('admin_login_email', '', time() - 3600, "/");
                }
                
                // Set a temporary success message in a new session for the login page
                // (Assuming index.php will handle this, otherwise just redirect)
                // Since session_destroy was called, we use a query param or re-start session if index.php handles it.
                // For simplicity, we just redirect and let the user log in.
                header("Location: index.php?update_status=success");
                exit();
            } else {
                $error_message = "Error updating record: " . $update_stmt->error;
            }
            $update_stmt->close();
        }
    }
}

// --- 3. FETCH CURRENT ADMIN DATA FOR DISPLAY ---
// This runs on initial load or after a failed POST request
$old_admin_name = "Admin User"; // Default placeholder
$old_admin_email = $logged_in_admin_email; 

$stmt_fetch = $conn->prepare("SELECT name FROM admin WHERE email = ?");
$stmt_fetch->bind_param("s", $logged_in_admin_email);
$stmt_fetch->execute();
$result_fetch = $stmt_fetch->get_result();

if ($result_fetch->num_rows > 0) {
    $row = $result_fetch->fetch_assoc();
    $old_admin_name = $row['name'];
}
$stmt_fetch->close();

// Close connection before HTML starts
$conn->close();


// Helper function to check if a link is active (Copy from admin.php)
function isActive($filename, $currentPage, $rental_id = 0) {
    // settings page is simpler, just check filename
    return basename($currentPage) === basename($filename) ? 'active' : '';
}

// Define currentPage for use in isActive
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Settings | Car Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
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
    --input-bg: rgba(255, 255, 255, 0.9); /* New variable for form fields */

    /* Message Colors */
    --success-bg: #d4edda;
    --success-text: #155724;
    --error-bg: #f8d7da;
    --error-text: #721c24;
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
    --input-bg: rgba(45, 45, 45, 0.9); /* New variable for form fields */

    /* Message Colors Dark */
    --success-bg: #155724;
    --success-text: #d4edda;
    --error-bg: #721c24;
    --error-text: #f8d7da;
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

/* --- Sidebar Styles (Maintains dark color in both themes) --- */
#sidebar {
    height: 100vh;
    width: var(--sidebar-width);
    position: fixed;
    left: 0;
    top: 0;
    background: var(--sidebar-bg); 
    padding: 20px 0;
    box-shadow: 2px 0 15px var(--shadow-key);
    transition: width var(--transition-duration) var(--transition-smooth); 
    z-index: 1000;
    display: flex; 
    flex-direction: column;
}

#sidebar.collapsed {
    width: var(--sidebar-collapsed-width);
}

#sidebar a.brand {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    padding: 18px 25px;
    color: white;
    font-size: 24px;
    font-weight: 700;
    overflow: hidden; 
    cursor: pointer; 
}

#sidebar a.brand img {
    height: 35px;
    margin-right: 12px;
    filter: drop-shadow(0 0 5px rgba(254, 91, 61, 0.5)); 
    transition: margin-right var(--transition-duration) var(--transition-smooth), opacity var(--transition-duration) var(--transition-smooth);
}

#sidebar a.brand .text {
    opacity: 1; 
    transition: opacity var(--transition-duration) var(--transition-smooth);
    display: block; 
}

/* CORE CHANGE: COLLAPSED BRAND VISUALS (Only Logo Visible) */
#sidebar.collapsed a.brand {
    justify-content: center; 
    padding: 18px 0;
}

#sidebar.collapsed a.brand img {
    margin-right: 0; 
}

#sidebar.collapsed a.brand .text {
    opacity: 0; 
    display: none; 
}

/* Hide the main sidebar toggle button completely (from admin.php CSS) */
#sidebarToggle {
    display: none; 
}


/* Section Titles for better organization */
.sidebar-menu-section {
    padding: 0 15px;
    margin-top: 20px;
}

.sidebar-menu-title {
    color: #888;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    padding: 10px 10px 5px 10px;
    letter-spacing: 0.5px;
    white-space: nowrap;
    opacity: 1;
    transition: opacity 0.2s ease-out; 
}

#sidebar.collapsed .sidebar-menu-title {
    opacity: 0;
    height: 0;
    padding: 0;
    margin-top: 0;
    overflow: hidden;
}

.side-menu {
    list-style: none;
    padding: 0;
    margin: 0;
}

/* Push System/Logout menu to the bottom */
.side-menu.system-menu {
    margin-top: auto;
    padding-bottom: 10px;
}

.side-menu a {
    display: flex;
    align-items: center;
    padding: 12px 10px; 
    margin: 4px 10px; 
    color: #b5b5b5; 
    font-size: 1rem;
    font-weight: 500;
    border-radius: var(--border-radius-small);
    white-space: nowrap;
    transition: all var(--transition-duration) var(--transition-smooth); 
}

.side-menu a i {
    font-size: 20px;
    margin-right: 15px;
    min-width: 20px; 
    text-align: center;
}

.side-menu li.active > a,
.side-menu a:hover {
    /* Updated: Use primary gradient for hover/active */
    background: var(--gradient-accent);
    color: white;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.2); 
    transform: none; 
}

/* --- Collapsed State Optimization (Icons visible and centered) --- */
#sidebar.collapsed .side-menu a .text {
    display: none; 
    opacity: 0;
    pointer-events: none;
}

#sidebar.collapsed .side-menu a {
    justify-content: center; 
    padding: 12px 0; 
    margin: 4px auto; 
    width: 45px; 
    overflow: hidden; 
}

#sidebar.collapsed .side-menu a i {
    margin-right: 0; 
}

/* Collapsed Active State */
#sidebar.collapsed .side-menu li.active > a {
    /* Updated: Use primary gradient for collapsed active state */
    background: var(--gradient-accent);
    color: white;
    transform: none;
}
#sidebar.collapsed .side-menu li.active > a i {
    color: white;
}

/* --- Content & Main Styles --- */
#content {
    margin-left: var(--sidebar-width);
    min-height: 100vh;
    padding: 40px;
    box-sizing: border-box;
    width: calc(100vw - var(--sidebar-width));
    transition: margin-left var(--transition-duration) var(--transition-smooth), width var(--transition-duration) var(--transition-smooth);
    position: relative;
    display: flex; /* Added for centered form */
    flex-direction: column; /* Added for centered form */
    align-items: center; /* Added for centered form */
}

#content.expanded {
    margin-left: var(--sidebar-collapsed-width);
    width: calc(100vw - var(--sidebar-collapsed-width));
}

main {
    /* Reduced max-width for the settings form to give it a card-like look */
    width: 100%;
    max-width: 500px; 
    margin: 0 auto;
    padding: 30px;
    background: var(--gradient-surface); 
    backdrop-filter: var(--blur-glass);
    border: 1px solid var(--border);
    border-radius: var(--border-radius);
    box-shadow: 0 10px 30px var(--shadow-key);
    transition: background var(--transition-duration) ease, border var(--transition-duration) ease;
}

/* Header and Controls (Copied from admin.php) */
.top-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
    /* Removed fixed padding to match admin.php structure where controls are usually above 'main' */
    width: 100%;
    max-width: 1400px; /* Matching the max-width of the content container */
    padding: 0 0; /* Adjusted padding */
    margin-bottom: 25px;
    position: sticky;
    top: 0;
    z-index: 990;
    background: transparent;
}

.head-title h1 {
    font-size: 2rem;
    color: var(--text-color);
    font-weight: 800;
    margin: 0;
    letter-spacing: 1px;
    text-shadow: 0 1px 2px var(--shadow-ambient);
}

.action-buttons {
    display: flex;
    gap: 15px; 
    align-items: center;
}

/* Theme Toggle Button */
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
    /* Updated: Use primary gradient for top logout button */
    background: var(--gradient-accent);
    color: white;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 600;
    transition: background 0.3s, transform 0.2s, box-shadow 0.3s;
    /* Updated shadow color */
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.4);
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.95rem;
}
.logout-btn-top:hover {
    /* Updated: Use hover gradient */
    background: var(--gradient-hover);
    transform: translateY(-1px);
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.6);
}

/* --- Form Specific Styles (Based on admin.php's aesthetic) --- */

.settings-group {
    margin-bottom: 25px;
    padding: 20px;
    border: 1px solid var(--border);
    border-radius: var(--border-radius-small);
    background: var(--input-bg);
    transition: background var(--transition-duration) ease;
}

.settings-group h2 {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--main-color);
    margin-top: 0;
    border-bottom: 2px solid var(--border);
    padding-bottom: 10px;
    margin-bottom: 15px;
}

label {
    display: block;
    font-weight: 600;
    color: var(--text-color);
    margin-top: 15px;
    margin-bottom: 5px;
    font-size: 0.95rem;
}

input[type="text"],
input[type="email"],
input[type="password"] {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-size: 1rem;
    color: var(--text-color);
    background-color: var(--input-bg);
    box-sizing: border-box;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
}

input:focus {
    border-color: var(--main-color);
    outline: none;
    box-shadow: 0 0 5px rgba(254, 91, 61, 0.5);
}

.btn-primary { /* Reusing the admin.php button style */
    padding: 12px 20px;
    font-size: 1rem;
    cursor: pointer;
    border: none;
    border-radius: 8px;
    transition: background 0.3s, transform 0.2s, box-shadow 0.3s;
    /* Base: Use primary gradient */
    background: var(--gradient-accent);
    color: #fff; 
    font-weight: 600;
    box-shadow: 0 4px 15px rgba(254, 91, 61, 0.3);
    text-decoration: none;
    display: block; /* Make it full width */
    width: 100%;
    text-align: center;
    margin-top: 25px;
}

.btn-primary:hover {
    /* Hover: Use hover gradient */
    background: var(--gradient-hover);
    box-shadow: 0 6px 20px rgba(254, 91, 61, 0.5);
    transform: translateY(-2px);
}

/* Message Box Styles */
.message-box {
    padding: 15px;
    margin-bottom: 20px; 
    border-radius: var(--border-radius-small);
    font-weight: 600;
    text-align: center;
    border: 1px solid transparent; 
}

.message-box.success {
    background-color: var(--success-bg);
    color: var(--success-text);
    border-color: color-mix(in srgb, var(--success-text) 30%, transparent);
}

.message-box.error {
    background-color: var(--error-bg);
    color: var(--error-text);
    border-color: color-mix(in srgb, var(--error-text) 30%, transparent);
}

/* --- Media Queries (Responsiveness) (Copied from admin.php) --- */
@media (max-width: 1024px) {
    #content {
        padding: 20px;
    }
    main {
        padding: 20px;
    }
    .top-controls {
        padding: 0 20px;
    }
}
@media (max-width: 768px) {
    #sidebar {
        width: var(--sidebar-collapsed-width); 
    }
    #content {
        margin-left: var(--sidebar-collapsed-width);
        width: calc(100vw - var(--sidebar-collapsed-width));
        padding: 10px;
    }
    #content.expanded {
        margin-left: var(--sidebar-width);
        width: calc(100vw - var(--sidebar-width));
    }
    .head-title h1 {
        font-size: 1.5rem;
    }
    .top-controls {
        justify-content: space-between; 
        gap: 0;
    }
    .action-buttons {
        gap: 8px;
    }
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
<body>
<section id="sidebar" class="collapsed">
    <a href="admin.php" class="brand" id="brandToggle">
        <img src="img/jeep.png" alt="Jeep Logo" />
        <span class="text">Car Admin</span>
    </a>

    <div class="sidebar-menu-section">
        <h3 class="sidebar-menu-title">Core Management</h3>
        <ul class="side-menu">
            <li class="<?= isActive('admin.php', $currentPage) ?>"><a href="admin.php"><i class='bx bxs-dashboard'></i><span class="text">Dashboard</span></a></li>
            <li class="<?= isActive('ongoing_bookings.php', $currentPage) ?>"><a href="ongoing_bookings.php"><i class='bx bx-time-five'></i><span class="text">Ongoing Bookings</span></a></li>
            <li class="<?= isActive('allbookings.php', $currentPage) ?>"><a href="allbookings.php"><i class='bx bx-list-ul'></i><span class="text">All Bookings</span></a></li>
        </ul>
    </div>

    <div class="sidebar-menu-section">
        <h3 class="sidebar-menu-title">Vehicle Control</h3>
        <ul class="side-menu">
            <li class="<?= isActive('add_veh.php', $currentPage) ?>"><a href="add_veh.php"><i class='bx bx-plus-circle'></i><span class="text">Add Vehicle</span></a></li>
            <li class="<?= isActive('remove_veh.php', $currentPage) ?>"><a href="remove_veh.php"><i class='bx bx-trash'></i><span class="text">Remove Vehicle</span></a></li>
            <li class="<?= isActive('updatevehicle.php', $currentPage) ?>"><a href="updatevehicle.php"><i class='bx bx-refresh'></i><span class="text">Update Vehicle</span></a></li>
        </ul>
    </div>
    
    <div class="sidebar-menu-section system-menu">
        <h3 class="sidebar-menu-title">Reporting & Tools</h3>
        <ul class="side-menu">
            <li class="<?= isActive('query.php', $currentPage) ?>"><a href="query.php"><i class='bx bx-question-mark'></i><span class="text">Customer Queries</span></a></li>
            
            <li class="<?= isActive('gps.php', $currentPage) ?>"><a href="gps.php"><i class='bx bx-map'></i><span class="text">GPS Tracking</span></a></li>
        </ul>
        <ul class="side-menu">
            <li class="<?= isActive('setting.php', $currentPage) ?>"><a href="setting.php"><i class='bx bx-cog'></i><span class="text">Settings</span></a></li>
            
        </ul>
    </div>
</section>

<section id="content" class="expanded">
    <div class="top-controls">
        <button id="sidebarToggle" aria-label="Toggle Sidebar"><i class="bx bx-menu"></i></button>
        <div class="head-title"><h1>Account Settings</h1></div>
        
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
        <?php if ($success_message): ?>
            <div class="message-box success">
                <i class='bx bxs-check-circle' style="margin-right: 5px;"></i> <?= htmlspecialchars($success_message); ?>
            </div>
        <?php elseif ($error_message): ?>
            <div class="message-box error">
                <i class='bx bxs-x-circle' style="margin-right: 5px;"></i> <?= htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <form action="setting.php" method="POST" onsubmit="return confirm('Are you sure you want to update these details? This will log you out.')">
            <div class="settings-group">
                <h2>Admin Profile</h2>

                <label for="adminname">Admin Name:</label>
                <input type="text" id="adminname" name="name" value="<?= htmlspecialchars($old_admin_name) ?>" placeholder="Enter your new admin name" required>

                <label for="email">Email:</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($old_admin_email) ?>" placeholder="Enter your new email" required>
            </div>

            <div class="settings-group">
                <h2>Change Password</h2>

                <label for="password">New Password:</label>
                <input type="password" id="password" name="password" placeholder="Enter new password (min 6 characters)" required minlength="6">

                <label for="confirmpassword">Confirm Password:</label>
                <input type="password" id="confirmpassword" name="confirmpassword" placeholder="Confirm new password" required minlength="6">
            </div>

            <button type="submit" class="btn-primary">
                <i class='bx bx-save'></i> Update Details
            </button>
        </form>
    </main>
</section>

<script>
const brandToggleBtn = document.getElementById('brandToggle'); 
const sidebar = document.getElementById('sidebar');
const content = document.getElementById('content');
const body = document.body;
const themeToggleBtn = document.getElementById('theme-toggle-btn');
const themeIcon = document.getElementById('theme-icon');

/* --- Sidebar Toggle Logic (Copied from admin.php) --- */
function toggleSidebar(e) {
    // Prevent default link action only if we are on the dashboard or if it's the toggle button
    if (e && e.preventDefault) {
        e.preventDefault(); 
    }

    const isCollapsed = sidebar.classList.toggle('collapsed');
    content.classList.toggle('expanded', isCollapsed);
    localStorage.setItem('sidebarCollapsed', isCollapsed);
}


/* --- Theme Toggle Logic (Copied from admin.php) --- */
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
    const sidebarToggleBtn = document.getElementById('sidebarToggle');
    if(sidebarToggleBtn) {
        // Using a simple click event since the original admin.php hid this button.
        sidebarToggleBtn.addEventListener('click', toggleSidebar);
    }

    /* 2. Theme Setup */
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