<?php
session_start();
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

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

// Reset session if requested
if (isset($_GET['reset']) && $_GET['reset'] == '1') {
    unset($_SESSION['signup_email'], $_SESSION['signup_username'], $_SESSION['otp'], $_SESSION['step']);
    header("Location: signup.php");
    exit();
}

// Initialize step
if (!isset($_SESSION['step'])) {
    $_SESSION['step'] = 1;
}

$step = $_SESSION['step'];
$error_message = '';
$success_message = '';

// --- STEP 1: Signup Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $contactno = trim($_POST['contactno']);
    $password = $_POST['password'];

    if (empty($username) || empty($email) || empty($contactno) || empty($password)) {
        $error_message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters.";
    } else {
        // Check if email already exists
        $stmt_check = $conn->prepare("SELECT uid FROM users WHERE email = ?");
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        if ($result_check->num_rows > 0) {
            $error_message = "This email address is already registered.";
            $stmt_check->close();
        } else {
            $stmt_check->close();

            // Generate OTP
            $otp = rand(100000, 999999);
            
            // Store user data and OTP in session
            $_SESSION['signup_username'] = $username;
            $_SESSION['signup_email'] = $email;
            $_SESSION['signup_contactno'] = $contactno;
            $_SESSION['signup_password'] = password_hash($password, PASSWORD_DEFAULT);
            $_SESSION['otp'] = $otp;
            $_SESSION['otp_expiry'] = time() + 300; // 5 minute expiry
            $_SESSION['step'] = 2;
            $step = 2;

            // Send Email (PHPMailer)
            $mail = new PHPMailer(true);
            try {
                // Server settings
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'anshkayasth1007@gmail.com'; 
                $mail->Password = 'pyokbzpxopaebqfz'; // Use your App Password here
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                // Recipients
                $mail->setFrom('anshkayasth1007@gmail.com', 'Vehicle Rental App');
                $mail->addAddress($email, $username);
                
                // Content
                $mail->isHTML(false);
                $mail->Subject = 'Email Verification Code';
                $mail->Body = "Hello $username,\n\nThank you for signing up! Your 6-digit verification code is:\n\n$otp\n\nThis code will expire in 5 minutes.\n\nRegards,\nTeam";

                $mail->send();
                $success_message = "A verification code has been sent to " . htmlspecialchars($email) . ".";
            } catch (Exception $e) {
                // If email fails, revert the step
                $_SESSION['step'] = 1;
                $step = 1;
                $error_message = "Error sending verification email. Please try again. Mailer Error: " . $mail->ErrorInfo;
            }
        }
    }
}

