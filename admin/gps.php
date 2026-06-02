<?php
// 1. SESSION MANAGEMENT AND AUTHENTICATION CHECK
session_start();

// Centralized Redirect Logic (Ensure only logged-in admins can access)
if (!isset($_SESSION['admin_email']) && !isset($_COOKIE['admin_login_email'])) {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['admin_email']) && isset($_COOKIE['admin_login_email'])) {
    // Restore session via "remember me" cookie
    $_SESSION['admin_email'] = $_COOKIE['admin_login_email'];
}

// --- 2. CONFIGURATION ---
$currentPage = basename($_SERVER['PHP_SELF']);

// Central point for simulation (Vadodara, Gujarat - based on provided SQL file context)
const CENTER_LAT = 22.3072; 
const CENTER_LNG = 73.1812;
const LAT_RANGE = 0.05; // Max latitude spread
const LNG_RANGE = 0.07; // Max longitude spread

function generateRandomCoordinate($base, $range_degree) {
    // Generates a random coordinate within +/- $range_degree of the base
    $random_offset = ($range_degree * 2 * (mt_rand(0, 1000) / 1000)) - $range_degree;
    return $base + $random_offset;
}

// Helper function to check if a link is active
function isActive($filename, $currentPage, $rental_id = 0) {
    return $currentPage === $filename ? 'active' : '';
}

// --- 3. DATABASE CONNECTION & DATA FETCHING ---

// Database Credentials
$host = "localhost";
$username = "root";
$password = ""; 
$database = "rental"; 

$conn = mysqli_connect($host, $username, $password, $database);
if (!$conn) {
    error_log("Database Connection failed: " . mysqli_connect_error());
    die("A critical server error occurred. Please check database connection settings.");
}

// SQL Query: Fetch registration number and status from vehicals
$sql = "SELECT registration_no, stat FROM vehicals ORDER BY registration_no ASC"; 
$result = mysqli_query($conn, $sql);
$vehicles_data = [];
$debug_message = ""; 

if ($result) {
    if (mysqli_num_rows($result) > 0) {
        while($row = mysqli_fetch_assoc($result)) {
            $vehicles_data[] = [
                'reg' => htmlspecialchars($row['registration_no'] ?? 'N/A'),
                'lat' => generateRandomCoordinate(CENTER_LAT, LAT_RANGE), 
                'lng' => generateRandomCoordinate(CENTER_LNG, LNG_RANGE),
                'status' => htmlspecialchars($row['stat'] ?? 'Unknown Status') 
            ];
        }
        mysqli_free_result($result); 
    }
} else {
    // Database query failed
    $debug_message = "<p style='color: red;'>Database Query Error: " . htmlspecialchars(mysqli_error($conn)) . "</p>";
}

mysqli_close($conn);

// Convert PHP data to JSON for JavaScript map use
$vehicles_json = json_encode($vehicles_data);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>GPS Tracking | Car Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />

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
    --input-bg: rgba(255, 255, 255, 0.9);
    --card-bg-light: rgba(255, 255, 255, 0.9);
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
    --input-bg: rgba(45, 45, 45, 0.9);
    --card-bg-light: rgba(45, 45, 45, 0.9);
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
* { box-sizing: border-box; }
a { text-decoration: none; color: inherit; }

/* --- Sidebar Styles (Consistent with admin.php) --- */
#sidebar {
    height: 100vh; width: var(--sidebar-width); position: fixed; left: 0; top: 0;
    background: var(--sidebar-bg); 
    padding: 20px 0; box-shadow: 2px 0 15px var(--shadow-key);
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
    background: var(--gradient-accent); 
    color: white;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.2); transform: none; 
}
#sidebar.collapsed .side-menu a .text { display: none; opacity: 0; pointer-events: none; }
#sidebar.collapsed .side-menu a { justify-content: center; padding: 12px 0; margin: 4px auto; width: 45px; overflow: hidden; }
#sidebar.collapsed .side-menu li.active > a { background: var(--gradient-accent); color: white; transform: none; }
#sidebar.collapsed .side-menu li.active > a i { color: white; }

/* --- Content & Main Styles (Consistent with admin.php) --- */
#content {
    margin-left: var(--sidebar-width); min-height: 100vh; padding: 40px; box-sizing: border-box;
    width: calc(100vw - var(--sidebar-width));
    transition: margin-left var(--transition-duration) var(--transition-smooth), width var(--transition-duration) var(--transition-smooth);
    position: relative;
    display: flex; flex-direction: column; 
    /* The main content area should align items to the start or use its default flow */
}
#content.expanded {
    margin-left: var(--sidebar-collapsed-width);
    width: calc(100vw - var(--sidebar-collapsed-width));
}

