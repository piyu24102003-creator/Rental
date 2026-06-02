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

// --- BACKEND LOGIC: FETCH VEHICLES ---
$filterType = isset($_GET['veh_type']) ? strtolower($_GET['veh_type']) : 'all';
$searchRegNo = isset($_GET['search_regno']) ? trim($_GET['search_regno']) : '';

// Fetch vehicles by type
function fetchVehicles($conn, $type) {
    if ($type === 'car' || $type === 'bike') {
        $stmt = $conn->prepare("SELECT * FROM vehicals WHERE vehical_type = ? ORDER BY vehicalname ASC");
        $stmt->bind_param('s', $type);
    } else {
        $stmt = $conn->prepare("SELECT * FROM vehicals ORDER BY vehicalname ASC");
    }
    $stmt->execute();
    return $stmt->get_result();
}

// Search by registration number
function searchVehicleByRegNo($conn, $regNo) {
    $stmt = $conn->prepare("SELECT * FROM vehicals WHERE registration_no LIKE ? ORDER BY vehicalname ASC");
    $likeParam = "%" . $regNo . "%";
    $stmt->bind_param('s', $likeParam);
    $stmt->execute();
    return $stmt->get_result();
}

// Determine which result set to use for immediate search display
if ($searchRegNo !== '') {
    $vehiclesResult = searchVehicleByRegNo($conn, $searchRegNo);
} else {
    // If not searching, we don't need a combined result set, we fetch cars/bikes separately below
    $vehiclesResult = null; 
}

// Helper function to check if a link is active
function isActive($filename, $currentPage, $rental_id) {
    if ($filename === 'admin.php' && $rental_id == 0 && $currentPage === $filename) {
        return 'active'; 
    }
    return $currentPage === $filename ? 'active' : '';
}

// Ensure database connection is closed at the end of the script
register_shutdown_function(function() use ($conn) {
    if ($conn) {
        mysqli_close($conn);
    }
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>AdminHub - Update Vehicles</title>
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

    /* Card Specific */
    --card-bg: var(--gradient-surface);
    --reg-tag-bg: #333;
    --reg-tag-color: #fff;
    --input-bg: rgba(255,255,255,0.8);
    --input-border: rgba(0,0,0,0.2);
    --button-text-color: #fff;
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
    
    /* Card Specific */
    --card-bg: var(--gradient-surface);
    --reg-tag-bg: #555;
    --reg-tag-color: #fff;
    --input-bg: rgba(50, 50, 50, 0.8);
    --input-border: rgba(255,255,255,0.2);
    --button-text-color: #fff;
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
.side-menu li.active > a, .side-menu a:hover {
    background: var(--gradient-accent); /* Use Gradient */
    color: white;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.2); transform: none; 
}
#sidebar.collapsed .side-menu a .text { display: none; opacity: 0; pointer-events: none; }
#sidebar.collapsed .side-menu a { justify-content: center; padding: 12px 0; margin: 4px auto; width: 45px; overflow: hidden; }
#sidebar.collapsed .side-menu a i { margin-right: 0; }
#sidebar.collapsed .side-menu li.active > a { background: var(--gradient-accent); color: white; transform: none; }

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
    width: 100%; max-width: 1400px; margin: 0 auto;
    display: flex; flex-direction: column; gap: 30px;
}

.top-controls {
    display: flex; justify-content: space-between; align-items: center;
    padding: 0 40px; margin-bottom: 25px;   top: 0; z-index: 990;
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

/* Logout Button */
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

/* --- PAGE SPECIFIC: Search Form --- */
.search-filter-card {
    background: var(--gradient-surface);
    backdrop-filter: var(--blur-glass);
    border-radius: var(--border-radius);
    padding: 20px;
    border: 1px solid var(--border);
    box-shadow: 0 8px 20px var(--shadow-key);
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    align-items: center;
    justify-content: center;
    transition: background 0.3s ease, border-color 0.3s ease;
}

.search-filter-card label {
    font-weight: 600; color: var(--text-color); font-size: 0.95rem;
}

.search-filter-card input,
.search-filter-card select {
    padding: 10px; border-radius: 6px; 
    border: 1px solid var(--input-border); /* Use variable */
    background: var(--input-bg); /* Use variable */
    color: var(--text-color);
    outline: none; min-width: 200px;
    transition: border 0.3s, background 0.3s, color 0.3s;
}

/* --- PAGE SPECIFIC: Vehicle Grid --- */
.section-title {
    font-size: 1.5rem; font-weight: 700; color: var(--text-color);
    margin-bottom: 15px; border-left: 5px solid var(--main-color); padding-left: 10px;
}

.vehicle-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 25px;
}

