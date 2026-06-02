<?php
// 1. Start Session
session_start();

// 2. SET INDIAN TIME ZONE (CRITICAL CHANGE)
date_default_timezone_set('Asia/Kolkata');

// 3. Check Login Status
if (!isset($_SESSION['sessionemail'])) {
    header("Location: index.php");
    exit();
}
$sessionemail = $_SESSION['sessionemail'];

// --- REQUIRED PHPMailer INCLUDES ---
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP; 

// Ensure these paths are correct relative to where bookings.php is located
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
// ------------------------------------\

// --- GLOBAL CONFIGURATION ---
$host = "localhost"; 
$db_username = "root"; 
$db_password = ""; 
$database = "rental"; 
$admin_email = 'anshkayasth1007@gmail.com'; 
$admin_name = "Cars4Rent Support Team";
$smtp_host = 'smtp.gmail.com'; 
$smtp_username = 'anshkayasth1007@gmail.com'; 
// **CRITICAL: Replace this with your generated Gmail App Password**
$smtp_password = 'pyokbzpxopaebqfz'; 
// ----------------------------------------------------\


// --- EMAIL UTILITY FUNCTIONS ---

function calculateDailyPrice($pickupdate, $returndate, $total_price) {
    $date1 = new DateTime($pickupdate);
    $date2 = new DateTime($returndate);
    $interval = $date1->diff($date2);
    $days = $interval->days ?: 1; 
    return $total_price / $days;
}

// ----------------------------------------------------------------------
// *** CANCELLATION EMAIL FUNCTIONS (With Dynamic Refunds) ***
// ----------------------------------------------------------------------

function getCancellationHtml($rental_id, $registrationno, $pickupdate, $returndate, $original_price, $cancellation_date, $admin_email, $penalty_percent, $penalty_amount, $refund_amount) {
    $pickup_f = date('d M Y', strtotime($pickupdate));
    $return_f = date('d M Y', strtotime($returndate));
    $cancellation_f = date('d M Y H:i:s', strtotime($cancellation_date));
    $currency = '₹';

    $html = '
    <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #ddd; border-radius: 8px; overflow: hidden; background-color: #ffffff;">
        <div style="padding: 20px; text-align: center; background-color: #c0392b; color: #ffffff;">
            <h2 style="margin: 0;">Booking CANCELLATION Confirmation</h2>
            <p style="margin: 5px 0 0;">Your reservation has been cancelled.</p>
        </div>
        
        <div style="padding: 20px;">
            <p style="text-align: right; color: #555;">Cancellation Date: ' . $cancellation_f . ' (IST)</p>
            
            <h3 style="color: #c0392b; border-bottom: 2px solid #c0392b; padding-bottom: 5px;">Reservation Details</h3>
            <table width="100%" cellpadding="10" cellspacing="0" style="margin-bottom: 20px; border-collapse: collapse;">
                <tr><td style="border-bottom: 1px dashed #eee; font-weight: bold; width: 40%;">Reservation ID:</td><td style="border-bottom: 1px dashed #eee; text-align: right;">#' . htmlspecialchars($rental_id) . '</td></tr>
                <tr><td style="border-bottom: 1px dashed #eee; font-weight: bold;">Vehicle Plate:</td><td style="border-bottom: 1px dashed #eee; text-align: right;">' . htmlspecialchars($registrationno) . '</td></tr>
                <tr><td style="border-bottom: 1px dashed #eee; font-weight: bold;">Original Pickup:</td><td style="border-bottom: 1px dashed #eee; text-align: right;">' . $pickup_f . '</td></tr>
                <tr><td style="border-bottom: 1px dashed #eee; font-weight: bold;">Original Price:</td><td style="border-bottom: 1px dashed #eee; text-align: right;">' . $currency . number_format($original_price, 2) . '</td></tr>
            </table>

            <h3 style="color: #c0392b; border-bottom: 2px solid #c0392b; padding-bottom: 5px;">Refund Calculation</h3>
            <table width="100%" cellpadding="10" cellspacing="0" style="margin-bottom: 20px; border-collapse: collapse;">
                <tr>
                    <td style="border-bottom: 1px dashed #eee; font-weight: bold; width: 40%;">Penalty Applied (' . $penalty_percent . '%):</td>
                    <td style="border-bottom: 1px dashed #eee; text-align: right; color: #c0392b;">- ' . $currency . number_format($penalty_amount, 2) . '</td>
                </tr>
                <tr style="background-color: #fff9f5;">
                    <td style="border-top: 2px solid #c0392b; font-weight: bold; font-size: 1.2em;">TOTAL REFUND AMOUNT:</td>
                    <td style="border-top: 2px solid #c0392b; text-align: right; font-weight: bold; font-size: 1.5em; color: #2ecc71;">' . $currency . number_format($refund_amount, 2) . '</td>
                </tr>
            </table>

            <p style="text-align: center; color: #888; margin-top: 30px; font-size: 0.9em;">
                Based on our policy, a refund of <b>' . $currency . number_format($refund_amount, 2) . '</b> will be processed to your original payment method.
            </p>
        </div>
        
        <div style="padding: 15px; text-align: center; border-top: 1px solid #ddd; background-color: #f7f7f7; font-size: 0.8em; color: #777;">
            Cars4Rent Support Team | Contact: ' . htmlspecialchars($admin_email) . '
        </div>
    </div>
    ';
    return $html;
}

