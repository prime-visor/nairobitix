<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Set timezone
date_default_timezone_set('Africa/Nairobi');

define('SITE_NAME', 'NairobiTix – Your Gateway to Events');
define('BASE_URL', 'http://localhost/nairobitix.com/');
define('PRIMARY_COLOR', '#C8102E');
define('CURRENCY', 'KSh');

// M-Pesa Daraja Config
define('MPESA_ENVIRONMENT', 'sandbox'); // change to 'live' for production
define('MPESA_CONSUMER_KEY', 'nzbeLIF5k6UsjAYIx8mMRJUIsbA69Z6FL2Mcp0XOG8GIWTXi');
define('MPESA_CONSUMER_SECRET', 'UrKGQ9AV5CfjAao0rpAAtz52yeNuHkYx00OzmEMYz8AS1043nW3D1xFzje1oNRCX');
define('MPESA_SHORTCODE', '174379');
define('MPESA_PASSKEY', 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919');
define('MPESA_CALLBACK_URL', 'https://graphitic-dorie-preaccommodatingly.ngrok-free.dev/dashboard/mpesa-callback.php');

// SMTP Config
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');
define('SMTP_USER', 'sylviakaramu@gmail.com');
define('SMTP_PASS', 'posn lonk gnsj sqhq');
define('SMTP_FROM', 'sylviakaramu@gmail.com');
define('SMTP_FROM_NAME', 'NairobiTix');

include_once 'db.php';
?>
