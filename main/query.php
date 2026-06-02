<?php
session_start();

// Check Login Status (Optional for query, but good for auto-filling email)
$sessionemail = "";
if (isset($_SESSION['sessionemail'])) {
    $sessionemail = $_SESSION['sessionemail'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Query | Car Rental</title>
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
    --input-bg: rgba(255, 255, 255, 0.6);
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
    --input-bg: rgba(30, 30, 30, 0.6);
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

/* --- Form Container Styles (Matching Table Aesthetic) --- */
.form-container {
    width: 100%; 
    max-width: 600px;
    margin: 0 auto;
    background: var(--card-bg-light); 
    border-radius: var(--border-radius); 
    overflow: hidden; 
    box-shadow: 0 8px 20px var(--shadow-key); 
    border: 1px solid var(--border);
    padding: 30px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: var(--text-color);
    font-size: 0.95rem;
}

.form-group input, 
.form-group textarea {
    width: 100%;
    padding: 12px 15px;
    border-radius: var(--border-radius-small);
    border: 1px solid var(--border);
    background: var(--input-bg);
    color: var(--text-color);
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    box-sizing: border-box;
    transition: all 0.3s ease;
}

.form-group input:focus, 
.form-group textarea:focus {
    outline: none;
    border-color: var(--main-color);
    box-shadow: 0 0 0 3px rgba(254, 91, 61, 0.2);
    transform: translateY(-2px);
}

.btn-submit {
    width: 100%;
    padding: 12px;
    font-size: 1rem;
    font-weight: 700;
    color: white;
    background: var(--gradient-accent);
    border: none;
    border-radius: var(--border-radius-small);
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 10px rgba(254, 91, 61, 0.4);
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
}

.btn-submit:hover {
    background: var(--gradient-hover);
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(254, 91, 61, 0.6);
}

/* --- Media Query --- */
@media (max-width: 768px) {
    .content { margin-left: 0; padding: 20px 10px; width: auto; max-width: none; }
    .content-header { margin-bottom: 20px; flex-direction: column-reverse; align-items: flex-start; gap: 10px; }
    h2 { font-size: 1.5rem; padding-left: 10px; }
    #theme-toggle-btn { width: 35px; height: 35px; font-size: 1.2rem; }
    .header-controls { display: flex; justify-content: space-between; width: 100%; }
    .form-container { padding: 20px; }
}
    </style>
</head>
<body>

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
        <h2>Contact & Queries</h2>
    </div>

    <div class="form-container">
        <form action="query-data.php" method="post">
            
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" placeholder="Enter your full name" required>
            </div>

           

            <div class="form-group">
                <label for="message">Your Query / Message</label>
                <textarea id="message" name="query" rows="6" placeholder="How can we help you?" required></textarea>
            </div>

            <button type="submit" class="btn-submit">
                <i class='bx bx-send'></i> Submit Query
            </button>

        </form>
    </div>

</div>

<script>
    /* --- DOM READY & THEME LOGIC (Matches bookings.php) --- */
    $(document).ready(function() {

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