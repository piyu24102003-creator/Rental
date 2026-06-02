<?php
// 1. Start Session
session_start();

// --- Configuration ---
$host = "localhost"; 
$db_username = "root"; 
$db_password = ""; 
$database = "rental"; 
// ---------------------

// Initialize variables
$user_data = [
    'username' => '',
    'email' => '',
    'contactno' => ''
];
$message = '';
$message_type = '';

// 2. Check Login Status (Guardrail)
if (!isset($_SESSION['sessionemail'])) {
    header("Location: index.php");
    exit();
}
$sessionemail = $_SESSION['sessionemail'];

// Initialize database connection
$conn = new mysqli($host, $db_username, $db_password, $database);

if ($conn->connect_error) { 
    die("Database connection failed: " . $conn->connect_error);
}

// =========================================================
// --- 3. Update Logic (Replaces updatedetailsconfig.php) ---
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Get data from POST request
    $new_username = trim($_POST['username'] ?? '');
    $new_contactno = trim($_POST['contactno'] ?? '');
    $new_password = $_POST['password'] ?? '';

    // The user's email is already secured in $sessionemail
    $user_email = $sessionemail; 

    // Basic Validation
    if (empty($new_username) || empty($new_contactno) || empty($new_password)) {
        $message = "All fields are required (Username, Contact, and New Password).";
        $message_type = 'error';
    } elseif (strlen($new_password) < 6) {
        $message = "Password must be at least 6 characters.";
        $message_type = 'error';
    } elseif (!is_numeric($new_contactno) || strlen($new_contactno) < 10 || strlen($new_contactno) > 15) {
        $message = "Please enter a valid contact number.";
        $message_type = 'error';
    } else {
        // Hash the new password securely
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Prepare UPDATE statement
        $sql_update = "UPDATE users SET username = ?, contactno = ?, password = ? WHERE email = ?";
        $stmt = $conn->prepare($sql_update);
        
        if ($stmt) {
            $stmt->bind_param("ssss", $new_username, $new_contactno, $hashed_password, $user_email);
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows >= 0) {
                    $message = "Details updated successfully! 🎉";
                    $message_type = 'success';
                } else {
                    $message = "Update failed: No user found for this session email.";
                    $message_type = 'error';
                }
            } else {
                $message = "Database execution error: " . $stmt->error;
                $message_type = 'error';
            }
            $stmt->close();
        } else {
             $message = "Error preparing update statement: " . $conn->error;
             $message_type = 'error';
        }
    }
}
// =========================================================
// --- 4. Fetch User Data for Form Pre-filling ---
// =========================================================

// Use the existing connection to fetch the data
$sql_fetch = "SELECT username, contactno FROM users WHERE email = ?";
$stmt_fetch = $conn->prepare($sql_fetch);

if ($stmt_fetch) {
    $stmt_fetch->bind_param("s", $sessionemail);
    $stmt_fetch->execute();
    $result_fetch = $stmt_fetch->get_result();
    
    if ($result_fetch->num_rows > 0) {
        $data = $result_fetch->fetch_assoc();
        $user_data['username'] = $data['username'];
        $user_data['contactno'] = $data['contactno'];
        $user_data['email'] = $sessionemail; 
    } else {
        $message = "User data not found.";
        $message_type = 'error';
    }
    $stmt_fetch->close();
} else {
    $message = "Database statement preparation failed: " . $conn->error;
    $message_type = 'error';
}

$conn->close();