function sendCancellationEmail($customer_email, $rental_id, $registrationno, $pickupdate, $returndate, $original_price, $admin_email, $admin_name, $smtp_host, $smtp_username, $smtp_password, $penalty_percent, $penalty_amount, $refund_amount) {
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
        $mail->Subject = 'Booking Cancellation & Refund Info - #' . $rental_id;
        $mail->Body    = getCancellationHtml($rental_id, $registrationno, $pickupdate, $returndate, $original_price, date('Y-m-d H:i:s'), $admin_email, $penalty_percent, $penalty_amount, $refund_amount);
        $mail->AltBody = 'Your booking ' . $rental_id . ' is cancelled. Penalty: ' . $penalty_percent . '% (₹' . $penalty_amount . '). Refund: ₹' . $refund_amount;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("FAILURE: Cancellation email failed for rental ID: " . $rental_id . ". Mailer Error: {$mail->ErrorInfo}");
        throw $e;
    }
}

// ----------------------------------------------------------------------
// *** CANCELLATION AJAX HANDLER (Server Side Calculation - IST) ***
// ----------------------------------------------------------------------
if (isset($_POST['action']) && $_POST['action'] === 'cancel_booking' && 
    isset($_POST['registration_no']) && isset($_POST['pickupdate']) && 
    isset($_POST['email']) && isset($_POST['price'])) {
    
    error_reporting(0);
    if (ob_get_length()) { ob_clean(); }
    header('Content-Type: application/json'); 
    
    try {
        $reg_no = $_POST['registration_no'];
        $pickupdate_str = $_POST['pickupdate'];
        $email = $_POST['email'];
        $price = floatval($_POST['price']);
        
        $conn = new mysqli($host, $db_username, $db_password, $database);
        if ($conn->connect_error) {
            echo json_encode(['status' => 'error', 'message' => 'DB Connection failed: ' . $conn->connect_error]);
            die();
        }

        $conn->begin_transaction();
        
        try {
            // 1. Find the specific rental ID
            $sql_select = "SELECT rental_id, returndate FROM rented 
                           WHERE registration_no = ? AND pickupdate = ? AND email = ? 
                           AND remarks NOT LIKE '%returned%' AND remarks NOT LIKE '%cancelled%' 
                           LIMIT 1";
            $stmt_select = $conn->prepare($sql_select);
            if ($stmt_select === false) throw new Exception("SQL Select failed: " . $conn->error);
            
            $stmt_select->bind_param("sss", $reg_no, $pickupdate_str, $email);
            $stmt_select->execute();
            $result = $stmt_select->get_result();
            $rental_data = $result->fetch_assoc();
            $stmt_select->close();

            if ($rental_data) {
                $rental_id = $rental_data['rental_id'];
                $returndate = $rental_data['returndate']; 

                // --- SERVER SIDE POLICY CALCULATION (IST) ---
                // Because we set date_default_timezone_set('Asia/Kolkata'), 
                // new DateTime() creates an object with current India time.
                $current_date_obj = new DateTime(); 
                $pickup_date_obj = new DateTime($pickupdate_str); 
                
                $interval = $current_date_obj->diff($pickup_date_obj);
                $days_diff = $interval->days;
                
                // If pickup is in the past (invert=1), treat as 0 days notice
                if ($interval->invert) {
                    $days_diff = 0;
                }

                $refund_percent = 0;
                $penalty_percent = 100;

                // Apply Rules
                if ($days_diff > 7) {
                    $penalty_percent = 0;   // 100% Refund
                } elseif ($days_diff > 5) {
                    $penalty_percent = 50;  // 50% Refund
                } elseif ($days_diff > 3) {
                    $penalty_percent = 70;  // 30% Refund
                } elseif ($days_diff > 1) {
                    $penalty_percent = 90;  // 10% Refund
                } else {
                    $penalty_percent = 100; // 0% Refund
                }

                $penalty_amount = $price * ($penalty_percent / 100);
                $refund_amount = $price - $penalty_amount;

                // Remark String with IST Timestamp
                $cancel_timestamp_str = date('d M Y, h:i A');
                $remarks = "Cancelled on $cancel_timestamp_str. Penalty: $penalty_percent% (₹$penalty_amount). Refund: ₹$refund_amount";
                $cancellation_date_db = date('Y-m-d H:i:s');

                // 2. Update 'rented' table
                $sql_rented = "UPDATE rented SET remarks = ?, cancel_date = ? WHERE rental_id = ?";
                $stmt_rented = $conn->prepare($sql_rented);
                if ($stmt_rented === false) throw new Exception("SQL Update Rented failed: " . $conn->error);
                $stmt_rented->bind_param("ssi", $remarks, $cancellation_date_db, $rental_id);
                if (!$stmt_rented->execute()) throw new Exception("Failed to execute update on rented table.");
                $stmt_rented->close();

                // 3. Update 'vehicals' table
                $sql_vehicals = "UPDATE vehicals SET stat = 'available' WHERE registration_no = ?";
                $stmt_vehicals = $conn->prepare($sql_vehicals);
                if ($stmt_vehicals === false) throw new Exception("SQL Update Vehicals failed: " . $conn->error);
                $stmt_vehicals->bind_param("s", $reg_no);
                if (!$stmt_vehicals->execute()) throw new Exception("Failed to execute update on vehicals table.");
                $stmt_vehicals->close();

                $conn->commit();
                $conn->close(); 

                // 4. Send Email
                sendCancellationEmail(
                    $email, $rental_id, $reg_no, $pickupdate_str, $returndate, $price, 
                    $admin_email, $admin_name, $smtp_host, $smtp_username, $smtp_password,
                    $penalty_percent, $penalty_amount, $refund_amount
                );
                
                echo json_encode([
                    'status' => 'success', 
                    'message' => "Booking cancelled. Refund processed.", 
                    'new_remark' => $remarks
                ]);

            } else {
                $conn->rollback();
                $conn->close();
                throw new Exception("Booking not found or already processed.");
            }

        } catch (Exception $e) {
            if ($conn && $conn->ping()) { $conn->rollback(); $conn->close(); }
            echo json_encode(['status' => 'error', 'message' => "Transaction failed: " . $e->getMessage()]);
        }
        
    } catch (Throwable $t) {
        echo json_encode(['status' => 'error', 'message' => "Critical Server Error: " . $t->getMessage()]);
    }
    die(); 
}

