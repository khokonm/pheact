 <?php
 // Handle migration route
    require_once $document_root . '/config.php';
    require_once $document_root . '/core/DatabaseConnection.php';
    require_once $document_root . '/core/MigrationRunner.php';
    require_once $document_root . '/database/Migration.php';
    
    try {
        $dbConnection = DatabaseConnection::getInstance();
        $pdo = $dbConnection->getPdo();
        
        $migrationsPath = $document_root . '/database/migrations';
        $runner = new MigrationRunner($pdo, $migrationsPath);
        
        $results = $runner->run(true);
        
        // Output HTML
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html>
<html>
<head>
    <title>Database Migrations</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            margin-top: 0;
        }
        .result {
            margin: 10px 0;
            padding: 10px;
            border-radius: 4px;
            font-family: "Courier New", monospace;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        .info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }
        .timestamp {
            color: #6c757d;
            font-size: 0.9em;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Database Migrations</h1>';
        
        foreach ($results as $result) {
            $type = htmlspecialchars($result['type']);
            $message = htmlspecialchars($result['message']);
            echo "<div class=\"result {$type}\">{$message}</div>";
        }
        
        echo '<div class="timestamp">Executed at: ' . date('Y-m-d H:i:s') . '</div>
    </div>
</body>
</html>';
        
    } catch (Exception $e) {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html>
<html>
<head>
    <title>Migration Error</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            border-left: 4px solid #dc3545;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Migration Error</h1>
        <div class="error">' . htmlspecialchars($e->getMessage()) . '</div>
    </div>
</body>
</html>';
    }
    die();