<?php
// 1. SESSION MANAGEMENT AND AUTHENTICATION CHECK
session_start();

// Centralized Redirect Logic
if (!isset($_SESSION['admin_email']) && !isset($_COOKIE['admin_login_email'])) {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['admin_email']) && isset($_COOKIE['admin_login_email'])) {
    // Restore session via "remember me" cookie
    $_SESSION['admin_email'] = $_COOKIE['admin_login_email'];
}

// Retrieve the logged-in user's email for display/use
$logged_in_admin_email = $_SESSION['admin_email'];

// --- Configuration and Database Connection ---
$host = "localhost";
$username = "root";
$password = "";
$database = "rental";

$conn = mysqli_connect($host, $username, $password, $database);
if (!$conn) {
    // Log the error securely
    error_log("Database Connection failed: " . mysqli_connect_error());
    // Display a safe error message
    die("A critical server error occurred. Please contact support.");
}

// Get today's date for filtering, e.g., '2025-11-21'
$filter_date = date('Y-m-d');

// Sanitize the input for rental_id
$rental_id = isset($_GET['rental_id']) ? intval($_GET['rental_id']) : 0;
$currentPage = basename($_SERVER['PHP_SELF']);

// --- Dashboard Data Fetch ---
$today_total_booking = "No bookings today";
$bookings_list = null;
$receipt_data = null;

if (!$rental_id) {
    // 1. Fetch Total Booking Price (Consolidated Query)
    // *** MODIFIED: Filter by DATE(booking_date) to get bookings placed today ***
    $stmt_total = mysqli_prepare($conn, "SELECT COALESCE(SUM(price), 0) AS total_booking FROM rented WHERE DATE(booking_date) = ?");
    mysqli_stmt_bind_param($stmt_total, "s", $filter_date);
    mysqli_stmt_execute($stmt_total);
    $result_total = mysqli_stmt_get_result($stmt_total);
    $row_total = mysqli_fetch_assoc($result_total);
    $total = $row_total['total_booking'];
    if ($total > 0) {
        $today_total_booking = "₹" . number_format($total, 2);
    }
    mysqli_stmt_close($stmt_total);

    // 2. Fetch Bookings List
    // *** MODIFIED: Select booking_date and filter by DATE(booking_date) ***
    $stmt_list = mysqli_prepare($conn, "SELECT rental_id, registration_no, email, pickupdate, returndate, price, booking_date FROM rented WHERE DATE(booking_date) = ? ORDER BY rental_id DESC");
    mysqli_stmt_bind_param($stmt_list, "s", $filter_date);
    mysqli_stmt_execute($stmt_list);
    $bookings_list = mysqli_stmt_get_result($stmt_list);
} else {
    // 3. Fetch Receipt Data (Used only if accessing admin.php?rental_id=X directly)
    // SELECT * is fine as it will include the new booking_date column
    $stmt_receipt = mysqli_prepare($conn, "SELECT * FROM rented WHERE rental_id = ?");
    mysqli_stmt_bind_param($stmt_receipt, "i", $rental_id);
    mysqli_stmt_execute($stmt_receipt);
    $result_receipt = mysqli_stmt_get_result($stmt_receipt);
    if (mysqli_num_rows($result_receipt) > 0) {
        $receipt_data = mysqli_fetch_assoc($result_receipt);
    }
    mysqli_stmt_close($stmt_receipt);
}

// Ensure database connection is closed at the end of the script
register_shutdown_function(function() use ($conn, &$stmt_list) {
    if (isset($stmt_list) && $stmt_list) {
        mysqli_stmt_close($stmt_list);
    }
    if ($conn) {
        mysqli_close($conn);
    }
});

// Helper function to check if a link is active
function isActive($filename, $currentPage, $rental_id) {
    if ($filename === 'admin.php' && $rental_id == 0 && $currentPage === $filename) {
        return 'active'; // Dashboard is active only if on admin.php and not viewing receipt
    }
    return $currentPage === $filename ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Dashboard</title>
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
    font-family: 'Inter', sans-serif; /* FIX: Set the font family to Inter for consistency */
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

/* Hide the main sidebar toggle button completely */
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

/* --- Collapsed State Optimization (Icons visible and centered) */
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
}

#content.expanded {
    margin-left: var(--sidebar-collapsed-width);
    width: calc(100vw - var(--sidebar-collapsed-width));
}

main {
    width: 100%;
    max-width: 1400px;
    margin: 0 auto;
    padding: 30px;
    background: var(--gradient-surface); 
    backdrop-filter: var(--blur-glass);
    border: 1px solid var(--border);
    border-radius: var(--border-radius);
    box-shadow: 0 10px 30px var(--shadow-key);
    transition: background var(--transition-duration) ease, border var(--transition-duration) ease;
}

/* Header and Controls */
.top-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 40px;
    margin-bottom: 25px;
    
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

/* Dashboard Metrics, Table Styles, Receipt View Styles (Themed) */
.metrics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 25px;
    margin-bottom: 40px;
}