// --- BACKEND LOGIC: HANDLE AJAX REQUEST TO SEND OTP ---
if (isset($_POST['action']) && $_POST['action'] === 'send_otp_return' && isset($_POST['rental_id']) && isset($_POST['email'])) {
    
    error_reporting(0);
    if (ob_get_length()) { ob_clean(); }
    header('Content-Type: application/json'); 
    
    try {
        $rental_id = $_POST['rental_id'];
        $email = $_POST['email'];
        $otp = str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT); 

        $conn = new mysqli($host, $db_username, $db_password, $database);
        if ($conn->connect_error) {
            echo json_encode(['status' => 'error', 'message' => 'DB Connection failed.']);
            die();
        }

        $sql_update = "UPDATE rented SET otp = ?, remarks = 'OTP Sent' WHERE rental_id = ? AND email = ?";
        $stmt_update = $conn->prepare($sql_update);
        if ($stmt_update === false) throw new Exception("OTP SQL failed: " . $conn->error);

        $stmt_update->bind_param("sis", $otp, $rental_id, $email);

        if ($stmt_update->execute()) {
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
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = 'NEW Verification Code for Car Return';
                $mail->Body    = "Dear Customer,<br><br>Your verification code for returning the vehicle (Booking ID: <b>$rental_id</b>) is: <h1>$otp</h1><br>Please provide this code to the Admin attendant.<br><br>Thank you,<br>Car Rental Team";
                $mail->AltBody = "Your verification code for returning the vehicle (Booking ID: $rental_id) is: $otp.";
                $mail->send();
                echo json_encode(['status' => 'success', 'message' => "A new OTP sent successfully to $email.", 'new_remark' => 'OTP Sent']);
            } catch (Exception $e) {
                echo json_encode(['status' => 'error', 'message' => "OTP saved, but email failed to send. Mailer Error: {$mail->ErrorInfo}"]);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save OTP to database.']);
        }
        $stmt_update->close();
        $conn->close();
    } catch (Throwable $t) {
        echo json_encode(['status' => 'error', 'message' => "Critical Server Error: " . $t->getMessage()]);
    }
    die(); 
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | Car Rental</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> 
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
    
    --table-bg-odd: rgba(255, 255, 255, 0.9);
    --table-bg-even: rgba(255, 255, 255, 0.7);
    --table-bg-hover: rgba(255, 255, 255, 0.5);
    
    --btn-cancel-color: #c0392b;
    --btn-return-color: #27ae60;
    --btn-resend-color: #3498db;
    --status-completed-color: var(--btn-return-color);
    --status-ongoing-color: var(--second-color);
    --status-cancelled-color: var(--btn-cancel-color);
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
    --table-bg-odd: rgba(50, 50, 50, 0.9);
    --table-bg-even: rgba(40, 40, 40, 0.7);
    --table-bg-hover: rgba(50, 50, 50, 0.9);
    --btn-cancel-color: #e74c3c;
    --btn-return-color: #2ecc71;
    --btn-resend-color: #5d9cec;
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
    max-width: 1600px; 
    width: 95%; 
    margin: 0 auto; 
}

