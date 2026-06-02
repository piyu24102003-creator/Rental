<?php
// --- 1. CONFIGURATION, SESSION & TOOLKIT SETUP ---
session_start();

// Check if user is logged in for security on booking payments
if (isset($_POST['submit']) && !isset($_SESSION['sessionemail'])) {
    header("Location: index.php");
    exit();
}

// --- REQUIRED PHPMailer INCLUDES ---
// IMPORTANT: Adjust these paths if your PHPMailer setup is different (e.g., using Composer)
require 'PHPMailer/src/Exception.php'; 
require 'PHPMailer/src/PHPMailer.php'; 
require 'PHPMailer/src/SMTP.php'; 

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// --- Database Credentials ---
$host = "localhost"; 
$db_username = "root"; 
$db_password = ""; 
$database = "rental"; 

// --- Email Configuration (MUST match bookings.php) ---
// IMPORTANT: For Gmail, $smtp_password must be an App Password.
$smtp_host = 'smtp.gmail.com'; 
$smtp_username = 'anshkayasth1007@gmail.com'; 
$smtp_password = 'pyokbzpxopaebqfz'; 
$admin_email = 'anshkayasth1007@gmail.com'; 
$admin_name = "Cars4Rent ";

// Create database connection
$conn = new mysqli($host, $db_username, $db_password, $database);
if ($conn->connect_error) {
    error_log("Database Connection failed: " . $conn->connect_error);
    die("A critical server error occurred. Please contact support.");
}


// ------------------------------------------------------------------------------------------------------------------------------------------------
// --- 2. UTILITY FUNCTIONS (For Initial Booking Receipt Email) ---
// ------------------------------------------------------------------------------------------------------------------------------------------------

/**
 * Generates email-compatible HTML receipt content (for initial booking).
 */
function getReceiptHtml($rental_id, $registrationno, $pickupdate, $returndate, $amount, $pay_id, $admin_email) {
    $pickup_f = date('d M Y', strtotime($pickupdate));
    $return_f = date('d M Y', strtotime($returndate));
    $currency = '₹';
    
    return '
    <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #ddd; border-radius: 8px; overflow: hidden; background-color: #ffffff;">
        <div style="padding: 20px; text-align: center; background-color: #fe5b3d; color: #ffffff;">
            <h2 style="margin: 0;">Rental Confirmed!</h2>
            <p style="margin: 5px 0 0;">Booking ID: #' . htmlspecialchars($rental_id) . '</p>
        </div>
        <div style="padding: 20px;">
            <h3 style="color: #fe5b3d; border-bottom: 2px solid #fe5b3d; padding-bottom: 5px;">Summary</h3>
            <p><strong>Vehicle:</strong> ' . htmlspecialchars($registrationno) . '</p>
            <p><strong>Pickup Date:</strong> ' . $pickup_f . '</p>
            <p><strong>Expected Return Date:</strong> ' . $return_f . '</p>
            
            <h3 style="color: #fe5b3d; border-bottom: 2px solid #fe5b3d; padding-bottom: 5px; margin-top: 20px;">Payment Details</h3>
            <p><strong>Amount Paid:</strong> ' . $currency . number_format($amount, 2) . '</p>
            <p><strong>Transaction ID:</strong> ' . htmlspecialchars($pay_id) . '</p>
            <p style="text-align: center; color: #888; margin-top: 30px;">
                Your booking is confirmed. Please keep this receipt.
            </p>
        </div>
        <div style="padding: 15px; text-align: center; border-top: 1px solid #ddd; background-color: #f7f7f7;">
            Cars4Rent Support | Contact: ' . htmlspecialchars($admin_email) . '
        </div>
    </div>';
}

/**
 * Sends the receipt email for the initial booking.
 */
function sendReceiptEmail($customer_email, $rental_id, $registrationno, $pickupdate, $returndate, $amount, $pay_id, $admin_email, $admin_name, $smtp_host, $smtp_username, $smtp_password) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $smtp_host;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp_username;
        $mail->Password   = $smtp_password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;

        $mail->setFrom($admin_email, $admin_name);
        $mail->addAddress($customer_email);

        $mail->isHTML(true);
        $mail->Subject = 'Rental Confirmation and Receipt #' . $rental_id;
        $mail->Body    = getReceiptHtml($rental_id, $registrationno, $pickupdate, $returndate, $amount, $pay_id, $admin_email);
        $mail->AltBody = 'Your rental confirmed.';

        $mail->send();
        error_log("Initial receipt email successfully sent for rental ID: " . $rental_id);

    } catch (Exception $e) {
        error_log("Initial receipt email failed to send. Mailer Error: {$mail->ErrorInfo}");
    }
}
// --- END OF UTILITY FUNCTIONS ---


