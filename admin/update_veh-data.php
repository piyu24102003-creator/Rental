<?php
// --- SESSION MANAGEMENT AND AUTHENTICATION ---
session_start();

if (!isset($_SESSION['admin_email']) && !isset($_COOKIE['admin_login_email'])) {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['admin_email']) && isset($_COOKIE['admin_login_email'])) {
    $_SESSION['admin_email'] = $_COOKIE['admin_login_email'];
}

$logged_in_admin_email = $_SESSION['admin_email'];

// --- Database Connection ---
$host = "localhost";
$username = "root";
$password = "";
$database = "rental";

$conn = mysqli_connect($host, $username, $password, $database);
if (!$conn) {
    error_log("Database Connection failed: " . mysqli_connect_error());
    die("A critical server error occurred. Please contact support.");
}

// --- PROCESS FORM SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    
    $original_regno = trim($_POST['original_regno'] ?? '');
    $vehicaltype = trim($_POST['vehicaltype'] ?? '');
    $vehicalname = trim($_POST['vehicalname'] ?? '');
    $registrationno = strtoupper(trim($_POST['registrationno'] ?? ''));
    $price = intval($_POST['price'] ?? 0);
    $stat = trim($_POST['stat'] ?? 'available');

    // Validation
    if (empty($original_regno) || empty($vehicaltype) || empty($vehicalname) || empty($registrationno) || $price <= 0) {
        $_SESSION['update_error'] = "All fields are required and price must be greater than 0.";
    }
    // Validate registration number format
    elseif (!preg_match('/^[A-Z]{2}-[0-9]{2}-[A-Z]{1,2}-[0-9]{4}$/', $registrationno)) {
        $_SESSION['update_error'] = "Invalid registration number format. Use format: GJ-06-SC-4196";
    }
    // Validate vehicle type
    elseif (!in_array(strtoupper($vehicaltype), ['CAR', 'BIKE'])) {
        $_SESSION['update_error'] = "Invalid vehicle type.";
    }
    // Validate status
    elseif (!in_array($stat, ['available', 'rented', 'maintenance'])) {
        $_SESSION['update_error'] = "Invalid status value.";
    }
    else {
        // Check if registration number already exists (if changed)
        if ($registrationno !== $original_regno) {
            $check_stmt = $conn->prepare("SELECT vid FROM vehicals WHERE registration_no = ? AND registration_no != ?");
            $check_stmt->bind_param('ss', $registrationno, $original_regno);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $_SESSION['update_error'] = "A vehicle with registration number '$registrationno' already exists.";
                $check_stmt->close();
            } else {
                $check_stmt->close();
                
                // Handle image upload
                $imageData = null;
                $updateImage = false;

                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    $fileType = $_FILES['image']['type'];
                    
                    if (!in_array($fileType, $allowedTypes)) {
                        $_SESSION['update_error'] = "Invalid image type. Only JPEG, PNG, and GIF are allowed.";
                    }
                    elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                        $_SESSION['update_error'] = "Image size must be less than 5MB.";
                    }
                    else {
                        $imageData = base64_encode(file_get_contents($_FILES['image']['tmp_name']));
                        $updateImage = true;
                    }
                }

                // Proceed with update if no errors
                if (!isset($_SESSION['update_error'])) {
                    if ($updateImage) {
                        $stmt = $conn->prepare("UPDATE vehicals SET vehical_type = ?, vehicalname = ?, registration_no = ?, price = ?, image = ?, stat = ? WHERE registration_no = ?");
                        $stmt->bind_param('sssisss', $vehicaltype, $vehicalname, $registrationno, $price, $imageData, $stat, $original_regno);
                    } else {
                        $stmt = $conn->prepare("UPDATE vehicals SET vehical_type = ?, vehicalname = ?, registration_no = ?, price = ?, stat = ? WHERE registration_no = ?");
                        $stmt->bind_param('sssiss', $vehicaltype, $vehicalname, $registrationno, $price, $stat, $original_regno);
                    }

                    if ($stmt->execute()) {
                        if ($stmt->affected_rows > 0) {
                            $_SESSION['update_success'] = "Vehicle updated successfully!";
                            $original_regno = $registrationno; // Update for display
                        } else {
                            $_SESSION['update_error'] = "No changes were made to the vehicle.";
                        }
                    } else {
                        $_SESSION['update_error'] = "Error updating vehicle: " . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        } else {
            // Registration number not changed, proceed with update
            $imageData = null;
            $updateImage = false;

            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                $fileType = $_FILES['image']['type'];
                
                if (!in_array($fileType, $allowedTypes)) {
                    $_SESSION['update_error'] = "Invalid image type. Only JPEG, PNG, and GIF are allowed.";
                }
                elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                    $_SESSION['update_error'] = "Image size must be less than 5MB.";
                }
                else {
                    $imageData = base64_encode(file_get_contents($_FILES['image']['tmp_name']));
                    $updateImage = true;
                }
            }

            if (!isset($_SESSION['update_error'])) {
                if ($updateImage) {
                    $stmt = $conn->prepare("UPDATE vehicals SET vehical_type = ?, vehicalname = ?, registration_no = ?, price = ?, image = ?, stat = ? WHERE registration_no = ?");
                    $stmt->bind_param('sssisss', $vehicaltype, $vehicalname, $registrationno, $price, $imageData, $stat, $original_regno);
                } else {
                    $stmt = $conn->prepare("UPDATE vehicals SET vehical_type = ?, vehicalname = ?, registration_no = ?, price = ?, stat = ? WHERE registration_no = ?");
                    $stmt->bind_param('sssiss', $vehicaltype, $vehicalname, $registrationno, $price, $stat, $original_regno);
                }

                if ($stmt->execute()) {
                    if ($stmt->affected_rows > 0) {
                        $_SESSION['update_success'] = "Vehicle updated successfully!";
                    } else {
                        $_SESSION['update_error'] = "No changes were made to the vehicle.";
                    }
                } else {
                    $_SESSION['update_error'] = "Error updating vehicle: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
    
    // Reload the page to show updated data
    header("Location: " . $_SERVER['PHP_SELF']);
    echo '<form id="redirectForm" method="POST" action="' . $_SERVER['PHP_SELF'] . '">';
    echo '<input type="hidden" name="registrationno" value="' . htmlspecialchars($registrationno) . '">';
    echo '</form>';
    echo '<script>document.getElementById("redirectForm").submit();</script>';
    exit;
}

// --- GET VEHICLE DATA ---
$registrationno = isset($_POST['registrationno']) ? trim($_POST['registrationno']) : '';

if (empty($registrationno)) {
    header('Location: updatevehicle.php');
    exit;
}

// Fetch vehicle details
$stmt = $conn->prepare("SELECT * FROM vehicals WHERE registration_no = ?");
$stmt->bind_param('s', $registrationno);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Vehicle not found.");
}

