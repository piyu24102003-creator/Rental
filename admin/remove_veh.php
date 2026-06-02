<?php
// --- 1. SESSION MANAGEMENT AND AUTHENTICATION CHECK ---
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

$rental_id = isset($_GET['rental_id']) ? intval($_GET['rental_id']) : 0;
$currentPage = basename($_SERVER['PHP_SELF']);

// --- BACKEND LOGIC: REMOVE VEHICLE ---
$status_msg = "";
$status_type = ""; // 'success' or 'error'

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete'])) {
    $registration_no = trim($_POST['registration_nos']);

    if (!empty($registration_no)) {
        // 1. Check if vehicle exists (Using Prepared Statement)
        $check_stmt = $conn->prepare("SELECT registration_no FROM vehicals WHERE registration_no = ?");
        $check_stmt->bind_param("s", $registration_no);
        $check_stmt->execute();
        $check_stmt->store_result();

        if ($check_stmt->num_rows > 0) {
            $check_stmt->close();

            // 2. Delete the vehicle
            $delete_stmt = $conn->prepare("DELETE FROM vehicals WHERE registration_no = ?");
            $delete_stmt->bind_param("s", $registration_no);

            if ($delete_stmt->execute()) {
                $status_msg = "Vehicle **$registration_no** deleted successfully.";
                $status_type = "success";
            } else {
                $status_msg = "Error deleting vehicle: " . $conn->error;
                $status_type = "error";
            }
            $delete_stmt->close();
        } else {
            $status_msg = "Vehicle with Registration No. **$registration_no** does not exist.";
            $status_type = "error";
            $check_stmt->close();
        }
    } else {
        $status_msg = "Please enter a valid registration number.";
        $status_type = "error";
    }
}

// Ensure database connection is closed at the end of the script
register_shutdown_function(function() use ($conn) {
    if ($conn) {
        mysqli_close($conn);
    }
});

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
<title>AdminHub - Remove Vehicle</title>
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
   
    /* UNIVERSAL ACCENT GRADIENT */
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
   
    /* Layout Variables */
   --sidebar-width: 250px;
   --sidebar-collapsed-width: 70px;
   --sidebar-bg: #2d2d2d;
    
    /* Form/Surface Specific */
    --form-bg: rgba(255, 255, 255, 0.8);
    --input-bg: #f9f9f9;
    --input-border: #ccc;
    --submit-bg: var(--main-color);
    --submit-hover-bg: #e54c2d;

    --success-bg: #d4edda;
    --success-color: #155724;
    --success-border: #c3e6cb;
    --error-bg: #f8d7da;
    --error-color: #721c24;
    --error-border: #f5c6cb;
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

    /* Form/Surface Specific */
    --form-bg: rgba(30, 30, 30, 0.95);
    --input-bg: #333;
    --input-border: #555;
    --submit-bg: var(--gradient-accent);
    --submit-hover-bg: var(--gradient-hover);
    
    --success-bg: #1f4229;
    --success-color: #c3e6cb;
    --success-border: #3b7b4a;
    --error-bg: #4a2d30;
    --error-color: #f5c6cb;
    --error-border: #91454a;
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

/* --- Sidebar Styles (Using gradient for active/hover links) --- */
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
.side-menu li.active > a, .side-menu a:hover {
    background: var(--gradient-accent); /* Use Gradient */
    color: white;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.2); transform: none; 
}
#sidebar.collapsed .side-menu a .text { display: none; opacity: 0; pointer-events: none; }
#sidebar.collapsed .side-menu a { justify-content: center; padding: 12px 0; margin: 4px auto; width: 45px; overflow: hidden; }
#sidebar.collapsed .side-menu a i { margin-right: 0; }
#sidebar.collapsed .side-menu li.active > a { 
    background: var(--gradient-accent); 
    color: white; 
    transform: none; 
}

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
    display: flex; flex-direction: column; align-items: center; justify-content: flex-start;
    transition: background var(--transition-duration) ease, border var(--transition-duration) ease;
}

