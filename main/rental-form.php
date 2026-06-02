<?php
session_start();

// Fetch email from session as set during login
$email = isset($_SESSION['sessionemail']) ? $_SESSION['sessionemail'] : '';

// Vehicle data posted to rental form page via POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['registrationno'], $_POST['vehicle_name'], $_POST['price'], $_POST['image_url'])) {
        $registrationno = $_POST['registrationno'];
        $vehicle_name = $_POST['vehicle_name'];
        $price = $_POST['price'];
        $image_url = $_POST['image_url'];
    } else {
        $error_message = "Please fill out all required fields.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title> Rental Form</title>
    <link rel="shortcut icon" type="image/png" href="img/jeep.png" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css" />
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
    --input-bg: rgba(255, 255, 255, 0.95);
    --input-border: rgba(0, 0, 0, 0.15);
    --input-focus-border: var(--main-color);
    --input-focus-shadow: 0 0 0 3px rgba(254, 91, 61, 0.2);
    --blur-glass: blur(8px);
    --border-radius: clamp(12px, 2vw, 24px);
    --border-radius-small: 8px;
    --transition-smooth: cubic-bezier(0.4, 0, 0.2, 1);
    --font-primary: 'Inter', 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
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
    --input-bg: rgba(40, 40, 40, 0.95);
    --input-border: rgba(255, 255, 255, 0.15);
    --input-focus-border: var(--second-color);
    --input-focus-shadow: 0 0 0 3px rgba(255, 172, 56, 0.2);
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
    background: #292929;
}
body.dark-theme html::-webkit-scrollbar-thumb {
    background: var(--second-color);
    border: 1px solid #1a1a1a;
}


html::-webkit-scrollbar-thumb:hover {
    background: var(--main-color);
    box-shadow: 0 2px 8px rgba(254, 91, 61, 0.3);
}


/* Body Styling */
body {
    min-height: 100vh;
    background: var(--background);
    color: var(--text-color);
    line-height: 1.6;
    overflow-x: hidden; 
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    padding: 2rem;
    transition: background 0.4s var(--transition-smooth), color 0.4s var(--transition-smooth);
}


/* Theme Toggle Button - Fixed Position */
.theme-toggle {
    position: fixed;
    top: 1.5rem;
    right: 1.5rem;
    z-index: 1000;
}


.theme-toggle button {
    background: var(--gradient-surface);
    border: var(--card-border);
    border-radius: var(--border-radius-small);
    padding: 0.7rem 0.9rem;
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    color: var(--text-color);
    font-size: 1.3rem;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: var(--card-shadow);
}


.theme-toggle button:hover {
    background: var(--button-hover-gradient);
    color: #fff;
    transform: translateY(-2px);
    box-shadow: var(--card-hover-shadow);
}


/* Container Styling */
.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 1rem;
}


/* Heading Styling */
.heading {
    text-align: center;
    margin-bottom: 1.5rem;
}


.heading span {
    color: var(--text-muted);
    font-size: clamp(0.85rem, 1.5vw, 0.95rem);
    text-transform: uppercase;
    letter-spacing: 2px;
    font-weight: 600;
    display: block;
    margin-bottom: 0.3rem;
}


.heading h1 {
    font-size: clamp(1.8rem, 4vw, 2.5rem);
    font-weight: 700;
    background: var(--gradient-text);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}


/* Box/Card Styling - Following main.php pattern */
.rental-form-section {
    display: flex;
    flex-direction: column; 
    justify-content: center;
    align-items: center;
    min-height: calc(100vh - 8rem); /* Adjusted to move content up */
    padding: 1rem 0;
}


.box {
    display: flex;
    gap: 1.5rem;
    padding: 1.5rem;
    border-radius: var(--border-radius);
    background: var(--card-bg-gradient);
    border: var(--card-border);
    box-shadow: var(--card-shadow);
    transition: all 0.4s var(--transition-smooth);
    max-width: 1000px;
    width: 100%;
    flex-wrap: wrap;
    align-items: flex-start;
}


.box:hover {
    box-shadow: var(--card-hover-shadow);
    transform: translateY(-5px);
}


/* Vehicle Display Section */
.vehicle-display {
    flex: 1;
    min-width: 280px;
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}


.box-img {
    width: 100%;
    border-radius: var(--border-radius-small);
    overflow: hidden;
    box-shadow: 0 8px 20px var(--shadow-key);
    position: relative;
}


