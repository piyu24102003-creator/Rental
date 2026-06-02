<?php
session_start();
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Ensure PHPMailer files are correctly included
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// --- Database Connection ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "rental";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if reset is requested (e.g., from an error link)
if (isset($_GET['reset']) && $_GET['reset'] == '1') {
    unset($_SESSION['reset_email'], $_SESSION['reset_otp'], $_SESSION['reset_step']);
    header("Location: forgotpassword.php");
    exit();
}

// Initialize step
if (!isset($_SESSION['reset_step'])) {
    $_SESSION['reset_step'] = 1;
}

$step = $_SESSION['reset_step'];
$error_message = '';
$success_message = '';

// --- PHPMailer Configuration Function (FIXED) ---
function sendOTP($email, $otp) {
    global $error_message;
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        
        // ******************************************************
        // ** FIX: GMAIL SMTP CONFIGURATION **
        $mail->Host       = 'smtp.gmail.com'; 
        $mail->SMTPAuth   = true;
        $mail->Username   = 'anshkayasth1007@gmail.com'; // User's provided email
        $mail->Password   = 'pyokbzpxopaebqfz';    // User's provided App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; 
        $mail->Port       = 587; 
        // ******************************************************

        // Recipients
        $mail->setFrom('no-reply@yourdomain.com', 'Admin Reset');
        $mail->addAddress($email);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset OTP';
        $mail->Body    = "Your OTP for Admin password reset is: <b>$otp</b>. This code is valid for 5 minutes.";
        $mail->AltBody = "Your OTP for Admin password reset is: $otp.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Captures the mailer error if connection or sending fails
        $error_message = "OTP could not be sent. Mailer Error: {$mail->ErrorInfo}";
        return false;
    }
}

// ----------------------------------------------------------------------
// --- STEP 1: Request Email and Send OTP ---
// ----------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step == 1 && isset($_POST['send_otp'])) {
    $email = trim($_POST['email']);

    // 1. Check if email exists in the admin table
    $stmt = $conn->prepare("SELECT email FROM admin WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // 2. Generate and store OTP
        $otp = rand(100000, 999999);
        $_SESSION['reset_email'] = $email;
        $_SESSION['reset_otp'] = $otp;
        // Optionally store the timestamp for OTP expiry
        $_SESSION['otp_time'] = time(); 

        // 3. Send OTP
        if (sendOTP($email, $otp)) {
            $_SESSION['reset_step'] = 2;
            $success_message = "OTP sent to your email. Please check your inbox.";
            header("Location: forgotpassword.php");
            exit();
        } 
    } else {
        $error_message = "No admin account found with that email address.";
    }
    $stmt->close();
}

// ----------------------------------------------------------------------
// --- STEP 2: Verify OTP ---
// ----------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step == 2 && isset($_POST['verify_otp'])) {
    $user_otp = trim($_POST['otp']);

    // Check for OTP expiry (5 minutes = 300 seconds)
    if (isset($_SESSION['otp_time']) && time() - $_SESSION['otp_time'] > 300) {
        $error_message = "The OTP has expired. Please restart the reset process.";
        unset($_SESSION['reset_otp'], $_SESSION['reset_step'], $_SESSION['otp_time']);
        $_SESSION['reset_step'] = 1;
        // Redirect to clear the POST request and show step 1
        header("Location: forgotpassword.php"); 
        exit();
    }

    if ($user_otp == $_SESSION['reset_otp']) {
        // OTP verified successfully
        $_SESSION['reset_step'] = 3;
        header("Location: forgotpassword.php");
        exit();
    } else {
        $error_message = "Invalid OTP. Please try again or check your email.";
    }
}

