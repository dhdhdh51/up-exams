<?php
/**
 * UP Exams - Mock Test Platform
 * Main Configuration File
 * Edit this file after installation
 */

// ─── DATABASE ──────────────────────────────────────────────────────────────
define('DB_HOST',     'localhost');
define('DB_NAME',     'up_exams');
define('DB_USER',     'root');
define('DB_PASS',     '');
define('DB_CHARSET',  'utf8mb4');

// ─── APPLICATION ───────────────────────────────────────────────────────────
define('APP_NAME',    'UP Exams');
define('APP_URL',     'http://localhost/up-exams');   // No trailing slash
define('APP_VERSION', '1.0.0');
define('APP_LANG',    'en');                          // en | hi
define('TIMEZONE',    'Asia/Kolkata');

// ─── SESSION ───────────────────────────────────────────────────────────────
define('SESSION_NAME',     'upexams_sess');
define('SESSION_LIFETIME', 86400);   // 24 hours

// ─── SECURITY ──────────────────────────────────────────────────────────────
define('SECRET_KEY',  'CHANGE_THIS_TO_RANDOM_64_CHAR_STRING_IN_PRODUCTION');
define('BCRYPT_COST', 12);

// ─── SMTP ──────────────────────────────────────────────────────────────────
define('SMTP_HOST',     'smtp.gmail.com');
define('SMTP_PORT',     587);
define('SMTP_SECURE',   'tls');          // tls | ssl
define('SMTP_USER',     'your@gmail.com');
define('SMTP_PASS',     'your_app_password');
define('SMTP_FROM',     'your@gmail.com');
define('SMTP_FROM_NAME', APP_NAME);

// ─── GOOGLE OAUTH ──────────────────────────────────────────────────────────
define('GOOGLE_CLIENT_ID',     'YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', 'YOUR_GOOGLE_CLIENT_SECRET');
define('GOOGLE_REDIRECT_URI',  APP_URL . '/api/auth.php?action=google_callback');

// ─── PATHS ─────────────────────────────────────────────────────────────────
define('BASE_PATH',    __DIR__);
define('UPLOAD_PATH',  BASE_PATH . '/uploads');
define('VENDOR_PATH',  BASE_PATH . '/vendor');

// ─── EXAM DEFAULTS ─────────────────────────────────────────────────────────
define('DEFAULT_DURATION',       60);    // minutes
define('DEFAULT_MARKS',           1);
define('DEFAULT_NEGATIVE_MARKS', 0.25);
define('MAX_QUESTIONS_PER_TEST', 100);
define('MIN_QUESTIONS_PER_TEST',  25);

// ─── PAGINATION ────────────────────────────────────────────────────────────
define('ITEMS_PER_PAGE', 20);

// ─── FEATURES ──────────────────────────────────────────────────────────────
define('ENABLE_GOOGLE_LOGIN',    true);
define('ENABLE_EMAIL_VERIFY',    true);
define('ENABLE_DAILY_QUIZ',      true);
define('ENABLE_LEADERBOARD',     true);
define('ENABLE_DARK_MODE',       true);

// ─── PAYMENT (future) ──────────────────────────────────────────────────────
define('ENABLE_PAYMENTS',        false);
define('PAYMENT_GATEWAY',        'paytm');   // paytm | razorpay | upi

// ─── DEBUG ─────────────────────────────────────────────────────────────────
define('DEBUG_MODE', false);   // Set false in production

// ─── RUNTIME ───────────────────────────────────────────────────────────────
date_default_timezone_set(TIMEZONE);
if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}