.box-img img {
    width: 100%;
    height: 300px;
    object-fit: cover;
    object-position: center;
    transition: transform 0.4s var(--transition-smooth);
    display: block;
}


.box-img:hover img {
    transform: scale(1.08);
}


.vehicle-details {
    text-align: center;
    padding: 1rem;
    background: var(--gradient-surface);
    border-radius: var(--border-radius-small);
    border: var(--card-border);
}


.vehicle-details p {
    color: var(--text-muted);
    font-size: 0.9rem;
    font-weight: 500;
    margin-bottom: 0.5rem;
    letter-spacing: 1px;
}


.vehicle-details h3 {
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 0.75rem;
    color: var(--text-color);
}


.vehicle-details h2 {
    font-size: 2rem;
    font-weight: 800;
    background: var(--gradient-text);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}


.vehicle-details h2 span {
    font-size: 1rem;
    opacity: 0.7;
}


#result {
    margin-top: 1rem;
    padding: 1rem;
    background: var(--card-background);
    border-radius: var(--border-radius-small);
    border: 2px solid var(--main-color);
    font-size: 1rem;
    font-weight: 600;
    color: var(--text-color);
}


/* Form Section */
.form-section {
    flex: 1;
    min-width: 320px;
    display: flex;
    flex-direction: column;
    gap: 1rem;
}


.form-section h2 {
    font-size: 1.8rem;
    font-weight: 700;
    background: var(--gradient-text);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 0.5rem;
}


.form-group {
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
    margin-bottom: 0.8rem;
}


.form-group label {
    font-weight: 600;
    font-size: 0.95rem;
    color: var(--text-color);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}


.form-group label i {
    color: var(--main-color);
}


.form-group input[type="date"] {
    width: 100%;
    padding: 0.9rem 1rem;
    border: 2px solid var(--input-border);
    border-radius: var(--border-radius-small);
    background: var(--input-bg);
    color: var(--text-color);
    font-size: 1rem;
    font-weight: 500;
    transition: all 0.3s var(--transition-smooth);
}


.form-group input[type="date"]:focus {
    border-color: var(--input-focus-border);
    outline: none;
    box-shadow: var(--input-focus-shadow);
    background: var(--card-background);
}


/* Submit Button */
.btn-rent {
    width: 100%;
    padding: 1rem 2rem;
    background: var(--gradient-text);
    color: #fff;
    border: none;
    border-radius: var(--border-radius-small);
    font-size: 1.1rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    box-shadow: 0 6px 20px rgba(254, 91, 61, 0.4);
    text-transform: uppercase;
    letter-spacing: 1px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}


.btn-rent:hover {
    background: var(--button-hover-gradient);
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(254, 91, 61, 0.6);
}


.btn-rent:active {
    transform: translateY(-1px);
}


/* Message Styling */
.message {
    padding: 0.8rem 1rem;
    border-radius: var(--border-radius-small);
    font-weight: 600;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    animation: fadeIn 0.5s var(--transition-smooth);
}


@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}


#error-message {
    background: rgba(211, 47, 47, 0.15);
    border: 2px solid #D32F2F;
    color: #D32F2F;
}


#success-message {
    background: rgba(56, 142, 60, 0.15);
    border: 2px solid #388E3C;
    color: #388E3C;
}


/* Cancellation Policy Styling */
.cancellation-policy {
    background: var(--gradient-surface);
    border: var(--card-border);
    border-radius: var(--border-radius-small);
    padding: 0;
    margin-bottom: 1rem;
    overflow: hidden;
}


.policy-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.2rem;
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
    user-select: none;
}


.policy-header:hover {
    background: var(--card-background);
}


.policy-header-left {
    display: flex;
    align-items: center;
    gap: 0.6rem;
}


.policy-header h3 {
    font-size: 1rem;
    font-weight: 700;
    color: var(--text-color);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}


.policy-header h3 i {
    color: var(--main-color);
    font-size: 1.2rem;
}


.policy-toggle-icon {
    color: var(--text-muted);
    font-size: 1.3rem;
    transition: transform 0.3s var(--transition-smooth);
}


.policy-toggle-icon.active {
    transform: rotate(180deg);
}


.policy-content {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s var(--transition-smooth), padding 0.4s var(--transition-smooth);
}


.policy-content.active {
    max-height: 500px;
    padding: 0 1.2rem 1.2rem 1.2rem;
}