$vehicle = $result->fetch_assoc();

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
<title>AdminHub - Update Vehicle Details</title>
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
    --blur-glass: blur(8px);
    --border-radius: 12px;
    --border-radius-small: 6px;
    --transition-duration: 0.3s;
}

/* --- 🌙 Dark Theme Variables --- */
body.dark-theme {
    --background: linear-gradient(to right, #1a1a1a 0%, #202020 40%, #292929 70%, #303030 100%);
    --text-color: #e8e8e8;
    --text-secondary: rgba(232, 232, 232, 0.8);
    --text-muted: rgba(232, 232, 232, 0.6);
    --gradient-primary: linear-gradient(to right, #444444 0%, #555555 40%, #666666 70%, #777777 100%);
    --gradient-accent: linear-gradient(135deg, var(--main-color) 0%, var(--second-color) 100%);
    --gradient-surface: linear-gradient(135deg, rgba(40, 40, 40, 0.6) 0%, rgba(55, 55, 55, 0.7) 100%);
    --card-bg-light: rgba(45, 45, 45, 0.9);
    --border: rgba(255, 255, 255, 0.1);
    --shadow-ambient: rgba(0, 0, 0, 0.3);
    --shadow-key: rgba(0, 0, 0, 0.5);
}

/* --- Base Styles --- */
body { 
    margin: 0; 
    font-family: 'Inter', sans-serif;
    background: var(--background); 
    color: var(--text-color);
    transition: background var(--transition-duration) ease, color var(--transition-duration) ease;
}
a { text-decoration: none; color: inherit; }
button { transition: all var(--transition-duration) ease; }

/* --- Content Area Styles --- */
.content { 
    margin-left: 0; 
    padding: 40px 20px; 
    min-height: 100vh;
    box-sizing: border-box;
    max-width: 1200px; 
    width: 95%; 
    margin: 0 auto; 
}

/* Header */
.content-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px; 
}

.header-left {
    display: flex;
    align-items: center;
    gap: 20px;
}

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

h2 { 
    color: var(--text-color); 
    margin-bottom: 0; 
    font-weight: 800;
    font-size: 2rem;
    border-left: 4px solid var(--main-color);
    padding-left: 15px;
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

/* Form Card */
.form-card {
    background: var(--card-bg-light); 
    border-radius: var(--border-radius); 
    overflow: hidden; 
    box-shadow: 0 8px 20px var(--shadow-key); 
    border: 1px solid var(--border);
    padding: 40px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
    margin-bottom: 25px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-group label {
    font-weight: 600;
    color: var(--text-color);
    margin-bottom: 10px;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 5px;
}

.form-group label .required {
    color: var(--main-color);
}

.form-group input,
.form-group select {
    padding: 12px 15px;
    border-radius: var(--border-radius-small);
    border: 1px solid var(--border);
    background: var(--gradient-surface);
    color: var(--text-color);
    font-size: 1rem;
    font-family: 'Inter', sans-serif;
    transition: all 0.3s ease;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: var(--main-color);
    box-shadow: 0 0 0 3px rgba(254, 91, 61, 0.1);
}

.form-group input[type="file"] {
    padding: 10px;
    cursor: pointer;
}

.form-help-text {
    font-size: 0.85rem;
    color: var(--text-muted);
    margin-top: 5px;
}

.current-image-wrapper {
    margin-top: 15px;
    padding: 15px;
    background: var(--gradient-surface);
    border-radius: var(--border-radius-small);
    border: 1px solid var(--border);
}

.current-image-label {
    font-size: 0.85rem;
    color: var(--text-secondary);
    margin-bottom: 10px;
    display: block;
    text-transform: uppercase;
    font-weight: 600;
    letter-spacing: 0.5px;
}

.current-image {
    max-width: 250px;
    width: 100%;
    border-radius: var(--border-radius-small);
    box-shadow: 0 4px 15px var(--shadow-key);
    border: 2px solid var(--border);
}

.form-actions {
    display: flex;
    gap: 15px;
    justify-content: flex-end;
    margin-top: 35px;
    padding-top: 25px;
    border-top: 1px solid var(--border);
}

/* Button Styles */
.btn {
    padding: 10px 20px;
    font-size: 0.9rem;
    cursor: pointer;
    border: none;
    border-radius: var(--border-radius-small);
    color: #fff;
    transition: all var(--transition-duration) ease;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-align: center;
}

.btn-primary {
    background: var(--gradient-accent);
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.4);
}

.btn-primary:hover {
    background: var(--gradient-hover);
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.6);
}

.btn-secondary {
    background: var(--gradient-primary);
    color: white;
    box-shadow: 0 4px 10px var(--shadow-key);
}

.btn-secondary:hover {
    filter: brightness(1.1);
    transform: translateY(-2px);
    box-shadow: 0 6px 15px var(--shadow-key);
}

/* Alert Messages */
.alert {
    padding: 15px 20px;
    border-radius: var(--border-radius-small);
    margin-bottom: 25px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 10px;
    border: 1px solid;
}

.alert i {
    font-size: 1.3rem;
}

.alert-success {
    background: rgba(39, 174, 96, 0.15);
    color: #27ae60;
    border-color: rgba(39, 174, 96, 0.3);
}

.alert-error {
    background: rgba(192, 57, 43, 0.15);
    color: #c0392b;
    border-color: rgba(192, 57, 43, 0.3);
}

/* Registration Number Format Helper */
.reg-format-hint {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 8px;
    padding: 8px 12px;
    background: rgba(254, 91, 61, 0.1);
    border-left: 3px solid var(--main-color);
    border-radius: var(--border-radius-small);
    font-size: 0.85rem;
    color: var(--text-secondary);
}

.reg-format-hint i {
    color: var(--main-color);
    font-size: 1rem;
}

/* Responsive Design */
@media (max-width: 768px) {
    .content {
        padding: 20px 10px;
    }

    .content-header {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }

    .header-left {
        flex-direction: column;
        gap: 15px;
    }

    h2 {
        font-size: 1.5rem;
    }

    .form-card {
        padding: 25px;
    }

    .form-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>
</head>
<body id="body-main">

<div class="content">
    <!-- Header -->
    <div class="content-header">
        <div class="header-left">
            <a href="updatevehicle.php" class="btn-go-back">
                <i class='bx bx-arrow-back'></i>
                <span>Go Back</span>
            </a>
            <h2>Update Vehicle Details</h2>
        </div>
        <button id="theme-toggle-btn" aria-label="Toggle Dark/Light Theme">
            <i class='bx bxs-sun' id="theme-icon"></i>
        </button>
    </div>

    <!-- Form Card -->
    <div class="form-card">
        <?php if (isset($_SESSION['update_success'])): ?>
            <div class="alert alert-success">
                <i class='bx bx-check-circle'></i>
                <span><?= htmlspecialchars($_SESSION['update_success']) ?></span>
            </div>
            <?php unset($_SESSION['update_success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['update_error'])): ?>
            <div class="alert alert-error">
                <i class='bx bx-error-circle'></i>
                <span><?= htmlspecialchars($_SESSION['update_error']) ?></span>
            </div>
            <?php unset($_SESSION['update_error']); ?>
        <?php endif; ?>

        <form action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>" method="POST" enctype="multipart/form-data" id="updateForm">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="original_regno" value="<?= htmlspecialchars($vehicle['registration_no']) ?>">
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="vehicaltype">
                        <i class='bx bx-category'></i>
                        Vehicle Type <span class="required">*</span>
                    </label>
                    <select name="vehicaltype" id="vehicaltype" required>
                        <option value="CAR" <?= strtoupper($vehicle['vehical_type']) === 'CAR' ? 'selected' : '' ?>>Car</option>
                        <option value="BIKE" <?= strtoupper($vehicle['vehical_type']) === 'BIKE' ? 'selected' : '' ?>>Bike</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="vehicalname">
                        <i class='bx bx-car'></i>
                        Vehicle Name <span class="required">*</span>
                    </label>
                    <input type="text" name="vehicalname" id="vehicalname" value="<?= htmlspecialchars($vehicle['vehicalname']) ?>" placeholder="e.g., Honda City" required>
                </div>

                <div class="form-group">
                    <label for="registrationno">
                        <i class='bx bx-id-card'></i>
                        Registration Number <span class="required">*</span>
                    </label>
                    <input type="text" name="registrationno" id="registrationno" value="<?= htmlspecialchars($vehicle['registration_no']) ?>" placeholder="GJ-06-SC-4196" required maxlength="15">
                    <div class="reg-format-hint">
                        <i class='bx bx-info-circle'></i>
                        <span>Format: <strong>GJ-06-SC-4196</strong> (State-District-Series-Number with dashes)</span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="price">
                        <i class='bx bx-rupee'></i>
                        Price (₹ per day) <span class="required">*</span>
                    </label>
                    <input type="number" name="price" id="price" value="<?= htmlspecialchars($vehicle['price']) ?>" min="0" step="1" placeholder="e.g., 1500" required>
                </div>

               

                <div class="form-group full-width">
                    <label for="image">
                        <i class='bx bx-image-add'></i>
                        Vehicle Image
                    </label>
                    <input type="file" name="image" id="image" accept="image/*">
                    <p class="form-help-text">
                        Leave empty to keep current image. Max size: 5MB (JPEG, PNG, GIF)
                    </p>
                    
                    <?php if (!empty($vehicle['image'])): ?>
                        <div class="current-image-wrapper">
                            <span class="current-image-label">Current Image:</span>
                            <img src="data:image/jpeg;base64,<?= $vehicle['image'] ?>" alt="Current Vehicle Image" class="current-image">
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-actions">
                <a href="updatevehicle.php" class="btn btn-secondary">
                    <i class='bx bx-x'></i>
                    Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class='bx bx-check'></i>
                    Update Vehicle
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const body = document.getElementById('body-main');
const themeToggleBtn = document.getElementById('theme-toggle-btn');
const themeIcon = document.getElementById('theme-icon');
const regInput = document.getElementById('registrationno');

// Theme Toggle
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

// Registration Number Auto-Format
function formatRegistrationNumber(value) {
    let cleaned = value.replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
    let formatted = '';
    
    if (cleaned.length > 0) {
        formatted += cleaned.substring(0, 2);
    }
    if (cleaned.length > 2) {
        formatted += '-' + cleaned.substring(2, 4);
    }
    if (cleaned.length > 4) {
        formatted += '-' + cleaned.substring(4, 6);
    }
    if (cleaned.length > 6) {
        formatted += '-' + cleaned.substring(6, 10);
    }
    
    return formatted;
}

regInput.addEventListener('input', function(e) {
    const cursorPosition = e.target.selectionStart;
    const oldValue = e.target.value;
    const newValue = formatRegistrationNumber(oldValue);
    
    e.target.value = newValue;
    
    if (newValue.length > oldValue.length) {
        e.target.setSelectionRange(cursorPosition + 1, cursorPosition + 1);
    } else {
        e.target.setSelectionRange(cursorPosition, cursorPosition);
    }
});

// Form Validation
document.getElementById('updateForm').addEventListener('submit', function(e) {
    const regNo = regInput.value;
    const regPattern = /^[A-Z]{2}-[0-9]{2}-[A-Z]{1,2}-[0-9]{4}$/;
    
    if (!regPattern.test(regNo)) {
        e.preventDefault();
        alert('Please enter registration number in correct format:\nGJ-06-SC-4196\n(State-District-Series-Number)');
        regInput.focus();
        return false;
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        applyTheme(savedTheme);
    } else {
        applyTheme('light'); 
    }

    themeToggleBtn.addEventListener('click', toggleTheme);
    
    if (regInput.value) {
        regInput.value = formatRegistrationNumber(regInput.value);
    }
});
</script>
</body>
</html>