if (isset($_SESSION['update_message'])) {
    $message = $_SESSION['update_message']['text'];
    $message_type = $_SESSION['update_message']['type'];
    unset($_SESSION['update_message']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Details Update | Car Rental</title>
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
    
    --gradient-accent: linear-gradient(135deg, var(--main-color) 0%, var(--second-color) 100%);
    --gradient-hover: linear-gradient(135deg, #e54c2d 0%, #e59930 100%); 
    
    --gradient-surface: linear-gradient(135deg, rgba(255,255,255,0.7) 0%, rgba(230,230,230,0.8) 100%);
    --card-bg-light: rgba(255, 255, 255, 0.9);
    --border: rgba(0, 0, 0, 0.1);
    --shadow-ambient: rgba(0, 0, 0, 0.05);
    --shadow-key: rgba(0, 0, 0, 0.1);
    --border-radius: 12px;
    --border-radius-small: 6px;
    --transition-duration: 0.3s;

    /* Message Colors */
    --success-bg: #d4edda;
    --success-text: #155724;
    --error-bg: #f8d7da;
    --error-text: #721c24;
}

/* --- 🌙 Dark Theme Variables --- */
body.dark-theme {
    --background: linear-gradient(to right, #1a1a1a 0%, #202020 40%, #292929 70%, #303030 100%);
    --text-color: #e8e8e8;
    --text-secondary: rgba(232, 232, 232, 0.8);
    --text-muted: rgba(232, 232, 232, 0.6);
    --gradient-primary: linear-gradient(to right, #444444 0%, #555555 40%, #666666 70%, #777777 100%);
    --gradient-surface: linear-gradient(135deg, rgba(40, 40, 40, 0.6) 0%, rgba(55, 55, 55, 0.7) 100%);
    --card-bg-light: rgba(45, 45, 45, 0.9);
    --border: rgba(255, 255, 255, 0.1);
    --shadow-ambient: rgba(0, 0, 0, 0.3);
    --shadow-key: rgba(0, 0, 0, 0.5);

    /* Message Colors Dark */
    --success-bg: #155724;
    --success-text: #d4edda;
    --error-bg: #721c24;
    --error-text: #f8d7da;
}

/* --- Base Styles --- */
body { 
    margin: 0; 
    font-family: 'Inter', sans-serif;
    background: var(--background); 
    color: var(--text-color);
    transition: background var(--transition-duration) ease, color var(--transition-duration) ease;
    min-height: 100vh;
}
a { text-decoration: none; color: inherit; }
button { transition: all var(--transition-duration) ease; }

/* --- Content Area Styles (Optimized for full width) --- */
.content { 
    margin: 0 auto; 
    padding: 40px 20px; 
    min-height: 100vh;
    box-sizing: border-box;
    max-width: 1000px; /* Constrain main content width */
    width: 95%; 
}

.content-header-main {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 40px; 
}

.header-left-group {
    display: flex;
    align-items: center;
    gap: 30px; /* Space between the button and the title */
}

h2 { 
    color: var(--text-color); 
    margin: 0; 
    font-weight: 800;
    font-size: 2rem;
    border-left: 4px solid var(--main-color);
    padding-left: 15px;
}

/* Go Back Button Style */
.btn-go-back {
    background: var(--gradient-primary); 
    color: white;
    border: none;
    padding: 10px 15px;
    font-size: 1rem;
    cursor: pointer;
    border-radius: var(--border-radius-small);
    transition: all var(--transition-duration) ease;
    box-shadow: 0 4px 10px var(--shadow-key);
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}
.btn-go-back:hover {
    filter: brightness(1.1);
    transform: translateY(-1px);
    box-shadow: 0 6px 15px var(--shadow-key);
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
    padding: 0; 
    margin: 0;
}

#theme-toggle-btn:hover {
    box-shadow: 0 4px 10px var(--shadow-key);
    transform: scale(1.05);
}

/* --- Form Styles --- */
.form-container {
    display: block; 
    width: 100%;
}

form {
    max-width: 450px; 
    background: var(--card-bg-light); 
    padding: 30px;
    border-radius: var(--border-radius); 
    box-shadow: 0 8px 20px var(--shadow-key);
    display: flex;
    flex-direction: column;
    gap: 20px;
    margin: 0 auto; 
    border: 1px solid var(--border);
}

label {
    font-size: 1rem; 
    color: var(--text-secondary); 
    margin-bottom: 0;
    font-weight: 600;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: var(--border-radius-small);
    font-size: 1em;
    background-color: var(--card-bg-light);
    color: var(--text-color);
    box-sizing: border-box; 
    transition: border-color 0.3s ease;
}
/* Style for disabled email field */
input[type="email"] {
    background-color: rgba(180, 180, 180, 0.5); /* Light gray for disabled field */
    color: var(--text-muted);
}
body.dark-theme input[type="email"] {
    background-color: rgba(60, 60, 60, 0.5);
    color: var(--text-muted);
}


input:focus {
    outline: none;
    border-color: var(--main-color);
    box-shadow: 0 0 0 2px rgba(254, 91, 61, 0.2);
}

button[type="submit"] {
    background: var(--gradient-accent);
    color: white;
    padding: 15px;
    border: none;
    border-radius: var(--border-radius-small);
    cursor: pointer;
    font-size: 1.1em;
    font-weight: 700;
    transition: all var(--transition-duration) ease;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.4);
}

button[type="submit"]:hover {
    background: var(--gradient-hover);
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.6);
}

/* --- Message Box Styles --- */
.message-box {
    padding: 15px;
    margin: 20px auto; 
    max-width: 450px;
    border-radius: var(--border-radius-small);
    font-weight: 600;
    text-align: center;
    border: 1px solid transparent; 
    opacity: 0;
    transition: opacity var(--transition-duration) ease;
}

.message-box.show {
    opacity: 1;
}

.message-box.success {
    background-color: var(--success-bg);
    color: var(--success-text);
    border-color: color-mix(in srgb, var(--success-text) 30%, transparent);
}

.message-box.error {
    background-color: var(--error-bg);
    color: var(--error-text);
    border-color: color-mix(in srgb, var(--error-text) 30%, transparent);
}


/* --- Media Query --- */
@media (max-width: 768px) {
    .content { padding: 20px 10px; width: auto; max-width: none; }
    
    .content-header-main {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
        margin-bottom: 30px;
    }

    .header-left-group {
        flex-direction: column; 
        align-items: flex-start;
        gap: 10px;
        width: 100%; 
    }

    h2 { font-size: 1.5rem; padding-left: 10px; margin: 0; }
    
    #theme-toggle-btn {
        position: absolute; 
        top: 20px; 
        right: 20px; 
        width: 35px; 
        height: 35px; 
        font-size: 1.2rem; 
    }
    form { max-width: 100%; padding: 20px; }
}
    </style>