.policy-grid {
    display: flex;
    flex-direction: column;
    gap: 0.6rem;
    margin-bottom: 1rem;
}


.policy-item {
    display: flex;
    align-items: center;
    gap: 0.7rem;
    padding: 0.5rem 0.7rem;
    background: var(--card-background);
    border-radius: var(--border-radius-small);
    border-left: 3px solid var(--main-color);
    transition: all 0.3s var(--transition-smooth);
}


.policy-item:hover {
    transform: translateX(5px);
    box-shadow: var(--card-shadow);
}


.policy-item i {
    font-size: 1.1rem;
    flex-shrink: 0;
}


.policy-item:nth-child(1) i,
.policy-item:nth-child(2) i {
    color: #388E3C;
}


.policy-item:nth-child(3) i,
.policy-item:nth-child(4) i {
    color: #F57C00;
}


.policy-item.no-refund {
    border-left-color: #D32F2F;
}


.policy-item.no-refund i {
    color: #D32F2F;
}


.policy-item span {
    font-size: 0.85rem;
    color: var(--text-color);
}


.policy-item strong {
    font-weight: 600;
}


.policy-acknowledgment {
    display: flex;
    align-items: center;
    gap: 0.7rem;
    padding: 0.8rem;
    background: var(--card-background);
    border-radius: var(--border-radius-small);
    border: 2px solid var(--input-border);
    cursor: pointer;
    transition: all 0.3s var(--transition-smooth);
}


.policy-acknowledgment:hover {
    border-color: var(--main-color);
    box-shadow: var(--card-shadow);
}


.policy-acknowledgment.checked {
    border-color: #388E3C;
    background: rgba(56, 142, 60, 0.1);
}


.policy-acknowledgment input[type="checkbox"] {
    width: 1.2rem;
    height: 1.2rem;
    cursor: pointer;
    accent-color: var(--main-color);
}


.policy-acknowledgment label {
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--text-color);
    cursor: pointer;
    margin: 0;
    flex: 1;
}


/* --- BACK BUTTON FIXED AT TOP LEFT --- */
.back-navigation {
    position: fixed;
    top: 1.5rem;
    left: 1.5rem;
    z-index: 10001; /* higher than theme toggle */
    display: flex;
    gap: 0.5rem;
    align-items: center;
    background: none;
    margin: 0;
}