main {
    width: 100%; /* Changed to 100% to fill available space */
    max-width: 1400px; /* Added max-width for consistency with admin.php */
    margin: 0 auto; 
    padding: 0;
    background: transparent; border: none; box-shadow: none; 
}

/* Header and Controls */
.top-controls {
    display: flex; 
    justify-content: space-between; 
    align-items: center;
    width: 100%; /* Ensure it spans the full width of #content padding */
    padding: 0 0px; /* Removed horizontal padding here; let #content handle it */
    margin-bottom: 25px; 
    /* Removed position: sticky, top: 0, z-index: 990 */
    background: transparent;
}

.head-title { flex-grow: 1; text-align: left; /* Aligned left for better flow */ }
.head-title h1 {
    font-size: 2rem; color: var(--text-color); font-weight: 800; margin: 0;
    letter-spacing: 1px;
    text-shadow: 0 1px 2px var(--shadow-ambient);
}

.action-buttons {
    display: flex;
    align-items: center;
    gap: 15px; 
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
    gap: 6px; 
    font-size: 0.95rem;
}
.logout-btn-top:hover { 
    background: var(--gradient-hover); 
    transform: translateY(-1px);
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.6);
}

/* --- ADMIN CARD STRUCTURE STYLES (For consistency with admin.php) --- */
.table-data {
    display: flex;
    flex-direction: column; 
    gap: 30px; 
    margin-top: 0; /* Remove redundant margin */
    width: 100%;
}
.order { 
    background: var(--gradient-surface); 
    backdrop-filter: var(--blur-glass);
    border: 1px solid var(--border);
    border-radius: var(--border-radius);
    box-shadow: 0 8px 20px var(--shadow-key); 
    padding: 25px;
}
.order .head {
    display: flex;
    align-items: center;
    justify-content: space-between; 
    margin-bottom: 18px;
    border-left: 4px solid var(--main-color); 
    padding-left: 10px;
}
.order .head h3 {
    margin: 0; 
    font-size: 1.5rem; 
    font-weight: 700; 
    color: var(--text-color);
}
/* GPS SPECIFIC STYLES */
#map {
    height: 450px;
    width: 100%;
    border-radius: var(--border-radius-small);
    box-shadow: 0 2px 8px var(--shadow-key);
}

/* Search Box and Input/Button Styling */
.search-box { margin-bottom: 18px; display: flex; gap: 12px; }
.search-box input { 
    flex: 1; padding: 12px 14px; border-radius: var(--border-radius-small); 
    border: 1px solid var(--border); background: var(--input-bg); 
    color: var(--text-color); font-size: 1rem;
    transition: border-color 0.3s;
}
.search-box input:focus { border-color: var(--main-color); outline: none; }

.search-box button {
    padding: 12px 20px; border: none; border-radius: var(--border-radius-small);
    background: var(--gradient-accent); color: #fff; cursor: pointer;
    font-weight: 600; transition: all 0.3s;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.4);
}
.search-box button:hover { 
    background: var(--gradient-hover); 
    transform: translateY(-1px);
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.6);
}

/* Vehicle Cards List */
.vehicle-cards {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 20px;
    margin-top: 10px;
}
.vehicle-card {
    background: var(--card-bg-light); border-radius: 10px; padding: 18px;
    box-shadow: 0 3px 8px var(--shadow-ambient); transition: all 0.2s;
    border: 1px solid var(--border);
    color: var(--text-color);
}
.vehicle-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px var(--shadow-key); }

.vehicle-card h4 { margin: 0 0 10px; font-size: 1.2rem; color: var(--text-color); }
.vehicle-card p { margin: 6px 0; color: var(--text-secondary); font-size: 0.95rem; }

.vehicle-card button {
    margin-top: 12px; padding: 10px 16px; 
    background: var(--gradient-accent); 
    color: #fff; border: none; border-radius: 6px; cursor: pointer; width: 100%;
    font-weight: 600; transition: all 0.3s;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.4); 
}
.vehicle-card button:hover { 
    background: var(--gradient-hover); 
    transform: translateY(-1px); 
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.6); 
}