</head>
<body>

    <div class="content">
        
        <div class="content-header-main">
            <div class="header-left-group">
                <a href="main.php" class="btn-go-back">
                    <i class='bx bx-arrow-back'></i> Go Back
                </a>
                <h2>Update Details</h2>
            </div>
            
            <button id="theme-toggle-btn" aria-label="Toggle Dark/Light Theme">
                <i class='bx bxs-sun' id="theme-icon"></i>
            </button>
        </div>
        
        <?php if ($message): ?>
            <div class="message-box <?php echo htmlspecialchars($message_type); ?> show">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form action="updatedetails.php" method="POST">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" placeholder="Enter your new username" required 
                value="<?php echo htmlspecialchars($user_data['username']); ?>"> 

                <label for="email">Email:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" disabled>

                <label for="contactno">Contact No.</label>
                <input type="text" id="contactno" name="contactno" placeholder="Enter your contact no" required
                value="<?php echo htmlspecialchars($user_data['contactno']); ?>">

                <label for="password">New Password:</label>
                <input type="password" id="password" name="password" placeholder="Enter your new password" required>

                <button type="submit">Update Details</button>
            </form>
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
                if (themeIcon) {
                    themeIcon.classList.remove('bxs-sun');
                    themeIcon.classList.add('bxs-moon');
                }
                localStorage.setItem('theme', 'dark');
            } else {
                body.classList.remove('dark-theme');
                if (themeIcon) {
                    themeIcon.classList.remove('bxs-moon');
                    themeIcon.classList.add('bxs-sun');
                }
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
                // Apply system preference if no saved theme
                applyTheme('dark'); 
            } else {
                applyTheme('light'); 
            }

            if(themeToggleBtn) {
                themeToggleBtn.addEventListener('click', toggleTheme);
            }

            /* 2. Auto-Hide Message Box Logic (NEW) */
            const messageBox = document.querySelector('.message-box.show');
            if (messageBox) {
                // Check if it's a success message, otherwise keep error messages visible
                const isSuccess = messageBox.classList.contains('success');

                if (isSuccess) {
                    // Set a timeout to hide the message after 3 seconds (3000ms)
                    setTimeout(() => {
                        // Start the fade-out effect
                        messageBox.classList.remove('show');
                        
                        // Wait for the CSS transition (0.3s) to finish before removing it from flow
                        setTimeout(() => {
                            messageBox.style.display = 'none';
                        }, 500); 
                        
                    }, 3000); 
                }
            }
        });
    </script>
</body>
</html>