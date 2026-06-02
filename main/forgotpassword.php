<?php
require_once __DIR__ . '/../db_config.php';
// Start the session
session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Ensure PHPMailer classes are available (adjust path if necessary)
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// --- Database Connection ---
$servername = "localhost";
$db_username = "root";
$db_password = "";
$dbname = "rental";

$conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- Initialize and Manage Flow State ---
// Reset the entire flow if requested
if (isset($_GET['reset']) && $_GET['reset'] == '1') {
    unset($_SESSION['reset_email'], $_SESSION['reset_otp'], $_SESSION['reset_otp_expiry'], $_SESSION['reset_step']);
    header("Location: forgotpassword.php");
    exit();
}

// Initialize step state
if (!isset($_SESSION['reset_step'])) {
    $_SESSION['reset_step'] = 1;
}

$step = $_SESSION['reset_step'];
$error_message = '';
$success_message = '';

// --- STEP 1: Email Request (Check if email exists and send OTP) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    $email = trim($_POST['email']);

    if (empty($email)) {
        $error_message = "Please enter your email address.";
    } else {
        // 1. Check if email exists and is verified
        $stmt = $conn->prepare("SELECT uid, username FROM users WHERE email = ? AND is_verified = 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $error_message = "The email address is not recognized or not verified.";
        } else {
            $user_data = $result->fetch_assoc();
            $stmt->close();

            // 2. Generate and store OTP
            $otp = rand(100000, 999999);
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_otp'] = $otp;
            $_SESSION['reset_otp_expiry'] = time() + 300; // 5 minute expiry
            $_SESSION['reset_step'] = 2;
            $step = 2;

            // 3. Send Email
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'anshkayasth1007@gmail.com';
                $mail->Password = 'pyokbzpxopaebqfz'; // Use your App Password here
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('anshkayasth1007@gmail.com', 'Vehicle Rental App');
                $mail->addAddress($email, $user_data['username']);

                $mail->isHTML(false);
                $mail->Subject = 'Password Reset Verification Code';
                $mail->Body = "Hello {$user_data['username']},\n\nYou requested a password reset. Your 6-digit verification code is:\n\n$otp\n\nThis code will expire in 5 minutes.\n\nRegards,\nTeam";

                $mail->send();
                $success_message = "A verification code has been sent to " . htmlspecialchars($email) . ".";
            } catch (Exception $e) {
                // If email fails, revert the step and display error
                $_SESSION['reset_step'] = 1;
                $step = 1;
                $error_message = "Error sending verification email. Mailer Error: " . $mail->ErrorInfo;
            }
        }
    }
}

// --- STEP 2: OTP Verification ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_otp'])) {
    $entered_otp = trim($_POST['otp']);
    $session_otp = $_SESSION['reset_otp'] ?? null;
    $expiry = $_SESSION['reset_otp_expiry'] ?? 0;

    if (time() > $expiry) {
        $error_message = "The verification code has expired. Please restart the process.";
        // Force restart
        unset($_SESSION['reset_otp'], $_SESSION['reset_otp_expiry'], $_SESSION['reset_step']);
        header("Location: forgotpassword.php");
        exit();
    } elseif ($entered_otp == $session_otp) {
        // OTP is correct and not expired, move to Step 3
        $_SESSION['reset_step'] = 3;
        $step = 3;
        $success_message = "Verification successful. You can now set your new password.";
    } else {
        $error_message = "Invalid verification code.";
    }
}