/* --- Media Queries (Consistent with admin.php) --- */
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
    .top-controls { 
        justify-content: space-between; 
        padding: 0; 
        max-width: 100%;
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
        <div class="head-title"><h1>Vehicle GPS Tracking</h1></div>
        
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
    
    <?php echo $debug_message; ?>

    <main>
        <div class="table-data">
            <div class="order">
                <div class="head">
                    <h3> GPS Locations </h3>
                </div>
                <p style="color: var(--text-muted); margin-bottom: 20px;">
                   
                </p>
                <div class="search-box">
                    <input type="text" id="vehicleSearch" placeholder="Enter vehicle registration (e.g. GJ06AB1234)" />
                    <button onclick="searchVehicle()">Search</button>
                </div>
                <div id="map"></div>
            </div>

            <div class="order">
                <div class="head">
                    <h3>All Tracked Vehicles (<?= count($vehicles_data) ?>)</h3>
                </div>
                <div class="vehicle-cards" id="vehicleCards">
                    <?php if (empty($vehicles_data)): ?>
                        <p style="grid-column: 1 / -1; text-align: center; color: var(--text-muted); padding: 20px;">No vehicles were found in the database table **`vehicals`** to track.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</section>
    
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
    // Use PHP to pass dynamic data to JavaScript
    const vehicles = <?php echo $vehicles_json; ?>;

    // Initialize map centered on the constant location
    const map = L.map('map').setView([<?= CENTER_LAT ?>, <?= CENTER_LNG ?>], 12);

    // Add OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    const vehicleMarkers = {};
    const cardsContainer = document.getElementById("vehicleCards");

    // Function to create vehicle card
    function createVehicleCard(vehicle) {
        const card = document.createElement("div");
        card.className = "vehicle-card";
        card.innerHTML = `
            <h4>${vehicle.reg}</h4>
            <p><b>Latitude:</b> ${vehicle.lat.toFixed(5)}</p>
            <p><b>Longitude:</b> ${vehicle.lng.toFixed(5)}</p>
            <p><b>Status:</b> ${vehicle.status}</p>
            <button onclick="locateVehicle('${vehicle.reg}')">Locate on Map</button>
        `;
        cardsContainer.appendChild(card);
    }

    // Add markers to map and create vehicle cards
    vehicles.forEach(vehicle => {
        if (vehicle.lat && vehicle.lng) {
            const marker = L.marker([vehicle.lat, vehicle.lng]).addTo(map)
                .bindPopup(`<b>Vehicle:</b> ${vehicle.reg}<br><b>Status:</b> ${vehicle.status}`);
            vehicleMarkers[vehicle.reg] = marker;
        }
        createVehicleCard(vehicle);
    });

    // Search and locate functions
    function searchVehicle() {
        const query = document.getElementById("vehicleSearch").value.trim().toUpperCase();
        if (vehicleMarkers[query]) {
            locateVehicle(query);
        } else {
            alert("Vehicle not found! Please check the registration number.");
        }
    }
    function locateVehicle(reg) {
        const marker = vehicleMarkers[reg];
        if (marker) {
            map.setView(marker.getLatLng(), 15);
            marker.openPopup();
        }
    }
    
    // --- Sidebar and Theme Toggle Logic ---
    const brandToggleBtn = document.getElementById('brandToggle'); 
    const sidebar = document.getElementById('sidebar');
    const content = document.getElementById('content');
    const body = document.body;
    const themeToggleBtn = document.getElementById('theme-toggle-btn');
    const themeIcon = document.getElementById('theme-icon');
    
    function isMobileView() {
        return window.innerWidth < 768;
    }

    function toggleSidebar(e) {
        if (e && e.preventDefault) {
            e.preventDefault(); 
        }
        
        const isCollapsed = sidebar.classList.toggle('collapsed');
        content.classList.toggle('expanded', isCollapsed);
        localStorage.setItem('sidebarCollapsed', isCollapsed);
        
        // CRITICAL: Force Leaflet map to recalculate size after the sidebar transition
        // This prevents the map tiles from failing to render properly
        setTimeout(() => { map.invalidateSize(); }, 300);
    }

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
        /* 1. Theme Setup */
        const savedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        
        if (savedTheme) {
            applyTheme(savedTheme);
        } else if (prefersDark) {
            applyTheme('dark');
        } else {
            applyTheme('light'); 
        }

        themeToggleBtn.addEventListener('click', toggleTheme);
        
        /* 2. Sidebar Setup */
        if (isMobileView()) {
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

        // Bind the toggle function to the brand link click event
        brandToggleBtn.addEventListener('click', (e) => {
            // Prevent default link action on desktop to allow toggle
            if (!isMobileView()) { 
                e.preventDefault(); 
                toggleSidebar();
            }
        });
        
        // Re-render map after initial load to fix any initial size issues
        setTimeout(() => { map.invalidateSize(); }, 50);
    });
</script>
</body>
</html>