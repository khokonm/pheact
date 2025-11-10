<?php

// API Entry Point

// Enable error logging
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../storage/api_errors.log');

header('Content-Type: application/json');

// Security Headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// CORS Headers
$allowedOrigins = [
    'http://localhost:5173', // Development
    'http://localhost:3000', // Development alternative
    // Add your production domain here
    // 'https://yourdomain.com',
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins) || $origin === '') {
    header("Access-Control-Allow-Origin: " . ($origin ?: '*'));
    header('Access-Control-Allow-Credentials: true');
}

header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Load dependencies
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../core/DatabaseConnection.php';
require_once __DIR__ . '/../core/Router.php';

// Autoload API classes
spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/controllers/' . $class . '.php',
        __DIR__ . '/models/' . $class . '.php',
        __DIR__ . '/services/' . $class . '.php',
        __DIR__ . '/middleware/' . $class . '.php',
    ];

    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Load route definitions
require_once __DIR__ . '/../routes/api.php';

// Parse request
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Remove /api prefix and query string
$path = parse_url($requestUri, PHP_URL_PATH);
$path = preg_replace('#^/api#', '', $path);
$path = rtrim($path, '/');

// Get request body for POST/PUT/PATCH
$requestBody = null;
if (in_array($requestMethod, ['POST', 'PUT', 'PATCH'])) {
    $rawBody = file_get_contents('php://input');
    $requestBody = json_decode($rawBody, true);
}

// Global error handler
try {
    $response = Router::dispatch($requestMethod, $path, $requestBody);

    if ($response === null) {
        throw new Exception('Route not found', 404);
    }

    echo json_encode($response);
} catch (Exception $e) {
    $statusCode = $e->getCode() ?: 500;
    if ($statusCode < 100 || $statusCode > 599) {
        $statusCode = 500;
    }

    error_log("API Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());

    http_response_code($statusCode);
    echo json_encode([
        'success' => false,
        'error' => [
            'code' => getErrorCode($e),
            'message' => $e->getMessage()
        ]
    ]);
}

/**
 * Get error code from exception
 */
function getErrorCode(Exception $e): string
{
    $message = $e->getMessage();

    // Map common errors to codes
    if (stripos($message, 'not found') !== false) {
        return 'NOT_FOUND';
    }
    if (stripos($message, 'unauthorized') !== false || stripos($message, 'authentication') !== false) {
        return 'AUTH_UNAUTHORIZED';
    }
    if (stripos($message, 'invalid credentials') !== false) {
        return 'AUTH_INVALID_CREDENTIALS';
    }
    if (stripos($message, 'token expired') !== false) {
        return 'AUTH_TOKEN_EXPIRED';
    }
    if (stripos($message, 'validation') !== false) {
        return 'VALIDATION_ERROR';
    }

    return 'INTERNAL_ERROR';
}
