<?php
// Get the requested URI path
$request_uri = $_SERVER['REQUEST_URI'];

// Remove query strings if any
$path = parse_url($request_uri, PHP_URL_PATH);

// Set document root
$document_root = __DIR__;

// Clean the path to prevent directory traversal
$clean_path = realpath($document_root . $path);

// Handle /api routes
if (strpos($path, '/api') === 0) {
    require_once $document_root . '/api/index.php';
    die();
}

// Handle /app routes - React SPA
if (strpos($path, '/app') === 0) {
    // Check if it's a static asset
    $appFile = $document_root . $path;
    if (file_exists($appFile) && is_file($appFile)) {
        // Serve static asset
        $extension = pathinfo($appFile, PATHINFO_EXTENSION);
        $content_types = [
            'html' => 'text/html',
            'css' => 'text/css',
            'js' => 'application/javascript',
            'json' => 'application/json',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'eot' => 'application/vnd.ms-fontobject'
        ];
        
        if (isset($content_types[$extension])) {
            header('Content-Type: ' . $content_types[$extension]);
        }
        readfile($appFile);
        die();
    } else {
        // SPA route - serve index.html
        header('Content-Type: text/html');
        readfile($document_root . '/app/index.html');
        die();
    }
}

// If path is just "/" or empty, serve home.html
if ($path == '/' || empty($path)) {
    $file_path = $document_root . '/home.html';
} else {
    $file_path = $document_root . $path;
}

// Check if file exists and is within document root
if (file_exists($file_path) && strpos($clean_path, $document_root) === 0) {
    // Get file extension
    $extension = pathinfo($file_path, PATHINFO_EXTENSION);
    
    // Set appropriate content type
    $content_types = [
        'html' => 'text/html',
        'css' => 'text/css',
        'js' => 'application/javascript',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif'
    ];
    
    if (isset($content_types[$extension])) {
        header('Content-Type: ' . $content_types[$extension]);
    }
    
    // Serve the file
    readfile($file_path);
} else {
    // File not found, return 404
    header("HTTP/1.0 404 Not Found");
    // echo "404 - File not found";
    require_once $document_root . '/404.html';
}
?>
