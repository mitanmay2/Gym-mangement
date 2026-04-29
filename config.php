<?php
/**
 * config.php — Database connection using PDO
 * Uses prepared statements for security
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'gym_management');
define('DB_USER', 'root');
define('DB_PASS', '');

// Start session for admin auth
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CORS & JSON headers for API responses
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

/**
 * Get PDO database connection
 */
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
            exit;
        }
    }
    return $pdo;
}

/**
 * Send JSON response helper
 */
function jsonResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

/**
 * Validate required fields
 */
function validateRequired($fields, $data) {
    $missing = [];
    foreach ($fields as $field) {
        if (!isset($data[$field]) || trim($data[$field]) === '') {
            $missing[] = $field;
        }
    }
    return $missing;
}

/**
 * Calculate expiry date based on plan
 */
function calculateExpiry($joinDate, $plan) {
    $date = new DateTime($joinDate);
    switch ($plan) {
        case 'Monthly':   $date->modify('+1 month'); break;
        case 'Quarterly': $date->modify('+3 months'); break;
        case 'Yearly':    $date->modify('+1 year'); break;
        default:          $date->modify('+1 month');
    }
    return $date->format('Y-m-d');
}

/**
 * Plan pricing
 */
function getPlanPrice($plan) {
    $prices = ['Monthly' => 1000, 'Quarterly' => 2500, 'Yearly' => 8000];
    return $prices[$plan] ?? 1000;
}
?>
