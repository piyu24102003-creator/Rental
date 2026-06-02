<?php
// Start the session
session_start();

// 1. Check if the admin is already logged in, redirect if true
// **FIXED: Checks for the correct Admin session key 'admin_email'**
if (isset($_SESSION['admin_email'])) {
    // FIX: Redirects to the correct Admin dashboard page
    header("Location: admin.php");
    exit();
}

$error_message = ""; 
$admin_email = ""; 

// Check for successful messages (e.g., from signup or password reset)
$success_message = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
unset($_SESSION['success_message']); // Clear the message after displaying

// Check if the login form is submitted
if (isset($_POST['login'])) {
    // Retrieve and sanitize the email and password from the form
    $admin_email = trim($_POST['email']); 
    $admin_password = $_POST['password'];
    $remember_me = isset($_POST['remember_me']); 

    // --- Database connection parameters ---
    $servername = "localhost";
    $username = "root"; 
    $password = ""; 
    $dbname = "rental"; 

    // Create connection using Object-Oriented MySQLi for Prepared Statements
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
        error_log("Connection failed: " . $conn->connect_error);
        $error_message = "System currently unavailable. Please try again later.";
    } else {
        // **FIXED: Query the 'admin' table**
        $stmt = $conn->prepare("SELECT email, password FROM admin WHERE email = ?");
        $stmt->bind_param("s", $admin_email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if (password_verify($admin_password, $row['password'])) {
                // Authentication successful
                
                // **FIXED: Set the correct Admin session key**
                $_SESSION['admin_email'] = $admin_email;
                
                // Handle 'Remember Me' cookie
                if ($remember_me) {
                    $cookie_expiration = time() + (86400 * 30); // 30 days
                    // **FIXED: Use the correct Admin cookie name**
                    setcookie('admin_login_email', $admin_email, $cookie_expiration, "/"); 
                }

                $stmt->close();
                $conn->close();
                // FIX: Redirect to Admin dashboard
                header("Location: admin.php"); 
                exit();
            } else {
                // Password verification failed
                $error_message = "Incorrect email or password. Please try again.";
            }
        } else {
            // Account not found in the 'admin' table
            $error_message = "Admin account not found.";
        }
        $stmt->close();
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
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
    --gradient-accent: linear-gradient(135deg, var(--main-color) 0%, var(--second-color) 100%);
    --gradient-hover: linear-gradient(135deg, #e54c2d 0%, #e59930 100%); 
    --gradient-surface: linear-gradient(135deg, rgba(255,255,255,0.4) 0%, rgba(230,230,230,0.5) 100%);
    --border: rgba(0, 0, 0, 0.1);
    --shadow-key: rgba(0, 0, 0, 0.15);
    --blur-glass: blur(8px);
    --border-radius: 15px;
    --border-radius-small: 8px;
    --transition-duration: 0.4s;
    --input-bg: rgba(255, 255, 255, 0.8); 
    --error-color: #e74c3c;
    --success-color: #2ecc71;
}

/* --- 🌙 Dark Theme Variables --- */
body.dark-theme {
    --background: linear-gradient(to right, #1a1a1a 0%, #202020 40%, #292929 70%, #303030 100%);
    --text-color: #e8e8e8;
    --text-secondary: rgba(232, 232, 232, 0.8);
    --gradient-surface: linear-gradient(135deg, rgba(40, 40, 40, 0.6) 0%, rgba(55, 55, 55, 0.7) 100%);
    --border: rgba(255, 255, 255, 0.1);
    --shadow-key: rgba(0, 0, 0, 0.5);
    --input-bg: rgba(50, 50, 50, 0.9);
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

.card {
    width: 100%;
    max-width: 400px; 
    margin: 0 auto;
    background: var(--gradient-surface); 
    backdrop-filter: var(--blur-glass);
    border: 1px solid var(--border);
    border-radius: var(--border-radius);
    padding: 35px;
    box-shadow: 0 10px 30px var(--shadow-key);
    transition: transform 0.3s;
}

.card h2 {
    font-size: 2.2rem;
    font-weight: 800;
    color: var(--text-color);
    margin-bottom: 30px;
    text-align: center;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
    text-align: left;
    color: var(--text-secondary);
}

input[type="text"], 
input[type="password"] {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid var(--border);
    border-radius: var(--border-radius-small);
    background-color: var(--input-bg); 
    color: var(--text-color);
    font-size: 1rem;
    box-sizing: border-box;
    transition: border-color 0.3s, box-shadow 0.3s;
}

input:focus {
    outline: none;
    border-color: var(--main-color);
    box-shadow: 0 0 0 3px rgba(254, 91, 61, 0.3);
}

.btn-login {
    width: 100%;
    padding: 12px;
    background: var(--gradient-accent); 
    color: #fff;
    border: none;
    border-radius: var(--border-radius-small);
    cursor: pointer;
    font-weight: 700;
    font-size: 1.1rem;
    transition: background 0.3s, transform 0.2s, box-shadow 0.3s;
    box-shadow: 0 4px 15px rgba(254, 91, 61, 0.4);
}

.btn-login:hover {
    background: var(--gradient-hover); 
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(254, 91, 61, 0.6);
}

.signup-link {
    color: var(--main-color);
    text-decoration: none;
    font-weight: 600;
    margin-top: 25px;
    display: inline-block;
    font-size: 0.95rem;
}

.signup-link:hover {
    text-decoration: underline;
}

.message-box {
    margin-bottom: 20px;
    padding: 10px;
    border-radius: var(--border-radius-small);
    font-weight: 600;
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
    transform: scale(1.05);
}

.remember-me-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
}

.remember-me-checkbox {
    display: flex;
    align-items: center;
}

.remember-me-checkbox input[type="checkbox"] {
    width: 16px;
    height: 16px;
    margin-right: 8px;
    cursor: pointer;
    accent-color: var(--main-color);
}

.forgot-password-link {
    font-size: 0.9em; 
    color: var(--main-color); 
    text-decoration: none; 
    font-weight: 600;
}
.forgot-password-link:hover {
    text-decoration: underline;
}

/* Media Query adjustments */
@media (max-width: 480px) {
    .card { padding: 25px; }
}
    </style>
</head>
<body>
    <button id="theme-toggle-btn" aria-label="Toggle Dark/Light Theme">
        <i class='bx bxs-sun' id="theme-icon"></i>
    </button>
    
    <div class="container">
        <div class="card">
            <h2>Admin Login</h2>

            <?php if(!empty($success_message)): ?>
                <p class="message-box success-message"><i class='bx bx-check-circle' style='margin-right: 5px;'></i> <?= htmlspecialchars($success_message); ?></p>
            <?php endif; ?>

            <?php if(!empty($error_message)): ?>
                <p class="message-box error-message"><i class='bx bx-error-alt' style='margin-right: 5px;'></i> <?= htmlspecialchars($error_message); ?></p>
            <?php endif; ?>
            
            <form action="" method="post">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="text" id="email" name="email" required 
                    placeholder="Enter your admin email" value="<?= htmlspecialchars($admin_email) ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required 
                    placeholder="Enter your password">
                </div>
                
                <div class="remember-me-container">
                    <div class="remember-me-checkbox">
                        <input type="checkbox" name="remember_me" id="remember_me">
                        <label for="remember_me" style="margin-bottom: 0; font-weight: 400; display: inline;">Remember Me</label>
                    </div>
                    <a href="forgotpassword.php" class="forgot-password-link">Forgot Password?</a>
                </div>

                <button type="submit" name="login" class="btn-login">
                    <i class='bx bxs-log-in' style='margin-right: 5px;'></i> Log In
                </button>
            </form>
            
            <a href="admin-signup.php" class="signup-link">Don't have an Admin account? Sign up</a>
        </div>
    </div>

<script>
    const body = document.body;
    const themeToggleBtn = document.getElementById('theme-toggle-btn');
    const themeIcon = document.getElementById('theme-icon');

    function applyTheme(theme) {
        if (theme === 'dark') {
            body.classList.add('dark-theme');
            themeIcon.classList.replace('bxs-sun', 'bxs-moon');
            localStorage.setItem('theme', 'dark');
        } else {
            body.classList.remove('dark-theme');
            themeIcon.classList.replace('bxs-moon', 'bxs-sun');
            localStorage.setItem('theme', 'light');
        }
    }

    function toggleTheme() {
        const newTheme = body.classList.contains('dark-theme') ? 'light' : 'dark';
        applyTheme(newTheme);
    }

    document.addEventListener('DOMContentLoaded', () => {
        // 1. Theme Setup
        const savedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        
        if (savedTheme) {
            applyTheme(savedTheme);
        } else if (prefersDark) {
            applyTheme('dark'); 
        } else {
            applyTheme('light'); 
        }

        if(themeToggleBtn) {
            themeToggleBtn.addEventListener('click', toggleTheme);
        }
    });
</script>
</body>
</html>