// --- STEP 3: Password Reset ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $new_pass = $_POST['new_password'];
    $conf_pass = $_POST['conf_password'];
    $email = $_SESSION['reset_email'] ?? null; // Get target email from session

    if (empty($new_pass) || empty($conf_pass)) {
        $error_message = "Both password fields are required.";
    } elseif ($new_pass !== $conf_pass) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($new_pass) < 6) {
        $error_message = "Password must be at least 6 characters.";
    } elseif (!$email) {
        $error_message = "Session error. Please restart the process (Email missing).";
        header("Location: forgotpassword.php?reset=1");
        exit();
    } else {
        // Hash the new password
        $hashedPassword = password_hash($new_pass, PASSWORD_DEFAULT);

        // Update the password in the database
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");

        if ($stmt === false) {
            // Error handling for prepare statement failure
            $error_message = "Database Error (Prepare): " . $conn->error;
        } else {
            $stmt->bind_param("ss", $hashedPassword, $email);

            if ($stmt->execute()) {
                // Check if any rows were affected
                if ($stmt->affected_rows === 1) {
                    // Password updated successfully! Clear session and redirect to login
                    $_SESSION['success_message'] = "Your password has been successfully reset. You can now log in.";
                    unset($_SESSION['reset_email'], $_SESSION['reset_otp'], $_SESSION['reset_otp_expiry'], $_SESSION['reset_step']);
                    header("Location: index.php");
                    exit();
                } else {
                    // No rows affected, typically means the email wasn't found (though it shouldn't happen after Step 1)
                    $error_message = "Password reset failed: User not found or password was already the same.";
                }
            } else {
                // Error handling for execute statement failure
                $error_message = "Database Error (Execute): " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Vehicle Rental</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
    <style>
        :root {
            --background: linear-gradient(to right, #b5b5b5 0%, #c7c7c7 40%, #d8d8d8 70%, #e8e8e8 100%);
            --main-color: #fe5b3d;
            --text-color: #222222;
            --gradient-surface: linear-gradient(135deg, rgba(255, 255, 255, 0.7) 0%, rgba(230, 230, 230, 0.8) 100%);
            --border-radius: 18px;
            --transition-duration: 0.4s;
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
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }

        h2 {
            margin-bottom: 20px;
            color: var(--main-color);
        }

        p {
            margin-bottom: 20px;
            font-size: 0.9rem;
            color: var(--text-color);
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #ccc;
            outline: none;
            box-sizing: border-box;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            background: var(--main-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(254, 91, 61, 0.4);
        }

        .error-msg {
            color: #e74c3c;
            margin-top: 10px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .success-msg {
            color: #2ecc71;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }

        .signup-link {
            display: block;
            margin-top: 15px;
            color: var(--text-color);
            text-decoration: none;
            font-size: 0.9rem;
        }

        .signup-link:hover {
            color: var(--main-color);
            text-decoration: underline;
        }

        /* Theme Toggle */
        #theme-toggle-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.2);
            border: none;
            padding: 10px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1.2rem;
            color: var(--text-color);
        }
    </style>
</head>

<body>
    <button id="theme-toggle-btn" onclick="toggleTheme()"><i id="theme-icon" class='bx bxs-sun'></i></button>

    <div class="login-container">

        <?php if (!empty($error_message)): ?>
            <p class="error-msg"><i class='bx bx-error-circle' style='margin-right:5px;'></i> <?= htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <p class="success-msg"><?= htmlspecialchars($success_message); ?></p>
        <?php endif; ?>

        <?php if ($step == 1): ?>
            <h2>Forgot Password</h2>
            <p>Enter your email address to receive a verification code.</p>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" placeholder="Registered email address">
                </div>
                <button type="submit" name="request_reset" class="btn-login">Send Verification Code</button>
                <a href="index.php" class="signup-link">Back to Login</a>
            </form>

        <?php elseif ($step == 2): ?>
            <h2>Verify Code</h2>
            <p>A 6-digit code was sent to <strong><?= htmlspecialchars($_SESSION['reset_email'] ?? 'your email'); ?></strong>. Enter it below to proceed.</p>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Enter 6-Digit OTP</label>
                    <input type="text" name="otp" required pattern="\d{6}" maxlength="6" placeholder="Verification Code">
                </div>
                <button type="submit" name="verify_otp" class="btn-login">Verify Code</button>

                <a href="forgotpassword.php?reset=1" class="signup-link" style="color:#e74c3c;">Restart Reset Process</a>
            </form>

        <?php elseif ($step == 3): ?>
            <h2>Set New Password</h2>
            <p>Please enter and confirm your new password.</p>

            <form method="POST" action="">
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required placeholder="New password (min 6 characters)">
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="conf_password" required placeholder="Confirm new password">
                </div>
                <button type="submit" name="reset_password" class="btn-login">Reset Password</button>

                <a href="forgotpassword.php?reset=1" class="signup-link" style="color:#e74c3c;">Cancel and Restart</a>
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

        const savedTheme = localStorage.getItem('theme') || 'light';
        applyTheme(savedTheme);
    </script>
</body>

</html>