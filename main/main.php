<?php
session_start();

// --- INTEGRATED AJAX QUERY SUBMISSION LOGIC ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ajax_submit_query'])) {
    
    // Clean buffer to ensure valid JSON
    ob_clean(); 
    header('Content-Type: application/json');

    // Check if user is logged in
    if (!isset($_SESSION['sessionemail'])) {
        echo json_encode(['status' => 'error', 'message' => 'You must be logged in to send a query. Redirecting to login...', 'redirect' => 'login.php']);
        exit();
    }

    // Establish connection to your database
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "rental";

    $conn = new mysqli($servername, $username, $password, $dbname);

    if ($conn->connect_error) {
        echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
        exit();
    }

    // 1. Fetch Email directly from Session
    $email = $conn->real_escape_string($_SESSION['sessionemail']);

    // 2. Determine Name (Extract from email)
    $parts = explode("@", $email);
    $name = $conn->real_escape_string($parts[0]); 

    // 3. Get Query from POST data
    $query = $conn->real_escape_string($_POST['query_message']);

    if(empty($query)) {
        echo json_encode(['status' => 'error', 'message' => 'Query cannot be empty.']);
        exit();
    }

    // Insert
    $sql = "INSERT INTO contactus (name, email, query) VALUES ('$name', '$email', '$query')";
    
    if ($conn->query($sql) === TRUE) {
        echo json_encode(['status' => 'success', 'message' => 'Query sent successfully! We will contact you shortly.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database Error: ' . $conn->error]);
    }
    $conn->close();
    exit(); // Stop execution here for AJAX
}
// --- END QUERY LOGIC ---
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Car Rental</title>
    <link rel="shortcut icon" type="image/png" href="img/jeep.png" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@200;300;400;500;600;700;800;900&display=swap');
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600;700&display=swap');