.vehicle-card {
    background: var(--card-bg); /* Use variable */
    backdrop-filter: var(--blur-glass);
    border-radius: var(--border-radius);
    border: 1px solid var(--border);
    box-shadow: 0 8px 20px var(--shadow-key);
    padding: 15px;
    display: flex;
    flex-direction: column;
    transition: transform 0.3s, background 0.3s;
}
.vehicle-card:hover { transform: translateY(-5px); }

.card-img {
    width: 100%; height: 200px; border-radius: 12px; overflow: hidden; margin-bottom: 15px;
}
.card-img img {
    width: 100%; height: 100%; object-fit: cover;
}

.card-reg {
    display: inline-block; 
    background: var(--reg-tag-bg); /* Use variable */
    color: var(--reg-tag-color); /* Use variable */
    padding: 4px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: bold;
    align-self: flex-start; margin-bottom: 10px;
}

.card-title {
    font-size: 1.2rem; font-weight: 700; margin-bottom: 5px; color: var(--text-color);
}

.card-price {
    font-size: 1.5rem; font-weight: 800; color: var(--main-color); margin-bottom: 15px;
}
.card-price span { font-size: 0.9rem; font-weight: 500; color: var(--text-muted); }

.btn-update {
    background: var(--gradient-accent); /* Use Gradient */
    color: var(--button-text-color); /* Use variable */
    border: none;
    padding: 10px; border-radius: 6px; font-weight: 600; cursor: pointer;
    width: 100%; transition: transform 0.2s, box-shadow 0.2s, background 0.3s;
    text-align: center;
}
.btn-update:hover {
    background: var(--gradient-hover); /* Use Hover Gradient */
    transform: translateY(-2px); 
    box-shadow: 0 5px 15px rgba(254, 91, 61, 0.4);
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
    /* Mobile adjustments for buttons */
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
    .search-filter-card { flex-direction: column; align-items: stretch; }
    .search-filter-card input, .search-filter-card select { width: 100%; }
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
        <div class="head-title"><h1>Update Vehicles</h1></div>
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
        <form method="GET" class="search-filter-card" id="searchFilterForm">
            <div>
                <label for="search_regno">Search Reg No:</label>
                <input type="text" id="search_regno" name="search_regno" placeholder="e.g. GJ01AB1234" value="<?= htmlspecialchars($searchRegNo) ?>" autocomplete="off" />
            </div>
            
            <div>
                <label for="veh_type">Filter Type:</label>
                <select name="veh_type" id="veh_type" onchange="clearSearchAndSubmit()">
                    <option value="all" <?= ($filterType == 'all') ? 'selected' : '' ?>>All Vehicles</option>
                    <option value="car" <?= ($filterType == 'car') ? 'selected' : '' ?>>Cars</option>
                    <option value="bike" <?= ($filterType == 'bike') ? 'selected' : '' ?>>Bikes</option>
                </select>
            </div>

            <button type="submit" class="btn-update" style="width: auto; padding: 10px 25px;">Search</button>
        </form>

        <?php
        // 1. Handle Specific Search Results
        if ($searchRegNo !== '') {
            echo '<h2 class="section-title">Search Results for "' . htmlspecialchars($searchRegNo) . '"</h2>';
            if ($vehiclesResult && $vehiclesResult->num_rows > 0) {
                echo '<div class="vehicle-grid">';
                while ($row = $vehiclesResult->fetch_assoc()) {
                    ?>
                    <div class="vehicle-card">
                        <div class="card-img">
                                                        <img src="data:image/jpeg;base64,<?= $row["image"] ?>" alt="Vehicle Image">
                        </div>
                        <div class="card-reg"><?= htmlspecialchars($row["registration_no"]) ?></div>
                        <div class="card-title"><?= htmlspecialchars($row["vehicalname"]) ?></div>
                        <div class="card-price">₹<?= htmlspecialchars($row["price"]) ?> <span>/day</span></div>
                        <form action="update_veh-data.php" method="post">
                            <input type="hidden" name="registrationno" value="<?= htmlspecialchars($row["registration_no"]) ?>">
                            <input type="hidden" name="vehicle_name" value="<?= htmlspecialchars($row["vehicalname"]) ?>">
                            <input type="hidden" name="price" value="<?= htmlspecialchars($row["price"]) ?>">
                                                        <button type="submit" class="btn-update">Update Details</button>
                        </form>
                    </div>
                    <?php
                }
                echo '</div>';
            } else {
                echo '<p style="color: var(--text-muted);">No vehicles found matching that registration number.</p>';
            }
        }

        // 2. Handle Cars Display (If applicable, and not a successful search)
        if ($searchRegNo === '' && ($filterType === 'all' || $filterType === 'car')) {
            echo '<div id="cars">';
            echo '<h2 class="section-title">Cars</h2>';
            $result_cars = fetchVehicles($conn, 'car');
            if ($result_cars->num_rows > 0) {
                echo '<div class="vehicle-grid">';
                while ($row = $result_cars->fetch_assoc()) {
                    ?>
                    <div class="vehicle-card">
                        <div class="card-img">
                            <img src="data:image/jpeg;base64,<?= $row["image"] ?>" alt="Car Image">
                        </div>
                        <div class="card-reg"><?= htmlspecialchars($row["registration_no"]) ?></div>
                        <div class="card-title"><?= htmlspecialchars($row["vehicalname"]) ?></div>
                        <div class="card-price">₹<?= htmlspecialchars($row["price"]) ?> <span>/day</span></div>
                        <form action="update_veh-data.php" method="post">
                            <input type="hidden" name="registrationno" value="<?= htmlspecialchars($row["registration_no"]) ?>">
                            <button type="submit" class="btn-update">Update Details</button>
                        </form>
                    </div>
                    <?php
                }
                echo '</div>';
            } else {
                echo '<p style="color: var(--text-muted);">No cars available.</p>';
            }
            echo '</div>';
        }

        // 3. Handle Bikes Display (If applicable, and not a successful search)
        if ($searchRegNo === '' && ($filterType === 'all' || $filterType === 'bike')) {
            echo '<div id="bikes" style="margin-top: 30px;">';
            echo '<h2 class="section-title">Bikes</h2>';
            $result_bikes = fetchVehicles($conn, 'bike');
            if ($result_bikes->num_rows > 0) {
                echo '<div class="vehicle-grid">';
                while ($row = $result_bikes->fetch_assoc()) {
                    ?>
                    <div class="vehicle-card">
                        <div class="card-img">
                            <img src="data:image/jpeg;base64,<?= $row["image"] ?>" alt="Bike Image">
                        </div>
                        <div class="card-reg"><?= htmlspecialchars($row["registration_no"]) ?></div>
                        <div class="card-title"><?= htmlspecialchars($row["vehicalname"]) ?></div>
                        <div class="card-price">₹<?= htmlspecialchars($row["price"]) ?> <span>/day</span></div>
                        <form action="update_veh-data.php" method="post">
                            <input type="hidden" name="registrationno" value="<?= htmlspecialchars($row["registration_no"]) ?>">
                            <button type="submit" class="btn-update">Update Details</button>
                        </form>
                    </div>
                    <?php
                }
                echo '</div>';
            } else {
                echo '<p style="color: var(--text-muted);">No bikes available.</p>';
            }
            echo '</div>';
        }
        ?>
    </main>
</section>

<script>
const brandToggleBtn = document.getElementById('brandToggle'); 
const sidebar = document.getElementById('sidebar');
const content = document.getElementById('content');
const body = document.getElementById('body-main'); // Added ID to body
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

// Page Specific Logic
function clearSearchAndSubmit() {
    const form = document.getElementById('searchFilterForm');
    const searchInput = document.getElementById('search_regno');
    const vehTypeSelect = document.getElementById('veh_type');
    if(searchInput.value !== '') {
      searchInput.value = '';
    }
    let scrollTarget = 'content';
    if(vehTypeSelect.value === 'car') {
      scrollTarget = 'cars';
    } else if(vehTypeSelect.value === 'bike') {
      scrollTarget = 'bikes';
    }
    sessionStorage.setItem('scrollToSection', scrollTarget);
    form.submit();
}

window.addEventListener('load', () => {
    const targetId = sessionStorage.getItem('scrollToSection');
    if (targetId) {
      const targetElement = document.getElementById(targetId);
      if (targetElement) {
        targetElement.scrollIntoView({ behavior: 'smooth' });
      }
      sessionStorage.removeItem('scrollToSection');
    }
});
</script>
</body>
</html>