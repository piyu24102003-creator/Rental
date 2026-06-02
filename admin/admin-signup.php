<?php
session_start();
$error_message = "";
$admin_name = "";
$admin_email = "";

// Check if the signup form is submitted
if (isset($_POST['signup'])) {
    // Retrieve the form data
    $admin_name = $_POST['name'];
    $admin_email = $_POST['email'];
    $admin_password = $_POST['password'];
    
    // Database connection parameters
    $servername = "localhost";
    $username = "root"; // Replace with your MySQL username
    $password = ""; // Replace with your MySQL password
    $dbname = "rental"; // Replace with your database name

    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
        // Log the error securely
        error_log("Database Connection failed: " . $conn->connect_error);
        // Display a safe error message
        die("A critical server error occurred. Please contact support.");
    }
    
    // Prepare SQL statement to insert admin data into the database (Using prepared statement for security)
    $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
    
    // Use prepared statement
    $stmt = $conn->prepare("INSERT INTO admin (name, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $admin_name, $admin_email, $hashed_password);

    if ($stmt->execute()) {
        // Registration successful, redirect to login page
        // Set success message to display on the login page
        $_SESSION['success_message'] = "Registration successful. Please log in with your new account.";
        header("Location: index.php");
        exit();
    } else {
        // Error in registration, set error message based on the specific issue
        if ($conn->errno == 1062) { // Error code for duplicate entry
            $error_message = "Email address already exists. Please use a different email.";
        } else {
            $error_message = "Error occurred while registering. Please try again later. (" . $conn->error . ")";
        }
    }

    // Close statement and connection
    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Sign Up</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
    <style>
/* --- 🎨 Color Palette and Variables (LIGHT THEME from admin.php) --- */
:root {
    --background: linear-gradient(to right, #b5b5b5 0%, #c7c7c7 40%, #d8d8d8 70%, #e8e8e8 100%);
    --main-color: #fe5b3d;
    --second-color: #ffac38;
    --text-color: #222222; 
    --text-secondary: rgba(34, 34, 34, 0.8);
    --text-muted: rgba(34, 34, 34, 0.6);
    --gradient-accent: linear-gradient(135deg, var(--main-color) 0%, var(--second-color) 100%);
    --gradient-hover: linear-gradient(135deg, #e54c2d 0%, #e59930 100%); 
    --gradient-surface: linear-gradient(135deg, rgba(255,255,255,0.4) 0%, rgba(230,230,230,0.5) 100%);
    --border: rgba(0, 0, 0, 0.1);
    --shadow-key: rgba(0, 0, 0, 0.1);
    --blur-glass: blur(8px);
    --border-radius: clamp(12px, 2vw, 24px);
    --border-radius-small: 8px;
    --transition-duration: 0.4s;
    
    /* Input/Form specific colors */
    --input-bg: rgba(255, 255, 255, 0.8); 
    --input-border: var(--border);
    --error-color: #e74c3c;
    --link-color: var(--main-color);
}

/* --- 🌙 Dark Theme Variables (from admin.php) --- */
body.dark-theme {
    --background: linear-gradient(to right, #1a1a1a 0%, #202020 40%, #292929 70%, #303030 100%);
    --text-color: #e8e8e8;
    --text-secondary: rgba(232, 232, 232, 0.8);
    --text-muted: rgba(232, 232, 232, 0.6);
    --gradient-surface: linear-gradient(135deg, rgba(40, 40, 40, 0.6) 0%, rgba(55, 55, 55, 0.7) 100%);
    --border: rgba(255, 255, 255, 0.1);
    --shadow-key: rgba(0, 0, 0, 0.5);
    
    /* Input/Form specific colors for dark theme */
    --input-bg: rgba(50, 50, 50, 0.9);
    --input-border: rgba(255, 255, 255, 0.2);
}

/* --- Base/Layout Styles --- */
body {
    font-family: 'Inter', sans-serif;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    margin: 0;
    background: var(--background); 
    color: var(--text-color);
    transition: background var(--transition-duration) ease, color var(--transition-duration) ease;
    position: relative; /* For the theme button positioning */
}

.container {
    text-align: center;
    padding: 20px;
    width: 100%;
}

/* Theme Toggle Button (Copied from admin.php) */
#theme-toggle-btn {
    position: absolute;
    top: 20px;
    right: 20px;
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
    box-shadow: 0 2px 5px var(--shadow-key);
    z-index: 100;
}

#theme-toggle-btn:hover {
    box-shadow: 0 4px 10px var(--shadow-key);
    transform: scale(1.05);
}


/* --- Card (Sign Up Box) Styles --- */
.card {
    width: 100%;
    max-width: 450px; 
    margin: 0 auto;
    background: var(--gradient-surface); 
    backdrop-filter: var(--blur-glass);
    border: 1px solid var(--border);
    border-radius: var(--border-radius);
    padding: 30px 40px;
    box-shadow: 0 10px 30px var(--shadow-key);
    transition: transform 0.3s, box-shadow 0.3s, background var(--transition-duration) ease, border var(--transition-duration) ease;
}

.card:hover {
    transform: translateY(-5px); 
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
}

.card h2 {
    font-size: 2rem;
    font-weight: 800;
    color: var(--text-color);
    margin-bottom: 30px;
    letter-spacing: 0.5px;
    position: relative;
}

.card h2::after {
    content: '';
    display: block;
    width: 60px;
    height: 4px;
    background: var(--gradient-accent);
    margin: 10px auto 0;
    border-radius: 2px;
}

/* --- Form Styles --- */
.signup-form {
    display: flex;
    flex-direction: column;
}

.signup-form label {
    margin-bottom: 8px;
    font-weight: 600;
    text-align: left;
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.signup-form input {
    padding: 12px 15px;
    margin-bottom: 20px;
    border: 1px solid var(--input-border);
    border-radius: var(--border-radius-small);
    background-color: var(--input-bg); 
    color: var(--text-color);
    font-size: 1rem;
    transition: border-color 0.3s, box-shadow 0.3s, background-color var(--transition-duration) ease;
}

.signup-form input:focus {
    outline: none;
    border-color: var(--main-color);
    box-shadow: 0 0 0 3px rgba(254, 91, 61, 0.3);
}

/* Gradient Button Style */
.signup-form button {
    padding: 12px;
    background: var(--gradient-accent); 
    color: #fff;
    border: none;
    border-radius: var(--border-radius-small);
    cursor: pointer;
    font-weight: 700;
    font-size: 1rem;
    transition: background 0.3s, transform 0.2s, box-shadow 0.3s;
    box-shadow: 0 4px 15px rgba(254, 91, 61, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
}

.signup-form button:hover {
    background: var(--gradient-hover); 
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(254, 91, 61, 0.6);
}

.login-link {
    color: var(--link-color);
    text-decoration: none;
    font-weight: 600;
    margin-top: 25px;
    display: inline-block;
    font-size: 0.9rem;
    transition: color 0.3s;
}

.login-link:hover {
    color: var(--second-color);
    text-decoration: underline;
}

.error-message {
    color: var(--error-color); 
    margin-top: 15px;
    font-weight: 600;
    padding: 10px;
    border: 1px solid var(--error-color);
    background: rgba(231, 76, 60, 0.1);
    border-radius: var(--border-radius-small);
}

/* Responsive adjustments */
@media (max-width: 600px) {
    .card {
        margin: 20px;
        width: calc(100% - 40px);
        padding: 25px 20px;
    }
    #theme-toggle-btn {
        top: 10px;
        right: 10px;
    }
}
    </style>
</head>
<body>
    <button id="theme-toggle-btn" aria-label="Toggle Dark/Light Theme">
        <i class='bx bxs-sun' id="theme-icon"></i>
    </button>
<div class="container">
    <div class="card">
        <h2>Admin Sign Up</h2>
        <form action="" method="post" class="signup-form">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" required value="<?= htmlspecialchars($admin_name) ?>">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?= htmlspecialchars($admin_email) ?>">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <button type="submit" name="signup">
                <i class='bx bx-user-plus' style='margin-right: 5px;'></i> Create Account
            </button>
        </form>
        <?php if(!empty($error_message)): ?>
            <p class="error-message"><?= htmlspecialchars($error_message); ?></p>
        <?php endif; ?>
        <a href="index.php" class="login-link">Already have an account?Login</a>
    </div>
</div>

<script>
/* --- Theme Toggle Logic (Copied from admin.php) --- */
const body = document.body;
const themeToggleBtn = document.getElementById('theme-toggle-btn');
const themeIcon = document.getElementById('theme-icon');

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
    // 1. Theme Setup
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        applyTheme(savedTheme);
    } else {
        // Default to light if no preference is saved
        applyTheme('light'); 
    }

    themeToggleBtn.addEventListener('click', toggleTheme);
});
</script>
</body>
</html>