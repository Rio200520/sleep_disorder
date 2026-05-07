<?php
// includes/config.php  —  Database & app configuration

define('DB_HOST',     'localhost');
define('DB_USER',     'root');
define('DB_PASS',     '');
define('DB_NAME',     'sleep_disorder_db');
define('DB_CHARSET',  'utf8mb4');

define('APP_NAME',    'SleepGuard AI');
define('APP_VERSION', '1.0.0');
define('BASE_URL',    'http://localhost/sleep-disorder-system/public');

// Flask ML API endpoint
define('ML_API_URL',  'http://localhost:5000/predict');

// Session lifetime (seconds)
define('SESSION_LIFETIME', 3600);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

// Timezone
date_default_timezone_set('Asia/Manila');