.content-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px; 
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

/* --- Table Styles --- */
table { 
    width: 100%; 
    border-collapse: collapse; 
    background: var(--card-bg-light); 
    border-radius: var(--border-radius); 
    overflow: hidden; 
    box-shadow: 0 8px 20px var(--shadow-key); 
    border: 1px solid var(--border);
}

th, td { 
    padding: 15px; 
    text-align: left; 
    border-bottom: 1px solid var(--border); 
}

th { 
    background: var(--gradient-primary); 
    color: var(--text-color); 
    text-transform: uppercase; 
    font-size: 0.9rem; 
    letter-spacing: 0.5px; 
    font-weight: 600;
}

/* Custom widths */
.bookings-table th:nth-child(1), .bookings-table td:nth-child(1) { width: 8%; }
.bookings-table th:nth-child(2), .bookings-table td:nth-child(2) { width: 12%; }
.bookings-table th:nth-child(3), .bookings-table td:nth-child(3) { width: 12%; } 
.bookings-table th:nth-child(4), .bookings-table td:nth-child(4) { width: 12%; } 
.bookings-table th:nth-child(5), .bookings-table td:nth-child(5) { width: 8%; }
.bookings-table th:nth-child(6), .bookings-table td:nth-child(6) { width: 21%; } 
.bookings-table th:nth-child(7), .bookings-table td:nth-child(7) { width: 12%; } 
.bookings-table th:nth-child(8), .bookings-table td:nth-child(8) { width: 15%; min-width: 150px; }

tbody tr:nth-child(even) td { background: var(--table-bg-even); }
tbody tr:nth-child(odd) td { background: var(--table-bg-odd); }
tbody tr:hover td { background-color: var(--table-bg-hover); }

/* --- Button Styles --- */
button, .btn-primary, .btn-receipt, .btn-return, .btn-cancel, .btn-resend { 
    padding: 8px 14px; 
    font-size: 0.9rem; 
    cursor: pointer; 
    border: none; 
    border-radius: var(--border-radius-small); 
    color: #fff; 
    transition: all var(--transition-duration) ease; 
    margin-right: 5px; 
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    text-align: center;
}
.btn-primary, .btn-receipt { 
    background: var(--gradient-accent); 
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.4);
}
.btn-primary:hover, .btn-receipt:hover { 
    background: var(--gradient-hover); 
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.6); 
}