.metric-card {
    background: var(--gradient-surface);
    backdrop-filter: var(--blur-glass);
    border-radius: var(--border-radius);
    padding: 25px;
    box-shadow: 0 8px 20px var(--shadow-key);
    border-left: 5px solid var(--main-color);
    border: 1px solid var(--border);
    transition: transform 0.3s, background var(--transition-duration) ease, border var(--transition-duration) ease;
}
.metric-link {
    text-decoration: none; 
    color: inherit;
    display: block; 
}
.metric-link:hover .metric-card,
.metric-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
}

.metric-card h2 {
    font-size: 1rem;
    color: var(--text-muted);
    margin-bottom: 5px;
    font-weight: 600;
}

.metric-card p {
    font-size: 2.2rem;
    font-weight: 800;
    color: var(--text-color);
    margin: 0;
}
.metric-card .admin-info {
    font-size: 0.8rem;
    font-weight: 400;
    color: var(--text-muted);
    margin-top: 10px;
}
.metric-card .icon {
    float: right;
    font-size: 3rem;
    color: var(--main-color);
    opacity: 0.2;
}

.data-table-section h2 {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--text-color);
    margin-bottom: 20px;
    border-left: 4px solid var(--main-color);
    padding-left: 10px;
}
table {
    border-collapse: collapse;
    width: 100%;
    border-radius: var(--border-radius);
    overflow: hidden;
    box-shadow: var(--shadow-key);
}

th, td {
    border: none;
    padding: 15px 10px;
    text-align: left;
    vertical-align: middle;
}

th {
    background: var(--gradient-primary); 
    color: white;
    font-size: 0.9rem;
    font-weight: 600;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    color: var(--text-color); 
}

tbody tr:nth-child(even) td {
    background: var(--table-bg-even);
}
tbody tr:nth-child(odd) td {
    background: var(--table-bg-odd);
}

tbody tr:hover td {
    background-color: var(--table-bg-hover);
    cursor: default;
}

.btn-primary {
    padding: 8px 15px;
    font-size: 0.95rem;
    cursor: pointer;
    border: none;
    border-radius: 6px;
    transition: background 0.3s, transform 0.2s, box-shadow 0.3s;
    /* Base: Use primary gradient */
    background: var(--gradient-accent);
    color: #fff; 
    font-weight: 600;
    box-shadow: 0 4px 15px rgba(254, 91, 61, 0.3);
    text-decoration: none;
    display: inline-block;
    text-align: center;
}

.btn-primary:hover {
    /* Hover: Use hover gradient */
    background: var(--gradient-hover);
    box-shadow: 0 6px 20px rgba(254, 91, 61, 0.5);
    transform: translateY(-2px);
}

.receipt-container {
    background: var(--gradient-surface);
    backdrop-filter: var(--blur-glass);
    border: 1px solid var(--border);
    padding: 40px;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-key);
    width: 100%;
    max-width: 600px;
    margin: 30px auto;
}

.receipt-container h1 {
    color: var(--text-color);
    text-align: center;
    margin-bottom: 30px;
    font-size: 2.5rem;
    font-weight: 800;
    border-bottom: 3px solid var(--main-color);
    padding-bottom: 15px;
}

.receipt-table {
    box-shadow: none;
    background: transparent;
    color: var(--text-color);
}
.receipt-table tr:not(:last-child) td {
    border-bottom: 1px dashed var(--border);
}
.receipt-table td {
    padding: 12px 0;
    background: none !important;
}

.receipt-table .label {
    font-weight: 600;
    color: var(--text-color);
    width: 45%;
}

.remarks-section h3 {
    color: var(--main-color);
    margin-top: 25px;
    margin-bottom: 10px;
    font-size: 1.2rem;
}

.remarks-content {
    background: var(--remarks-bg);
    padding: 15px;
    border-radius: 8px;
    border-left: 5px solid var(--second-color);
    font-style: italic;
    color: var(--text-secondary);
    white-space: pre-wrap;
    line-height: 1.6;
    min-height: 50px;
    transition: background var(--transition-duration) ease;
}

.back-btn-container {
    margin-top: 30px;
    text-align: center;
}