// --- STEP 2: OTP Verification ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_otp'])) {
    $entered_otp = trim($_POST['otp']);
    $session_otp = $_SESSION['otp'] ?? null;
    $expiry = $_SESSION['otp_expiry'] ?? 0;

    if (time() > $expiry) {
        $error_message = "The verification code has expired. Please restart the signup process.";
        // Clear session data to force restart
        unset($_SESSION['signup_email'], $_SESSION['signup_username'], $_SESSION['otp'], $_SESSION['step']);
        header("Location: signup.php");
        exit();
    } elseif ($entered_otp == $session_otp) {
        // OTP is correct, insert user into database and log them in
        $username = $_SESSION['signup_username'];
        $email = $_SESSION['signup_email'];
        $contactno = $_SESSION['signup_contactno'];
        $hashed_password = $_SESSION['signup_password'];
        $is_verified = 1; // Mark as verified immediately upon successful OTP entry

        $stmt_insert = $conn->prepare("INSERT INTO users (username, email, contactno, password, is_verified) VALUES (?, ?, ?, ?, ?)");
        $stmt_insert->bind_param("ssssi", $username, $email, $contactno, $hashed_password, $is_verified);
        
        if ($stmt_insert->execute()) {
            // Successful registration and verification
            $_SESSION['sessionemail'] = $email;
            
            // Clear signup specific session data
            unset($_SESSION['signup_username'], $_SESSION['signup_email'], $_SESSION['signup_contactno'], $_SESSION['signup_password'], $_SESSION['otp'], $_SESSION['otp_expiry'], $_SESSION['step']);
            
            header("Location: main.php"); // Redirect to the main application page
            exit();
        } else {
            $error_message = "Database Error: Could not finalize registration. Please try again.";
            // Keep user on OTP step if DB insert fails
            $step = 2; 
        }
        $stmt_insert->close();
    } else {
        $error_message = "Invalid verification code.";
        $step = 2; // Keep user on the verification step
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Sign Up | Vehicle Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
    <style>
        /* CSS is identical to index.php */
        :root {
            --background: linear-gradient(to right, #b5b5b5 0%, #c7c7c7 40%, #d8d8d8 70%, #e8e8e8 100%);
            --main-color: #fe5b3d;
            --text-color: #222222;
            --gradient-surface: linear-gradient(135deg, rgba(255,255,255,0.7) 0%, rgba(230,230,230,0.8) 100%);
            --border-radius: 18px;
            --transition-duration: 0.4s;
            --shadow-light: 0 10px 30px rgba(0,0,0,0.1);
        }
        body.dark-theme {
            --background: linear-gradient(to right, #1a1a1a 0%, #202020 40%, #292929 70%, #303030 100%);
            --text-color: #e8e8e8;
            --gradient-surface: linear-gradient(135deg, rgba(40, 40, 40, 0.7) 0%, rgba(55, 55, 55, 0.8) 100%);
        }
        body {
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            background: var(--background);
            color: var(--text-color);
            transition: background var(--transition-duration) ease;
        }
        .login-container {
            background: var(--gradient-surface);
            backdrop-filter: blur(12px);
            padding: 40px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-light);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        h2 { margin-bottom: 20px; color: var(--main-color); }
        .form-group { margin-bottom: 20px; text-align: left; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 0.9rem; }
        .form-group input {
            width: 100%; padding: 12px; border-radius: 8px;
            border: 1px solid #ccc; outline: none; box-sizing: border-box; 
        }
        .btn-login {
            width: 100%; padding: 12px; background: var(--main-color);
            color: white; border: none; border-radius: 8px;
            font-weight: 700; cursor: pointer; transition: 0.3s;
        }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(254, 91, 61, 0.4); }
        .error-msg { color: #e74c3c; margin-top: 10px; font-size: 0.9rem; display: flex; align-items: center; justify-content: center;}
        .success-msg { color: #2ecc71; margin-bottom: 15px; font-size: 0.9rem; }
        .signup-link { display: block; margin-top: 15px; color: var(--text-color); text-decoration: none; font-size: 0.9rem; }
        .signup-link:hover { color: var(--main-color); text-decoration: underline; }
        /* Theme Toggle */
        #theme-toggle-btn {
            position: absolute; top: 20px; right: 20px;
            background: rgba(255,255,255,0.2); border: none; 
            padding: 10px; border-radius: 50%; cursor: pointer; font-size: 1.2rem; color: var(--text-color);
        }
    </style>
</head>
<body>
    <button id="theme-toggle-btn" onclick="toggleTheme()"><i id="theme-icon" class='bx bxs-sun'></i></button>

    <div class="login-container">
        <h2>Sign Up</h2>
        
        <?php if ($step == 1): ?>
            <p>Create your new account to start renting vehicles.</p>

            <?php if (!empty($error_message)): ?>
                <p class="error-msg"><i class='bx bx-error-circle' style='margin-right:5px;'></i> <?= htmlspecialchars($error_message); ?></p>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required value="<?= htmlspecialchars($_SESSION['signup_username'] ?? ''); ?>" placeholder="Enter username">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required value="<?= htmlspecialchars($_SESSION['signup_email'] ?? ''); ?>" placeholder="Enter email address">
                </div>
                <div class="form-group">
                    <label>Contact No.</label>
                    <input type="text" name="contactno" required value="<?= htmlspecialchars($_SESSION['signup_contactno'] ?? ''); ?>" placeholder="Enter contact number">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Enter password (min 6 characters)">
                </div>
                <button type="submit" name="signup" class="btn-login">Sign Up & Verify</button>
            </form>
            
            <a href="index.php" class="signup-link">Already have an account? Log in</a>

        <?php elseif ($step == 2): ?>
            <h2>Verify Your Email</h2>
            <p>We've sent a 6-digit code to <strong><?= htmlspecialchars($_SESSION['signup_email'] ?? 'your email'); ?></strong>.</p>
            
            <?php if (!empty($error_message)): ?>
                <p class="error-msg"><i class='bx bx-error-circle' style='margin-right:5px;'></i> <?= htmlspecialchars($error_message); ?></p>
            <?php endif; ?>
            <?php if (!empty($success_message)): ?>
                <p class="success-msg"><?= htmlspecialchars($success_message); ?></p>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Enter 6-Digit OTP</label>
                    <input type="text" name="otp" required pattern="\d{6}" maxlength="6">
                </div>
                <button type="submit" name="verify_otp" class="btn-login">Verify & Login</button>
                
                <a href="signup.php?reset=1" class="signup-link" style="color:#e74c3c;">Incorrect Email? Restart</a>
            </form>
        <?php endif; ?>

    </div>

<script>
    const body = document.body;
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
        const savedTheme = localStorage.getItem('theme') || 'light';
        applyTheme(savedTheme);
    });
</script>
</body>
</html>