.btn-return { 
    background-color: var(--btn-return-color); 
    box-shadow: 0 4px 10px rgba(39, 174, 96, 0.4);
}
.btn-return:hover { background-color: #2ecc71; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(39, 174, 96, 0.6); }

.btn-cancel { 
    background-color: var(--btn-cancel-color); 
    box-shadow: 0 4px 10px rgba(192, 57, 43, 0.4);
}
.btn-cancel:hover { background-color: #e74c3c; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(192, 57, 43, 0.6); }

.btn-resend { 
    background-color: var(--btn-resend-color); 
    box-shadow: 0 4px 10px rgba(52, 152, 219, 0.4);
}
.btn-resend:hover { background-color: #2980b9; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(52, 152, 219, 0.6); }

/* --- Status Styles --- */
.status-completed { color: var(--status-completed-color); font-weight: 700; }
.status-ongoing { color: var(--status-ongoing-color); font-weight: 700; }
.status-cancelled { color: var(--status-cancelled-color); font-weight: 700; } 

/* --- Loading Overlay --- */
#loading-overlay { 
    display: none; 
    position: fixed; 
    top: 0; 
    left: 0; 
    width: 100%; 
    height: 100%; 
    background: rgba(0,0,0,0.4); 
    z-index: 9999; 
    text-align: center; 
    padding-top: 20%; 
    color: white; 
    font-size: 1.5rem; 
    backdrop-filter: blur(4px);
}

/* --- Media Query --- */
@media (max-width: 768px) {
    .content { margin-left: 0; padding: 20px 10px; width: auto; max-width: none; }
    .content-header { margin-bottom: 20px; flex-direction: column-reverse; align-items: flex-start; gap: 10px; }
    h2 { font-size: 1.5rem; padding-left: 10px; }
    table { font-size: 0.85rem; }
    th, td { padding: 10px; }
    button { padding: 6px 10px; font-size: 0.8rem; display: block; width: 100%; margin: 5px 0; }
    #theme-toggle-btn { width: 35px; height: 35px; font-size: 1.2rem; }
    .header-controls { display: flex; justify-content: space-between; width: 100%; }
}
    </style>
</head>
<body>

<div id="loading-overlay">
    <i class='bx bx-loader bx-spin' style="font-size: 3rem;"></i>
    <br>Processing...
</div>

<div class="content">
    
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <a href="main.php" class="btn-go-back">
            <i class='bx bx-arrow-back'></i> Go Back
        </a>
        <div class="header-controls">
            <button id="theme-toggle-btn" aria-label="Toggle Dark/Light Theme">
                <i class='bx bxs-sun' id="theme-icon"></i>
            </button>
        </div>
    </div>
    
    <div class="content-header" style="justify-content: flex-start; margin-bottom: 25px;">
        <h2>My Booking History</h2>
    </div>

    <table class="bookings-table">
        <thead>
            <tr>
                <th>Booking ID</th>
                <th>Registration No</th>
                <th>Pickup Date</th>
                <th>Return Date</th>
                <th>Price</th>
                <th>Remark</th>
                <th>Receipt</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Database Connection for Display
            $conn = new mysqli($host, $db_username, $db_password, $database);
            if ($conn->connect_error) { die("<tr><td colspan='8'>Connection failed: " . $conn->connect_error . "</td></tr>"); }
            $sql = "SELECT rental_id, registration_no, pickupdate, returndate, price, remarks, otp 
                    FROM rented 
                    WHERE email = ? 
                    ORDER BY rental_id DESC";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $sessionemail);
            $stmt->execute();
            $result = $stmt->get_result();
            $currentDateStr = date('Y-m-d');
            $todayTimestamp = strtotime($currentDateStr);

            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    
                    $rental_id = htmlspecialchars($row['rental_id']);
                    $reg_no = htmlspecialchars($row['registration_no']);
                    $pickup = htmlspecialchars($row['pickupdate']);
                    $return_date = htmlspecialchars($row['returndate']);
                    $price = htmlspecialchars($row['price']);
                    $remarks = htmlspecialchars($row['remarks']);
                    $otp_sent = ($remarks == 'OTP Sent'); 
                    $is_returned = (strpos($remarks, 'returned') !== false || strpos($remarks, 'Returned') !== false);
                    $is_cancelled = (strpos($remarks, 'cancelled') !== false || strpos($remarks, 'Cancelled') !== false);
                    $pickupTimestamp = strtotime($pickup);

                    echo "<tr id='row-".$rental_id."'>";
                    echo "<td>" . $rental_id . "</td>";
                    echo "<td>" . $reg_no . "</td>";
                    echo "<td>" . $pickup . "</td>";
                    echo "<td>" . $return_date . "</td>";
                    echo "<td>₹" . $price . "</td>";
                    
                    $remark_class = $is_cancelled ? 'status-cancelled' : ($is_returned ? 'status-completed' : ($otp_sent ? 'status-ongoing' : ''));
                    echo "<td class='remark-cell-" . $rental_id . " " . $remark_class . "'>" . $remarks . "</td>"; 
                    
                    echo '<td>
                            <a href="recipt.php?rental_id=' . $rental_id . '" 
                                   class="btn-primary">
                                    <i class=\'bx bx-receipt\'></i> View Receipt
                            </a>
                        </td>';
                    echo "<td class='action-cell-" . $rental_id . "'>";
                    
                    // --- ACTION LOGIC ---
                    if ($is_returned) {
                        echo "<span class='status-completed'>Completed</span>";
                    } elseif ($is_cancelled) {
                        echo "<span class='status-cancelled'>Cancelled</span>";
                    } elseif ($otp_sent) {
                        echo "<span class='status-ongoing'>OTP Sent.</span>";
                        echo "<button class='btn-resend js-send-otp' data-rental-id='" . $rental_id . "' data-email='" . $sessionemail . "' data-reg-no='" . $reg_no . "'><i class='bx bx-envelope'></i> Resend OTP</button>";
                    } elseif ($pickupTimestamp > $todayTimestamp) {
                        
                        // Calculate Full Timestamp for JS
                        $pickupFull = date('Y-m-d H:i:s', strtotime($pickup));
                        
                        echo "<button 
                                class='btn-cancel js-cancel-booking' 
                                data-rental-id='" . $rental_id . "' 
                                data-reg-no='" . $reg_no . "' 
                                data-pickup-full='" . $pickupFull . "' 
                                data-email='" . $sessionemail . "' 
                                data-price='" . $price . "' 
                              >
                                <i class='bx bx-x-circle'></i> Cancel Booking
                              </button>";

                    } elseif ($pickupTimestamp <= $todayTimestamp) {
                        echo "<button class='btn-return js-send-otp' data-rental-id='" . $rental_id . "' data-email='" . $sessionemail . "' data-reg-no='" . $reg_no . "'><i class='bx bx-check-circle'></i> Return Vehicle (Get OTP)</button>";
                    } else {
                        echo "<span class='status-ongoing'>Booked</span>";
                    }

                    echo "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='8' style='text-align:center; color: var(--text-muted); padding: 30px;'>No bookings found.</td></tr>";
            }

            $stmt->close();
            $conn->close();
            ?>
        </tbody>
    </table>
</div>

<script>
    
    // Unified function for sending/resending OTP
    function sendOTPReturnRequest(rental_id, email, reg_no, isResend) {
        let confirmationMessage = isResend ? 
            "Confirm RESEND: A new verification code will be sent to your email." : 
            "Confirm sending the OTP for " + reg_no + "? The verification code will be sent to your email.";
        
        if (!confirm(confirmationMessage)) return;
        
        $('#loading-overlay').show().find('br').text("Processing... Sending OTP.");

        $.ajax({
            url: 'bookings.php', 
            type: 'POST',
            dataType: 'json',
            data: { 
                action: 'send_otp_return',
                rental_id: rental_id, 
                email: email 
            },
            success: function(response) {
                $('#loading-overlay').hide().find('br').text("Processing...");
                if (response.status === 'success') {
                    alert("OTP sent successfully! Please provide the code to the attendant.");
                    window.location.reload(); 
                } else {
                    alert("OTP Failed to Send: " + response.message);
                    window.location.reload(); 
                }
            },
            error: function(xhr, status, error) {
                $('#loading-overlay').hide().find('br').text("Processing...");
                alert("Communication Failed: " + error);
                window.location.reload(); 
            }
        });
    }

    /* --- DOM READY & EVENT LISTENERS --- */
    $(document).ready(function() {

        // 1. AJAX handler for CANCELLATION (Client-Side Calculation for Alert)
        $(document).on('click', '.js-cancel-booking', function() {
            var $btn = $(this);
            var rental_id = $btn.data('rental-id');
            var reg_no = $btn.data('reg-no');
            var pickupStr = $btn.data('pickup-full'); 
            var email = $btn.data('email');
            var price = parseFloat($btn.data('price'));

            // --- JS Policy Calculation ---
            // Replace - with / to ensure cross-browser date parsing compatibility
            var pickupDate = new Date(pickupStr.replace(/-/g, "/")); 
            var now = new Date();
            
            // Difference in days
            var diffTime = pickupDate - now;
            var diffDays = diffTime / (1000 * 60 * 60 * 24);

            var penaltyPercent = 100;

            // Apply exact same logic as PHP
            if (diffDays > 7) {
                penaltyPercent = 0;   // 100% Refund
            } else if (diffDays > 5) {
                penaltyPercent = 50;  // 50% Refund
            } else if (diffDays > 3) {
                penaltyPercent = 70;  // 30% Refund
            } else if (diffDays > 1) {
                penaltyPercent = 90;  // 10% Refund
            } else {
                penaltyPercent = 100; // 0% Refund
            }
            
            // Safety check: if date passed, 100% penalty
            if (diffTime < 0) penaltyPercent = 100;

            var penaltyAmount = (price * (penaltyPercent / 100)).toFixed(2);
            var refundAmount = (price - penaltyAmount).toFixed(2);

            // Generate Alert Message
            var confirmMsg = "CANCELLATION CONFIRMATION:\n" +
                             "--------------------------------\n" +
                             "Vehicle: " + reg_no + "\n" +
                             "Original Price: ₹" + price.toFixed(2) + "\n\n" +
                             "Time Remaining: " + (diffDays > 0 ? diffDays.toFixed(1) : 0) + " days\n" +
                             "Penalty Applied: " + penaltyPercent + "%\n" +
                             "Penalty Amount: -₹" + penaltyAmount + "\n" +
                             "--------------------------------\n" +
                             "ESTIMATED REFUND: ₹" + refundAmount + "\n\n" +
                             "Click OK to cancel this booking.";

            if (confirm(confirmMsg)) {
                
                $('#loading-overlay').show().find('br').text("Cancelling Booking...");

                $.ajax({
                    url: 'bookings.php',
                    type: 'POST',
                    dataType: 'json',
                    data: { 
                        action: 'cancel_booking',
                        registration_no: reg_no,
                        pickupdate: pickupStr,
                        email: email,
                        price: price 
                    },
                    success: function(response) {
                        $('#loading-overlay').hide().find('br').text("Processing...");
                        
                        if (response.status === 'success') {
                            alert(response.message);
                            
                            // Update UI immediately
                            $('.remark-cell-' + rental_id)
                                .text(response.new_remark) 
                                .removeClass('status-ongoing status-completed')
                                .addClass('status-cancelled'); 
                                
                            $('.action-cell-' + rental_id).html("<span class='status-cancelled'>Cancelled</span>");

                        } else {
                            alert("❌ Error during cancellation: " + response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        $('#loading-overlay').hide().find('br').text("Processing...");
                        alert("Communication Error: " + error);
                    }
                });
            }
        });

        // 2. AJAX handler for OTP Send/Resend
        $(document).on('click', '.js-send-otp', function() {
            var $btn = $(this);
            var rental_id = $btn.data('rental-id');
            var email = $btn.data('email');
            var reg_no = $btn.data('reg-no');
            var isResend = $btn.hasClass('btn-resend');
            sendOTPReturnRequest(rental_id, email, reg_no, isResend);
        });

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
            applyTheme(currentTheme === 'dark' ? 'light' : 'dark');
        }

        const savedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        
        if (savedTheme) applyTheme(savedTheme);
        else if (prefersDark) applyTheme('dark'); 
        else applyTheme('light'); 

        if(themeToggleBtn) themeToggleBtn.addEventListener('click', toggleTheme);
    });
</script>

</body>
</html>