/* --- Media Queries (Responsiveness) --- */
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
    th, td {
        padding: 10px 8px;
        font-size: 0.9rem;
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
        <div class="head-title"><h1><?= $rental_id ? 'Booking Receipt' : 'Dashboard Overview' ?></h1></div>
        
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
    <?php if (!$rental_id): ?>
        <div class="metrics-grid">
            <div class="metric-card">
                <i class='bx bx-money icon'></i>
                <h2>Today's Revenue</h2>
                <p><?= $today_total_booking ?></p>
            </div>
            <a href="setting.php" class="metric-link"> 
                <div class="metric-card" style="border-left-color: var(--second-color);">
                    <i class='bx bx-user-circle icon' style="color: var(--second-color);"></i>
                    <h2>Admin Account</h2>
                    <p>&nbsp;</p>
                    <div class="admin-info">Logged in as: <?= htmlspecialchars($logged_in_admin_email) ?></div>
                </div>
            </a>
            
        </div>

        <div class="data-table-section">
            <h2>Today's Bookings (<?= htmlspecialchars($filter_date) ?>)</h2>
            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Booking Time</th> 
                        <th>Reg. No</th>
                        <th>Customer Email</th>
                        <th>Pickup Date</th>
                        <th>Return Date</th>
                        <th>Total Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                    if ($bookings_list && mysqli_num_rows($bookings_list)) {
                        while ($row = mysqli_fetch_assoc($bookings_list)) {
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($row["rental_id"]) ?></td>
                                <td><?= htmlspecialchars(date('H:i:s', strtotime($row["booking_date"]))) ?></td>
                                <td><?= htmlspecialchars($row["registration_no"]) ?></td>
                                <td><?= htmlspecialchars($row["email"]) ?></td>
                                <td><?= htmlspecialchars($row["pickupdate"]) ?></td>
                                <td><?= htmlspecialchars($row["returndate"]) ?></td>
                                <td>₹<?= htmlspecialchars($row["price"]) ?></td>
                                <td>
                                    <a href="recipt.php?rental_id=<?= htmlspecialchars($row["rental_id"]) ?>" 
                                        class="btn-primary">
                                         <i class='bx bx-receipt' style="margin-right: 5px;"></i> View Receipt
                                    </a>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        // Colspan adjusted from 7 to 8 due to new 'Booking Time' column
                        echo '<tr><td colspan="8" style="text-align: center; padding: 25px; color: var(--text-muted);">No new bookings placed today.</td></tr>';
                    }
                ?>
                </tbody>
            </table>
        </div>
    <?php else: // Receipt View ?>
        <?php if (!$receipt_data): ?>
            <div style="text-align: center; padding: 50px;">
                <p style="font-size: 1.2rem; color: var(--main-color);">**Error:** No booking found with rental ID: **<?= htmlspecialchars($rental_id) ?>**</p>
                <a href="admin.php" class="btn-primary" style="margin-top: 20px;">
                    <i class='bx bx-arrow-back'></i> Back to Dashboard
                </a>
            </div>
        <?php else: ?>
            <div class="receipt-container">
                <h1>Booking Receipt</h1>
                <table class="receipt-table">
                    <tr><td class="label">Rental ID</td><td><?= htmlspecialchars($receipt_data['rental_id']) ?></td></tr>
                    <tr><td class="label">Booking Date</td><td><?= htmlspecialchars($receipt_data['booking_date']) ?></td></tr>
                    <tr><td class="label">Vehicle Reg. No</td><td><?= htmlspecialchars($receipt_data['registration_no']) ?></td></tr>
                    <tr><td class="label">Customer Email</td><td><?= htmlspecialchars($receipt_data['email']) ?></td></tr>
                    <tr><td class="label">Payment ID</td><td><?= htmlspecialchars($receipt_data['paymentid'] ?: 'N/A') ?></td></tr>
                    <tr><td class="label">Pickup Date</td><td><?= htmlspecialchars($receipt_data['pickupdate']) ?></td></tr>
                    <tr><td class="label">Return Date</td><td><?= htmlspecialchars($receipt_data['returndate']) ?></td></tr>
                    <tr><td class="label">Total Price</td><td>₹<?= htmlspecialchars($receipt_data['price']) ?></td></tr>
                </table>

                <div class="remarks-section">
                    <h3><i class='bx bx-note'></i> Rental Remarks</h3>
                    <div class="remarks-content"><?= htmlspecialchars($receipt_data['remarks'] ?: 'No remarks provided for this rental.') ?></div>
                </div>

                <div class="back-btn-container">
                    <a href="admin.php" class="btn-primary">
                        <i class='bx bx-arrow-back'></i> Back to Dashboard
                    </a>
                </div>
        <?php endif; ?>
    <?php endif; ?>
    </main>
</section>

<script>
// NOTE: The original viewReceipt JS function has been removed. 
// The link now points directly to recipt.php.

const brandToggleBtn = document.getElementById('brandToggle'); 
const sidebar = document.getElementById('sidebar');
const content = document.getElementById('content');
const body = document.body;
const themeToggleBtn = document.getElementById('theme-toggle-btn');
const themeIcon = document.getElementById('theme-icon');

/* --- Sidebar Toggle Logic --- */
function toggleSidebar(e) {
    const isOnDashboard = window.location.pathname.endsWith('admin.php') && !new URLSearchParams(window.location.search).has('rental_id');
    
    if (isOnDashboard) {
          e.preventDefault(); 
    } else {
        return; 
    }

    const isCollapsed = sidebar.classList.toggle('collapsed');
    content.classList.toggle('expanded', isCollapsed);
    localStorage.setItem('sidebarCollapsed', isCollapsed);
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
</script>
</body>
</html>