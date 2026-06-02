<?php
// Start the session
session_start();

// 1. Check if the user is already logged in, redirect if true
if (isset($_SESSION['sessionemail'])) {
    header("Location: main.php");
    exit();
}

$error_message = ""; 
$user_email = ""; 
// NOTE: Assuming success messages for user registration come from 'user-signup.php'
$success_message = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
unset($_SESSION['success_message']); // Clear the message after displaying

// Check if the login form is submitted
if (isset($_POST['login'])) {
    // Retrieve and sanitize the email and password from the form
    $user_email = trim($_POST['email']); 
    $user_password = $_POST['password'];
    $remember_me = isset($_POST['remember_me']); 

    // --- Database connection parameters ---
    $servername = "localhost";
    $username = "root"; 
    $password = ""; 
    $dbname = "rental"; 

    // Create connection
    // NOTE: Using mysqli procedural style connection for consistency with previous user-provided code, though object-oriented is used here for statement preparation.
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
        error_log("Connection failed: " . $conn->connect_error);
        die("A critical server error occurred. Please contact support.");
    }

    // Prepare SQL statement to fetch user data
    // The table name is set to 'users' based on your previous user login code.
    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    
    // Check if preparation succeeded before binding/executing
    if ($stmt) {
        $stmt->bind_param("s", $user_email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            
            // Verify password against the hashed value in the database
            if (password_verify($user_password, $row['password'])) {
                // Authentication successful
                $_SESSION['sessionemail'] = $user_email;
                $_SESSION['user_id'] = $row['user_id']; // Assuming a user_id column exists
                
                // Handle 'Remember Me' cookie
                if ($remember_me) {
                    $cookie_expiration = time() + (86400 * 30); // 30 days
                    setcookie('user_login_email', $user_email, $cookie_expiration, "/"); 
                }

                $stmt->close();
                $conn->close();
                header("Location: main.php");
                exit();
            } else {
                $error_message = "Incorrect email or password. Please try again.";
            }
        } else {
            // Use generic error for security
            $error_message = "Incorrect email or password. Please try again.";
        }
        $stmt->close();
    } else {
        error_log("SQL Prepare Error: " . $conn->error);
        $error_message = "A database error occurred. Please try again.";
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
    <style>
/* --- 🎨 Color Palette and Variables (LIGHT THEME from admin.php) --- */
:root {
    --background: linear-gradient(to right, #b5b5b5 0%, #c7c7c7 40%, #d8d8d8 70%, #e8e8e8 100%);
    --main-color: #fe5b3d; /* Red/Orange Primary */
    --second-color: #ffac38; /* Yellow/Orange Secondary */
    --text-color: #222222; 
    --text-secondary: rgba(34, 34, 34, 0.8);
    --text-muted: rgba(34, 34, 34, 0.6);
    --gradient-accent: linear-gradient(135deg, var(--main-color) 0%, var(--second-color) 100%);
    --gradient-hover: linear-gradient(135deg, #e54c2d 0%, #e59930 100%); 
    --gradient-surface: linear-gradient(135deg, rgba(255,255,255,0.7) 0%, rgba(230,230,230,0.8) 100%);
    --border: rgba(0, 0, 0, 0.15);
    --shadow-key: rgba(0, 0, 0, 0.2);
    --blur-glass: blur(12px);
    --border-radius: 18px;
    --border-radius-small: 8px;
    --transition-duration: 0.4s;
    
    /* Input/Form specific colors */
    --input-bg: rgba(255, 255, 255, 0.9);
    --input-border: rgba(0, 0, 0, 0.1); 
    --input-focus-shadow: 0 0 0 3px rgba(254, 91, 61, 0.4);
    --error-color: #e74c3c;
    --success-color: #2ecc71;
    --link-color: var(--main-color);
}

/* --- 🌙 Dark Theme Variables (from admin.php) --- */
body.dark-theme {
    --background: linear-gradient(to right, #1a1a1a 0%, #202020 40%, #292929 70%, #303030 100%);
    --text-color: #e8e8e8;
    --text-secondary: rgba(232, 232, 232, 0.8);
    --text-muted: rgba(232, 232, 232, 0.6);
    --gradient-surface: linear-gradient(135deg, rgba(40, 40, 40, 0.7) 0%, rgba(55, 55, 55, 0.8) 100%);
    --border: rgba(255, 255, 255, 0.1);
    --shadow-key: rgba(0, 0, 0, 0.7);
    --input-bg: rgba(50, 50, 50, 0.9);
    --input-border: rgba(255, 255, 255, 0.2);
    --input-focus-shadow: 0 0 0 3px rgba(254, 91, 61, 0.5);
    --success-color: #27ae60;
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
    position: relative;
}

.container {
    text-align: center;
    padding: 20px;
    width: 100%;
}

/* Theme Toggle Button */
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

/* --- Card (Login Box) Styles --- */
.card {
    width: 100%;
    max-width: 450px; 
    margin: 0 auto;
    background: var(--gradient-surface); 
    backdrop-filter: var(--blur-glass);
    border: 1px solid var(--border);
    border-radius: var(--border-radius);
    padding: 40px;
    box-shadow: 0 25px 50px -12px var(--shadow-key);
    transition: transform 0.3s, box-shadow 0.3s, background var(--transition-duration) ease, border var(--transition-duration) ease;
}

.card:hover {
    transform: translateY(-3px); 
    box-shadow: 0 18px 40px rgba(0, 0, 0, 0.2);
}

.card h2 {
    font-size: 2.2rem;
    font-weight: 800;
    color: var(--text-color);
    margin-bottom: 35px;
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
.login-form {
    display: flex;
    flex-direction: column;
}

.form-field {
    margin-bottom: 25px;
}

.form-field label {
    margin-bottom: 6px;
    font-weight: 600;
    text-align: left;
    color: var(--text-secondary);
    font-size: 0.95rem;
    display: block;
}

.input-group {
    position: relative;
    display: flex;
    align-items: center;
}
.input-group i {
    position: absolute;
    left: 15px;
    font-size: 1.2rem;
    color: var(--text-muted);
    pointer-events: none;
    z-index: 10;
}

.login-form input[type="text"], 
.login-form input[type="password"] {
    padding: 14px 18px 14px 45px; /* Added left padding for icon */
    border: 1px solid var(--input-border);
    border-radius: 10px;
    background-color: var(--input-bg); 
    color: var(--text-color);
    font-size: 1rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    width: 100%;
    margin: 0;
}

.login-form input:focus {
    outline: none;
    border-color: var(--main-color);
    box-shadow: var(--input-focus-shadow);
}

/* Remember Me Checkbox */
/* Remember Me & Forgot Password Container */
.form-options {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.remember-me-container {
    display: flex;
    align-items: center;
}

.remember-me-container input[type="checkbox"] {
    width: 16px;
    height: 16px;
    margin-right: 10px;
    cursor: pointer;
    accent-color: var(--main-color);
}

.remember-me-container label {
    margin-bottom: 0;
    font-weight: 500;
    cursor: pointer;
    color: var(--text-secondary);
    font-size: 0.95rem;
}

.forgot-password-link {
    color: var(--link-color);
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    transition: color 0.3s;
}

.forgot-password-link:hover {
    color: var(--second-color);
    text-decoration: underline;
}




/* Gradient Button Style */
.login-form button {
    padding: 16px;
    background: var(--gradient-accent); 
    color: #fff;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 700;
    font-size: 1.15rem;
    transition: background 0.3s, transform 0.2s, box-shadow 0.3s;
    box-shadow: 0 8px 20px rgba(254, 91, 61, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-top: 5px;
}

.login-form button:hover {
    background: var(--gradient-hover); 
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(254, 91, 61, 0.6);
}

.signup-link {
    color: var(--link-color);
    text-decoration: none;
    font-weight: 600;
    margin-top: 30px;
    display: inline-block;
    font-size: 0.95rem;
    transition: color 0.3s;
}

.signup-link:hover {
    color: var(--second-color);
    text-decoration: underline;
}

.message-box {
    margin-top: 20px;
    padding: 12px 15px;
    border-radius: var(--border-radius-small);
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
}

.error-message {
    color: var(--error-color); 
    border: 1px solid var(--error-color);
    background: rgba(231, 76, 60, 0.1);
}

.success-message {
    color: var(--success-color); 
    border: 1px solid var(--success-color);
    background: rgba(46, 204, 113, 0.1);
}

/* Responsive adjustments */
@media (max-width: 600px) {
    .card {
        margin: 20px;
        width: calc(100% - 40px);
        padding: 30px 25px;
    }
    .card h2 {
        font-size: 1.8rem;
    }
    .form-options {
        flex-direction: column;
        gap: 12px;
        align-items: flex-start;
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
            <h2>User Login</h2>

            <?php if(!empty($success_message)): ?>
                <p class="message-box success-message"><i class='bx bx-check-circle' style='margin-right: 5px;'></i> <?= htmlspecialchars($success_message); ?></p>
            <?php endif; ?>

            <form action="" method="post" class="login-form">
                <div class="form-field">
                    <label for="email">Email Address:</label>
                    <div class="input-group">
                        <i class='bx bx-user'></i>
                        <input type="text" id="email" name="email" required placeholder="Enter your email" value="<?= htmlspecialchars($user_email) ?>" autocomplete="email">
                    </div>
                </div>

                <div class="form-field">
                    <label for="password">Password:</label>
                    <div class="input-group">
                        <i class='bx bx-lock-alt'></i>
                        <input type="password" id="password" name="password" required placeholder="Enter your password" autocomplete="current-password">
                    </div>
                </div>
                
                <div class="form-options">
                    <div class="remember-me-container">
                        <input type="checkbox" id="remember_me" name="remember_me">
                        <label for="remember_me">Remember Me</label>
                    </div>
                    <a href="forgotpassword.php" class="forgot-password-link">Forgot Password?</a>
                </div>

                <button type="submit" name="login">
                    <i class='bx bx-log-in' style='margin-right: 5px;'></i> Log In
                </button>
            </form>
            
            <?php if(!empty($error_message)): ?>
            <p class="message-box error-message"><i class='bx bx-error-alt' style='margin-right: 5px;'></i> <?= htmlspecialchars($error_message); ?></p>
            <?php endif; ?>
            
            <a href="signup.php" class="signup-link">Don't have an account? Sign up</a>
        </div>
    </div>

<script>
/* --- Theme Toggle Logic --- */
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
    // 1. Theme Setup: Load preference or default to light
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