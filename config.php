<?php
// config.php - Application configuration

// Load .env file if it exists
if (file_exists(__DIR__ . '/.env')) {
    $envFile = file_get_contents(__DIR__ . '/.env');
    $lines = explode("\n", $envFile);
    foreach ($lines as $line) {
        $line = trim($line);
        // Skip comments and empty lines
        if (empty($line) || strpos($line, '#') === 0) {
            continue;
        }
        // Parse KEY=VALUE
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            // Set environment variable if not already set
            if (!getenv($key)) {
                putenv("$key=$value");
            }
        }
    }
}

// Database
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'my_app');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// Encryption
define('ENCRYPTION_KEY', getenv('ENCRYPTION_KEY') ?: 'change-this-encryption-key-in-production');

// JWT
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'change-this-jwt-secret-in-production');
define('JWT_EXPIRATION', 86400); // 24 hours

// App
define('APP_URL', getenv('APP_URL') ?: 'http://localhost:8000');
define('FRONTEND_URL', getenv('FRONTEND_URL') ?: 'http://localhost:5173');

// File uploads
define('UPLOAD_DIR', __DIR__ . '/storage/uploads');
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10MB