:root {
    /* Light Theme Variables */
    --background: linear-gradient(to right, #b5b5b5 0%, #c7c7c7 40%, #d8d8d8 70%, #e8e8e8 100%);
    --main-color: #fe5b3d;
    --second-color: #ffac38;
    --text-color: #222222; 
    --text-secondary: rgba(34, 34, 34, 0.8);
    --text-muted: rgba(34, 34, 34, 0.6);
    --price-color-gray: #555555; 
    --gradient-primary: linear-gradient(to right, #8a8a8a 0%, #9e9e9e 40%, #afafaf 70%, #c0c0c0 100%);
    --button-hover-gradient: linear-gradient(135deg, #e54c2d 0%, #e59930 100%); 
    --gradient-surface: linear-gradient(135deg, rgba(255,255,255,0.4) 0%, rgba(230,230,230,0.5) 100%);
    --gradient-text: linear-gradient(135deg, #fe5b3d 0%, #ffac38 100%);
    --border: rgba(0, 0, 0, 0.1);
    --shadow-ambient: rgba(0, 0, 0, 0.05);
    --shadow-key: rgba(0, 0, 0, 0.1);
    --card-background: rgba(255, 255, 255, 0.9);
    --card-bg-gradient: linear-gradient(145deg, #e8e8e8 0%, #ffffff 100%);
    
    --card-shadow: 0 4px 15px rgba(0,0,0,0.1);
    --card-hover-shadow: 0 12px 35px rgba(150,150,150,0.3); 
    
    --card-border: 1px solid rgba(150, 150, 150, 0.3);
    --bikes-cars-bg: inset 0 0 50px rgba(90, 90, 90, 0.1);

    --blur-glass: blur(8px);
    --border-radius: clamp(12px, 2vw, 24px);
    --border-radius-small: 8px;
    --transition-smooth: cubic-bezier(0.4, 0, 0.2, 1);
    --font-primary: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
    
    /* Alert Colors */
    --alert-success-bg: #e6ffe6;
    --alert-success-color: #008000;
    --alert-error-bg: #ffe6e6;
    --alert-error-color: #cc0000;
    --alert-info-bg: #e6f7ff;
    --alert-info-color: #0052cc;
}

/* Dark Theme Variables */
body.dark-theme {
    --background: linear-gradient(to right, #1a1a1a 0%, #202020 40%, #292929 70%, #303030 100%);
    --text-color: #e8e8e8; 
    --text-secondary: rgba(232, 232, 232, 0.8);
    --text-muted: rgba(232, 232, 232, 0.6);
    --price-color-gray: #e0e0e0; 
    --gradient-primary: linear-gradient(to right, #a0a0a0 0%, #808080 40%, #707070 70%, #606060 100%); 
    
    --button-hover-gradient: linear-gradient(135deg, #e54c2d 0%, #e59930 100%); 
    
    --gradient-surface: linear-gradient(135deg, rgba(30, 30, 30, 0.6) 0%, rgba(45, 45, 45, 0.7) 100%);
    --border: rgba(255, 255, 255, 0.1);
    --shadow-ambient: rgba(0, 0, 0, 0.4);
    --shadow-key: rgba(0, 0, 0, 0.6);
    --card-background: rgba(30, 30, 30, 0.8);
    --card-bg-gradient: linear-gradient(145deg, #292929 0%, #222222 100%);
    
    --card-shadow: 0 4px 15px rgba(0,0,0,0.6); 
    --card-hover-shadow: 0 12px 35px rgba(0,0,0,0.9);
    
    --card-border: 1px solid rgba(100, 100, 100, 0.3);
    --bikes-cars-bg: inset 0 0 50px rgba(0, 0, 0, 0.3);

    --scrollbar-track: #292929;
    --scrollbar-thumb: var(--second-color);
    --scrollbar-thumb-border: 1px solid #1a1a1a;
    
    /* Dark Alert Colors */
    --alert-success-bg: #1f3f1f;
    --alert-success-color: #66ff66;
    --alert-error-bg: #3f1f1f;
    --alert-error-color: #ff6666;
    --alert-info-bg: #1f2f3f;
    --alert-info-color: #66b2ff;
}

/* Base Reset and Typography */
* {
    font-family: var(--font-primary);
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    scroll-padding-top: 2rem;
    scroll-behavior: smooth;
    list-style: none;
    text-decoration: none;
    color: var(--text-color);
}

::selection {
    background: var(--main-color);
    color: #fff;
}

/* Scrollbar Styling */
html::-webkit-scrollbar {
    width: 8px;
}
html::-webkit-scrollbar-track {
    background: #d8d8d8;
    border-radius: 4px;
}
html::-webkit-scrollbar-thumb {
    background: var(--second-color);
    border-radius: 4px;
    border: 1px solid #e8e8e8;
    box-shadow: 0 2px 6px rgba(254, 91, 61, 0.15);
}

body.dark-theme html::-webkit-scrollbar-track {
    background: var(--scrollbar-track);
}
body.dark-theme html::-webkit-scrollbar-thumb {
    background: var(--scrollbar-thumb);
    border: var(--scrollbar-thumb-border);
}

html::-webkit-scrollbar-thumb:hover {
    background: var(--main-color);
    box-shadow: 0 2px 8px rgba(254, 91, 61, 0.3);
}

/* Body and Sections */
body {
    min-height: 100vh;
    background: var(--background);
    color: var(--text-color);
    line-height: 1.6;
    overflow-x: hidden; 
    margin: 0;
    padding: 0;
    width: 100vw;
    box-sizing: border-box;
    transition: background 0.5s ease; 
}

main {
    max-width: 1400px;
    margin: 60px auto 3rem auto; 
    padding: 0 20px;
    box-sizing: border-box;
}

section {
    width: 100%;
    background: var(--card-background); 
    border-radius: var(--border-radius);
    box-shadow: 0 10px 20px var(--shadow-ambient);
    margin-bottom: 3rem;
    padding: 40px 30px;
    box-sizing: border-box;
    max-width: 100%;
    transition: background 0.5s ease, box-shadow 0.5s ease; 
}

/* Header */
header {
    position: fixed;
    width: 100vw;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 15px 40px; 
    backdrop-filter: var(--blur-glass);
    -webkit-backdrop-filter: var(--blur-glass);
    background: var(--gradient-primary);
    border-bottom: 2px solid transparent;
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    transition: background 0.5s ease, box-shadow 0.5s ease; 
}
header::before {
    content: '';
    position: absolute;
    inset: 0;
    background: var(--gradient-surface);
    pointer-events: none;
    opacity: 0.7;
    border-radius: 0; 
    transition: background 0.5s ease;
}
header::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: var(--main-color);
    opacity: 0.8;
    box-shadow: 0 0 10px var(--main-color);
}
.logo img {
    height: 42px;
    filter: drop-shadow(0 0 8px rgba(254, 91, 61, 0.4));
    transition: filter 0.3s var(--transition-smooth);
}
.logo:hover img {
    filter: drop-shadow(0 0 15px rgba(254, 91, 61, 0.7));
}

/* Navbar */
.navbar {
    display: flex;
    gap: 2rem;
    position: relative;
    z-index: 2;
}
.navbar a {
    font-size: 1rem;
    padding: 10px 20px;
    color: var(--text-muted); 
    font-weight: 500;
    letter-spacing: 0.025em;
    border-radius: 8px;
    transition: all 0.3s var(--transition-smooth);
    position: relative;
}
.navbar a::before {
    content: "";
    position: absolute;
    inset: 0;
    background: var(--gradient-surface);
    border-radius: 8px;
    opacity: 0;
    transition: opacity 0.3s var(--transition-smooth), background 0.5s ease;
}
.navbar a::after {
    content: "";
    width: 0;
    height: 3px;
    background: var(--main-color);
    position: absolute;
    bottom: -4px;
    left: 50%;
    transform: translateX(-50%);
    transition: width 0.4s ease;
    border-radius: 2px;
    box-shadow: 0 0 8px var(--main-color);
}
.navbar a:hover::before {
    opacity: 1;
}
.navbar a:hover {
    color: var(--text-color);
    transform: translateY(-2px);
    text-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
}
.navbar a:hover::after {
    width: 80%;
}
#menu-icon {
    font-size: 24px;
    cursor: pointer;
    z-index: 10001;
    display: none;
    background: var(--gradient-primary);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    filter: drop-shadow(0 0 8px rgba(254, 91, 61, 0.6));
}

.header-btn {
    position: relative;
    z-index: 2;
    display: flex; 
    align-items: center;
    gap: 1rem; 
}

#theme-toggle-btn {
    background: none;
    border: none;
    cursor: pointer;
    font-size: 1.5rem;
    transition: transform 0.3s ease, color 0.3s ease;
    padding: 8px;
    border-radius: 50%;
    color: var(--text-color); 
}

#theme-toggle-btn:hover {
    transform: scale(1.1);
    background: var(--gradient-surface);
}

/* Unified Button Styles */
.header-btn .btn,
.box .btn,
.card-view .btn {
    background: linear-gradient(to right, var(--main-color) 0%, var(--second-color) 100%); 
    color: #fff !important; 
    border: none;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.4s var(--transition-smooth); 
    box-shadow: 0 6px 20px rgba(254, 91, 61, 0.4); 
    position: relative;
    overflow: hidden;
    text-decoration: none; 
}

.header-btn .btn {
    border-radius: var(--border-radius-small);
    padding: 12px 20px;
    font-size: 0.95rem;
}
.box .btn {
    display: block;
    width: 100%;
    border-radius: 15px;
    padding: 12px 0;
}
/* Form Submit Button Style */
.card-view .btn {
    display: inline-block;
    border-radius: 20px;
    padding: 0.8rem 1.5rem;
    font-weight: 600;
    width: 100%;
    margin-top: 10px;
}

.header-btn .btn:hover,
.box .btn:hover,
.card-view .btn:hover {
    background: var(--button-hover-gradient); 
    transform: translateY(-2px); 
    box-shadow: 0 6px 20px rgba(254, 91, 61, 0.5); 
}

/* Alert Box Styles */
.alert-box {
    position: fixed; top: 80px; right: 20px; padding: 15px 25px; 
    border-radius: 8px; z-index: 1100; font-weight: 600; box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    display: none;
    color: #fff;
}
.alert-success { background-color: var(--alert-success-bg); color: var(--alert-success-color); border: 1px solid var(--alert-success-color); }
.alert-error { background-color: var(--alert-error-bg); color: var(--alert-error-color); border: 1px solid var(--alert-error-color); }
.alert-info { background-color: var(--alert-info-bg); color: var(--alert-info-color); border: 1px solid var(--alert-info-color); }

/* Home Section */
.home {
    width: 100%;
    min-height: 100vh;
    position: relative;
    background: url('img/home.png') no-repeat center right;
    background-size: cover;
    display: flex; 
    align-items: center; 
    justify-content: flex-start; 
    overflow: hidden;
}

.text {
    position: relative;
    z-index: 2;
    background: var(--card-background); 
    backdrop-filter: var(--blur-glass) !important;
    -webkit-backdrop-filter: var(--blur-glass) !important;
    padding: 3rem;
    border-radius: var(--border-radius);
    border: 2px solid transparent;
    background-clip: padding-box;
    box-shadow: 0 4px 20px var(--shadow-ambient);
    max-width: 600px;
    transition: background 0.5s ease, box-shadow 0.5s ease;
}
.text::before {
    content: '';
    position: absolute;
    inset: 0;
    padding: 2px;
    background: var(--gradient-primary);
    border-radius: inherit;
    mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    mask-composite: exclude;
    -webkit-mask-composite: xor;
    pointer-events: none;
    opacity: 0.8;
    transition: background 0.5s ease;
}
.text h1 {
    font-size: clamp(2.5rem, 6vw, 4rem);
    font-weight: 800;
    letter-spacing: 1px;
    margin-top: 0;
    margin-bottom: 1.5rem;
    line-height: 1.1;
    background: var(--gradient-text);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    filter: drop-shadow(0 0 20px rgba(254,91,61,0.4));
}
.text span {
    background: var(--gradient-primary); 
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
.text p {
    margin: 0.5rem 0 1rem;
    color: var(--text-secondary);
    font-size: 1.1rem;
    line-height: 1.6;
}

/* Section Headings */
.heading {
    text-align: center;
    margin-bottom: 4rem;
    max-width: 600px;
    margin-left: auto;
    margin-right: auto;
    position: relative;
}
.heading span {
    display: inline-block;
    font-weight: 600;
    text-transform: uppercase;
    background: var(--gradient-text);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    font-size: 0.9rem;
    letter-spacing: 0.15em;
    margin-bottom: 0.5rem;
    position: relative;
    filter: drop-shadow(0 0 10px rgba(254,91,61,0.4));
}
.heading span::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 3px;
    background: var(--gradient-text);
    border-radius: 2px;
    box-shadow: 0 0 10px rgba(254,91,61,0.6);
}
.heading h1 {
    font-size: clamp(1.8rem, 4vw, 2.5rem);
    font-weight: 700;
    background: var(--gradient-text);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin: 0;
    filter: drop-shadow(0 0 15px rgba(254,91,61,0.3));
}

.bikes-container, .cars-container {
    display: grid;
    grid-template-columns: repeat(auto-fit,minmax(300px,1fr));
    gap: 2rem;
    background: none; 
    padding: 0; 
    border-radius: var(--border-radius);
    box-shadow: none; 
    color: var(--text-color);
    transition: background 0.5s ease, box-shadow 0.5s ease;
}

/* Cards */
.box {
    background: var(--card-bg-gradient);
    border-radius: var(--border-radius-small);
    box-shadow: var(--card-shadow); 
    padding: 1rem;
    transition: transform 0.3s ease, background 0.5s ease, box-shadow 0.5s ease;
    position: relative;
}
.box:hover {
    transform: translateY(-10px);
    box-shadow: var(--card-hover-shadow); 
}
.box-img {
    width: 100%;
    height: 180px;
    border-radius: var(--border-radius-small);
    overflow: hidden;
    margin-bottom: 1rem;
}
.box-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    border-radius: var(--border-radius-small);
    transition: transform 0.5s ease;
}
.box:hover .box-img img {
    transform: scale(1.1);
    filter: brightness(1.05);
}
.box p {
    font-weight: 700;
    background: var(--gradient-surface);
    padding: 0.25rem 1rem;
    border-radius: 20px;
    display: inline-block;
    margin-bottom: 10px;
    border: var(--card-border);
    box-shadow: 0 2px 8px rgba(150, 150, 150, 0.2);
    color: var(--main-color);
    transition: background 0.5s ease, border 0.5s ease;
}
.box h3 {
    font-weight: 700;
    font-size: 1.3rem;
    margin-bottom: 0.5rem;
    color: var(--text-color);
}
.box h2 {
    font-size: 1.4rem;
    font-weight: 800;
    color: var(--price-color-gray); 
    margin-bottom: 1rem;
    transition: color 0.5s ease;
}
.box h2 span {
    font-weight: 500;
    font-size: 0.9rem;
    color: var(--text-secondary); 
}

/* Contact Section */
.contact-us .container {
    display: flex;
    gap: 2rem;
    align-items: stretch; /* Ensures both boxes are equal height */
    color: var(--text-color);
}

/* 50-50 Split Logic */
.iframe-container {
    flex: 1; /* Takes 50% */
    width: 50%;
}
.iframe-container iframe {
    width: 100%;
    height: 100%; /* Matches parent height */
    min-height: 450px;
    border-radius: var(--border-radius);
    border: none;
    box-shadow: 0 10px 30px var(--shadow-ambient);
    filter: brightness(1.05) contrast(1.05);
    transition: filter 0.5s ease;
}

body.dark-theme .iframe-container iframe {
    filter: brightness(0.8) contrast(1.1); 
}

.card-view {
    flex: 1; /* Takes 50% */
    width: 50%;
    background: var(--card-bg-gradient);
    padding: 2rem;
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.card-view h2 {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 1.5rem;
    background: var(--gradient-text);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* Query Form Styles */
/* Only TextArea Styling remains */
.card-view textarea {
    width: 100%;
    padding: 15px;
    border-radius: var(--border-radius-small);
    border: 1px solid rgba(150,150,150,0.3);
    background: rgba(255,255,255,0.5);
    font-family: var(--font-primary);
    font-size: 1rem;
    color: var(--text-color);
    outline: none;
    transition: border 0.3s ease, background 0.3s ease;
    margin-bottom: 1rem;
    resize: vertical;
    min-height: 200px; /* Made slightly taller since inputs are gone */
}

.card-view textarea:focus {
    border-color: var(--main-color);
    box-shadow: 0 0 8px rgba(254, 91, 61, 0.2);
    background: rgba(255,255,255,0.8);
}

/* Dark mode override for textarea */
body.dark-theme .card-view textarea {
    background: rgba(0,0,0,0.3);
    border: 1px solid rgba(100,100,100,0.3);
    color: var(--text-color);
}
body.dark-theme .card-view textarea:focus {
    background: rgba(0,0,0,0.5);
}


/* Responsive Design */
@media (max-width: 992px) {
    header {
        padding: 15px 20px;
    }
    main {
        margin-top: 120px;
        padding: 0 15px;
    }
    .bikes-container,
    .cars-container {
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        padding: 0; 
    }
    .contact-us .container {
        flex-direction: column; /* Stack on mobile */
    }
    .iframe-container, .card-view {
        width: 100%;
        flex: auto;
    }
    section {
        padding: 30px 15px;
    }
}
@media (max-width: 576px) {
    header {
        justify-content: space-around;
        gap: 0.5rem;
    }
    main {
        margin-top: 100px;
        padding: 0 10px;
    }
    .text {
        padding: 2rem 1rem;
        text-align: center; 
    }
    .header-btn {
        margin-left: 0; 
        gap: 0.5rem;
    }
}

    </style>
</head>
<body>
    
    <div id="alertBox" class="alert-box" role="alert"></div>

    <header>
        <a href="#home" class="logo"><img src="img/jeep.png" alt="Jeep Logo" /></a>
        <div class="bx bx-menu" id="menu-icon"></div>
        <nav>
            <ul class="navbar">
                <li><a href="#bikes">bikes</a></li>
                <li><a href="#cars">cars</a></li>
                <li><a href="#contact-us">contact-us</a></li>
                <li><a href="bookings.php">my bookings</a></li>
                <li><a href="updatedetails.php">update details</a></li>
                <li><a href="query.php">query</a></li>
            </ul>
        </nav>
        
        <div class="header-btn">
            <div class="theme-toggle">
                <button id="theme-toggle-btn" aria-label="Toggle Dark/Light Theme">
                    <i class='bx bxs-sun' id="theme-icon"></i>
                </button>
            </div>
            <a href="logout.php" class="logout-btn-top">
                <i class='bx bx-log-out'></i>
            </a>
        </div>
    </header>

    <main>
        <section class="home" id="home">
            <div class="text">
                <h1><span>looking </span>to<br />rent a vehicle</h1>
                <p>Start your adventure with our top-rated bikes and cars.</p>
            </div>
        </section>

        <section class="bikes" id="bikes">
            <div class="heading">
                <span>Best Services</span>
                <h1>Explore Our Top Bike Deals</h1>
            </div>
            <section class="bikes-container">
                <?php
                $conn = mysqli_connect("localhost", "root", "", "rental");
                if (!$conn) {
                    die("Connection failed: " . mysqli_connect_error());
                }
                $sql = "SELECT * FROM vehicals WHERE vehical_type = 'BIKE' AND stat = 'available'";
                $result = $conn->query($sql);
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $imageSrc = 'data:image/jpeg;base64,' . $row["image"];
                        
                        echo <<<HTML
                    <div class="box">
                        <div class="box-img">
                            <img src="$imageSrc" alt="Image of {$row["vehicalname"]}" />
                        </div>
                        <p>{$row["registration_no"]}</p>
                        <h3>{$row["vehicalname"]}</h3>
                        <h2>₹{$row["price"]}<span>/day</span></h2>
                        <form action="rental-form.php" method="post">
                            <input type="hidden" name="registrationno" value="{$row["registration_no"]}" />
                            <input type="hidden" name="vehicle_name" value="{$row["vehicalname"]}" />
                            <input type="hidden" name="price" value="{$row["price"]}" />
                            <input type="hidden" name="image_url" value="{$row["image"]}" />
                            <button type="submit" class="btn">RENT NOW</button>
                        </form>
                    </div>
                HTML;
                    }
                } else {
                    echo "<p>No available bikes.</p>";
                }
                $conn->close(); 
                ?>
            </section>
        </section>

        <section class="cars" id="cars">
            <div class="heading">
                <span>Best Services</span>
                <h1>Explore Our Top Car Deals</h1>
            </div>
            <section class="cars-container">
                <?php
                $conn = mysqli_connect("localhost", "root", "", "rental");
                if (!$conn) {
                    die("Connection failed: " . mysqli_connect_error());
                }
                $sql = "SELECT * FROM vehicals WHERE vehical_type = 'CAR' AND stat = 'available'";
                $result = $conn->query($sql);
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $imageSrc = 'data:image/jpeg;base64,' . $row["image"];

                        echo <<<HTML
                    <div class="box">
                        <div class="box-img">
                            <img src="$imageSrc" alt="Image of {$row["vehicalname"]}" />
                        </div>
                        <p>{$row["registration_no"]}</p>
                        <h3>{$row["vehicalname"]}</h3>
                        <h2>₹{$row["price"]}<span>/day</span></h2>
                        <form action="rental-form.php" method="post">
                            <input type="hidden" name="registrationno" value="{$row["registration_no"]}" />
                            <input type="hidden" name="vehicle_name" value="{$row["vehicalname"]}" />
                            <input type="hidden" name="price" value="{$row["price"]}" />
                            <input type="hidden" name="image_url" value="{$row["image"]}" />
                            <button type="submit" class="btn">RENT NOW</button>
                        </form>
                    </div>
                HTML;
                    }
                } else {
                    echo "<p>No available cars.</p>";
                }
                $conn->close();
                ?>
            </section>
        </section>

        <section class="contact-us" id="contact-us">
            <div class="container">
                <div class="iframe-container">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3691.7171799064013!2d73.3608401104369!3d22.28870074323183!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x395fda2400192473%3A0xc319c9237f2928e8!2sParul%20University!5e0!3m2!1sen!2sin!4v1711806726519!5m2!1sen!2sin" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
                <div class="card-view">
                    <h2>Send us a Query</h2>
                    <form id="queryForm" method="POST">
                        <input type="hidden" name="ajax_submit_query" value="1">
                        <textarea name="query_message" id="query_message" placeholder="Type your query here..." required></textarea>
                        <button type="submit" id="submitQueryBtn" class="btn">Submit Query</button>
                    </form>
                </div>
            </div>
        </section>
    </main>
    
    <script>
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

        /* --- AJAX Query Submission --- */
        $(document).ready(function() {
            $('#queryForm').submit(function(e) {
                e.preventDefault(); // Prevent default page reload

                const submitBtn = $('#submitQueryBtn');
                const originalBtnText = submitBtn.text();
                const queryText = $('#query_message').val().trim();

                if(queryText === "") {
                    showAlert("Please enter a message.", "error");
                    return;
                }

                // 1. Trigger IMMEDIATE Alert
                showAlert('Sending query... Please wait.', 'info');
                
                // Disable button
                submitBtn.prop('disabled', true).text('Processing...');

                $.ajax({
                    url: 'main.php', 
                    type: 'POST',
                    data: $(this).serialize(),
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            // 2. Show SUCCESS Alert
                            showAlert(response.message, 'success');
                            $('#queryForm')[0].reset();
                            
                            // 3. REFRESH Page after 1.5s
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            // Handle Error
                            showAlert(response.message, 'error');
                            submitBtn.prop('disabled', false).text(originalBtnText);
                            
                            if(response.redirect) {
                                setTimeout(function() {
                                    window.location.href = response.redirect;
                                }, 2000);
                            }
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error(error);
                        showAlert('Network Error: Failed to connect to server.', 'error');
                        submitBtn.prop('disabled', false).text(originalBtnText);
                    }
                });
            });
        });

        /* --- Existing Theme & Menu Scripts --- */
        const themeToggleBtn = document.getElementById('theme-toggle-btn');
        const themeIcon = document.getElementById('theme-icon');
        const body = document.body;

        // Check for saved theme preference on load
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark') {
            body.classList.add('dark-theme');
            themeIcon.classList.remove('bxs-sun');
            themeIcon.classList.add('bxs-moon');
        } else if (savedTheme === 'light') {
             body.classList.remove('dark-theme');
             themeIcon.classList.remove('bxs-moon');
             themeIcon.classList.add('bxs-sun');
        }

        themeToggleBtn.addEventListener('click', () => {
            themeIcon.classList.add('bx-spin');
            setTimeout(() => {
                if (body.classList.contains('dark-theme')) {
                    body.classList.remove('dark-theme');
                    themeIcon.classList.remove('bxs-moon');
                    themeIcon.classList.add('bxs-sun');
                    localStorage.setItem('theme', 'light');
                } else {
                    body.classList.add('dark-theme');
                    themeIcon.classList.remove('bxs-sun');
                    themeIcon.classList.add('bxs-moon');
                    localStorage.setItem('theme', 'dark');
                }
                setTimeout(() => {
                    themeIcon.classList.remove('bx-spin');
                }, 300); 
            }, 50); 
        });

        const menuIcon = document.getElementById('menu-icon');
        const navbar = document.querySelector('.navbar');

        if (menuIcon && navbar) {
             menuIcon.onclick = () => {
                menuIcon.classList.toggle('bx-x');
                navbar.classList.toggle('active');
            }
        }
    </script>
</body>
</html>