// ----------------------------------------------------------------------
// --- STEP 3: Set New Password ---
// ----------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step == 3 && isset($_POST['set_password'])) {
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($new_password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
        $email_to_reset = $_SESSION['reset_email'];

        // Update the password in the admin table
        $stmt = $conn->prepare("UPDATE admin SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $hashedPassword, $email_to_reset);

        if ($stmt->execute()) {
            // Password updated successfully
            $_SESSION['success_message'] = "Your password has been reset successfully. Please log in.";
            
            // Clear all session variables related to reset
            unset($_SESSION['reset_email'], $_SESSION['reset_otp'], $_SESSION['reset_step'], $_SESSION['otp_time']);

            $stmt->close();
            $conn->close();
            header("Location: index.php"); // Redirect to Admin Login page
            exit();
        } else {
            $error_message = "Error updating password: " . $conn->error;
        }
        $stmt->close();
    }
}

// We closed the connection inside the POST blocks. If no POST request, open it again for cleanup, or just ensure it's closed at the end if it was opened.
if (isset($conn) && $conn->ping()) {
    $conn->close();
}

// Include the standard CSS styles from index.php
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Password Reset</title>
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

/* --- Base/Layout Styles (from index.php) --- */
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

.reset-link {
    color: #e74c3c;
    text-decoration: none;
    font-weight: 600;
    display: block;
    margin-top: 15px;
    font-size: 0.9em;
}
.reset-link[style*="2980b9"] {
    color: #2980b9 !important; /* Override style for the 'Restart Process' link */
}
    </style>
</head>
<body>
    <button id="theme-toggle-btn" aria-label="Toggle Dark/Light Theme">
        <i class='bx bxs-sun' id="theme-icon"></i>
    </button>
    
    <div class="container">
        <div class="card">
            <h2>Admin Password Reset (Step <?= $step ?>/3)</h2>

            <?php if(!empty($success_message)): ?>
                <p class="message-box success-message"><i class='bx bx-check-circle' style='margin-right: 5px;'></i> <?= htmlspecialchars($success_message); ?></p>
            <?php endif; ?>
            
            <?php if(!empty($error_message)): ?>
                <p class="message-box error-message"><i class='bx bx-error-alt' style='margin-right: 5px;'></i> <?= htmlspecialchars($error_message); ?></p>
            <?php endif; ?>

            <?php if ($step == 1): ?>
                <form method="POST" action="">
                    <p style="text-align: center; margin-bottom: 25px;">Enter your admin email address to receive a one-time password (OTP).</p>
                    <div class="form-group">
                        <label for="email">Admin Email</label>
                        <input type="text" id="email" name="email" required 
                        placeholder="Enter your email" value="<?= htmlspecialchars($_SESSION['reset_email'] ?? '') ?>">
                    </div>
                    <button type="submit" name="send_otp" class="btn-login">Send OTP</button>
                </form>

            <?php elseif ($step == 2): ?>
                <form method="POST" action="">
                    <p style="text-align: center; margin-bottom: 25px;">We have sent a 6-digit OTP to **<?= htmlspecialchars($_SESSION['reset_email'] ?? 'your email') ?>**. Please enter it below.</p>
                    <div class="form-group">
                        <label for="otp">Enter 6-Digit OTP</label>
                        <input type="text" id="otp" name="otp" required pattern="\d{6}" maxlength="6" placeholder="######">
                    </div>
                    <button type="submit" name="verify_otp" class="btn-login">Verify Code</button>
                    <a href="forgotpassword.php?reset=1" class="reset-link" style="color: #2980b9; text-align: center;">Didn't receive code? Restart Process</a>
                </form>

            <?php elseif ($step == 3): ?>
                <form method="POST" action="">
                    <p style="text-align: center; margin-bottom: 25px;">Enter and confirm your new password for **<?= htmlspecialchars($_SESSION['reset_email'] ?? 'your admin account') ?>**.</p>
                    <div class="form-group">
                        <label for="password">New Password</label>
                        <input type="password" id="password" name="password" required placeholder="New Password">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm New Password">
                    </div>
                    <button type="submit" name="set_password" class="btn-login">Reset Password</button>
                    <a href="forgotpassword.php?reset=1" class="reset-link" style="text-align: center;">Cancel and Restart</a>
                </form>

            <?php endif; ?>
            
            <a href="index.php" class="signup-link">Back to Admin Login</a>
        </div>
    </div>

<script>
    // --- Theme Toggle Logic (Same as index.php) ---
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