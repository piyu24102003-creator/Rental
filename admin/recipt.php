<?php
// --- Configuration and Database Connection ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "rental";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("A critical server error occurred. Please contact support.");
}

// --- Utility function for safe date formatting ---
function format_date($date) {
    return (!empty($date) && $date !== '0000-00-00') ? date('d M Y', strtotime($date)) : 'N/A';
}

// --- Fetch rental ID and secure query ---
$rental_id = isset($_GET['rental_id']) ? intval($_GET['rental_id']) : 0; 

$row = null;
$is_delayed = false;
$delay_days = 0;
$expected_return_date = '';
$actual_received_date = '';

if ($rental_id > 0) {
    $sql = "SELECT registration_no, pickupdate, returndate, email, price, paymentid, remarks, received_date 
            FROM rented 
            WHERE rental_id = ?";
    
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        die("Database error. Please check logs.");
    }
    
    $stmt->bind_param("i", $rental_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        $expected_return_date = $row['returndate'];
        $actual_received_date = $row['received_date']; 

        if (!empty($actual_received_date) && $actual_received_date !== '0000-00-00') {
            $expected_ts = strtotime($expected_return_date);
            $received_ts = strtotime($actual_received_date);
            
            if ($received_ts > $expected_ts) {
                $is_delayed = true;
                $diff = $received_ts - $expected_ts;
                $delay_days = floor($diff / (60 * 60 * 24)); 
            }
        }
    }
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Rental Receipt - #<?php echo htmlspecialchars($rental_id); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
    <style>
        /* --- 🎨 Style Variables --- */
        :root {
            --main-color: #fe5b3d;
            --second-color: #ffac38;
            --text-color: #222222; 
            --text-secondary: rgba(34, 34, 34, 0.8);
            --bg-color: linear-gradient(135deg, #f0f0f0 0%, #ffffff 100%); 
            --card-bg: #ffffff; 
            --border: rgba(0, 0, 0, 0.15);
            --border-radius: 12px;
            --gradient-accent: linear-gradient(135deg, var(--main-color) 0%, var(--second-color) 100%);
            --alert-color: #e74c3c; 
            --success-color: #2ecc71; 
            --delay-bg-light: #fef4f4;
        }

        /* --- 🌙 Dark Theme Overrides --- */
        body.dark-theme {
            --bg-color: linear-gradient(135deg, #1e1e1e 0%, #2a2a2a 100%);
            --text-color: #e8e8e8;
            --text-secondary: rgba(232, 232, 232, 0.7);
            --card-bg: #2d2d2d; 
            --border: rgba(255, 255, 255, 0.1);
            --delay-bg-light: #442a3a; 
        }
        
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: var(--bg-color); 
            color: var(--text-color);
            margin: 0;
            padding: 0; 
            transition: background-color 0.3s, color 0.3s;
            min-height: 100vh;
            /* Fix for PDF generation scrollbar issues */
            overflow-x: hidden; 
        }
        
        .page-wrapper { max-width: 800px; margin: 0 auto; }
        .fixed-button { position: fixed; top: 10px; z-index: 1000; }
        #back-button-anchor { left: 10px; }
        #download-button-anchor { right: 10px; }
        #theme-button-anchor { right: 230px; } 

        /* --- Receipt Card Styling --- */
        .container {
            padding: 40px; 
            margin: 60px auto 40px auto; 
            background-color: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15); 
            border-top: 8px solid;
            border-image: var(--gradient-accent) 1; 
            position: relative;
        }

        /* --- Content Styling --- */
        .header {
            text-align: center;
            margin-bottom: 35px; 
            border-bottom: 2px solid rgba(0,0,0,0.05);
            padding-bottom: 20px; 
        }
        
        .header h1 { margin: 0 0 10px 0; font-weight: 800; color: var(--main-color); }
        .header p { margin: 0; color: var(--text-secondary); font-size: 0.9rem; }

        .section h2 {
            font-size: 1.3rem;
            color: var(--text-color);
            border-left: 4px solid var(--main-color); 
            padding-left: 15px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 0;
        }
        
        .section { margin-bottom: 25px; }

        .item {
            display: flex;
            justify-content: space-between;
            font-size: 1rem; 
            padding: 12px 0; 
            border-bottom: 1px dashed var(--border);
        }
        
        .item span:first-child { color: var(--text-secondary); font-weight: 500; }
        .item span:last-child { font-weight: 600; }
        
        .total {
            font-weight: 900 !important;
            color: var(--main-color) !important; 
            font-size: 1.4rem !important;
        }
        
        .delay-warning {
            color: var(--alert-color);
            background-color: var(--delay-bg-light); 
            padding: 15px; 
            border-left: 6px solid var(--alert-color);
            margin-top: 15px;
            border-radius: 6px;
            font-weight: 600;
        }
        
        .thank-you {
            text-align: center;
            font-style: italic;
            color: var(--text-secondary);
            margin-top: 40px; 
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }

        /* --- Action Button Styling --- */
        .action-btn {
            padding: 10px 18px; 
            font-size: 0.95rem;
            cursor: pointer;
            border: none;
            border-radius: 8px;
            transition: transform 0.2s;
            color: #fff;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .action-btn:hover { transform: translateY(-2px); }
        .primary-btn { background: var(--gradient-accent); }
        .secondary-btn { background: #5d6d7e; }
        .tertiary-btn { background: var(--text-secondary); }

        /* --- PDF SPECIFIC STYLES (Applied dynamically via JS) --- */
        .pdf-mode .container {
            /* Force exact A4 width constraints */
            width: 700px !important; 
            max-width: 700px !important;
            margin: 0 auto !important;
            padding: 30px !important;
            box-shadow: none !important; /* Clean edges for PDF */
            border: 1px solid #ddd !important; /* Clean border for PDF */
            border-top: 8px solid var(--main-color) !important;
        }
        
        .pdf-mode body {
            background: #ffffff !important;
        }

        /* Hide buttons when generating PDF */
        .pdf-mode .fixed-button { display: none !important; }
    </style>
</head>
<body>
    
    <div class="fixed-button" id="theme-button-anchor">
        <button class="action-btn tertiary-btn" id="theme-toggle-btn" onclick="toggleTheme()">
            <i class='bx bx-sun' id="theme-icon"></i> 
        </button>
    </div>
    
 <div class="fixed-button" id="back-button-anchor">
    <button onclick="goBack()" class="action-btn secondary-btn">
        <i class='bx bx-arrow-back'></i> Go Back
    </button>
</div>

<script>
    function goBack() {
        // This goes back to the previous page in the browser history
        window.history.back();
    }
</script>
    <div class="fixed-button" id="download-button-anchor">
        <button class="action-btn primary-btn" id="download-btn" onclick="generatepdf()">
            <i class='bx bx-download'></i> Download Receipt
        </button>
    </div>

    <div class="page-wrapper" id="receipt-content">
        <div class="container">
            <div class="header">
                <h1>Car Rental Receipt</h1>
                <p>Reservation ID: <strong>#<?php echo htmlspecialchars($rental_id); ?></strong></p>
                <p style="margin-top:5px">Generated: <?php echo date('d M Y'); ?></p>
            </div>

            <?php if ($row): ?>
                
                <div class="section">
                    <h2><i class='bx bx-calendar-check'></i> Rental Schedule</h2>
                    <div class="item">
                        <span>Rental Date (Pickup):</span>
                        <span><?php echo format_date($row['pickupdate']); ?></span>
                    </div>
                    
                    <div class="item">
                        <span>Expected Return Date:</span>
                        <span style="color: <?php echo $is_delayed ? '#e74c3c' : '#2ecc71'; ?>;">
                            <?php echo format_date($expected_return_date); ?>
                        </span>
                    </div>

                    <div class="item">
                        <span>Vehicle Received Date:</span>
                        <span style="color: <?php echo $is_delayed ? '#e74c3c' : '#2ecc71'; ?>;">
                                <?php echo format_date($actual_received_date); ?>
                        </span>
                    </div>

                    <?php if ($is_delayed): ?>
                    <div class="delay-warning">
                            <i class='bx bxs-error-alt'></i> 
                            Vehicle returned <?php echo htmlspecialchars($delay_days); ?> day(s) late!
                    </div>
                    <?php endif; ?>
                </div>
            
                <div class="section" style="display: flex; gap: 20px; justify-content: space-between;">
                    <div style="flex: 1;">
                        <h2><i class='bx bx-car'></i> Vehicle Details</h2>
                        <div class="item">
                            <span>License Plate:</span>
                            <span><?php echo htmlspecialchars($row['registration_no']); ?></span>
                        </div>
                    </div>
                    <div style="flex: 1;">
                        <h2><i class='bx bx-user'></i> Customer</h2>
                        <div class="item">
                            <span>Email:</span>
                            <span><?php echo htmlspecialchars($row['email']); ?></span>
                        </div>
                    </div>
                </div>
            
                <div class="section">
                    <h2><i class='bx bx-wallet'></i> Payment Details</h2>
                    <div class="item">
                        <span>Payment ID:</span>
                        <span><?php echo htmlspecialchars($row['paymentid'] ?: 'N/A'); ?></span>
                    </div>
                    <div class="item">
                        <span style="align-self: center;">Total Paid:</span>
                        <span class="total"> ₹<?php echo number_format(htmlspecialchars($row['price']), 2); ?></span>
                    </div>
                </div>
                
                <div class="section">
                    <h2><i class='bx bx-comment-detail'></i> Remarks</h2>
                    <div class="item" style="display:block; border:none;">
                        <p style="margin: 0; color: var(--text-secondary); line-height: 1.6;">
                                <?php echo htmlspecialchars($row['remarks'] ?: 'No additional remarks.'); ?>
                        </p>
                    </div>
                </div>
            
            <?php else: ?>
                <p style='text-align: center; color: var(--alert-color); font-weight: bold; padding: 20px;'>
                        <i class='bx bx-x-circle'></i> Invalid Rental Record.
                </p>
            <?php endif; ?>

            <div class="thank-you">
                <p>Thank you for renting with us!</p>
                <p style="font-size: 0.75rem; margin-top: 5px;">Automated Receipt - No Signature Required</p>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        // --- THEME LOGIC ---
        const themeIcon = document.getElementById('theme-icon');

        function applyTheme(theme) {
            if (theme === 'dark') {
                document.body.classList.add('dark-theme');
                themeIcon.classList.replace('bx-sun', 'bx-moon');
            } else {
                document.body.classList.remove('dark-theme');
                themeIcon.classList.replace('bx-moon', 'bx-sun');
            }
        }

        function toggleTheme() {
            const currentTheme = document.body.classList.contains('dark-theme') ? 'dark' : 'light';
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            localStorage.setItem('theme', newTheme);
            applyTheme(newTheme);
        }

        window.onload = function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            applyTheme(savedTheme);
        }
        
        // --- OPTIMIZED PDF GENERATION ---
        function generatepdf() {
            const btn = document.getElementById('download-btn');
            const originalText = btn.innerHTML;
            btn.innerHTML = "<i class='bx bx-loader-alt bx-spin'></i> Processing...";
            
            // 1. Force Light Theme for PDF (Clean Look)
            const wasDark = document.body.classList.contains('dark-theme');
            if (wasDark) document.body.classList.remove('dark-theme');
            
            // 2. Add PDF-Specific Styling Class
            document.body.classList.add('pdf-mode');

            const element = document.getElementById('receipt-content');
            const receiptId = '<?php echo htmlspecialchars($rental_id); ?>';

            const opt = {
                margin:       0, // Let CSS handle internal padding
                filename:     'Rental_Receipt_#' + receiptId + '.pdf',
                image:        { type: 'jpeg', quality: 0.99 },
                html2canvas:  { 
                    scale: 3, // High resolution (Crucial for crisp text)
                    useCORS: true, // Crucial for loading external icons/fonts
                    logging: false,
                    scrollY: 0
                },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            html2pdf()
                .set(opt)
                .from(element)
                .save()
                .then(() => {
                    // 3. Revert States
                    document.body.classList.remove('pdf-mode');
                    if (wasDark) document.body.classList.add('dark-theme');
                    btn.innerHTML = originalText;
                })
                .catch(err => {
                    console.error(err);
                    alert("Error generating PDF");
                    btn.innerHTML = originalText;
                    document.body.classList.remove('pdf-mode');
                });
        }
    </script>
</body>
</html>