// ------------------------------------------------------------------------------------------------------------------------------------------------
// --- 3. MAIN LOGIC FLOW ---
// ------------------------------------------------------------------------------------------------------------------------------------------------

// === CASE 1: INITIAL FORM SUBMISSION (TRIGGER PAYMENT GATEWAY FOR BOOKING) ===
if (isset($_POST['submit'])) {
    
    $amount = filter_input(INPUT_POST, 'totalprice', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $registrationno = filter_input(INPUT_POST, 'registrationno', FILTER_SANITIZE_STRING);
    $pickupdate = filter_input(INPUT_POST, 'pickupdate', FILTER_SANITIZE_STRING);
    $returndate = filter_input(INPUT_POST, 'returndate', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);

    if (empty($amount) || empty($registrationno) || empty($email)) {
        die("Missing required rental details.");
    }

    // Store details in session for later processing after payment success
    $_SESSION['amount'] = $amount;
    $_SESSION['registrationno'] = $registrationno;
    $_SESSION['pickupdate'] = $pickupdate;
    $_SESSION['returndate'] = $returndate;
    $_SESSION['email'] = $email;
    
    // Set a flag to indicate an ongoing payment attempt
    $_SESSION['payment_attempt'] = true;

    // HTML to display the Razorpay checkout
    ?>
    <!DOCTYPE html>
    <html lang="en"><head><title></title></head><body>
    <p></p>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        var options = {
            "key": "rzp_test_yfGlkbMdtYVqQ2", // **REPLACE WITH YOUR ACTUAL RAZORPAY KEY**
            "amount": "<?php echo (int)($amount * 100);?>", // Convert to lowest currency unit (paise)
            "currency": "INR",
            "name": "Car Rental",
            "description": "Test Transaction for Rental: <?php echo $registrationno; ?>",
            "handler": function (response) {
                // Redirect back to payment.php with the payid to trigger Case 2 (SUCCESS)
                window.location.href = "<?php echo basename(__FILE__); ?>?payid=" + response.razorpay_payment_id;
            },
            "modal": {
                "ondismiss": function() {
                    // Redirect to failure page/main page if modal is closed (FAILURE/CANCEL)
                    window.location.href = "<?php echo basename(__FILE__); ?>?status=payment_cancelled";
                }
            }
        };
        var rzp1 = new Razorpay(options);
        rzp1.open();
    </script></body></html>
    <?php
    exit;

// --------------------------------------------------------------------------------

// === CASE 2: RAZORPAY CALLBACK (PAYMENT SUCCESS FOR INITIAL BOOKING) ===
} elseif (isset($_GET['payid']) && isset($_SESSION['registrationno'])) {
    
    $pay_id = htmlspecialchars($_GET['payid']);
    
    // Retrieve details from session
    $registrationno = $_SESSION['registrationno'];
    $pickupdate = $_SESSION['pickupdate'];
    $returndate = $_SESSION['returndate'];
    $amount = $_SESSION['amount'];
    $email = $_SESSION['email'];
    
    // Clear session variables after successful retrieval and payment
    unset($_SESSION['amount'], $_SESSION['registrationno'], $_SESSION['pickupdate'], $_SESSION['returndate'], $_SESSION['email'], $_SESSION['payment_attempt']);

    // 1. Insert rental record
    $sql = "INSERT INTO rented (registration_no, pickupdate, returndate, email, price, paymentid, remarks, stat) 
            VALUES (?, ?, ?, ?, ?, ?, 'Rented - Payment Confirmed', 'rented')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssds", $registrationno, $pickupdate, $returndate, $email, $amount, $pay_id);

    if ($stmt->execute()) {
        $rental_id = $conn->insert_id; 
        
        // 2. Update vehicle status 
        $update_sql = "UPDATE vehicals SET stat = 'rented' WHERE registration_no = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("s", $registrationno);
        $update_stmt->execute();
        $update_stmt->close();
        
        $conn->close();

        // 3. Instant Redirect to prevent user wait time
        ignore_user_abort(true); set_time_limit(0); session_write_close(); 
        header("Location: bookings.php?status=payment_successful&id=" . $rental_id); 
        header("Connection: close"); header("Content-Length: 0"); flush(); 
        
        // 4. Send Initial Receipt Email (Background process)
        sendReceiptEmail($email, $rental_id, $registrationno, $pickupdate, $returndate, $amount, $pay_id, $admin_email, $admin_name, $smtp_host, $smtp_username, $smtp_password);

        exit;

    } else {
        error_log("Execute failed: " . $stmt->error);
        die("Payment successful, but rental booking failed. Contact support.");
    }
    
// --------------------------------------------------------------------------------
    
// === CASE 3: PAYMENT CANCELLATION/FAILURE REDIRECT (NEW) ===
} elseif (isset($_GET['status']) && $_GET['status'] === 'payment_cancelled') {
    
    // Clear the pending payment details session variables
    unset($_SESSION['amount'], $_SESSION['registrationno'], $_SESSION['pickupdate'], $_SESSION['returndate'], $_SESSION['email'], $_SESSION['payment_attempt']);

    $conn->close();
    
    // Redirect to main.php with a failure status
    header("Location: main.php?alert=payment_failed");
    exit;

// --------------------------------------------------------------------------------
    
// === CASE 4: DISPLAY RECEIPT (After initial booking payment success) ===
} elseif (isset($_GET['id'])) {
    
    $rental_id = intval($_GET['id']);
    
    $sql_receipt = "SELECT r.registration_no, r.pickupdate, r.returndate, r.price, r.paymentid, v.vehical_name 
                    FROM rented r 
                    JOIN vehicals v ON r.registration_no = v.registration_no 
                    WHERE r.rental_id = ?";
    
    $stmt_receipt = $conn->prepare($sql_receipt);
    $stmt_receipt->bind_param("i", $rental_id);
    $stmt_receipt->execute();
    $result_receipt = $stmt_receipt->get_result();
    $data = $result_receipt->fetch_assoc();
    $stmt_receipt->close();
    $conn->close();

    if (!$data) {
        die("Receipt not found for ID: " . $rental_id);
    }

    // Assign data to variables for display
    $registration_no = htmlspecialchars($data['registration_no']);
    $vehical_name = htmlspecialchars($data['vehical_name']);
    $pickupdate = date('d M Y', strtotime($data['pickupdate']));
    $returndate = date('d M Y', strtotime($data['returndate']));
    $price = number_format($data['price'], 2);
    $paymentid = htmlspecialchars($data['paymentid']);
    
    // --- HTML FOR RECEIPT DISPLAY (Matching your style) ---
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Receipt <?php echo $rental_id; ?></title>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
        <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
        <style>
            /* Minimal styles for receipt page, should be consistent with your main CSS */
            :root {
                --background: #f4f4f4;
                --main-color: #fe5b3d;
                --text-color: #222222;
                --card-bg: #ffffff;
                --border-color: #e0e0e0;
                --shadow-key: rgba(0, 0, 0, 0.1);
            }
            body { 
                font-family: 'Inter', sans-serif; 
                background: var(--background); 
                color: var(--text-color); 
                padding: 20px;
            }
            .receipt-container {
                max-width: 700px;
                margin: 20px auto;
                padding: 30px;
                background: var(--card-bg);
                border: 1px solid var(--border-color);
                border-radius: 10px;
                box-shadow: 0 4px 12px var(--shadow-key);
            }
            .header {
                text-align: center;
                border-bottom: 3px solid var(--main-color);
                padding-bottom: 10px;
                margin-bottom: 20px;
            }
            .header h1 { color: var(--main-color); margin: 0; font-size: 2em; }
            .details table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
            }
            .details th, .details td {
                padding: 12px;
                text-align: left;
                border-bottom: 1px dashed var(--border-color);
            }
            .details th {
                background-color: #f9f9f9;
                font-weight: 600;
                width: 40%;
            }
            .total-row {
                background-color: #fff8f7;
                border-top: 2px solid var(--main-color);
            }
            .total-row td {
                font-weight: bold;
                font-size: 1.2em;
                color: var(--main-color);
            }
            .total-row td:last-child {
                text-align: right;
            }
            .footer {
                text-align: center;
                margin-top: 30px;
                font-size: 0.9em;
                color: #777;
            }
            .action-buttons {
                text-align: center;
                margin-top: 20px;
            }
            .btn {
                padding: 10px 20px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-weight: 600;
                margin: 0 10px;
                transition: transform 0.2s;
            }
            .btn-primary {
                background-color: var(--main-color);
                color: white;
            }
            .btn-primary:hover {
                background-color: #e54c2d;
                transform: translateY(-1px);
            }
            @media print {
                .action-buttons { display: none; }
                body { background: white; padding: 0; }
                .receipt-container { box-shadow: none; border: none; margin: 0; }
            }
            
            /* Theme Toggle Logic (copied from your bookings.php) */
            body.dark-theme {
                --background: #1a1a1a;
                --text-color: #e8e8e8;
                --card-bg: #2d2d2d;
                --border-color: #3a3a3a;
                --shadow-key: rgba(255, 255, 255, 0.1);
            }
            body.dark-theme .details th { background-color: #333; }
            body.dark-theme .total-row { background-color: #3d2f2d; }
            body.dark-theme .btn-primary { background-color: #ff8c6d; }
            body.dark-theme .btn-primary:hover { background-color: #fe5b3d; }
            #theme-toggle-btn {
                position: fixed; top: 10px; right: 10px; z-index: 1000;
                background: var(--card-bg);
                color: var(--text-color);
                border: 1px solid var(--border-color);
                border-radius: 50%;
                width: 40px; height: 40px;
                display: flex; align-items: center; justify-content: center;
                cursor: pointer; font-size: 1.3rem;
                box-shadow: 0 2px 5px var(--shadow-key);
            }
        </style>
    </head>
    <body>
        <button id="theme-toggle-btn" aria-label="Toggle Dark/Light Theme">
            <i class='bx bxs-sun' id="theme-icon"></i>
        </button>
        <div class="receipt-container" id="receipt-content">
            <div class="header">
                <h1>Car Rental Receipt</h1>
                <p>Initial Booking Confirmation</p>
            </div>

            <div class="details">
                <table>
                    <tr><th>Rental ID:</th><td>#<?php echo $rental_id; ?></td></tr>
                    <tr><th>Vehicle Name:</th><td><?php echo $vehical_name; ?></td></tr>
                    <tr><th>Registration No:</th><td><?php echo $registration_no; ?></td></tr>
                    <tr><th>Pickup Date:</th><td><?php echo $pickupdate; ?></td></tr>
                    <tr><th>Return Date:</th><td><?php echo $returndate; ?></td></tr>
                    <tr><th>Transaction ID:</th><td><?php echo $paymentid; ?></td></tr>
                </table>
            </div>

            <div class="details">
                <table>
                    <tr class="total-row">
                        <td style="width: 40%;">Total Rental Price:</td>
                        <td>₹<?php echo $price; ?></td>
                    </tr>
                </table>
            </div>

            <div class="footer">
                <p>Thank you for choosing Cars4Rent. Your booking is confirmed.</p>
                <p>For support, contact: <?php echo $admin_email; ?></p>
            </div>
        </div>

        <div class="action-buttons">
            <button class="btn btn-primary" onclick="window.location.href='main.php'">
                <i class='bx bx-home'></i> Go to Dashboard
            </button>
            <button class="btn btn-primary" onclick="downloadReceipt()">
                <i class='bx bx-download'></i> Download PDF
            </button>
        </div>

        <script>
            // --- Theme Toggle Logic ---
            const body = document.body;
            const themeToggleBtn = document.getElementById('theme-toggle-btn');
            const themeIcon = document.getElementById('theme-icon');

            function applyTheme(theme) {
                if (theme === 'dark') {
                    body.classList.add('dark-theme');
                    if (themeIcon) { themeIcon.classList.remove('bxs-sun'); themeIcon.classList.add('bxs-moon'); }
                    localStorage.setItem('theme', 'dark');
                } else {
                    body.classList.remove('dark-theme');
                    if (themeIcon) { themeIcon.classList.remove('bxs-moon'); themeIcon.classList.add('bxs-sun'); }
                    localStorage.setItem('theme', 'light');
                }
            }

            function toggleTheme() {
                const currentTheme = body.classList.contains('dark-theme') ? 'dark' : 'light';
                const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
                applyTheme(newTheme);
            }

            document.addEventListener('DOMContentLoaded', () => {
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

            // --- PDF Generation Logic ---
            function downloadReceipt() {
                const element = document.getElementById('receipt-content');
                
                // Hide buttons before generating PDF
                const actionButtons = document.querySelector('.action-buttons');
                const themeBtn = document.getElementById('theme-toggle-btn');
                actionButtons.style.display = 'none';
                themeBtn.style.display = 'none';

                // Temporarily force light theme for better PDF readability
                const wasDark = body.classList.contains('dark-theme');
                if (wasDark) {
                    body.classList.remove('dark-theme');
                }

                html2pdf().set({
                    margin: 10,
                    filename: 'Rental_Receipt_<?php echo $rental_id; ?>.pdf',
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: { scale: 2, logging: true, dpi: 192, letterRendering: true },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
                })
                .from(element)
                .save()
                .then(() => {
                    // Restore original theme and show buttons again after PDF is generated
                    if (wasDark) {
                        document.body.classList.add('dark-theme');
                    }
                    actionButtons.style.display = 'block';
                    themeBtn.style.display = 'flex'; // Use flex for better styling consistency
                });
            }
        </script>
    </body>
    </html>
    <?php
    exit; // Stop execution after rendering receipt
}

// === CASE 5: DEFAULT (No POST or GET params found, and no payment status) ===
// If someone accesses payment.php without parameters, redirect them to the index/home page.
header("Location: index.php");
exit;

?>