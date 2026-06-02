<?php

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'rental';

// Check if a database URL is provided (e.g. on Render, Clever Cloud, Railway)
$db_url = getenv('DATABASE_URL') ?: getenv('MYSQL_URL');
if ($db_url) {
    $url_parsed = parse_url($db_url);
    if ($url_parsed) {
        $db_host = isset($url_parsed['host']) ? $url_parsed['host'] : $db_host;
        if (isset($url_parsed['port'])) {
            $db_host .= ':' . $url_parsed['port'];
        }
        $db_user = isset($url_parsed['user']) ? $url_parsed['user'] : $db_user;
        $db_pass = isset($url_parsed['pass']) ? $url_parsed['pass'] : $db_pass;
        $db_name = isset($url_parsed['path']) ? ltrim($url_parsed['path'], '/') : $db_name;
    }
} else {
    // Individual environment variables
    $db_host = getenv('DB_HOST') ?: getenv('MYSQLHOST') ?: $db_host;
    $db_user = getenv('DB_USER') ?: getenv('MYSQLUSER') ?: $db_user;
    $db_pass = getenv('DB_PASSWORD') ?: getenv('MYSQLPASSWORD') ?: $db_pass;
    $db_name = getenv('DB_NAME') ?: getenv('MYSQLDATABASE') ?: $db_name;

    // Append database port if set individually and not already part of host
    $db_port = getenv('DB_PORT') ?: getenv('MYSQLPORT');
    if ($db_port && strpos($db_host, ':') === false) {
        $db_host .= ':' . $db_port;
    }
}

// ==========================================
// INFINITYFREE / CUSTOM CONFIGURATION OVERRIDE
// ==========================================
// If you are deploying to InfinityFree, you can configure your credentials below.
// Simply uncomment the lines below and fill in your InfinityFree DB details:
/*
$db_host = 'your_infinityfree_sql_host'; // e.g. sql302.infinityfree.com
$db_user = 'your_infinityfree_sql_user'; // e.g. if0_37162534
$db_pass = 'your_infinityfree_sql_password';
$db_name = 'your_infinityfree_sql_db';   // e.g. if0_37162534_rental
*/

define('DB_HOST', $db_host);
define('DB_USER', $db_user);
define('DB_PASSWORD', $db_pass);
define('DB_NAME', $db_name);

// ==========================================
// SMTP MAIL CONFIGURATION
// ==========================================
define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_USER', getenv('SMTP_USER') ?: 'anshkayasth1007@gmail.com');
define('SMTP_PASS', getenv('SMTP_PASS') ?: 'pyokbzpxopaebqfz');
define('SMTP_PORT', getenv('SMTP_PORT') ? intval(getenv('SMTP_PORT')) : 465);
define('SMTP_SECURE', getenv('SMTP_SECURE') ?: 'ssl'); // 'ssl' or 'tls'
define('ADMIN_EMAIL', getenv('ADMIN_EMAIL') ?: 'anshkayasth1007@gmail.com');
define('ADMIN_NAME', getenv('ADMIN_NAME') ?: 'Cars4Rent Support Team');