.top-controls {
    display: flex; justify-content: space-between; align-items: center;
    padding: 0 40px; margin-bottom: 25px; position: sticky; top: 0; z-index: 990;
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

/* Logout Button - Updated to use gradient */
.logout-btn-top {
    padding: 8px 15px; 
    background: var(--gradient-accent); /* Use Gradient */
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
    background: var(--gradient-hover); /* Use Hover Gradient */
    transform: translateY(-1px); 
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.6);
}


/* --- PAGE SPECIFIC: Form Styles (Adapted for Theme) --- */
.form-card {
    background: var(--form-bg);
    padding: 40px;
    border-radius: var(--border-radius);
    box-shadow: 0 8px 25px var(--shadow-key);
    max-width: 500px;
    width: 100%;
    margin-top: 20px;
    border: 1px solid var(--border); /* Use border variable */
    transition: background 0.3s ease, border-color 0.3s ease;
}

.form-card label {
    display: block;
    margin-bottom: 10px;
    font-weight: 600;
    color: var(--text-color);
    font-size: 1rem;
}

.form-card input[type="text"] {
    width: 100%;
    padding: 14px 16px;
    margin-bottom: 20px;
    border: 1px solid var(--input-border); /* Use input border variable */
    border-radius: 8px;
    background: var(--input-bg); /* Use input background variable */
    box-sizing: border-box;
    font-size: 1rem;
    color: var(--text-color);
    transition: border 0.3s, background 0.3s, color 0.3s;
}
.form-card input[type="text"]:focus {
    border-color: var(--main-color);
    outline: none;
    background: var(--form-bg); /* Use form background on focus for highlight */
}

.form-card input[type="submit"] {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 8px;
    background: var(--gradient-accent); /* Use Gradient for submit */
    color: white;
    font-size: 1.1rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.3s, transform 0.2s, box-shadow 0.3s;
    box-shadow: 0 4px 12px rgba(254, 91, 61, 0.3);
}

.form-card input[type="submit"]:hover {
    background: var(--gradient-hover); /* Use Hover Gradient */
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.6);
}

/* Alert Messages (Updated for Dark Theme variables) */
.alert {
    padding: 15px;
    margin-top: 20px;
    border-radius: 8px;
    font-weight: 500;
    text-align: center;
    transition: background-color 0.3s, color 0.3s;
}
.alert.success {
    background-color: var(--success-bg);
    color: var(--success-color);
    border: 1px solid var(--success-border);
}
.alert.error {
    background-color: var(--error-bg);
    color: var(--error-color);
    border: 1px solid var(--error-border);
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
        <div class="head-title"><h1>Remove Vehicle</h1></div>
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
        <div class="form-card">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" onsubmit="return confirm('⚠️ Warning: This action cannot be undone.\nAre you sure you want to delete this vehicle?');">
                <label for="registration_nos">Enter Vehicle Registration Number</label>
                <input type="text" id="registration_nos" name="registration_nos" required placeholder="e.g. GJ06AB1234" />
                <input type="submit" name="delete" value="DELETE VEHICLE" />
            </form>

            <?php if ($status_msg): ?>
                <div class="alert <?php echo $status_type; ?>">
                    <?php echo nl2br(htmlspecialchars($status_msg)); ?>
                </div>
            <?php endif; ?>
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
    // Prevent default if it's an anchor tag click acting as a button
    if (e.target.tagName === 'A' || e.target.closest('a.brand')) {
        e.preventDefault(); 
    }
    const isCollapsed = sidebar.classList.toggle('collapsed');
    content.classList.toggle('expanded', isCollapsed);
    localStorage.setItem('sidebarCollapsed', isCollapsed);
}

document.addEventListener('DOMContentLoaded', () => {
    // 1. Sidebar Setup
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

    // Added event listener for the top menu button for consistency
    const sidebarToggleHidden = document.getElementById('sidebarToggle');
    sidebarToggleHidden.addEventListener('click', (e) => {
        // Prevent default only if necessary, but allow toggle to run
        e.preventDefault(); 
        toggleSidebar(e);
    });

    /* 2. Theme Setup */
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        applyTheme(savedTheme);
    } else {
        // Default to light if no preference is set
        applyTheme('light'); 
    }

    themeToggleBtn.addEventListener('click', toggleTheme);
});
</script>
</body>
</html>