<?php
// Database connection for XAMPP (MySQL/MariaDB)
// Update credentials as per your XAMPP setup

// Only set JSON/CORS headers for API requests (files in api/ folder)
$is_api = strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false || strpos($_SERVER['PHP_SELF'] ?? '', '/api/') !== false;

// Handle output buffering - disable to prevent buffering issues
// Clean any existing output buffers first
while (ob_get_level()) {
    ob_end_clean();
}
// Don't start buffering - let output flow directly

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($is_api) {
    header('Content-Type: application/json');
    
    // Basic CORS (adjust origins as needed)
    if (isset($_SERVER['HTTP_ORIGIN'])) {
        header("Access-Control-Allow-Origin: " . $_SERVER['HTTP_ORIGIN']);
    } else {
        header("Access-Control-Allow-Origin: *");
    }
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }
}

$DB_HOST = getenv('DB_HOST') ?: '127.0.0.1';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '';
$DB_NAME = getenv('DB_NAME') ?: 'inventory_management_system';

function db() {
    static $pdo = null;
    global $DB_HOST, $DB_USER, $DB_PASS, $DB_NAME;
    if ($pdo === null) {
        $dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([ 'error' => 'Database connection failed' ]);
            exit;
        }
    }
    return $pdo;
}

function json_input() {
    $input = file_get_contents('php://input');
    return $input ? json_decode($input, true) : [];
}

function require_auth() {
    if (!isset($_SESSION['user'])) {
        http_response_code(401);
        echo json_encode([ 'error' => 'Unauthorized' ]);
        exit;
    }
}

function current_user() {
    return $_SESSION['user'] ?? null;
}
