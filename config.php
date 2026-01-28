<?php
// Load .env file
function loadEnv($path) {
    if (!file_exists($path)) {
        die('.env file not found');
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        if (!array_key_exists($name, $_ENV)) {
            putenv(sprintf('%s=%s', $name, $value));
            $_ENV[$name] = $value;
        }
    }
}

loadEnv(__DIR__ . '/.env');

// Konfigurasi Database
define('DB_HOST', getenv('DB_HOST'));
define('DB_USER', getenv('DB_USER'));
define('DB_PASS', getenv('DB_PASS'));
define('DB_NAME', getenv('DB_NAME'));

// Membuat koneksi database
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8");

// Konfigurasi Aplikasi
define('BASE_URL', getenv('BASE_URL'));
define('UPLOAD_PATH', __DIR__ . '/uploads/');

// Konfigurasi Email
define('SMTP_HOST', getenv('SMTP_HOST'));
define('SMTP_PORT', getenv('SMTP_PORT'));
define('SMTP_USER', getenv('SMTP_USER'));
define('SMTP_PASS', getenv('SMTP_PASS'));
define('SMTP_FROM', getenv('SMTP_FROM'));
define('SMTP_FROM_NAME', getenv('SMTP_FROM_NAME'));

// Konfigurasi Payment
define('PAYMENT_MODE', getenv('PAYMENT_MODE'));

// Konfigurasi Midtrans
define('MIDTRANS_SERVER_KEY', getenv('MIDTRANS_SERVER_KEY'));
define('MIDTRANS_CLIENT_KEY', getenv('MIDTRANS_CLIENT_KEY'));
define('MIDTRANS_IS_PRODUCTION', getenv('MIDTRANS_IS_PRODUCTION') === 'true');
define('MIDTRANS_SNAP_URL', MIDTRANS_IS_PRODUCTION ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js');
define('MIDTRANS_API_URL', MIDTRANS_IS_PRODUCTION ? 'https://api.midtrans.com/v2' : 'https://api.sandbox.midtrans.com/v2');

// Konfigurasi Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include file functions
require_once __DIR__ . '/functions.php';
?>