.btn-go-back {
    background: var(--gradient-primary);
    color: white;
    border: none;
    padding: 10px 15px;
    font-size: 1rem;
    cursor: pointer;
    border-radius: var(--border-radius-small);
    transition: all var(--transition-duration, 0.3s) ease;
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

.back-navigation {
    position: fixed;
    top: 1.5rem;
    left: 1.5rem;
    z-index: 10001;
    background: none;
}

.back-navigation .btn-go-back {
    min-width: 107px; /* for slightly wider button */
}




/* Responsive Design */
@media (max-width: 768px) {
    body {
        padding: 1rem;
        padding-top: 4rem;
    }

    .theme-toggle {
        top: 1rem;
        right: 1rem;
    }

    .theme-toggle button {
        padding: 0.6rem 0.8rem;
        font-size: 1.1rem;
    }

    .box {
        flex-direction: column;
        padding: 1.5rem;
        gap: 1.5rem;
    }

    .vehicle-display,
    .form-section {
        min-width: 100%;
    }

    .box-img img {
        height: 250px;
    }

    .heading h1 {
        font-size: 2rem;
    }

    .form-section h2 {
        font-size: 1.5rem;
        text-align: center;
    }

    /* Back button remains fixed, no changed margins */

}


@media (max-width: 480px) {
    .vehicle-details h2 {
        font-size: 1.5rem;
    }

    .vehicle-details h3 {
        font-size: 1.2rem;
    }

   .btn-rent {
    padding: 0.9rem 1.5rem; 
    font-size: 1rem;
   }
    
}
    </style>
</head>
<body>

    <!-- Back button fixed at top left -->
    <div class="back-navigation">
    <a href="javascript:history.back()" class="btn-go-back">
        <i class='bx bx-arrow-back'></i> Go Back
    </a>
</div>


    <main>
        <div class="container">

            <section class="rental-form-section">

                <div class="box">
                    <div class="vehicle-display">
                        <div class="box-img">
                            <img src="data:image;base64,<?php echo htmlspecialchars($image_url ?? ''); ?>" alt="Vehicle Image" />
                        </div>
                        <div class="vehicle-details">
                            <p><?php echo htmlspecialchars($registrationno ?? ''); ?></p>
                            <h3><?php echo htmlspecialchars($vehicle_name ?? ''); ?> </h3>
                            <h2>₹<?php echo htmlspecialchars($price ?? ''); ?><span>/day</span></h2>
                            <input type="hidden" id="price" value="<?php echo htmlspecialchars($price ?? ''); ?>" />
                            <div id="result"></div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2>Booking Details</h2>
                        
                        <div class="cancellation-policy">
                            <div class="policy-header" onclick="togglePolicy()">
                                <div class="policy-header-left">
                                    <h3><i class='bx bx-info-circle'></i> Cancellation Policy</h3>
                                </div>
                                <i class='bx bx-chevron-down policy-toggle-icon' id="policyToggleIcon"></i>
                            </div>
                            <div class="policy-content" id="policyContent">
                                <div class="policy-grid">
                                    <div class="policy-item">
                                        <i class='bx bx-check-circle'></i>
                                        <span><strong>Before 7 days:</strong> 100% refund</span>
                                    </div>
                                    <div class="policy-item">
                                        <i class='bx bx-check-circle'></i>
                                        <span><strong>Before 5 days:</strong> 50% refund</span>
                                    </div>
                                    <div class="policy-item">
                                        <i class='bx bx-error-circle'></i>
                                        <span><strong>Before 3 days:</strong> 30% refund</span>
                                    </div>
                                    <div class="policy-item">
                                        <i class='bx bx-error-circle'></i>
                                        <span><strong>Before 1 day:</strong> 10% refund</span>
                                    </div>
                                    <div class="policy-item no-refund">
                                        <i class='bx bx-x-circle'></i>
                                        <span><strong>On pickup day:</strong> 0% refund</span>
                                    </div>
                                </div>
                                <div class="policy-acknowledgment" id="policyAck" onclick="toggleAcknowledgment()">
                                    <input type="checkbox" id="policyCheckbox" required />
                                    <label for="policyCheckbox">I have read and agree to the cancellation policy</label>
                                </div>
                            </div>
                        </div>

                        <form method="post" action="payment.php" onsubmit="return validateForm()">
                            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>" />
                            <input type="hidden" name="registrationno" value="<?php echo htmlspecialchars($registrationno ?? ''); ?>" />
                            <input type="hidden" id="totaldays" name="totaldays" />
                            <input type="hidden" id="totalprice" name="totalprice" />

                            <div class="form-group">
                                <label for="pickupDate">
                                    <i class='bx bx-calendar'></i>
                                    Pickup Date
                                </label>
                                <input type="date" id="pickupDate" name="pickupdate" required />
                            </div>

                            <div class="form-group">
                                <label for="returnDate">
                                    <i class='bx bx-calendar-check'></i>
                                    Return Date
                                </label>
                                <input type="date" id="returnDate" name="returndate" required />
                            </div>

                            <div id="error-message" class="message" style="display: none;"></div>
                            <div id="success-message" class="message" style="display: none;"></div>

                            <button type="submit" name="submit" class="btn-rent">
                                <i class='bx bx-car'></i>
                                Rent Now
                            </button>
                        </form>
                    </div>
                </div>
            </section>

        </div>
    </main>

    <div class="theme-toggle">
        <button id="theme-toggle-btn" aria-label="Toggle Dark/Light Theme">
            <i class='bx bxs-sun' id="theme-icon"></i>
        </button>
    </div>

    <script>
        // Theme Toggle Functionality
        const themeToggleBtn = document.getElementById('theme-toggle-btn');
        const themeIcon = document.getElementById('theme-icon');
        const body = document.body;

        // Check for saved theme preference or default to 'light'
        const currentTheme = localStorage.getItem('theme') || 'light';
        if (currentTheme === 'dark') {
            body.classList.add('dark-theme');
            themeIcon.classList.replace('bxs-sun', 'bxs-moon');
        }

        themeToggleBtn.addEventListener('click', () => {
            body.classList.toggle('dark-theme');
            
            if (body.classList.contains('dark-theme')) {
                themeIcon.classList.replace('bxs-sun', 'bxs-moon');
                localStorage.setItem('theme', 'dark');
            } else {
                themeIcon.classList.replace('bxs-moon', 'bxs-sun');
                localStorage.setItem('theme', 'light');
            }
        });

        // Date Calculation and Validation
        function calculateDateDifference() {
            const startDate = new Date(document.getElementById("pickupDate").value);
            const endDate = new Date(document.getElementById("returnDate").value);
            const price = document.getElementById("price").value;

            if (!startDate || !endDate || isNaN(startDate) || isNaN(endDate)) {
                document.getElementById("result").innerHTML = "";
                return;
            }

            const differenceInMs = endDate.getTime() - startDate.getTime();
            let differenceInDays = Math.floor(differenceInMs / (1000 * 60 * 60 * 24));
            if (differenceInDays < 0) differenceInDays = 0;

            const totalprice = differenceInDays * price;

            document.getElementById("result").innerHTML = 
                `<strong>Total Days:</strong> ${differenceInDays}<br/><strong>Total Price:</strong> ₹${totalprice}`;
            document.getElementById("totaldays").value = differenceInDays;
            document.getElementById("totalprice").value = totalprice;
        }

        // Set today's date as minimum for pickup date
        const today = new Date().toISOString().split("T")[0];
        document.getElementById("pickupDate").min = today;

        // Pickup date change handler
        document.getElementById("pickupDate").addEventListener("input", function () {
            const pickupDate = new Date(this.value);
            const returnDateInput = document.getElementById("returnDate");

            const minReturnDate = new Date(pickupDate);
            minReturnDate.setDate(minReturnDate.getDate() + 1);

            returnDateInput.min = minReturnDate.toISOString().split("T")[0];
            
            if (returnDateInput.value && new Date(returnDateInput.value) < minReturnDate) {
                returnDateInput.value = minReturnDate.toISOString().split("T")[0];
            }

            calculateDateDifference();
        });

        // Event listeners for date inputs
        document.getElementById("pickupDate").addEventListener("input", calculateDateDifference);
        document.getElementById("returnDate").addEventListener("input", calculateDateDifference);

        // Cancellation Policy Toggle
        function togglePolicy() {
            const policyContent = document.getElementById("policyContent");
            const toggleIcon = document.getElementById("policyToggleIcon");
            
            policyContent.classList.toggle("active");
            toggleIcon.classList.toggle("active");
        }

        // Policy Acknowledgment Toggle
        function toggleAcknowledgment() {
            const checkbox = document.getElementById("policyCheckbox");
            const ackContainer = document.getElementById("policyAck");
            
            checkbox.checked = !checkbox.checked;
            
            if (checkbox.checked) {
                ackContainer.classList.add("checked");
            } else {
                ackContainer.classList.remove("checked");
            }
        }

        // Prevent checkbox click from bubbling
        document.getElementById("policyCheckbox").addEventListener("click", function(e) {
            e.stopPropagation();
        });

        // Form Validation
        function validateForm() {
            const pickupDate = document.getElementById("pickupDate").value;
            const returnDate = document.getElementById("returnDate").value;
            const policyCheckbox = document.getElementById("policyCheckbox");
            const errorMessage = document.getElementById("error-message");
            const successMessage = document.getElementById("success-message");

            // Hide previous messages
            errorMessage.style.display = "none";
            successMessage.style.display = "none";

            if (!policyCheckbox.checked) {
                errorMessage.innerHTML = '<i class="bx bx-error-circle"></i> Please read and agree to the cancellation policy';
                errorMessage.style.display = "flex";
                // Open policy if closed
                const policyContent = document.getElementById("policyContent");
                const toggleIcon = document.getElementById("policyToggleIcon");
                if (!policyContent.classList.contains("active")) {
                    policyContent.classList.add("active");
                    toggleIcon.classList.add("active");
                }
                return false;
            } else if (new Date(returnDate) < new Date(pickupDate)) {
                errorMessage.innerHTML = '<i class="bx bx-error-circle"></i> Return date cannot be earlier than pickup date';
                errorMessage.style.display = "flex";
                return false;
            } else if (pickupDate === returnDate) {
                errorMessage.innerHTML = '<i class="bx bx-error-circle"></i> Pickup date and return date cannot be the same';
                errorMessage.style.display = "flex";
                return false;
            } else if (!pickupDate || !returnDate) {
                errorMessage.innerHTML = '<i class="bx bx-error-circle"></i> Please select both pickup and return dates';
                errorMessage.style.display = "flex";
                return false;
            } else {
                successMessage.innerHTML = '<i class="bx bx-check-circle"></i> Processing payment...';
                successMessage.style.display = "flex";
                return true; // Allow form submission
            }
        }
    </script>
</body>
</html>
