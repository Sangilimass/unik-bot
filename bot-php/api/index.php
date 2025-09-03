<?php
// Load Composer's autoloader
require __DIR__ . '/../plain-php/vendor/autoload.php';

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../plain-php');
$dotenv->load();

// Determine which script to run based on the request path
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';

if (strpos($requestUri, '/webhook/apify') === 0) {
    // Handle Apify webhook requests
    require __DIR__ . '/../plain-php/src/webhook.php';
} elseif (strpos($requestUri, '/admin/retry-failed') === 0) {
    // Handle retry failed products requests
    $_GET['retry'] = true;
    require __DIR__ . '/../plain-php/src/admin.php';
} elseif (strpos($requestUri, '/admin') === 0) {
    // Handle admin dashboard requests
    require __DIR__ . '/../plain-php/src/admin.php';
} elseif (strpos($requestUri, '/health') === 0) {
    // Handle health check requests
    header('Content-Type: application/json');
    echo json_encode(['status' => 'ok', 'timestamp' => time()]);
    exit;
} else {
    // Default to admin dashboard
    require __DIR__ . '/../plain-php/src/admin.php';
}